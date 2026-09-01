<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ReferralService;
use App\Support\UserPermissions;
use Illuminate\Http\Request;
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
                'name' => 'required|string|max:255',
                'username' => 'required|string|max:255|unique:users',
                'email' => 'required|string|email|max:255|unique:users',
                'password' => 'required|string|min:8|confirmed',
                'phone' => 'nullable|string|max:20',
                'dob' => 'nullable|date',
                'avatar' => 'nullable|url',
                'school' => 'nullable|string|max:255',
                'ref' => 'nullable|string|max:64',
                'referral_code' => 'nullable|string|max:64',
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
                $emailMessage = 'User registered, but verification email could not be sent. Please contact support.';
                Log::error('Email verification failed for user ID ' . $user->id . ' | Error: ' . $e->getMessage());
            }

            // Return JSON response
            return response()->json([
                'success' => true,
                'message' => $emailSent
                    ? 'User registered successfully. Please verify your email.'
                    : $emailMessage,
                'email_sent' => $emailSent,
                'data' => [
                    'user' => $user->fresh()->toApiAuthPayload(),
                ]
            ], 201);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Registration failed. Please try again later.',
            ], 500);
        }
    }
}
