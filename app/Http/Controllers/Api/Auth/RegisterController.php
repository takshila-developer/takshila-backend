<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Hub\HubEvents;
use App\Hub\MarketingConsent;
use App\Models\User;
use App\Services\Auth\RefreshTokenService;
use App\Services\ReferralService;
use App\Support\UserPermissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;


class RegisterController extends Controller
{
    public function register(Request $request)
    {
        try {
            // Validate request
            $request->validate([
                // Letters in any language, spaces, apostrophes, commas, dots and hyphens: no markup, digits or emoji.
                'name' => ['required', 'string', 'max:100', "regex:/^[\\pL\\pM][\\pL\\pM\\s',.\\-]*$/u"],
                'username' => 'required|string|max:255|unique:users',
                'email' => 'required|string|email|max:255|unique:users',
                'password' => ['required', 'string', 'confirmed', \Illuminate\Validation\Rules\Password::min(8)->uncompromised()],
                'phone' => 'nullable|string|max:20',
                'dob' => 'nullable|date',
                'avatar' => 'nullable|url',
                'school' => 'nullable|string|max:255',
                'ref' => 'nullable|string|max:64',
                'referral_code' => 'nullable|string|max:64',
                // Optional so older clients can still register; they are asked again in the Design Studio and at checkout.
                'terms_accepted' => 'sometimes|accepted',
                // "Send me design ideas and offers", unticked by default.
                'marketing_consent' => 'sometimes|boolean',
            ], [
                'name.regex' => 'Use letters only in your name.',
                'name.max' => 'Keep your name under 100 characters.',
            ]);

            // Create user
            $user = User::create([
                'name' => $request->name,
                'username' => $request->username,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'phone' => $request->phone,
                'dob' => $request->dob,
                'avatar' => $request->avatar,
                'school' => $request->school,
                'active' => true,
            ]);

            UserPermissions::assignDefaultCustomerRole($user);

            if ($request->boolean('terms_accepted')) {
                $user->acceptCurrentTerms();
            }

            if ($request->has('marketing_consent')) {
                app(MarketingConsent::class)->record($user, $request->boolean('marketing_consent'), 'signup_form', $request);
            }

            try {
                app(ReferralService::class)->attributeSignup(
                    $user,
                    $request->input('ref') ?: $request->input('referral_code')
                );
            } catch (\Exception $e) {
                Log::warning('Referral attribution failed for user ID '.$user->id.' | '.$e->getMessage());
            }

            $emailSent = true;
            $emailMessage = 'Verification email sent successfully.';

            // Attempt to send verification email (API-specific)
            try {
                $user->notify(new \App\Notifications\Api\ApiVerifyEmailNotification());
            } catch (\Exception $e) {
                $emailSent = false;
                $emailMessage = 'Account created, but the verification email could not be sent. You can resend it from your profile.';
                Log::error('Email verification failed for user ID ' . $user->id . ' | Error: ' . $e->getMessage());
            }

            $refreshCookie = null;
            try {
                Auth::guard('web')->login($user);
                if ($request->hasSession()) {
                    $request->session()->regenerate();
                }
                $refreshCookie = app(RefreshTokenService::class)->issue($request, $user);
            } catch (\Exception $e) {
                Log::warning('Could not establish session on register for user ID '.$user->id.' | '.$e->getMessage());
            }

            app(HubEvents::class)->send('sign_up', $user, ['method' => 'email'], $request);

            // Return JSON response
            $response = response()->json([
                'success' => true,
                'message' => $emailSent
                    ? 'Account created. Please verify your email when you can.'
                    : $emailMessage,
                'email_sent' => $emailSent,
                'data' => [
                    'user' => $user->fresh()->toApiAuthPayload(),
                ]
            ], 201);

            return $refreshCookie ? $response->withCookie($refreshCookie) : $response;

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Registration failed: '.$e->getMessage(), [
                'exception' => $e,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Registration failed. Please try again later.',
            ], 500);
        }
    }

    public function availability(Request $request)
    {
        try {
            $request->validate([
                'username' => 'nullable|string|max:255',
                'email' => 'nullable|email|max:255',
                'name' => 'nullable|string|max:255',
            ]);

            $username = trim((string) $request->query('username', ''));
            $email = trim((string) $request->query('email', ''));
            $name = trim((string) $request->query('name', ''));

            if ($username === '' && $email === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'Provide a username or email to check.',
                ], 422);
            }

            $data = [];

            if ($username !== '') {
                $available = ! User::query()
                    ->whereRaw('LOWER(username) = ?', [mb_strtolower($username)])
                    ->exists();

                $data['username'] = [
                    'value' => $username,
                    'available' => $available,
                    'suggestions' => $available
                        ? []
                        : User::suggestAvailableUsernames($username, 3, $name !== '' ? $name : null),
                ];
            }

            if ($email !== '') {
                $data['email'] = [
                    'value' => $email,
                    'available' => ! User::query()
                        ->whereRaw('LOWER(email) = ?', [mb_strtolower($email)])
                        ->exists(),
                ];
            }

            return response()->json([
                'success' => true,
                'data' => $data,
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        }
    }
}
