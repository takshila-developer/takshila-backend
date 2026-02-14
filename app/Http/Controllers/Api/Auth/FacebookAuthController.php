<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Mail\WelcomeMail;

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
                // Update existing user with Facebook data
                $updateData = [
                    'facebook_id' => $facebookUser['id'],
                    'avatar' => $facebookUser['picture']['data']['url'] ?? null,
                    'name' => $facebookUser['name'] ?? $user->name,
                ];
                
                // Generate username if not set
                if (empty($user->username)) {
                    $updateData['username'] = User::generateUsername($facebookUser['name'] ?? $user->name);
                }
                
                $user->update($updateData);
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
                
                // Send welcome email for new OAuth users
                try {
                    Mail::to($user->email)->send(new WelcomeMail($user));
                } catch (\Exception $e) {
                    Log::error('Welcome email failed for user ID ' . $user->id . ' | Error: ' . $e->getMessage());
                }
            }

            // Check if user is active
            if (!$user->active) {
                return response()->json([
                    'success' => false,
                    'message' => 'Your account has been deactivated'
                ], 401);
            }

            // Create Sanctum token
            $token = $user->createToken('facebook_auth_token')->plainTextToken;

            return response()->json([
                'success' => true,
                'message' => 'Facebook authentication successful',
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

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Facebook API Auth Error: ' . $e->getMessage());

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
            Log::error('Facebook token verification exception: ' . $e->getMessage());
            return null;
        }
    }
}
