<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards the bulk product import API with the server's PRODUCT_IMPORT_KEY (X-Import-Key header).
 */
class EnsureProductImportKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $configuredKey = (string) config('services.product_import.key');
        if ($configuredKey === '') {
            return response()->json([
                'success' => false,
                'message' => 'Product import is not enabled on this server (PRODUCT_IMPORT_KEY is not set).',
            ], 404);
        }

        if (! hash_equals($configuredKey, (string) $request->header('X-Import-Key', ''))) {
            Log::warning('Product import rejected: invalid import key', ['ip' => $request->ip(), 'path' => $request->path()]);

            return response()->json([
                'success' => false,
                'message' => 'Invalid import key.',
            ], 401);
        }

        return $next($request);
    }
}
