<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AffiliateCommission extends Model
{
    public const TYPE_PERCENTAGE = 'percentage';
    public const TYPE_FIXED_AMOUNT = 'fixed_amount';

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_PAID = 'paid';
    public const STATUS_REVERSED = 'reversed';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'affiliate_account_id',
        'affiliate_user_id',
        'discount_id',
        'order_id',
        'redemption_id',
        'order_subtotal',
        'commission_base',
        'commission_type',
        'commission_rate',
        'commission_amount',
        'currency',
        'status',
        'approved_at',
        'paid_at',
        'payout_reference',
    ];

    protected $casts = [
        'order_subtotal' => 'decimal:2',
        'commission_base' => 'decimal:2',
        'commission_rate' => 'decimal:2',
        'commission_amount' => 'decimal:2',
        'approved_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function affiliateAccount(): BelongsTo
    {
        return $this->belongsTo(AffiliateAccount::class);
    }

    public function affiliateUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'affiliate_user_id');
    }

    public function discount(): BelongsTo
    {
        return $this->belongsTo(Discount::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function redemption(): BelongsTo
    {
        return $this->belongsTo(DiscountRedemption::class, 'redemption_id');
    }

    protected static function booted(): void
    {
        static::updated(function (self $commission) {
            if (! $commission->wasChanged('status')) {
                return;
            }

            $status = (string) $commission->status;
            if (! in_array($status, [self::STATUS_APPROVED, self::STATUS_PAID], true)) {
                return;
            }

            app(\App\Services\PlatformNotificationDispatcher::class)
                ->affiliateCommissionStatusChanged($commission, $status);
        });
    }
}
