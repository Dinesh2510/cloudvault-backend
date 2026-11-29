@extends('admin.layouts.app')

@php
    $userLabel = $user->name ?? ($user->email ?? ('User #' . ($user->id ?? '')));
@endphp

@section('title', 'User Vault')
@section('heading', 'Vault: ' . $userLabel)
@section('subheading', 'Manage quota, status, folders, and preview user files')

@section('header_actions')
<div class="flex flex-wrap items-center gap-2">
    <a href="{{ route('admin.users.index') }}" class="rounded-xl bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-700 px-3.5 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200">
        ← All Users
    </a>
    <a href="{{ route('admin.upload.form') }}?user_id={{ $user->id }}" class="rounded-xl bg-blue-600 hover:bg-blue-700 px-3.5 py-2 text-xs font-semibold text-white">
        + Upload File
    </a>
    @if (\Illuminate\Support\Facades\Route::has('admin.users.destroy'))
        <form method="POST" action="{{ route('admin.users.destroy', $user->id) }}" onsubmit="return confirm('Delete this user, their vault files, and active tokens permanently?');" class="inline">
            @csrf
            @method('DELETE')
            <button type="submit" class="rounded-xl bg-rose-600 hover:bg-rose-700 px-3.5 py-2 text-xs font-semibold text-white">
                Delete User
            </button>
        </form>
    @endif
</div>
@endsection

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <div class="bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
        <h2 class="text-base font-bold text-slate-900 dark:text-white mb-3">Account & Storage Quota</h2>
        <div class="text-sm text-slate-700 dark:text-slate-300 space-y-1.5 mb-4">
            <div><span class="text-slate-500 dark:text-slate-400">User ID:</span> #{{ $user->id }}</div>
            <div><span class="text-slate-500 dark:text-slate-400">Email:</span> {{ $user->email ?? '-' }}</div>
            <div><span class="text-slate-500 dark:text-slate-400">Used Storage:</span> {{ number_format((($user->storage_used_bytes ?? 0) / (1024 * 1024)), 2) }} MB</div>
            <div><span class="text-slate-500 dark:text-slate-400">Current Quota:</span> {{ isset($user->storage_limit_bytes) && $user->storage_limit_bytes > 0 ? number_format(($user->storage_limit_bytes / (1024 * 1024)), 0) . ' MB' : 'Default / Unlimited' }}</div>
        </div>

        <form method="POST" action="{{ route('admin.users.quota', $user->id) }}" class="flex flex-wrap gap-2 mb-3">
            @csrf
            <input type="number" step="1" min="10" name="quota_mb"
                   value="{{ isset($user->storage_limit_bytes) && $user->storage_limit_bytes > 0 ? (int) round($user->storage_limit_bytes / (1024 * 1024)) : 1024 }}"
                   class="w-36 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm text-slate-900 dark:text-white">
            <button type="submit" class="rounded-xl bg-blue-600 hover:bg-blue-700 px-4 py-2 text-xs sm:text-sm font-semibold text-white">
                Save Quota (MB)
            </button>
        </form>

        <form method="POST" action="{{ route('admin.users.status', $user->id) }}">
            @csrf
            <button type="submit" class="rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 px-3.5 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200">
                Toggle Active / Suspended
            </button>
        </form>
    </div>

    <div class="bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
        <h2 class="text-base font-bold text-slate-900 dark:text-white mb-3">Folders ({{ $folders->count() }})</h2>
        <div class="space-y-2 max-h-64 overflow-y-auto pr-1">
            @forelse ($folders as $folder)
                <div class="px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 flex items-center justify-between text-sm">
                    <span class="text-slate-800 dark:text-slate-200 font-medium truncate">{{ $folder->name ?? 'Folder' }}</span>
                    <span class="text-xs text-slate-500 ml-2 shrink-0">ID {{ $folder->id }}</span>
                </div>
            @empty
                <div class="text-sm text-slate-500 py-4">No folders created for this user.</div>
            @endforelse
        </div>
    </div>
</div>

<div class="bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
        <h2 class="text-base font-bold text-slate-900 dark:text-white">User Files ({{ $files->total() }})</h2>
        <form method="GET" action="{{ route('admin.users.show', $user->id) }}" class="flex items-center gap-2">
            <select name="per_page" onchange="this.form.submit()" class="rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 px-3 py-1.5 text-xs text-slate-900 dark:text-white">
                <option value="10" {{ $perPage === 10 ? 'selected' : '' }}>10 / page</option>
                <option value="25" {{ $perPage === 25 ? 'selected' : '' }}>25 / page</option>
                <option value="50" {{ $perPage === 50 ? 'selected' : '' }}>50 / page</option>
            </select>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800">
            <tr>
                <th class="py-2.5 pr-4">File Name</th>
                <th class="py-2.5 pr-4">Folder</th>
                <th class="py-2.5 pr-4">Size</th>
                <th class="py-2.5 text-right">Actions</th>
            </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
            @forelse ($files as $f)
                @php
                    $fName = $f->original_name ?? ($f->name ?? 'File');
                    $fKey = $f->uuid ?? ($f->id ?? '');
                    $fMime = $f->mime_type ?? '';
                    $fExt = $f->extension ?? pathinfo($fName, PATHINFO_EXTENSION);
                    $fSize = number_format((($f->size_bytes ?? 0) / 1024), 1) . ' KB';
                    $fUrl = $fKey !== '' ? route('admin.files.preview', $fKey) : '';
                    $fPayload = [
                        'name' => $fName,
                        'mime' => $fMime,
                        'ext' => $fExt,
                        'size' => $fSize,
                        'userId' => $user->id,
                        'url' => $fUrl,
                    ];
                @endphp
                <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/30 transition">
                    <td class="py-3 pr-4">
                        <div class="text-slate-900 dark:text-slate-100 font-medium">{{ $fName }}</div>
                        <div class="text-[11px] text-slate-500">{{ $fMime }}</div>
                    </td>
                    <td class="py-3 pr-4 text-xs text-slate-500 dark:text-slate-400">{{ $f->folder_id ? '#' . $f->folder_id : 'Root' }}</td>
                    <td class="py-3 pr-4 text-xs text-slate-700 dark:text-slate-300">{{ $fSize }}</td>
                    <td class="py-3 text-right space-x-2 whitespace-nowrap">
                        @if ($fKey !== '')
                            <button type="button"
                                    data-preview='@json($fPayload)'
                                    onclick="openFilePreview(JSON.parse(this.dataset.preview))"
                                    class="rounded-lg bg-blue-50 dark:bg-blue-500/15 hover:bg-blue-100 dark:hover:bg-blue-500/25 text-blue-700 dark:text-blue-300 px-2.5 py-1 text-xs font-semibold transition">
                                Preview
                            </button>
                        @endif
                        @if (isset($f->id))
                            <form method="POST" action="{{ route('admin.files.delete', $f->id) }}" class="inline" onsubmit="return confirm('Move this file to Trash?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-lg bg-rose-50 dark:bg-rose-500/15 hover:bg-rose-100 dark:hover:bg-rose-500/25 text-rose-700 dark:text-rose-300 px-2.5 py-1 text-xs font-semibold transition">
                                    Trash
                                </button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="py-8 text-center text-slate-500">No files in this user's vault yet.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $files->links() }}
    </div>
</div>
@endsection
