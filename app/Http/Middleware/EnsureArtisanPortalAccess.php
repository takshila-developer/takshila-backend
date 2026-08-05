<?php

namespace App\Http\Middleware;

use App\Support\UserPermissions;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Requires an authenticated user with the web "merchant" (artisan) role.
 *
 * Also syncs the Sanctum-authenticated user onto the session "web" guard so
 * Spatie `permission:…,web` middleware can resolve Auth::guard('web')->user()
 * when the artisan portal calls APIs with a Bearer personal access token
 * (no browser session cookie).
 */
class EnsureArtisanPortalAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! UserPermissions::canAccessArtisanPortal($user)) {
            if ($user) {
                $token = $user->currentAccessToken();
                if ($token && method_exists($token, 'delete')) {
                    $token->delete();
                }
            }

            return response()->json([
                'success' => false,
                'message' => 'Invalid credentials',
            ], 403);
        }

        Auth::guard('web')->setUser($user);
        Auth::shouldUse('web');

        return $next($request);
    }
}
