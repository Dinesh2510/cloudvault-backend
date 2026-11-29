<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\File;
use App\Models\Folder;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileController extends Controller
{
    use ApiResponse;

    private const BLOCKED_EXTENSIONS = [
        'php', 'php3', 'php4', 'php5', 'phtml', 'phar',
        'exe', 'bat', 'cmd', 'sh', 'bash', 'cgi', 'pl', 'py', 'jar', 'com', 'scr',
    ];

    private function logAction(Request $request, int $userId, string $action, string $targetUuid, array $meta = []): void
    {
        AuditLog::create([
            'user_id' => $userId,
            'action' => $action,
            'target_type' => 'file',
            'target_uuid' => $targetUuid,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
            'metadata' => empty($meta) ? null : $meta,
        ]);
    }

    /**
     * Upload any file (supports single or multi-file upload via 'file' or 'files[]')
     */
    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'folder_id' => ['nullable', 'uuid'],
            'file' => ['required_without:files', 'file', 'max:512000'], // up to 500MB per file
            'files' => ['required_without:file', 'array', 'max:20'],
            'files.*' => ['file', 'max:512000'],
        ]);

        $user = $request->user();
        $folder = null;

        if ($request->filled('folder_id')) {
            $folder = Folder::where('user_id', $user->id)
                ->where('uuid', $request->input('folder_id'))
                ->first();

            if (!$folder) {
                return $this->error('Destination folder not found.', 404);
            }
        }

        $uploadedFiles = $request->hasFile('files')
            ? $request->file('files')
            : [$request->file('file')];

        $totalIncomingBytes = 0;

        foreach ($uploadedFiles as $uploaded) {
            if (!$uploaded || !$uploaded->isValid()) {
                return $this->error('One or more uploaded files are corrupted or exceeded server upload limit.', 422);
            }

            $ext = strtolower($uploaded->getClientOriginalExtension() ?: '');
            if (in_array($ext, self::BLOCKED_EXTENSIONS, true)) {
                return $this->error("Security policy blocks uploading .{$ext} files.", 422);
            }

            $totalIncomingBytes += (int) $uploaded->getSize();
        }

        if (!$user->hasAvailableStorage($totalIncomingBytes)) {
            return $this->error('Insufficient storage space remaining in your 50 GB quota.', 422);
        }

        $savedRecords = [];

        DB::transaction(function () use ($uploadedFiles, $user, $folder, &$savedRecords) {
            $batchBytes = 0;

            foreach ($uploadedFiles as $uploaded) {
                $fileUuid = (string) Str::uuid();
                $ext = strtolower($uploaded->getClientOriginalExtension() ?: 'bin');
                $originalName = basename($uploaded->getClientOriginalName());
                $mimeType = $uploaded->getMimeType() ?: 'application/octet-stream';
                $sizeBytes = (int) $uploaded->getSize();
                $directory = "users/{$user->uuid}/" . now()->format('Y/m');
                $storedName = "{$fileUuid}.{$ext}";

                // Stream directly to private storage (low RAM footprint)
                $storageKey = Storage::disk('local')->putFileAs($directory, $uploaded, $storedName);

                // Pre-generate cached thumbnail for raster images
                $thumbnailKey = null;
                if (str_starts_with(strtolower($mimeType), 'image/')) {
                    $thumbnailKey = $this->generateImageThumbnail($user->uuid, $fileUuid, $storageKey, $mimeType);
                }

                $file = File::create([
                    'uuid' => $fileUuid,
                    'user_id' => $user->id,
                    'folder_id' => $folder?->id,
                    'original_name' => $originalName,
                    'storage_key' => $storageKey,
                    'thumbnail_key' => $thumbnailKey,
                    'mime_type' => $mimeType,
                    'extension' => $ext,
                    'size_bytes' => $sizeBytes,
                    'checksum' => hash_file('sha256', $uploaded->getRealPath()),
                ]);

                $file->load('folder');
                $savedRecords[] = $file->toApiArray(false);
                $batchBytes += $sizeBytes;
            }

            $user->increment('storage_used_bytes', $batchBytes);
        });

        $user->refresh();

        if (!empty($savedRecords)) {
            $this->logAction($request, $user->id, 'file.upload', $savedRecords[0]['id'], [
                'count' => count($savedRecords),
                'bytes' => $totalIncomingBytes,
            ]);
        }

        return $this->success([
            'files' => $savedRecords,
            'storage' => [
                'used_bytes' => $user->storage_used_bytes,
                'limit_bytes' => $user->storage_limit_bytes,
                'available_bytes' => max(0, $user->storage_limit_bytes - $user->storage_used_bytes),
            ],
        ], count($savedRecords) > 1 ? 'Files uploaded successfully.' : 'File uploaded successfully.', 201);
    }

    /**
     * Serve lightweight cached thumbnail (auto-generates on first request for existing images)
     */
    public function thumbnail(Request $request, string $uuid): StreamedResponse|JsonResponse
    {
        $user = $request->user();
        $file = File::where('user_id', $user->id)
            ->where('uuid', $uuid)
            ->first();

        if (!$file || !Storage::disk('local')->exists($file->storage_key)) {
            return $this->error('File not found.', 404);
        }

        // Return existing cached thumbnail immediately
        if ($file->thumbnail_key && Storage::disk('local')->exists($file->thumbnail_key)) {
            return Storage::disk('local')->response(
                $file->thumbnail_key,
                "thumb_{$file->uuid}.jpg",
                [
                    'Content-Type' => 'image/jpeg',
                    'Cache-Control' => 'private, max-age=86400',
                ],
                'inline'
            );
        }

        // Lazy-generate & cache thumbnail for previously uploaded raster images
        if (str_starts_with(strtolower($file->mime_type), 'image/')) {
            $generatedKey = $this->generateImageThumbnail($user->uuid, $file->uuid, $file->storage_key, $file->mime_type);
            if ($generatedKey && Storage::disk('local')->exists($generatedKey)) {
                $file->update(['thumbnail_key' => $generatedKey]);

                return Storage::disk('local')->response(
                    $generatedKey,
                    "thumb_{$file->uuid}.jpg",
                    [
                        'Content-Type' => 'image/jpeg',
                        'Cache-Control' => 'private, max-age=86400',
                    ],
                    'inline'
                );
            }
        }

        // Fallback to inline preview stream (for videos / SVGs / unsupported formats)
        return $this->preview($request, $uuid);
    }

    /**
     * Stream inline preview (images, PDFs, videos/audio with HTTP Range support)
     */
    public function preview(Request $request, string $uuid): StreamedResponse|JsonResponse
    {
        $file = File::where('user_id', $request->user()->id)
            ->where('uuid', $uuid)
            ->first();

        if (!$file || !Storage::disk('local')->exists($file->storage_key)) {
            return $this->error('File not found.', 404);
        }

        return Storage::disk('local')->response(
            $file->storage_key,
            $file->original_name,
            [
                'Content-Type' => $file->mime_type,
                'Cache-Control' => 'private, max-age=3600',
            ],
            'inline'
        );
    }

    /**
     * Download file as attachment (streamed, supports resume)
     */
    public function download(Request $request, string $uuid): StreamedResponse|JsonResponse
    {
        $user = $request->user();
        $file = File::where('user_id', $user->id)
            ->where('uuid', $uuid)
            ->first();

        if (!$file || !Storage::disk('local')->exists($file->storage_key)) {
            return $this->error('File not found.', 404);
        }

        $this->logAction($request, $user->id, 'file.download', $file->uuid);

        return Storage::disk('local')->download(
            $file->storage_key,
            $file->original_name,
            [
                'Content-Type' => $file->mime_type,
            ]
        );
    }

    /**
     * Rename or Move a file to another folder (or Root with folder_id: null)
     */
    public function update(Request $request, string $uuid): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'folder_id' => ['sometimes', 'nullable', 'uuid'],
        ]);

        $user = $request->user();
        $file = File::where('user_id', $user->id)
            ->where('uuid', $uuid)
            ->first();

        if (!$file) {
            return $this->error('File not found.', 404);
        }

        if (array_key_exists('folder_id', $validated)) {
            if (is_null($validated['folder_id'])) {
                $file->folder_id = null;
            } else {
                $targetFolder = Folder::where('user_id', $user->id)
                    ->where('uuid', $validated['folder_id'])
                    ->first();

                if (!$targetFolder) {
                    return $this->error('Destination folder not found.', 404);
                }

                $file->folder_id = $targetFolder->id;
            }
        }

        if (isset($validated['name'])) {
            $cleanName = basename(trim($validated['name']));
            if ($file->extension && !str_ends_with(strtolower($cleanName), '.' . strtolower($file->extension))) {
                $cleanName .= '.' . $file->extension;
            }
            $file->original_name = $cleanName;
        }

        $file->save();
        $file->load('folder');
        $isFav = $user->favoriteFiles()->where('files.id', $file->id)->exists();

        $this->logAction($request, $user->id, 'file.update', $file->uuid);

        return $this->success([
            'file' => $file->toApiArray($isFav),
        ], 'File updated successfully.');
    }

    /**
     * Toggle Favorite status (Star / Unstar)
     */
    public function toggleFavorite(Request $request, string $uuid): JsonResponse
    {
        $user = $request->user();
        $file = File::where('user_id', $user->id)
            ->where('uuid', $uuid)
            ->first();

        if (!$file) {
            return $this->error('File not found.', 404);
        }

        $attached = $user->favoriteFiles()->toggle($file->id);
        $isFavorite = !empty($attached['attached']);
        $file->load('folder');

        return $this->success([
            'file' => $file->toApiArray($isFavorite),
        ], $isFavorite ? 'Added to favorites.' : 'Removed from favorites.');
    }

    /**
     * List Favorites, Gallery Media (?category=image,video), Search, Extension, or Folder filter
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $favoriteIds = $user->favoriteFiles()->pluck('files.id')->flip();

        $query = File::with('folder')->where('user_id', $user->id);

        if ($request->boolean('favorites')) {
            $query->whereIn('id', $favoriteIds->keys());
        }

        if ($folderUuid = trim((string) $request->query('folder_id', ''))) {
            if ($folderUuid === 'root') {
                $query->whereNull('folder_id');
            } else {
                $folder = Folder::where('user_id', $user->id)->where('uuid', $folderUuid)->first();
                if ($folder) {
                    $query->where('folder_id', $folder->id);
                }
            }
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where('original_name', 'like', "%{$search}%");
        }

        if ($extension = strtolower(trim((string) $request->query('extension', '')))) {
            $exts = array_filter(array_map('trim', explode(',', $extension)));
            if (!empty($exts)) {
                $query->whereIn('extension', $exts);
            }
        }

        // Supports single ('image') or comma-separated ('image,video') categories
        if ($categoryParam = strtolower(trim((string) $request->query('category', '')))) {
            $categories = array_filter(array_map('trim', explode(',', $categoryParam)));
            if (!empty($categories)) {
                $query->where(function ($sub) use ($categories) {
                    foreach ($categories as $cat) {
                        match ($cat) {
                            'image' => $sub->orWhere('mime_type', 'like', 'image/%'),
                            'video' => $sub->orWhere('mime_type', 'like', 'video/%'),
                            'audio' => $sub->orWhere('mime_type', 'like', 'audio/%'),
                            'document' => $sub->orWhereIn('extension', ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv', 'md']),
                            'archive' => $sub->orWhereIn('extension', ['zip', 'rar', '7z', 'tar', 'gz']),
                            default => null,
                        };
                    }
                });
            }
        }

        // Sorting
        match ($request->query('sort', 'newest')) {
            'name_asc' => $query->orderBy('original_name', 'asc'),
            'size_desc' => $query->orderBy('size_bytes', 'desc'),
            default => $query->latest(),
        };

        $perPage = min(100, max(10, (int) $request->query('per_page', 40)));
        $files = $query->paginate($perPage);

        $responseData = [
            'files' => collect($files->items())->map(
                fn (File $file) => $file->toApiArray($favoriteIds->has($file->id))
            ),
            'pagination' => [
                'current_page' => $files->currentPage(),
                'last_page' => $files->lastPage(),
                'total' => $files->total(),
            ],
        ];

        // Optional: include user's folders when requested for My Files filter tabs
        if ($request->boolean('include_folders')) {
            $folders = Folder::where('user_id', $user->id)
                ->orderBy('name', 'asc')
                ->get()
                ->map(fn (Folder $f) => $f->toApiArray());
            $responseData['folders'] = $folders;
        }

        return $this->success($responseData);
    }

    /**
     * Move single file to Trash
     */
    public function destroy(Request $request, string $uuid): JsonResponse
    {
        $user = $request->user();
        $file = File::where('user_id', $user->id)
            ->where('uuid', $uuid)
            ->first();

        if (!$file) {
            return $this->error('File not found.', 404);
        }

        $file->delete();
        $this->logAction($request, $user->id, 'file.trash', $file->uuid);

        return $this->success(null, 'File moved to trash.');
    }

    /**
     * Bulk move multiple selected files and/or folders to Trash in one request
     */
    public function bulkTrash(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'file_ids' => ['sometimes', 'array', 'max:200'],
            'file_ids.*' => ['uuid'],
            'folder_ids' => ['sometimes', 'array', 'max:100'],
            'folder_ids.*' => ['uuid'],
        ]);

        $fileIds = $validated['file_ids'] ?? [];
        $folderIds = $validated['folder_ids'] ?? [];

        if (empty($fileIds) && empty($folderIds)) {
            return $this->error('No files or folders selected.', 422);
        }

        $user = $request->user();
        $trashedFiles = 0;
        $trashedFolders = 0;

        DB::transaction(function () use ($user, $fileIds, $folderIds, &$trashedFiles, &$trashedFolders) {
            if (!empty($fileIds)) {
                $trashedFiles = File::where('user_id', $user->id)
                    ->whereIn('uuid', $fileIds)
                    ->delete();
            }

            if (!empty($folderIds)) {
                $folders = Folder::where('user_id', $user->id)
                    ->whereIn('uuid', $folderIds)
                    ->get();

                foreach ($folders as $folder) {
                    $this->trashFolderRecursive($folder);
                    $trashedFolders++;
                }
            }
        });

        $this->logAction($request, $user->id, 'bulk.trash', $user->uuid, [
            'files' => $trashedFiles,
            'folders' => $trashedFolders,
        ]);

        return $this->success([
            'trashed_files_count' => $trashedFiles,
            'trashed_folders_count' => $trashedFolders,
        ], 'Selected items moved to trash.');
    }

    /**
     * Bulk permanently delete multiple files and/or folders (active or trashed) and free storage quota
     */
    public function bulkForceDelete(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'file_ids' => ['sometimes', 'array', 'max:200'],
            'file_ids.*' => ['uuid'],
            'folder_ids' => ['sometimes', 'array', 'max:100'],
            'folder_ids.*' => ['uuid'],
        ]);

        $fileIds = $validated['file_ids'] ?? [];
        $folderIds = $validated['folder_ids'] ?? [];

        if (empty($fileIds) && empty($folderIds)) {
            return $this->error('No files or folders selected.', 422);
        }

        $user = $request->user();
        $freedBytes = 0;
        $deletedCount = 0;

        DB::transaction(function () use ($user, $fileIds, $folderIds, &$freedBytes, &$deletedCount) {
            if (!empty($fileIds)) {
                $files = File::withTrashed()
                    ->where('user_id', $user->id)
                    ->whereIn('uuid', $fileIds)
                    ->get();

                foreach ($files as $file) {
                    $freedBytes += $this->wipeFileFromDisk($file);
                    $deletedCount++;
                }
            }

            if (!empty($folderIds)) {
                $folders = Folder::withTrashed()
                    ->where('user_id', $user->id)
                    ->whereIn('uuid', $folderIds)
                    ->get();

                foreach ($folders as $folder) {
                    $freedBytes += $this->forceDeleteFolderRecursive($folder, $deletedCount);
                }
            }

            if ($freedBytes > 0) {
                $user->decrement('storage_used_bytes', min($user->storage_used_bytes, $freedBytes));
            }
        });

        $user->refresh();
        $this->logAction($request, $user->id, 'bulk.delete_permanent', $user->uuid, [
            'deleted_files' => $deletedCount,
            'freed_bytes' => $freedBytes,
        ]);

        return $this->success([
            'deleted_files_count' => $deletedCount,
            'freed_bytes' => $freedBytes,
            'storage_used_bytes' => $user->storage_used_bytes,
        ], 'Selected items permanently deleted.');
    }

    /**
     * List all Trashed folders and files
     */
    public function trash(Request $request): JsonResponse
    {
        $user = $request->user();

        $folders = Folder::onlyTrashed()
            ->with('parent')
            ->where('user_id', $user->id)
            ->latest('deleted_at')
            ->get()
            ->map(fn (Folder $folder) => $folder->toApiArray());

        $files = File::onlyTrashed()
            ->with('folder')
            ->where('user_id', $user->id)
            ->latest('deleted_at')
            ->get()
            ->map(fn (File $file) => $file->toApiArray(false));

        return $this->success([
            'folders' => $folders,
            'files' => $files,
        ]);
    }

    /**
     * Restore a trashed file
     */
    public function restore(Request $request, string $uuid): JsonResponse
    {
        $user = $request->user();
        $file = File::withTrashed()
            ->where('user_id', $user->id)
            ->where('uuid', $uuid)
            ->first();

        if (!$file) {
            return $this->error('Trashed file not found.', 404);
        }

        if ($file->folder_id && Folder::withTrashed()->find($file->folder_id)?->trashed()) {
            $file->folder_id = null;
        }

        $file->restore();
        $file->load('folder');
        $isFav = $user->favoriteFiles()->where('files.id', $file->id)->exists();

        $this->logAction($request, $user->id, 'file.restore', $file->uuid);

        return $this->success([
            'file' => $file->toApiArray($isFav),
        ], 'File restored successfully.');
    }

    /**
     * Permanently delete a trashed file from disk and free user quota
     */
    public function forceDestroy(Request $request, string $uuid): JsonResponse
    {
        $user = $request->user();
        $file = File::withTrashed()
            ->where('user_id', $user->id)
            ->where('uuid', $uuid)
            ->first();

        if (!$file) {
            return $this->error('Trashed file not found.', 404);
        }

        $freedBytes = 0;

        DB::transaction(function () use ($file, $user, &$freedBytes) {
            $freedBytes = $this->wipeFileFromDisk($file);

            if ($freedBytes > 0) {
                $user->decrement('storage_used_bytes', min($user->storage_used_bytes, $freedBytes));
            }
        });

        $user->refresh();
        $this->logAction($request, $user->id, 'file.delete_permanent', $uuid);

        return $this->success([
            'freed_bytes' => $freedBytes,
            'storage_used_bytes' => $user->storage_used_bytes,
        ], 'File permanently deleted.');
    }

    /**
     * Get storage usage summary broken down by category (active + trash)
     */
    public function storageSummary(Request $request): JsonResponse
    {
        $user = $request->user();

        $allFiles = File::withTrashed()
            ->where('user_id', $user->id)
            ->get(['mime_type', 'extension', 'size_bytes', 'deleted_at']);

        $breakdown = [
            'image' => ['count' => 0, 'bytes' => 0],
            'video' => ['count' => 0, 'bytes' => 0],
            'audio' => ['count' => 0, 'bytes' => 0],
            'document' => ['count' => 0, 'bytes' => 0],
            'archive' => ['count' => 0, 'bytes' => 0],
            'other' => ['count' => 0, 'bytes' => 0],
            'trash' => ['count' => 0, 'bytes' => 0],
        ];

        foreach ($allFiles as $file) {
            if ($file->deleted_at !== null) {
                $breakdown['trash']['count']++;
                $breakdown['trash']['bytes'] += $file->size_bytes;
                continue;
            }

            $cat = $file->detectCategory();
            $breakdown[$cat]['count']++;
            $breakdown[$cat]['bytes'] += $file->size_bytes;
        }

        $used = (int) $user->storage_used_bytes;
        $limit = (int) $user->storage_limit_bytes;

        return $this->success([
            'used_bytes' => $used,
            'limit_bytes' => $limit,
            'available_bytes' => max(0, $limit - $used),
            'percentage_used' => $limit > 0 ? round(($used / $limit) * 100, 2) : 0,
            'breakdown' => $breakdown,
        ]);
    }

    /**
     * Permanently delete all trashed files and folders and free storage quota
     */
    public function emptyTrash(Request $request): JsonResponse
    {
        $user = $request->user();
        $freedBytes = 0;
        $deletedFilesCount = 0;

        DB::transaction(function () use ($user, &$freedBytes, &$deletedFilesCount) {
            $trashedFiles = File::onlyTrashed()
                ->where('user_id', $user->id)
                ->get();

            foreach ($trashedFiles as $file) {
                $freedBytes += $this->wipeFileFromDisk($file);
                $deletedFilesCount++;
            }

            Folder::onlyTrashed()
                ->where('user_id', $user->id)
                ->forceDelete();

            if ($freedBytes > 0) {
                $user->decrement('storage_used_bytes', min($user->storage_used_bytes, $freedBytes));
            }
        });

        $user->refresh();
        $this->logAction($request, $user->id, 'trash.empty', $user->uuid, [
            'deleted_files' => $deletedFilesCount,
            'freed_bytes' => $freedBytes,
        ]);

        return $this->success([
            'deleted_files_count' => $deletedFilesCount,
            'freed_bytes' => $freedBytes,
            'storage_used_bytes' => $user->storage_used_bytes,
        ], 'Trash emptied permanently.');
    }

    /**
     * Generate a 420px JPEG thumbnail using PHP GD (zero external dependencies)
     */
    private function generateImageThumbnail(string $userUuid, string $fileUuid, string $storageKey, string $mimeType): ?string
    {
        if (!function_exists('imagecreatetruecolor')) {
            return null;
        }

        $sourcePath = Storage::disk('local')->path($storageKey);
        if (!is_file($sourcePath)) {
            return null;
        }

        $image = match (strtolower($mimeType)) {
            'image/jpeg', 'image/jpg' => @imagecreatefromjpeg($sourcePath),
            'image/png' => @imagecreatefrompng($sourcePath),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($sourcePath) : null,
            'image/gif' => @imagecreatefromgif($sourcePath),
            default => null,
        };

        if (!$image) {
            return null;
        }

        // Fix camera EXIF orientation on JPEGs
        if (in_array(strtolower($mimeType), ['image/jpeg', 'image/jpg'], true) && function_exists('exif_read_data')) {
            $exif = @exif_read_data($sourcePath);
            $orientation = $exif['Orientation'] ?? 1;
            $image = match ($orientation) {
                3 => imagerotate($image, 180, 0),
                6 => imagerotate($image, -90, 0),
                8 => imagerotate($image, 90, 0),
                default => $image,
            };
        }

        $origW = imagesx($image);
        $origH = imagesy($image);
        if ($origW <= 0 || $origH <= 0) {
            imagedestroy($image);
            return null;
        }

        $maxDim = 420;
        $scale = min(1.0, $maxDim / max($origW, $origH));
        $newW = max(1, (int) round($origW * $scale));
        $newH = max(1, (int) round($origH * $scale));

        $thumb = imagecreatetruecolor($newW, $newH);
        // White background for transparent PNGs/WebPs
        $white = imagecolorallocate($thumb, 255, 255, 255);
        imagefill($thumb, 0, 0, $white);
        imagecopyresampled($thumb, $image, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

        $thumbDir = "users/{$userUuid}/thumbs";
        Storage::disk('local')->makeDirectory($thumbDir);
        $thumbKey = "{$thumbDir}/{$fileUuid}.jpg";
        $thumbPath = Storage::disk('local')->path($thumbKey);

        $saved = imagejpeg($thumb, $thumbPath, 75);

        imagedestroy($image);
        imagedestroy($thumb);

        return $saved ? $thumbKey : null;
    }

        private function wipeFileFromDisk(File $file): int
    {
        $freed = (int) $file->size_bytes;

        foreach (array_filter([$file->storage_key, $file->thumbnail_key]) as $key) {
            if (Storage::disk('local')->exists($key)) {
                Storage::disk('local')->delete($key);
            }
            $absPath = Storage::disk('local')->path($key);
            if (is_file($absPath)) {
                @unlink($absPath);
            }
            $pubCandidate = public_path(ltrim((string) $key, "/"));
            if (is_file($pubCandidate)) {
                @unlink($pubCandidate);
            }
        }

        $file->forceDelete();

        return $freed;
    }

    private function trashFolderRecursive(Folder $folder): void
    {
        File::where('folder_id', $folder->id)->delete();

        $children = Folder::where('parent_id', $folder->id)->get();
        foreach ($children as $child) {
            $this->trashFolderRecursive($child);
        }

        $folder->delete();
    }

    private function forceDeleteFolderRecursive(Folder $folder, int &$deletedFilesCount): int
    {
        $freed = 0;

        $files = File::withTrashed()->where('folder_id', $folder->id)->get();
        foreach ($files as $file) {
            $freed += $this->wipeFileFromDisk($file);
            $deletedFilesCount++;
        }

        $children = Folder::withTrashed()->where('parent_id', $folder->id)->get();
        foreach ($children as $child) {
            $freed += $this->forceDeleteFolderRecursive($child, $deletedFilesCount);
        }

        $folder->forceDelete();

        return $freed;
    }
}