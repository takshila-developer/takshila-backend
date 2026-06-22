<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerInfo extends Model
{
    protected $fillable = [
        'user_id',
        'first_name',
        'last_name',
        'email',
        'phone',
        'shipping_address',
        'shipping_address2',
        'shipping_city',
        'shipping_country',
        'shipping_state',
        'shipping_zip',
        'billing_address',
        'billing_address2',
        'billing_city',
        'billing_country',
        'billing_state',
        'billing_zip',
        'same_address',
        'is_default',
    ];

    protected $casts = [
        'same_address' => 'boolean',
        'is_default' => 'boolean',
    ];

    /**
     * Get the user that owns the customer info.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope to get default customer info for a user.
     */
    public function scopeDefault($query)
    {
        return $query->where('is_default', true);
    }

    /**
     * Scope to get customer info for a specific user.
     */
    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }
}

