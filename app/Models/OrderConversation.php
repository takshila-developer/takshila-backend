<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
class OrderConversation extends Model
{
    protected $fillable = [
        'order_id',
        'user_id',
        'conversable_type',
        'conversable_id',
        'message',
        'attachments',
        'is_customer_message'
    ];

    protected $casts = [
        'attachments' => 'array',
        'is_customer_message' => 'boolean'
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function conversable(): MorphTo
    {
        return $this->morphTo();
    }
}
