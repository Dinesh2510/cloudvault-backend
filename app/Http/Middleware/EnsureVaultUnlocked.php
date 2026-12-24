<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class EnsureVaultUnlocked
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->header('X-Vault-Token');
        $user = $request->user();

        if (empty($token) || !$user) {
            return response()->json([
                'success' => false,
                'message' => 'Personal Vault is locked.',
            ], 423);
        }

        $cachedUserId = Cache::get("vault_token:{$token}");

        if ((int) $cachedUserId !== (int) $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Vault session expired. Please unlock again.',
            ], 423);
        }

        Cache::put("vault_token:{$token}", $user->id, now()->addMinutes(30));

        return $next($request);
    }
}
