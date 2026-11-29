<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password — CloudVault Admin</title>
    <script>
        if (localStorage.getItem('cv_admin_theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config = { darkMode: 'class' };</script>
</head>
<body class="bg-slate-100 dark:bg-[#0B1120] text-slate-900 dark:text-slate-100 min-h-screen flex items-center justify-center p-4 antialiased">
<div class="w-full max-w-md bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-800 rounded-2xl p-6 sm:p-8 shadow-xl">
    <h1 class="text-xl font-bold text-slate-900 dark:text-white">Forgot Password</h1>
    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Enter your admin email to receive a reset link.</p>

    @if (session('status'))
        <div class="mt-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/70 border border-emerald-200 dark:border-emerald-800 px-3.5 py-2.5 text-xs text-emerald-800 dark:text-emerald-200">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="mt-4 rounded-xl bg-rose-50 dark:bg-rose-950/70 border border-rose-200 dark:border-rose-800 px-3.5 py-2.5 text-xs text-rose-800 dark:text-rose-200">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('admin.password.email') }}" class="mt-4 space-y-4">
        @csrf
        <div>
            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Admin Email</label>
            <input type="email" name="email" value="{{ old('email') }}" required autofocus
                   class="w-full rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white">
        </div>
        <button type="submit" class="w-full rounded-xl bg-blue-600 hover:bg-blue-700 py-2.5 text-sm font-semibold text-white">
            Send Reset Link
        </button>
    </form>

    <div class="mt-4 text-center">
        <a href="{{ route('admin.login') }}" class="text-xs font-medium text-blue-600 dark:text-blue-400 hover:underline">
            Back to Admin Login
        </a>
    </div>
</div>
</body>
</html>
