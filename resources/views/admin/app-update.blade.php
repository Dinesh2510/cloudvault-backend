@extends('admin.layouts.app')

@section('title', 'App Update Push')
@section('heading', 'Android App Update Notification Settings')
@section('subheading', 'Publish version info, upload APKs, and manage previously released APK history')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <!-- Left: Upload & Release Form -->
    <div class="lg:col-span-6 bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm">
        <p class="text-xs text-slate-500 dark:text-slate-400 mb-4">
            Served via <code class="text-blue-600 dark:text-blue-300">GET /api/app/version?version_code=1</code> (and <code class="text-blue-600 dark:text-blue-300">/api/v1/app/version</code>).
        </p>

        <form method="POST" action="{{ route('admin.app-update.update') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Latest Version Code (int)</label>
                    <input type="number" name="latest_version_code" id="latest_version_code" min="1" required
                           value="{{ old('latest_version_code', ($release->latest_version_code ?? 0) + 1) }}"
                           class="w-full rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Latest Version Name</label>
                    <input type="text" name="latest_version_name" id="latest_version_name" required maxlength="32"
                           value="{{ old('latest_version_name', $release->latest_version_name ?? '1.0.0') }}"
                           class="w-full rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Min Supported Version Code (Force Update below this)</label>
                <input type="number" name="min_supported_version_code" id="min_supported_version_code" min="1" required
                       value="{{ old('min_supported_version_code', $release->min_supported_version_code ?? 1) }}"
                       class="w-full rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Upload APK File (.apk)</label>
                <input type="file" name="apk_file" accept=".apk,application/vnd.android.package-archive"
                       class="block w-full text-xs text-slate-600 dark:text-slate-300 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 dark:file:bg-blue-950 dark:file:text-blue-300">
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                    Uploaded APKs are saved in <code class="text-blue-600 dark:text-blue-300">public/uploads/apks/</code> so every build stays preserved.
                </p>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">APK / Download URL (Required if not uploading APK file)</label>
                <input type="url" name="apk_url" id="apk_url" maxlength="500"
                       placeholder="https://storage.pixeldev.in/uploads/apks/cloudvault-v2.apk"
                       value="{{ old('apk_url', $release->apk_url ?? '') }}"
                       class="w-full rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Release Notes / Update Message</label>
                <textarea name="release_notes" id="release_notes" rows="3" maxlength="2000"
                          class="w-full rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-300 dark:border-slate-700 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white">{{ old('release_notes', $release->release_notes ?? '') }}</textarea>
            </div>

            <label class="inline-flex items-center gap-2.5 text-sm text-slate-800 dark:text-slate-200 cursor-pointer">
                <input type="checkbox" name="is_active" value="1"
                       {{ old('is_active', $release->is_active ?? true) ? 'checked' : '' }}
                       class="rounded bg-slate-50 dark:bg-slate-950 border-slate-300 dark:border-slate-700 text-blue-600">
                Set as active update notification for Android users
            </label>

            <div class="pt-2">
                <button type="submit" class="rounded-xl bg-blue-600 hover:bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white transition">
                    Publish APK Release
                </button>
            </div>
        </form>
    </div>

    <!-- Right: Uploaded APKs History -->
    <div class="lg:col-span-6 bg-white dark:bg-[#0F172A] border border-slate-200 dark:border-slate-800 rounded-2xl p-6 shadow-sm">
        <div class="flex items-center justify-between gap-2 mb-4">
            <div>
                <h2 class="text-base font-bold text-slate-900 dark:text-white">Uploaded APKs History</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">All previously published APK builds and download URLs</p>
            </div>
            <span class="rounded-full bg-slate-100 dark:bg-slate-800 px-2.5 py-1 text-xs font-semibold text-slate-700 dark:text-slate-300">
                {{ isset($releases) ? $releases->count() : 0 }} builds
            </span>
        </div>

        @if (!empty($releases) && $releases->count() > 0)
            <div class="space-y-3 max-h-[620px] overflow-y-auto pr-1">
                @foreach ($releases as $item)
                    @php
                        $relPath = ltrim(parse_url($item->apk_url, PHP_URL_PATH) ?? '', '/');
                        $fullDiskPath = public_path($relPath);
                        $fileExists = $relPath !== '' && file_exists($fullDiskPath);
                        $sizeMb = $fileExists ? number_format(filesize($fullDiskPath) / (1024 * 1024), 2) . ' MB' : null;
                    @endphp
                    <div class="rounded-xl border {{ $item->is_active ? 'border-blue-500/60 bg-blue-50/40 dark:bg-blue-950/20' : 'border-slate-200 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-950/40' }} p-3.5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-sm font-bold text-slate-900 dark:text-white">
                                        v{{ $item->latest_version_name }}
                                    </span>
                                    <span class="text-xs font-mono text-slate-500 dark:text-slate-400">
                                        (code {{ $item->latest_version_code }}, min {{ $item->min_supported_version_code }})
                                    </span>
                                    @if ($item->is_active)
                                        <span class="rounded-full bg-emerald-100 dark:bg-emerald-950 text-emerald-700 dark:text-emerald-300 px-2 py-0.5 text-[10px] font-bold uppercase">
                                            Active
                                        </span>
                                    @endif
                                    @if ($sizeMb)
                                        <span class="rounded-full bg-slate-200/80 dark:bg-slate-800 text-slate-700 dark:text-slate-300 px-2 py-0.5 text-[10px] font-semibold">
                                            {{ $sizeMb }}
                                        </span>
                                    @endif
                                </div>
                                <div class="text-xs text-blue-600 dark:text-blue-400 truncate mt-1">
                                    <a href="{{ $item->apk_url }}" target="_blank" rel="noopener" class="hover:underline">
                                        {{ $item->apk_url }}
                                    </a>
                                </div>
                                @if (!empty($item->release_notes))
                                    <p class="text-xs text-slate-600 dark:text-slate-400 mt-1.5 line-clamp-2">
                                        {{ $item->release_notes }}
                                    </p>
                                @endif
                                <div class="text-[11px] text-slate-400 mt-1.5">
                                    Published {{ optional($item->created_at)->format('d M Y, h:i A') ?? '—' }}
                                </div>
                            </div>

                            <div class="flex flex-col gap-1.5 shrink-0">
                                <a href="{{ $item->apk_url }}" target="_blank" rel="noopener"
                                   class="rounded-lg bg-slate-200 dark:bg-slate-800 hover:bg-slate-300 dark:hover:bg-slate-700 px-2.5 py-1 text-[11px] font-semibold text-slate-800 dark:text-slate-200 text-center">
                                    Download
                                </a>
                                <button type="button"
                                        onclick="fillReleaseForm(@js($item->apk_url), @js($item->latest_version_name), {{ (int) $item->min_supported_version_code }}, @js($item->release_notes ?? ''))"
                                        class="rounded-lg bg-blue-600/10 hover:bg-blue-600 text-blue-700 dark:text-blue-300 hover:text-white px-2.5 py-1 text-[11px] font-semibold transition">
                                    Reuse Link
                                </button>
                                <form method="POST" action="{{ route('admin.app-update.destroy', $item->id) }}"
                                      onsubmit="return confirm('Delete version v{{ $item->latest_version_name }} (code {{ $item->latest_version_code }}) including its APK file and database entry?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="w-full rounded-lg bg-rose-600/10 hover:bg-rose-600 text-rose-700 dark:text-rose-300 hover:text-white px-2.5 py-1 text-[11px] font-semibold transition">
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="rounded-xl border border-dashed border-slate-300 dark:border-slate-700 p-8 text-center text-xs text-slate-500 dark:text-slate-400">
                No APK releases recorded yet. Publish your first APK on the left to build history.
            </div>
        @endif
    </div>
</div>

<script>
function fillReleaseForm(url, versionName, minCode, notes) {
    const urlInput = document.getElementById('apk_url');
    const nameInput = document.getElementById('latest_version_name');
    const minInput = document.getElementById('min_supported_version_code');
    const notesInput = document.getElementById('release_notes');
    if (urlInput) urlInput.value = url || '';
    if (nameInput && versionName) nameInput.value = versionName;
    if (minInput && minCode) minInput.value = minCode;
    if (notesInput) notesInput.value = notes || '';
    urlInput?.scrollIntoView({ behavior: 'smooth', block: 'center' });
}
</script>
@endsection
