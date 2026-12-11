<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\File;
use App\Models\SharedLink;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SharedLinkController extends Controller
{
    private function findOwnedFile(Request $request, string $uuid): File
    {
        $file = File::where('uuid', $uuid)
            ->where('user_id', $request->user()->id)
            ->first();

        abort_if(!$file, 404, 'File not found.');

        return $file;
    }

    private function resolveLogoUrl(): ?string
    {
        $dbLogo = \Illuminate\Support\Facades\DB::table("settings")->where("key", "app_logo")->value("value");
        if (is_string($dbLogo) && trim($dbLogo) !== "") {
            return trim($dbLogo);
        }

        // Check common public paths first
        $publicCandidates = [
            'images/logo.png',
            'images/logo.jpg',
            'images/logo.jpeg',
            'images/logo.webp',
            'images/logo.svg',
            'logo.png',
            'logo.jpg',
            'logo.jpeg',
            'logo.webp',
            'logo.svg',
        ];

        foreach ($publicCandidates as $relPath) {
            if (file_exists(public_path($relPath))) {
                return asset($relPath);
            }
        }

        // Check public storage disk if logo exists there
        $storageCandidates = [
            'logo.png',
            'logo.jpg',
            'logo.webp',
            'images/logo.png',
            'branding/logo.png',
        ];

        foreach ($storageCandidates as $relPath) {
            if (Storage::disk('public')->exists($relPath)) {
                return Storage::disk('public')->url($relPath);
            }
        }

        return null;
    }
   
   public function index(Request $request): JsonResponse
    {
        $links = SharedLink::where('user_id', $request->user()->id)
            ->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->latest()
            ->get();

        $files = File::whereIn('id', $links->pluck('file_id'))
            ->get()
            ->keyBy('id');

        $data = $links->map(function (SharedLink $link) use ($files) {
            $file = $files->get($link->file_id);
            if (! $file) {
                return null;
            }
            $displayName = $file->original_name
                ?? $file->name
                ?? ('Shared File' . (!empty($file->extension) ? ".{$file->extension}" : ''));

            return [
                'id' => (string) $link->id,
                'file_uuid' => (string) $file->uuid,
                'file_name' => $displayName,
                'file_extension' => $file->extension ?? '',
                'token' => $link->token,
                'share_url' => url("/s/{$link->token}"),
                'has_password' => $link->password_hash !== null,
                'allow_download' => (bool) $link->allow_download,
                'download_count' => (int) ($link->download_count ?? 0),
                'expires_at' => $link->expires_at?->toIso8601String(),
                'created_at' => $link->created_at?->toIso8601String(),
            ];
        })->filter()->values();

        return response()->json([
            'success' => true,
            'message' => 'Shared links loaded.',
            'data' => $data,
        ]);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $link = SharedLink::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->where('is_active', true)
            ->firstOrFail();

        $link->update(['is_active' => false]);

        return response()->json([
            'success' => true,
            'message' => 'Share link revoked.',
            'data' => null,
        ]);
    }


    public function store(Request $request, string $uuid): JsonResponse
    {
        $file = $this->findOwnedFile($request, $uuid);

        $validated = $request->validate([
            'expires_in_hours' => ['nullable', 'integer', 'min:1', 'max:8760'],
            'password' => ['nullable', 'string', 'min:4', 'max:64'],
            'allow_download' => ['nullable', 'boolean'],
        ]);

        SharedLink::where('file_id', $file->id)
            ->where('user_id', $request->user()->id)
            ->where('is_active', true)
            ->update(['is_active' => false]);

        $expiresAt = !empty($validated['expires_in_hours'])
            ? now()->addHours((int) $validated['expires_in_hours'])
            : null;

        $plainPassword = isset($validated['password']) ? trim((string) $validated['password']) : '';

        $link = SharedLink::create([
            'user_id' => $request->user()->id,
            'file_id' => $file->id,
            'token' => Str::random(48),
            'password_hash' => $plainPassword !== '' ? Hash::make($plainPassword) : null,
            'allow_download' => array_key_exists('allow_download', $validated)
                ? (bool) $validated['allow_download']
                : true,
            'expires_at' => $expiresAt,
            'download_count' => 0,
            'is_active' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Share link created successfully.',
            'data' => [
                'id' => (string) $link->id,
                'token' => $link->token,
                'share_url' => url("/s/{$link->token}"),
                'has_password' => $link->password_hash !== null,
                'allow_download' => (bool) $link->allow_download,
                'expires_at' => $link->expires_at?->toIso8601String(),
            ],
        ], 201);
    }
    
    public function showActive(Request $request, string $uuid): JsonResponse
    {
        $file = $this->findOwnedFile($request, $uuid);

        $link = SharedLink::where('file_id', $file->id)
            ->where('user_id', $request->user()->id)
            ->where('is_active', true)
            ->latest()
            ->first();

        if (! $link || ($link->expires_at !== null && $link->expires_at->isPast())) {
            return response()->json([
                'success' => true,
                'message' => 'No active share link.',
                'data' => null,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Active share link loaded.',
            'data' => [
                'id' => (string) $link->id,
                'token' => $link->token,
                'share_url' => url("/s/{$link->token}"),
                'has_password' => $link->password_hash !== null,
                'allow_download' => (bool) $link->allow_download,
                'download_count' => (int) ($link->download_count ?? 0),
                'expires_at' => $link->expires_at?->toIso8601String(),
                'created_at' => $link->created_at?->toIso8601String(),
            ],
        ]);
    }

    public function revoke(Request $request, string $uuid): JsonResponse
    {
        $file = $this->findOwnedFile($request, $uuid);

        SharedLink::where('file_id', $file->id)
            ->where('user_id', $request->user()->id)
            ->where('is_active', true)
            ->update(['is_active' => false]);

        return response()->json(['success' => true, 'message' => 'Share link revoked.', 'data' => null]);
    }

    public function openPage(string $token, ?string $downloadError = null)
    {
        $logoUrl = $this->resolveLogoUrl();

        $link = SharedLink::with('file')
            ->where('token', $token)
            ->where('is_active', true)
            ->first();

        if (!$link || !$link->file) {
            return response()->view('shared-link', [
                'token' => $token,
                'logoUrl' => $logoUrl,
                'errorMessage' => 'This share link is invalid or has been revoked.',
            ], 404);
        }

        if ($link->isExpired()) {
            return response()->view('shared-link', [
                'token' => $token,
                'logoUrl' => $logoUrl,
                'errorMessage' => 'This share link has expired.',
            ], 410);
        }

        $bytes = (int) ($link->file->size_bytes ?? 0);
        $sizeText = $bytes > 0 ? number_format($bytes / 1048576, 2) . ' MB' : '';
        if ($bytes > 0 && $bytes < 1048576) {
            $sizeText = number_format($bytes / 1024, 1) . ' KB';
        }

        return response()->view('shared-link', [
            'token' => $token,
            'logoUrl' => $logoUrl,
            'fileName' => $link->file->original_name ?? ('Shared File.' . ($link->file->extension ?? 'bin')),
            'extension' => $link->file->extension ?? '',
            'sizeText' => $sizeText,
            'expiresText' => $link->expires_at ? 'Expires ' . $link->expires_at->format('d M Y, h:i A') : 'No expiry',
            'requiresPassword' => $link->password_hash !== null,
            'allowDownload' => (bool) $link->allow_download,
            'downloadError' => $downloadError,
        ]);
    }

    public function downloadPublic(Request $request, string $token)
    {
        $link = SharedLink::with('file')
            ->where('token', $token)
            ->where('is_active', true)
            ->first();

        if (!$link || !$link->file) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Share link is invalid or revoked.'], 404)
                : $this->openPage($token, 'This share link is invalid or revoked.');
        }

        if ($link->isExpired()) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Share link has expired.'], 410)
                : $this->openPage($token, 'This share link has expired.');
        }

        if (!$link->allow_download) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Downloads are disabled for this link.'], 403)
                : $this->openPage($token, 'Downloads are disabled for this link.');
        }

        if ($link->password_hash !== null) {
            $password = (string) $request->input('password', '');
            if ($password === '' || !Hash::check($password, $link->password_hash)) {
                return $request->expectsJson()
                    ? response()->json(['message' => 'Incorrect password.'], 401)
                    : $this->openPage($token, 'Incorrect password. Please try again.');
            }
        }

        $diskName = $link->file->disk ?? config('filesystems.default', 'local');
        $storagePath = $link->file->storage_key;

        if (!Storage::disk($diskName)->exists($storagePath)) {
            return $request->expectsJson()
                ? response()->json(['message' => 'File not found on storage.'], 404)
                : $this->openPage($token, 'File not found on server storage.');
        }

        $link->increment('download_count');

        return Storage::disk($diskName)->download(
            $storagePath,
            $link->file->original_name ?? ('download.' . ($link->file->extension ?? 'bin'))
        );
    }
}
