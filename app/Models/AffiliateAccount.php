<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AffiliateAccount extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_SUSPENDED = 'suspended';

    public const COMMISSION_PERCENTAGE = 'percentage';
    public const COMMISSION_FIXED_AMOUNT = 'fixed_amount';

    public const PAYOUT_STRIPE = 'stripe';
    public const PAYOUT_BANK = 'bank';
    public const PAYOUT_ONCHAIN = 'onchain';
    public const PAYOUT_MANUAL = 'manual';

    protected $fillable = [
        'user_id',
        'slug',
        'status',
        'default_commission_type',
        'default_commission_value',
        'payout_method',
        'payout_details',
        'balance_pending',
        'balance_available',
        'balance_paid',
        'lifetime_sales',
        'referral_commission_months',
        'referral_commission_max_orders',
        'referral_commission_max_amount',
    ];

    protected $casts = [
        'default_commission_value' => 'decimal:2',
        'payout_details' => 'array',
        'balance_pending' => 'decimal:2',
        'balance_available' => 'decimal:2',
        'balance_paid' => 'decimal:2',
        'lifetime_sales' => 'decimal:2',
        'referral_commission_months' => 'integer',
        'referral_commission_max_orders' => 'integer',
        'referral_commission_max_amount' => 'decimal:2',
    ];

    /**
     * Code-side defaults for new affiliate accounts (also used when admin omits fields).
     *
     * @return array{referral_commission_months: int, referral_commission_max_orders: int, referral_commission_max_amount: float}
     */
    public static function defaultReferralLimits(): array
    {
        return [
            'referral_commission_months' => (int) config('affiliate.referral_commission_months', 0),
            'referral_commission_max_orders' => (int) config('affiliate.referral_commission_max_orders', 3),
            'referral_commission_max_amount' => (float) config('affiliate.referral_commission_max_amount', 0),
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function commissions(): HasMany
    {
        return $this->hasMany(AffiliateCommission::class);
    }

    public function clicks(): HasMany
    {
        return $this->hasMany(AffiliateClick::class);
    }

    /**
     * Affiliate discount codes owned by this account's user.
     */
    public function discounts(): HasMany
    {
        return $this->hasMany(Discount::class, 'owner_user_id', 'user_id')
            ->where('kind', Discount::KIND_AFFILIATE);
    }

    public function shareUrl(): string
    {
        $base = rtrim((string) env('API_FRONTEND_URL', config('app.url')), '/');

        return $base.'?ref='.urlencode($this->slug);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }
}
