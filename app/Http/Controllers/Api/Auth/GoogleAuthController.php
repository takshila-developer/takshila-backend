<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Mail\WelcomeMail;
use App\Models\User;
use App\Services\Auth\RefreshTokenService;
use App\Services\CloudWatch\MonitoringContext;
use App\Services\ReferralService;
use App\Support\UserPermissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class GoogleAuthController extends Controller
{
    /**
     * Verify Google OAuth token and authenticate user
     * 
     * Frontend sends the Google OAuth token/ID token after user authenticates
     * Backend verifies the token with Google and returns Sanctum token
     * 
     * @param Request $request - Should contain 'token' or 'id_token' from Google
     */
    public function verify(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'token' => 'required|string', // Google ID token
                'ref' => 'nullable|string|max:64',
                'referral_code' => 'nullable|string|max:64',
            ]);

            $idToken = $request->input('token');
            $apiGoogleConfig = config('services.api_google');

            // Verify the token with Google
            $googleUser = $this->verifyGoogleToken($idToken, $apiGoogleConfig);

            if (!$googleUser) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid Google token'
                ], 401);
            }

            // Find or create user
            $user = User::where('email', $googleUser['email'])->first();

            if ($user) {
                // Update existing user (do not overwrite avatar — only set from OAuth on signup)
                $updateData = [
                    'google_id' => $googleUser['sub'],
                    'name' => $googleUser['name'] ?? $user->name,
                    'email_verified_at' => now(), // Google users are pre-verified
                ];
                
                // Generate username if not set
                if (empty($user->username)) {
                    $updateData['username'] = User::generateUsername($googleUser['name'] ?? $user->name);
                }
                
                $user->update($updateData);
            } else {
                // Create new user
                $user = User::create([
                    'name' => $googleUser['name'] ?? 'User',
                    'username' => User::generateUsername($googleUser['name'] ?? 'User'),
                    'email' => $googleUser['email'],
                    'google_id' => $googleUser['sub'],
                    'avatar' => $googleUser['picture'] ?? null,
                    'password' => Hash::make(Str::random(16)),
                    'email_verified_at' => now(), // Google emails are pre-verified
                    'active' => true,
                ]);

                UserPermissions::assignDefaultCustomerRole($user);

                try {
                    app(ReferralService::class)->attributeSignup(
                        $user,
                        $request->input('ref') ?: $request->input('referral_code')
                    );
                } catch (\Exception $e) {
                    Log::warning('Referral attribution failed for user ID '.$user->id.' | '.$e->getMessage());
                }
                
                // Send welcome email for new OAuth users
                try {
                    Mail::to($user->email)->send(new WelcomeMail($user));
                } catch (\Exception $e) {
                    app(MonitoringContext::class)->reportHandledException(
                        $e,
                        'Welcome email failed for user ID '.$user->id
                    );
                }
            }

            // Check if user is active
            if (!$user->active) {
                return response()->json([
                    'success' => false,
                    'message' => 'Your account has been deactivated'
                ], 401);
            }

            // Establish a first-party session for SPA cookie auth.
            Auth::guard('web')->login($user);
            if ($request->hasSession()) {
                $request->session()->regenerate();
            }

            // Create Sanctum token
            $token = $user->createToken('google_auth_token')->plainTextToken;

            return response()->json([
                'success' => true,
                'message' => 'Google authentication successful',
                'data' => [
                    'user' => $user->fresh()->toApiAuthPayload(),
                    'access_token' => $token,
                    'token_type' => 'Bearer',
                ]
            ])->withCookie(app(RefreshTokenService::class)->issue($request, $user));

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            app(MonitoringContext::class)->reportHandledException($e, 'Google API Auth Error');

            return response()->json([
                'success' => false,
                'message' => 'Google authentication failed'
            ], 500);
        }
    }

    /**
     * Verify Google ID token with Google's API
     */
    private function verifyGoogleToken($idToken, $config)
    {
        try {
            // Verify token with Google
            $response = Http::get('https://oauth2.googleapis.com/tokeninfo', [
                'id_token' => $idToken
            ]);

            if (!$response->successful()) {
                Log::error('Google token verification failed: ' . $response->body());
                return null;
            }

            $tokenData = $response->json();

            // Verify the token is for our client
            if ($tokenData['aud'] !== $config['client_id']) {
                Log::error('Google token audience mismatch');
                return null;
            }

            // Verify token hasn't expired
            if (isset($tokenData['exp']) && $tokenData['exp'] < time()) {
                Log::error('Google token expired');
                return null;
            }

            return [
                'sub' => $tokenData['sub'] ?? null, // Google user ID
                'email' => $tokenData['email'] ?? null,
                'name' => $tokenData['name'] ?? null,
                'picture' => $tokenData['picture'] ?? null,
                'email_verified' => $tokenData['email_verified'] ?? false,
            ];

        } catch (\Exception $e) {
            app(MonitoringContext::class)->reportHandledException($e, 'Google token verification exception');
            return null;
        }
    }
}