@extends('admin.layouts.app')

@section('title', 'Security & Password')
@section('heading', 'Security & Password')
@section('subheading', 'Rotate your admin password and refresh active session tokens')

@section('content')
<div class="max-w-lg bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm">
    <form method="POST" action="{{ route('admin.password.update') }}" class="space-y-4">
        @csrf
        <div>
            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Current Password</label>
            <input type="password" name="current_password" required autocomplete="current-password"
                   class="w-full rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white focus:outline-none focus:border-blue-600">
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">New Password (minimum 8 characters)</label>
            <input type="password" name="password" required minlength="8" autocomplete="new-password"
                   class="w-full rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white focus:outline-none focus:border-blue-600">
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Confirm New Password</label>
            <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"
                   class="w-full rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white focus:outline-none focus:border-blue-600">
        </div>

        <button type="submit" class="rounded-xl bg-blue-600 hover:bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white transition">
            Update Password
        </button>
    </form>
</div>
@endsection
