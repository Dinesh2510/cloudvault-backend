<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppRelease;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AppReleaseController extends Controller
{
    public function version(Request $request): JsonResponse
    {
        $currentCode = (int) $request->query('version_code', 0);

        $latest = AppRelease::query()
            ->where('is_active', true)
            ->orderByDesc('latest_version_code')
            ->first();

        if (!$latest) {
            return response()->json([
                'update_available' => false,
                'force_update' => false,
            ]);
        }

        $updateAvailable = $currentCode > 0 && $currentCode < $latest->latest_version_code;
        $forceUpdate = $currentCode > 0 && $currentCode < $latest->min_supported_version_code;

        return response()->json([
            'update_available' => $updateAvailable,
            'force_update' => $forceUpdate,
            'latest_version_code' => $latest->latest_version_code,
            'latest_version_name' => $latest->latest_version_name,
            'min_supported_version_code' => $latest->min_supported_version_code,
            'apk_url' => $latest->apk_url,
            'release_notes' => $latest->release_notes ?? '',
        ]);
    }
}