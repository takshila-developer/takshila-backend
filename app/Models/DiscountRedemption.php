<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DiscountRedemption extends Model
{
    public const CONTEXT_SIGNUP = 'signup';
    public const CONTEXT_CHECKOUT = 'checkout';

    public const STATUS_RESERVED = 'reserved';
    public const STATUS_APPLIED = 'applied';
    public const STATUS_REVERSED = 'reversed';
    public const STATUS_EXPIRED = 'expired';

    protected $fillable = [
        'discount_id',
        'user_id',
        'order_id',
        'checkout_session_id',
        'context',
        'order_subtotal',
        'discount_amount',
        'status',
        'redeemed_at',
    ];

    protected $casts = [
        'order_subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'redeemed_at' => 'datetime',
    ];

    public function discount(): BelongsTo
    {
        return $this->belongsTo(Discount::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function checkoutSession(): BelongsTo
    {
        return $this->belongsTo(CheckoutSession::class);
    }
}
