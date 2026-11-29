<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppRelease;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AppReleaseController extends Controller
{
    public function edit(): View
    {
        $release = AppRelease::query()->where('is_active', true)->orderByDesc('id')->first()
            ?? AppRelease::query()->orderByDesc('id')->first();
        $releases = AppRelease::query()->orderByDesc('id')->limit(30)->get();

        return view('admin.app-update', compact('release', 'releases'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'latest_version_code' => ['required', 'integer', 'min:1'],
            'latest_version_name' => ['required', 'string', 'max:32'],
            'min_supported_version_code' => ['required', 'integer', 'min:1'],
            'apk_file' => ['nullable', 'file', 'max:204800', function ($attribute, $value, $fail) {
                $ext = strtolower((string) $value->getClientOriginalExtension());
                if ($ext !== 'apk') {
                    $fail('The uploaded file must be a valid .apk file.');
                }
            }],
            'apk_url' => ['nullable', 'url', 'max:500', 'required_without:apk_file'],
            'release_notes' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $apkUrl = trim((string) ($validated['apk_url'] ?? ''));

        if ($request->hasFile('apk_file')) {
            $uploadDir = public_path('uploads/apks');
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $cleanName = preg_replace('/[^A-Za-z0-9._-]/', '-', pathinfo($request->file('apk_file')->getClientOriginalName(), PATHINFO_FILENAME));
            $versionTag = 'v' . $validated['latest_version_code'] . '-' . preg_replace('/[^A-Za-z0-9._-]/', '-', $validated['latest_version_name']);
            $filename = ($cleanName ?: 'cloudvault') . '-' . $versionTag . '-' . Str::random(5) . '.apk';

            $request->file('apk_file')->move($uploadDir, $filename);
            $apkUrl = url('uploads/apks/' . $filename);
        }

        $isActive = $request->boolean('is_active', true);

        if ($isActive) {
            AppRelease::query()->update(['is_active' => false]);
        }

        AppRelease::create([
            'latest_version_code' => $validated['latest_version_code'],
            'latest_version_name' => $validated['latest_version_name'],
            'min_supported_version_code' => $validated['min_supported_version_code'],
            'apk_url' => $apkUrl,
            'release_notes' => $validated['release_notes'] ?? '',
            'is_active' => $isActive,
        ]);

        return back()->with('status', 'APK release published and added to history.');
    }

    public function destroy(AppRelease $release): RedirectResponse
    {
        $wasActive = (bool) $release->is_active;

        if (!empty($release->apk_url)) {
            $urlPath = ltrim((string) parse_url($release->apk_url, PHP_URL_PATH), '/');
            $publicRoot = realpath(public_path());
            $candidatePath = public_path($urlPath);
            $realFilePath = realpath($candidatePath);

            if (
                $publicRoot !== false &&
                $realFilePath !== false &&
                str_starts_with($realFilePath, $publicRoot . DIRECTORY_SEPARATOR) &&
                is_file($realFilePath) &&
                strtolower(pathinfo($realFilePath, PATHINFO_EXTENSION)) === 'apk'
            ) {
                @unlink($realFilePath);
            }
        }

        $release->delete();

        if ($wasActive) {
            $nextRelease = AppRelease::query()->orderByDesc('id')->first();
            if ($nextRelease) {
                $nextRelease->update(['is_active' => true]);
            }
        }

        return back()->with('status', 'APK release, file (if stored locally), and database record deleted.');
    }
}
