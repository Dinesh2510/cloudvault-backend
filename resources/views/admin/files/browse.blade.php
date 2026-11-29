@extends('admin.layouts.app')

@section('title', 'File Manager')
@section('heading', 'File Manager')
@section('subheading', 'Select a user, browse folders, manage files, or upload directly to a destination folder')

@section('header_actions')
<div class="flex flex-wrap items-center gap-2">
    <button type="button" onclick="openCvModal('createFolderModal')"
            class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 px-3.5 py-2 text-xs sm:text-sm font-semibold text-slate-700 dark:text-slate-200 transition">
        + New Folder
    </button>
    <button type="button" onclick="openCvModal('adminUploadModal')"
            class="rounded-xl bg-blue-600 hover:bg-blue-700 px-4 py-2 text-xs sm:text-sm font-semibold text-white shadow-sm transition">
        ↑ Upload Files
    </button>
</div>
@endsection

@section('content')
@php
    $selectedUser = $users->firstWhere('id', $selectedUserId);
    $formatBytes = static function (?int $bytes): string {
        $b = max(0, (int) $bytes);
        if ($b >= 1073741824) return number_format($b / 1073741824, 2) . ' GB';
        if ($b >= 1048576) return number_format($b / 1048576, 1) . ' MB';
        if ($b >= 1024) return number_format($b / 1024, 1) . ' KB';
        return $b . ' B';
    };
