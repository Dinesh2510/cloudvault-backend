<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Folder;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class FolderController extends Controller
{
    use ApiResponse;

    private function logAction(Request $request, int $userId, string $action, string $targetUuid): void
    {
        AuditLog::create([
            'user_id' => $userId,
            'action' => $action,
            'target_type' => 'folder',
            'target_uuid' => $targetUuid,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $parentUuid = $request->query('parent_id');
        $currentFolder = null;
        $breadcrumbs = [];

        if ($parentUuid) {
            $currentFolder = Folder::where('user_id', $user->id)
                ->where('is_vault', false)
                ->where('uuid', $parentUuid)
                ->first();

            if (!$currentFolder) {
                return $this->error('Parent folder not found.', 404);
            }

            $cursor = $currentFolder;
            while ($cursor) {
                array_unshift($breadcrumbs, [
                    'id' => $cursor->uuid,
                    'name' => $cursor->name,
                ]);
                $cursor = $cursor->parent;
            }
        }

        $parentId = $currentFolder?->id;

        $folders = Folder::with('parent')
            ->where('user_id', $user->id)
            ->where('is_vault', false)
            ->where('parent_folder_id', $parentId)
            ->orderBy('name')
            ->get()
            ->map(fn (Folder $folder) => $folder->toApiArray());

        $favoriteIds = $user->favoriteFiles()->pluck('files.id')->flip();

        $files = $user->files()
            ->with('folder')
            ->where('is_vault', false)
            ->where('folder_id', $parentId)
            ->orderBy('original_name')
            ->get()
            ->map(fn ($file) => $file->toApiArray($favoriteIds->has($file->id)));

        return $this->success([
            'current_folder' => $currentFolder?->toApiArray(),
            'breadcrumbs' => $breadcrumbs,
            'folders' => $folders,
            'files' => $files,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'parent_id' => ['nullable', 'uuid'],
        ]);

        $user = $request->user();
        $parentFolder = null;

        if (!empty($validated['parent_id'])) {
            $parentFolder = Folder::where('user_id', $user->id)
                ->where('is_vault', false)
                ->where('uuid', $validated['parent_id'])
                ->first();

            if (!$parentFolder) {
                return $this->error('Parent folder not found.', 404);
            }
        }

        $exists = Folder::where('user_id', $user->id)
            ->where('is_vault', false)
            ->where('parent_folder_id', $parentFolder?->id)
            ->where('name', trim($validated['name']))
            ->exists();

        if ($exists) {
            return $this->error('A folder with this name already exists here.', 422);
        }

        $folder = Folder::create([
            'user_id' => $user->id,
            'parent_folder_id' => $parentFolder?->id,
            'is_vault' => false,
            'name' => trim($validated['name']),
        ]);

        $folder->load('parent');
        $this->logAction($request, $user->id, 'folder.create', $folder->uuid);

        return $this->success([
            'folder' => $folder->toApiArray(),
        ], 'Folder created successfully.', 201);
    }

    public function update(Request $request, string $uuid): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'parent_id' => ['sometimes', 'nullable', 'uuid'],
        ]);

        $user = $request->user();
        $folder = Folder::where('user_id', $user->id)
            ->where('is_vault', false)
            ->where('uuid', $uuid)
            ->first();

        if (!$folder) {
            return $this->error('Folder not found.', 404);
        }

        $newParentId = $folder->parent_folder_id;

        if (array_key_exists('parent_id', $validated)) {
            if (is_null($validated['parent_id'])) {
                $newParentId = null;
            } else {
                $targetParent = Folder::where('user_id', $user->id)
                    ->where('is_vault', false)
                    ->where('uuid', $validated['parent_id'])
                    ->first();

                if (!$targetParent) {
                    return $this->error('Destination folder not found.', 404);
                }

                $check = $targetParent;
                while ($check) {
                    if ($check->id === $folder->id) {
                        return $this->error('Cannot move a folder inside itself.', 422);
                    }
                    $check = $check->parent;
                }

                $newParentId = $targetParent->id;
            }
        }

        $newName = isset($validated['name']) ? trim($validated['name']) : $folder->name;

        $duplicate = Folder::where('user_id', $user->id)
            ->where('is_vault', false)
            ->where('parent_folder_id', $newParentId)
            ->where('name', $newName)
            ->where('id', '!=', $folder->id)
            ->exists();

        if ($duplicate) {
            return $this->error('A folder with this name already exists in the destination.', 422);
        }

        $folder->update([
            'name' => $newName,
            'parent_folder_id' => $newParentId,
        ]);

        $folder->load('parent');
        $this->logAction($request, $user->id, 'folder.update', $folder->uuid);

        return $this->success([
            'folder' => $folder->toApiArray(),
        ], 'Folder updated successfully.');
    }

    public function destroy(Request $request, string $uuid): JsonResponse
    {
        $user = $request->user();
        $folder = Folder::where('user_id', $user->id)
            ->where('is_vault', false)
            ->where('uuid', $uuid)
            ->first();

        if (!$folder) {
            return $this->error('Folder not found.', 404);
        }

        $this->softDeleteRecursive($folder);
        $this->logAction($request, $user->id, 'folder.trash', $folder->uuid);

        return $this->success(null, 'Folder moved to trash.');
    }

    public function restore(Request $request, string $uuid): JsonResponse
    {
        $user = $request->user();
        $folder = Folder::onlyTrashed()
            ->where('user_id', $user->id)
            ->where('is_vault', false)
            ->where('uuid', $uuid)
            ->first();

        if (!$folder) {
            return $this->error('Trashed folder not found.', 404);
        }

        if ($folder->parent_folder_id && Folder::withTrashed()->find($folder->parent_folder_id)?->trashed()) {
            $folder->parent_folder_id = null;
            $folder->save();
        }

        $this->restoreRecursive($folder);
        $folder->load('parent');
        $this->logAction($request, $user->id, 'folder.restore', $folder->uuid);

        return $this->success([
            'folder' => $folder->toApiArray(),
        ], 'Folder restored successfully.');
    }

    public function forceDestroy(Request $request, string $uuid): JsonResponse
    {
        $user = $request->user();
        $folder = Folder::onlyTrashed()
            ->where('user_id', $user->id)
            ->where('is_vault', false)
            ->where('uuid', $uuid)
            ->first();

        if (!$folder) {
            return $this->error('Trashed folder not found.', 404);
        }

        $freedBytes = 0;

        DB::transaction(function () use ($folder, $user, &$freedBytes) {
            $freedBytes = $this->forceDeleteRecursive($folder);
            if ($freedBytes > 0) {
                $user->decrement('storage_used_bytes', min($user->storage_used_bytes, $freedBytes));
            }
        });

        $this->logAction($request, $user->id, 'folder.delete_permanent', $uuid);

        return $this->success([
            'freed_bytes' => $freedBytes,
        ], 'Folder permanently deleted.');
    }

    private function softDeleteRecursive(Folder $folder): void
    {
        foreach ($folder->children as $child) {
            $this->softDeleteRecursive($child);
        }
        $folder->files()->delete();
        $folder->delete();
    }

    private function restoreRecursive(Folder $folder): void
    {
        $folder->restore();
        $folder->files()->onlyTrashed()->restore();
        foreach ($folder->children()->onlyTrashed()->get() as $child) {
            $this->restoreRecursive($child);
        }
    }

    private function forceDeleteRecursive(Folder $folder): int
    {
        $bytes = 0;

        foreach ($folder->children()->withTrashed()->get() as $child) {
            $bytes += $this->forceDeleteRecursive($child);
        }

        foreach ($folder->files()->withTrashed()->get() as $file) {
            if ($file->storage_key && Storage::disk('local')->exists($file->storage_key)) {
                Storage::disk('local')->delete($file->storage_key);
            }
            if ($file->thumbnail_key && Storage::disk('local')->exists($file->thumbnail_key)) {
                Storage::disk('local')->delete($file->thumbnail_key);
            }
            $bytes += $file->size_bytes;
            $file->forceDelete();
        }

        $folder->forceDelete();

        return $bytes;
    }
}
