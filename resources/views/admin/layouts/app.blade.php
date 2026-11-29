<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') — CloudVault Admin</title>
    <script>
        (function () {
            const saved = localStorage.getItem('cv_admin_theme');
            const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (saved === 'dark' || (!saved && prefersDark)) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        })();
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
        };
    </script>
</head>
<body class="bg-slate-50 dark:bg-[#0B1120] text-slate-900 dark:text-slate-100 min-h-screen antialiased transition-colors duration-200">
<div class="min-h-screen flex flex-col lg:flex-row">
    <!-- Mobile Top Bar -->
    <header class="lg:hidden sticky top-0 z-30 bg-white/95 dark:bg-[#0F172A]/95 backdrop-blur border-b border-slate-200 dark:border-slate-800 px-4 py-3 flex items-center justify-between">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-xl bg-blue-600 flex items-center justify-center text-white font-bold text-sm shadow-sm">
                CV
            </div>
            <div>
                <span class="font-bold text-slate-900 dark:text-white tracking-tight text-sm">CloudVault</span>
                <span class="text-[10px] font-semibold uppercase tracking-wider text-blue-600 dark:text-blue-400 ml-1">Admin</span>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="toggleTheme()"
                    class="rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 px-2.5 py-1.5 text-xs font-medium text-slate-700 dark:text-slate-200">
                <span class="dark:hidden">Dark</span>
                <span class="hidden dark:inline">Light</span>
            </button>
            <button type="button" onclick="toggleSidebar()"
                    class="rounded-xl bg-blue-600 hover:bg-blue-700 px-3 py-1.5 text-xs font-semibold text-white">
                Menu
            </button>
        </div>
    </header>

    <!-- Sidebar -->
    <aside id="adminSidebar" class="hidden lg:flex lg:w-64 lg:shrink-0 bg-white dark:bg-[#0F172A] border-b lg:border-b-0 lg:border-r border-slate-200 dark:border-slate-800 p-4 flex-col justify-between">
        <div>
            <!-- Brand Header -->
            <div class="flex items-center justify-between mb-6 px-1">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-blue-600 flex items-center justify-center text-white font-bold text-sm shadow-md shadow-blue-600/20">
                        CV
                    </div>
                    <div>
                        <div class="text-sm font-bold tracking-tight text-slate-900 dark:text-white leading-tight">CloudVault</div>
                        <div class="text-[11px] text-slate-500 dark:text-slate-400">Admin Panel V1</div>
                    </div>
                </a>

                <button type="button" onclick="toggleTheme()" title="Toggle Light/Dark Theme"
                        class="rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/80 hover:bg-slate-100 dark:hover:bg-slate-700 px-2.5 py-1.5 text-[11px] font-semibold text-slate-700 dark:text-slate-200 transition">
                    <span class="dark:hidden">🌙</span>
                    <span class="hidden dark:inline">☀️</span>
                </button>
            </div>

            <!-- 6 Core Sections + App Update & Password -->
            <nav class="space-y-1 text-sm">
                <a href="{{ route('admin.dashboard') }}"
                   class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.dashboard') ? 'bg-blue-600 text-white font-semibold shadow-sm shadow-blue-600/25' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800/70' }}">
                    <span>Dashboard</span>
                </a>

                <a href="{{ route('admin.users.index') }}"
                   class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.users.*') ? 'bg-blue-600 text-white font-semibold shadow-sm shadow-blue-600/25' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800/70' }}">
                    <span>Users</span>
                </a>

                @if (\Illuminate\Support\Facades\Route::has('admin.files.browse'))
                    <a href="{{ route('admin.files.browse') }}"
                       class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.files.*') || request()->routeIs('admin.upload.*') ? 'bg-blue-600 text-white font-semibold shadow-sm shadow-blue-600/25' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800/70' }}">
                        <span>File Manager</span>
                    </a>
                @else
                    <a href="{{ route('admin.upload.form') }}"
                       class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.upload.*') ? 'bg-blue-600 text-white font-semibold shadow-sm shadow-blue-600/25' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800/70' }}">
                        <span>File Manager</span>
                    </a>
                @endif

                @if (\Illuminate\Support\Facades\Route::has('admin.storage.index'))
                    <a href="{{ route('admin.storage.index') }}"
                       class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.storage.*') ? 'bg-blue-600 text-white font-semibold shadow-sm shadow-blue-600/25' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800/70' }}">
                        <span>Storage</span>
                    </a>
                @endif

                @if (\Illuminate\Support\Facades\Route::has('admin.trash.index'))
                    <a href="{{ route('admin.trash.index') }}"
                       class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.trash.*') ? 'bg-blue-600 text-white font-semibold shadow-sm shadow-blue-600/25' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800/70' }}">
                        <span>Trash</span>
                    </a>
                @endif

                @if (\Illuminate\Support\Facades\Route::has('admin.settings.index'))
                    <a href="{{ route('admin.settings.index') }}"
                       class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.settings.*') ? 'bg-blue-600 text-white font-semibold shadow-sm shadow-blue-600/25' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800/70' }}">
                        <span>Settings</span>
                    </a>
                @endif

                <div class="pt-3 mt-3 border-t border-slate-200 dark:border-slate-800 space-y-1">
                    <a href="{{ route('admin.app-update.edit') }}"
                       class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs transition {{ request()->routeIs('admin.app-update.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800/70' }}">
                        <span>App Update</span>
                    </a>
                    <a href="{{ route('admin.password.edit') }}"
                       class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs transition {{ request()->routeIs('admin.password.*') ? 'bg-blue-600 text-white font-semibold' : 'text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800/70' }}">
                        <span>Change Password</span>
                    </a>
                </div>
            </nav>
        </div>

        <!-- Admin Profile & Logout -->
        <div class="mt-6 pt-4 border-t border-slate-200 dark:border-slate-800">
            <div class="flex items-center gap-2.5 px-2 mb-3">
                <div class="w-8 h-8 rounded-full bg-blue-100 dark:bg-blue-950 text-blue-700 dark:text-blue-300 flex items-center justify-center text-xs font-bold shrink-0">
                    {{ strtoupper(substr(auth('admin')->user()->name ?? (auth('admin')->user()->email ?? 'A'), 0, 1)) }}
                </div>
                <div class="min-w-0">
                    <div class="text-xs font-semibold text-slate-900 dark:text-white truncate">
                        {{ auth('admin')->user()->name ?? 'Admin' }}
                    </div>
                    <div class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                        {{ auth('admin')->user()->email ?? 'admin@cloudvault.in' }}
                    </div>
                </div>
            </div>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit"
                        class="w-full text-center px-3 py-2 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-rose-600 dark:hover:bg-rose-600 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:text-white transition">
                    Logout
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto">
        <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                    @yield('heading', 'Dashboard')
                </h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    @yield('subheading', 'Secure • Store • Access — CloudVault Admin Panel')
                </p>
            </div>
            <div>@yield('header_actions')</div>
        </div>

        @if (session('status'))
            <div class="mb-5 rounded-xl bg-emerald-50 dark:bg-emerald-950/70 border border-emerald-200 dark:border-emerald-800 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-200">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-5 rounded-xl bg-rose-50 dark:bg-rose-950/70 border border-rose-200 dark:border-rose-800 px-4 py-3 text-sm text-rose-800 dark:text-rose-200">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</div>

<!-- Universal File Preview Modal -->
<div id="filePreviewModal" class="fixed inset-0 z-50 hidden bg-slate-950/80 backdrop-blur-sm items-center justify-center p-4" onclick="closePreviewModal(event)">
    <div class="bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-700 rounded-2xl max-w-4xl w-full overflow-hidden shadow-2xl" onclick="event.stopPropagation()">
        <div class="px-5 py-3.5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between gap-4">
            <div class="min-w-0">
                <h3 id="previewTitle" class="text-sm font-semibold text-slate-900 dark:text-white truncate">File Preview</h3>
                <p id="previewMeta" class="text-xs text-slate-500 dark:text-slate-400 truncate"></p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a id="previewOpenNewTab" href="#" target="_blank" rel="noopener"
                   class="rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 px-3 py-1.5 text-xs font-medium text-slate-700 dark:text-slate-200">
                    Open Raw
                </a>
                <button type="button" onclick="hidePreviewModal()"
                        class="rounded-lg bg-rose-50 dark:bg-rose-600/20 hover:bg-rose-600 text-rose-700 dark:text-rose-200 hover:text-white px-3 py-1.5 text-xs font-medium transition">
                    Close
                </button>
            </div>
        </div>
        <div id="previewBody" class="p-5 bg-slate-50 dark:bg-slate-950/60 max-h-[75vh] overflow-auto flex items-center justify-center min-h-[260px]">
            <!-- Populated dynamically -->
        </div>
    </div>
</div>

<script>
function toggleTheme() {
    const html = document.documentElement;
    const isDark = html.classList.toggle('dark');
    localStorage.setItem('cv_admin_theme', isDark ? 'dark' : 'light');
}

function toggleSidebar() {
    const el = document.getElementById('adminSidebar');
    el.classList.toggle('hidden');
}

function openFilePreview(opts) {
    const modal = document.getElementById('filePreviewModal');
    const title = document.getElementById('previewTitle');
    const meta = document.getElementById('previewMeta');
    const openLink = document.getElementById('previewOpenNewTab');
    const body = document.getElementById('previewBody');

    title.textContent = opts.name || 'File Preview';
    meta.textContent = [
        opts.mime ? `Type: ${opts.mime}` : '',
        opts.size || '',
        opts.userId ? `User #${opts.userId}` : ''
    ].filter(Boolean).join(' • ');
    openLink.href = opts.url;

    const mime = (opts.mime || '').toLowerCase();
    const ext = (opts.ext || '').toLowerCase();

    if (mime.startsWith('image/') || ['jpg','jpeg','png','gif','webp','bmp'].includes(ext)) {
        body.innerHTML = `<img src="${opts.url}" alt="${opts.name}" class="max-h-[68vh] max-w-full rounded-lg object-contain shadow-lg">`;
    } else if (mime === 'application/pdf' || ext === 'pdf') {
        body.innerHTML = `<iframe src="${opts.url}" class="w-full h-[68vh] rounded-lg border border-slate-200 dark:border-slate-800 bg-white"></iframe>`;
    } else if (mime.startsWith('video/') || ['mp4','webm','mov'].includes(ext)) {
        body.innerHTML = `<video src="${opts.url}" controls class="max-h-[68vh] w-full rounded-lg bg-black"></video>`;
    } else if (mime.startsWith('audio/') || ['mp3','wav','ogg','m4a'].includes(ext)) {
        body.innerHTML = `<div class="w-full max-w-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl p-6 text-center"><p class="text-sm text-slate-800 dark:text-slate-300 mb-3">${opts.name}</p><audio src="${opts.url}" controls class="w-full"></audio></div>`;
    } else {
        body.innerHTML = `
            <div class="text-center max-w-md space-y-3 py-6">
                <div class="text-sm font-medium text-slate-800 dark:text-slate-200">Inline preview not available for this format</div>
                <div class="text-xs text-slate-500 dark:text-slate-400">MIME: ${opts.mime || 'unknown'} • Ext: ${ext || 'none'}</div>
                <a href="${opts.url}" target="_blank" rel="noopener" class="inline-block rounded-lg bg-blue-600 hover:bg-blue-500 px-4 py-2 text-xs font-medium text-white">
                    Open File in New Tab
                </a>
            </div>`;
    }

    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function hidePreviewModal() {
    const modal = document.getElementById('filePreviewModal');
    const body = document.getElementById('previewBody');
    body.innerHTML = '';
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function closePreviewModal(e) {
    if (e.target && e.target.id === 'filePreviewModal') {
        hidePreviewModal();
    }
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') hidePreviewModal();
});
</script>

<!-- Global Multipart Upload Progress Overlay -->
<div id="globalUploadProgressModal" class="fixed inset-0 z-50 hidden bg-slate-950/75 backdrop-blur-sm items-center justify-center p-4">
    <div class="bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-700 rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Uploading File to Server</h3>
                <p id="uploadFileName" class="text-xs text-slate-500 dark:text-slate-400 truncate max-w-[260px] mt-0.5">Preparing upload...</p>
            </div>
            <div class="flex items-center gap-2.5"><span id="uploadPercentText" class="text-base font-extrabold text-blue-600 dark:text-blue-400 tabular-nums">0%</span><button type="button" id="cancelUploadBtn" class="rounded-lg bg-rose-600/10 hover:bg-rose-600 text-rose-700 dark:text-rose-300 hover:text-white px-2.5 py-1 text-xs font-semibold transition">Cancel</button></div>
        </div>

        <div class="w-full h-3 rounded-full bg-slate-200 dark:bg-slate-800 overflow-hidden">
            <div id="uploadProgressBar" class="h-full bg-blue-600 transition-all duration-150 rounded-full" style="width: 0%;"></div>
        </div>

        <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400 tabular-nums">
            <span id="uploadBytesText">0.0 MB / 0.0 MB</span>
            <span id="uploadSpeedText">Starting...</span>
        </div>

        <p id="uploadStatusNote" class="text-[11px] text-slate-400">
            Keep this tab open until upload reaches 100% and server finishes processing.
        </p>
    </div>
</div>

<script>
(function () {
    const modal = document.getElementById("globalUploadProgressModal");
    const bar = document.getElementById("uploadProgressBar");
    const pctText = document.getElementById("uploadPercentText");
    const bytesText = document.getElementById("uploadBytesText");
    const speedText = document.getElementById("uploadSpeedText");
    const fileNameEl = document.getElementById("uploadFileName");
    const noteEl = document.getElementById("uploadStatusNote");
    const cancelBtn = document.getElementById("cancelUploadBtn");
    function hideProgress() { modal.classList.add("hidden"); modal.classList.remove("flex"); }

    if (!modal || !bar) return;

    function formatMb(bytes) {
        return (bytes / (1024 * 1024)).toFixed(2) + " MB";
    }

    function showProgress(totalBytes, label) {
        fileNameEl.textContent = label || "Uploading...";
        bar.style.width = "0%";
        pctText.textContent = "0%";
        bytesText.textContent = "0.00 MB / " + formatMb(totalBytes);
        speedText.textContent = "Starting...";
        noteEl.textContent = "Keep this tab open until upload reaches 100% and server finishes processing.";
        modal.classList.remove("hidden");
        modal.classList.add("flex");
    }

    document.addEventListener("submit", function (e) {
        const form = e.target;
        if (!form || form.tagName !== "FORM") return;
        if ((form.getAttribute("enctype") || "").toLowerCase() !== "multipart/form-data") return;

        let totalBytes = 0;
        const names = [];
        form.querySelectorAll("input[type=\"file\"]").forEach(function (input) {
            if (input.files && input.files.length > 0) {
                for (let i = 0; i < input.files.length; i++) {
                    totalBytes += input.files[i].size || 0;
                    names.push(input.files[i].name);
                }
            }
        });

        if (totalBytes === 0) return;

        e.preventDefault();

        const method = (form.getAttribute("method") || "POST").toUpperCase();
        const action = form.getAttribute("action") || window.location.href;
        const formData = new FormData(form);
        const startTime = Date.now();

        showProgress(totalBytes, names.join(", "));

        let userCancelled = false;
        const xhr = new XMLHttpRequest();
        if (cancelBtn) {
            cancelBtn.onclick = function () {
                userCancelled = true;
                xhr.abort();
                hideProgress();
            };
        }
        xhr.open(method, action, true);
        xhr.setRequestHeader("X-Requested-With", "XMLHttpRequest");

        xhr.upload.addEventListener("progress", function (ev) {
            if (!ev.lengthComputable) return;
            const pct = Math.min(100, Math.round((ev.loaded / ev.total) * 100));
            const elapsedSec = Math.max(0.2, (Date.now() - startTime) / 1000);
            const mbps = ((ev.loaded / (1024 * 1024)) / elapsedSec).toFixed(2);

            bar.style.width = pct + "%";
            pctText.textContent = pct + "%";
            bytesText.textContent = formatMb(ev.loaded) + " / " + formatMb(ev.total);
            speedText.textContent = mbps + " MB/s";

            if (pct >= 100) {
                noteEl.textContent = "Upload complete. Finalizing on server...";
            }
        });

        xhr.addEventListener("load", function () {
            if (xhr.status >= 200 && xhr.status < 400) {
                const targetUrl = xhr.responseURL || window.location.href;
                window.location.assign(targetUrl);
            } else {
                document.open();
                document.write(xhr.responseText || "Upload failed with status " + xhr.status);
                document.close();
            }
        });

        xhr.addEventListener("error", function () {
            if (userCancelled) { hideProgress(); return; }
            noteEl.textContent = "Network error during upload. Check connection or PHP post_max_size / upload_max_filesize.";
            speedText.textContent = "Failed";
        });

        xhr.send(formData);
    }, true);
})();
</script>
</body>
</html>