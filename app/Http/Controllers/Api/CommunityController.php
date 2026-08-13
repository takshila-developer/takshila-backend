<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Engagement;
use App\Models\Media;
use App\Models\Post;
use App\Models\Product;
use App\Services\ImageUrlService;
use App\Services\ProductMediaStorage;
use App\Support\AdminPermissions;
use App\Support\EngageableType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CommunityController extends Controller
{
    /** @var list<string> */
    private const PRODUCT_CATEGORY_EAGER = ['category.parent'];

    public function index(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'category_id' => 'sometimes|integer|exists:categories,id',
                'category_ids' => 'sometimes',
                'product_type_id' => 'sometimes|integer|exists:categories,id',
                'root_category_id' => 'sometimes|integer|exists:categories,id',
            ]);

            $perPage = max(1, (int) $request->get('per_page', 12));
            $page = max(1, (int) $request->get('page', 1));
            $user = auth('sanctum')->user();

            $filterCategoryIds = Product::categoryIdsFromRequest($request);
            $filterRootCategoryId = $request->filled('root_category_id')
                ? (int) $request->input('root_category_id')
                : null;

            $includePosts = $filterCategoryIds === [] && $filterRootCategoryId === null;

            $productsFeedQuery = Product::query()
                ->where('is_community_uploaded', true)
                ->where('is_active', true)
                ->selectRaw("products.id as id, 'product' as item_type, products.created_at as created_at");

            if ($filterCategoryIds !== []) {
                $productsFeedQuery->whereMatchesCategoryIdsFilter($filterCategoryIds);
            } elseif ($filterRootCategoryId) {
                $productsFeedQuery->whereMatchesRootCategoryFilter($filterRootCategoryId);
            }

            $feedQuery = $includePosts
                ? $productsFeedQuery->unionAll(
                    Post::query()
                        ->forFeed()
                        ->where('source', Post::SOURCE_STANDALONE)
                        ->selectRaw("posts.id as id, 'post' as item_type, posts.created_at as created_at")
                )
                : $productsFeedQuery;

            $feedSub = DB::query()->fromSub($feedQuery, 'community_feed');
            $total = (clone $feedSub)->count();
            $feedRows = (clone $feedSub)
                ->orderByDesc('created_at')
                ->forPage($page, $perPage)
                ->get();

            $productIds = $feedRows->where('item_type', 'product')->pluck('id')->map(fn ($id) => (int) $id)->all();
            $postIds = $feedRows->where('item_type', 'post')->pluck('id')->map(fn ($id) => (int) $id)->all();

            $imageUrlService = new ImageUrlService();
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
                        $apiUrl,
                        $userLikedProductIds,
                        $userRatedProductIds,
                        $userProductRatings,
                    )
                    : null;
            })->filter()->values();

            $lastPage = max(1, (int) ceil($total / $perPage));

            return response()->json([
                'success' => true,
                'data' => [
                    'products' => $items,
                    'items' => $items,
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
     * Permanently remove a community product's media from S3 and soft-delete the
     * product record. Restricted to super admins only.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = $request->user();

        if (! $user || ! $user->hasRole(AdminPermissions::SUPER_ADMIN_ROLE, AdminPermissions::GUARD)) {
            return response()->json([
                'success' => false,
                'message' => 'Only super admins can delete products.',
            ], 403);
        }

        try {
            $product = Product::findOrFail($id);

            $product->deleteAllMedia(Media::COLLECTION_PRODUCT);
            $product->delete();

            return response()->json([
                'success' => true,
                'message' => 'Product deleted successfully.',
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found.',
            ], 404);
        } catch (\Exception $e) {
            Log::error('Failed to delete community product: '.$e->getMessage(), ['product_id' => $id]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to delete product.',
            ], 500);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function mapProductForCommunity(
        Product $item,
        ImageUrlService $imageUrlService,
        string $apiUrl,
        array $userLikedProductIds,
        array $userRatedProductIds,
        array $userProductRatings,
    ): array {
        $metaData = json_decode($item->meta_data, true) ?? [];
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
            'price' => $item->getDisplayPrice(),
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
