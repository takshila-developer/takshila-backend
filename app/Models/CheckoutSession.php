<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CheckoutSession extends Model
{
    use HasFactory;

    protected $table = 'checkout_sessions';


    protected $fillable = [
        'id',
        'user_id',
        'status',
        'total_amount',
        'subtotal_amount',
        'discount_id',
        'discount_code',
        'discount_amount',
        'affiliate_ref',
        'currency',
        'expires_at',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'subtotal_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'expires_at' => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany(CheckoutItem::class, 'checkout_session_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function discount()
    {
        return $this->belongsTo(Discount::class);
    }

    public function discountRedemptions()
    {
        return $this->hasMany(DiscountRedemption::class);
    }
}