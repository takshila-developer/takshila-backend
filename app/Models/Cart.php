<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cart extends Model
{
    use HasFactory;

    protected $table = 'carts';

    protected $fillable = [
        'user_id',
        'product_id',
        'product_options',
        'quantity',
        'amount',
        'status',
        'coupon_code',
        'currency',
        'is_gift',
        'notes',
    ];

    protected $casts = [
        'product_options' => 'array', // auto cast JSON
        'is_gift' => 'boolean',
    ];

    /**
     * Relationships
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
