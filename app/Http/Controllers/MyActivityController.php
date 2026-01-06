<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\GeneratedImage;
use Illuminate\Support\Facades\Auth;
use App\Models\Product;
use App\Services\ImageUrlService;


class MyActivityController extends Controller
{

    public function index()
    {
        // Ensure the user is authenticated
        if (!Auth::check()) {
            return redirect()->route('login'); // Redirect to login if not authenticated
        }

        // Fetch user's generated images
        $generatedImages = Product::where('user_id', Auth::id())
            ->where('is_active', true)
            ->latest()
            ->paginate(12);

        // Transform the data into an array format
        $imageUrlService = new ImageUrlService();
        $data = $generatedImages->map(function ($image) use ($imageUrlService) {
            $metaData = json_decode($image->meta_data, true) ?? []; // Decode meta_data JSON with fallback
            $images = json_decode($image->images, true) ?? []; // Decode images JSON with fallback

            return [
                'id' => $image->id,
                'user_id' => $image->user_id,
                'customPrompt' => $metaData['customPrompt'] ?? 'Not provided',
                'image' => $imageUrlService->getImageUrl($images['image_1'] ?? 'no-image.jpeg'),
                'meta_data' => $metaData,
                'images' => $images,
                'created_at' => $image->created_at->format('Y-m-d H:i:s'),
            ];
        })->toArray();

        return view('pages.my-activity', compact('data', 'generatedImages'));
    }

    public function fetchProductData($productId)
    {
        // Fetch product with user relationship, fail if not found
        $product = Product::with('user')->findOrFail($productId);

        // Decode meta_data JSON
        $metaData = json_decode($product->meta_data, true) ?? [];

        // Extract description safely (check both description and customPrompt)
        $description = $metaData['description'] ?? $metaData['customPrompt'] ?? 'Description not available';

        // Remove 'prompt' from attributes if it exists
        unset($metaData['prompt']);

        // Decode images JSON safely
        $images = json_decode($product->images, true) ?? [];

        $imageUrlService = new ImageUrlService();
        return response()->json([
            'product' => [
                'id' => $product->id,
                'name' => $product->name ?? 'Untitled',
                'details' => $description,
                'image' => $imageUrlService->getImageUrl($images['image_1'] ?? 'no-image.jpeg'),
                'price' => $product->getDisplayPrice(), // Use dynamic pricing
                'user' => $product->user,
                'description' => $description,
                'attributes' => $metaData, // Cleaned attributes without 'prompt'
                'is_community_uploaded' => $product->is_community_uploaded,
            ],
        ]);
    }


}
