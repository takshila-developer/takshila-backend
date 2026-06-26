<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductEngagement;
use App\Models\User;
use App\Services\ImageUrlService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class UserProfileController extends Controller
{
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
                'category' => 'sometimes|string|in:designs,collections,wishlist',
                'page' => 'sometimes|integer|min:1',
                'per_page' => 'sometimes|integer|min:1|max:100',
                'include_inactive' => 'sometimes|boolean',
            ]);

            $category = $request->input('category', 'designs');
            $perPage = (int) $request->input('per_page', 12);
            $page = (int) $request->input('page', 1);
            $includeInactive = filter_var($request->input('include_inactive', false), FILTER_VALIDATE_BOOLEAN);

            $imageUrlService = new ImageUrlService();

            // Return data based on category
            return match ($category) {
                'collections' =>  $this->getOrdersData($request, $user, $imageUrlService, $perPage, $page),
                'wishlist' =>  $this->getWishlistData($request, $user, $imageUrlService, $perPage, $page),
                default =>  $this->getProductsData($request, $user, $imageUrlService, $perPage, $page, $includeInactive, true),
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
            ->with(['items.product', 'items.product.productType'])
            ->latest('created_at')
            ->whereHas('items.stages', function ($query) {
                $query->where('stage', 'delivered')
                ->whereNotNull('completed_at'); // Only completed orders
            })
            ->paginate($perPage, ['*'], 'page', $page);

            $userLikedProductIds = [];
            $userRatings = [];
            $userRatedProductIds = [];

           
            $userLikedProductIds = ProductEngagement::where('user_id', $user->id)
                    ->where('type', 'like')
                    ->pluck('product_id')
                    ->toArray();
            $userRatings = ProductEngagement::where('user_id', $user->id)
                    ->where('type', 'rating')
                    ->pluck('rating', 'product_id')
                    ->toArray();
            $userRatedProductIds = array_keys($userRatings);

            $itemsData = $orders->flatMap(function ($order) use ($imageUrlService,$userLikedProductIds,$userRatings,$userRatedProductIds) {
                return $order->items->map(function ($item) use ($order, $imageUrlService,$userLikedProductIds,$userRatings,$userRatedProductIds) {
                    // $product = $item->product->withEngagementStats();
                    $product = Product::withEngagementStats()
                        ->where('is_community_uploaded', true)
                        ->with('productType')
                        ->findOrFail($item->product_id);
                    $images = json_decode($product->images, true) ?? [];

                    return [
                        'id' => $item->id,
                        'order_id' => $order->id,
                        'order_number' => $order->order_number,
                        'product_id' => $item->product_id,
                        'name' => $product?->name ?? 'Deleted Product',
                        'images' => collect($images)->map(function ($img) use ($imageUrlService) {
                                            return $imageUrlService->getImageUrl($img);
                                        })->values()->all(),
                        'image' => $product
                            ? $imageUrlService->getImageUrl($images['image_1'] ?? 'default.jpg')
                            : null,
                        'likes_count' => $product->getLikesCount(),
                        'comments_count' => $product->getCommentsCount(),
                        'ratings_count' => $product->getRatingsCount(),
                        'average_rating' => $product->getAverageRating(),
                        'is_liked' => in_array($product->id, $userLikedProductIds),
                        'is_rated' => in_array($product->id, $userRatedProductIds),
                        'user_rating' => $userRatings[$product->id] ?? null,
                        'meta_data' => $item->order_info,
                        'created_at' => $item->created_at->format('Y-m-d H:i:s'),
                    ];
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
     * Get wishlist (carts) data for authenticated user profile.
     */
    private function getWishlistData(Request $request, $user, ImageUrlService $imageUrlService, int $perPage, int $page): JsonResponse
    {
        $carts = Cart::where('user_id', $user->id)
                        ->with(['product' =>function ($q) {
                $q->withEngagementStats()->with('productType');
            }])
            ->where('status', 'active') // Only active wishlist items
            ->latest('created_at')
            ->whereHas('product', function ($q) {
                $q->where('is_community_uploaded', 1);
            })
            ->paginate($perPage, ['*'], 'page', $page);
            
            $userLikedProductIds = [];
            $userRatings = [];
            $userRatedProductIds = [];

           
            $userLikedProductIds = ProductEngagement::where('user_id', $user->id)
                    ->where('type', 'like')
                    ->pluck('product_id')
                    ->toArray();
            $userRatings = ProductEngagement::where('user_id', $user->id)
                    ->where('type', 'rating')
                    ->pluck('rating', 'product_id')
                    ->toArray();
            $userRatedProductIds = array_keys($userRatings);

            $cartsData = $carts->map(function ($cart) use ($imageUrlService,$userLikedProductIds, $userRatedProductIds, $userRatings) {
                $product = $cart->product;

                $images = json_decode($product->images, true) ?? [];
                $metaData = $product ? json_decode($product->meta_data, true) ?? [] : [];
            
            return [
                'id' => $cart->id,
                'product_id' => $cart->product_id,
                'name' => $product?->name ?? 'Deleted Product',
                'image' => $product ? $imageUrlService->getImageUrl($images['image_1'] ?? 'default.jpg') : null,
                'images'=> collect($images)->map(function ($img) use ($imageUrlService) {
                    return $imageUrlService->getImageUrl($img);
                })->values()->all(),
                'meta_data' => $cart->product_options,
                'quantity' => $cart->quantity,
                'amount' => (float) $cart->amount,
                'status' => $cart->status,
                'coupon_code' => $cart->coupon_code,
                'currency' => $cart->currency,
                'likes_count' => $product->getLikesCount(),
                'comments_count' => $product->getCommentsCount(),
                'ratings_count' => $product->getRatingsCount(),
                'average_rating' => $product->getAverageRating(),
                'is_liked' => in_array($product->id, $userLikedProductIds),
                'is_rated' => in_array($product->id, $userRatedProductIds),
                'user_rating' => $userRatings[$product->id] ?? null,
                'is_gift' => (bool) $cart->is_gift,
                'notes' => $cart->notes,
                'created_at' => $cart->created_at->format('Y-m-d H:i:s'),
            ];
        });

        $wishlistCount = Cart::where('user_id', $user->id)->where('status','active')->count();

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
                    'current_page' => $carts->currentPage(),
                    'last_page' => $carts->lastPage(),
                    'per_page' => $carts->perPage(),
                    'total' => $carts->total(),
                    'from' => $carts->firstItem(),
                    'to' => $carts->lastItem(),
                ],
            ],
        ]);
    }

    /**
     * Get products data for authenticated user profile.
     */
    private function getProductsData(Request $request, $profileUser, ImageUrlService $imageUrlService, int $perPage, int $page, bool $includeInactive, bool $isAuthenticated): JsonResponse
    {

        $user=$request->user();
        $productsQuery = Product::where('user_id', $profileUser->id)
            ->where('is_community_uploaded', true)
            ->with('productType')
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
            $userLikedProductIds = ProductEngagement::where('user_id', $user->id)
                ->where('type', 'like')
                ->pluck('product_id')
                ->toArray();
            $userRatings = ProductEngagement::where('user_id', $user->id)
                ->where('type', 'rating')
                ->pluck('rating', 'product_id')
                ->toArray();
            $userRatedProductIds = array_keys($userRatings);
        }

        $productsData = $products->map(function ($product) use ($imageUrlService, $userLikedProductIds, $userRatedProductIds, $userRatings) {
            $metaData = json_decode($product->meta_data, true) ?? [];
            $images = json_decode($product->images, true) ?? [];
            $description = $metaData['description'] ?? '';
            $metaForApi = Product::metaDataForApiResponse($metaData);

            return [
                'id' => $product->id,
                'name' => $product->name ?? 'Untitled',
                'description' => $description,
                'image' => $imageUrlService->getImageUrl($images['image_1'] ?? 'default.jpg'),
                'images' => collect($images)->map(function ($img) use ($imageUrlService) {
                    return $imageUrlService->getImageUrl($img);
                })->values()->all(),
                'price' => $product->getDisplayPrice(),
                'meta_data' => $metaForApi,
                'details' => $description,
                'is_active' => (bool) $product->is_active,
                'is_community_uploaded' => (bool) $product->is_community_uploaded,
                'product_type' => Product::productTypeForApi($product->productType),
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
            'email' => $profileUser->email,
            'phone' => $profileUser->phone,
            'dob' => $profileUser->dob ? $profileUser->dob->format('Y-m-d') : null,
            'school' => $profileUser->school,
            'avatar' => $profileUser->avatar ? $imageUrlService->getImageUrl($profileUser->avatar) : null,
            'banner' => $profileUser->banner ? $imageUrlService->getImageUrl($profileUser->banner) : null,
            'bio' => $profileUser->bio,
            'intro_video' => $profileUser->intro_video ? $imageUrlService->getImageUrl($profileUser->intro_video) : null,
            'social_links' => $profileUser->social_links,
            'active' => (bool) $profileUser->active,
            'email_verified_at' => $profileUser->email_verified_at,
            'has_google' => !empty($profileUser->google_id),
            'has_facebook' => !empty($profileUser->facebook_id),
            'is_onboarded' => (bool) $profileUser->is_onboarded,
            'onboarding_completed_at' => $profileUser->onboarding_completed_at,
            'created_at' => $profileUser->created_at,
        ];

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
                'category' => 'sometimes|string|in:designs,collections,wishlist',
                'page' => 'sometimes|integer|min:1',
                'per_page' => 'sometimes|integer|min:1|max:100',
                'include_inactive' => 'sometimes|boolean',
            ]);

            $category = $request->input('category', 'designs');
            $perPage = (int) $request->input('per_page', 12);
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

            // Return data based on category
            return match ($category) {
                'collections' => $this->getPublicOrdersData($request, $profileUser, $imageUrlService, $perPage, $page,$isAuthenticated),
                'wishlist' => $this->getPublicWishlistData($request, $profileUser, $imageUrlService, $perPage, $page,$isAuthenticated),
                default => $this->getProductsData($request, $profileUser, $imageUrlService, $perPage, $page, $includeInactive, $isAuthenticated),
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
            ->with(['items.product', 'items.product.productType'])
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
            $userLikedProductIds = ProductEngagement::where('user_id', $user->id)
                    ->where('type', 'like')
                    ->pluck('product_id')
                    ->toArray();
            $userRatings = ProductEngagement::where('user_id', $user->id)
                    ->where('type', 'rating')
                    ->pluck('rating', 'product_id')
                    ->toArray();
            $userRatedProductIds = array_keys($userRatings);
        }
        $itemsData = $orders->flatMap(function ($order) use ($imageUrlService, $userLikedProductIds, $userRatedProductIds, $userRatings) {
            return $order->items->map(function ($item) use ($order, $imageUrlService, $userLikedProductIds, $userRatedProductIds, $userRatings) {
                $product = Product::withEngagementStats()
                        ->where('is_community_uploaded', true)
                        ->with('productType')
                        ->findOrFail($item->product_id);
                $images = json_decode($product->images, true) ?? [];

                return [
                    'id' => $item->id,
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'product_id' => $item->product_id,
                    'name' => $product?->name ?? 'Deleted Product',
                    'images' => collect($images)->map(function ($img) use ($imageUrlService) {
                                            return $imageUrlService->getImageUrl($img);
                                        })->values()->all(),
                    'image' => $product
                        ? $imageUrlService->getImageUrl($images['image_1'] ?? 'default.jpg')
                        : null,
                    'likes_count' => $product->getLikesCount(),
                    'comments_count' => $product->getCommentsCount(),
                    'ratings_count' => $product->getRatingsCount(),
                    'average_rating' => $product->getAverageRating(),
                    'is_liked' => in_array($product->id, $userLikedProductIds),
                    'is_rated' => in_array($product->id, $userRatedProductIds),
                    'user_rating' => $userRatings[$product->id] ?? null,
                    'meta_data' => $item->order_info,
                    'created_at' => $item->created_at->format('Y-m-d H:i:s'),
                ];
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
        $carts = Cart::where('user_id', $profileUser->id)
                        ->with(['product' =>function ($q) {
                $q->withEngagementStats()->with('productType');
            }])
            ->where('status', 'active') // Only active wishlist items
            ->latest('created_at')
            ->whereHas('product', function ($q) {
                $q->where('is_community_uploaded', 1);
            })
            ->paginate($perPage, ['*'], 'page', $page);
            
            $userLikedProductIds = [];
            $userRatings = [];
            $userRatedProductIds = [];

           if($isAuthenticated){
            $userLikedProductIds = ProductEngagement::where('user_id', $user->id)
                    ->where('type', 'like')
                    ->pluck('product_id')
                    ->toArray();
            $userRatings = ProductEngagement::where('user_id', $user->id)
                    ->where('type', 'rating')
                    ->pluck('rating', 'product_id')
                    ->toArray();
            $userRatedProductIds = array_keys($userRatings);
        }
            $cartsData = $carts->map(function ($cart) use ($imageUrlService,$userLikedProductIds,$userRatings,$userRatedProductIds) {
                $product = $cart->product;
                $images = json_decode($product->images, true) ?? [];

                return [
                    'id' => $cart->id,
                    'product_id' => $cart->product_id,
                    'name' => $product?->name ?? 'Deleted Product',
                    'image' => $product ? $imageUrlService->getImageUrl($images['image_1'] ?? 'default.jpg') : null,
                    'images' => collect($images)->map(function ($img) use ($imageUrlService) {
                        return $imageUrlService->getImageUrl($img);
                    })->values()->all(),
                    'meta_data' => $cart->product_options,
                    'quantity' => $cart->quantity,
                    'amount' => (float) $cart->amount,
                    'status' => $cart->status,
                    'coupon_code' => $cart->coupon_code,
                    'currency' => $cart->currency,
                    'likes_count' => $product->getLikesCount(),
                    'comments_count' => $product->getCommentsCount(),
                    'ratings_count' => $product->getRatingsCount(),
                    'average_rating' => $product->getAverageRating(),
                    'is_liked' => in_array($product->id, $userLikedProductIds),
                    'is_rated' => in_array($product->id, $userRatedProductIds),
                    'user_rating' => $userRatings[$product->id] ?? null,
                    'is_gift' => (bool) $cart->is_gift,
                    'notes' => $cart->notes,
                    'created_at' => $cart->created_at->format('Y-m-d H:i:s'),
                ];
        });

        $wishlistCount = Cart::where('user_id', $profileUser->id)->where('status','active')->count();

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
                    'intro_video' => $profileUser->intro_video ? $imageUrlService->getImageUrl($profileUser->intro_video) : null,
                    'social_links' => $profileUser->social_links,
                    'active' => (bool) $profileUser->active,
                    'created_at' => $profileUser->created_at,
                ],
                'category' => 'wishlist',
                'wishlist_count' => $wishlistCount,
                'wishlist' => $cartsData,
                'pagination' => [
                    'current_page' => $carts->currentPage(),
                    'last_page' => $carts->lastPage(),
                    'per_page' => $carts->perPage(),
                    'total' => $carts->total(),
                    'from' => $carts->firstItem(),
                    'to' => $carts->lastItem(),
                ],
            ],
        ]);
    }
}
