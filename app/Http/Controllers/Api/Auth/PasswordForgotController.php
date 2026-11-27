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
                'email' => 'required|email|max:255',
            ]);

            // Same reply whether or not the email has an account, so the form can't be used
            // to find out who shops here. The email is only sent when the account exists.
            // The email goes out after the reply (Laravel's defer), so a slow mail send can't
            // give away that the account exists. No queue worker needed.
            $user = User::where('email', $request->email)->first();
            if ($user) {
                \Illuminate\Support\defer(function () use ($user) {
                    try {
                        $token = Password::createToken($user);
                        $user->notify(new \App\Notifications\Api\ApiResetPasswordNotification($token));
                    } catch (\Throwable $e) {
                        Log::error('Password reset email failed: ' . $e->getMessage());
                    }
                });
            }

            return response()->json([
                'success' => true,
                'message' => "If an account exists for that email, we've sent a reset link.",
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
