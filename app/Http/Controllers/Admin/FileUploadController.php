<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileUploadController extends Controller
{
    private function fileTable(): string
    {
        if (Schema::hasTable('files')) return 'files';
        if (Schema::hasTable('file_items')) return 'file_items';
        return 'files';
    }

    private function folderTable(): ?string
    {
        if (Schema::hasTable('folders')) return 'folders';
        return null;
    }

    private function findFileRecord(string $fileId): ?object
    {
        $table = $this->fileTable();

        return DB::table($table)
            ->where(function ($q) use ($fileId, $table) {
                $q->where('id', $fileId);
                if (Schema::hasColumn($table, 'uuid')) {
                    $q->orWhere('uuid', $fileId);
                }
            })
            ->first();
    }

    private function resolveDiskFilePath(object $file): ?string
    {
        $storagePath = $file->storage_key ?? ($file->storage_path ?? ($file->path ?? null));
        if (!$storagePath) {
            return null;
        }

        $disk = Storage::disk('local');
        if ($disk->exists($storagePath)) {
            return $storagePath;
        }

        if (str_starts_with($storagePath, 'private/') && $disk->exists(substr($storagePath, 8))) {
            return substr($storagePath, 8);
        }

        return null;
    }

    private function mapCategory(string $extension, string $mimeType): string
    {
        $ext = strtolower($extension);
        $mime = strtolower($mimeType);

        if (str_starts_with($mime, 'image/') || in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'heic'], true)) {
            return 'image';
        }
        if (str_starts_with($mime, 'video/') || in_array($ext, ['mp4', 'mkv', 'avi', 'mov', 'webm'], true)) {
            return 'video';
        }
        if (str_starts_with($mime, 'audio/') || in_array($ext, ['mp3', 'wav', 'aac', 'm4a', 'flac', 'ogg'], true)) {
            return 'audio';
        }
        if (in_array($ext, ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv'], true)) {
            return 'document';
        }
        return 'other';
    }

    private function currentPolicy(): array
    {
        $rows = Schema::hasTable('settings')
            ? DB::table('settings')->pluck('value', 'key')
            : collect();

        $maxUploadMb = (int) ($rows->get('max_upload_size_mb') ?: 512);
        $defaultQuotaMb = (int) ($rows->get('default_storage_limit_mb') ?: 5120);
        $rawAllowed = (string) ($rows->get('allowed_file_types') ?: 'jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv,zip,mp4,mp3');

        $allowedExtensions = array_values(array_filter(array_map(
            static fn (string $ext): string => strtolower(ltrim(trim($ext), '.')),
            explode(',', $rawAllowed)
        )));

        return [
            'max_upload_bytes' => max(1, $maxUploadMb) * 1024 * 1024,
            'default_quota_bytes' => max(1, $defaultQuotaMb) * 1024 * 1024,
            'allowed_extensions' => $allowedExtensions,
        ];
    }

    public function uploadForm(): View
    {
        $users = DB::table('users')->orderBy('name')->get();
        $folders = Schema::hasTable('folders')
            ? DB::table('folders')->orderBy('name')->get()
            : collect();

        return view('admin.upload-for-user', compact('users', 'folders'));
    }

    public function uploadForUser(Request $request): RedirectResponse
    {
        $policy = $this->currentPolicy();
        $maxUploadKb = max(1, (int) ceil($policy['max_upload_bytes'] / 1024));

        $data = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'folder_id' => ['nullable'],
            'files' => ['required', 'array', 'min:1'],
            'files.*' => ['required', 'file', "max:{$maxUploadKb}"],
        ]);

        $targetUser = DB::table('users')->where('id', $data['user_id'])->first();
        abort_if(!$targetUser, 404, 'Target user not found.');

        $folderId = $data['folder_id'] ?: null;
        if ($folderId !== null && ($folderTable = $this->folderTable())) {
            $folderExists = DB::table($folderTable)
                ->where('id', $folderId)
                ->where('user_id', $targetUser->id)
                ->exists();
            abort_unless($folderExists, 404, 'Selected folder does not belong to this user.');
        }

        $uploadedFiles = $request->file('files', []);
        $batchBytes = 0;

        foreach ($uploadedFiles as $uploaded) {
            $originalName = $uploaded->getClientOriginalName();
            $ext = strtolower($uploaded->getClientOriginalExtension() ?: pathinfo($originalName, PATHINFO_EXTENSION));
            $size = (int) $uploaded->getSize();

            if ($size > $policy['max_upload_bytes']) {
                return back()->withErrors(['files' => "\"{$originalName}\" exceeds the maximum allowed upload size."]);
            }

            if (!empty($policy['allowed_extensions']) && ($ext === '' || !in_array($ext, $policy['allowed_extensions'], true))) {
                return back()->withErrors(['files' => "File extension \".{$ext}\" is not allowed in Settings."]);
            }

            $batchBytes += $size;
        }

        if (Schema::hasColumn('users', 'storage_used_bytes')) {
            $usedBytes = (int) ($targetUser->storage_used_bytes ?? 0);
            $limitBytes = (Schema::hasColumn('users', 'storage_limit_bytes') && (int) ($targetUser->storage_limit_bytes ?? 0) > 0)
                ? (int) $targetUser->storage_limit_bytes
                : $policy['default_quota_bytes'];

            if (($usedBytes + $batchBytes) > $limitBytes) {
                return back()->withErrors(['files' => 'Upload exceeds this user\'s available storage quota.']);
            }
        }

        $table = $this->fileTable();

        DB::transaction(function () use ($uploadedFiles, $targetUser, $folderId, $table) {
            $addedBytes = 0;

            foreach ($uploadedFiles as $uploaded) {
                $originalName = $uploaded->getClientOriginalName();
                $extension = strtolower(
                    $uploaded->getClientOriginalExtension()
                        ?: pathinfo($originalName, PATHINFO_EXTENSION)
                );
                $mimeType = $uploaded->getClientMimeType() ?: 'application/octet-stream';
                $sizeBytes = (int) $uploaded->getSize();
                $uuid = (string) Str::uuid();
                $storedName = $uuid . ($extension ? ".{$extension}" : '');
                $diskPath = "vault/{$targetUser->id}/{$storedName}";

                Storage::disk('local')->putFileAs("vault/{$targetUser->id}", $uploaded, $storedName);

                $row = [
                    'uuid' => $uuid,
                    'user_id' => $targetUser->id,
                    'folder_id' => $folderId,
                    'original_name' => $originalName,
                    'extension' => $extension,
                    'mime_type' => $mimeType,
                    'size_bytes' => $sizeBytes,
                    'storage_key' => $diskPath,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                if (Schema::hasColumn($table, 'name')) $row['name'] = $originalName;
                if (Schema::hasColumn($table, 'category')) $row['category'] = $this->mapCategory($extension, $mimeType);
                if (Schema::hasColumn($table, 'storage_path')) $row['storage_path'] = $diskPath;
                if (Schema::hasColumn($table, 'path')) $row['path'] = $diskPath;

                DB::table($table)->insert($row);
                $addedBytes += $sizeBytes;
            }

            if ($addedBytes > 0 && Schema::hasColumn('users', 'storage_used_bytes')) {
                DB::table('users')->where('id', $targetUser->id)->increment('storage_used_bytes', $addedBytes);
            }
        });

        return back()->with('status', "Uploaded file(s) to {$targetUser->email}.");
    }

    public function previewFile(string $fileId): StreamedResponse
    {
        $file = $this->findFileRecord($fileId);
        abort_if(!$file, 404, 'File not found.');

        $resolvedPath = $this->resolveDiskFilePath($file);
        abort_if(!$resolvedPath, 404, 'Stored file not found on disk.');

        $disk = Storage::disk('local');
        $filename = $file->original_name ?? ($file->name ?? basename($resolvedPath));
        $mime = $file->mime_type ?? ($disk->mimeType($resolvedPath) ?: 'application/octet-stream');

        return $disk->response($resolvedPath, $filename, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="' . addslashes($filename) . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        ]);
    }

    public function deleteFile(Request $request, string $fileId): RedirectResponse
    {
        $table = $this->fileTable();
        $file = $this->findFileRecord($fileId);
        abort_if(!$file, 404, 'File not found.');

        $force = $request->boolean('force', false);

        if (!$force && Schema::hasColumn($table, 'deleted_at')) {
            DB::table($table)
                ->where('id', $file->id)
                ->update([
                    'deleted_at' => now(),
                    'updated_at' => now(),
                ]);

            return back()->with('status', 'File moved to Trash.');
        }

        DB::transaction(function () use ($file, $table) {
            $sizeBytes = (int) ($file->size_bytes ?? 0);
            $resolvedPath = $this->resolveDiskFilePath($file);

            if ($resolvedPath && Storage::disk('local')->exists($resolvedPath)) {
                Storage::disk('local')->delete($resolvedPath);
            }

            DB::table($table)->where('id', $file->id)->delete();

            if ($sizeBytes > 0 && isset($file->user_id) && Schema::hasColumn('users', 'storage_used_bytes')) {
                $owner = DB::table('users')->where('id', $file->user_id)->first();
                if ($owner) {
                    $nextUsed = max(0, (int) ($owner->storage_used_bytes ?? 0) - $sizeBytes);
                    DB::table('users')->where('id', $owner->id)->update(['storage_used_bytes' => $nextUsed]);
                }
            }
        });

        return back()->with('status', 'File permanently deleted and storage quota updated.');
    }

    public function browse(Request $request): View
    {
        $users = DB::table('users')->orderBy('name')->get();
        $selectedUserId = $request->filled('user_id')
            ? $request->integer('user_id')
            : ($users->first()->id ?? null);

        $folderId = $request->filled('folder_id') ? $request->integer('folder_id') : null;
        $search = trim((string) $request->input('q', ''));
        $viewMode = in_array($request->input('view'), ['grid', 'list'], true)
            ? $request->input('view')
            : 'grid';

        $folderTable = $this->folderTable();
        $fileTable = $this->fileTable();

        $folders = collect();
        $allFolders = collect();
        $currentFolder = null;
        $files = collect();

        if ($selectedUserId) {
            if ($folderTable) {
                $folderQuery = DB::table($folderTable)
                    ->where('user_id', $selectedUserId);

                if (Schema::hasColumn($folderTable, 'deleted_at')) {
                    $folderQuery->whereNull('deleted_at');
                }

                $allFolders = (clone $folderQuery)->orderBy('name')->get();

                if ($folderId) {
                    $currentFolder = (clone $folderQuery)->where('id', $folderId)->first();
                    abort_if(!$currentFolder, 404, 'Folder not found for this user.');
                }

                $parentCol = Schema::hasColumn($folderTable, 'parent_id')
                    ? 'parent_id'
                    : (Schema::hasColumn($folderTable, 'folder_id') ? 'folder_id' : null);

                if ($parentCol) {
                    $folders = (clone $folderQuery)
                        ->when($search === '', fn ($q) => $q->where($parentCol, $currentFolder?->id))
                        ->when($search !== '', fn ($q) => $q->where('name', 'like', '%' . $search . '%'))
                        ->orderBy('name')
                        ->get();
                } elseif ($search === '') {
                    $folders = $allFolders;
                }
            }

            $fileQuery = DB::table($fileTable)->where('user_id', $selectedUserId);

            if (Schema::hasColumn($fileTable, 'deleted_at')) {
                $fileQuery->whereNull('deleted_at');
            }

            if ($search !== '') {
                $fileQuery->where(function ($q) use ($fileTable, $search) {
                    $q->where('original_name', 'like', '%' . $search . '%');
                    if (Schema::hasColumn($fileTable, 'name')) {
                        $q->orWhere('name', 'like', '%' . $search . '%');
                    }
                });
            } elseif (Schema::hasColumn($fileTable, 'folder_id')) {
                if ($currentFolder) {
                    $fileQuery->where('folder_id', $currentFolder->id);
                } else {
                    $fileQuery->whereNull('folder_id');
                }
            }

            $files = $fileQuery
                ->orderByDesc('id')
                ->paginate(24)
                ->withQueryString();
        }

        return view('admin.files.browse', compact(
            'users',
            'selectedUserId',
            'folderId',
            'currentFolder',
            'folders',
            'allFolders',
            'files',
            'search',
            'viewMode'
        ));
    }

    public function createFolder(Request $request): RedirectResponse
    {
        $folderTable = $this->folderTable();
        abort_if(!$folderTable, 404, 'Folders table does not exist.');

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'parent_id' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'max:255', 'regex:/^[^\/\\\\]+$/'],
        ]);

        $parentId = !empty($validated['parent_id']) ? (int) $validated['parent_id'] : null;

        if ($parentId) {
            $parentFolder = DB::table($folderTable)
                ->where('id', $parentId)
                ->where('user_id', $validated['user_id'])
                ->first();
            abort_if(!$parentFolder, 404, 'Parent folder not found for this user.');
        }

        $name = trim($validated['name']);

        $row = [
            'user_id' => (int) $validated['user_id'],
            'name' => $name,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        if (Schema::hasColumn($folderTable, 'parent_id')) {
            $row['parent_id'] = $parentId;
        } elseif (Schema::hasColumn($folderTable, 'folder_id')) {
            $row['folder_id'] = $parentId;
        }

        DB::table($folderTable)->insert($row);

        return back()->with('status', "Folder \"{$name}\" created.");
    }

    public function rename(Request $request, string $fileId): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'regex:/^[^\/\\\\]+$/'],
        ]);

        $file = $this->findFileRecord($fileId);
        abort_if(!$file, 404, 'File not found.');

        $table = $this->fileTable();
        $newName = trim($validated['name']);
        $currentExt = strtolower((string) ($file->extension ?? pathinfo($file->original_name ?? '', PATHINFO_EXTENSION)));

        if ($currentExt !== '' && !str_ends_with(strtolower($newName), '.' . $currentExt)) {
            $newName .= '.' . $currentExt;
        }

        $update = [
            'original_name' => $newName,
            'updated_at' => now(),
        ];

        if (Schema::hasColumn($table, 'name')) {
            $update['name'] = $newName;
        }

        DB::table($table)->where('id', $file->id)->update($update);

        return back()->with('status', "Renamed to \"{$newName}\".");
    }

    public function move(Request $request, string $fileId): RedirectResponse
    {
        $validated = $request->validate([
            'folder_id' => ['nullable', 'integer'],
        ]);

        $file = $this->findFileRecord($fileId);
        abort_if(!$file, 404, 'File not found.');

        $table = $this->fileTable();
        abort_unless(Schema::hasColumn($table, 'folder_id'), 422, 'Files table does not support folder_id.');

        $targetFolderId = !empty($validated['folder_id']) ? (int) $validated['folder_id'] : null;

        if ($targetFolderId && ($folderTable = $this->folderTable())) {
            $folder = DB::table($folderTable)
                ->where('id', $targetFolderId)
                ->where('user_id', $file->user_id)
                ->first();
            abort_if(!$folder, 404, 'Target folder does not belong to this user.');
        }

        DB::table($table)
            ->where('id', $file->id)
            ->update([
                'folder_id' => $targetFolderId,
                'updated_at' => now(),
            ]);

        return back()->with('status', 'File moved successfully.');
    }

    public function download(string $fileId): StreamedResponse
    {
        $file = $this->findFileRecord($fileId);
        abort_if(!$file, 404, 'File not found.');

        $resolvedPath = $this->resolveDiskFilePath($file);
        abort_if(!$resolvedPath, 404, 'Stored file not found on disk.');

        $disk = Storage::disk('local');
        $filename = $file->original_name ?? ($file->name ?? basename($resolvedPath));
        $mime = $file->mime_type ?? ($disk->mimeType($resolvedPath) ?: 'application/octet-stream');

        return $disk->download($resolvedPath, $filename, [
            'Content-Type' => $mime,
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        ]);
    }
}