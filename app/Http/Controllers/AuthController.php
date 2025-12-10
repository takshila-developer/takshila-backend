<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Http;

class AuthController extends Controller
{
    /**
     * Verify reCAPTCHA token with Google
     */
    private function verifyRecaptcha($token)
    {
        if (empty($token)) {
            return false;
        }

        $secretKey = config('services.recaptcha.secret_key');
        
        $response = Http::asForm()->post('https://www.google.com/recaptcha/api/siteverify', [
            'secret' => $secretKey,
            'response' => $token,
        ]);

        $result = $response->json();

        // Check if verification was successful and score is acceptable (v3 returns score 0.0-1.0)
        return isset($result['success']) && $result['success'] === true && 
               isset($result['score']) && $result['score'] >= 0.5;

    }

    // Show login form
    public function showLoginForm(Request $request)
    {
        // If the user is already logged in, redirect to the dashboard or home page
        if (Auth::check()) {
            // Check if there's a redirect URL
            $redirectUrl = $request->get('redirect');
            if ($redirectUrl && filter_var($redirectUrl, FILTER_VALIDATE_URL)) {
                return redirect($redirectUrl);
            }
            return redirect()->route('home'); // or 'dashboard', depending on your app
        }

        return view('auth.login', ['redirect' => $request->get('redirect')]);
    }

    // Handle login request
    public function login(Request $request)
    {
        // Verify reCAPTCHA token
        $recaptchaToken = $request->input('recaptcha_token');
        if (!$this->verifyRecaptcha($recaptchaToken)) {
            return back()->withErrors(['recaptcha' => 'reCAPTCHA verification failed. Please try again.'])->withInput();
        }

        $credentials = $request->only('email', 'password');
        $redirectUrl = $request->get('redirect');

        if (Auth::attempt($credentials)) {
            // Check if user has verified email
            if (Auth::user()->hasVerifiedEmail()) {
                // Authentication passed, redirect to intended URL or home
                if ($redirectUrl && filter_var($redirectUrl, FILTER_VALIDATE_URL)) {
                    return redirect($redirectUrl);
                }
                return redirect()->route('home');
            } else {
                // User not verified, send verification email and redirect
                Auth::user()->sendEmailVerificationNotification();
                Auth::logout();
                return redirect()->route('verification.notice')->with('message', 'Please check your email to verify your account before logging in.');
            }
        }

        return back()->withErrors(['email' => 'Invalid credentials'])->withInput(['redirect' => $redirectUrl]);
    }

    // Show registration form
    public function showRegistrationForm()
    {
        return view('auth.register');
    }

    // Handle registration request
    public function register(Request $request)
    {
        // Verify reCAPTCHA token
        $recaptchaToken = $request->input('recaptcha_token');
        if (!$this->verifyRecaptcha($recaptchaToken)) {
            return back()->withErrors(['recaptcha' => 'reCAPTCHA verification failed. Please try again.'])->withInput();
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255|unique:users',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'phone' => 'nullable|string|max:20',
            'dob' => 'nullable|date',
            'terms_accepted' => 'required|accepted',
        ], [
            'terms_accepted.required' => 'You must accept the Terms and Conditions to continue.',
            'terms_accepted.accepted' => 'You must accept the Terms and Conditions to continue.',
            'username.required' => 'Username is required.',
            'username.unique' => 'This username is already taken.',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $user = User::create([
            'name' => $request->name,
            'username' => $request->username,
            'email' => $request->email,
            'password' => $request->password, // Password will be automatically hashed by the model's 'hashed' cast
            'phone' => $request->phone,
            'dob' => $request->dob,
        ]);

        // Log in the user first
        Auth::login($user);

        // Send verification email
        $user->sendEmailVerificationNotification();

        // Redirect to verification notice page
        return redirect()->route('verification.notice')->with('message', 'Registration successful! Please check your email to verify your account.');
    }

    // Handle logout request
    public function logout()
    {
        Auth::logout();
        return redirect()->route('login');
    }

    // Show verification notice page
    public function showVerificationNotice()
    {
        return view('auth.verify');
    }

    // Resend verification email
    public function resendVerificationEmail(Request $request)
    {
        $request->user()->sendEmailVerificationNotification();

        return back()->with('message', 'Verification link sent!');
    }

    /**
     * Show the form to request a password reset link.
     */
    public function showForgotPasswordForm()
    {
        return view('auth.forgot-password');
    }

    /**
     * Send a reset link to the given user.
     */
    public function sendResetLinkEmail(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
        ], [
            'email.exists' => 'We could not find a user with that email address.',
        ]);

        $status = Password::sendResetLink(
            $request->only('email')
        );

        return $status === Password::RESET_LINK_SENT
            ? back()->with(['status' => __($status)])
            : back()->withErrors(['email' => __($status)]);
    }

    /**
     * Show the password reset form.
     */
    public function showResetPasswordForm(Request $request, $token = null)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->email]);
    }

    /**
     * Reset the user's password.
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|min:8|confirmed',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill([
                    'password' => $password // Password will be automatically hashed by the model's 'hashed' cast
                ])->setRememberToken(Str::random(60));

                $user->save();

                event(new PasswordReset($user));
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', __($status))
            : back()->withErrors(['email' => [__($status)]]);
    }

}
