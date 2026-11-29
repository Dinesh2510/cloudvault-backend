@extends('admin.layouts.app')

@section('title', 'Upload for User')
@section('heading', 'Upload Files for User')
@section('subheading', 'Push files straight into a user vault and automatically track storage usage')

@section('content')
<div class="max-w-2xl bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm">
    <form method="POST" action="{{ route('admin.upload.store') }}" enctype="multipart/form-data" class="space-y-4">
        @csrf

        <div>
            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Target User</label>
            <select name="user_id" required class="w-full rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white focus:outline-none focus:border-blue-600">
                <option value="">Select a user...</option>
                @foreach ($users as $u)
                    <option value="{{ $u->id }}" {{ (string) old('user_id', request('user_id')) === (string) $u->id ? 'selected' : '' }}>
                        {{ $u->name ?? 'User' }} ({{ $u->email ?? 'ID ' . $u->id }})
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Target Folder (Optional)</label>
            <select name="folder_id" class="w-full rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white focus:outline-none focus:border-blue-600">
                <option value="">Root / No Folder</option>
                @foreach ($folders as $folder)
                    <option value="{{ $folder->id }}" {{ old('folder_id') == $folder->id ? 'selected' : '' }}>
                        {{ $folder->name ?? 'Folder' }} (User #{{ $folder->user_id ?? '-' }})
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Select File(s)</label>
            <input id="uploadFileInput" type="file" name="files[]" multiple required onchange="renderSelectedFiles(this)"
                   class="w-full rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 px-3.5 py-2.5 text-sm text-slate-800 dark:text-slate-200 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-blue-700">
            <div id="selectedFilesPreview" class="mt-2.5 space-y-1 text-xs text-slate-600 dark:text-slate-400"></div>
            <p class="text-[11px] text-slate-500 mt-1.5">Enforces Settings max upload size, allowed extensions, and user quota.</p>
        </div>

        <button type="submit" class="rounded-xl bg-blue-600 hover:bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white transition">
            Upload to User Vault
        </button>
    </form>
</div>

<script>
function renderSelectedFiles(input) {
    const box = document.getElementById('selectedFilesPreview');
    if (!input.files || input.files.length === 0) {
        box.innerHTML = '';
        return;
    }
    let totalBytes = 0;
    const items = Array.from(input.files).map(f => {
        totalBytes += f.size;
        return `<div class="flex justify-between bg-slate-50 dark:bg-slate-950/80 border border-slate-200 dark:border-slate-800 rounded-lg px-3 py-1.5">
            <span class="text-slate-800 dark:text-slate-200 truncate pr-2">${f.name}</span>
            <span class="text-slate-500 dark:text-slate-400 shrink-0">${(f.size / 1024).toFixed(1)} KB</span>
        </div>`;
    });
    box.innerHTML = `<div class="text-blue-600 dark:text-blue-400 font-semibold mb-1">${input.files.length} file(s) selected (${(totalBytes / (1024 * 1024)).toFixed(2)} MB)</div>` + items.join('');
}
</script>
@endsection
