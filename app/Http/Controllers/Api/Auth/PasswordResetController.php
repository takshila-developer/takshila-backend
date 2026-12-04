<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Hash;


class PasswordResetController extends Controller
{
    public function reset(Request $request)
    {
        try {
            $request->validate([
                'token' => 'required',
                'email' => 'required|email',
                'password' => ['required', 'string', 'confirmed', \Illuminate\Validation\Rules\Password::min(8)->uncompromised()],
            ]);

            $status = Password::reset(
                $request->only('email', 'password', 'password_confirmation', 'token'),
                function (User $user, string $password) {
                    $user->forceFill([
                        'password' => Hash::make($password)
                    ])->setRememberToken(Str::random(60));

                    $user->save();

                    // Sign out every device: a new password must lock out anyone holding the
                    // old one. Refresh cookies would otherwise sign them straight back in.
                    \App\Models\AuthRefreshToken::query()
                        ->where('user_id', $user->id)
                        ->whereNull('revoked_at')
                        ->update(['revoked_at' => now()]);
                    if (config('session.driver') === 'database') {
                        \Illuminate\Support\Facades\DB::table(config('session.table', 'sessions'))
                            ->where('user_id', $user->id)
                            ->delete();
                    }
                }
            );

            if ($status === Password::PASSWORD_RESET) {
                return response()->json([
                    'success' => true,
                    'message' => __($status),
                    'data' => [
                        'status' => 'password_reset_successful'
                    ]
                ]);
            }

            // An unknown email gets the same reply as a bad token, so this can't be used to find accounts.
            $message = in_array($status, [Password::INVALID_USER, Password::INVALID_TOKEN], true)
                ? 'This reset link is invalid or has expired. Request a new one.'
                : __($status);

            return response()->json([
                'success' => false,
                'message' => $message,
                'errors' => [
                    'email' => [$message]
                ]
            ], 422);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Password reset error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Unable to reset password. Please try again.'
            ], 500);
        }
    }
}
