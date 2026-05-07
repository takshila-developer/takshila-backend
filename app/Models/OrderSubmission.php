<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class OrderSubmission extends Model
{
    protected $fillable = [
        'order_item_id',
        'order_stage_id',
        'type',
        'version',
        'files',
        'notes',
        'status',
        'feedback',
        'submitted_at',
        'reviewed_at'
    ];

    protected $casts = [
        'files' => 'array',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime'
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    public function orderStage(): BelongsTo
    {
        return $this->belongsTo(OrderStage::class);
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(OrderConversation::class, 'conversable_id')
            ->where('conversable_type', self::class);
    }
}
