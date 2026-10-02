<?php

namespace App\Http\Controllers\Api\Artisan;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\RefreshTokenService;
use App\Services\CloudWatch\MonitoringContext;
use App\Support\UserPermissions;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Artisan dashboard auth — same {@see User} model and rules as primary API login.
 */
class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        try {
            $user = $this->validatedUserOrFail($request);

            $token = $user->createToken('artisan')->plainTextToken;

            return response()->json([
                'success' => true,
                'message' => 'Login successful',
                'data' => [
                    'user' => $user->toApiAuthPayload(),
                    'access_token' => $token,
                    'token_type' => 'Bearer',
                ],
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (HttpResponseException $e) {
            /** @var \Symfony\Component\HttpFoundation\Response $response */
            $response = $e->getResponse();

            return $response instanceof JsonResponse
                ? $response
                : response()->json(['success' => false, 'message' => 'Login failed'], $response->getStatusCode());
        } catch (\Exception $e) {
            app(MonitoringContext::class)->reportHandledException($e, 'Artisan login failed');

            return response()->json([
                'success' => false,
                'message' => 'Login failed. Please try again.',
            ], 500);
        }
    }

    public function spaLogin(Request $request): JsonResponse
    {
        try {
            $user = $this->validatedUserOrFail($request);

            Auth::guard('web')->login($user);
            if ($request->hasSession()) {
                $request->session()->regenerate();
            }

            return response()->json([
                'success' => true,
                'message' => 'Login successful',
                'data' => [
                    'user' => $user->toApiAuthPayload(),
                ],
            ])->withCookie(app(RefreshTokenService::class)->issue($request, $user));
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (HttpResponseException $e) {
            /** @var \Symfony\Component\HttpFoundation\Response $response */
            $response = $e->getResponse();

            return $response instanceof JsonResponse
                ? $response
                : response()->json(['success' => false, 'message' => 'Login failed'], $response->getStatusCode());
        } catch (\Exception $e) {
            app(MonitoringContext::class)->reportHandledException($e, 'Artisan SPA login failed');

            return response()->json([
                'success' => false,
                'message' => 'Login failed. Please try again.',
            ], 500);
        }
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'success' => true,
            'data' => [
                'user' => $user?->toApiAuthPayload(),
            ],
        ]);
    }

    public function spaLogout(Request $request): JsonResponse
    {
        try {
            $refreshCookie = app(RefreshTokenService::class)->revokeFromRequest($request);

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
            app(MonitoringContext::class)->reportHandledException($e, 'Artisan SPA logout failed');

            return response()->json([
                'success' => false,
                'message' => 'Logout failed',
            ], 500);
        }
    }

    public function logout(Request $request): JsonResponse
    {
        try {
            $token = $request->user()?->currentAccessToken();
            if ($token && method_exists($token, 'delete')) {
                $token->delete();
            }

            $refreshCookie = app(RefreshTokenService::class)->revokeFromRequest($request);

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
            app(MonitoringContext::class)->reportHandledException($e, 'Artisan logout failed');

            return response()->json([
                'success' => false,
                'message' => 'Logout failed',
            ], 500);
        }
    }

    /**
     * @throws ValidationException
     */
    private function validatedUserOrFail(Request $request): User
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => 'Invalid email or password',
            ], 401));
        }

        if (! $user->active) {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => 'Your account has been deactivated. Please contact support.',
            ], 401));
        }

        if (! UserPermissions::canAccessArtisanPortal($user)) {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => 'Invalid email or password',
            ], 401));
        }

        return $user;
    }
}
