<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\File;
use App\Models\Folder;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class VaultAuthController extends Controller
{
    use ApiResponse;

    private const MAX_ATTEMPTS = 5;
    private const LOCKOUT_MINUTES = 15;
    private const TOKEN_TTL_MINUTES = 30;

    private function issueVaultToken(int $userId): array
    {
        $token = Str::random(64);
        $expiresAt = now()->addMinutes(self::TOKEN_TTL_MINUTES);

        Cache::put("vault_token:{$token}", $userId, $expiresAt);

        return [
            'vault_token' => $token,
            'expires_at' => $expiresAt->toIso8601String(),
        ];
    }

    public function status(Request $request): JsonResponse
    {
        $user = $request->user();
        $isLockedOut = $user->vault_locked_until && now()->lessThan($user->vault_locked_until);

        $folderCount = Folder::where('user_id', $user->id)
            ->where('is_vault', true)
            ->count();

        $fileCount = File::where('user_id', $user->id)
            ->where('is_vault', true)
            ->count();

        return $this->success([
            'has_pin' => !empty($user->vault_pin_hash),
            'is_locked_out' => (bool) $isLockedOut,
            'locked_until' => $isLockedOut ? $user->vault_locked_until->toIso8601String() : null,
            'failed_attempts' => (int) $user->vault_failed_attempts,
            'folder_count' => $folderCount,
            'file_count' => $fileCount,
        ]);
    }

    public function setupPin(Request $request): JsonResponse
    {
        $request->validate([
            'pin' => ['required', 'digits:6'],
        ]);

        $user = $request->user();

        if (!empty($user->vault_pin_hash)) {
            return $this->error('Vault PIN is already set. Use change-pin instead.', 409);
        }

        $user->forceFill([
            'vault_pin_hash' => Hash::make($request->input('pin')),
            'vault_failed_attempts' => 0,
            'vault_locked_until' => null,
            'vault_pin_updated_at' => now(),
        ])->save();

        return $this->success(
            $this->issueVaultToken($user->id),
            'Vault PIN created successfully.',
            201
        );
    }

    public function unlock(Request $request): JsonResponse
    {
        $request->validate([
            'pin' => ['required', 'digits:6'],
        ]);

        $user = $request->user();

        if (empty($user->vault_pin_hash)) {
            return $this->error('Vault PIN is not configured yet.', 400);
        }

        if ($user->vault_locked_until && now()->lessThan($user->vault_locked_until)) {
            $seconds = now()->diffInSeconds($user->vault_locked_until);
            return $this->error("Too many attempts. Try again in {$seconds}s.", 423);
        }

        if (!Hash::check($request->input('pin'), $user->vault_pin_hash)) {
            $attempts = (int) $user->vault_failed_attempts + 1;
            $lockedUntil = $attempts >= self::MAX_ATTEMPTS
                ? now()->addMinutes(self::LOCKOUT_MINUTES)
                : null;

            $user->forceFill([
                'vault_failed_attempts' => $attempts,
                'vault_locked_until' => $lockedUntil,
            ])->save();

            $remaining = max(0, self::MAX_ATTEMPTS - $attempts);
            $msg = $lockedUntil
                ? 'Too many failed attempts. Vault locked for ' . self::LOCKOUT_MINUTES . ' minutes.'
                : "Incorrect PIN. {$remaining} attempt(s) remaining.";

            return $this->error($msg, $lockedUntil ? 423 : 401);
        }

        $user->forceFill([
            'vault_failed_attempts' => 0,
            'vault_locked_until' => null,
        ])->save();

        return $this->success(
            $this->issueVaultToken($user->id),
            'Personal Vault unlocked.'
        );
    }

    public function lock(Request $request): JsonResponse
    {
        $token = $request->header('X-Vault-Token');
        if (!empty($token)) {
            Cache::forget("vault_token:{$token}");
        }

        return $this->success(null, 'Personal Vault locked.');
    }

    public function changePin(Request $request): JsonResponse
    {
        $request->validate([
            'current_pin' => ['required', 'digits:6'],
            'new_pin' => ['required', 'digits:6', 'different:current_pin'],
        ]);

        $user = $request->user();

        if (empty($user->vault_pin_hash) || !Hash::check($request->input('current_pin'), $user->vault_pin_hash)) {
            return $this->error('Current PIN is incorrect.', 401);
        }

        $user->forceFill([
            'vault_pin_hash' => Hash::make($request->input('new_pin')),
            'vault_failed_attempts' => 0,
            'vault_locked_until' => null,
            'vault_pin_updated_at' => now(),
        ])->save();

        return $this->success(
            $this->issueVaultToken($user->id),
            'Vault PIN updated successfully.'
        );
    }

    public function forgotPin(Request $request): JsonResponse
    {
        $user = $request->user();
        $otp = str_pad((string) random_int(0, 999999), 6, "0", STR_PAD_LEFT);

        Cache::put("vault_pin_reset_otp:{$user->id}", Hash::make($otp), now()->addMinutes(10));

        try {
            \Illuminate\Support\Facades\Mail::raw(
                "Your CloudVault Personal Vault PIN reset code is: {$otp}\n\nThis code expires in 10 minutes.",
                function ($message) use ($user) {
                    $message->to($user->email)->subject("CloudVault Personal Vault PIN Reset Code");
                }
            );
        } catch (\Throwable $e) {
            return $this->error("Unable to send OTP email right now. Please try again.", 500);
        }

        return $this->success(null, "Verification code sent to {$user->email}.");
    }


    public function verifyResetOtp(Request $request): JsonResponse
    {
        $request->validate([
            "otp" => ["required", "digits:6"],
        ]);

        $user = $request->user();
        $cachedHash = Cache::get("vault_pin_reset_otp:{$user->id}");

        if (!$cachedHash || !Hash::check($request->input("otp"), $cachedHash)) {
            return $this->error("Invalid or expired verification code.", 422);
        }

        return $this->success(null, "Verification code confirmed.");
    }

    public function resetPin(Request $request): JsonResponse
    {
        $request->validate([
            "otp" => ["required", "digits:6"],
            "new_pin" => ["required", "digits:6"],
        ]);

        $user = $request->user();
        $cachedHash = Cache::get("vault_pin_reset_otp:{$user->id}");

        if (!$cachedHash || !Hash::check($request->input("otp"), $cachedHash)) {
            return $this->error("Invalid or expired verification code.", 422);
        }

        Cache::forget("vault_pin_reset_otp:{$user->id}");

        $user->forceFill([
            "vault_pin_hash" => Hash::make($request->input("new_pin")),
            "vault_failed_attempts" => 0,
            "vault_locked_until" => null,
            "vault_pin_updated_at" => now(),
        ])->save();

        return $this->success(
            $this->issueVaultToken($user->id),
            "Vault PIN reset successfully."
        );
    }
}
