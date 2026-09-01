<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ImageUrlService;
use App\Services\ReferralService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReferralController extends Controller
{
    public function index(Request $request, ReferralService $referrals, ImageUrlService $images): JsonResponse
    {
        $user = $request->user()->loadMissing('referredBy:id,name,username');
        $code = $referrals->ensureCode($user);
        $inviteReward = $referrals->signupDiscount();

        $invited = $user->referrals()
            ->latest('referral_attributed_at')
            ->latest('created_at')
            ->get(['id', 'name', 'username', 'avatar', 'created_at', 'referral_attributed_at']);

        return response()->json([
            'success' => true,
            'message' => 'Referral details retrieved',
            'data' => [
                'referral_code' => $code,
                'share_url' => $referrals->shareUrl($user),
                'share_path' => $referrals->sharePath($user),
                'stats' => [
                    'total' => $invited->count(),
                ],
                'reward' => $inviteReward ? [
                    'code' => $inviteReward->code,
                    'name' => $inviteReward->name,
                    'discount_type' => $inviteReward->discount_type,
                    'discount_value' => (float) $inviteReward->discount_value,
                ] : null,
                'referred_by' => $user->referredBy
                    ? [
                        'id' => $user->referredBy->id,
                        'name' => $user->referredBy->name,
                        'username' => $user->referredBy->username,
                    ]
                    : null,
                'referrals' => $invited->map(function ($invitee) use ($images) {
                    return [
                        'id' => $invitee->id,
                        'name' => $invitee->name,
                        'username' => $invitee->username,
                        'avatar' => $invitee->avatar ? $images->getImageUrl($invitee->avatar) : null,
                        'joined_at' => optional($invitee->referral_attributed_at ?? $invitee->created_at)->toIso8601String(),
                    ];
                })->values(),
            ],
        ]);
    }
}
