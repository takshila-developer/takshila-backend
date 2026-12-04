<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Post;
use App\Models\Product;
use App\Models\Wishlist;
use App\Models\Engagement;
use App\Models\User;
use App\Support\EngageableType;
use App\Services\Order\OrderTrackingDisplayBuilder;
use App\Services\Order\OrderTrackingPipeline;
use App\Services\ProductMediaStorage;
use App\Services\ImageUrlService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class UserProfileController extends Controller
{
    /** @var list<string> */
    private const PRODUCT_CATEGORY_EAGER = ['category.parent'];
    /**
     * Authenticated user profile with paginated data.
     *
     * Query params:
     * - category: products | orders | wishlist (default: products)
     * - page, per_page: pagination
     * - include_inactive: 1 to include inactive products (default: only active)
     */
    public function show(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            $request->validate([
                'category' => 'sometimes|string|in:designs,collections,wishlist,feed',
                'page' => 'sometimes|integer|min:1',
                'per_page' => 'sometimes|integer|min:1|max:100',
                'include_inactive' => 'sometimes|boolean',
            ]);

            $category = $request->input('category', 'designs');
            $perPage = min(100, max(1, (int) $request->input('per_page', 12)));
            $page = (int) $request->input('page', 1);
            $includeInactive = filter_var($request->input('include_inactive', false), FILTER_VALIDATE_BOOLEAN);

            $imageUrlService = new ImageUrlService();

            // Return data based on category
            return match ($category) {
                'collections' => $this->getOrdersData($request, $user, $imageUrlService, $perPage, $page),
                'wishlist' => $this->getWishlistData($request, $user, $imageUrlService, $perPage, $page),
                'feed' => $this->getFeedData($user, $imageUrlService, $perPage, $page, true),
                default => $this->getProductsData($request, $user, $imageUrlService, $perPage, $page, $includeInactive, true, true),
            };
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('User profile API error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to load profile',
            ], 500);
        }
    }

    /**
     * Get orders data for authenticated user profile.
     */
    private function getOrdersData(Request $request, $user, ImageUrlService $imageUrlService, int $perPage, int $page): JsonResponse
    {
        $orders = Order::where('user_id', $user->id)
            ->with($this->orderItemsWithProduct())
            ->latest('created_at')
            ->whereHas('items.stages', function ($query) {
                $query->where('stage', 'delivered')
                ->whereNotNull('completed_at'); // Only completed orders
            })
            ->paginate($perPage, ['*'], 'page', $page);

            $userLikedProductIds = Engagement::likedIdsForUser($user->id, EngageableType::PRODUCT);
            $userRatings = Engagement::ratingsMapForUser($user->id, EngageableType::PRODUCT);
            $userRatedProductIds = array_keys($userRatings);

            $itemsData = $orders->flatMap(function ($order) use ($imageUrlService, $userLikedProductIds, $userRatings, $userRatedProductIds) {
                return $order->items->map(function ($item) use ($order, $imageUrlService, $userLikedProductIds, $userRatings, $userRatedProductIds) {
                    return $this->mapCollectionOrderItem(
                        $item,
                        $order,
                        $imageUrlService,
                        $userLikedProductIds,
                        $userRatings,
                        $userRatedProductIds,
                    );
                });
            });

        $ordersCount = Order::where('user_id', $user->id)->count();

        return response()->json([
            'success' => true,
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'username' => $user->username,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'dob' => $user->dob ? $user->dob->format('Y-m-d') : null,
                    'school' => $user->school,
                    'location' => $user->location,
                    'pronounce' => $user->pronounce,
                    'avatar' => $user->avatar ? $imageUrlService->getImageUrl($user->avatar) : null,
                    'banner' => $user->banner ? $imageUrlService->getImageUrl($user->banner) : null,
                    'bio' => $user->bio,
                    'intro_video' => $user->intro_video ? $imageUrlService->getImageUrl($user->intro_video) : null,
                    'social_links' => $user->social_links,
                    'active' => (bool) $user->active,
                    'email_verified_at' => $user->email_verified_at,
                    'has_google' => !empty($user->google_id),
                    'has_facebook' => !empty($user->facebook_id),
                    'is_onboarded' => (bool) $user->is_onboarded,
                    'onboarding_completed_at' => $user->onboarding_completed_at,
                    'created_at' => $user->created_at,
                ],
                'category' => 'collections',
                'orders_count' => $ordersCount,
                'orders' => $itemsData,
                'pagination' => [
                    'current_page' => $orders->currentPage(),
                    'last_page' => $orders->lastPage(),
                    'per_page' => $orders->perPage(),
                    'total' => $orders->total(),
                    'from' => $orders->firstItem(),
                    'to' => $orders->lastItem(),
                ],
            ],
        ]);
    }

    /**
     * Get wishlist data for authenticated user profile.
     */
    private function getWishlistData(Request $request, $user, ImageUrlService $imageUrlService, int $perPage, int $page): JsonResponse
    {
        $wishlists = Wishlist::where('user_id', $user->id)
                        ->with(['product' =>function ($q) {
                $q->withEngagementStats()->with(self::PRODUCT_CATEGORY_EAGER);
            }])
            ->latest('created_at')
            ->whereHas('product', function ($q) {
                $q->where('is_community_uploaded', 1);
            })
            ->paginate($perPage, ['*'], 'page', $page);
            
            $userLikedProductIds = [];
            $userRatings = [];
            $userRatedProductIds = [];

           
            $userLikedProductIds = Engagement::likedIdsForUser($user->id, EngageableType::PRODUCT);
            $userRatings = Engagement::ratingsMapForUser($user->id, EngageableType::PRODUCT);
            $userRatedProductIds = array_keys($userRatings);

            $cartsData = $wishlists->map(function ($wishlist) use ($imageUrlService,$userLikedProductIds, $userRatedProductIds, $userRatings) {
                $product = $wishlist->product;

                $metaData = $product ? json_decode($product->meta_data, true) ?? [] : [];
                $media = $product
                    ? $this->productMediaForApi($product, $imageUrlService)
                    : ['image' => null, 'images' => []];

            return [
                'id' => $wishlist->id,
                'product_id' => $wishlist->product_id,
                'name' => $product?->name ?? 'Deleted Product',
                'image' => $media['image'],
                'images' => $media['images'],
                'meta_data' => $wishlist->product_options,
                'amount' => (float) $wishlist->amount,
                'likes_count' => $product->getLikesCount(),
                'comments_count' => $product->getCommentsCount(),
                'ratings_count' => $product->getRatingsCount(),
                'average_rating' => $product->getAverageRating(),
                'is_liked' => in_array($product->id, $userLikedProductIds),
                'is_rated' => in_array($product->id, $userRatedProductIds),
                'user_rating' => $userRatings[$product->id] ?? null,
                'created_at' => $wishlist->created_at->format('Y-m-d H:i:s'),
            ];
        });

        $wishlistCount = Wishlist::where('user_id', $user->id)->count();

        return response()->json([
            'success' => true,
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'username' => $user->username,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'dob' => $user->dob ? $user->dob->format('Y-m-d') : null,
                    'school' => $user->school,
                    'location' => $user->location,
                    'pronounce' => $user->pronounce,
                    'avatar' => $user->avatar ? $imageUrlService->getImageUrl($user->avatar) : null,
                    'banner' => $user->banner ? $imageUrlService->getImageUrl($user->banner) : null,
                    'bio' => $user->bio,
                    'intro_video' => $user->intro_video ? $imageUrlService->getImageUrl($user->intro_video) : null,
                    'social_links' => $user->social_links,
                    'active' => (bool) $user->active,
                    'email_verified_at' => $user->email_verified_at,
                    'has_google' => !empty($user->google_id),
                    'has_facebook' => !empty($user->facebook_id),
                    'is_onboarded' => (bool) $user->is_onboarded,
                    'onboarding_completed_at' => $user->onboarding_completed_at,
                    'created_at' => $user->created_at,
                ],
                'category' => 'wishlist',
                'wishlist_count' => $wishlistCount,
                'wishlist' => $cartsData,
                'pagination' => [
                    'current_page' => $wishlists->currentPage(),
                    'last_page' => $wishlists->lastPage(),
                    'per_page' => $wishlists->perPage(),
                    'total' => $wishlists->total(),
                    'from' => $wishlists->firstItem(),
                    'to' => $wishlists->lastItem(),
                ],
            ],
        ]);
    }

    /**
     * Get products data for authenticated user profile.
     */
    private function getProductsData(Request $request, $profileUser, ImageUrlService $imageUrlService, int $perPage, int $page, bool $includeInactive, bool $isAuthenticated, bool $includePrivateFields = false): JsonResponse
    {

        $user=$request->user();
        $productsQuery = Product::where('user_id', $profileUser->id)
            ->where('is_community_uploaded', true)
            ->with([...self::PRODUCT_CATEGORY_EAGER, 'post.mediaItems'])
            ->withEngagementStats();

        if (!$includeInactive) {
            $productsQuery->where('is_active', true);
        }

        $products = $productsQuery->latest('created_at')
            ->paginate($perPage, ['*'], 'page', $page);

        $userLikedProductIds = [];
        $userRatings = [];
        $userRatedProductIds = [];

        if ($isAuthenticated) {
            $userLikedProductIds = Engagement::likedIdsForUser($user->id, EngageableType::PRODUCT);
            $userRatings = Engagement::ratingsMapForUser($user->id, EngageableType::PRODUCT);
            $userRatedProductIds = array_keys($userRatings);
        }

        $productsData = $products->map(function ($product) use ($imageUrlService, $userLikedProductIds, $userRatedProductIds, $userRatings) {
            $metaData = json_decode($product->meta_data, true) ?? [];
            $description = $metaData['description'] ?? '';
            $metaForApi = Product::metaDataForApiResponse($metaData);
            $media = $this->productMediaForApi($product, $imageUrlService);
            $story = $product->storyFieldsForApi();

            return [
                'id' => $product->id,
                'name' => $product->name ?? 'Untitled',
                'description' => $description,
                'image' => $media['image'],
                'images' => $media['images'],
                'price' => $product->isCustomListing()
                    ? (float) ($product->price ?? 0)
                    : $product->getDisplayPrice(),
                'meta_data' => $metaForApi,
                'product_story' => $story['product_story'],
                'content_type' => $story['content_type'] ?? null,
                'content_type_label' => $story['content_type_label'] ?? null,
                'content_media' => $story['content_media'],
                'content_media_entries' => $story['content_media_entries'],
                'details' => $description,
                'is_active' => (bool) $product->is_active,
                'is_community_uploaded' => (bool) $product->is_community_uploaded,
                'product_category' => $product->resolvedRootCategorySlug(),
                'product_type_label' => $product->resolvedProductTypeLabel(),
                'is_custom_listing' => $product->isCustomListing(),
                ...$product->fabricationTypeForApi(),
                'product_type' => Product::productTypeForApi($product->category),
                'category' => Product::categoryForApi($product->category),
                'likes_count' => $product->getLikesCount(),
                'comments_count' => $product->getCommentsCount(),
                'ratings_count' => $product->getRatingsCount(),
                'average_rating' => $product->getAverageRating(),
                'is_liked' => in_array($product->id, $userLikedProductIds),
                'is_rated' => in_array($product->id, $userRatedProductIds),
                'user_rating' => $userRatings[$product->id] ?? null,
                'created_at' => $product->created_at->format('Y-m-d H:i:s'),
            ];
        });

        $countsBase = Product::where('user_id', $profileUser->id);
        if (!$includeInactive) {
            $countsBase->where('is_active', true);
        }

        $productCountsTotal = (clone $countsBase)->count();
        $productCountsCommunity = (clone $countsBase)->where('is_community_uploaded', true)->count();
        $productCountsNonCommunity = (clone $countsBase)->where('is_community_uploaded', false)->count();

        $userData = [
            'id' => $profileUser->id,
            'name' => $profileUser->name,
            'username' => $profileUser->username,
            'location' => $profileUser->location,
            'pronounce' => $profileUser->pronounce,
            'avatar' => $profileUser->avatar ? $imageUrlService->getImageUrl($profileUser->avatar) : null,
            'banner' => $profileUser->banner ? $imageUrlService->getImageUrl($profileUser->banner) : null,
            'bio' => $profileUser->bio,
            'intro_video' => $profileUser->intro_video ? $imageUrlService->getImageUrl($profileUser->intro_video) : null,
            'social_links' => $profileUser->social_links,
            'active' => (bool) $profileUser->active,
            'created_at' => $profileUser->created_at,
        ];

        if ($includePrivateFields) {
            $userData += [
                'email' => $profileUser->email,
                'phone' => $profileUser->phone,
                'dob' => $profileUser->dob ? $profileUser->dob->format('Y-m-d') : null,
                'school' => $profileUser->school,
                'email_verified_at' => $profileUser->email_verified_at,
                'has_google' => !empty($profileUser->google_id),
                'has_facebook' => !empty($profileUser->facebook_id),
                'is_onboarded' => (bool) $profileUser->is_onboarded,
                'onboarding_completed_at' => $profileUser->onboarding_completed_at,
            ];
        }

        return response()->json([
            'success' => true,
            'data' => [
                'user' => $userData,
                'category' => 'designs',
                'product_counts' => [
                    'total' => $productCountsTotal,
                    'community' => $productCountsCommunity,
                    'non_community' => $productCountsNonCommunity,
                ],
                'products' => $productsData,
                'pagination' => [
                    'current_page' => $products->currentPage(),
                    'last_page' => $products->lastPage(),
                    'per_page' => $products->perPage(),
                    'total' => $products->total(),
                    'from' => $products->firstItem(),
                    'to' => $products->lastItem(),
                ],
            ],
        ]);
    }

    /**
     * Public user profile by username (no auth).
     *
     * Route: GET /api/v1/user/profile/{username}
     *
     * Query params:
     * - category: products | orders | wishlist (default: products)
     * - page, per_page: pagination
     * - include_inactive: 1 to include inactive products (default: only active)
     *
     * Notes:
     * - Only community products are returned for public profiles.
     * - Sensitive user fields (email/phone/dob) are not returned.
     * - Orders and wishlist require authentication, returns empty for public access.
     */
    public function publicShow(Request $request, string $username): JsonResponse
    {
        try {
            $request->validate([
                'category' => 'sometimes|string|in:designs,collections,wishlist,feed',
                'page' => 'sometimes|integer|min:1',
                'per_page' => 'sometimes|integer|min:1|max:100',
                'include_inactive' => 'sometimes|boolean',
            ]);

            $category = $request->input('category', 'designs');
            $perPage = min(100, max(1, (int) $request->input('per_page', 12)));
            $page = (int) $request->input('page', 1);
            $includeInactive = filter_var($request->input('include_inactive', false), FILTER_VALIDATE_BOOLEAN);

            $profileUser = User::query()
                ->where('username', $username)
                ->first();

            if (!$profileUser) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found',
                ], 404);
            }

            $imageUrlService = new ImageUrlService();
            $user = $request->user();
            $isAuthenticated= isset($user) ;
            $isOwner = $isAuthenticated && (int) $user->id === (int) $profileUser->id;
            $includeInactive = $includeInactive && $isOwner;

            // Return data based on category
            return match ($category) {
                'collections' => $this->getPublicOrdersData($request, $profileUser, $imageUrlService, $perPage, $page, $isAuthenticated),
                'wishlist' => $this->getPublicWishlistData($request, $profileUser, $imageUrlService, $perPage, $page, $isAuthenticated),
                'feed' => $this->getFeedData($profileUser, $imageUrlService, $perPage, $page, false),
                default => $this->getProductsData($request, $profileUser, $imageUrlService, $perPage, $page, $includeInactive, $isAuthenticated, $isOwner),
            };
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Public user profile API error: ' . $e->getMessage(), [
                'username' => $username,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to load profile',
            ], 500);
        }
    }

    /**
     * Get orders data for public user profile (using username).
     */
    private function getPublicOrdersData(Request $request, $profileUser, ImageUrlService $imageUrlService, int $perPage, int $page,$isAuthenticated): JsonResponse
    {
        $user=$request->user();
        // Fetch orders data for public user using their unique username
        $orders = Order::where('user_id', $profileUser->id)
            ->with($this->orderItemsWithProduct())
            ->latest('created_at')
            ->whereHas('items.stages', function ($query) {
                $query->where('stage', 'delivered')
                ->whereNotNull('completed_at'); // Only completed orders
            })
            ->paginate($perPage, ['*'], 'page', $page);
            $userLikedProductIds = [];
            $userRatings = [];
            $userRatedProductIds = [];

        if($isAuthenticated){
            $userLikedProductIds = Engagement::likedIdsForUser($user->id, EngageableType::PRODUCT);
            $userRatings = Engagement::ratingsMapForUser($user->id, EngageableType::PRODUCT);
            $userRatedProductIds = array_keys($userRatings);
        }
        $itemsData = $orders->flatMap(function ($order) use ($imageUrlService, $userLikedProductIds, $userRatedProductIds, $userRatings) {
            return $order->items->map(function ($item) use ($order, $imageUrlService, $userLikedProductIds, $userRatedProductIds, $userRatings) {
                return $this->mapCollectionOrderItem(
                    $item,
                    $order,
                    $imageUrlService,
                    $userLikedProductIds,
                    $userRatings,
                    $userRatedProductIds,
                );
            });
        });

        $ordersCount = $orders->count();

        return response()->json([
            'success' => true,
            'data' => [
                'user' => [
                    'id' => $profileUser->id,
                    'name' => $profileUser->name,
                    'username' => $profileUser->username,
                    'avatar' => $profileUser->avatar ? $imageUrlService->getImageUrl($profileUser->avatar) : null,
                    'banner' => $profileUser->banner ? $imageUrlService->getImageUrl($profileUser->banner) : null,
                    'bio' => $profileUser->bio,
                    'location' => $profileUser->location,
                    'pronounce' => $profileUser->pronounce,
                    'intro_video' => $profileUser->intro_video ? $imageUrlService->getImageUrl($profileUser->intro_video) : null,
                    'social_links' => $profileUser->social_links,
                    'active' => (bool) $profileUser->active,
                    'created_at' => $profileUser->created_at,
                ],
                'category' => 'collections',
                'orders_count' => $ordersCount,
                'orders' => $itemsData,
                'pagination' => [
                    'current_page' => $orders->currentPage(),
                    'last_page' => $orders->lastPage(),
                    'per_page' => $orders->perPage(),
                    'total' => $orders->total(),
                    'from' => $orders->firstItem(),
                    'to' => $orders->lastItem(),
                ],
            ],
        ]);
    }

    /**
     * Get wishlist data for public user profile (using username).
     */
    private function getPublicWishlistData(Request $request, $profileUser, ImageUrlService $imageUrlService, int $perPage, int $page, $isAuthenticated): JsonResponse
    {
        $user=$request->user();
        $wishlists = Wishlist::where('user_id', $profileUser->id)
                        ->with(['product' =>function ($q) {
                $q->withEngagementStats()->with(self::PRODUCT_CATEGORY_EAGER);
            }])
            ->latest('created_at')
            ->whereHas('product', function ($q) {
                $q->where('is_community_uploaded', 1);
            })
            ->paginate($perPage, ['*'], 'page', $page);
            
            $userLikedProductIds = [];
            $userRatings = [];
            $userRatedProductIds = [];

           if($isAuthenticated){
            $userLikedProductIds = Engagement::likedIdsForUser($user->id, EngageableType::PRODUCT);
            $userRatings = Engagement::ratingsMapForUser($user->id, EngageableType::PRODUCT);
            $userRatedProductIds = array_keys($userRatings);
        }
            $cartsData = $wishlists->map(function ($wishlist) use ($imageUrlService,$userLikedProductIds,$userRatings,$userRatedProductIds) {
                $product = $wishlist->product;
                $media = $product
                    ? $this->productMediaForApi($product, $imageUrlService)
                    : ['image' => null, 'images' => []];

                return [
                    'id' => $wishlist->id,
                    'product_id' => $wishlist->product_id,
                    'name' => $product?->name ?? 'Deleted Product',
                    'image' => $media['image'],
                    'images' => $media['images'],
                    'meta_data' => $wishlist->product_options,
                    'amount' => (float) $wishlist->amount,
                    'likes_count' => $product->getLikesCount(),
                    'comments_count' => $product->getCommentsCount(),
                    'ratings_count' => $product->getRatingsCount(),
                    'average_rating' => $product->getAverageRating(),
                    'is_liked' => in_array($product->id, $userLikedProductIds),
                    'is_rated' => in_array($product->id, $userRatedProductIds),
                    'user_rating' => $userRatings[$product->id] ?? null,
                    'created_at' => $wishlist->created_at->format('Y-m-d H:i:s'),
                ];
        });

        $wishlistCount = Wishlist::where('user_id', $profileUser->id)->count();

        return response()->json([
            'success' => true,
            'data' => [
                'user' => [
                    'id' => $profileUser->id,
                    'name' => $profileUser->name,
                    'username' => $profileUser->username,
                    'avatar' => $profileUser->avatar ? $imageUrlService->getImageUrl($profileUser->avatar) : null,
                    'banner' => $profileUser->banner ? $imageUrlService->getImageUrl($profileUser->banner) : null,
                    'bio' => $profileUser->bio,
                    'location' => $profileUser->location,
                    'pronounce' => $profileUser->pronounce,
                    'intro_video' => $profileUser->intro_video ? $imageUrlService->getImageUrl($profileUser->intro_video) : null,
                    'social_links' => $profileUser->social_links,
                    'active' => (bool) $profileUser->active,
                    'created_at' => $profileUser->created_at,
                ],
                'category' => 'wishlist',
                'wishlist_count' => $wishlistCount,
                'wishlist' => $cartsData,
                'pagination' => [
                    'current_page' => $wishlists->currentPage(),
                    'last_page' => $wishlists->lastPage(),
                    'per_page' => $wishlists->perPage(),
                    'total' => $wishlists->total(),
                    'from' => $wishlists->firstItem(),
                    'to' => $wishlists->lastItem(),
                ],
            ],
        ]);
    }

    /**
     * Paginated feed posts for a profile (public: published only).
     */
    private function getFeedData(
        User $profileUser,
        ImageUrlService $imageUrlService,
        int $perPage,
        int $page,
        bool $includePrivateFields,
    ): JsonResponse {
        $posts = Post::query()
            ->where('user_id', $profileUser->id)
            ->when(
                $includePrivateFields,
                fn ($q) => $q->where('is_active', true)->where(function ($inner) {
                    $inner->where('is_published', true)
                        ->orWhere(fn ($draft) => $draft
                            ->where('is_published', false)
                            ->where('source', Post::SOURCE_STANDALONE));
                }),
                fn ($q) => $q->forFeed(),
            )
            ->with(['mediaItems', 'product' => fn ($q) => $q->with(self::PRODUCT_CATEGORY_EAGER)->with('mediaItems')])
            ->withEngagementStats()
            ->latest('created_at')
            ->paginate($perPage, ['*'], 'page', $page);

        $viewer = auth('sanctum')->user();
        $userLikedPostIds = $viewer
            ? Engagement::likedIdsForUser($viewer->id, EngageableType::POST)
            : [];
        $userPostRatings = $viewer
            ? Engagement::ratingsMapForUser($viewer->id, EngageableType::POST)
            : [];

        $postsData = $posts->getCollection()
            ->map(fn (Post $post) => $this->postForProfileApi(
                $post,
                $imageUrlService,
                $viewer?->id,
                $userLikedPostIds,
                $userPostRatings,
            ))
            ->values();

        $userPayload = $includePrivateFields
            ? [
                'id' => $profileUser->id,
                'name' => $profileUser->name,
                'username' => $profileUser->username,
                'email' => $profileUser->email,
                'phone' => $profileUser->phone,
                'dob' => $profileUser->dob ? $profileUser->dob->format('Y-m-d') : null,
                'school' => $profileUser->school,
                'location' => $profileUser->location,
                'pronounce' => $profileUser->pronounce,
                'avatar' => $profileUser->avatar ? $imageUrlService->getImageUrl($profileUser->avatar) : null,
                'banner' => $profileUser->banner ? $imageUrlService->getImageUrl($profileUser->banner) : null,
                'bio' => $profileUser->bio,
                'location' => $profileUser->location,
                'pronounce' => $profileUser->pronounce,
                'intro_video' => $profileUser->intro_video ? $imageUrlService->getImageUrl($profileUser->intro_video) : null,
                'social_links' => $profileUser->social_links,
                'active' => (bool) $profileUser->active,
                'email_verified_at' => $profileUser->email_verified_at,
                'has_google' => ! empty($profileUser->google_id),
                'has_facebook' => ! empty($profileUser->facebook_id),
                'is_onboarded' => (bool) $profileUser->is_onboarded,
                'onboarding_completed_at' => $profileUser->onboarding_completed_at,
                'created_at' => $profileUser->created_at,
            ]
            : [
                'id' => $profileUser->id,
                'name' => $profileUser->name,
                'username' => $profileUser->username,
                'avatar' => $profileUser->avatar ? $imageUrlService->getImageUrl($profileUser->avatar) : null,
                'banner' => $profileUser->banner ? $imageUrlService->getImageUrl($profileUser->banner) : null,
                'bio' => $profileUser->bio,
                'location' => $profileUser->location,
                'pronounce' => $profileUser->pronounce,
                'intro_video' => $profileUser->intro_video ? $imageUrlService->getImageUrl($profileUser->intro_video) : null,
                'social_links' => $profileUser->social_links,
                'active' => (bool) $profileUser->active,
                'created_at' => $profileUser->created_at,
            ];

        return response()->json([
            'success' => true,
            'data' => [
                'user' => $userPayload,
                'category' => 'feed',
                'posts_count' => Post::query()->forFeed()->where('user_id', $profileUser->id)->count(),
                'posts' => $postsData,
                'pagination' => [
                    'current_page' => $posts->currentPage(),
                    'last_page' => $posts->lastPage(),
                    'per_page' => $posts->perPage(),
                    'total' => $posts->total(),
                    'from' => $posts->firstItem(),
                    'to' => $posts->lastItem(),
                ],
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function postForProfileApi(
        Post $post,
        ImageUrlService $imageUrlService,
        ?int $viewerUserId = null,
        array $userLikedPostIds = [],
        array $userPostRatings = [],
    ): array {
        $post->loadMissing(['mediaItems', 'product.mediaItems', 'product.category.parent']);
        $entries = ProductMediaStorage::entriesForApi(
            $post->getLegacyMediaMap(\App\Models\Media::COLLECTION_CONTENT)
        );

        $thumbnail = $entries[0]['url'] ?? null;
        if ($thumbnail === null && $post->product) {
            $thumbnail = $imageUrlService->getProductImageUrl($post->product);
        }
        if ($thumbnail === null) {
            $thumbnail = env('ASSET_URL', url('/')).'/assets/images/no-image.jpeg';
        }

        $product = $post->product;

        return [
            'id' => $post->id,
            'post_id' => $post->id,
            'source' => $post->source,
            'product_id' => $post->product_id,
            'title' => $post->title,
            'name' => $post->title ?: ($product?->name ?? 'Post'),
            'caption' => $post->caption,
            'product_story' => $post->caption,
            'content_type' => $post->content_type,
            'content_media' => array_column($entries, 'url'),
            'content_media_entries' => $entries,
            'image' => $thumbnail,
            'product' => $product ? [
                'id' => $product->id,
                'name' => $product->name,
                'image' => $imageUrlService->getProductImageUrl($product),
                'product_category' => $product->resolvedRootCategorySlug(),
                'product_type_label' => $product->resolvedProductTypeLabel(),
                'is_custom_listing' => $product->isCustomListing(),
                ...$product->fabricationTypeForApi(),
                'product_type' => Product::productTypeForApi($product->category),
                'category' => Product::categoryForApi($product->category),
            ] : null,
            'likes_count' => $post->getLikesCount(),
            'comments_count' => $post->getCommentsCount(),
            'ratings_count' => $post->getRatingsCount(),
            'average_rating' => $post->getAverageRating(),
            'is_liked' => in_array($post->id, $userLikedPostIds, true),
            'is_rated' => array_key_exists($post->id, $userPostRatings),
            'user_rating' => $userPostRatings[$post->id] ?? null,
            'is_draft' => ! $post->is_published,
            'created_at' => $post->created_at?->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * Eager-load order products, including catalog pieces that are not community uploads.
     *
     * @return array<string, \Closure>
     */
    private function orderItemsWithProduct(): array
    {
        return [
            'items.stages',
            'items.submissions',
            'items.product' => function ($query) {
                $query->withEngagementStats()
                    ->with([...self::PRODUCT_CATEGORY_EAGER, 'user']);
            },
        ];
    }

    /**
     * @param  list<int>  $userLikedProductIds
     * @param  array<int, mixed>  $userRatings
     * @param  list<int>  $userRatedProductIds
     * @return array<string, mixed>
     */
    private function mapCollectionOrderItem(
        $item,
        $order,
        ImageUrlService $imageUrlService,
        array $userLikedProductIds,
        array $userRatings,
        array $userRatedProductIds,
    ): array {
        $product = $item->product;
        $media = $product
            ? $this->productMediaForApi($product, $imageUrlService)
            : ['image' => null, 'images' => []];

        return [
            'id' => $item->id,
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'product_id' => $item->product_id,
            'name' => $product?->name ?? 'Deleted Product',
            'images' => $media['images'],
            'amount' => $item->amount,
            'designer_name' => $product?->user?->name,
            'image' => $media['image'],
            'likes_count' => $product ? $product->getLikesCount() : 0,
            'comments_count' => $product ? $product->getCommentsCount() : 0,
            'ratings_count' => $product ? $product->getRatingsCount() : 0,
            'average_rating' => $product ? $product->getAverageRating() : 0,
            'is_liked' => $product ? in_array($product->id, $userLikedProductIds, true) : false,
            'is_rated' => $product ? in_array($product->id, $userRatedProductIds, true) : false,
            'user_rating' => $product ? ($userRatings[$product->id] ?? null) : null,
            'meta_data' => $item->order_info,
            'stages' => $this->collectionProgress($item),
            'created_at' => $item->created_at?->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * Public salon timeline. Read-only: does not seed or rewrite tracking rows.
     *
     * @return list<array<string, mixed>>
     */
    private function collectionProgress($item): array
    {
        try {
            $item->loadMissing(['stages', 'submissions', 'product']);
            $pipeline = OrderTrackingPipeline::forOrderItem($item);

            return (new OrderTrackingDisplayBuilder)->buildCustomerProgress($item, $pipeline);
        } catch (\Throwable $e) {
            Log::warning('Profile collection progress skipped: '.$e->getMessage(), [
                'order_item_id' => $item->id ?? null,
            ]);

            return [];
        }
    }

    /**
     * Resolve primary + gallery URLs for legacy string paths and structured media entries.
     *
     * @return array{image: string, images: list<string>}
     */
    private function productMediaForApi(Product $product, ImageUrlService $imageUrlService): array
    {
        return [
            'image' => $imageUrlService->getProductImageUrl($product),
            'images' => array_values($imageUrlService->getProductImageUrls($product)),
        ];
    }
}
