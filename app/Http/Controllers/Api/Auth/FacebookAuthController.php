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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class FacebookAuthController extends Controller
{
    /**
     * Verify Facebook OAuth token and authenticate user
     * 
     * Frontend sends the Facebook access token after user authenticates
     * Backend verifies the token with Facebook and returns Sanctum token
     * 
     * @param Request $request - Should contain 'token' (Facebook access token)
     */
    public function verify(Request $request)
    {
        try {
            $request->validate([
                'token' => 'required|string', // Facebook access token
                'ref' => 'nullable|string|max:64',
                'referral_code' => 'nullable|string|max:64',
            ]);

            $accessToken = $request->input('token');
            $apiFacebookConfig = config('services.api_facebook');

            // Verify the token with Facebook and get user info
            $facebookUser = $this->verifyFacebookToken($accessToken, $apiFacebookConfig);

            if (!$facebookUser) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid Facebook token'
                ], 401);
            }

            // Find or create user
            $user = User::where('email', $facebookUser['email'])->first();

            if ($user) {
                // Same as Google: an unverified account may belong to whoever registered the address first.
                $takesOverUnverified = $user->email_verified_at === null;

                // Update existing user (do not overwrite avatar — only set from OAuth on signup)
                $updateData = [
                    'facebook_id' => $facebookUser['id'],
                    'name' => $facebookUser['name'] ?? $user->name,
                ];
                if ($takesOverUnverified) {
                    $updateData['password'] = Hash::make(Str::random(64));
                    $updateData['email_verified_at'] = now();
                }
                
                // Generate username if not set
                if (empty($user->username)) {
                    $updateData['username'] = User::generateUsername($facebookUser['name'] ?? $user->name);
                }
                
                $user->update($updateData);

                if ($takesOverUnverified) {
                    app(RefreshTokenService::class)->revokeAllFor($user);
                }
            } else {
                // Create new user
                $user = User::create([
                    'name' => $facebookUser['name'] ?? 'User',
                    'username' => User::generateUsername($facebookUser['name'] ?? 'User'),
                    'email' => $facebookUser['email'],
                    'facebook_id' => $facebookUser['id'],
                    'avatar' => $facebookUser['picture']['data']['url'] ?? null,
                    'password' => Hash::make(Str::random(16)),
                    'email_verified_at' => now(), // Facebook emails are pre-verified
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

            app(HubEvents::class)->send($user->wasRecentlyCreated ? 'sign_up' : 'login', $user, ['method' => 'facebook'], $request);

            // Create Sanctum token
            $token = $user->createToken('facebook_auth_token')->plainTextToken;

            return response()->json([
                'success' => true,
                'message' => 'Facebook authentication successful',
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
            app(MonitoringContext::class)->reportHandledException($e, 'Facebook API Auth Error');

            return response()->json([
                'success' => false,
                'message' => 'Facebook authentication failed'
            ], 500);
        }
    }

    /**
     * Verify Facebook access token with Facebook's API
     */
    private function verifyFacebookToken($accessToken, $config)
    {
        try {
            // The token must have been issued to OUR Facebook app. Without this check, a token
            // any other Facebook app obtained for a person could be used to sign in as them here.
            $appId = $config['client_id'] ?? null;
            $appSecret = $config['client_secret'] ?? null;
            if (empty($appId) || empty($appSecret)) {
                Log::error('Facebook app ID/secret not configured; refusing Facebook sign-in');
                return null;
            }

            $debugResponse = Http::get('https://graph.facebook.com/debug_token', [
                'input_token' => $accessToken,
                'access_token' => $appId . '|' . $appSecret,
            ]);
            $debug = $debugResponse->successful() ? ($debugResponse->json('data') ?? []) : [];

            if (empty($debug['is_valid']) || (string) ($debug['app_id'] ?? '') !== (string) $appId) {
                Log::error('Facebook token is invalid or was issued to another app');
                return null;
            }

            // First, verify the token is valid
            $verifyResponse = Http::get('https://graph.facebook.com/me', [
                'access_token' => $accessToken,
                'fields' => 'id,name,email'
            ]);

            if (!$verifyResponse->successful()) {
                Log::error('Facebook token verification failed: ' . $verifyResponse->body());
                return null;
            }

            $userData = $verifyResponse->json();

            // Accounts are matched by email; without one (Facebook lets people withhold it)
            // there is nothing safe to match on.
            if (empty($userData['email']) || empty($userData['id']) || (string) $userData['id'] !== (string) ($debug['user_id'] ?? '')) {
                Log::error('Facebook profile has no email or does not match the checked token');
                return null;
            }

            // Get user picture
            $pictureResponse = Http::get('https://graph.facebook.com/me/picture', [
                'access_token' => $accessToken,
                'redirect' => false,
                'type' => 'large'
            ]);

            $pictureData = $pictureResponse->successful() ? $pictureResponse->json() : null;

            return [
                'id' => $userData['id'] ?? null,
                'email' => $userData['email'] ?? null,
                'name' => $userData['name'] ?? null,
                'picture' => $pictureData ?? ['data' => ['url' => null]],
            ];

        } catch (\Exception $e) {
            app(MonitoringContext::class)->reportHandledException($e, 'Facebook token verification exception');
            return null;
        }
    }
}
