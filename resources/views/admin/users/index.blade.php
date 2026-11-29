@extends('admin.layouts.app')

@section('title', 'Users & Storage')
@section('heading', 'Users')
@section('subheading', 'Inspect user vaults, adjust storage quotas, and toggle account access')

@section('content')
<div class="bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-800 rounded-2xl p-5 shadow-sm">
    <form method="GET" action="{{ route('admin.users.index') }}" class="mb-5 flex flex-wrap gap-2">
        <input type="text" name="q" value="{{ $search }}" placeholder="Search by name or email..."
               class="w-full sm:w-72 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 px-3.5 py-2 text-xs sm:text-sm text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:border-blue-600">
        <select name="status" class="rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 px-3 py-2 text-xs sm:text-sm text-slate-900 dark:text-white">
            <option value="all" {{ $status === 'all' ? 'selected' : '' }}>All Accounts</option>
            <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Active</option>
            <option value="suspended" {{ $status === 'suspended' ? 'selected' : '' }}>Suspended</option>
        </select>
        <select name="per_page" class="rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 px-3 py-2 text-xs sm:text-sm text-slate-900 dark:text-white">
            <option value="10" {{ $perPage === 10 ? 'selected' : '' }}>10 / page</option>
            <option value="15" {{ $perPage === 15 ? 'selected' : '' }}>15 / page</option>
            <option value="25" {{ $perPage === 25 ? 'selected' : '' }}>25 / page</option>
            <option value="50" {{ $perPage === 50 ? 'selected' : '' }}>50 / page</option>
        </select>
        <button type="submit" class="rounded-xl bg-blue-600 hover:bg-blue-700 px-4 py-2 text-xs sm:text-sm font-semibold text-white transition">
            Apply
        </button>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800">
            <tr>
                <th class="py-2.5 pr-4">ID</th>
                <th class="py-2.5 pr-4">User</th>
                <th class="py-2.5 pr-4">Storage Usage</th>
                <th class="py-2.5 pr-4">Status</th>
                <th class="py-2.5 text-right">Actions</th>
            </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
            @forelse ($users as $u)
                @php
                    $usedBytes = (int) ($u->storage_used_bytes ?? 0);
                    $usedMb = round($usedBytes / (1024 * 1024), 2);
                    $limitBytes = (int) ($u->storage_limit_bytes ?? 0);
                    $pct = $limitBytes > 0 ? min(100, round(($usedBytes / $limitBytes) * 100)) : 0;
                    $limitLabel = $limitBytes > 0 ? round($limitBytes / (1024 * 1024), 0) . ' MB' : 'Unlimited / Default';
                    $active = (bool) ($u->is_active ?? true);
                @endphp
                <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/30 transition">
                    <td class="py-3 pr-4 text-slate-500 dark:text-slate-400 text-xs">#{{ $u->id }}</td>
                    <td class="py-3 pr-4">
                        <div class="text-slate-900 dark:text-slate-100 font-medium">{{ $u->name ?? 'User' }}</div>
                        <div class="text-xs text-slate-500 dark:text-slate-400">{{ $u->email ?? '' }}</div>
                    </td>
                    <td class="py-3 pr-4 w-56">
                        <div class="flex justify-between text-xs text-slate-700 dark:text-slate-300 mb-1">
                            <span>{{ $usedMb }} MB</span>
                            <span class="text-slate-500 dark:text-slate-400">{{ $limitLabel }}</span>
                        </div>
                        <div class="w-full h-1.5 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden">
                            <div class="h-full {{ $pct > 85 ? 'bg-rose-500' : 'bg-blue-600' }}" style="width: {{ $pct }}%"></div>
                        </div>
                    </td>
                    <td class="py-3 pr-4">
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $active ? 'bg-emerald-50 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800' : 'bg-rose-50 dark:bg-rose-950 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800' }}">
                            {{ $active ? 'Active' : 'Suspended' }}
                        </span>
                    </td>
                    <td class="py-3 text-right whitespace-nowrap">
                        <a href="{{ route('admin.users.show', $u->id) }}" class="rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-blue-600 dark:hover:bg-blue-600 text-slate-700 dark:text-slate-200 hover:text-white px-3 py-1.5 text-xs font-semibold transition">
                            Inspect Vault →
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="py-8 text-center text-slate-500">No users found.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $users->links() }}
    </div>
</div>
@endsection
