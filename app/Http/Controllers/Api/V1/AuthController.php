<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Mail\OtpCodeMail;
use App\Models\AuditLog;
use App\Models\EmailOtp;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    use ApiResponse;

    private const TOKEN_LIFETIME_DAYS = 30;
    private const MAX_ACTIVE_DEVICES  = 3;
    private const MAX_LOGIN_ATTEMPTS  = 5;

    private function defaultStorageLimitBytes(): int
    {
        $defaultMb = (int) (DB::table('settings')
            ->where('key', 'default_storage_limit_mb')
            ->value('value') ?: 5120);

        return max(1, $defaultMb) * 1024 * 1024;
    }

    private function sendOtp(string $email, string $purpose): string
    {
        EmailOtp::where('email', $email)
            ->where('purpose', $purpose)
            ->delete();

        $pin = (string) random_int(100000, 999999);

        EmailOtp::create([
            'email'      => $email,
            'purpose'    => $purpose,
            'otp_hash'   => Hash::make($pin),
            'expires_at' => now()->addMinutes(10),
        ]);

        Mail::to($email)->send(new OtpCodeMail($pin, $purpose));

        return $pin;
    }

    private function verifyOtpRecord(string $email, string $purpose, string $pin): ?string
    {
        $record = EmailOtp::where('email', $email)
            ->where('purpose', $purpose)
            ->latest()
            ->first();

        if (!$record) {
            return 'No active PIN found. Please request a new one.';
        }

        if ($record->isExpired()) {
            $record->delete();
            return 'This PIN has expired. Please request a new one.';
        }

        if ($record->attempts >= 5) {
            $record->delete();
            return 'Too many failed attempts. Please request a new PIN.';
        }

        if (!Hash::check($pin, $record->otp_hash)) {
            $record->increment('attempts');
            return 'Invalid 6-digit PIN.';
        }

        $record->delete();
        return null;
    }

    private function logAction(Request $request, ?int $userId, string $action): void
    {
        AuditLog::create([
            'user_id'    => $userId,
            'action'     => $action,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
        ]);
    }

    private function loginThrottleKey(Request $request, string $email): string
    {
        return 'login:' . strtolower(trim($email)) . '|' . $request->ip();
    }

    public function register(Request $request): JsonResponse
    {
        $normalizedEmail = strtolower(trim((string) $request->input('email')));
        $request->merge(['email' => $normalizedEmail]);

        $existingUser = User::where('email', $normalizedEmail)->first();

        if ($existingUser && is_null($existingUser->email_verified_at)) {
            $validated = $request->validate([
                'name'        => ['required', 'string', 'min:2', 'max:100'],
                'email'       => ['required', 'email:rfc,dns', 'max:255'],
                'password'    => ['required', 'string', 'min:8', 'confirmed'],
                'device_name' => ['nullable', 'string', 'max:100'],
            ], [
                'email.email'        => 'Please enter a valid email address.',
                'password.min'       => 'Password must be at least 8 characters.',
                'password.confirmed' => 'Passwords do not match.',
            ]);

            $existingUser->update([
                'name'                => trim($validated['name']),
                'password'            => $validated['password'],
                'storage_limit_bytes' => $existingUser->storage_limit_bytes ?? $this->defaultStorageLimitBytes(),
                'storage_used_bytes'  => $existingUser->storage_used_bytes ?? 0,
            ]);

            $this->sendOtp($existingUser->email, 'email_verification');
            $this->logAction($request, $existingUser->id, 'auth.register.resend_otp');

            return $this->success([
                'token' => null,
                'user'  => $existingUser->fresh()->toApiArray(),
            ], 'A new 6-digit verification PIN was sent to your email.', 200);
        }

        $validated = $request->validate([
            'name'        => ['required', 'string', 'min:2', 'max:100'],
            'email'       => ['required', 'email:rfc,dns', 'max:255', 'unique:users,email'],
            'password'    => ['required', 'string', 'min:8', 'confirmed'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ], [
            'email.email'        => 'Please enter a valid email address.',
            'email.unique'       => 'An account with this email already exists. Please sign in.',
            'password.min'       => 'Password must be at least 8 characters.',
            'password.confirmed' => 'Passwords do not match.',
        ]);

        $user = User::create([
            'name'                => trim($validated['name']),
            'email'               => $normalizedEmail,
            'password'            => $validated['password'],
            'storage_limit_bytes' => $this->defaultStorageLimitBytes(),
            'storage_used_bytes'  => 0,
        ]);

        $this->sendOtp($user->email, 'email_verification');
        $this->logAction($request, $user->id, 'auth.register');

        return $this->success([
            'token' => null,
            'user'  => $user->fresh()->toApiArray(),
        ], 'Account created. A 6-digit verification PIN was sent to your email.', 201);
    }

    public function verifyEmail(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
            'pin'   => ['required', 'digits:6'],
        ]);

        $email = strtolower(trim($validated['email']));
        $error = $this->verifyOtpRecord($email, 'email_verification', $validated['pin']);

        if ($error) {
            return $this->error($error, 422);
        }

        $user = User::where('email', $email)->firstOrFail();
        $user->forceFill(['email_verified_at' => now()])->save();
        $this->logAction($request, $user->id, 'auth.email_verified');

        return $this->success([
            'user' => $user->toApiArray(),
        ], 'Email verified successfully.');
    }

    public function resendVerificationPin(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
        ]);

        $user = User::where('email', strtolower(trim($validated['email'])))->firstOrFail();

        if (!is_null($user->email_verified_at)) {
            return $this->error('Email is already verified.', 400);
        }

        $this->sendOtp($user->email, 'email_verification');

        return $this->success(null, 'A new 6-digit verification PIN has been sent.');
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email'       => ['required', 'email'],
            'password'    => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $normalizedEmail = strtolower(trim($validated['email']));
        $throttleKey = $this->loginThrottleKey($request, $normalizedEmail);

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_LOGIN_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return $this->error("Too many login attempts. Try again in {$seconds} seconds.", 429);
        }

        $user = User::where('email', $normalizedEmail)->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            RateLimiter::hit($throttleKey, 60);
            return $this->error('Invalid email or password.', 401);
        }

        RateLimiter::clear($throttleKey);

        if (is_null($user->email_verified_at)) {
            $this->sendOtp($user->email, 'email_verification');
            $this->logAction($request, $user->id, 'auth.login.unverified_otp_sent');

            return response()->json([
                'success' => false,
                'message' => 'Please verify your email address. A new 6-digit PIN has been sent.',
                'data'    => null,
            ], 403);
        }

        $deviceName = trim((string) ($validated['device_name'] ?? '')) ?: 'android-app';

        // Replace existing token for the same device name
        $user->tokens()->where('name', $deviceName)->delete();

        // Enforce maximum active devices per user (keep newest MAX_ACTIVE_DEVICES - 1 before issuing new one)
        $existingTokens = $user->tokens()->orderByDesc('id')->get();
        if ($existingTokens->count() >= self::MAX_ACTIVE_DEVICES) {
            $tokensToRevoke = $existingTokens->slice(self::MAX_ACTIVE_DEVICES - 1);
            $user->tokens()->whereIn('id', $tokensToRevoke->pluck('id'))->delete();
        }

        $expiresAt = now()->addDays(self::TOKEN_LIFETIME_DAYS);
        $token = $user->createToken(
            name: $deviceName,
            abilities: ['*'],
            expiresAt: $expiresAt
        )->plainTextToken;

        $this->logAction($request, $user->id, 'auth.login');

        return $this->success([
            'token'      => $token,
            'expires_at' => $expiresAt->toIso8601String(),
            'user'       => $user->toApiArray(),
        ], 'Logged in successfully.');
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::where('email', $email)->first();

        if (!$user) {
            return $this->error('No account found with this email address.', 404);
        }

        $this->sendOtp($user->email, 'password_reset');
        $this->logAction($request, $user->id, 'auth.forgot_password');

        return $this->success(null, 'A 6-digit reset PIN has been sent to your email.');
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email'    => ['required', 'email', 'exists:users,email'],
            'pin'      => ['required', 'digits:6'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $email = strtolower(trim($validated['email']));
        $error = $this->verifyOtpRecord($email, 'password_reset', $validated['pin']);

        if ($error) {
            return $this->error($error, 422);
        }

        $user = User::where('email', $email)->firstOrFail();
        $user->forceFill([
            'password'          => $validated['password'],
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        // Revoke all old tokens after password reset
        $user->tokens()->delete();
        $this->logAction($request, $user->id, 'auth.password_reset_completed');

        return $this->success(null, 'Password updated successfully. Please log in with your new password.');
    }

    public function me(Request $request): JsonResponse
    {
        return $this->success([
            'user' => $request->user()->toApiArray(),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->currentAccessToken()?->delete();
        $this->logAction($request, $user->id, 'auth.logout');

        return $this->success(null, 'Logged out successfully.');
    }
}
