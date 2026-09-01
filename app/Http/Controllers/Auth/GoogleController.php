<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ReferralService;
use App\Support\AdminPermissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    public const INTENT_ADMIN = 'admin';

    public function redirectToGoogle(Request $request)
    {
        if ($request->has('redirect')) {
            session(['google_redirect' => $request->get('redirect')]);
        }

        if ($request->filled('ref')) {
            session(['referral_code' => $request->string('ref')->toString()]);
        }

        if ($request->get('intent') === self::INTENT_ADMIN || session('google_auth_intent') === self::INTENT_ADMIN) {
            session(['google_auth_intent' => self::INTENT_ADMIN]);
        }

        return Socialite::driver('google')
            ->scopes(['openid', 'profile', 'email'])
            ->redirect();
    }

    public function handleGoogleCallback(Request $request)
    {
        $intent = session('google_auth_intent');
        session()->forget('google_auth_intent');

        try {
            $googleUser = Socialite::driver('google')->user();

            $email = $googleUser->getEmail();
            $googleId = $googleUser->getId();

            if (! $email || ! $googleId) {
                return $this->oauthFailure($intent, 'Google did not return a valid account.');
            }

            $user = User::query()
                ->where(function ($query) use ($googleId, $email) {
                    $query->where('google_id', $googleId)
                        ->orWhere('email', $email);
                })
                ->first();

            if ($intent === self::INTENT_ADMIN) {
                return $this->handleAdminIntent($request, $user, $googleUser);
            }

            return $this->handleUserIntent($request, $user, $googleUser);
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

        Auth::guard('admin')->login($user, true);
        Auth::shouldUse('admin');
        $request->session()->regenerate();

        return redirect()->route('admin.dashboard');
    }

    private function handleUserIntent(Request $request, ?User $user, $googleUser)
    {
        if ($user) {
            $updateData = [
                'name' => $googleUser->getName(),
                'google_id' => $googleUser->getId(),
                'email_verified_at' => now(),
            ];

            if (empty($user->username)) {
                $updateData['username'] = User::generateUsername($googleUser->getName());
            }

            $user->update($updateData);
        } else {
            $user = User::create([
                'name' => $googleUser->getName(),
                'username' => User::generateUsername($googleUser->getName()),
                'email' => $googleUser->getEmail(),
                'google_id' => $googleUser->getId(),
                'avatar' => $googleUser->getAvatar(),
                'password' => 'password',
                'email_verified_at' => now(),
            ]);

            app(ReferralService::class)->attributeSignup($user, session('referral_code'));
            session()->forget('referral_code');
        }

        if (! $user->active) {
            return redirect()->route('login')->withErrors(['error' => 'Your account has been deactivated']);
        }

        Auth::login($user);

        $redirectUrl = session('google_redirect');
        if ($redirectUrl && filter_var($redirectUrl, FILTER_VALIDATE_URL)) {
            session()->forget('google_redirect');

            return redirect($redirectUrl);
        }

        return redirect()->route('home');
    }

    private function oauthFailure(?string $intent, string $message)
    {
        if ($intent === self::INTENT_ADMIN) {
            return redirect()
                ->route('admin.login.form')
                ->withErrors(['email' => $message]);
        }

        return redirect()->route('login')->withErrors(['error' => $message]);
    }
}
