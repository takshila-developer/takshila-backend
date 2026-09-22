<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\JsonResponse;

class UnverifiedDesignLimit
{
    public const CODE = 'EMAIL_VERIFICATION_REQUIRED';

    public const MESSAGE = 'Verify your email to continue.';

    public static function deniedPayload(): array
    {
        return [
            'success' => false,
            'message' => self::MESSAGE,
            'code' => self::CODE,
        ];
    }

    public static function deniedResponse(): JsonResponse
    {
        return response()->json(self::deniedPayload(), 403);
    }

    public static function isUnverified(?User $user): bool
    {
        return $user && empty($user->email_verified_at);
    }

    public static function blocksNewDesign(User $user, bool $isContinuingCurrent = false): bool
    {
        if ($user->email_verified_at || $isContinuingCurrent) {
            return false;
        }

        return $user->hasStartedStudioDesign();
    }

    public static function blocksNewUpload(User $user): bool
    {
        return empty($user->email_verified_at);
    }
}
