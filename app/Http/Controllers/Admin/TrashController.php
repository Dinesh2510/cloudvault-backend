<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class TrashController extends Controller
{
    private function fileTable(): string
    {
        if (Schema::hasTable('files')) return 'files';
        if (Schema::hasTable('file_items')) return 'file_items';
        return 'files';
    }

    private function findTrashedFile(string $fileId): ?object
    {
        $table = $this->fileTable();

        return DB::table($table)
            ->where(function ($q) use ($fileId, $table) {
                $q->where('id', $fileId);
                if (Schema::hasColumn($table, 'uuid')) {
                    $q->orWhere('uuid', $fileId);
                }
            })
            ->when(Schema::hasColumn($table, 'deleted_at'), fn ($q) => $q->whereNotNull('deleted_at'))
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

    private function permanentlyDeleteRecord(object $file, string $table): void
    {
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
    }

    public function index(): View
    {
        $table = $this->fileTable();
        $hasDeletedAt = Schema::hasColumn($table, 'deleted_at');

        $items = $hasDeletedAt
            ? DB::table($table)
                ->leftJoin('users', "{$table}.user_id", '=', 'users.id')
                ->whereNotNull("{$table}.deleted_at")
                ->select("{$table}.*", 'users.name as user_name', 'users.email as user_email')
                ->orderByDesc("{$table}.deleted_at")
                ->paginate(25)
            : collect();

        return view('admin.trash.index', compact('items', 'hasDeletedAt'));
    }

    public function restore(string $fileId): RedirectResponse
    {
        $table = $this->fileTable();
        abort_unless(Schema::hasColumn($table, 'deleted_at'), 422, 'Trash requires deleted_at column on files table.');

        $file = $this->findTrashedFile($fileId);
        abort_if(!$file, 404, 'Trashed file not found.');

        DB::table($table)
            ->where('id', $file->id)
            ->update([
                'deleted_at' => null,
                'updated_at' => now(),
            ]);

        return back()->with('status', 'File restored from trash.');
    }

    public function restoreAll(): RedirectResponse
    {
        $table = $this->fileTable();
        abort_unless(Schema::hasColumn($table, 'deleted_at'), 422, 'Trash requires deleted_at column on files table.');

        $count = DB::table($table)
            ->whereNotNull('deleted_at')
            ->update([
                'deleted_at' => null,
                'updated_at' => now(),
            ]);

        return back()->with('status', "Restored {$count} item(s) from trash.");
    }

    public function forceDelete(string $fileId): RedirectResponse
    {
        $table = $this->fileTable();
        $file = $this->findTrashedFile($fileId);
        abort_if(!$file, 404, 'Trashed file not found.');

        DB::transaction(function () use ($file, $table) {
            $this->permanentlyDeleteRecord($file, $table);
        });

        return back()->with('status', 'File permanently deleted and storage quota updated.');
    }

    public function empty(): RedirectResponse
    {
        $table = $this->fileTable();
        abort_unless(Schema::hasColumn($table, 'deleted_at'), 422, 'Trash requires deleted_at column on files table.');

        $trashed = DB::table($table)->whereNotNull('deleted_at')->get();

        DB::transaction(function () use ($trashed, $table) {
            foreach ($trashed as $file) {
                $this->permanentlyDeleteRecord($file, $table);
            }
        });

        return back()->with('status', 'Trash emptied permanently.');
    }
}