<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\GeneratedImage;
use App\Models\Review;
use App\Models\Like;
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

        // Fetch reviews with user relationship
        $reviews = Review::with('user')
            ->where('product_id', $productId)
            ->latest()
            ->get();

        // Get total likes count
        $likeCount = Like::where('product_id', $productId)->count();

        // Check if the authenticated user has liked the product
        $userLiked = Auth::check() && Like::where('product_id', $productId)
            ->where('user_id', Auth::id())
            ->exists();

        // Decode meta_data JSON safely
        $metaData = json_decode($product->meta_data, true) ?? [];

        // Extract description safely
        $description = $metaData['description'] ?? 'Description not available';

        // Decode images JSON safely
        $images = json_decode($product->images, true) ?? [];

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
                'details' => $product->details, // Details from details column
                'slug' => Str::slug($product->name),
                'is_community_uploaded' => $product->is_community_uploaded, // For home page modal
            ],
            'reviews' => $reviews,
            'likes' => $likeCount,
            'user_liked' => $userLiked
        ]);
    }



    public function submitReview(Request $request)
    {
        $request->validate([
            'product_id' => 'required',
            'review' => 'required|string|max:500',
            'rating' => 'required|integer|min:1|max:5',
        ]);

        Review::create([
            'user_id' => Auth::id(),
            'product_id' => $request->product_id,
            'review' => $request->review,
            'rating' => $request->rating
        ]);

        return response()->json(['success' => true, 'message' => 'Review submitted successfully']);
    }

    public function toggleLike(Request $request)
    {
        try {
            // Validate request
            $request->validate([
                'product_id' => 'required|integer|exists:products,id',
            ]);

            // Check if user is authenticated
            if (!Auth::check()) {
                return response()->json([
                    'success' => false,
                    'message' => 'You must be logged in to like products'
                ], 401);
            }

            $productId = $request->product_id;
            $userId = Auth::id();

            // Verify product exists
            $product = Product::find($productId);
            if (!$product) {
                return response()->json([
                    'success' => false,
                    'message' => 'Product not found'
                ], 404);
            }

            // Check if user already liked the product
            $like = Like::where('product_id', $productId)
                ->where('user_id', $userId)
                ->first();

            if ($like) {
                // Unlike: Remove the like
                $like->delete();
                $liked = false;
                $message = 'Product unliked successfully';
            } else {
                // Like: Create new like
                Like::create([
                    'user_id' => $userId,
                    'product_id' => $productId
                ]);
                $liked = true;
                $message = 'Product liked successfully';
            }

            // Get updated likes count
            $likesCount = Like::where('product_id', $productId)->count();

            return response()->json([
                'success' => true,
                'message' => $message,
                'liked' => $liked,
                'likes_count' => $likesCount
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->validator->errors()->first()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to toggle like: ' . $e->getMessage()
            ], 500);
        }
    }

}

