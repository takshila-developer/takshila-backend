<?php

namespace App\Models;

use App\Models\Concerns\HasMediableMedia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use App\Services\JewelryCalculationService;

class Product extends Model
{
    use HasMediableMedia, SoftDeletes;

    protected $fillable = [
        'name',
        'user_id',
        'meta_data', //data store in json format
        'price',
        'is_active',
        'is_community_uploaded',
        'is_certification',
        'details', //text field for product details
        'category_id',
        'hotmeter_score',
        'likes_count',
        'avg_rating',
    ];

    protected $casts = [
        'hotmeter_score' => 'float',
        'avg_rating' => 'float',
        'is_certification' => 'boolean',
        'is_community_uploaded' => 'boolean',
        'is_active' => 'boolean',
    ];

    public static function isCertificationRequiredForStoneType(?string $stoneType): bool
    {
        return strtolower(trim((string) $stoneType)) === 'diamond';
    }

    /**
     * @return array<string, mixed>
     */
    public function decodedMetaData(): array
    {
        if (is_string($this->meta_data)) {
            return json_decode($this->meta_data, true) ?? [];
        }

        return is_array($this->meta_data) ? $this->meta_data : [];
    }

    public function certificationIsRequired(): bool
    {
        if ((bool) $this->is_certification) {
            return true;
        }

        $meta = $this->decodedMetaData();

        if (array_key_exists('is_certification', $meta)) {
            return (bool) $meta['is_certification'];
        }

        return self::isCertificationRequiredForStoneType($meta['stoneType'] ?? null);
    }

    public function syncCertificationFlagFromMeta(): void
    {
        $meta = $this->decodedMetaData();
        $requires = array_key_exists('is_certification', $meta)
            ? (bool) $meta['is_certification']
            : self::isCertificationRequiredForStoneType($meta['stoneType'] ?? null);

        $meta['is_certification'] = $requires ? 1 : 0;
        $this->is_certification = $requires;
        $this->meta_data = json_encode($meta);
    }
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function post()
    {
        return $this->hasOne(Post::class);
    }

    public function resolvedRootCategory(): ?Category
    {
        $this->loadMissing('category.parent');
        if (! $this->category) {
            return null;
        }

        $node = $this->category;
        while ($node->parent_id !== null) {
            $node->loadMissing('parent');
            $node = $node->parent;
            if (! $node) {
                return null;
            }
        }

        return $node;
    }

    public function resolvedRootCategorySlug(): ?string
    {
        return $this->resolvedRootCategory()?->slug;
    }

    public function resolvedProductTypeLabel(): ?string
    {
        $this->loadMissing('category');

        return $this->category?->name;
    }

    public function isCustomListing(): bool
    {
        $this->loadMissing('category.parent');
        if ($this->category && $this->category->isJewelleryLeaf()) {
            return false;
        }

        $rootSlug = strtolower(trim((string) ($this->resolvedRootCategorySlug() ?? '')));
        if ($rootSlug === 'jewellery') {
            return false;
        }

        if ($this->category && $this->category->isCatalogLeaf()) {
            return true;
        }

        return $rootSlug !== '' && $rootSlug !== 'jewellery';
    }

    public function resolvedListingType(): string
    {
        return $this->isCustomListing() ? 'custom' : 'jewellery';
    }

    /**
     * Filter by category id (leaf).
     *
     * @param  \Illuminate\Database\Eloquent\Builder<\App\Models\Product>  $query
     */
    public function scopeWhereMatchesCategoryFilter($query, int $categoryId): void
    {
        $query->where('products.category_id', $categoryId);
    }

    /** @deprecated Use scopeWhereMatchesCategoryFilter */
    public function scopeWhereMatchesProductTypeFilter($query, int $categoryId): void
    {
        $query->whereMatchesCategoryFilter($categoryId);
    }

