<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Hub\HubEvents;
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
                'token' => 'required_without:access_token|nullable|string', // Google ID token (Google's own button / One Tap)
                'access_token' => 'required_without:token|nullable|string', // OAuth access token (popup from a custom button)
                'ref' => 'nullable|string|max:64',
                'referral_code' => 'nullable|string|max:64',
            ]);

            $apiGoogleConfig = config('services.api_google');

            // Verify the token with Google
            $googleUser = $request->filled('token')
                ? $this->verifyGoogleToken($request->input('token'), $apiGoogleConfig)
                : $this->verifyGoogleAccessToken($request->input('access_token'), $apiGoogleConfig);

            if (!$googleUser) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid Google token'
                ], 401);
            }

            // Find or create user
            $user = User::where('email', $googleUser['email'])->first();

            if ($user) {
                // An unverified account may have been registered by someone else with this address. Google has
                // now proven who owns it, so whoever chose the existing password is signed out and locked out.
                $takesOverUnverified = $user->email_verified_at === null;

                // Update existing user (do not overwrite avatar — only set from OAuth on signup)
                $updateData = [
                    'google_id' => $googleUser['sub'],
                    'name' => $googleUser['name'] ?? $user->name,
                    'email_verified_at' => now(), // Google users are pre-verified
                ];
                if ($takesOverUnverified) {
                    $updateData['password'] = Hash::make(Str::random(64));
                }
                
                // Generate username if not set
                if (empty($user->username)) {
                    $updateData['username'] = User::generateUsername($googleUser['name'] ?? $user->name);
                }
                
                $user->update($updateData);

                if ($takesOverUnverified) {
                    app(RefreshTokenService::class)->revokeAllFor($user);
                }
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

            app(HubEvents::class)->send($user->wasRecentlyCreated ? 'sign_up' : 'login', $user, ['method' => 'google'], $request);

            // Create Sanctum token
            $token = $user->createToken('google_auth_token')->plainTextToken;

            return response()->json([
                'success' => true,
                'message' => 'Google authentication successful',
                'data' => [
                    'user' => $user->fresh()->toApiAuthPayload(),
                    'is_new_user' => $user->wasRecentlyCreated,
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
     * Verify a Google OAuth access token (from the popup a custom "Google" button opens)
     * and load the user's profile.
     *
     * The token must have been issued to our own client ID; otherwise a token another
     * app obtained for the same Google user could be replayed here.
     */
    private function verifyGoogleAccessToken($accessToken, $config)
    {
        try {
            $info = Http::get('https://oauth2.googleapis.com/tokeninfo', [
                'access_token' => $accessToken,
            ]);

            if (!$info->successful()) {
                Log::error('Google access token verification failed: ' . $info->body());
                return null;
            }

            $tokenData = $info->json();

            // Issued to our client (aud for access tokens, azp as a fallback)
            $audience = $tokenData['aud'] ?? $tokenData['azp'] ?? null;
            if (!$this->isOurClient($audience, $config)) {
                Log::error('Google access token audience mismatch');
                return null;
            }

            if (isset($tokenData['expires_in']) && (int) $tokenData['expires_in'] <= 0) {
                Log::error('Google access token expired');
                return null;
            }

            $profile = Http::withToken($accessToken)->get('https://openidconnect.googleapis.com/v1/userinfo');

            if (!$profile->successful()) {
                Log::error('Google userinfo request failed: ' . $profile->body());
                return null;
            }

            $userData = $profile->json();

            // Only trust verified Google emails, and the profile must match the checked token.
            if (empty($userData['email']) || !$this->isTrue($userData['email_verified'] ?? null)) {
                Log::error('Google account email missing or not verified');
                return null;
            }
            if (empty($tokenData['sub']) || ($userData['sub'] ?? null) !== $tokenData['sub']) {
                Log::error('Google userinfo subject mismatch');
                return null;
            }

            return [
                'sub' => $userData['sub'],
                'email' => $userData['email'],
                'name' => $userData['name'] ?? null,
                'picture' => $userData['picture'] ?? null,
                'email_verified' => true,
            ];

        } catch (\Exception $e) {
            app(MonitoringContext::class)->reportHandledException($e, 'Google access token verification exception');
            return null;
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
            if (!$this->isOurClient($tokenData['aud'] ?? null, $config)) {
                Log::error('Google token audience mismatch');
                return null;
            }

            // Issued by Google
            if (!in_array($tokenData['iss'] ?? null, ['accounts.google.com', 'https://accounts.google.com'], true)) {
                Log::error('Google token issuer mismatch');
                return null;
            }

            // Verify token hasn't expired
            if (isset($tokenData['exp']) && $tokenData['exp'] < time()) {
                Log::error('Google token expired');
                return null;
            }

            // Accounts are matched by email, so an unverified Google email must never sign
            // anyone in: it would open the Takshila account that owns that address.
            // tokeninfo returns email_verified as the string "true"/"false".
            if (empty($tokenData['email']) || empty($tokenData['sub']) || !$this->isTrue($tokenData['email_verified'] ?? null)) {
                Log::error('Google token email missing or not verified');
                return null;
            }

            return [
                'sub' => $tokenData['sub'], // Google user ID
                'email' => $tokenData['email'],
                'name' => $tokenData['name'] ?? null,
                'picture' => $tokenData['picture'] ?? null,
                'email_verified' => true,
            ];

        } catch (\Exception $e) {
            app(MonitoringContext::class)->reportHandledException($e, 'Google token verification exception');
            return null;
        }
    }

    /** The token was issued to our Google client. Fails closed if the client ID isn't configured. */
    private function isOurClient($audience, $config): bool
    {
        $clientId = $config['client_id'] ?? null;

        return is_string($clientId) && $clientId !== '' && $audience === $clientId;
    }

    /** Google sends booleans as true or as the string "true" depending on the endpoint. */
    private function isTrue($value): bool
    {
        return $value === true || $value === 'true';
    }
}