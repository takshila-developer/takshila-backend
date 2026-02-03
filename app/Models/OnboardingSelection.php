<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OnboardingSelection extends Model
{
    protected $fillable = [
        'user_id',
        'product_id',
        'selection_order',
    ];

    /**
     * Get the user that owns the onboarding selection.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the product that was selected.
     */
    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
