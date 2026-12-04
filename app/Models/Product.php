<?php

namespace App\Models;

use App\Models\Concerns\HasEngagements;
use App\Models\Concerns\HasMediableMedia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Services\JewelryCalculationService;

class Product extends Model
{
    use HasEngagements, HasMediableMedia, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'user_id',
        'meta_data', //data store in json format
        'price',
        'is_active',
        'is_community_uploaded',
        'is_certification',
        'details', //text field for product details
        'category_id',
        'fabrication_type',
        'hotmeter_score',
        'likes_count',
        'avg_rating',
    ];

    public const FABRICATION_PRE_FABRICATED = 'pre_fabricated';

    public const FABRICATION_CO_FABRICATED = 'co_fabricated';

    protected $casts = [
        'hotmeter_score' => 'float',
        'avg_rating' => 'float',
        'is_certification' => 'boolean',
        'is_community_uploaded' => 'boolean',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (Product $product) {
            if (blank($product->slug)) {
                $product->slug = static::generateUniqueSlug($product->name);
            }
        });

        static::updating(function (Product $product) {
            if ($product->isDirty('name')) {
                $product->slug = static::generateUniqueSlug($product->name, $product->id);
            }
        });

        static::saving(function (Product $product) {
            if ($product->isDirty('meta_data')) {
                $product->syncCertificationFlagFromMeta();
            }

            if (blank($product->fabrication_type)) {
                $product->fabrication_type = self::FABRICATION_PRE_FABRICATED;
            }
        });

        static::saved(function (Product $product) {
            if (! $product->wasChanged('is_certification') || ! $product->is_certification) {
                return;
            }

            app(\App\Services\Order\OrderItemTrackingService::class)
                ->syncCertificationStagesForProduct($product);
        });
    }

    public static function isCertificationRequiredForStoneType(?string $stoneType): bool
    {
        // Sapphire shares diamond certification / pricing ladder
        return in_array(strtolower(trim((string) $stoneType)), ['diamond', 'sapphire'], true);
    }

    public static function generateUniqueSlug(?string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'product';
        $slug = $base;
        $suffix = 2;

        while (static::withTrashed()
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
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

        return self::isCertificationRequiredForStoneType($this->decodedMetaData()['stoneType'] ?? null);
    }

    public function syncCertificationFlagFromMeta(): void
    {
        $meta = $this->decodedMetaData();
        $requires = self::isCertificationRequiredForStoneType($meta['stoneType'] ?? null);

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

    /** The Design Studio session that produced this product, if any. */
    public function designSession(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(DesignSession::class, 'product_id')->latestOfMany();
    }

    /**
     * Stable design id shared with the studio's analytics events
     * (same value the studio API returns as the session id).
     */
    public function analyticsDesignId(): ?string
    {
        $session = $this->designSession;

        return $session ? ($session->public_id ?: (string) $session->id) : null;
    }

    public function post()
    {
        return $this->hasOne(Post::class);
    }

    public function apiUsages()
    {
        return $this->hasMany(ApiUsage::class);
    }

    public function imageGenerationUsage()
    {
        return $this->hasOne(ApiUsage::class)
            ->where('kind', 'image_generation')
            ->where('success', true)
            ->latestOfMany();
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
     * Jewellery catalog products (root or leaf under jewellery).
     */
    public function isJewelleryProduct(): bool
    {
        $this->loadMissing('category.parent');

        if ($this->category && $this->category->isJewelleryLeaf()) {
            return true;
        }

        $rootSlug = strtolower(trim((string) ($this->resolvedRootCategorySlug() ?? '')));

        return $rootSlug === 'jewellery';
    }

    public function isCoFabricated(): bool
    {
        return $this->normalizedFabricationType() === self::FABRICATION_CO_FABRICATED;
    }

    public function isPreFabricated(): bool
    {
        return $this->normalizedFabricationType() === self::FABRICATION_PRE_FABRICATED;
    }

    /** Listed in the shop, so anyone may view and buy it. */
    public function isPubliclyListed(): bool
    {
        return (bool) $this->is_active && (bool) $this->is_community_uploaded;
    }

    /** Unlisted products (drafts, private Studio designs) are visible to their owner only. */
    public function isVisibleTo(?User $user): bool
    {
        return $this->isPubliclyListed() || ($user !== null && (int) $user->id === (int) $this->user_id);
    }

    /**
     * Stored source of truth: Design Studio → co_fabricated; artisan/admin listings → pre_fabricated.
     */
    public function resolvedFabricationType(): string
    {
        return $this->normalizedFabricationType();
    }

    public function normalizedFabricationType(): string
    {
        $type = (string) ($this->fabrication_type ?? '');

        if (in_array($type, [self::FABRICATION_PRE_FABRICATED, self::FABRICATION_CO_FABRICATED], true)) {
            return $type;
        }

        return self::FABRICATION_PRE_FABRICATED;
    }

    /**
     * @deprecated Fabrication type is no longer derived from category.
     */
    public function syncFabricationTypeFromCategory(): void
    {
        // Kept for backward compatibility; category no longer drives fabrication type.
    }

    /**
     * @return array{fabrication_type: string, is_co_fabricated: bool, is_pre_fabricated: bool}
     */
    public function fabricationTypeForApi(): array
    {
        $type = $this->normalizedFabricationType();

        return [
            'fabrication_type' => $type,
            'is_co_fabricated' => $type === self::FABRICATION_CO_FABRICATED,
            'is_pre_fabricated' => $type === self::FABRICATION_PRE_FABRICATED,
        ];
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

    /**
     * Filter products matching any of the given leaf category ids.
     *
     * @param  \Illuminate\Database\Eloquent\Builder<\App\Models\Product>  $query
     * @param  list<int>  $categoryIds
     */
    public function scopeWhereMatchesCategoryIdsFilter($query, array $categoryIds): void
    {
        $categoryIds = Category::expandIdsWithDescendants($categoryIds);

        if ($categoryIds === []) {
            return;
        }

        $query->whereIn('products.category_id', $categoryIds);
    }

    /**
     * @return list<int>
     */
    public static function categoryIdsFromRequest(\Illuminate\Http\Request $request): array
    {
        $ids = [];

        if ($request->filled('category_ids')) {
            $raw = $request->input('category_ids');
            if (is_array($raw)) {
                $ids = array_map('intval', $raw);
            } else {
                $ids = array_map('intval', explode(',', (string) $raw));
            }
        } elseif ($request->filled('category_id')) {
            $ids = [(int) $request->input('category_id')];
        } elseif ($request->filled('product_type_id')) {
            $ids = [(int) $request->input('product_type_id')];
        }

        return array_values(array_unique(array_filter(
            $ids,
            fn (int $id) => $id > 0
        )));
    }

    /** @deprecated Use scopeWhereMatchesCategoryFilter */
    public function scopeWhereMatchesProductTypeFilter($query, int $categoryId): void
    {
        $query->whereMatchesCategoryFilter($categoryId);
    }

    /**
     * Filter products tagged with any of the given tag slugs (case-insensitive).
     *
     * @param  \Illuminate\Database\Eloquent\Builder<\App\Models\Product>  $query
     * @param  list<string>  $tagSlugs  already-lowercased slugs
     */
    public function scopeWhereMatchesTagSlugsFilter($query, array $tagSlugs): void
    {
        if ($tagSlugs === []) {
            return;
        }

        $query->whereHas('tags', function ($q) use ($tagSlugs) {
            $q->whereIn(DB::raw('LOWER(tags.slug)'), $tagSlugs);
        });
    }

    /**
     * Inclusive price range against the stored product price.
     *
     * @param  \Illuminate\Database\Eloquent\Builder<\App\Models\Product>  $query
     */
    public function scopeWhereMatchesPriceRange($query, ?float $minPrice, ?float $maxPrice): void
    {
        if ($minPrice !== null) {
            $query->where('products.price', '>=', $minPrice);
        }

        if ($maxPrice !== null) {
            $query->where('products.price', '<=', $maxPrice);
        }
    }

    /**
     * Match any of the given metal chips. Gold colors also require goldType;
     * gold-plated means a silver base with a goldPlating color.
     *
     * @param  \Illuminate\Database\Eloquent\Builder<\App\Models\Product>  $query
     * @param  list<array{metal_type: string, gold_type: ?string, plated?: bool}>  $filters
     */
    public function scopeWhereMatchesMetalFilter($query, array $filters): void
    {
        if ($filters === []) {
            return;
        }

        $query->where(function ($outer) use ($filters) {
            foreach ($filters as $filter) {
                $outer->orWhere(function ($inner) use ($filter) {
                    $inner->whereRaw(
                        "LOWER(JSON_UNQUOTE(JSON_EXTRACT(products.meta_data, '$.metalType'))) = ?",
                        [$filter['metal_type']]
                    );

                    if ($filter['gold_type'] !== null) {
                        $inner->whereRaw(
                            "LOWER(JSON_UNQUOTE(JSON_EXTRACT(products.meta_data, '$.goldType'))) = ?",
                            [$filter['gold_type']]
                        );
                    }

                    if (($filter['plated'] ?? false) === true) {
                        $inner->whereRaw(
                            "LOWER(JSON_UNQUOTE(JSON_EXTRACT(products.meta_data, '$.goldPlating'))) IN (?, ?, ?)",
                            self::GOLD_PLATING_COLORS
                        );
                    }
                });
            }
        });
    }

    /**
     * Reads every value of a repeated query param, e.g. `?tag=a&tag=b`.
     * PHP collapses repeated non-bracket keys to the last value before
     * Laravel ever sees them, so this walks the raw query string instead.
     *
     * @return list<string>
     */
    private static function repeatedQueryParamValues(\Illuminate\Http\Request $request, string $key): array
    {
        $queryString = (string) $request->server->get('QUERY_STRING', '');

        if ($queryString === '') {
            return [];
        }

        $values = [];

        foreach (explode('&', $queryString) as $pair) {
            if ($pair === '') {
                continue;
            }

            [$paramKey, $paramValue] = array_pad(explode('=', $pair, 2), 2, '');

            if (urldecode($paramKey) === $key) {
                $values[] = urldecode(str_replace('+', ' ', $paramValue));
            }
        }

        return $values;
    }

    /**
     * Reads the `tag` request param (slug strings, not ids). Supports
     * repeating `?tag=a&tag=b` to match against multiple tags at once.
     *
     * @return list<string>
     */
    public static function tagSlugsFromRequest(\Illuminate\Http\Request $request): array
    {
        $slugs = array_map(
            fn ($slug) => strtolower(trim($slug)),
            self::repeatedQueryParamValues($request, 'tag')
        );

        return array_values(array_unique(array_filter(
            $slugs,
            fn (string $slug) => $slug !== ''
        )));
    }

    /**
     * Reads repeated `tag_group` params, each a comma-separated list of tag slugs,
     * e.g. `?tag_group=christmas,hanukkah&tag_group=forher`. A product must match
     * at least one tag from every group (OR within a group, AND across groups).
     *
     * @return list<list<string>>
     */
    public static function tagGroupsFromRequest(\Illuminate\Http\Request $request): array
    {
        $groups = [];

        foreach (self::repeatedQueryParamValues($request, 'tag_group') as $raw) {
            $slugs = array_values(array_unique(array_filter(
                array_map(fn (string $slug) => strtolower(trim($slug)), explode(',', $raw)),
                fn (string $slug) => $slug !== ''
            )));

            if ($slugs !== []) {
                $groups[] = $slugs;
            }
        }

        return $groups;
    }

    /** @var array<string, array{metal_type: string, gold_type: ?string, plated?: bool}> */
    private const METAL_FILTER_MAP = [
        'yellow_gold' => ['metal_type' => 'gold', 'gold_type' => 'yellow'],
        'white_gold' => ['metal_type' => 'gold', 'gold_type' => 'white'],
        'rose_gold' => ['metal_type' => 'gold', 'gold_type' => 'rose'],
        'silver' => ['metal_type' => 'silver', 'gold_type' => null],
        'platinum' => ['metal_type' => 'platinum', 'gold_type' => null],
        'gold' => ['metal_type' => 'gold', 'gold_type' => null],
        'gold_plated' => ['metal_type' => 'silver', 'gold_type' => null, 'plated' => true],
    ];

    /** @var list<string> */
    private const GOLD_PLATING_COLORS = ['yellow', 'white', 'rose'];

    /** @var list<string> */
    private const METAL_FILTER_ALL = ['all', 'all_metals', 'all_metal'];

    /**
     * Reads `metal` as a single value, a comma list, `metal[]`, or repeated
     * `?metal=a&metal=b`. "All metals" is ignored. Unknown tokens are returned
     * in `invalid` so the caller can reject the request.
     *
     * @return array{filters: list<array{metal_type: string, gold_type: ?string}>, invalid: list<string>}
     */
    public static function metalFiltersFromRequest(\Illuminate\Http\Request $request): array
    {
        $raw = self::repeatedQueryParamValues($request, 'metal');
        $input = $request->input('metal');

        if (is_array($input)) {
            foreach ($input as $value) {
                if (is_scalar($value)) {
                    $raw[] = (string) $value;
                }
            }
        } elseif ($raw === [] && is_scalar($input)) {
            $raw[] = (string) $input;
        }

        $filters = [];
        $invalid = [];
        $seen = [];

        foreach ($raw as $piece) {
            foreach (explode(',', (string) $piece) as $token) {
                $key = self::normalizeMetalToken($token);

                if ($key === '' || in_array($key, self::METAL_FILTER_ALL, true)) {
                    continue;
                }

                if (! isset(self::METAL_FILTER_MAP[$key])) {
                    $invalid[] = trim($token);

                    continue;
                }

                if (isset($seen[$key])) {
                    continue;
                }

                $seen[$key] = true;
                $filters[] = self::METAL_FILTER_MAP[$key];
            }
        }

        return [
            'filters' => $filters,
            'invalid' => array_values(array_unique($invalid)),
        ];
    }

    private static function normalizeMetalToken(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/[\s\-]+/', '_', $value) ?? $value;

        return $value;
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
     * Price the product from its meta_data with current pricing settings, the same way the cart prices it,
     * so listings and product pages show what checkout charges. Falls back to the stored price.
     */
    public function calculateDynamicPrice(?JewelryCalculationService $calculationService = null): float
    {
        $metaData = $this->metaDataArray();
        $input = self::priceCalculationInput($metaData);

        return $input === null
            ? (float) ($this->price ?? 0)
            : $this->priceForCalculationInput($input, $metaData, $calculationService) ?? (float) ($this->price ?? 0);
    }

    /**
     * "Customizable · from" price for co-fabricated products: the cheapest version buyers can pick on the
     * product page, i.e. sterling silver with "No centre stone" (metal only) and no side stones.
     * Respects what the designer locked; null when nothing can change or data is missing.
     */
    public function customizableFromPrice(?JewelryCalculationService $calculationService = null): ?float
    {
        if (! $this->isCoFabricated()) {
            return null;
        }

        $metaData = $this->metaDataArray();
        $input = self::priceCalculationInput($metaData);
        if ($input === null) {
            return null;
        }

        $canChangeMetal = data_get($metaData, 'share_and_earn.buyer_can_change.metal_and_colour') !== false;
        $canChangeStone = data_get($metaData, 'share_and_earn.buyer_can_change.centre_stone') !== false
            && $input['stoneType'] !== 'none'
            && ($canChangeMetal || $input['metalType'] !== 'platinum');
        if (! $canChangeMetal && ! $canChangeStone) {
            return null;
        }

        if ($canChangeMetal) {
            unset($input['goldKarat'], $input['goldType']);
            $input['metalType'] = 'silver';
            $input['goldPlating'] = 'none';
        }
        if ($canChangeStone) {
            $input['stoneType'] = 'none';
            $input['quality'] = 'good';
            $input['totalCaratWeight'] = 0.0;
        }

        return $this->priceForCalculationInput($input, $metaData, $calculationService);
    }

    /**
     * JewelryCalculationService input from meta_data. Must stay in step with the meta_data branch of
     * CartProductOptionsService::resolve(). Null when a field the calculation needs is missing.
     *
     * @param  array<string, mixed>  $metaData
     * @return array<string, mixed>|null
     */
    public static function priceCalculationInput(array $metaData): ?array
    {
        $metalType = $metaData['metalType'] ?? null;
        $stoneType = $metaData['stoneType'] ?? null;
        $usesQualityLadder = in_array($stoneType, ['diamond', 'sapphire'], true);

        if (
            $metalType === null
            || $stoneType === null
            || ! isset($metaData['totalCaratWeight'])
            || (! isset($metaData['ringSize']) && ! isset($metaData['weight']))
            || ($metalType === 'gold' && ! isset($metaData['goldKarat'], $metaData['goldType']))
            || ($usesQualityLadder && ! isset($metaData['quality']))
        ) {
            return null;
        }

        $input = [
            'metalType' => $metalType,
            'stoneType' => $stoneType,
            'totalCaratWeight' => (float) $metaData['totalCaratWeight'],
            'quality' => $usesQualityLadder ? $metaData['quality'] : 'good',
        ];
        if (isset($metaData['weight'])) {
            $input['weight'] = (float) $metaData['weight'];
        }
        if (isset($metaData['ringSize'])) {
            $input['ringSize'] = number_format((float) $metaData['ringSize'], 1, '.', '');
        }
        if ($metalType === 'gold') {
            $input['goldKarat'] = $metaData['goldKarat'];
            $input['goldType'] = $metaData['goldType'];
        }
        if ($metalType === 'silver') {
            $input['goldPlating'] = $metaData['goldPlating'] ?? 'none';
        }

        return $input;
    }

    /**
     * @return array<string, mixed>
     */
    private function metaDataArray(): array
    {
        $metaData = is_string($this->meta_data) ? json_decode($this->meta_data, true) : $this->meta_data;

        return is_array($metaData) ? $metaData : [];
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $metaData
     */
    private function priceForCalculationInput(
        array $input,
        array $metaData,
        ?JewelryCalculationService $calculationService,
    ): ?float {
        $result = ($calculationService ?? new JewelryCalculationService())->calculatePrice($input);
        if (! $result['success']) {
            return null;
        }

        return round((float) $result['totalPrice'] + max(0.0, (float) ($metaData['royalties'] ?? 0)), 2);
    }

    /**
     * Get the display price (always uses dynamic calculation)
     * This is the recommended method to use when displaying prices
     * 
     * @return float
     */
    public function getDisplayPrice(?JewelryCalculationService $calculationService = null)
    {
        return $this->calculateDynamicPrice($calculationService);
    }

    public function hasDisplayPriceWithinRange(
        ?float $minPrice,
        ?float $maxPrice,
        ?JewelryCalculationService $calculationService = null,
    ): bool {
        $price = $this->getDisplayPrice($calculationService);

        return ($minPrice === null || $price >= $minPrice)
            && ($maxPrice === null || $price <= $maxPrice);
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

    /**
     * Active tag slugs/names for the storefront (links product pages to style and gift collections).
     *
     * @return list<array{slug: string, name: string}>
     */
    public function publicTagsForApi(): array
    {
        return $this->tags
            ->filter(fn (Tag $tag): bool => (bool) $tag->is_active && $tag->slug !== null && $tag->slug !== '')
            ->map(fn (Tag $tag): array => ['slug' => (string) $tag->slug, 'name' => (string) $tag->name])
            ->values()
            ->all();
    }

    /**
     * Lets the storefront send a removed or paused listing to its category collection instead of a 404.
     * Only listings that were public (community-uploaded) get a hint, so drafts are never revealed.
     *
     * @return array{status: string, product_type_slug: ?string}|null
     */
    public function unavailableHintForApi(string $status): ?array
    {
        if (! $this->is_community_uploaded) {
            return null;
        }

        return [
            'status' => $status,
            'product_type_slug' => $this->category?->slug,
        ];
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
            $imageUrlService = new \App\Services\ImageUrlService;
            $entries = $post->mediaItems
                ->where('collection', Media::COLLECTION_CONTENT)
                ->sortBy('sort_order')
                ->values()
                ->map(function (Media $item) use ($imageUrlService) {
                    $path = (string) $item->path;
                    $pathForName = parse_url($path, PHP_URL_PATH) ?: $path;

                    return [
                        'id' => $item->id,
                        'url' => $imageUrlService->getImageUrl($path),
                        'type' => $item->type ?: 'image',
                        'file' => basename((string) $pathForName),
                    ];
                })
                ->all();

            if ($entries === []) {
                $raw = $post->getLegacyMediaMap(Media::COLLECTION_CONTENT);
                $entries = \App\Services\ProductMediaStorage::entriesForApi($raw);
            }

            $firstType = $entries[0]['type'] ?? null;

            return [
                'product_story' => $post->caption,
                'content_type' => $post->content_type,
                'content_media_input' => $firstType,
                'content_media' => array_column($entries, 'url'),
                'content_media_entries' => $entries,
                'content_media_raw' => $post->getLegacyMediaMap(Media::COLLECTION_CONTENT),
                'publish_to_feed' => true,
            ];
        }

        $meta = is_string($this->meta_data)
            ? (json_decode($this->meta_data, true) ?? [])
            : ($this->meta_data ?? []);
        $raw = is_array($meta['story_media'] ?? null) ? $meta['story_media'] : [];
        $entries = \App\Services\ProductMediaStorage::entriesForApi($raw);
        $entries = array_map(function (array $entry, int $index) {
            $pathForName = parse_url($entry['url'] ?? '', PHP_URL_PATH) ?: ($entry['url'] ?? '');

            return [
                ...$entry,
                'id' => 'meta-'.$index,
                'file' => $entry['file'] ?? basename((string) $pathForName),
            ];
        }, $entries, array_keys($entries));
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
