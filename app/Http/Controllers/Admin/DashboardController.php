<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $type = strtolower(trim((string) $request->query('type', 'all')));
        $perPage = in_array((int) $request->query('per_page', 10), [10, 25, 50], true)
            ? (int) $request->query('per_page', 10)
            : 10;

        $totalUsers = Schema::hasTable('users') ? DB::table('users')->count() : 0;
        $activeUsers = (Schema::hasTable('users') && Schema::hasColumn('users', 'is_active'))
            ? DB::table('users')->where('is_active', true)->count()
            : $totalUsers;

        $fileTable = Schema::hasTable('files')
            ? 'files'
            : (Schema::hasTable('file_items') ? 'file_items' : null);

        $totalFiles = $fileTable ? DB::table($fileTable)->count() : 0;
        $totalFolders = Schema::hasTable('folders') ? DB::table('folders')->count() : 0;

        $totalStorageBytes = 0;
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'storage_used_bytes')) {
            $totalStorageBytes = (int) DB::table('users')->sum('storage_used_bytes');
        } elseif ($fileTable && Schema::hasColumn($fileTable, 'size_bytes')) {
            $totalStorageBytes = (int) DB::table($fileTable)->sum('size_bytes');
        }

        if ($fileTable) {
            $query = DB::table($fileTable);

            if ($search !== '') {
                $query->where(function ($sub) use ($search, $fileTable) {
                    if (Schema::hasColumn($fileTable, 'original_name')) {
                        $sub->orWhere('original_name', 'like', "%{$search}%");
                    }
                    if (Schema::hasColumn($fileTable, 'name')) {
                        $sub->orWhere('name', 'like', "%{$search}%");
                    }
                    if (Schema::hasColumn($fileTable, 'mime_type')) {
                        $sub->orWhere('mime_type', 'like', "%{$search}%");
                    }
                });
            }

            if ($type !== '' && $type !== 'all') {
                $query->where(function ($sub) use ($type, $fileTable) {
                    if (Schema::hasColumn($fileTable, 'category')) {
                        $sub->orWhere('category', $type);
                    }
                    if ($type === 'image' && Schema::hasColumn($fileTable, 'mime_type')) {
                        $sub->orWhere('mime_type', 'like', 'image/%');
                    } elseif ($type === 'pdf' && Schema::hasColumn($fileTable, 'extension')) {
                        $sub->orWhere('extension', 'pdf');
                    } elseif ($type === 'video' && Schema::hasColumn($fileTable, 'mime_type')) {
                        $sub->orWhere('mime_type', 'like', 'video/%');
                    } elseif ($type === 'audio' && Schema::hasColumn($fileTable, 'mime_type')) {
                        $sub->orWhere('mime_type', 'like', 'audio/%');
                    }
                });
            }

            $recentFiles = $query->orderByDesc('id')->paginate($perPage)->withQueryString();
        } else {
            $recentFiles = new LengthAwarePaginator([], 0, $perPage);
        }

        return view('admin.dashboard', compact(
            'totalUsers',
            'activeUsers',
            'totalFiles',
            'totalFolders',
            'totalStorageBytes',
            'recentFiles',
            'search',
            'type',
            'perPage'
        ));
    }
}