@endphp

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-4 space-y-4">
        <div class="bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
            <label for="cvUserSelect" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                1. Select User
            </label>
            <form method="GET" action="{{ route('admin.files.browse') }}" class="mt-2">
                <input type="hidden" name="view" value="{{ $viewMode }}">
                <select id="cvUserSelect" name="user_id" onchange="this.form.submit()"
                        class="w-full rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm text-slate-900 dark:text-white">
                    @forelse ($users as $u)
                        <option value="{{ $u->id }}" @selected((int) $selectedUserId === (int) $u->id)>
                            {{ $u->name }} ({{ $u->email }})
                        </option>
                    @empty
                        <option value="">No users found</option>
                    @endforelse
                </select>
            </form>

            @if ($selectedUser)
                <div class="mt-3 rounded-xl bg-slate-50 dark:bg-slate-800/70 p-3 text-xs">
                    <div class="font-semibold text-slate-900 dark:text-white">{{ $selectedUser->name }}</div>
                    <div class="text-slate-500 dark:text-slate-400 truncate">{{ $selectedUser->email }}</div>
                    @if (isset($selectedUser->storage_used_bytes))
                        <div class="mt-1 font-medium text-blue-600 dark:text-blue-400">
                            Used: {{ $formatBytes($selectedUser->storage_used_bytes) }}
                        </div>
                    @endif
                </div>
            @endif
        </div>

        <div class="bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    2. Browse Folders
                </span>
                @if ($currentFolder)
                    <a href="{{ route('admin.files.browse', ['user_id' => $selectedUserId, 'view' => $viewMode]) }}"
                       class="text-xs font-medium text-blue-600 dark:text-blue-400 hover:underline">
                        Root
                    </a>
                @endif
            </div>

            <div class="space-y-1">
                <a href="{{ route('admin.files.browse', ['user_id' => $selectedUserId, 'view' => $viewMode]) }}"
                   class="block rounded-xl px-3 py-2 text-sm {{ !$currentFolder ? 'bg-blue-600 text-white font-semibold' : 'text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                    📁 My Files (Root)
                </a>
                @foreach ($allFolders as $fld)
                    <a href="{{ route('admin.files.browse', ['user_id' => $selectedUserId, 'folder_id' => $fld->id, 'view' => $viewMode]) }}"
                       class="block truncate rounded-xl px-3 py-2 text-sm {{ ($currentFolder && (int) $currentFolder->id === (int) $fld->id) ? 'bg-blue-600 text-white font-semibold' : 'text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                        📂 {{ $fld->name }}
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <div class="lg:col-span-8 space-y-4">
        <div class="bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="text-sm flex items-center gap-1.5 flex-wrap">
                <a href="{{ route('admin.files.browse', ['user_id' => $selectedUserId, 'view' => $viewMode]) }}"
                   class="font-medium text-blue-600 dark:text-blue-400 hover:underline">My Files</a>
                @if ($currentFolder)
                    <span class="text-slate-400">/</span>
                    <span class="font-semibold text-slate-900 dark:text-white">{{ $currentFolder->name }}</span>
                @endif
            </div>

            <div class="flex items-center gap-2">
                <form method="GET" action="{{ route('admin.files.browse') }}" class="flex items-center gap-2">
                    <input type="hidden" name="user_id" value="{{ $selectedUserId }}">
                    @if ($currentFolder)
                        <input type="hidden" name="folder_id" value="{{ $currentFolder->id }}">
                    @endif
                    <input type="hidden" name="view" value="{{ $viewMode }}">
                    <input type="text" name="q" value="{{ $search }}" placeholder="Search files..."
                           class="w-44 sm:w-56 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 px-3 py-1.5 text-xs text-slate-900 dark:text-white">
                </form>

                <div class="inline-flex rounded-xl border border-slate-200 dark:border-slate-700 p-0.5">
                    <a href="{{ route('admin.files.browse', array_filter(['user_id' => $selectedUserId, 'folder_id' => $currentFolder?->id, 'q' => $search, 'view' => 'grid'])) }}"
                       class="rounded-lg px-2.5 py-1 text-xs font-semibold {{ $viewMode === 'grid' ? 'bg-blue-600 text-white' : 'text-slate-600 dark:text-slate-300' }}">
                        Grid
                    </a>
                    <a href="{{ route('admin.files.browse', array_filter(['user_id' => $selectedUserId, 'folder_id' => $currentFolder?->id, 'q' => $search, 'view' => 'list'])) }}"
                       class="rounded-lg px-2.5 py-1 text-xs font-semibold {{ $viewMode === 'list' ? 'bg-blue-600 text-white' : 'text-slate-600 dark:text-slate-300' }}">
                        List
                    </a>
                </div>
            </div>
        </div>

        @if ($folders->isNotEmpty())
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                @foreach ($folders as $subFolder)
                    <a href="{{ route('admin.files.browse', ['user_id' => $selectedUserId, 'folder_id' => $subFolder->id, 'view' => $viewMode]) }}"
                       class="flex items-center gap-2 rounded-2xl bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-800 hover:border-blue-500 p-3.5 text-sm font-medium text-slate-900 dark:text-white shadow-sm transition">
                        <span>📁</span>
                        <span class="truncate">{{ $subFolder->name }}</span>
                    </a>
                @endforeach
            </div>
        @endif

        @if ($files->isEmpty())
            <div class="bg-white dark:bg-[#0F172A] border border-dashed border-slate-300 dark:border-slate-700 rounded-2xl p-10 text-center">
                <p class="text-sm font-semibold text-slate-800 dark:text-slate-200">No files in this folder</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Use Upload Files to add files to this destination.</p>
            </div>
        @elseif ($viewMode === 'grid')
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
                @foreach ($files as $file)
                    @php
                        $displayName = $file->original_name ?? ($file->name ?? 'Untitled');
                        $fileKey = $file->uuid ?? $file->id;
                        $mime = $file->mime_type ?? '';
                        $ext = $file->extension ?? pathinfo($displayName, PATHINFO_EXTENSION);
                        $sizeLabel = $formatBytes($file->size_bytes ?? 0);
                        $previewUrl = route('admin.files.preview', $fileKey);
                        $previewPayload = [
                            'name' => $displayName,
                            'mime' => $mime,
                            'ext' => $ext,
                            'size' => $sizeLabel,
                            'userId' => $file->user_id ?? null,
                            'url' => $previewUrl,
                        ];
                    @endphp
                    <div class="bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-800 rounded-2xl p-4 shadow-sm flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="rounded-lg bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 px-2.5 py-0.5 font-semibold uppercase">
                                    {{ $ext ?: 'file' }}
                                </span>
                                <span class="text-slate-500 dark:text-slate-400">{{ $sizeLabel }}</span>
                            </div>
                            <h3 class="mt-3 text-sm font-semibold text-slate-900 dark:text-white truncate" title="{{ $displayName }}">
                                {{ $displayName }}
                            </h3>
                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400 truncate">{{ $mime ?: 'application/octet-stream' }}</p>
                        </div>

                        <div class="mt-4 pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-wrap gap-1.5 text-xs">
                            <button type="button"
                                    data-preview='@json($previewPayload)'
                                    onclick="openFilePreview(JSON.parse(this.dataset.preview))"
                                    class="rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 px-2.5 py-1 font-medium text-slate-700 dark:text-slate-200">
                                Preview
                            </button>
                            <a href="{{ route('admin.files.download', $fileKey) }}"
                               class="rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 px-2.5 py-1 font-medium text-slate-700 dark:text-slate-200">
                                Download
                            </a>
                            <button type="button" onclick="openRenameModal('{{ $fileKey }}', @js($displayName))"
                                    class="rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 px-2.5 py-1 font-medium text-slate-700 dark:text-slate-200">
                                Rename
                            </button>
                            <button type="button" onclick="openMoveModal('{{ $fileKey }}', '{{ $file->folder_id ?? '' }}')"
                                    class="rounded-lg bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 px-2.5 py-1 font-medium text-slate-700 dark:text-slate-200">
                                Move
                            </button>
                            <form method="POST" action="{{ route('admin.files.delete', $fileKey) }}" onsubmit="return confirm('Move this file to Trash?');" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-lg bg-rose-50 dark:bg-rose-950/50 hover:bg-rose-100 px-2.5 py-1 font-medium text-rose-700 dark:text-rose-300">
                                    Trash
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-800 rounded-2xl overflow-x-auto shadow-sm">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800/60 text-left text-xs font-semibold uppercase text-slate-500 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3">File Name</th>
                            <th class="px-4 py-3">Type</th>
                            <th class="px-4 py-3">Size</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach ($files as $file)
                            @php
                                $displayName = $file->original_name ?? ($file->name ?? 'Untitled');
                                $fileKey = $file->uuid ?? $file->id;
                                $mime = $file->mime_type ?? '';
                                $ext = $file->extension ?? pathinfo($displayName, PATHINFO_EXTENSION);
                                $sizeLabel = $formatBytes($file->size_bytes ?? 0);
                                $previewPayload = [
                                    'name' => $displayName,
                                    'mime' => $mime,
                                    'ext' => $ext,
                                    'size' => $sizeLabel,
                                    'userId' => $file->user_id ?? null,
                                    'url' => route('admin.files.preview', $fileKey),
                                ];
                            @endphp
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                                <td class="px-4 py-3 font-medium text-slate-900 dark:text-white">{{ $displayName }}</td>
                                <td class="px-4 py-3 text-xs uppercase text-slate-500 dark:text-slate-400">{{ $ext ?: 'file' }}</td>
                                <td class="px-4 py-3 text-xs text-slate-500 dark:text-slate-400">{{ $sizeLabel }}</td>
                                <td class="px-4 py-3 text-right space-x-1 whitespace-nowrap text-xs">
                                    <button type="button" data-preview='@json($previewPayload)' onclick="openFilePreview(JSON.parse(this.dataset.preview))"
                                            class="rounded-lg bg-slate-100 dark:bg-slate-800 px-2.5 py-1 font-medium text-slate-700 dark:text-slate-200">Preview</button>
                                    <a href="{{ route('admin.files.download', $fileKey) }}"
                                       class="rounded-lg bg-slate-100 dark:bg-slate-800 px-2.5 py-1 font-medium text-slate-700 dark:text-slate-200">Download</a>
                                    <button type="button" onclick="openRenameModal('{{ $fileKey }}', @js($displayName))"
                                            class="rounded-lg bg-slate-100 dark:bg-slate-800 px-2.5 py-1 font-medium text-slate-700 dark:text-slate-200">Rename</button>
                                    <button type="button" onclick="openMoveModal('{{ $fileKey }}', '{{ $file->folder_id ?? '' }}')"
                                            class="rounded-lg bg-slate-100 dark:bg-slate-800 px-2.5 py-1 font-medium text-slate-700 dark:text-slate-200">Move</button>
                                    <form method="POST" action="{{ route('admin.files.delete', $fileKey) }}" onsubmit="return confirm('Move this file to Trash?');" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg bg-rose-50 dark:bg-rose-950/50 px-2.5 py-1 font-medium text-rose-700 dark:text-rose-300">Trash</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if (method_exists($files, 'links'))
            <div>{{ $files->links() }}</div>
        @endif
    </div>
