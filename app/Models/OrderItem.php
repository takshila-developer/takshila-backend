<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OrderItem extends Model
{
    // use SoftDeletes;

    protected $appends = [
        'order_item_number',
    ];

    protected $fillable = [
        'order_id',
        'product_id',
        'tracking_pipeline',
        'production_hub_completed_at',
        'order_number',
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
        'production_hub_completed_at' => 'datetime',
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

    public function orderedStages()
    {
        return $this->hasMany(OrderStage::class, 'order_item_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function submissions()
    {
        return $this->hasMany(OrderSubmission::class, 'order_item_id');
    }

    public function getOrderItemNumberAttribute(): string
    {
        $primaryOrderId = $this->order_number ?? $this->order?->order_number ?? (string) $this->order_id;

        return $primaryOrderId . '-' . $this->id;
    }
}