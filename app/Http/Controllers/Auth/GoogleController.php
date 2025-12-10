<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use App\Models\User;

class GoogleController extends Controller
{
    public function redirectToGoogle(Request $request)
    {
        // Store redirect URL in session for after login
        if ($request->has('redirect')) {
            session(['google_redirect' => $request->get('redirect')]);
        }

        return Socialite::driver('google')
            ->redirect();
    }

    public function handleGoogleCallback()
    {
        try {
            $googleUser = Socialite::driver('google')->user();

            // Check if user exists
            $user = User::where('email', $googleUser->getEmail())->first();

            if ($user) {
                // Update existing user
                $updateData = [
                    'name' => $googleUser->getName(),
                    'google_id' => $googleUser->getId(),
                    'avatar' => $googleUser->getAvatar(),
                    'email_verified_at' => now(), // Google users are pre-verified
                ];
                
                // Generate username if not set
                if (empty($user->username)) {
                    $updateData['username'] = User::generateUsername($googleUser->getName());
                }
                
                $user->update($updateData);
            } else {
                // Create new user
                $user = User::create([
                    'name' => $googleUser->getName(),
                    'username' => User::generateUsername($googleUser->getName()),
                    'email' => $googleUser->getEmail(),
                    'google_id' => $googleUser->getId(),
                    'avatar' => $googleUser->getAvatar(),
                    'password' => 'password', // Password will be automatically hashed by the model's 'hashed' cast
                    'email_verified_at' => now(), // Google users are pre-verified
                ]);
            }

            // Log in the user
            Auth::login($user);

            // Check for redirect URL in session
            $redirectUrl = session('google_redirect');
            if ($redirectUrl && filter_var($redirectUrl, FILTER_VALIDATE_URL)) {
                session()->forget('google_redirect'); // Clear the session
                return redirect($redirectUrl);
            }

            return redirect()->route('home');

        } catch (\Exception $e) {
            return redirect()->route('login')->withErrors(['error' => 'Unable to login with Google']);
        }
    }
}

