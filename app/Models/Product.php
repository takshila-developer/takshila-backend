<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use App\Services\JewelryCalculationService;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'user_id',
        'meta_data', //data store in json format
        'images', //data store in json format
        'price',
        'is_active',
        'is_community_uploaded',
        'details', //text field for product details
        'product_type',
        'product_category',
        'content_type',
        'media_input',
        'content_media_input',
        'product_type_id',
        'hotmeter_score',
        'likes_count',
        'avg_rating',
    ];

    protected $casts = [
        'hotmeter_score' => 'float',
        'avg_rating' => 'float',
    ];
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function productType()
    {
        return $this->belongsTo(ProductType::class);
    }

    public function isCustomListing(): bool
    {
        if ($this->product_type_id !== null) {
            return false;
        }

        $category = strtolower(trim((string) ($this->product_category ?? '')));

        if ($category === 'jewellery') {
            return false;
        }

        if ($category === 'custom') {
            return true;
        }

        return filled($this->product_type);
    }

    public function resolvedListingType(): string
    {
        return $this->isCustomListing() ? 'custom' : 'jewellery';
    }

    /**
     * Lowercase tokens for matching legacy `product_type` / `product_category` text when
     * `product_type_id` is null (e.g. FK cleared on product type delete). Keep aligned with
     * database/migrations/2026_04_22_150001_add_product_type_id_to_products_table.php.
     *
     * @return list<string>
     */
    public static function searchTokensForProductTypeSlug(string $slug): array
    {
        static $slugToTexts = null;

        if ($slugToTexts === null) {
            $textToSlug = [
                'ring' => 'ring',
                'rings' => 'ring',
                'earring' => 'earrings',
                'earrings' => 'earrings',
                'necklace' => 'necklace',
                'pendant' => 'pendant',
                'pendents' => 'pendant',
                'bracelet' => 'bracelet',
                'cufflinks' => 'cufflinks',
                'cufflink' => 'cufflinks',
                'anklet' => 'anklet',
                'anklets' => 'anklet',
                'brooch' => 'brooch',
                'brooches' => 'brooch',
                'brouches' => 'brooch',
                'charm' => 'charm',
                'charms' => 'charm',
                'small item' => 'small_item',
                'small_item' => 'small_item',
                'chain' => 'chain_belt_item',
                'belt' => 'chain_belt_item',
                'chain_belt_item' => 'chain_belt_item',
                'chain/belt items' => 'chain_belt_item',
            ];

            $slugToTexts = [];
            foreach ($textToSlug as $text => $targetSlug) {
                $normalized = strtolower(trim($text));
                $slugToTexts[$targetSlug] ??= [];
                $slugToTexts[$targetSlug][] = $normalized;
            }
        }

        $slugLower = strtolower(trim($slug));
        $tokens = array_merge([$slugLower], $slugToTexts[$slugLower] ?? []);

        return array_values(array_unique($tokens));
    }

    /**
     * Filter by canonical product type id, including rows with a null FK that still match
     * legacy text columns.
     *
     * @param  \Illuminate\Database\Eloquent\Builder<\App\Models\Product>  $query
     */
    public function scopeWhereMatchesProductTypeFilter($query, int $typeId): void
    {
        $type = ProductType::query()->whereKey($typeId)->first();
        if (!$type) {
            $query->whereRaw('0 = 1');

            return;
        }

        $tokens = self::searchTokensForProductTypeSlug((string) $type->slug);

        $query->where(function ($q) use ($typeId, $tokens) {
            $q->where('products.product_type_id', $typeId)
                ->orWhere(function ($q2) use ($tokens) {
                    $q2->whereNull('products.product_type_id')
                        ->where(function ($q3) use ($tokens) {
                            foreach ($tokens as $t) {
                                $q3->orWhereRaw(
                                    '(LOWER(TRIM(COALESCE(products.product_type, ""))) = ? OR LOWER(TRIM(COALESCE(products.product_category, ""))) = ?)',
                                    [$t, $t]
                                );
                            }
                        });
                });
        });
    }

    /**
     * Get the orders for the product.
     */
    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function orders()
    {
        return $this->hasManyThrough(
            Order::class,
            OrderItem::class,
            'product_id', // FK on order_items
            'id',         // PK on orders
            'id',         // PK on products
            'order_id'    // FK on order_items to orders
        );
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
        $this->loadMissing('productType');
        if ($this->productType && $this->productType->slug !== 'ring') {
            return (float) ($this->price ?? 0);
        }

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

    /**
     * Get the count of likes for this product
     * Uses eager loaded count if available, otherwise queries
     * 
     * @return int
     */
    public function getLikesCount()
    {
        // withCount sets this as a dynamic property
        if (isset($this->likes_count)) {
            return (int) $this->likes_count;
        }
        return $this->likes()->count();
    }

    /**
     * Get the count of comments for this product
     * Only counts 'comment' type engagements (excludes 'rating' type)
     * Uses eager loaded count if available, otherwise queries
     * 
     * @return int
     */
    public function getCommentsCount()
    {
        // withCount sets this as a dynamic property
        if (isset($this->comments_count)) {
            return (int) $this->comments_count;
        }
        // Count only 'comment' type (ratings are separate)
        return $this->comments()->count();
    }

    /**
     * Get the average rating for this product
     * Uses eager loaded average if available, otherwise queries
     * 
     * @return float
     */
    public function getAverageRating()
    {
        // withAvg sets this as a dynamic property
        if (isset($this->average_rating)) {
            return $this->average_rating ? round((float) $this->average_rating, 2) : 0;
        }
        $avgRating = $this->reviews()->whereNotNull('rating')->avg('rating');
        return $avgRating ? round((float) $avgRating, 2) : 0;
    }

    /**
     * Check if a user has liked this product
     * 
     * @param int|null $userId
     * @return bool
     */
    public function isLikedBy($userId = null)
    {
        if (!$userId) {
            return false;
        }
        return $this->likes()->where('user_id', $userId)->exists();
    }

    /**
     * Get the count of ratings (only 'rating' type) for this product
     * Uses eager loaded count if available, otherwise queries
     * 
     * @return int
     */
    public function getRatingsCount()
    {
        // withCount sets this as a dynamic property
        if (isset($this->ratings_count)) {
            return (int) $this->ratings_count;
        }
        return $this->reviews()->count();
    }

    /**
     * Check if a user has rated this product
     * 
     * @param int|null $userId
     * @return bool
     */
    public function isRatedBy($userId = null)
    {
        if (!$userId) {
            return false;
        }
        return $this->reviews()->where('user_id', $userId)->exists();
    }

    /**
     * Get the rating value given by a user for this product
     * 
     * @param int|null $userId
     * @return float|null Returns the rating value or null if user hasn't rated
     */
    public function getUserRating($userId = null)
    {
        if (!$userId) {
            return null;
        }
        $engagement = $this->reviews()->where('user_id', $userId)->first();
        return $engagement ? (float) $engagement->rating : null;
    }

    /**
     * Strip internal fields from meta_data before exposing in API JSON (e.g. full image-generation prompt).
     *
     * @param  array<string, mixed>  $metaData
     * @return array<string, mixed>
     */
    public static function metaDataForApiResponse(array $metaData): array
    {
        unset($metaData['prompt']);

        return $metaData;
    }

    /**
     * @return array{id: int, slug: string, name: string}|null
     */
    public static function productTypeForApi(?ProductType $type): ?array
    {
        if (!$type) {
            return null;
        }

        return [
            'id' => (int) $type->id,
            'slug' => (string) $type->slug,
            'name' => (string) $type->name,
        ];
    }

    /**
     * Resolve active product type id from product_type_slug or product_type_id.
     * When $defaultToRing is true and neither is valid, returns ring type id if seeded.
     */
    public static function resolveProductTypeIdFromRequest(\Illuminate\Http\Request $request, bool $defaultToRing = true): ?int
    {
        $slug = $request->input('product_type_slug');
        if (is_string($slug) && trim($slug) !== '') {
            $id = ProductType::where('slug', trim($slug))->where('is_active', true)->value('id');

            return $id ? (int) $id : null;
        }

        if ($request->filled('product_type_id')) {
            $id = (int) $request->input('product_type_id');
            if (ProductType::where('id', $id)->where('is_active', true)->exists()) {
                return $id;
            }

            return null;
        }

        if ($defaultToRing) {
            $id = ProductType::where('slug', 'ring')->value('id');

            return $id ? (int) $id : null;
        }

        return null;
    }

    /**
     * Get engagement statistics for this product
     * Returns an array with likes_count, comments_count, and average_rating
     * 
     * @return array
     */
    public function getEngagementStats()
    {
        return [
            'likes_count' => $this->getLikesCount(),
            'comments_count' => $this->getCommentsCount(),
            'average_rating' => $this->getAverageRating(),
        ];
    }

    /**
     * Scope to eager load engagement counts and average rating
     * Use this when querying multiple products to avoid N+1 queries
     * Comments count only includes 'comment' type (ratings are separate)
     * 
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeWithEngagementStats($query)
    {
        return $query->withCount([
            'likes as likes_count',
            'comments as comments_count',
            'reviews as ratings_count'
        ])->addSelect([
                    DB::raw('(SELECT AVG(rating) FROM product_engagements WHERE product_engagements.product_id = products.id AND product_engagements.type = "rating" AND product_engagements.rating IS NOT NULL) as average_rating')
                ]);
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'product_tags')
            ->withPivot('source')
            ->withTimestamps();
    }

    /**
     * Get the onboarding selections for this product.
     */
    public function onboardingSelections()
    {
        return $this->hasMany(OnboardingSelection::class);
    }
}
