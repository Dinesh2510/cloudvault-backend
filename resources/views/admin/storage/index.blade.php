@extends('admin.layouts.app')

@section('title', 'Storage Management')
@section('heading', 'Storage Management')
@section('subheading', 'Total capacity, used/available space, user quotas, and largest files')

@section('content')
@php
    $formatBytes = static function (?int $bytes): string {
        $b = max(0, (int) $bytes);
        if ($b >= 1073741824) return number_format($b / 1073741824, 2) . ' GB';
        if ($b >= 1048576) return number_format($b / 1048576, 1) . ' MB';
        if ($b >= 1024) return number_format($b / 1024, 1) . ' KB';
        return $b . ' B';
    };
    $usedPercent = $totalCapacityBytes > 0 ? min(100, round(($usedBytes / $totalCapacityBytes) * 100, 1)) : 0;
@endphp

<div class="space-y-6">
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Total Storage</div>
            <div class="text-2xl font-bold text-slate-900 dark:text-white mt-1.5">{{ $formatBytes($totalCapacityBytes) }}</div>
            <div class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ $usedPercent }}% used</div>
        </div>
        <div class="bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Used Storage</div>
            <div class="text-2xl font-bold text-blue-600 dark:text-blue-400 mt-1.5">{{ $formatBytes($usedBytes) }}</div>
            <div class="mt-2.5 h-2 w-full rounded-full bg-slate-100 dark:bg-slate-800 overflow-hidden">
                <div class="h-full rounded-full bg-blue-600" style="width: {{ $usedPercent }}%"></div>
            </div>
        </div>
        <div class="bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">Available Storage</div>
            <div class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1.5">{{ $formatBytes($availableBytes) }}</div>
            <div class="text-xs text-slate-500 dark:text-slate-400 mt-1">Remaining capacity</div>
        </div>
    </div>

    <div class="bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-800 rounded-2xl overflow-x-auto shadow-sm">
        <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">Storage by User</h2>
        </div>
        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-sm">
            <thead class="bg-slate-50 dark:bg-slate-800/60 text-left text-xs font-semibold uppercase text-slate-500 dark:text-slate-400">
                <tr>
                    <th class="px-4 py-3">User</th>
                    <th class="px-4 py-3">Used</th>
                    <th class="px-4 py-3">Quota</th>
                    <th class="px-4 py-3 text-right">Update Quota (MB)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @foreach ($users as $u)
                    @php
                        $uUsed = (int) ($u->storage_used_bytes ?? 0);
                        $uLimit = (int) ($u->storage_limit_bytes ?? 0);
                        $uLimitMb = $uLimit > 0 ? round($uLimit / (1024 * 1024)) : 5120;
                    @endphp
                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                        <td class="px-4 py-3">
                            <div class="font-medium text-slate-900 dark:text-white">{{ $u->name }}</div>
                            <div class="text-xs text-slate-500 dark:text-slate-400">{{ $u->email }}</div>
                        </td>
                        <td class="px-4 py-3 text-xs font-semibold text-slate-800 dark:text-slate-200">{{ $formatBytes($uUsed) }}</td>
                        <td class="px-4 py-3 text-xs text-slate-500 dark:text-slate-400">{{ $uLimit > 0 ? $formatBytes($uLimit) : 'Default' }}</td>
                        <td class="px-4 py-3 text-right">
                            <form method="POST" action="{{ route('admin.users.quota', $u->id) }}" class="inline-flex items-center gap-1.5">
                                @csrf
                                <input type="number" name="quota_mb" min="10" max="1048576" value="{{ $uLimitMb }}"
                                       class="w-24 rounded-lg bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 px-2.5 py-1 text-xs text-slate-900 dark:text-white">
                                <button type="submit" class="rounded-lg bg-blue-600 hover:bg-blue-700 px-3 py-1 text-xs font-semibold text-white">Save</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-800 rounded-2xl overflow-x-auto shadow-sm">
        <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">Largest Files</h2>
        </div>
        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-sm">
            <thead class="bg-slate-50 dark:bg-slate-800/60 text-left text-xs font-semibold uppercase text-slate-500 dark:text-slate-400">
                <tr>
                    <th class="px-4 py-3">File</th>
                    <th class="px-4 py-3">Owner</th>
                    <th class="px-4 py-3">Size</th>
                    <th class="px-4 py-3 text-right">Download</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                @forelse ($largestFiles as $lf)
                    <tr>
                        <td class="px-4 py-3 font-medium text-slate-900 dark:text-white">{{ $lf->original_name ?? 'Untitled' }}</td>
                        <td class="px-4 py-3 text-xs text-slate-500 dark:text-slate-400">{{ $lf->user_email ?? ('User #' . $lf->user_id) }}</td>
                        <td class="px-4 py-3 text-xs font-semibold text-slate-700 dark:text-slate-300">{{ $formatBytes($lf->size_bytes ?? 0) }}</td>
                        <td class="px-4 py-3 text-right text-xs">
                            <a href="{{ route('admin.files.download', $lf->id) }}" class="rounded-lg bg-slate-100 dark:bg-slate-800 px-2.5 py-1 font-medium text-slate-700 dark:text-slate-200">Download</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-6 text-center text-xs text-slate-500">No files found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
