<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Support\Facades\Auth;

class EmailVerificationController extends Controller
{
    public function show()
    {
        // Show verification notice for authenticated users
        return view('auth.verify');
    }

    public function verify(EmailVerificationRequest $request)
    {
        // Fulfill the verification request
        // This automatically authenticates the user if not already authenticated
        $request->fulfill();

        // Redirect to verification success page
        return redirect()->route('verification.success');
    }

    public function resend(Request $request)
    {
        // Check if user is authenticated
        if (!Auth::check()) {
            return redirect()->route('login')->with('message', 'Please login to resend verification email.');
        }

        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('home');
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('message', 'Verification link sent!');
    }
}
