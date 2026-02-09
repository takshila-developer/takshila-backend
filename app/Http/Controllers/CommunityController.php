<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\GeneratedImage;
use App\Models\Product;
use App\Models\Tag;
use App\Models\UserTag;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Calculation\TextData\Replace;
use App\Services\S3StorageService;
use App\Services\ImageUrlService;
use Illuminate\Support\Facades\Log;

class CommunityController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        
        // Base query for community products
        $query = Product::where('is_community_uploaded', true)
            ->where('is_active', true)
            ->with(['user', 'tags']); // Eager load user and tags relationships

        // Sort products by user preferences if user is authenticated and has preferences
        if ($user && $user->is_onboarded) {
            // Get user's preferred tags with weights
            $userTags = UserTag::where('user_id', $user->id)
                ->with('tag')
                ->orderBy('weight', 'desc')
                ->get();

            // If user has preferences, sort all products by relevance
            if ($userTags->count() > 0) {
                $tagWeights = $userTags->pluck('weight', 'tag_id')->toArray();

                // Get all products (not filtered, just sorted)
                $products = $query->get();

                // Calculate relevance score for each product
                $products = $products->map(function ($product) use ($tagWeights) {
                    // Calculate relevance score based on matching tag weights
                    $relevanceScore = 0;
                    foreach ($product->tags as $tag) {
                        if (isset($tagWeights[$tag->id])) {
                            $relevanceScore += $tagWeights[$tag->id];
                        }
                    }
                    $product->relevance_score = $relevanceScore;
                    return $product;
                });

                // Sort by relevance score (highest first), then by created_at
                // Products with no matching tags (relevance_score = 0) will appear at the end
                $products = $products->sortByDesc(function ($product) {
                    return [$product->relevance_score, $product->created_at->timestamp];
                })->values();

                // Paginate manually
                $currentPage = request()->get('page', 1);
                $perPage = 12;
                $currentItems = $products->slice(($currentPage - 1) * $perPage, $perPage)->all();
                
                $generatedImages = new \Illuminate\Pagination\LengthAwarePaginator(
                    $currentItems,
                    $products->count(),
                    $perPage,
                    $currentPage,
                    ['path' => request()->url(), 'query' => request()->query()]
                );
            } else {
                // User is onboarded but has no preferences, show all products
                $generatedImages = $query->latest()->paginate(12);
            }
        } else {
            // User is not authenticated or not onboarded, show all products
            $generatedImages = $query->latest()->paginate(12);
        }

        // Transform the data into an array format
        $imageUrlService = new ImageUrlService();
        $data = $generatedImages->map(function ($item) use ($imageUrlService) {
            $metaData = json_decode($item->meta_data, true) ?? []; // Decode meta_data JSON with fallback
            $images = json_decode($item->images, true) ?? []; // Decode images JSON with fallback

            return [
                'id' => $item->id,
                'name' => $item->name ?? 'Untitled',
                'user_name' => $item->user->name ?? 'Unknown User',
                'user_id' => $item->user_id,
                'description' => $metaData['description'] ?? 'No description provided',
                'image' => $imageUrlService->getImageUrl($images['image_1'] ?? 'default.jpg'),
                'meta_data' => $metaData,
                'images' => $images,
                'price' => $item->getDisplayPrice(), // Use dynamic pricing
                'created_at' => $item->created_at->format('Y-m-d H:i:s'),
            ];
        })->toArray();

        return view('pages.community', compact('data', 'generatedImages'));
    }



    public function uploadToCommunity(Request $request)
    {
        $item = Product::find($request->item_id);

        if (!$item) {
            return response()->json(['success' => false, 'message' => 'Item not found'], 404);
        }

        // Get the product name - either from request or existing product
        $productName = $request->jewelry_name ?? $item->name;

        // Validate that product name is set and not 'N/A'
        if (empty($productName) || trim($productName) === '' || trim($productName) === 'N/A') {
            return response()->json([
                'success' => false,
                'message' => 'Please assign a name to your product before posting to community.'
            ], 422);
        }

        // Handle tags
        $tagIds = [];
        
        // If tag_ids are provided, use them
        if ($request->has('tag_ids') && is_array($request->tag_ids)) {
            $tagIds = array_filter($request->tag_ids);
        }
        
        // If tag_names are provided, create or get tags
        if ($request->has('tag_names') && is_array($request->tag_names)) {
            foreach ($request->tag_names as $tagName) {
                $tagName = trim($tagName);
                if (!empty($tagName)) {
                    $slug = Str::slug($tagName);
                    $tag = Tag::firstOrCreate(
                        ['slug' => $slug],
                        [
                            'name' => $tagName,
                            'is_active' => true,
                        ]
                    );
                    $tagIds[] = $tag->id;
                }
            }
        }

        // Update the existing product
        $item->update([
            'is_community_uploaded' => true,
            'name' => $productName,
        ]);

        // Sync tags to product (with source as 'manual')
        if (!empty($tagIds)) {
            $syncData = [];
            foreach ($tagIds as $tagId) {
                $syncData[$tagId] = ['source' => 'manual'];
            }
            $item->tags()->sync($syncData);
        }

        return response()->json(['success' => true, 'message' => 'Product updated successfully']);
    }

    public function removeFromCommunity(Request $request)
    {
        $item = Product::find($request->item_id);

        if (!$item) {
            return response()->json(['success' => false, 'message' => 'Item not found'], 404);
        }

        // Update the existing product to remove from community
        $item->update([
            'is_community_uploaded' => false,
        ]);

        return response()->json(['success' => true, 'message' => 'Product removed from community successfully']);
    }



    public function postDesign(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'price' => 'required|numeric|min:0',
            'images.*' => 'image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $images = [];
        if ($request->hasFile('images')) {
            $s3Service = new S3StorageService();

            foreach ($request->file('images') as $index => $image) {
                try {
                    // Generate a unique name with timestamp & random string
                    $uniqueName = 'uploaded/' . uniqid('img_') . '_' . time() . '.' . $image->getClientOriginalExtension();

                    // Store image using S3 service with fallback
                    $filePath = "designs/uploaded/{$uniqueName}";
                    $storageResult = $s3Service->storeFile($filePath, file_get_contents($image), 'public');

                    if ($storageResult['success']) {
                        $images["image_" . ($index + 1)] = $storageResult['path'];
                    } else {
                        Log::error('Failed to store community image', [
                            'error' => $storageResult['error'],
                            'index' => $index
                        ]);
                        throw new \Exception('Failed to store image: ' . $storageResult['error']);
                    }
                } catch (\Exception $e) {
                    Log::error('Community image storage failed', [
                        'error' => $e->getMessage(),
                        'index' => $index
                    ]);
                    return response()->json([
                        'success' => false,
                        'message' => 'Failed to upload image: ' . $e->getMessage()
                    ], 500);
                }
            }
        }

        try {
            Product::create([
                'name' => $request->name,
                'user_id' => Auth::id(),
                'meta_data' => $request->meta_data, // Only store description
                'images' => json_encode($images),
                'price' => $request->price,
                'is_community_uploaded' => true,
            ]);

            return response()->json(['success' => true, 'message' => 'Design posted successfully!']);
        } catch (\Exception $e) {
            Log::error('Failed to create community product', [
                'error' => $e->getMessage(),
                'user_id' => Auth::id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to post design: ' . $e->getMessage()
            ], 500);
        }
    }

    public function show($id)
    {
        // Find the product with user relationship
        $product = Product::with('user')->findOrFail($id);

        // Check if the product is community uploaded and active
        if (!$product->is_community_uploaded || !$product->is_active) {
            abort(404, 'Product not found or not available in community');
        }

        // Transform the product data similar to index method
        $imageUrlService = new ImageUrlService();
        $metaData = json_decode($product->meta_data, true) ?? [];
        $images = json_decode($product->images, true) ?? [];

        $productData = [
            'id' => $product->id,
            'name' => $product->name ?? 'Untitled',
            'user_name' => $product->user->name ?? 'Unknown User',
            'user_id' => $product->user_id,
            'description' => $metaData['description'] ?? 'No description provided',
            'image' => $imageUrlService->getImageUrl($images['image_1'] ?? 'default.jpg'),
            'meta_data' => $metaData,
            'images' => $images,
            'price' => $product->price ?? '0.00',
            'created_at' => $product->created_at->format('Y-m-d H:i:s'),
        ];

        // Pass single product as array for compatibility with existing view
        $data = [$productData];

        // Create a mock paginator with single item for compatibility
        $generatedImages = new \Illuminate\Pagination\LengthAwarePaginator(
            collect([$product]),
            1,
            12,
            1,
            ['path' => request()->url()]
        );

        return view('pages.community', compact('data', 'generatedImages'));
    }
}
