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

class VaultFileController extends Controller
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
            'target_type' => 'vault_file',
            'target_uuid' => $targetUuid,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
            'metadata' => empty($meta) ? null : $meta,
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = File::with('folder')
            ->where('user_id', $user->id)
            ->where('is_vault', true);

        if ($folderUuid = trim((string) $request->query('folder_id', ''))) {
            if ($folderUuid === 'root') {
                $query->whereNull('folder_id');
            } else {
                $folder = Folder::where('user_id', $user->id)
                    ->where('is_vault', true)
                    ->where('uuid', $folderUuid)
                    ->first();
                if ($folder) {
                    $query->where('folder_id', $folder->id);
                }
            }
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where('original_name', 'like', "%{$search}%");
        }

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

        match ($request->query('sort', 'newest')) {
            'name_asc' => $query->orderBy('original_name', 'asc'),
            'size_desc' => $query->orderBy('size_bytes', 'desc'),
            default => $query->latest('updated_at'),
        };

        $perPage = min(100, max(10, (int) $request->query('per_page', 40)));
        $files = $query->paginate($perPage);

        return $this->success([
            'files' => collect($files->items())->map(fn (File $file) => $file->toApiArray(false)),
            'pagination' => [
                'current_page' => $files->currentPage(),
                'last_page' => $files->lastPage(),
                'total' => $files->total(),
            ],
        ]);
    }

    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'folder_id' => ['nullable', 'uuid'],
            'file' => ['required_without:files', 'file', 'max:512000'],
            'files' => ['required_without:file', 'array', 'max:20'],
            'files.*' => ['file', 'max:512000'],
        ]);

        $user = $request->user();
        $folder = null;

        if ($request->filled('folder_id')) {
            $folder = Folder::where('user_id', $user->id)
                ->where('is_vault', true)
                ->where('uuid', $request->input('folder_id'))
                ->first();

            if (!$folder) {
                return $this->error('Destination vault folder not found.', 404);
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
                $directory = "users/{$user->uuid}/vault/" . now()->format('Y/m');
                $storedName = "{$fileUuid}.{$ext}";

                $storageKey = Storage::disk('local')->putFileAs($directory, $uploaded, $storedName);

                $thumbnailKey = null;
                if (str_starts_with(strtolower($mimeType), 'image/')) {
                    $thumbnailKey = $this->generateImageThumbnail($user->uuid, $fileUuid, $storageKey, $mimeType);
                }

                $file = File::create([
                    'uuid' => $fileUuid,
                    'user_id' => $user->id,
                    'folder_id' => $folder?->id,
                    'is_vault' => true,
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
            $this->logAction($request, $user->id, 'vault.file.upload', $savedRecords[0]['id'], [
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
        ], count($savedRecords) > 1 ? 'Files uploaded to Personal Vault.' : 'File uploaded to Personal Vault.', 201);
    }

    public function moveToVault(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'file_ids' => ['required', 'array', 'min:1', 'max:200'],
            'file_ids.*' => ['uuid'],
            'folder_id' => ['nullable', 'uuid'],
        ]);

        $user = $request->user();
        $targetFolderId = null;

        if (!empty($validated['folder_id'])) {
            $vaultFolder = Folder::where('user_id', $user->id)
                ->where('is_vault', true)
                ->where('uuid', $validated['folder_id'])
                ->first();

            if (!$vaultFolder) {
                return $this->error('Destination vault folder not found.', 404);
            }
            $targetFolderId = $vaultFolder->id;
        }

        $files = File::where('user_id', $user->id)
            ->where('is_vault', false)
            ->whereIn('uuid', $validated['file_ids'])
            ->get();

        if ($files->isEmpty()) {
            return $this->error('No matching files found to move.', 404);
        }

        $fileDbIds = $files->pluck('id')->all();

        DB::transaction(function () use ($user, $fileDbIds, $targetFolderId) {
            File::whereIn('id', $fileDbIds)->update([
                'is_vault' => true,
                'folder_id' => $targetFolderId,
            ]);

            // Remove from normal favorites & revoke any active public share links
            DB::table('favorites')
                ->where('user_id', $user->id)
                ->whereIn('file_id', $fileDbIds)
                ->delete();

            DB::table('shared_links')
                ->whereIn('file_id', $fileDbIds)
                ->delete();
        });

        $this->logAction($request, $user->id, 'vault.file.move_in', $user->uuid, [
            'count' => count($fileDbIds),
        ]);

        return $this->success([
            'moved_count' => count($fileDbIds),
        ], 'Selected file(s) moved to Personal Vault.');
    }

    public function moveOutOfVault(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'file_ids' => ['required', 'array', 'min:1', 'max:200'],
            'file_ids.*' => ['uuid'],
            'folder_id' => ['nullable', 'uuid'],
        ]);

        $user = $request->user();
        $targetFolderId = null;

        if (!empty($validated['folder_id'])) {
            $normalFolder = Folder::where('user_id', $user->id)
                ->where('is_vault', false)
                ->where('uuid', $validated['folder_id'])
                ->first();

            if (!$normalFolder) {
                return $this->error('Destination folder not found.', 404);
            }
            $targetFolderId = $normalFolder->id;
        }

        $moved = File::where('user_id', $user->id)
            ->where('is_vault', true)
            ->whereIn('uuid', $validated['file_ids'])
            ->update([
                'is_vault' => false,
                'folder_id' => $targetFolderId,
            ]);

        if ($moved === 0) {
            return $this->error('No matching vault files found.', 404);
        }

        $this->logAction($request, $user->id, 'vault.file.move_out', $user->uuid, [
            'count' => $moved,
        ]);

        return $this->success([
            'moved_count' => $moved,
        ], 'Selected file(s) moved out of Personal Vault.');
    }

    public function thumbnail(Request $request, string $uuid): StreamedResponse|JsonResponse
    {
        $user = $request->user();
        $file = File::where('user_id', $user->id)
            ->where('is_vault', true)
            ->where('uuid', $uuid)
            ->first();

        if (!$file || !Storage::disk('local')->exists($file->storage_key)) {
            return $this->error('Vault file not found.', 404);
        }

        if ($file->thumbnail_key && Storage::disk('local')->exists($file->thumbnail_key)) {
            return Storage::disk('local')->response(
                $file->thumbnail_key,
                "thumb_{$file->uuid}.jpg",
                [
                    'Content-Type' => 'image/jpeg',
                    'Cache-Control' => 'no-store, private',
                ],
                'inline'
            );
        }

        if (str_starts_with(strtolower($file->mime_type), 'image/')) {
            $generatedKey = $this->generateImageThumbnail($user->uuid, $file->uuid, $file->storage_key, $file->mime_type);
            if ($generatedKey && Storage::disk('local')->exists($generatedKey)) {
                $file->update(['thumbnail_key' => $generatedKey]);

                return Storage::disk('local')->response(
                    $generatedKey,
                    "thumb_{$file->uuid}.jpg",
                    [
                        'Content-Type' => 'image/jpeg',
                        'Cache-Control' => 'no-store, private',
                    ],
                    'inline'
                );
            }
        }

        return $this->preview($request, $uuid);
    }

    public function preview(Request $request, string $uuid): StreamedResponse|JsonResponse
    {
        $file = File::where('user_id', $request->user()->id)
            ->where('is_vault', true)
            ->where('uuid', $uuid)
            ->first();

        if (!$file || !Storage::disk('local')->exists($file->storage_key)) {
            return $this->error('Vault file not found.', 404);
        }

        return Storage::disk('local')->response(
            $file->storage_key,
            $file->original_name,
            [
                'Content-Type' => $file->mime_type,
                'Cache-Control' => 'no-store, private',
            ],
            'inline'
        );
    }

    public function download(Request $request, string $uuid): StreamedResponse|JsonResponse
    {
        $user = $request->user();
        $file = File::where('user_id', $user->id)
            ->where('is_vault', true)
            ->where('uuid', $uuid)
            ->first();

        if (!$file || !Storage::disk('local')->exists($file->storage_key)) {
            return $this->error('Vault file not found.', 404);
        }

        $this->logAction($request, $user->id, 'vault.file.download', $file->uuid);

        return Storage::disk('local')->download(
            $file->storage_key,
            $file->original_name,
            [
                'Content-Type' => $file->mime_type,
                'Cache-Control' => 'no-store, private',
            ]
        );
    }

    public function update(Request $request, string $uuid): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'folder_id' => ['sometimes', 'nullable', 'uuid'],
        ]);

        $user = $request->user();
        $file = File::where('user_id', $user->id)
            ->where('is_vault', true)
            ->where('uuid', $uuid)
            ->first();

        if (!$file) {
            return $this->error('Vault file not found.', 404);
        }

        if (array_key_exists('folder_id', $validated)) {
            if (is_null($validated['folder_id'])) {
                $file->folder_id = null;
            } else {
                $targetFolder = Folder::where('user_id', $user->id)
                    ->where('is_vault', true)
                    ->where('uuid', $validated['folder_id'])
                    ->first();

                if (!$targetFolder) {
                    return $this->error('Destination vault folder not found.', 404);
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

        $this->logAction($request, $user->id, 'vault.file.update', $file->uuid);

        return $this->success([
            'file' => $file->toApiArray(false),
        ], 'Vault file updated successfully.');
    }

    public function destroy(Request $request, string $uuid): JsonResponse
    {
        $user = $request->user();
        $file = File::where('user_id', $user->id)
            ->where('is_vault', true)
            ->where('uuid', $uuid)
            ->first();

        if (!$file) {
            return $this->error('Vault file not found.', 404);
        }

        $freedBytes = 0;

        DB::transaction(function () use ($file, $user, &$freedBytes) {
            $freedBytes = $this->wipeFileFromDisk($file);
            if ($freedBytes > 0) {
                $user->decrement('storage_used_bytes', min($user->storage_used_bytes, $freedBytes));
            }
        });

        $user->refresh();
        $this->logAction($request, $user->id, 'vault.file.delete_permanent', $uuid);

        return $this->success([
            'freed_bytes' => $freedBytes,
            'storage_used_bytes' => $user->storage_used_bytes,
        ], 'Vault file permanently deleted.');
    }

    public function bulkDelete(Request $request): JsonResponse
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
            return $this->error('No vault files or folders selected.', 422);
        }

        $user = $request->user();
        $freedBytes = 0;
        $deletedCount = 0;

        DB::transaction(function () use ($user, $fileIds, $folderIds, &$freedBytes, &$deletedCount) {
            if (!empty($fileIds)) {
                $files = File::where('user_id', $user->id)
                    ->where('is_vault', true)
                    ->whereIn('uuid', $fileIds)
                    ->get();

                foreach ($files as $file) {
                    $freedBytes += $this->wipeFileFromDisk($file);
                    $deletedCount++;
                }
            }

            if (!empty($folderIds)) {
                $folders = Folder::where('user_id', $user->id)
                    ->where('is_vault', true)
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
        $this->logAction($request, $user->id, 'vault.bulk.delete_permanent', $user->uuid, [
            'deleted_files' => $deletedCount,
            'freed_bytes' => $freedBytes,
        ]);

        return $this->success([
            'deleted_files_count' => $deletedCount,
            'freed_bytes' => $freedBytes,
            'storage_used_bytes' => $user->storage_used_bytes,
        ], 'Selected vault items permanently deleted.');
    }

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
        $white = imagecolorallocate($thumb, 255, 255, 255);
        imagefill($thumb, 0, 0, $white);
        imagecopyresampled($thumb, $image, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

        $thumbDir = "users/{$userUuid}/vault/thumbs";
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
        }

        $file->forceDelete();

        return $freed;
    }

    private function forceDeleteFolderRecursive(Folder $folder, int &$deletedFilesCount): int
    {
        $freed = 0;

        foreach ($folder->files()->withTrashed()->get() as $file) {
            $freed += $this->wipeFileFromDisk($file);
            $deletedFilesCount++;
        }

        foreach ($folder->children()->withTrashed()->get() as $child) {
            $freed += $this->forceDeleteFolderRecursive($child, $deletedFilesCount);
        }

        $folder->forceDelete();

        return $freed;
    }
}
