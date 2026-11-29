@extends('admin.layouts.app')

@section('title', 'Dashboard')
@section('heading', 'Welcome to CloudVault Admin Panel')
@section('subheading', "Here's what's happening with your system today.")

@section('header_actions')
<div class="flex items-center gap-2">
    @if (\Illuminate\Support\Facades\Route::has('admin.files.browse'))
        <a href="{{ route('admin.files.browse') }}"
           class="inline-flex items-center rounded-xl bg-blue-600 hover:bg-blue-700 px-4 py-2 text-xs sm:text-sm font-semibold text-white shadow-sm transition">
            + File Manager
        </a>
    @else
        <a href="{{ route('admin.upload.form') }}"
           class="inline-flex items-center rounded-xl bg-blue-600 hover:bg-blue-700 px-4 py-2 text-xs sm:text-sm font-semibold text-white shadow-sm transition">
            + Upload for User
        </a>
    @endif
</div>
@endsection

@section('content')
@php
    $usedGb = number_format(($totalStorageBytes ?? 0) / (1024 * 1024 * 1024), 2);
    $usedMb = number_format(($totalStorageBytes ?? 0) / (1024 * 1024), 1);
@endphp

<!-- 4 KPI Cards (matches Figma Dashboard row) -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
    <div class="bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
        <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Users</div>
        <div class="text-2xl font-bold text-slate-900 dark:text-white mt-1.5">{{ number_format($totalUsers ?? 0) }}</div>
        <div class="text-xs text-emerald-600 dark:text-emerald-400 mt-1 font-medium">{{ number_format($activeUsers ?? 0) }} active</div>
    </div>

    <div class="bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
        <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Files</div>
        <div class="text-2xl font-bold text-slate-900 dark:text-white mt-1.5">{{ number_format($totalFiles ?? 0) }}</div>
        <div class="text-xs text-slate-500 dark:text-slate-400 mt-1">Across all user vaults</div>
    </div>

    <div class="bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
        <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Storage Used</div>
        <div class="text-2xl font-bold text-slate-900 dark:text-white mt-1.5">{{ $usedGb }} GB</div>
        <div class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ $usedMb }} MB total</div>
    </div>

    <div class="bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
        <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Folders</div>
        <div class="text-2xl font-bold text-slate-900 dark:text-white mt-1.5">{{ number_format($totalFolders ?? 0) }}</div>
        <div class="text-xs text-slate-500 dark:text-slate-400 mt-1">Organized collections</div>
    </div>
</div>

<!-- Recent Files Table -->
<div class="bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 mb-4">
        <h2 class="text-base font-bold text-slate-900 dark:text-white">Recent Uploads</h2>

        <form method="GET" action="{{ route('admin.dashboard') }}" class="flex flex-wrap items-center gap-2">
            <input type="text" name="q" value="{{ $search ?? '' }}" placeholder="Search file or mime..."
                   class="rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 px-3 py-1.5 text-xs text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:border-blue-600">
            <select name="type" class="rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 px-3 py-1.5 text-xs text-slate-900 dark:text-white">
                <option value="all" {{ ($type ?? 'all') === 'all' ? 'selected' : '' }}>All Types</option>
                <option value="image" {{ ($type ?? '') === 'image' ? 'selected' : '' }}>Images</option>
                <option value="pdf" {{ ($type ?? '') === 'pdf' ? 'selected' : '' }}>PDF</option>
                <option value="video" {{ ($type ?? '') === 'video' ? 'selected' : '' }}>Video</option>
                <option value="audio" {{ ($type ?? '') === 'audio' ? 'selected' : '' }}>Audio</option>
            </select>
            <select name="per_page" class="rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 px-2.5 py-1.5 text-xs text-slate-900 dark:text-white">
                <option value="10" {{ ($perPage ?? 10) === 10 ? 'selected' : '' }}>10 / page</option>
                <option value="25" {{ ($perPage ?? 10) === 25 ? 'selected' : '' }}>25 / page</option>
                <option value="50" {{ ($perPage ?? 10) === 50 ? 'selected' : '' }}>50 / page</option>
            </select>
            <button type="submit" class="rounded-xl bg-blue-600 hover:bg-blue-700 px-3.5 py-1.5 text-xs font-semibold text-white">
                Filter
            </button>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800">
            <tr>
                <th class="py-2.5 pr-4">File Name</th>
                <th class="py-2.5 pr-4">User ID</th>
                <th class="py-2.5 pr-4">Type</th>
                <th class="py-2.5 pr-4">Size</th>
                <th class="py-2.5 text-right">Actions</th>
            </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
            @forelse ($recentFiles as $file)
                @php
                    $fileName = $file->original_name ?? ($file->name ?? 'File');
                    $fileKey = $file->uuid ?? ($file->id ?? '');
                    $mime = $file->mime_type ?? '';
                    $ext = $file->extension ?? pathinfo($fileName, PATHINFO_EXTENSION);
                    $sizeLabel = number_format((($file->size_bytes ?? 0) / 1024), 1) . ' KB';
                    $previewUrl = $fileKey !== '' ? route('admin.files.preview', $fileKey) : '';
                    $previewPayload = [
                        'name' => $fileName,
                        'mime' => $mime,
                        'ext' => $ext,
                        'size' => $sizeLabel,
                        'userId' => $file->user_id ?? null,
                        'url' => $previewUrl,
                    ];
                @endphp
                <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/30 transition">
                    <td class="py-3 pr-4">
                        <div class="text-slate-900 dark:text-slate-100 font-medium truncate max-w-xs">{{ $fileName }}</div>
                        <div class="text-[11px] text-slate-500 truncate max-w-xs">{{ $mime ?: 'unknown mime' }}</div>
                    </td>
                    <td class="py-3 pr-4 text-slate-600 dark:text-slate-300 text-xs">#{{ $file->user_id ?? '-' }}</td>
                    <td class="py-3 pr-4">
                        <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 uppercase">
                            {{ $ext ?: 'file' }}
                        </span>
                    </td>
                    <td class="py-3 pr-4 text-slate-600 dark:text-slate-300 text-xs">{{ $sizeLabel }}</td>
                    <td class="py-3 text-right space-x-2 whitespace-nowrap">
                        @if ($fileKey !== '')
                            <button type="button"
                                    data-preview='@json($previewPayload)'
                                    onclick="openFilePreview(JSON.parse(this.dataset.preview))"
                                    class="rounded-lg bg-blue-50 dark:bg-blue-500/15 hover:bg-blue-100 dark:hover:bg-blue-500/25 text-blue-700 dark:text-blue-300 px-2.5 py-1 text-xs font-semibold transition">
                                Preview
                            </button>
                        @endif
                        @if (isset($file->id))
                            <form method="POST" action="{{ route('admin.files.delete', $file->id) }}" class="inline" onsubmit="return confirm('Move this file to Trash?')">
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
                    <td colspan="5" class="py-8 text-center text-slate-500 text-sm">No files match your filter.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $recentFiles->links() }}
    </div>
</div>
@endsection