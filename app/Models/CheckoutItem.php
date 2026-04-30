<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CheckoutItem extends Model
{
    protected $fillable = [
        'checkout_session_id',
        'cart_id',
        'order_info',
        'quantity',
        'item_total',
    ];

    protected $casts = [
        'order_info' => 'array',
    ];

    public function cart()
    {
        return $this->belongsTo(Cart::class);
    }

    public function session()
    {
        return $this->belongsTo(CheckoutSession::class, 'checkout_session_id');
    }
}
