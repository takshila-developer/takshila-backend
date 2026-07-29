<?php

namespace App\Http\Middleware;

use App\Support\UserPermissions;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Requires an authenticated user with the web "merchant" (artisan) role.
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

        return $next($request);
    }
}
