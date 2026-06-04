<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class OrderStage extends Model
{
    protected $fillable = [
        'order_item_id',
        'stage',
        'sort_order',
        'label',
        'status',
        'started_at',
        'completed_at',
        'is_active',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'is_active' => 'boolean'
    ];

     public function item(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(OrderSubmission::class);
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(OrderConversation::class, 'conversable_id')
            ->where('conversable_type', self::class);
    }
}
