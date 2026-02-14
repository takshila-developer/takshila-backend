<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class PasswordForgotController extends Controller
{
    public function forgot(Request $request)
    {
        try {
            $request->validate([
                'email' => 'required|email|exists:users,email',
            ], [
                'email.exists' => 'We could not find a user with that email address.',
            ]);

            // Use Password broker but with API-specific notification
            $user = User::where('email', $request->email)->first();
            $token = Password::createToken($user);

            // Send API-specific notification
            $user->notify(new \App\Notifications\Api\ApiResetPasswordNotification($token));

            return response()->json([
                'success' => true,
                'message' => 'We have emailed your password reset link.',
                'data' => [
                    'status' => 'reset_link_sent'
                ]
            ]);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Password reset request error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Unable to send reset link. Please try again.'
            ], 500);
        }
    }
}
