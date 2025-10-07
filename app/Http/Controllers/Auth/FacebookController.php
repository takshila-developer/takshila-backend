<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

class FacebookController extends Controller
{
    public function redirectToFacebook()
    {
        return Socialite::driver('facebook')->redirect();
    }

    public function handleFacebookCallback()
    {
        try {
            $facebookUser = Socialite::driver('facebook')->user();

            $user = User::updateOrCreate([
                'email' => $facebookUser->getEmail(),
            ], [
                'name' => $facebookUser->getName(),
                'facebook_id' => $facebookUser->getId(),
                'avatar' => $facebookUser->getAvatar(),
                'password' => bcrypt('password'), // Or generate a random password
                'email_verified_at' => now(), // Facebook users are pre-verified
            ]);

            // Log in the user
            Auth::login($user);

            return redirect()->route('home');

        } catch (\Exception $e) {
            return redirect()->route('login')->withErrors(['error' => 'Unable to login with Facebook']);
        }
    }

    public function userDeletion()
    {
        dd('asd');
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
