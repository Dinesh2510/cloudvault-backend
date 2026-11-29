<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    private function fileTable(): ?string
    {
        if (Schema::hasTable('files')) return 'files';
        if (Schema::hasTable('file_items')) return 'file_items';
        return null;
    }

    private function revokeUserTokens(int|string $userId): void
    {
        if (!Schema::hasTable('personal_access_tokens')) {
            return;
        }

        $modelClass = config('auth.providers.users.model', 'App\\Models\\User');
        $shortClass = class_basename($modelClass);

        DB::table('personal_access_tokens')
            ->where('tokenable_id', $userId)
            ->whereIn('tokenable_type', array_values(array_unique([$modelClass, $shortClass, 'User', 'App\\Models\\User'])))
            ->delete();
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('status', 'all'));
        $perPage = in_array((int) $request->query('per_page', 15), [10, 15, 25, 50], true)
            ? (int) $request->query('per_page', 15)
            : 15;

        $users = DB::table('users')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when(Schema::hasColumn('users', 'is_active') && $status === 'active', function ($q) {
                $q->where('is_active', true);
            })
            ->when(Schema::hasColumn('users', 'is_active') && $status === 'suspended', function ($q) {
                $q->where('is_active', false);
            })
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.users.index', compact('users', 'search', 'status', 'perPage'));
    }

    public function show(Request $request, int|string $userId): View
    {
        $user = DB::table('users')->where('id', $userId)->first();
        abort_if(!$user, 404, 'User not found.');

        $perPage = in_array((int) $request->query('per_page', 10), [10, 25, 50], true)
            ? (int) $request->query('per_page', 10)
            : 10;

        $folders = Schema::hasTable('folders')
            ? DB::table('folders')->where('user_id', $user->id)->orderBy('name')->get()
            : collect();

        $fileTable = $this->fileTable();
        if ($fileTable) {
            $files = DB::table($fileTable)
                ->where('user_id', $user->id)
                ->orderByDesc('id')
                ->paginate($perPage)
                ->withQueryString();
        } else {
            $files = new LengthAwarePaginator([], 0, $perPage);
        }

        return view('admin.users.show', compact('user', 'folders', 'files', 'perPage'));
    }

    public function updateQuota(Request $request, int|string $userId): RedirectResponse
    {
        $data = $request->validate([
            'quota_mb' => ['required', 'numeric', 'min:10', 'max:1048576'],
        ]);

        $quotaBytes = (int) round($data['quota_mb'] * 1024 * 1024);

        if (Schema::hasColumn('users', 'storage_limit_bytes')) {
            DB::table('users')->where('id', $userId)->update([
                'storage_limit_bytes' => $quotaBytes,
            ]);
        }

        return back()->with('status', 'User storage quota updated.');
    }

    public function toggleStatus(int|string $userId): RedirectResponse
    {
        if (!Schema::hasColumn('users', 'is_active')) {
            return back()->withErrors(['status' => 'Users table does not have an is_active column.']);
        }

        $user = DB::table('users')->where('id', $userId)->first();
        abort_if(!$user, 404);

        $nextActive = !((bool) ($user->is_active ?? true));

        DB::table('users')->where('id', $userId)->update([
            'is_active' => $nextActive,
        ]);

        if (!$nextActive) {
            $this->revokeUserTokens($user->id);
        }

        return back()->with(
            'status',
            $nextActive ? 'User account activated.' : 'User suspended and active API tokens revoked.'
        );
    }

    public function destroy(int|string $userId): RedirectResponse
    {
        $user = DB::table('users')->where('id', $userId)->first();
        abort_if(!$user, 404, 'User not found.');

        DB::transaction(function () use ($user) {
            $disk = Storage::disk('local');
            foreach (["vault/{$user->id}", "private/vault/{$user->id}"] as $dir) {
                if ($disk->exists($dir)) {
                    $disk->deleteDirectory($dir);
                }
            }

            foreach (['files', 'file_items', 'folders'] as $tbl) {
                if (Schema::hasTable($tbl) && Schema::hasColumn($tbl, 'user_id')) {
                    DB::table($tbl)->where('user_id', $user->id)->delete();
                }
            }

            $this->revokeUserTokens($user->id);

            DB::table('users')->where('id', $user->id)->delete();
        });

        return redirect()
            ->route('admin.users.index')
            ->with('status', "User {$user->email}, vault files, and tokens deleted.");
    }
}