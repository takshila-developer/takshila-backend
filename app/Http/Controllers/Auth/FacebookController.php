<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ReferralService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

class FacebookController extends Controller
{
    public function redirectToFacebook(Request $request)
    {
        // Store redirect URL in session for after login
        if ($request->has('redirect')) {
            session(['facebook_redirect' => $request->get('redirect')]);
        }

        if ($request->filled('ref')) {
            session(['referral_code' => $request->string('ref')->toString()]);
        }

        return Socialite::driver('facebook')->redirect();
    }

    public function handleFacebookCallback()
    {
        try {
            $facebookUser = Socialite::driver('facebook')->user();

            // Check if user exists
            $user = User::where('email', $facebookUser->getEmail())->first();

            if ($user) {
                // Update existing user (avatar only set from OAuth on signup)
                $updateData = [
                    'name' => $facebookUser->getName(),
                    'facebook_id' => $facebookUser->getId(),
                    'email_verified_at' => now(), // Facebook users are pre-verified
                ];
                
                // Generate username if not set
                if (empty($user->username)) {
                    $updateData['username'] = User::generateUsername($facebookUser->getName());
                }
                
                $user->update($updateData);
            } else {
                // Create new user
                $user = User::create([
                    'name' => $facebookUser->getName(),
                    'username' => User::generateUsername($facebookUser->getName()),
                    'email' => $facebookUser->getEmail(),
                    'facebook_id' => $facebookUser->getId(),
                    'avatar' => $facebookUser->getAvatar(),
                    'password' => 'password', // Password will be automatically hashed by the model's 'hashed' cast
                    'email_verified_at' => now(), // Facebook users are pre-verified
                ]);

                app(ReferralService::class)->attributeSignup($user, session('referral_code'));
                session()->forget('referral_code');
            }

            // Log in the user
            Auth::login($user);

            // Check for redirect URL in session
            $redirectUrl = session('facebook_redirect');
            if ($redirectUrl && filter_var($redirectUrl, FILTER_VALIDATE_URL)) {
                session()->forget('facebook_redirect'); // Clear the session
                return redirect($redirectUrl);
            }

            return redirect()->route('home');

        } catch (\Exception $e) {
            return redirect()->route('login')->withErrors(['error' => 'Unable to login with Facebook']);
        }
    }

    public function userDeletion()
    {
        // User deletion handler
    }

    public function termsCondition()
    {
        return view('pages.terms-and-conditions');
    }

    public function privacyPolicy()
    {
        return view('pages.privacy-policy');
    }
}
