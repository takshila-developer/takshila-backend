<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Engagement;
use App\Models\Media;
use App\Models\Post;
use App\Models\Product;
use App\Services\ImageUrlService;
use App\Services\JewelryCalculationService;
use App\Services\ProductBadgeService;
use App\Services\ProductMediaStorage;
use App\Support\EngageableType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CommunityController extends Controller
{
    /** @var list<string> */
    private const PRODUCT_CATEGORY_EAGER = ['category.parent'];

    /**
     * Budget presets shown on the shop ("Under $1,000" …).
     * Clients filter with min_price + max_price (e.g. under $2,000 → min_price=0&max_price=2000).
     * Omit both (or pass neither) for "Any".
     *
     * @var list<int>
     */
    private const BUDGET_STOPS = [1000, 2000, 3000, 5000];

    public function index(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'category_id' => 'sometimes|integer|exists:categories,id',
                'category_ids' => 'sometimes',
                'product_type_id' => 'sometimes|integer|exists:categories,id',
                'root_category_id' => 'sometimes|integer|exists:categories,id',
                'tag' => 'sometimes',
                'tag_group' => 'sometimes',
                'or_category_ids' => 'sometimes',
                'min_price' => 'sometimes|numeric|min:0',
                'max_price' => 'sometimes|numeric|min:0',
                'metal' => 'sometimes',
                'q' => 'sometimes|nullable|string|max:100',
                'sort' => 'sometimes|in:asc,desc,newest',
            ]);

            $minPrice = $request->filled('min_price') ? (float) $request->input('min_price') : null;
            $maxPrice = $request->filled('max_price') ? (float) $request->input('max_price') : null;
            $searchTerm = trim((string) $request->input('q', ''));
            $sort = $request->input('sort');
            $sortDirection = in_array($sort, ['asc', 'desc'], true) ? $sort : null;

            if ($minPrice !== null && $maxPrice !== null && $maxPrice < $minPrice) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'max_price' => ['The max price must be greater than or equal to the min price.'],
                ]);
            }

            $parsedMetals = Product::metalFiltersFromRequest($request);
            if ($parsedMetals['invalid'] !== []) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'metal' => ['Metal must be one of: yellow gold, white gold, rose gold, silver, gold plated, platinum, gold, or all metals.'],
                ]);
            }

            $perPage = max(1, (int) $request->get('per_page', 12));
            $page = max(1, (int) $request->get('page', 1));
            $user = auth('sanctum')->user();

            $filterCategoryIds = Product::categoryIdsFromRequest($request);
            $filterRootCategoryId = $request->filled('root_category_id')
                ? (int) $request->input('root_category_id')
                : null;
            $filterTagSlugs = Product::tagSlugsFromRequest($request);
            // Products in these categories also match the `tag` filter, e.g. Men's = cufflinks or tagged "mens".
            $orCategoryIds = $this->positiveIds($request->input('or_category_ids'));
            $filterTagGroups = Product::tagGroupsFromRequest($request);
            $filterMetals = $parsedMetals['filters'];
            $hasPriceFilter = $minPrice !== null || $maxPrice !== null;

            $includePosts = $filterCategoryIds === []
                && $filterRootCategoryId === null
                && $filterTagSlugs === []
                && $orCategoryIds === []
                && $filterTagGroups === []
                && $filterMetals === []
                && ! $hasPriceFilter
                && $searchTerm === ''
                && $sort === null;

            $productsFeedQuery = Product::query()
                ->where('is_community_uploaded', true)
                ->where('is_active', true)
                ->selectRaw("products.id as id, 'product' as item_type, products.created_at as created_at");

            if ($filterCategoryIds !== []) {
                $productsFeedQuery->whereMatchesCategoryIdsFilter($filterCategoryIds);
            } elseif ($filterRootCategoryId) {
                $productsFeedQuery->whereMatchesRootCategoryFilter($filterRootCategoryId);
            }

            if ($filterTagSlugs !== [] && $orCategoryIds !== []) {
                $productsFeedQuery->where(function ($query) use ($filterTagSlugs, $orCategoryIds): void {
                    $query->whereMatchesTagSlugsFilter($filterTagSlugs)
                        ->orWhereIn('products.category_id', $orCategoryIds);
                });
            } elseif ($filterTagSlugs !== []) {
                $productsFeedQuery->whereMatchesTagSlugsFilter($filterTagSlugs);
            }

            foreach ($filterTagGroups as $tagGroup) {
                $productsFeedQuery->whereMatchesTagSlugsFilter($tagGroup);
            }

            if ($filterMetals !== []) {
                $productsFeedQuery->whereMatchesMetalFilter($filterMetals);
            }

            if ($hasPriceFilter) {
                $candidateIds = (clone $productsFeedQuery)->get()->pluck('id');
                $matchingProductIds = [];

                if ($candidateIds->isNotEmpty()) {
                    $calculationService = new JewelryCalculationService();
                    $matchingProductIds = Product::query()
                        ->whereIn('products.id', $candidateIds)
                        ->with('category')
                        ->get(['products.id', 'products.price', 'products.meta_data', 'products.category_id'])
                        ->filter(function (Product $product) use ($minPrice, $maxPrice, $calculationService): bool {
                            return $product->hasDisplayPriceWithinRange(
                                $minPrice,
                                $maxPrice,
                                $calculationService,
                            );
                        })
                        ->modelKeys();
                }

                $productsFeedQuery->whereIn('products.id', $matchingProductIds);
            }

            $feedQuery = $includePosts
                ? $productsFeedQuery->unionAll(
                    Post::query()
                        ->forFeed()
                        ->where('source', Post::SOURCE_STANDALONE)
                        ->selectRaw("posts.id as id, 'post' as item_type, posts.created_at as created_at")
                )
                : $productsFeedQuery;

            if ($searchTerm !== '' || $sortDirection !== null) {
                $candidateRows = (clone $productsFeedQuery)
                    ->addSelect('products.name as product_name')
                    ->get();

                if ($searchTerm !== '') {
                    $candidateRows = $candidateRows
                        ->map(function ($row) use ($searchTerm) {
                            $row->match_score = $this->productNameSearchScore(
                                (string) $row->product_name,
                                $searchTerm,
                            );

                            return $row;
                        })
                        ->filter(fn ($row) => $row->match_score > 0);
                }

                if ($sortDirection !== null && $candidateRows->isNotEmpty()) {
                    $calculationService = new JewelryCalculationService();
                    $productsById = Product::query()
                        ->whereIn('products.id', $candidateRows->pluck('id'))
                        ->with('category')
                        ->get(['products.id', 'products.price', 'products.meta_data', 'products.category_id'])
                        ->keyBy('id');

                    $candidateRows = $candidateRows
                        ->map(function ($row) use ($productsById, $calculationService) {
                            $row->display_price = $productsById->get($row->id)
                                ?->getDisplayPrice($calculationService) ?? 0;

                            return $row;
                        })
                        ->sort(function ($a, $b) use ($sortDirection, $searchTerm) {
                            $priceOrder = (float) $a->display_price <=> (float) $b->display_price;
                            if ($priceOrder !== 0) {
                                return $sortDirection === 'asc' ? $priceOrder : -$priceOrder;
                            }

                            if ($searchTerm !== '' && $a->match_score !== $b->match_score) {
                                return $b->match_score <=> $a->match_score;
                            }

                            return $this->newestFirst($a, $b);
                        })
                        ->values();
                } elseif ($searchTerm !== '') {
                    $candidateRows = $candidateRows
                        ->sort(function ($a, $b) use ($sort) {
                            if ($sort !== 'newest' && $a->match_score !== $b->match_score) {
                                return $b->match_score <=> $a->match_score;
                            }

                            return $this->newestFirst($a, $b);
                        })
                        ->values();
                }

                $total = $candidateRows->count();
                $feedRows = $candidateRows
                    ->slice(($page - 1) * $perPage, $perPage)
                    ->values();
            } else {
                $feedSub = DB::query()->fromSub($feedQuery, 'community_feed');
                $total = (clone $feedSub)->count();
                // created_at alone isn't unique, so ties need a stable order or pages repeat/skip items.
                $feedRows = (clone $feedSub)
                    ->orderByDesc('created_at')
                    ->orderBy('item_type')
                    ->orderByDesc('id')
                    ->forPage($page, $perPage)
                    ->get();
            }

            $productIds = $feedRows->where('item_type', 'product')->pluck('id')->map(fn ($id) => (int) $id)->all();
            $postIds = $feedRows->where('item_type', 'post')->pluck('id')->map(fn ($id) => (int) $id)->all();

            $imageUrlService = new ImageUrlService();
            $listingCalculationService = new JewelryCalculationService();
            $badgeService = new ProductBadgeService();
            $apiUrl = env('APP_URL', url('/'));

            $userLikedProductIds = [];
            $userRatedProductIds = [];
            $userProductRatings = [];
            $userLikedPostIds = [];
            $userPostRatings = [];

            if ($user) {
                $userLikedProductIds = Engagement::likedIdsForUser($user->id, EngageableType::PRODUCT);
                $userProductRatings = Engagement::ratingsMapForUser($user->id, EngageableType::PRODUCT);
                $userRatedProductIds = array_keys($userProductRatings);
                $userLikedPostIds = Engagement::likedIdsForUser($user->id, EngageableType::POST);
                $userPostRatings = Engagement::ratingsMapForUser($user->id, EngageableType::POST);
            }

            $products = $productIds === []
                ? collect()
                : Product::query()
                    ->whereIn('products.id', $productIds)
                    ->with(['user', 'category', 'mediaItems', 'post.mediaItems'])
                    ->withEngagementStats()
                    ->get()
                    ->keyBy('id');

            $posts = $postIds === []
                ? collect()
                : Post::query()
                    ->whereIn('posts.id', $postIds)
                    ->with(['user', 'mediaItems', 'product' => fn ($q) => $q->with(self::PRODUCT_CATEGORY_EAGER)->with('mediaItems')])
                    ->withEngagementStats()
                    ->get()
                    ->keyBy('id');

            $items = $feedRows->map(function ($row) use (
                $products,
                $posts,
                $imageUrlService,
                $listingCalculationService,
                $badgeService,
                $apiUrl,
                $userLikedProductIds,
                $userRatedProductIds,
                $userProductRatings,
                $userLikedPostIds,
                $userPostRatings,
            ) {
                if ($row->item_type === 'post') {
                    $post = $posts->get((int) $row->id);

                    return $post
                        ? $this->mapPostForCommunity($post, $imageUrlService, $userLikedPostIds, $userPostRatings)
                        : null;
                }

                $product = $products->get((int) $row->id);

                return $product
                    ? $this->mapProductForCommunity(
                        $product,
                        $imageUrlService,
                        $listingCalculationService,
                        $badgeService,
                        $apiUrl,
                        $userLikedProductIds,
                        $userRatedProductIds,
                        $userProductRatings,
                    )
                    : null;
            })->filter()->values();

            $lastPage = max(1, (int) ceil($total / $perPage));

            // Platform-wide count, independent of the current page/filter
            $designersCount = Product::query()
                ->where('is_community_uploaded', true)
                ->where('is_active', true)
                ->distinct('user_id')
                ->count('user_id');

            return response()->json([
                'success' => true,
                'data' => [
                    'products' => $items,
                    'items' => $items,
                    'designers_count' => $designersCount,
                    'budget' => $this->budgetFilterPayload($minPrice, $maxPrice),
                    'pagination' => [
                        'current_page' => $page,
                        'last_page' => $lastPage,
                        'per_page' => $perPage,
                        'total' => $total,
                        'from' => $total > 0 ? (($page - 1) * $perPage) + 1 : null,
                        'to' => $total > 0 ? min($page * $perPage, $total) : null,
                    ],
                ],
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Community feed API error: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch community feed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Budget slider options for the community feed UI.
     *
     * @return array{
     *     stops: list<array{value: int|null, label: string, max_price: int|null}>,
     *     min_price: float|null,
     *     max_price: float|null,
     *     label: string
     * }
     */
    private function budgetFilterPayload(?float $minPrice, ?float $maxPrice): array
    {
        $stops = [];
        foreach (self::BUDGET_STOPS as $value) {
            $stops[] = [
                'value' => $value,
                'label' => '$'.$value,
                'max_price' => $value,
            ];
        }

        $stops[] = [
            'value' => null,
            'label' => 'Any',
            'max_price' => null,
        ];

        $label = 'Any budget';
        if ($maxPrice !== null) {
            $matched = null;
            foreach (self::BUDGET_STOPS as $stop) {
                if ((float) $stop === $maxPrice) {
                    $matched = $stop;
                    break;
                }
            }
            $label = $matched !== null
                ? 'Up to $'.$matched
                : 'Up to $'.rtrim(rtrim(number_format($maxPrice, 2, '.', ''), '0'), '.');
        }

        return [
            'stops' => $stops,
            'min_price' => $minPrice,
            'max_price' => $maxPrice,
            'label' => $label,
        ];
    }

    private function newestFirst(object $a, object $b): int
    {
        return strcmp((string) $b->created_at, (string) $a->created_at)
            ?: strcmp((string) $a->item_type, (string) $b->item_type)
            ?: ((int) $b->id <=> (int) $a->id);
    }

    /**
     * @return list<int>
     */
    private function positiveIds(mixed $raw): array
    {
        $values = is_array($raw) ? $raw : explode(',', (string) $raw);

        return array_values(array_unique(array_filter(
            array_map('intval', $values),
            fn (int $id): bool => $id > 0,
        )));
    }

    private function productNameSearchScore(string $productName, string $query): int
    {
        $normalize = static fn (string $value): string => trim(
            preg_replace('/[^\pL\pN]+/u', ' ', mb_strtolower($value)) ?? ''
        );

        $normalizedName = $normalize($productName);
        $normalizedQuery = $normalize($query);
        if ($normalizedName === '' || $normalizedQuery === '') {
            return 0;
        }

        $score = str_contains($normalizedName, $normalizedQuery) ? 1000 : 0;
        $queryTokens = array_unique(explode(' ', $normalizedQuery));
        $nameTokens = explode(' ', $normalizedName);

        foreach ($queryTokens as $queryToken) {
            $bestTokenScore = 0;
            foreach ($nameTokens as $nameToken) {
                if ($nameToken === $queryToken) {
                    $bestTokenScore = 100;
                    break;
                }

                if (str_starts_with($nameToken, $queryToken)) {
                    $bestTokenScore = max($bestTokenScore, 80);

                    continue;
                }

                if (mb_strlen($queryToken) >= 4 && mb_strlen($nameToken) >= 4) {
                    similar_text($queryToken, $nameToken, $similarity);
                    if ($similarity >= 75) {
                        $bestTokenScore = max($bestTokenScore, 50);
                    }
                }
            }

            $score += $bestTokenScore;
        }

        return $score;
    }

    /**
     * @return array<string, mixed>
     */
    private function mapProductForCommunity(
        Product $item,
        ImageUrlService $imageUrlService,
        JewelryCalculationService $calculationService,
        ProductBadgeService $badgeService,
        string $apiUrl,
        array $userLikedProductIds,
        array $userRatedProductIds,
        array $userProductRatings,
    ): array {
        $metaData = json_decode($item->meta_data, true) ?? [];
        $price = $item->getDisplayPrice($calculationService);
        $customizableFrom = $item->customizableFromPrice($calculationService);
        $metaForApi = Product::metaDataForApiResponse($metaData);
        $listingMedia = ProductMediaStorage::entriesForApi(
            $item->getLegacyMediaMap(Media::COLLECTION_PRODUCT)
        );
        $story = $item->storyFieldsForApi();
        $shareMetaUrl = rtrim($apiUrl, '/')."/api/v1/product/{$item->id}/share-meta";

        return [
            'item_type' => 'product',
            'id' => $item->id,
            'name' => $item->name ?? 'Untitled',
            'slug' => $item->slug,
            'preference_score' => isset($item->preference_score) ? (float) $item->preference_score : 0,
            'user' => [
                'id' => $item->user->id ?? null,
                'name' => $item->user->name ?? 'Unknown User',
                'username' => $item->user->username ?? null,
                'avatar' => ! empty($item->user->avatar)
                    ? $imageUrlService->getImageUrl($item->user->avatar)
                    : null,
            ],
            'description' => $metaData['description'] ?? '',
            'image' => $imageUrlService->getProductImageUrl($item),
            'images' => array_column($listingMedia, 'url'),
            'media' => $listingMedia,
            'price' => $price,
            'customizable_from' => $customizableFrom !== null && $customizableFrom < $price ? $customizableFrom : null,
            'badge' => $badgeService->badgeFor($item),
            'product_category' => $item->resolvedRootCategorySlug(),
            'product_type_label' => $item->resolvedProductTypeLabel(),
            'is_custom_listing' => $item->isCustomListing(),
            ...$item->fabricationTypeForApi(),
            'product_type' => Product::productTypeForApi($item->category),
            'category' => Product::categoryForApi($item->category),
            'meta_data' => $metaForApi,
            'product_story' => $story['product_story'],
            'content_type' => $story['content_type'] ?? null,
            'content_type_label' => $story['content_type_label'] ?? null,
            'content_media' => $story['content_media'],
            'content_media_entries' => $story['content_media_entries'],
            'likes_count' => $item->getLikesCount(),
            'comments_count' => $item->getCommentsCount(),
            'ratings_count' => $item->getRatingsCount(),
            'average_rating' => $item->getAverageRating(),
            'is_liked' => in_array($item->id, $userLikedProductIds, true),
            'is_rated' => in_array($item->id, $userRatedProductIds, true),
            'user_rating' => $userProductRatings[$item->id] ?? null,
            'facebook_share_url' => 'https://www.facebook.com/sharer/sharer.php?u='.urlencode($shareMetaUrl),
            'created_at' => $item->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $item->updated_at?->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapPostForCommunity(
        Post $post,
        ImageUrlService $imageUrlService,
        array $userLikedPostIds,
        array $userPostRatings,
    ): array {
        $entries = ProductMediaStorage::entriesForApi(
            $post->getLegacyMediaMap(Media::COLLECTION_CONTENT)
        );

        $thumbnail = $entries[0]['url'] ?? null;
        if ($thumbnail === null && $post->product) {
            $thumbnail = $imageUrlService->getProductImageUrl($post->product);
        }
        if ($thumbnail === null) {
            $thumbnail = $imageUrlService->getImageUrl('');
        }

        $caption = (string) ($post->caption ?? '');
        $user = $post->user;

        return [
            'item_type' => 'post',
            'id' => $post->id,
            'post_id' => $post->id,
            'product_id' => $post->product_id,
            'source' => $post->source,
            'name' => $post->title ?: 'Post',
            'user' => [
                'id' => $user?->id,
                'name' => $user?->name ?? 'Unknown User',
                'username' => $user?->username,
                'avatar' => $user?->avatar
                    ? $imageUrlService->getImageUrl($user->avatar)
                    : null,
            ],
            'description' => trim(preg_replace('/#[\w\x{80}-\x{FFFF}]+/u', '', $caption) ?? '') ?: $caption,
            'caption' => $caption,
            'image' => $thumbnail,
            'images' => array_column($entries, 'url'),
            'content_media' => array_column($entries, 'url'),
            'content_media_entries' => $entries,
            'likes_count' => $post->getLikesCount(),
            'comments_count' => $post->getCommentsCount(),
            'ratings_count' => $post->getRatingsCount(),
            'average_rating' => $post->getAverageRating(),
            'is_liked' => in_array($post->id, $userLikedPostIds, true),
            'is_rated' => array_key_exists($post->id, $userPostRatings),
            'user_rating' => $userPostRatings[$post->id] ?? null,
            'created_at' => $post->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
