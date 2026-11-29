<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class StorageController extends Controller
{
    private function fileTable(): string
    {
        if (Schema::hasTable('files')) return 'files';
        if (Schema::hasTable('file_items')) return 'file_items';
        return 'files';
    }

    public function index(): View
    {
        $fileTable = $this->fileTable();
        $hasDeletedAt = Schema::hasColumn($fileTable, 'deleted_at');

        $totalCapacityBytes = (int) (config('cloudvault.total_storage_bytes') ?? (1024 * 1024 * 1024 * 1024));

        $usedBytes = Schema::hasColumn('users', 'storage_used_bytes')
            ? (int) DB::table('users')->sum('storage_used_bytes')
            : (int) DB::table($fileTable)
                ->when($hasDeletedAt, fn ($q) => $q->whereNull('deleted_at'))
                ->sum('size_bytes');

        $availableBytes = max(0, $totalCapacityBytes - $usedBytes);

        $users = DB::table('users')
            ->select(
                'id',
                'name',
                'email',
                Schema::hasColumn('users', 'storage_used_bytes') ? 'storage_used_bytes' : DB::raw('0 as storage_used_bytes'),
                Schema::hasColumn('users', 'storage_limit_bytes') ? 'storage_limit_bytes' : DB::raw('0 as storage_limit_bytes')
            )
            ->orderByDesc('storage_used_bytes')
            ->paginate(20);

        $largestFiles = DB::table($fileTable)
            ->leftJoin('users', "{$fileTable}.user_id", '=', 'users.id')
            ->when($hasDeletedAt, fn ($q) => $q->whereNull("{$fileTable}.deleted_at"))
            ->select(
                "{$fileTable}.id",
                "{$fileTable}.original_name",
                "{$fileTable}.size_bytes",
                "{$fileTable}.mime_type",
                "{$fileTable}.created_at",
                'users.name as user_name',
                'users.email as user_email'
            )
            ->orderByDesc("{$fileTable}.size_bytes")
            ->limit(10)
            ->get();

        return view('admin.storage.index', compact(
            'totalCapacityBytes',
            'usedBytes',
            'availableBytes',
            'users',
            'largestFiles'
        ));
    }
}