    /**
     * Filter products belonging to a root category (any leaf under that root).
     *
     * @param  \Illuminate\Database\Eloquent\Builder<\App\Models\Product>  $query
     */
    public function scopeWhereMatchesRootCategoryFilter($query, int $rootCategoryId): void
    {
        $root = Category::query()
            ->active()
            ->whereKey($rootCategoryId)
            ->whereNull('parent_id')
            ->first();

        if (! $root) {
            $query->whereRaw('0 = 1');

            return;
        }

        $childIds = Category::query()
            ->active()
            ->where('parent_id', $rootCategoryId)
            ->pluck('id')
            ->all();

        $rootSlug = strtolower((string) $root->slug);

        if ($childIds === []) {
            $query->whereRaw('0 = 1');

            return;
        }

        $query->whereIn('products.category_id', $childIds);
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
        $this->loadMissing('category');
        if ($this->category && $this->category->slug !== 'ring') {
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
        unset($metaData['prompt'], $metaData['content_media']);

        return $metaData;
    }

    /**
     * @return array{id: int, slug: string, name: string}|null
     */
    /** Jewellery leaf category for API (backward-compatible key: product_type). */
    public static function productTypeForApi(?Category $category): ?array
    {
        return Category::forApi($category);
    }

    public static function categoryForApi(?Category $category): ?array
    {
        return Category::forApi($category);
    }

    public static function resolveCategoryIdFromRequest(\Illuminate\Http\Request $request, bool $defaultToRing = true): ?int
    {
        return Category::resolveIdFromRequest($request, $defaultToRing);
    }

    /** @deprecated Use resolveCategoryIdFromRequest */
    public static function resolveProductTypeIdFromRequest(\Illuminate\Http\Request $request, bool $defaultToRing = true): ?int
    {
        return self::resolveCategoryIdFromRequest($request, $defaultToRing);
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

    /**
     * Feed-facing content lives on the related post (not on products).
     *
     * @return array{content_type: ?string, content_media_input: ?string, content_media: list<string>, content_media_raw: array<string, mixed>}
     */
    public function feedContentForApi(): array
    {
        $post = $this->relationLoaded('post') ? $this->post : $this->post()->with('mediaItems')->first();
        if ($post?->is_published) {
            $post->loadMissing('mediaItems');
            $raw = $post->getLegacyMediaMap(Media::COLLECTION_CONTENT);
            $entries = \App\Services\ProductMediaStorage::entriesForApi($raw);
            $firstType = $entries[0]['type'] ?? null;

            return [
                'product_story' => $post->caption,
                'content_type' => $post->content_type,
                'content_media_input' => $firstType,
                'content_media' => array_column($entries, 'url'),
                'content_media_entries' => $entries,
                'content_media_raw' => $raw,
                'publish_to_feed' => true,
            ];
        }

        $meta = is_string($this->meta_data)
            ? (json_decode($this->meta_data, true) ?? [])
            : ($this->meta_data ?? []);
        $raw = is_array($meta['story_media'] ?? null) ? $meta['story_media'] : [];
        $entries = \App\Services\ProductMediaStorage::entriesForApi($raw);
        $firstType = $entries[0]['type'] ?? ($meta['story_media_input'] ?? null);

        return [
            'product_story' => $meta['story'] ?? null,
            'content_type' => isset($meta['content_type'])
                ? \App\Support\StoryContentType::normalize($meta['content_type'])
                : null,
            'content_media_input' => $firstType,
            'content_media' => array_column($entries, 'url'),
            'content_media_entries' => $entries,
            'content_media_raw' => $raw,
            'publish_to_feed' => false,
        ];
    }

    /**
     * Story fields for list/detail API payloads (meta story or published post caption).
     *
     * @return array{product_story: ?string, content_media: list<string>, content_media_entries: list<array<string, mixed>>}
     */
    public function storyFieldsForApi(): array
    {
        $feed = $this->feedContentForApi();

        return [
            'product_story' => $feed['product_story'] ?? null,
            'content_type' => $feed['content_type'] ?? null,
            'content_type_label' => isset($feed['content_type'])
                ? \App\Support\StoryContentType::label($feed['content_type'])
                : null,
            'content_media' => $feed['content_media'] ?? [],
            'content_media_entries' => $feed['content_media_entries'] ?? [],
        ];
    }
}
