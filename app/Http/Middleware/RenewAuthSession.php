<?php

namespace App\Http\Middleware;

use App\Services\Auth\RefreshTokenService;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;
use Symfony\Component\HttpFoundation\Response;

/**
 * Once a day, slide the SPA session's 15-day window using the refresh cookie.
 * Also restores the session when the session cookie is gone but the refresh
 * cookie is still inside that window.
 */
class RenewAuthSession
{
    public function __construct(private readonly RefreshTokenService $refreshTokens) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->shouldSkip($request)) {
            return $next($request);
        }

        $this->refreshTokens->sync($request);

        return $next($request);
    }

    private function shouldSkip(Request $request): bool
    {
        if (! EnsureFrontendRequestsAreStateful::fromFrontend($request)) {
            return true;
        }

        return $request->is(
            '*/login',
            '*/register',
            '*/logout',
            '*/auth/google/verify',
            '*/auth/facebook/verify',
        );
    }
}
