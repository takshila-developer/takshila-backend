<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductEngagement extends Model
{
    protected $fillable = [
        'user_id',
        'product_id',
        'type',
        'comment',
        'rating',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function scopeLikes($query)
    {
        return $query->where('type', 'like');
    }

    public function scopeComments($query)
    {
        return $query->where('type', 'comment');
    }

    public function scopeRatings($query)
    {
        return $query->where('type', 'rating');
    }
}
