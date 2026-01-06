<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Services\JewelryCalculationService;

class Product extends Model
{
    protected $fillable = [
        'name',
        'user_id',
        'meta_data', //data store in json format
        'images', //data store in json format
        'price',
        'is_active',
        'is_community_uploaded',
        'details', //text field for product details
    ];


    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the orders for the product.
     */
    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Get the reviews (ratings) for the product.
     */
    public function reviews()
    {
        return $this->hasMany(ProductEngagement::class)->where('type', 'rating');
    }

    /**
     * Get the likes for the product.
     */
    public function likes()
    {
        return $this->hasMany(ProductEngagement::class)->where('type', 'like');
    }

    /**
     * Get all engagements (likes, comments, ratings) for the product.
     */
    public function engagements()
    {
        return $this->hasMany(ProductEngagement::class);
    }

    /**
     * Get comments for the product.
     */
    public function comments()
    {
        return $this->hasMany(ProductEngagement::class)->where('type', 'comment');
    }

    /**
     * Calculate product price dynamically based on meta_data attributes
     * This ensures prices always reflect current gold rates and calculation factors
     * 
     * @return float The calculated price
     */
    public function calculateDynamicPrice()
    {
        // Decode meta_data
        $metaData = is_string($this->meta_data)
            ? json_decode($this->meta_data, true)
            : ($this->meta_data ?? []);

        // If meta_data doesn't exist or is empty, return stored price as fallback
        if (empty($metaData)) {
            return $this->price ?? 0;
        }

        // Check if we have the required fields for calculation
        $hasRequiredFields = isset($metaData['ringSize'])
            && isset($metaData['goldKarat'])
            && isset($metaData['goldType'])
            && isset($metaData['totalCaratWeight'])
            && isset($metaData['quality']);

        // If we don't have required fields, return stored price as fallback
        if (!$hasRequiredFields) {
            return $this->price ?? 0;
        }

        // Perform dynamic calculation
        $calculationService = new JewelryCalculationService();

        // Ensure ring size is in decimal format (e.g., "3.0", "7.5")
        $ringSize = number_format((float) $metaData['ringSize'], 1, '.', '');

        $calculationData = [
            'ringSize' => $ringSize,
            'goldKarat' => $metaData['goldKarat'],
            'goldType' => $metaData['goldType'],
            'totalCaratWeight' => $metaData['totalCaratWeight'],
            'quality' => $metaData['quality']
        ];
        $calculationResult = $calculationService->calculatePrice($calculationData);

        // If calculation fails, return stored price as fallback
        if (!$calculationResult['success']) {
            return $this->price ?? 0;
        }

        // Calculate final price (calculated price + royalties)
        $calculatedPrice = $calculationResult['totalPrice'];
        $royalties = $metaData['royalties'] ?? 0;

        return round($calculatedPrice + $royalties, 2);
    }

    /**
     * Get the display price (always uses dynamic calculation)
     * This is the recommended method to use when displaying prices
     * 
     * @return float
     */
    public function getDisplayPrice()
    {
        return $this->calculateDynamicPrice();
    }
}
