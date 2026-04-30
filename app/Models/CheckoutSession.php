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
        'currency',
        'expires_at',
    ];

    protected $casts = [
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
}