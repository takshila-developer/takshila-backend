<?php

namespace App\Http\Controllers\Api\Artisan;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\UserPermissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Issues a short-lived artisan token for the bulk product import script, authorised by
 * the server's PRODUCT_IMPORT_KEY instead of the artisan's password.
 */
class ImportTokenController extends Controller
{
    private const TOKEN_TTL_HOURS = 2;

    public function store(Request $request): JsonResponse
    {
        $configuredKey = (string) config('services.product_import.key');
        if ($configuredKey === '') {
            return response()->json([
                'success' => false,
                'message' => 'Product import is not enabled on this server (PRODUCT_IMPORT_KEY is not set).',
            ], 404);
        }

        if (! hash_equals($configuredKey, (string) $request->header('X-Import-Key', ''))) {
            Log::warning('Product import token rejected: invalid import key', ['ip' => $request->ip()]);

            return response()->json([
                'success' => false,
                'message' => 'Invalid import key.',
            ], 401);
        }

        try {
            $validated = $request->validate([
                'email' => 'required|email',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        }

        try {
            $user = User::where('email', $validated['email'])->first();
            if (! $user) {
                return response()->json([
                    'success' => false,
                    'message' => "No user found with email {$validated['email']}.",
                ], 404);
            }

            if (
                ! UserPermissions::canAccessArtisanPortal($user)
                || ! $user->checkPermissionTo('artisan.products.create', UserPermissions::GUARD)
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'This user is not an active, approved artisan allowed to create products.',
                ], 403);
            }

            $expiresAt = now()->addHours(self::TOKEN_TTL_HOURS);
            $token = $user->createToken('product-import', ['*'], $expiresAt)->plainTextToken;

            Log::info('Product import token issued', ['user_id' => $user->id, 'ip' => $request->ip()]);

            return response()->json([
                'success' => true,
                'message' => 'Import token issued.',
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                    ],
                    'access_token' => $token,
                    'token_type' => 'Bearer',
                    'expires_at' => $expiresAt->toIso8601String(),
                ],
            ], 201);
        } catch (\Exception $e) {
            Log::error('Product import token failed', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to issue import token.',
            ], 500);
        }
    }
}
