<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Exception;
use Illuminate\Support\Facades\Log;

class GoogleAuthController extends Controller
{
    /**
     * Get Google OAuth URL for API
     */
    public function redirectUrl(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'url' => Socialite::driver('google')
                    ->stateless()
                    ->redirect()
                    ->getTargetUrl()
            ]
        ]);
    }

    /**
     * Handle Google callback for API
     */
    public function handleCallback(Request $request): JsonResponse
    {
        try {
            $googleUser = Socialite::driver('google')->stateless()->user();

            // Find or create user
            $user = User::where('email', $googleUser->getEmail())->first();

            if ($user) {
                // Update existing user with Google data
                $user->update([
                    'google_id' => $googleUser->getId(),
                    'avatar' => $googleUser->getAvatar(),
                    'name' => $googleUser->getName(),
                ]);
            } else {
                // Create new user
                $user = User::create([
                    'name' => $googleUser->getName(),
                    'username' => Str::slug($googleUser->getName()) . '_' . Str::random(5),
                    'email' => $googleUser->getEmail(),
                    'google_id' => $googleUser->getId(),
                    'avatar' => $googleUser->getAvatar(),
                    'password' => Hash::make(Str::random(16)),
                    'email_verified_at' => now(),
                    'active' => true,
                ]);
            }

            // Check if user is active
            if (!$user->active) {
                return response()->json([
                    'success' => false,
                    'message' => 'Your account has been deactivated'
                ], 401);
            }

            // Create API token
            $token = $user->createToken('google_auth_token')->plainTextToken;

            return response()->json([
                'success' => true,
                'message' => 'Google authentication successful',
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'username' => $user->username,
                        'email' => $user->email,
                        'avatar' => $user->avatar,
                        'phone' => $user->phone,
                        'dob' => $user->dob,
                        'active' => $user->active,
                        'email_verified_at' => $user->email_verified_at,
                        'has_google' => !empty($user->google_id),
                        'has_facebook' => !empty($user->facebook_id),
                    ],
                    'access_token' => $token,
                    'token_type' => 'Bearer',
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Google API Auth Error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Google authentication failed'
            ], 500);
        }
    }

    /**
     * Direct Google auth with access token (for mobile apps)
     */
    public function authWithToken(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'access_token' => 'required|string',
            ]);

            // Get user data from Google using access token
            $googleUser = Socialite::driver('google')
                ->stateless()
                ->userFromToken($request->access_token);

            // Find or create user
            $user = User::where('email', $googleUser->getEmail())->first();

            if ($user) {
                // Update existing user
                $user->update([
                    'google_id' => $googleUser->getId(),
                    'avatar' => $googleUser->getAvatar(),
                    'name' => $googleUser->getName(),
                ]);
            } else {
                // Create new user
                $user = User::create([
                    'name' => $googleUser->getName(),
                    'email' => $googleUser->getEmail(),
                    'google_id' => $googleUser->getId(),
                    'avatar' => $googleUser->getAvatar(),
                    'password' => Hash::make(Str::random(16)),
                    'email_verified_at' => now(),
                    'active' => true,
                ]);
            }

            if (!$user->active) {
                return response()->json([
                    'success' => false,
                    'message' => 'Account deactivated'
                ], 401);
            }

            $token = $user->createToken('google_auth_token')->plainTextToken;

            return response()->json([
                'success' => true,
                'message' => 'Google authentication successful',
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'avatar' => $user->avatar,
                        'phone' => $user->phone,
                        'dob' => $user->dob,
                        'active' => $user->active,
                        'email_verified_at' => $user->email_verified_at,
                        'has_google' => !empty($user->google_id),
                        'has_facebook' => !empty($user->facebook_id),
                    ],
                    'access_token' => $token,
                    'token_type' => 'Bearer',
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Google Token Auth Error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Invalid Google access token'
            ], 401);
        }
    }
}