</div>

<!-- Create Folder Modal -->
<div id="createFolderModal" class="fixed inset-0 z-50 hidden bg-slate-950/75 items-center justify-center p-4">
    <div class="bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-700 rounded-2xl max-w-md w-full p-6 shadow-2xl">
        <h3 class="text-base font-bold text-slate-900 dark:text-white">Create New Folder</h3>
        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Destination: {{ $currentFolder?->name ?? 'My Files (Root)' }}</p>
        <form method="POST" action="{{ route('admin.files.folders.create') }}" class="mt-4 space-y-4">
            @csrf
            <input type="hidden" name="user_id" value="{{ $selectedUserId }}">
            <input type="hidden" name="parent_id" value="{{ $currentFolder?->id }}">
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Folder Name</label>
                <input type="text" name="name" required placeholder="e.g. Photos"
                       class="w-full rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm text-slate-900 dark:text-white">
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeCvModal('createFolderModal')" class="rounded-xl border border-slate-300 dark:border-slate-700 px-4 py-2 text-xs font-semibold text-slate-700 dark:text-slate-300">Cancel</button>
                <button type="submit" class="rounded-xl bg-blue-600 hover:bg-blue-700 px-4 py-2 text-xs font-semibold text-white">Create</button>
            </div>
        </form>
    </div>
