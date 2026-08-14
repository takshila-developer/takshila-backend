<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AffiliateCommission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AffiliateController extends Controller
{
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
