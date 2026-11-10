<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * This Laravel app (API + admin portal on development., ai. and app.takshila.co) must never be
 * indexed; only the Next.js storefront on takshila.co is. Applies to every response.
 */
class NoIndexResponses
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
