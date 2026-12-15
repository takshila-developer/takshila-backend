<?php

namespace App\Services;

use App\Models\AffiliateAccount;
use App\Models\AffiliateCommission;
use App\Models\CheckoutSession;
use App\Models\Discount;
use App\Models\DiscountRedemption;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DiscountService
{
    public function __construct(
        private AffiliateCommissionResolver $commissionResolver
    ) {}

    /**
     * Validate a discount code and compute the discount for a subtotal.
     *
     * @return array{
     *     discount: Discount,
     *     discount_amount: float,
     *     subtotal: float,
     *     total: float,
     *     affiliate_user_id: int|null,
     *     affiliate_ref: string|null
     * }
     */
    public function evaluate(
        string $code,
        User $user,
        float $subtotal,
        string $scope = Discount::SCOPE_CHECKOUT
    ): array {
        $discount = $this->findByCode($code);

        if (! $discount) {
            throw ValidationException::withMessages([
                'code' => ['Discount code not found.'],
            ]);
        }

        $this->assertValid($discount, $user, $subtotal, $scope);

        $discountAmount = $this->calculateAmount($discount, $subtotal);
        $total = max(0, round($subtotal - $discountAmount, 2));

        $affiliateRef = null;
        if ($discount->kind === Discount::KIND_AFFILIATE && $discount->owner_user_id) {
            $affiliateRef = AffiliateAccount::query()
                ->where('user_id', $discount->owner_user_id)
                ->value('slug');
        }

        return [
            'discount' => $discount,
            'discount_amount' => $discountAmount,
            'subtotal' => round($subtotal, 2),
            'total' => $total,
            'affiliate_user_id' => $discount->kind === Discount::KIND_AFFILIATE
                ? $discount->owner_user_id
                : null,
            'affiliate_ref' => $affiliateRef,
        ];
    }

    public function findByCode(string $code): ?Discount
    {
        $normalized = strtoupper(trim($code));

        if ($normalized === '') {
            return null;
        }

        return Discount::query()
            ->whereRaw('UPPER(code) = ?', [$normalized])
            ->first();
    }

    public function assertValid(
        Discount $discount,
        User $user,
        float $subtotal,
        string $scope = Discount::SCOPE_CHECKOUT
    ): void {
        if ($discount->status !== Discount::STATUS_ACTIVE) {
            throw ValidationException::withMessages([
                'code' => ['This discount code is not active.'],
            ]);
        }

        if ($discount->starts_at && now()->lt($discount->starts_at)) {
            throw ValidationException::withMessages([
                'code' => ['This discount code is not active yet.'],
            ]);
        }

        if ($discount->expires_at && now()->gt($discount->expires_at)) {
            throw ValidationException::withMessages([
                'code' => ['This discount code has expired.'],
            ]);
        }

        $allowedScopes = [$scope, Discount::SCOPE_BOTH];
        if (! in_array($discount->scope, $allowedScopes, true)) {
            throw ValidationException::withMessages([
                'code' => ['This discount code cannot be used here.'],
            ]);
        }

        if ($discount->min_order_amount !== null && $subtotal < (float) $discount->min_order_amount) {
            throw ValidationException::withMessages([
                'code' => ['Order total does not meet the minimum for this discount.'],
            ]);
        }

        if ($discount->usage_limit !== null && $discount->used_count >= $discount->usage_limit) {
            throw ValidationException::withMessages([
                'code' => ['This discount code has reached its usage limit.'],
            ]);
        }

        $userUsage = DiscountRedemption::query()
            ->where('discount_id', $discount->id)
            ->where('user_id', $user->id)
            ->whereIn('status', [
                DiscountRedemption::STATUS_RESERVED,
                DiscountRedemption::STATUS_APPLIED,
            ])
            ->count();

        if ($userUsage >= (int) $discount->per_user_limit) {
            throw ValidationException::withMessages([
                'code' => ['You have already used this discount the maximum number of times.'],
            ]);
        }

        if ($discount->kind === Discount::KIND_AFFILIATE) {
            if (! $discount->owner_user_id) {
                throw ValidationException::withMessages([
                    'code' => ['Affiliate discount is misconfigured.'],
                ]);
            }

            if ((int) $discount->owner_user_id === (int) $user->id) {
                throw ValidationException::withMessages([
                    'code' => ['You cannot use your own affiliate discount.'],
                ]);
            }

            $affiliateAccount = AffiliateAccount::query()
                ->where('user_id', $discount->owner_user_id)
                ->first();

            if (! $affiliateAccount || $affiliateAccount->status !== AffiliateAccount::STATUS_ACTIVE) {
                throw ValidationException::withMessages([
                    'code' => ['This affiliate discount is not available.'],
                ]);
            }
        }
    }

    public function calculateAmount(Discount $discount, float $subtotal): float
    {
        $subtotal = max(0, $subtotal);

        if ($discount->discount_type === Discount::TYPE_FREE_SHIPPING) {
            // Shipping is not a separate line item yet — no product discount applied.
            return 0.0;
        }

        if ($discount->discount_type === Discount::TYPE_PERCENTAGE) {
            $amount = $subtotal * ((float) $discount->discount_value / 100);
        } else {
            $amount = (float) $discount->discount_value;
        }

        if ($discount->max_discount_amount !== null) {
            $amount = min($amount, (float) $discount->max_discount_amount);
        }

        $amount = min($amount, $subtotal);

        return round(max(0, $amount), 2);
    }

    /**
     * Apply a validated discount onto an INITIATED checkout session.
     * Accepts a discount code OR a referral/affiliate share token (?ref=).
     *
     * @return array<string, mixed>
     */
    public function applyToCheckoutSession(
        CheckoutSession $session,
        User $user,
        string $code,
        ?string $affiliateRef = null,
        bool $exactCodeOnly = false
    ): array {
        if ($session->status !== 'INITIATED') {
            throw ValidationException::withMessages([
                'code' => ['Checkout session is no longer valid.'],
            ]);
        }

        // A code typed into the promo field must be a real discount code; referral codes and
        // affiliate slugs only resolve to their owner's promo when they arrive as a shared ?ref= link.
        $resolved = $exactCodeOnly
            ? $this->findByCode($code)?->code
            : $this->resolveApplicablePromoCode($code);
        if (! $resolved) {
            throw ValidationException::withMessages([
                'code' => ["This code isn't valid."],
            ]);
        }

        $subtotal = (float) ($session->subtotal_amount ?? $session->total_amount);
        $result = $this->evaluate(
            $resolved,
            $user,
            $subtotal,
            $this->evaluationScopeForCode($resolved)
        );

        $session->update([
            'subtotal_amount' => $result['subtotal'],
            'discount_id' => $result['discount']->id,
            'discount_code' => $result['discount']->code,
            'discount_amount' => $result['discount_amount'],
            'affiliate_ref' => $affiliateRef ?: $result['affiliate_ref'],
            'total_amount' => $result['total'],
        ]);

        return $this->sessionDiscountPayload($session->fresh('discount'), $user);
    }

    /**
     * Map a shared ?ref= token (referral code, slug, or promo) to an applicable discount code.
     */
    public function resolveApplicablePromoCode(string $input): ?string
    {
        $trimmed = trim($input);
        if ($trimmed === '') {
            return null;
        }

        $direct = $this->findByCode($trimmed);
        if ($direct) {
            return $direct->code;
        }

        $referrer = app(ReferralService::class)->findReferrer($trimmed);
        if (! $referrer) {
            return null;
        }

        app(AffiliateSignupService::class)->ensureForUserQuietly($referrer);
        $referrer->refresh();

        return $referrer->primarySharePromoCode();
    }

    /**
     * Describe the user's assigned signup discount without applying it.
     * Used so checkout can offer the code as an optional Apply action.
     *
     * @return array<string, mixed>|null
     */
    public function availableSignupDiscountFor(User $user, ?float $subtotal = null): ?array
    {
        $user->loadMissing('signupDiscount');
        $discount = $user->signupDiscount;

        if (! $discount) {
            return null;
        }

        try {
            $this->assertValid(
                $discount,
                $user,
                max(0, (float) ($subtotal ?? 0)),
                $discount->scope === Discount::SCOPE_CHECKOUT
                    ? Discount::SCOPE_CHECKOUT
                    : Discount::SCOPE_SIGNUP
            );
        } catch (ValidationException $e) {
            return null;
        }

        return [
            'id' => $discount->id,
            'code' => $discount->code,
            'name' => $discount->name,
            'discount_type' => $discount->discount_type,
            'discount_value' => (float) $discount->discount_value,
            'max_discount_amount' => $discount->max_discount_amount !== null
                ? (float) $discount->max_discount_amount
                : null,
        ];
    }

    /**
     * Signup-scoped codes must be evaluated with signup scope; checkout codes with checkout.
     */
    public function evaluationScopeForCode(string $code): string
    {
        $discount = $this->findByCode($code);

        if ($discount && $discount->scope === Discount::SCOPE_SIGNUP) {
            return Discount::SCOPE_SIGNUP;
        }

        return Discount::SCOPE_CHECKOUT;
    }

    /**
     * @deprecated Auto-apply removed — checkout offers the code for the user to apply.
     */
    public function applyAssignedSignupDiscount(CheckoutSession $session, User $user): void
    {
        // Kept for backwards compatibility; no longer used by checkout create.
    }

    /**
     * @return array<string, mixed>
     */
    public function clearFromCheckoutSession(CheckoutSession $session, ?User $user = null): array
    {
        $subtotal = (float) ($session->subtotal_amount ?? $session->total_amount);

        $session->update([
            'subtotal_amount' => $subtotal,
            'discount_id' => null,
            'discount_code' => null,
            'discount_amount' => 0,
            'affiliate_ref' => null,
            'total_amount' => $subtotal,
        ]);

        return $this->sessionDiscountPayload($session->fresh(), $user);
    }

    /**
     * Re-validate session discount at place-order time and return amounts for the order.
     *
     * @return array{
     *     subtotal: float,
     *     discount_amount: float,
     *     total: float,
     *     discount: ?Discount,
     *     affiliate_user_id: ?int,
     *     affiliate_ref: ?string
     * }
     */
    public function resolveForCheckoutSession(
        CheckoutSession $session,
        User $user,
        float $itemsSubtotal
    ): array {
        if (! $session->discount_id && ! $session->discount_code) {
            return [
                'subtotal' => round($itemsSubtotal, 2),
                'discount_amount' => 0.0,
                'total' => round($itemsSubtotal, 2),
                'discount' => null,
                'affiliate_user_id' => null,
                'affiliate_ref' => $session->affiliate_ref,
            ];
        }

        $code = $session->discount_code
            ?? Discount::query()->whereKey($session->discount_id)->value('code');

        if (! $code) {
            throw ValidationException::withMessages([
                'code' => ['Applied discount is no longer valid. Please remove it and try again.'],
            ]);
        }

        $result = $this->evaluate(
            $code,
            $user,
            $itemsSubtotal,
            $this->evaluationScopeForCode($code)
        );

        return [
            'subtotal' => $result['subtotal'],
            'discount_amount' => $result['discount_amount'],
            'total' => $result['total'],
            'discount' => $result['discount'],
            'affiliate_user_id' => $result['affiliate_user_id'],
            'affiliate_ref' => $session->affiliate_ref ?: $result['affiliate_ref'],
        ];
    }

    public function reserveRedemption(
        Discount $discount,
        User $user,
        Order $order,
        ?CheckoutSession $session,
        float $subtotal,
        float $discountAmount
    ): DiscountRedemption {
        return DiscountRedemption::create([
            'discount_id' => $discount->id,
            'user_id' => $user->id,
            'order_id' => $order->id,
            'checkout_session_id' => $session?->id,
            'context' => DiscountRedemption::CONTEXT_CHECKOUT,
            'order_subtotal' => $subtotal,
            'discount_amount' => $discountAmount,
            'status' => DiscountRedemption::STATUS_RESERVED,
            'redeemed_at' => now(),
        ]);
    }

    /**
     * Finalize discount usage and affiliate commission after successful payment.
     *
     * Commission sources (one per order):
     * 1) Lifetime referral: buyer's referred_by_user_id (no promo required)
     * 2) Else affiliate promo applied on the order
     *
     * Commission base excludes line items whose product was uploaded by the affiliate.
     */
    public function finalizePaidOrder(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $order->refresh();

            $redemption = DiscountRedemption::query()
                ->where('order_id', $order->id)
                ->where('status', DiscountRedemption::STATUS_RESERVED)
                ->lockForUpdate()
                ->first();

            if ($redemption) {
                $redemption->update(['status' => DiscountRedemption::STATUS_APPLIED]);

                Discount::query()
                    ->whereKey($redemption->discount_id)
                    ->increment('used_count');
            }

            if (AffiliateCommission::query()->where('order_id', $order->id)->exists()) {
                return;
            }

            $attribution = $this->resolveCommissionAttribution($order, $redemption);
            if (! $attribution) {
                return;
            }

            /** @var User $affiliateUser */
            $affiliateUser = $attribution['affiliate_user'];
            /** @var AffiliateAccount $affiliateAccount */
            $affiliateAccount = $attribution['affiliate_account'];
            /** @var Discount|null $discount */
            $discount = $attribution['discount'];

            // Affiliates cannot earn commission on products they uploaded themselves.
            $subtotal = $this->eligibleCommissionSubtotal($order, $affiliateUser);
            if ($subtotal <= 0) {
                return;
            }

            $usedPromoOnOrder = $discount
                && $order->discount_id
                && (int) $order->discount_id === (int) $discount->id;

            if ($attribution['source'] === 'promo' || $usedPromoOnOrder) {
                $resolved = $this->commissionResolver->resolve(
                    $affiliateUser,
                    $discount,
                    $affiliateAccount
                );
            } else {
                $resolved = $this->commissionResolver->resolveAccountDefault(
                    $affiliateUser,
                    $affiliateAccount
                );
            }

            // Referral lifetime: commission is the affiliate role rate (1%).
            if ($resolved['rate'] <= 0 && $attribution['source'] === 'referral') {
                $bonus = $this->commissionResolver->roleBonusFor($affiliateUser);
                $rate = $bonus['total'] > 0 ? $bonus['total'] : 1.0;
                $max = (float) config('affiliate.max_commission_percentage', 15);
                $resolved = [
                    'type' => AffiliateCommission::TYPE_PERCENTAGE,
                    'rate' => min($max, round($rate, 2)),
                    'base_rate' => 0.0,
                    'role_bonus' => $bonus['total'],
                    'breakdown' => $bonus['breakdown'],
                ];
            }

            $commissionType = $resolved['type'];
            $commissionRate = $resolved['rate'];

            if ($commissionType === AffiliateCommission::TYPE_PERCENTAGE) {
                $commissionAmount = round($subtotal * ($commissionRate / 100), 2);
            } else {
                $commissionAmount = round($commissionRate, 2);
            }

            if ($commissionAmount <= 0) {
                return;
            }

            if ($attribution['source'] === 'referral') {
                $commissionAmount = $this->capReferralCommissionAmount(
                    $order,
                    $affiliateUser,
                    $affiliateAccount,
                    $commissionAmount
                );
                if ($commissionAmount <= 0) {
                    return;
                }
            }

            if (! $order->affiliate_user_id) {
                $order->forceFill(['affiliate_user_id' => $affiliateUser->id])->save();
            }

            $commission = AffiliateCommission::create([
                'affiliate_account_id' => $affiliateAccount->id,
                'affiliate_user_id' => $affiliateUser->id,
                'discount_id' => $discount?->id,
                'order_id' => $order->id,
                'redemption_id' => $redemption?->id,
                'order_subtotal' => $subtotal,
                'commission_base' => $subtotal,
                'commission_type' => $commissionType,
                'commission_rate' => $commissionRate,
                'commission_amount' => $commissionAmount,
                'currency' => $discount->currency ?? 'USD',
                'status' => AffiliateCommission::STATUS_PENDING,
            ]);

            $affiliateAccount->increment('balance_pending', $commission->commission_amount);
            $affiliateAccount->increment('lifetime_sales', $subtotal);

            app(\App\Services\PlatformNotificationDispatcher::class)
                ->affiliateCommissionCreated($commission);
        });
    }

    /**
     * Order-item subtotal eligible for affiliate commission.
     * Products owned/uploaded by the affiliate themselves are excluded.
     */
    private function eligibleCommissionSubtotal(Order $order, User $affiliateUser): float
    {
        $order->loadMissing(['items.product']);

        $items = $order->items;
        if ($items->isEmpty()) {
            return (float) ($order->subtotal_amount ?? $order->amount ?? 0);
        }

        $eligible = 0.0;
        foreach ($items as $item) {
            $productOwnerId = $item->product?->user_id;
            if ($productOwnerId !== null && (int) $productOwnerId === (int) $affiliateUser->id) {
                continue;
            }

            $eligible += (float) ($item->amount ?? 0);
        }

        return round($eligible, 2);
    }

    /**
     * @return array{
     *     source: string,
     *     affiliate_user: User,
     *     affiliate_account: AffiliateAccount,
     *     discount: ?Discount
     * }|null
     */
    private function resolveCommissionAttribution(Order $order, ?DiscountRedemption $redemption): ?array
    {
        $buyer = User::query()->find($order->user_id);

        // 1) Referral attribution — paid orders by an invited buyer (no promo required),
        //    subject to time / order / earnings limits in config.
        if (
            config('affiliate.referral_lifetime_commission', true)
            && $buyer?->referred_by_user_id
            && (int) $buyer->referred_by_user_id !== (int) $buyer->id
        ) {
            $referrer = User::query()->find($buyer->referred_by_user_id);
            if ($referrer) {
                app(AffiliateSignupService::class)->ensureForUserQuietly($referrer);

                $affiliateAccount = AffiliateAccount::query()
                    ->where('user_id', $referrer->id)
                    ->where('status', AffiliateAccount::STATUS_ACTIVE)
                    ->lockForUpdate()
                    ->first();

                if ($affiliateAccount) {
                    if (! $this->referralCommissionWithinLimits($buyer, $referrer, $affiliateAccount)) {
                        // Fall through to promo path if any; otherwise no commission.
                    } else {
                        $discount = null;
                        if ($order->discount_id) {
                            $orderDiscount = Discount::query()->find($order->discount_id);
                            if (
                                $orderDiscount
                                && $orderDiscount->kind === Discount::KIND_AFFILIATE
                                && (int) $orderDiscount->owner_user_id === (int) $referrer->id
                            ) {
                                $discount = $orderDiscount;
                            }
                        }

                        if (! $discount) {
                            $discount = Discount::query()
                                ->where('owner_user_id', $referrer->id)
                                ->where('kind', Discount::KIND_AFFILIATE)
                                ->where('status', Discount::STATUS_ACTIVE)
                                ->orderBy('id')
                                ->first();
                        }

                        return [
                            'source' => 'referral',
                            'affiliate_user' => $referrer,
                            'affiliate_account' => $affiliateAccount,
                            'discount' => $discount,
                        ];
                    }
                }
            }
        }

        // 2) Affiliate promo on the order (buyers with no referrer / referral limit reached)
        if ($order->affiliate_user_id && $order->discount_id) {
            $discount = Discount::query()->find($order->discount_id);
            if ($discount && $discount->kind === Discount::KIND_AFFILIATE) {
                $affiliateUser = User::query()->find($order->affiliate_user_id);
                $affiliateAccount = AffiliateAccount::query()
                    ->where('user_id', $order->affiliate_user_id)
                    ->where('status', AffiliateAccount::STATUS_ACTIVE)
                    ->lockForUpdate()
                    ->first();

                if ($affiliateUser && $affiliateAccount && (int) $affiliateUser->id !== (int) $order->user_id) {
                    return [
                        'source' => 'promo',
                        'affiliate_user' => $affiliateUser,
                        'affiliate_account' => $affiliateAccount,
                        'discount' => $discount,
                    ];
                }
            }
        }

        return null;
    }

    /**
     * Time + order-count limits for referral commissions from a given invitee.
     * Uses per-affiliate account values (seeded from config defaults).
     * Earnings $ cap is applied later once the amount is known.
     */
    private function referralCommissionWithinLimits(
        User $buyer,
        User $referrer,
        AffiliateAccount $affiliateAccount
    ): bool {
        $months = (int) $affiliateAccount->referral_commission_months;
        if ($months > 0) {
            $attributedAt = $buyer->referral_attributed_at ?? $buyer->created_at;
            if (! $attributedAt || now()->greaterThan($attributedAt->copy()->addMonths($months))) {
                return false;
            }
        }

        $maxOrders = (int) $affiliateAccount->referral_commission_max_orders;
        if ($maxOrders > 0) {
            $priorOrders = AffiliateCommission::query()
                ->where('affiliate_user_id', $referrer->id)
                ->whereNotIn('status', [
                    AffiliateCommission::STATUS_REVERSED,
                    AffiliateCommission::STATUS_CANCELLED,
                ])
                ->whereHas('order', function ($query) use ($buyer) {
                    $query->where('user_id', $buyer->id);
                })
                ->count();

            if ($priorOrders >= $maxOrders) {
                return false;
            }
        }

        $maxAmount = (float) $affiliateAccount->referral_commission_max_amount;
        if ($maxAmount > 0) {
            $earned = (float) AffiliateCommission::query()
                ->where('affiliate_user_id', $referrer->id)
                ->whereNotIn('status', [
                    AffiliateCommission::STATUS_REVERSED,
                    AffiliateCommission::STATUS_CANCELLED,
                ])
                ->whereHas('order', function ($query) use ($buyer) {
                    $query->where('user_id', $buyer->id);
                })
                ->sum('commission_amount');

            if ($earned >= $maxAmount) {
                return false;
            }
        }

        return true;
    }

    /**
     * Soft-cap this order's referral commission so total from invitee does not exceed max $.
     */
    private function capReferralCommissionAmount(
        Order $order,
        User $referrer,
        AffiliateAccount $affiliateAccount,
        float $amount
    ): float {
        $maxAmount = (float) $affiliateAccount->referral_commission_max_amount;
        if ($maxAmount <= 0) {
            return $amount;
        }

        $earned = (float) AffiliateCommission::query()
            ->where('affiliate_user_id', $referrer->id)
            ->whereNotIn('status', [
                AffiliateCommission::STATUS_REVERSED,
                AffiliateCommission::STATUS_CANCELLED,
            ])
            ->whereHas('order', function ($query) use ($order) {
                $query->where('user_id', $order->user_id);
            })
            ->sum('commission_amount');

        $remaining = round($maxAmount - $earned, 2);
        if ($remaining <= 0) {
            return 0;
        }

        return min($amount, $remaining);
    }

    /**
     * @return array<string, mixed>
     */
    public function sessionDiscountPayload(?CheckoutSession $session, ?User $user = null): array
    {
        if (! $session) {
            return [
                'subtotal_amount' => null,
                'discount_id' => null,
                'discount_code' => null,
                'discount_amount' => 0,
                'affiliate_ref' => null,
                'total_amount' => null,
                'available_signup_discount' => null,
            ];
        }

        $subtotal = $session->subtotal_amount !== null
            ? (float) $session->subtotal_amount
            : (float) $session->total_amount;

        $availableSignup = null;
        if ($user) {
            $availableSignup = $this->availableSignupDiscountFor($user, $subtotal);
            // Hide suggestion once that code is already applied on the session.
            if (
                $availableSignup
                && $session->discount_code
                && strcasecmp((string) $session->discount_code, (string) $availableSignup['code']) === 0
            ) {
                $availableSignup = null;
            }
        }

        return [
            'subtotal_amount' => $subtotal,
            'discount_id' => $session->discount_id,
            'discount_code' => $session->discount_code,
            'discount_amount' => (float) ($session->discount_amount ?? 0),
            'affiliate_ref' => $session->affiliate_ref,
            'total_amount' => (float) $session->total_amount,
            'available_signup_discount' => $availableSignup,
            'discount' => $session->relationLoaded('discount') && $session->discount
                ? [
                    'id' => $session->discount->id,
                    'code' => $session->discount->code,
                    'name' => $session->discount->name,
                    'kind' => $session->discount->kind,
                    'discount_type' => $session->discount->discount_type,
                    'discount_value' => (float) $session->discount->discount_value,
                ]
                : null,
        ];
    }
}
