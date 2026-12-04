<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AdminPermissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;

/**
 * Server-side Google sign-in for the admin portal only. Customers sign in on the storefront, which
 * verifies Google tokens through /api/v1/auth/google/verify.
 */
class GoogleController extends Controller
{
    public const INTENT_ADMIN = 'admin';

    public function redirectToGoogle(Request $request)
    {
        if ($request->get('intent') !== self::INTENT_ADMIN) {
            return $this->storefrontSignIn();
        }

        session(['google_auth_intent' => self::INTENT_ADMIN]);

        return Socialite::driver('google')
            ->scopes(['openid', 'profile', 'email'])
            ->redirect();
    }

    public function handleGoogleCallback(Request $request)
    {
        $intent = session('google_auth_intent');
        session()->forget('google_auth_intent');

        if ($intent !== self::INTENT_ADMIN) {
            return $this->storefrontSignIn();
        }

        try {
            $googleUser = Socialite::driver('google')->user();

            $email = $googleUser->getEmail();
            $googleId = $googleUser->getId();

            if (! $email || ! $googleId) {
                return $this->oauthFailure($intent, 'Google did not return a valid account.');
            }

            // Staff accounts are matched by email, so Google must have verified it.
            if (! filter_var($googleUser->user['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                return $this->oauthFailure($intent, 'Your Google email address is not verified.');
            }

            $allowedDomains = config('auth.admin_google_domains', []);
            if ($allowedDomains !== [] && ! in_array(strtolower((string) substr(strrchr($email, '@'), 1)), $allowedDomains, true)) {
                return $this->oauthFailure($intent, 'Invalid credentials');
            }

            $user = User::query()
                ->where(function ($query) use ($googleId, $email) {
                    $query->where('google_id', $googleId)
                        ->orWhere('email', $email);
                })
                ->first();

            return $this->handleAdminIntent($request, $user, $googleUser);
        } catch (\Throwable $e) {
            Log::error('Google OAuth failed: '.$e->getMessage(), [
                'intent' => $intent,
                'trace' => $e->getTraceAsString(),
            ]);

            return $this->oauthFailure($intent, 'Unable to login with Google');
        }
    }

    private function handleAdminIntent(Request $request, ?User $user, $googleUser)
    {
        // Admin Google login reuses the same OAuth app — never auto-create staff.
        if (! $user) {
            return redirect()
                ->route('admin.login.form')
                ->withErrors(['email' => 'Invalid credentials']);
        }

        $user->forceFill([
            'google_id' => $googleUser->getId(),
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        if (! $user->active) {
            return redirect()
                ->route('admin.login.form')
                ->withErrors(['email' => 'Your account has been deactivated.']);
        }

        if (! AdminPermissions::canAccessPortal($user)) {
            return redirect()
                ->route('admin.login.form')
                ->withErrors(['email' => 'Invalid credentials']);
        }

        Auth::guard('admin')->login($user);
        Auth::shouldUse('admin');
        $request->session()->regenerate();

        return redirect()->route('admin.dashboard');
    }

    private function storefrontSignIn()
    {
        return redirect()->away(rtrim((string) config('services.frontend.url'), '/').'/login');
    }

    private function oauthFailure(?string $intent, string $message)
    {
        return redirect()
            ->route('admin.login.form')
            ->withErrors(['email' => $message]);
    }
}
