<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OrderItem extends Model
{
    // use SoftDeletes;

    protected $fillable = [
        'order_id',
        'product_id',
        'amount',
        'commission',
        'royalties',
        'order_info',
        'tracking_info',
    ];

    protected $casts = [
        'order_info' => 'array',
        'tracking_info' => 'array',
        'amount' => 'decimal:2',
        'commission' => 'decimal:2',
        'royalties' => 'decimal:2',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function stages()
    {
        return $this->hasMany(OrderStage::class, 'order_item_id');
    }
}