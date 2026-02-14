<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\GeneratedImage;
use App\Models\ProductEngagement;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use App\Services\ImageUrlService;

class ProductInteractionController extends Controller
{
    public function fetchProductData($productId)
    {
        // Fetch product with user relationship, fail if not found
        $product = Product::with('user')->findOrFail($productId);

        // Fetch ratings with user relationship using ProductEngagement
        $ratings = ProductEngagement::with('user')
            ->where('product_id', $productId)
            ->where('type', 'rating')
            ->latest()
            ->get()
            ->map(function ($engagement) {
                return [
                    'id' => $engagement->id,
                    'user' => $engagement->user,
                    'comment' => $engagement->comment,
                    'rating' => $engagement->rating,
                    'created_at' => $engagement->created_at,
                ];
            });

        // Fetch comments with user relationship using ProductEngagement
        $comments = ProductEngagement::with('user')
            ->where('product_id', $productId)
            ->where('type', 'comment')
            ->latest()
            ->get()
            ->map(function ($engagement) {
                return [
                    'id' => $engagement->id,
                    'user' => $engagement->user,
                    'comment' => $engagement->comment,
                    'created_at' => $engagement->created_at,
                ];
            });

        // Get total likes count using ProductEngagement
        $likeCount = ProductEngagement::where('product_id', $productId)
            ->where('type', 'like')
            ->count();

        // Check if the authenticated user has liked the product
        $userLiked = Auth::check() && ProductEngagement::where('product_id', $productId)
            ->where('user_id', Auth::id())
            ->where('type', 'like')
            ->exists();

        // Decode meta_data JSON safely
        $metaData = json_decode($product->meta_data, true) ?? [];

        // Extract description safely
        $description = $metaData['description'] ?? 'Description not available';

        // Decode images JSON safely
        $images = json_decode($product->images, true) ?? [];

        // Load tags for the product
        $product->load('tags');

        $imageUrlService = new ImageUrlService();
        return response()->json([
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'image' => $imageUrlService->getImageUrl($images['image_1'] ?? 'default.jpg'),
                'price' => $product->getDisplayPrice(), // Use dynamic pricing
                'user' => $product->user,
                'description' => $description,
                'attributes' => $metaData, // Cleaned attributes without 'prompt'
                'details' => $description, // Details from meta_data description
                'slug' => Str::slug($product->name),
                'is_community_uploaded' => $product->is_community_uploaded, // For home page modal
                'tags' => $product->tags->map(function ($tag) {
                    return [
                        'id' => $tag->id,
                        'name' => $tag->name,
                        'slug' => $tag->slug,
                        'category' => $tag->category,
                    ];
                }),
            ],
            'ratings' => $ratings,
            'comments' => $comments,
            'likes' => $likeCount,
            'user_liked' => $userLiked
        ]);
    }

    /**
     * Unified endpoint for like, comment, and rating
     * Handles all engagement types in a single API
     */
    public function engage(Request $request, $productId)
    {
        try {
            // Validate request
            $request->validate([
                'type' => 'required|string|in:like,comment,rating',
                'status' => 'required_if:type,like|nullable',
                'comment' => 'required_if:type,comment|nullable|string|max:1000',
                'rating' => 'required_if:type,rating|nullable|numeric|min:1|max:10',
            ], [
                'type.required' => 'Engagement type is required',
                'type.in' => 'Engagement type must be one of: like, comment, rating',
                'status.required_if' => 'Status is required for like type',
                'comment.required_if' => 'Comment is required for comment type',
                'rating.required_if' => 'Rating is required for rating type',
                'rating.numeric' => 'Rating must be a number',
                'rating.min' => 'Rating must be at least 1',
                'rating.max' => 'Rating must be at most 10',
            ]);

            // Check if user is authenticated
            if (!Auth::check()) {
                return response()->json([
                    'success' => false,
                    'message' => 'You must be logged in to engage with products'
                ], 401);
            }

            $type = $request->type;
            $userId = Auth::id();

            // Verify product exists
            $product = Product::find($productId);
            if (!$product) {
                return response()->json([
                    'success' => false,
                    'message' => 'Product not found'
                ], 404);
            }

            $response = [];
            $statusCode = 201; // Default status code

            // Handle different engagement types
            switch ($type) {
                case 'like':
                    // Get status from request (convert to boolean if needed)
                    $status = filter_var($request->status, FILTER_VALIDATE_BOOLEAN);
                    
                    // Check if engagement exists
                    $engagement = ProductEngagement::where('product_id', $productId)
                        ->where('user_id', $userId)
                        ->where('type', 'like')
                        ->first();

                    if ($status) {
                        // Like: Create or keep the like
                        if (!$engagement) {
                            ProductEngagement::create([
                                'user_id' => $userId,
                                'product_id' => $productId,
                                'type' => 'like',
                            ]);
                            $statusCode = 201; // Create operation
                        } else {
                            $statusCode = 200; // Already exists
                        }
                        $liked = true;
                        $message = 'Product liked successfully';
                    } else {
                        // Unlike: Remove the like
                        if ($engagement) {
                            $engagement->delete();
                            $statusCode = 200; // Delete operation
                        } else {
                            $statusCode = 200; // Already unliked
                        }
                        $liked = false;
                        $message = 'Product unliked successfully';
                    }

                    // Get updated likes count
                    $likesCount = ProductEngagement::where('product_id', $productId)
                        ->where('type', 'like')
                        ->count();

                    $response = [
                        'success' => true,
                        'message' => $message,
                        'data' => [
                            'type' => 'like',
                            'liked' => $liked,
                            'likes_count' => $likesCount,
                        ]
                    ];
                    break;

                case 'comment':
                    // Add comment
                    $engagement = ProductEngagement::create([
                        'user_id' => $userId,
                        'product_id' => $productId,
                        'type' => 'comment',
                        'comment' => $request->comment,
                    ]);

                    $engagement->load('user');

                    $response = [
                        'success' => true,
                        'message' => 'Comment added successfully',
                        'data' => [
                            'type' => 'comment',
                            'comment' => [
                                'id' => $engagement->id,
                                'user' => [
                                    'id' => $engagement->user->id ?? null,
                                    'name' => $engagement->user->name ?? 'Unknown User',
                                    'avatar' => $engagement->user->avatar ?? null,
                                ],
                                'comment' => $engagement->comment,
                                'created_at' => $engagement->created_at->format('Y-m-d H:i:s'),
                            ],
                            'comments_count' => ProductEngagement::where('product_id', $productId)
                                ->where('type', 'comment')
                                ->count(),
                        ]
                    ];
                    break;

                case 'rating':
                    // Add or update rating (one rating per user per product)
                    $engagement = ProductEngagement::updateOrCreate(
                        [
                            'user_id' => $userId,
                            'product_id' => $productId,
                            'type' => 'rating',
                        ],
                        [
                            'comment' => $request->comment,
                            'rating' => $request->rating,
                        ]
                    );

                    $engagement->load('user');

                    // Calculate average rating
                    $averageRating = ProductEngagement::where('product_id', $productId)
                        ->where('type', 'rating')
                        ->avg('rating') ?? 0;

                    $response = [
                        'success' => true,
                        'message' => 'Rating submitted successfully',
                        'data' => [
                            'type' => 'rating',
                            'review' => [
                                'id' => $engagement->id,
                                'user' => [
                                    'id' => $engagement->user->id ?? null,
                                    'name' => $engagement->user->name ?? 'Unknown User',
                                    'avatar' => $engagement->user->avatar ?? null,
                                ],
                                'review' => $engagement->comment,
                                'rating' => $engagement->rating,
                                'created_at' => $engagement->created_at->format('Y-m-d H:i:s'),
                            ],
                            'ratings_count' => ProductEngagement::where('product_id', $productId)
                                ->where('type', 'rating')
                                ->count(),
                            'average_rating' => round($averageRating, 2),
                        ]
                    ];
                    break;
            }

            return response()->json($response, $statusCode);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to process engagement: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all engagements (likes, comments, ratings) for a product
     * Works for both web and API routes
     */
    public function getEngagements($productId)
    {
        try {
            $product = Product::findOrFail($productId);

            // Get all engagements with user relationship
            $engagements = ProductEngagement::with('user')
                ->where('product_id', $productId)
                ->latest()
                ->get();

            // Separate by type
            $likes = $engagements->where('type', 'like')->map(function ($engagement) {
                return [
                    'id' => $engagement->id,
                    'user' => [
                        'id' => $engagement->user->id ?? null,
                        'name' => $engagement->user->name ?? 'Unknown User',
                        'avatar' => $engagement->user->avatar ?? null,
                    ],
                    'created_at' => $engagement->created_at->format('Y-m-d H:i:s'),
                ];
            });

            $comments = $engagements->where('type', 'comment')->map(function ($engagement) {
                return [
                    'id' => $engagement->id,
                    'user' => [
                        'id' => $engagement->user->id ?? null,
                        'name' => $engagement->user->name ?? 'Unknown User',
                        'avatar' => $engagement->user->avatar ?? null,
                    ],
                    'comment' => $engagement->comment,
                    'created_at' => $engagement->created_at->format('Y-m-d H:i:s'),
                ];
            });

            $ratings = $engagements->where('type', 'rating')->map(function ($engagement) {
                return [
                    'id' => $engagement->id,
                    'user' => [
                        'id' => $engagement->user->id ?? null,
                        'name' => $engagement->user->name ?? 'Unknown User',
                        'avatar' => $engagement->user->avatar ?? null,
                    ],
                    'comment' => $engagement->comment,
                    'rating' => $engagement->rating,
                    'created_at' => $engagement->created_at->format('Y-m-d H:i:s'),
                ];
            });

            // Check if authenticated user has liked (works for both web and API)
            $user = Auth::check() ? Auth::user() : (auth('sanctum')->check() ? auth('sanctum')->user() : null);
            $userLiked = $user && $engagements->where('type', 'like')
                ->where('user_id', $user->id)
                ->isNotEmpty();

            return response()->json([
                'success' => true,
                'data' => [
                    'likes' => [
                        'count' => $likes->count(),
                        'user_liked' => $userLiked,
                        'list' => $likes->values(),
                    ],
                    'comments' => [
                        'count' => $comments->count(),
                        'list' => $comments->values(),
                    ],
                    'ratings' => [
                        'count' => $ratings->count(),
                        'average' => $ratings->count() > 0 ? round($ratings->avg('rating'), 2) : 0,
                        'list' => $ratings->values(),
                    ],
                ]
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch engagements',
                'error' => $e->getMessage()
            ], 500);
        }
    }

}

