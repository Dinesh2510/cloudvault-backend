<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfNotAdmin
{
    public function handle(Request $request, Closure$next): Response
    {
        if (!Auth::guard('admin')->check()) {
            $request->session()->put('url.intended',$request->fullUrl());

            return redirect()
                ->route('admin.login')
                ->withErrors(['email' => 'Please sign in to access the admin panel.']);
        }

        $admin = Auth::guard('admin')->user();
        if (isset($admin->is_active) && !(bool)$admin->is_active) {
            Auth::guard('admin')->logout();
            $request->session()->invalidate();$request->session()->regenerateToken();

            return redirect()
                ->route('admin.login')
                ->withErrors(['email' => 'This admin account is inactive.']);
        }

        $response = $next($request);

        if (method_exists($response, 'headers')) {$response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            $response->headers->set('Pragma', 'no-cache');$response->headers->set('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');
        }

        return $response;
    }
}