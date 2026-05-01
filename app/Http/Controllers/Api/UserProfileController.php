<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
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
     * Authenticated user profile with paginated products.
     *
     * Query params:
     * - products_filter: all | community | non_community
     * - page, per_page: pagination
     * - include_inactive: 1 to include inactive products (default: only active)
     */
    public function show(Request $request): JsonResponse
    {
        try {
            $user = $request->user();

            $request->validate([
                'products_filter' => 'sometimes|string|in:all,community,non_community',
                'page' => 'sometimes|integer|min:1',
                'per_page' => 'sometimes|integer|min:1|max:100',
                'include_inactive' => 'sometimes|boolean',
            ]);

            $filter = $request->input('products_filter', 'all');

            $perPage = (int) $request->input('per_page', 12);
            $page = (int) $request->input('page', 1);
            $includeInactive = filter_var($request->input('include_inactive', false), FILTER_VALIDATE_BOOLEAN);

            $productsQuery = Product::where('user_id', $user->id)
                ->with('productType')
                ->withEngagementStats();

            if (!$includeInactive) {
                $productsQuery->where('is_active', true);
            }

            if ($filter === 'community') {
                $productsQuery->where('is_community_uploaded', true);
            } elseif ($filter === 'non_community') {
                $productsQuery->where('is_community_uploaded', false);
            }

            $products = $productsQuery->latest('created_at')
                ->paginate($perPage, ['*'], 'page', $page);

            $imageUrlService = new ImageUrlService();

            $userLikedProductIds = ProductEngagement::where('user_id', $user->id)
                ->where('type', 'like')
                ->pluck('product_id')
                ->toArray();
            $userRatings = ProductEngagement::where('user_id', $user->id)
                ->where('type', 'rating')
                ->pluck('rating', 'product_id')
                ->toArray();
            $userRatedProductIds = array_keys($userRatings);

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

            $countsBase = Product::where('user_id', $user->id);
            if (!$includeInactive) {
                $countsBase->where('is_active', true);
            }

            $productCountsTotal = (clone $countsBase)->count();
            $productCountsCommunity = (clone $countsBase)->where('is_community_uploaded', true)->count();
            $productCountsNonCommunity = (clone $countsBase)->where('is_community_uploaded', false)->count();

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
                    'product_counts' => [
                        'total' => $productCountsTotal,
                        'community' => $productCountsCommunity,
                        'non_community' => $productCountsNonCommunity,
                    ],
                    'products_filter' => $filter,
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
     * Public user profile by username (no auth).
     *
     * Route: GET /api/v1/user/profile/{username}
     *
     * Query params:
     * - page, per_page: pagination
     * - include_inactive: 1 to include inactive products (default: only active)
     *
     * Notes:
     * - Only community products are returned for public profiles.
     * - Sensitive user fields (email/phone/dob) are not returned.
     */
    public function publicShow(Request $request, string $username): JsonResponse
    {
        try {
            $request->validate([
                'page' => 'sometimes|integer|min:1',
                'per_page' => 'sometimes|integer|min:1|max:100',
                'include_inactive' => 'sometimes|boolean',
            ]);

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

            $productsQuery = Product::where('user_id', $profileUser->id)
                ->where('is_community_uploaded', true)
                ->with('productType')
                ->withEngagementStats();

            if (!$includeInactive) {
                $productsQuery->where('is_active', true);
            }

            $products = $productsQuery->latest('created_at')
                ->paginate($perPage, ['*'], 'page', $page);

            $imageUrlService = new ImageUrlService();

            // Public profile: we can't compute "is_liked/is_rated/user_rating" without auth context.
            $productsData = $products->map(function ($product) use ($imageUrlService) {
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
                    'is_liked' => false,
                    'is_rated' => false,
                    'user_rating' => null,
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
                    'product_counts' => [
                        'total' => $productCountsTotal,
                        'community' => $productCountsCommunity,
                        'non_community' => $productCountsNonCommunity,
                    ],
                    'products_filter' => 'community',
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
}
