<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Hub\HubEvents;
use App\Models\User;
use App\Services\Auth\RefreshTokenService;
use App\Services\CloudWatch\MonitoringContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class SpaAuthController extends Controller
{
    /**
     * Cookie-based login for first-party SPA clients.
     *
     * Flow:
     * - SPA calls GET /sanctum/csrf-cookie
     * - SPA calls POST /api/v1/spa/login with credentials (withCredentials/include)
     * - Session cookie authenticates future requests via auth:sanctum
     * - An httpOnly refresh cookie slides that session by 15 days, once a day
     */
    public function __construct(private readonly RefreshTokenService $refreshTokens) {}

    public function login(Request $request)
    {
        try {
            $request->validate([
                'email' => 'required|string|max:255',
                'password' => 'required',
            ]);

            /** @var \App\Models\User|null $user */
            $user = User::findByEmailOrUsername($request->email);

            if (!$user || !Hash::check($request->password, $user->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid email, username, or password',
                ], 401);
            }

            if (!$user->active) {
                return response()->json([
                    'success' => false,
                    'message' => 'Your account has been deactivated. Please contact support.',
                ], 401);
            }

            Auth::guard('web')->login($user);
            if ($request->hasSession()) {
                $request->session()->regenerate();
            }

            app(HubEvents::class)->send('login', $user, ['method' => 'email'], $request);

            return response()->json([
                'success' => true,
                'message' => 'Login successful',
                'data' => [
                    'user' => $user->toApiAuthPayload(),
                ],
            ])->withCookie($this->refreshTokens->issue($request, $user));
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            app(MonitoringContext::class)->reportHandledException($e, 'SPA login failed');

            return response()->json([
                'success' => false,
                'message' => 'Login failed. Please try again.',
            ], 500);
        }
    }

    public function logout(Request $request)
    {
        try {
            $refreshCookie = $this->refreshTokens->revokeFromRequest($request);

            Auth::guard('web')->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return response()->json([
                'success' => true,
                'message' => 'Successfully logged out',
            ])->withCookie($refreshCookie);
        } catch (\Exception $e) {
            app(MonitoringContext::class)->reportHandledException($e, 'SPA logout failed');

            return response()->json([
                'success' => false,
                'message' => 'Logout failed',
            ], 500);
        }
    }

    public function refresh(Request $request)
    {
        $user = Auth::guard('web')->user();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Session expired. Please log in again.',
            ], 401)->withCookie($this->refreshTokens->forgetCookie());
        }

        return response()->json([
            'success' => true,
            'message' => 'Session renewed',
            'data' => [
                'user' => $user->toApiAuthPayload(),
            ],
        ]);
    }

    public function me(Request $request)
    {
        $user = $request->user('sanctum');

        if (! $user) {
            return response()->noContent();
        }

        return response()->json([
            'success' => true,
            'data' => [
                'user' => $user->toApiAuthPayload(),
            ],
        ]);
    }
}

