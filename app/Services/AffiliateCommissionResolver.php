<?php

namespace App\Services;

use App\Models\AffiliateAccount;
use App\Models\AffiliateCommission;
use App\Models\Discount;
use App\Models\User;
use App\Support\UserPermissions;

class AffiliateCommissionResolver
{
    /**
     * Account default + role bonus (no discount code override).
     *
     * @return array{
     *     type: string,
     *     rate: float,
     *     base_rate: float,
     *     role_bonus: float,
     *     breakdown: list<array{role: string, percentage: float}>
     * }
     */
    public function resolveAccountDefault(User $affiliateUser, AffiliateAccount $account): array
    {
        return $this->compose(
            $affiliateUser,
            $account->default_commission_type ?? AffiliateCommission::TYPE_PERCENTAGE,
            (float) ($account->default_commission_value ?? 0)
        );
    }

    /**
     * Resolve final commission for a paid affiliate order.
     *
     * Base: discount code commission → else account default.
     * For percentage base: add web-role affiliate_bonus_percentage (stacked), then cap.
     * Fixed-amount commissions are unchanged (no role %).
     *
     * @return array{
     *     type: string,
     *     rate: float,
     *     base_rate: float,
     *     role_bonus: float,
     *     breakdown: list<array{role: string, percentage: float}>
     * }
     */
    public function resolve(
        User $affiliateUser,
        Discount $discount,
        AffiliateAccount $account
    ): array {
        $baseType = $discount->commission_type
            ?? $account->default_commission_type
            ?? AffiliateCommission::TYPE_PERCENTAGE;

        $baseRate = (float) ($discount->commission_value
            ?? $account->default_commission_value
            ?? 0);

        return $this->compose($affiliateUser, $baseType, $baseRate);
    }

    /**
     * @return array{
     *     type: string,
     *     rate: float,
     *     base_rate: float,
     *     role_bonus: float,
     *     breakdown: list<array{role: string, percentage: float}>
     * }
     */
    private function compose(User $affiliateUser, string $baseType, float $baseRate): array
    {
        if ($baseType === AffiliateCommission::TYPE_FIXED_AMOUNT) {
            return [
                'type' => AffiliateCommission::TYPE_FIXED_AMOUNT,
                'rate' => $baseRate,
                'base_rate' => $baseRate,
                'role_bonus' => 0.0,
                'breakdown' => [],
            ];
        }

        $bonus = $this->roleBonusFor($affiliateUser);
        $max = (float) config('affiliate.max_commission_percentage', 15);
        $total = min($max, round($baseRate + $bonus['total'], 2));

        return [
            'type' => AffiliateCommission::TYPE_PERCENTAGE,
            'rate' => $total,
            'base_rate' => $baseRate,
            'role_bonus' => $bonus['total'],
            'breakdown' => $bonus['breakdown'],
        ];
    }

    /**
     * @return array{total: float, breakdown: list<array{role: string, percentage: float}>}
     */
    public function roleBonusFor(User $user): array
    {
        $user->loadMissing('roles');

        $breakdown = [];
        foreach ($user->roles as $role) {
            if ($role->guard_name !== UserPermissions::GUARD) {
                continue;
            }

            $pct = (float) ($role->affiliate_bonus_percentage ?? 0);
            if ($pct <= 0) {
                continue;
            }

            $breakdown[] = [
                'role' => $role->name,
                'percentage' => $pct,
            ];
        }

        if ($breakdown === []) {
            return ['total' => 0.0, 'breakdown' => []];
        }

        $stack = (bool) config('affiliate.stack_role_bonuses', true);
        $total = $stack
            ? array_sum(array_column($breakdown, 'percentage'))
            : max(array_column($breakdown, 'percentage'));

        return [
            'total' => round((float) $total, 2),
            'breakdown' => $breakdown,
        ];
    }
}
