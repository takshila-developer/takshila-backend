<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class ValidateTokenController extends Controller
{
    public function valideteToken(Request $request)
    {
        try {
            $request->validate([
                'token' => 'required',
                'email' => 'required|email',
            ]);

            // Check if token exists and is valid
            $user = Password::getUser($request->only('email'));

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid email address'
                ], 422);
            }

            $tokenExists = Password::getRepository()->exists($user, $request->token);

            if (!$tokenExists) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid or expired reset token'
                ], 422);
            }

            return response()->json([
                'success' => true,
                'message' => 'Token is valid',
                'data' => [
                    'valid' => true,
                    'email' => $user->email
                ]
            ]);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Unable to validate token'
            ], 500);
        }
    }
}
