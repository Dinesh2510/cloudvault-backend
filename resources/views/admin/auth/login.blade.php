<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — CloudVault</title>
    <script>
        (function () {
            const saved = localStorage.getItem('cv_admin_theme');
            if (saved === 'dark') {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { darkMode: 'class' };
    </script>
</head>
<body class="bg-slate-100 dark:bg-[#0B1120] text-slate-900 dark:text-slate-100 min-h-screen flex items-center justify-center p-4 antialiased">
<div class="w-full max-w-4xl bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-800 rounded-3xl overflow-hidden shadow-2xl grid grid-cols-1 md:grid-cols-12">
    <!-- Left Brand Panel (matches Figma split login) -->
    <div class="md:col-span-5 bg-gradient-to-br from-blue-600 via-blue-700 to-indigo-800 p-8 text-white flex flex-col justify-between">
        <div>
            <div class="inline-flex items-center gap-2 rounded-xl bg-white/15 px-3 py-1.5 text-xs font-semibold backdrop-blur-sm">
                <span>☁️</span>
                <span>CloudVault</span>
            </div>
            <h2 class="text-2xl font-bold tracking-tight mt-6">CloudVault</h2>
            <p class="text-xs text-blue-100 mt-1">Secure • Store • Access</p>
            <p class="text-xs text-blue-200/90 mt-4 leading-relaxed">
                Admin Panel for managing user vaults, storage quotas, file operations, and app releases.
            </p>
        </div>

        <div class="mt-8 rounded-2xl bg-white/10 border border-white/15 p-4 text-xs text-blue-100">
            <div class="font-semibold text-white">Protected Admin Session</div>
            <div class="mt-1 text-blue-200/80">storage.pixeldev.in/admin</div>
        </div>
    </div>

    <!-- Right Form Panel -->
    <div class="md:col-span-7 p-6 sm:p-10 flex flex-col justify-center">
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Admin Login</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Welcome back! Please sign in to continue.</p>
        </div>

        @if (session('status'))
            <div class="mb-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/70 border border-emerald-200 dark:border-emerald-800 px-3.5 py-2.5 text-xs text-emerald-800 dark:text-emerald-200">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 rounded-xl bg-rose-50 dark:bg-rose-950/70 border border-rose-200 dark:border-rose-800 px-3.5 py-2.5 text-xs text-rose-800 dark:text-rose-200">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('admin.login.submit') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Email Address</label>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                       placeholder="admin@cloudvault.in"
                       class="w-full rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:border-blue-600">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Password</label>
                <input type="password" name="password" required autocomplete="current-password"
                       placeholder="••••••••"
                       class="w-full rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:border-blue-600">
            </div>

            <div class="flex items-center justify-between pt-1">
                <label class="inline-flex items-center gap-2 text-xs text-slate-600 dark:text-slate-400 cursor-pointer">
                    <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 dark:border-slate-700 text-blue-600">
                    Remember me
                </label>

                @if (\Illuminate\Support\Facades\Route::has('admin.password.request'))
                    <a href="{{ route('admin.password.request') }}" class="text-xs font-medium text-blue-600 dark:text-blue-400 hover:underline">
                        Forgot Password?
                    </a>
                @endif
            </div>

            <button type="submit"
                    class="w-full rounded-xl bg-blue-600 hover:bg-blue-700 py-2.5 text-sm font-semibold text-white shadow-lg shadow-blue-600/20 transition">
                Sign In
            </button>
        </form>

        <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-8 text-center">
            © {{ date('Y') }} CloudVault. All rights reserved.
        </p>
    </div>
</div>
</body>
</html>