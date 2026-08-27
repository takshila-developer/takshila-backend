<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AffiliateAccount;
use App\Models\AffiliateCommission;
use App\Services\AffiliateSignupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AffiliateController extends Controller
{
    public function __construct(
        private AffiliateSignupService $signupService
    ) {}

    public function signupStatus(Request $request): JsonResponse
    {
        $user = $request->user();
        $status = $this->signupService->statusFor($user);
        $account = $status['account'];

        return response()->json([
            'success' => true,
            'message' => 'Affiliate signup status',
            'data' => [
                'signup_enabled' => (bool) config('affiliate.signup_enabled', true),
                'already_affiliate' => $status['already_affiliate'],
                'suggested_slug' => $status['suggested_slug'],
                'defaults' => $status['defaults'],
                'account' => $account ? [
                    'id' => $account->id,
                    'slug' => $account->slug,
                    'status' => $account->status,
                    'share_url' => $account->shareUrl(),
                ] : null,
            ],
        ]);
    }

    public function signup(Request $request): JsonResponse
    {
        $request->validate([
            'slug' => ['nullable', 'string', 'max:64', 'regex:/^[a-zA-Z0-9_-]+$/'],
            'payout_method' => [
                'nullable',
                Rule::in([
                    AffiliateAccount::PAYOUT_STRIPE,
                    AffiliateAccount::PAYOUT_BANK,
                    AffiliateAccount::PAYOUT_ONCHAIN,
                    AffiliateAccount::PAYOUT_MANUAL,
                ]),
            ],
            'payout_notes' => ['nullable', 'string', 'max:1000'],
            'agree' => ['nullable'],
        ]);

        $result = $this->signupService->ensureForUser($request->user());
        $account = $result['account'];
        $discount = $result['discount'];
        $referralCode = $request->user()->fresh()?->referral_code;

        return response()->json([
            'success' => true,
            'message' => 'Affiliate account ready.',
            'data' => [
                'account' => [
                    'id' => $account->id,
                    'slug' => $account->slug,
                    'status' => $account->status,
                    'referral_code' => $referralCode,
                    'share_url' => $referralCode
                        ? rtrim((string) env('API_FRONTEND_URL', config('app.url')), '/').'/signup?ref='.urlencode($referralCode)
                        : $account->shareUrl(),
                    'share_path' => $referralCode ? '?ref='.$referralCode : '?ref='.$account->slug,
                    'default_commission_type' => $account->default_commission_type,
                    'default_commission_value' => $account->default_commission_value !== null
                        ? (float) $account->default_commission_value
                        : null,
                ],
                'discount_code' => $discount ? [
                    'code' => $discount->code,
                    'discount_type' => $discount->discount_type,
                    'discount_value' => (float) $discount->discount_value,
                    'commission_type' => $discount->commission_type,
                    'commission_value' => $discount->commission_value !== null
                        ? (float) $discount->commission_value
                        : null,
                ] : null,
            ],
        ], 201);
    }

    public function account(Request $request): JsonResponse
    {
        $user = $request->user();
        $account = $user->affiliateAccount;

        if (! $account) {
            return response()->json([
                'success' => false,
                'message' => 'No affiliate account found for this user.',
            ], 404);
        }

        $codes = $account->discounts()
            ->get(['id', 'code', 'name', 'status', 'discount_type', 'discount_value', 'commission_type', 'commission_value'])
            ->map(function ($discount) {
                return [
                    'id' => $discount->id,
                    'code' => $discount->code,
                    'name' => $discount->name,
                    'status' => $discount->status,
                    'discount_type' => $discount->discount_type,
                    'discount_value' => (float) $discount->discount_value,
                    'commission_type' => $discount->commission_type,
                    'commission_value' => $discount->commission_value !== null
                        ? (float) $discount->commission_value
                        : null,
                ];
            });

        return response()->json([
            'success' => true,
            'message' => 'Affiliate account retrieved',
            'data' => [
                'id' => $account->id,
                'slug' => $account->slug,
                'status' => $account->status,
                'share_url' => $account->shareUrl(),
                'share_path' => '?ref='.$account->slug,
                'default_commission_type' => $account->default_commission_type,
                'default_commission_value' => $account->default_commission_value !== null
                    ? (float) $account->default_commission_value
                    : null,
                'payout_method' => $account->payout_method,
                'balance_pending' => (float) $account->balance_pending,
                'balance_available' => (float) $account->balance_available,
                'balance_paid' => (float) $account->balance_paid,
                'lifetime_sales' => (float) $account->lifetime_sales,
                'discount_codes' => $codes,
            ],
        ]);
    }

    public function earnings(Request $request): JsonResponse
    {
        $user = $request->user();
        $account = $user->affiliateAccount;

        if (! $account) {
            return response()->json([
                'success' => false,
                'message' => 'No affiliate account found for this user.',
            ], 404);
        }

        $perPage = min(50, max(1, (int) $request->get('per_page', 15)));

        $commissions = AffiliateCommission::query()
            ->where('affiliate_account_id', $account->id)
            ->with(['order:id,order_number,payment_status,created_at', 'discount:id,code,name'])
            ->latest()
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Affiliate earnings retrieved',
            'data' => [
                'balances' => [
                    'pending' => (float) $account->balance_pending,
                    'available' => (float) $account->balance_available,
                    'paid' => (float) $account->balance_paid,
                    'lifetime_sales' => (float) $account->lifetime_sales,
                ],
                'commissions' => $commissions->getCollection()->map(function (AffiliateCommission $commission) {
                    return [
                        'id' => $commission->id,
                        'order_id' => $commission->order_id,
                        'order_number' => $commission->order?->order_number,
                        'discount_code' => $commission->discount?->code,
                        'order_subtotal' => (float) $commission->order_subtotal,
                        'commission_type' => $commission->commission_type,
                        'commission_rate' => (float) $commission->commission_rate,
                        'commission_amount' => (float) $commission->commission_amount,
                        'currency' => $commission->currency,
                        'status' => $commission->status,
                        'created_at' => $commission->created_at,
                        'approved_at' => $commission->approved_at,
                        'paid_at' => $commission->paid_at,
                    ];
                }),
                'pagination' => [
                    'current_page' => $commissions->currentPage(),
                    'last_page' => $commissions->lastPage(),
                    'per_page' => $commissions->perPage(),
                    'total' => $commissions->total(),
                ],
            ],
        ]);
    }
}
