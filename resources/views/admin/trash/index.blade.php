@extends('admin.layouts.app')

@section('title', 'Trash')
@section('heading', 'Trash')
@section('subheading', 'Restore deleted files or permanently remove them to free storage')

@section('content')
@php
    $formatBytes = static function (?int $bytes): string {
        $b = max(0, (int) $bytes);
        if ($b >= 1073741824) return number_format($b / 1073741824, 2) . ' GB';
        if ($b >= 1048576) return number_format($b / 1048576, 1) . ' MB';
        if ($b >= 1024) return number_format($b / 1024, 1) . ' KB';
        return $b . ' B';
    };
    $hasItems = $hasDeletedAt && method_exists($items, 'count') && $items->count() > 0;
@endphp

<div class="space-y-5">
    @if ($hasItems)
        <div class="flex flex-wrap items-center justify-end gap-2">
            <form method="POST" action="{{ route('admin.trash.restore-all') }}" onsubmit="return confirm('Restore all items from Trash?');">
                @csrf
                <button type="submit" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-4 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200">
                    Restore All
                </button>
            </form>
            <form method="POST" action="{{ route('admin.trash.empty') }}" onsubmit="return confirm('Permanently delete EVERY item in Trash?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="rounded-xl bg-rose-600 hover:bg-rose-700 px-4 py-2 text-xs font-semibold text-white">
                    Empty Trash
                </button>
            </form>
        </div>
    @endif

    @if (!$hasItems)
        <div class="bg-white dark:bg-[#0F172A] border border-dashed border-slate-300 dark:border-slate-700 rounded-2xl p-10 text-center">
            <p class="text-sm font-semibold text-slate-800 dark:text-slate-200">Trash is empty</p>
        </div>
    @else
        <div class="bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-800 rounded-2xl overflow-x-auto shadow-sm">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800/60 text-left text-xs font-semibold uppercase text-slate-500 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-3">Name</th>
                        <th class="px-4 py-3">User</th>
                        <th class="px-4 py-3">Size</th>
                        <th class="px-4 py-3">Deleted At</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach ($items as $item)
                        @php $itemKey = $item->uuid ?? $item->id; @endphp
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                            <td class="px-4 py-3 font-medium text-slate-900 dark:text-white">{{ $item->original_name ?? ($item->name ?? 'Untitled') }}</td>
                            <td class="px-4 py-3 text-xs text-slate-600 dark:text-slate-300">{{ $item->user_email ?? ('User #' . ($item->user_id ?? '-')) }}</td>
                            <td class="px-4 py-3 text-xs text-slate-500 dark:text-slate-400">{{ $formatBytes($item->size_bytes ?? 0) }}</td>
                            <td class="px-4 py-3 text-xs text-slate-500 dark:text-slate-400">{{ $item->deleted_at }}</td>
                            <td class="px-4 py-3 text-right space-x-1.5 whitespace-nowrap text-xs">
                                <form method="POST" action="{{ route('admin.trash.restore', $itemKey) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="rounded-lg bg-emerald-50 dark:bg-emerald-950/50 px-3 py-1.5 font-semibold text-emerald-700 dark:text-emerald-300">Restore</button>
                                </form>
                                <form method="POST" action="{{ route('admin.trash.force', $itemKey) }}" onsubmit="return confirm('Permanently delete this file?');" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg bg-rose-50 dark:bg-rose-950/50 px-3 py-1.5 font-semibold text-rose-700 dark:text-rose-300">Delete Forever</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if (method_exists($items, 'links'))
            <div>{{ $items->links() }}</div>
        @endif
    @endif
</div>
@endsection