</div>

<!-- Upload Files Modal -->
<div id="adminUploadModal" class="fixed inset-0 z-50 hidden bg-slate-950/75 items-center justify-center p-4">
    <div class="bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-700 rounded-2xl max-w-lg w-full p-6 shadow-2xl">
        <h3 class="text-base font-bold text-slate-900 dark:text-white">Upload Files for User</h3>
        <form method="POST" action="{{ route('admin.upload.store') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Select User</label>
                <select name="user_id" required class="w-full rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm text-slate-900 dark:text-white">
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}" @selected((int) $selectedUserId === (int) $u->id)>{{ $u->name }} ({{ $u->email }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Destination Folder</label>
                <select name="folder_id" class="w-full rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm text-slate-900 dark:text-white">
                    <option value="">My Files (Root)</option>
                    @foreach ($allFolders as $fld)
                        <option value="{{ $fld->id }}" @selected((int) ($currentFolder?->id) === (int) $fld->id)>{{ $fld->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Files</label>
                <input type="file" name="files[]" multiple required class="block w-full text-xs text-slate-700 dark:text-slate-300">
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeCvModal('adminUploadModal')" class="rounded-xl border border-slate-300 dark:border-slate-700 px-4 py-2 text-xs font-semibold text-slate-700 dark:text-slate-300">Cancel</button>
                <button type="submit" class="rounded-xl bg-blue-600 hover:bg-blue-700 px-4 py-2 text-xs font-semibold text-white">Upload Files</button>
            </div>
        </form>
    </div>
</div>

<!-- Rename Modal -->
<div id="renameFileModal" class="fixed inset-0 z-50 hidden bg-slate-950/75 items-center justify-center p-4">
    <div class="bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-700 rounded-2xl max-w-md w-full p-6 shadow-2xl">
        <h3 class="text-base font-bold text-slate-900 dark:text-white">Rename File</h3>
        <form id="renameFileForm" method="POST" action="" class="mt-4 space-y-4">
            @csrf
            @method('PATCH')
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">File Name</label>
                <input id="renameFileInput" type="text" name="name" required
                       class="w-full rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm text-slate-900 dark:text-white">
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeCvModal('renameFileModal')" class="rounded-xl border border-slate-300 dark:border-slate-700 px-4 py-2 text-xs font-semibold text-slate-700 dark:text-slate-300">Cancel</button>
                <button type="submit" class="rounded-xl bg-blue-600 hover:bg-blue-700 px-4 py-2 text-xs font-semibold text-white">Save</button>
            </div>
        </form>
    </div>
</div>

<!-- Move Modal -->
<div id="moveFileModal" class="fixed inset-0 z-50 hidden bg-slate-950/75 items-center justify-center p-4">
    <div class="bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-700 rounded-2xl max-w-md w-full p-6 shadow-2xl">
        <h3 class="text-base font-bold text-slate-900 dark:text-white">Move File</h3>
        <form id="moveFileForm" method="POST" action="" class="mt-4 space-y-4">
            @csrf
            @method('PATCH')
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Target Folder</label>
                <select id="moveFolderSelect" name="folder_id" class="w-full rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm text-slate-900 dark:text-white">
                    <option value="">My Files (Root)</option>
                    @foreach ($allFolders as $fld)
                        <option value="{{ $fld->id }}">{{ $fld->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeCvModal('moveFileModal')" class="rounded-xl border border-slate-300 dark:border-slate-700 px-4 py-2 text-xs font-semibold text-slate-700 dark:text-slate-300">Cancel</button>
                <button type="submit" class="rounded-xl bg-blue-600 hover:bg-blue-700 px-4 py-2 text-xs font-semibold text-white">Move</button>
            </div>
        </form>
    </div>
</div>

<script>
const cvFilesBase = "{{ url('admin/files') }}";
function openCvModal(id) {
    const el = document.getElementById(id);
    if (el) { el.classList.remove('hidden'); el.classList.add('flex'); }
}
function closeCvModal(id) {
    const el = document.getElementById(id);
    if (el) { el.classList.add('hidden'); el.classList.remove('flex'); }
}
function openRenameModal(key, name) {
    document.getElementById('renameFileForm').action = `${cvFilesBase}/${encodeURIComponent(key)}/rename`;
    document.getElementById('renameFileInput').value = name || '';
    openCvModal('renameFileModal');
}
function openMoveModal(key, folderId) {
    document.getElementById('moveFileForm').action = `${cvFilesBase}/${encodeURIComponent(key)}/move`;
    document.getElementById('moveFolderSelect').value = folderId ? String(folderId) : '';
    openCvModal('moveFileModal');
}
</script>
@endsection
