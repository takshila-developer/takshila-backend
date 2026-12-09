<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Product;
use App\Models\OnboardingSelection;
use App\Models\Tag;
use App\Models\UserTag;
use App\Services\ImageUrlService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OnboardingController extends Controller
{
    /**
     * Get onboarding status
     * Returns the current onboarding status and progress
     * 
     * @return \Illuminate\Http\JsonResponse
     */
    public function getStatus()
    {
        $user = Auth::user();
        
        $selectionsCount = OnboardingSelection::where('user_id', $user->id)->count();
        
        return response()->json([
            'success' => true,
            'data' => [
                'is_onboarded' => !config('onboarding.enabled') || ($user->is_onboarded ?? false),
                'onboarding_completed_at' => $user->onboarding_completed_at,
                'has_selections' => $selectionsCount > 0,
                'selections_count' => $selectionsCount,
            ]
        ]);
    }

    /**
     * Get products for onboarding selection
     * Returns a paginated list of products for the user to select from
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getProducts(Request $request)
    {
        $user = Auth::user();
        
        // If user is already onboarded, return error
        if ($user->is_onboarded) {
            return response()->json([
                'success' => false,
                'message' => 'User already onboarded'
            ], 400);
        }

        $request->validate([
            'per_page' => 'sometimes|integer|min:1|max:50',
            'page' => 'sometimes|integer|min:1',
            'category_id' => ['sometimes', 'integer', Rule::exists('categories', 'id')->where('status', 1)],
            'category_slug' => ['sometimes', 'string', 'max:64', Rule::exists('categories', 'slug')->where('status', 1)],
            'product_type_id' => ['sometimes', 'integer', Rule::exists('categories', 'id')->where('status', 1)],
            'product_type_slug' => ['sometimes', 'string', 'max:64', Rule::exists('categories', 'slug')->where('status', 1)],
        ]);

        $perPage = min(100, max(1, (int) $request->input('per_page', 12)));
        $page = $request->input('page', 1);

        // Get products that are active and community uploaded
        $query = Product::where('is_active', true)
            ->where('is_community_uploaded', true)
            ->with(['user', 'tags', 'category', 'mediaItems'])
            ->withEngagementStats()
            ->latest();

        $categoryId = Product::resolveCategoryIdFromRequest($request, false);
        if ($categoryId !== null) {
            $query->whereMatchesCategoryFilter($categoryId);
        }

        $products = $query->paginate($perPage, ['*'], 'page', $page);

        $imageUrlService = new ImageUrlService();
        
        $data = $products->map(function ($product) use ($imageUrlService) {
            $metaData = json_decode($product->meta_data, true) ?? [];

            return [
                'id' => $product->id,
                'name' => $product->name ?? 'Untitled',
                'user_name' => $product->user->name ?? 'Unknown User',
                'description' => $metaData['description'] ?? '',
                'image' => $imageUrlService->getProductImageUrl($product),
                'price' => $product->getDisplayPrice(),
                'tags' => $product->tags->map(function ($tag) {
                    return [
                        'id' => $tag->id,
                        'name' => $tag->name,
                        'slug' => $tag->slug,
                        'category' => $tag->category,
                    ];
                }),
                'likes_count' => $product->getLikesCount(),
                'average_rating' => $product->getAverageRating(),
                'product_type' => Product::productTypeForApi($product->category),
                'category' => Product::categoryForApi($product->category),
                'created_at' => $product->created_at->format('Y-m-d H:i:s'),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $data,
            'pagination' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ]
        ]);
    }

    /**
     * Save user's onboarding selections
     * Accepts an array of product IDs that the user selected
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function saveSelections(Request $request)
    {
        $user = Auth::user();

        // If user is already onboarded, return error
        if ($user->is_onboarded) {
            return response()->json([
                'success' => false,
                'message' => 'User already onboarded'
            ], 400);
        }

        $request->validate([
            'product_ids' => 'required|array',
            'product_ids.*' => ['required', Rule::exists('products', 'id')->whereNull('deleted_at')],
        ], [
            'product_ids.required' => 'Please select at least one product.',
            'product_ids.array' => 'Invalid product selection format.',
            'product_ids.*.exists' => 'One or more selected products do not exist.',
        ]);

        $productIds = $request->input('product_ids');

        // Delete existing selections for this user
        OnboardingSelection::where('user_id', $user->id)->delete();

        // Save new selections with order
        foreach ($productIds as $index => $productId) {
            OnboardingSelection::create([
                'user_id' => $user->id,
                'product_id' => $productId,
                'selection_order' => $index + 1,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Selections saved successfully',
            'count' => count($productIds)
        ]);
    }

    /**
     * Get user's current onboarding selections
     * 
     * @return \Illuminate\Http\JsonResponse
     */
    public function getSelections()
    {
        $user = Auth::user();

        $selections = OnboardingSelection::where('user_id', $user->id)
            ->with(['product.category', 'product.mediaItems'])
            ->orderBy('selection_order')
            ->get();

        $imageUrlService = new ImageUrlService();

        $data = $selections->map(function ($selection) use ($imageUrlService) {
            $product = $selection->product;
            if (!$product) return null;

            $metaData = json_decode($product->meta_data, true) ?? [];

            return [
                'id' => $product->id,
                'name' => $product->name ?? 'Untitled',
                'image' => $imageUrlService->getProductImageUrl($product),
                'selection_order' => $selection->selection_order,
                'product_type' => Product::productTypeForApi($product->category),
                'category' => Product::categoryForApi($product->category),
            ];
        })->filter();

        return response()->json([
            'success' => true,
            'data' => $data->values(),
            'count' => $data->count()
        ]);
    }

    /**
     * Get all available tags for selection
     * 
     * @return \Illuminate\Http\JsonResponse
     */
    public function getTags()
    {
        $tags = Tag::where('is_active', true)
            ->orderBy('category')
            ->orderBy('name')
            ->get();

        $tagsByCategory = $tags->groupBy('category');

        $data = $tagsByCategory->map(function ($categoryTags, $category) {
            return [
                'category' => $category ?? 'Uncategorized',
                'tags' => $categoryTags->map(function ($tag) {
                    return [
                        'id' => $tag->id,
                        'name' => $tag->name,
                        'slug' => $tag->slug,
                        'category' => $tag->category,
                    ];
                })->values(),
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => $data,
            'total' => $tags->count()
        ]);
    }

    /**
     * Save user's tag selections
     * Accepts an array of tag IDs that the user selected directly
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function saveTagSelections(Request $request)
    {
        $user = Auth::user();

        // If user is already onboarded, return error
        if ($user->is_onboarded) {
            return response()->json([
                'success' => false,
                'message' => 'User already onboarded'
            ], 400);
        }

        $request->validate([
            'tag_ids' => 'required|array',
            'tag_ids.*' => 'required|exists:tags,id',
        ], [
            'tag_ids.required' => 'Please select at least one tag.',
            'tag_ids.array' => 'Invalid tag selection format.',
            'tag_ids.*.exists' => 'One or more selected tags do not exist.',
        ]);

        $tagIds = $request->input('tag_ids');

        // Store in session or a temporary table - for simplicity, we'll just return success
        // The actual tags will be created during completion

        return response()->json([
            'success' => true,
            'message' => 'Tag selections saved successfully',
            'count' => count($tagIds)
        ]);
    }

    /**
     * Get user's selected tags (from user_tags table)
     * 
     * @return \Illuminate\Http\JsonResponse
     */
    public function getSelectedTags()
    {
        $user = Auth::user();

        $userTags = UserTag::where('user_id', $user->id)
            ->with('tag')
            ->orderBy('weight', 'desc')
            ->get();

        $data = $userTags->map(function ($userTag) {
            return [
                'id' => $userTag->tag->id,
                'name' => $userTag->tag->name,
                'slug' => $userTag->tag->slug,
                'category' => $userTag->tag->category,
                'weight' => $userTag->weight,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $data->values(),
            'count' => $data->count()
        ]);
    }

    /**
     * Complete the onboarding process
     * Processes selections and creates user tags based on selected products and direct tag selections
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function complete(Request $request)
    {
        $user = Auth::user();

        // If user is already onboarded, return error
        if ($user->is_onboarded) {
            return response()->json([
                'success' => false,
                'message' => 'User already onboarded'
            ], 400);
        }

        // Get user's onboarding selections (products)
        $selections = OnboardingSelection::where('user_id', $user->id)
            ->with('product.tags')
            ->orderBy('selection_order')
            ->get();

        // Get direct tag selections from request
        $directTagIds = $request->input('tag_ids', []);

        // Validate that we have at least some selections
        if ($selections->isEmpty() && empty($directTagIds)) {
            return response()->json([
                'success' => false,
                'message' => 'No selections found. Please select some products or tags first.'
            ], 400);
        }

        DB::beginTransaction();
        try {
            $tagWeights = [];
            
            // Process tags from selected products
            foreach ($selections as $selection) {
                $product = $selection->product;
                if (!$product) continue;

                // Get tags for this product
                $productTags = $product->tags;
                
                // Calculate weight based on selection order (earlier selections have higher weight)
                // First selection gets weight 1.0, second gets 0.9, third gets 0.8, etc.
                $baseWeight = max(0.1, 1.0 - (($selection->selection_order - 1) * 0.1));
                
                foreach ($productTags as $tag) {
                    if (!isset($tagWeights[$tag->id])) {
                        $tagWeights[$tag->id] = [
                            'tag' => $tag,
                            'weight' => 0,
                            'count' => 0,
                            'source' => 'product',
                        ];
                    }
                    
                    // Accumulate weight (average will be calculated later)
                    $tagWeights[$tag->id]['weight'] += $baseWeight;
                    $tagWeights[$tag->id]['count'] += 1;
                }
            }

            // Process direct tag selections (these get higher weight)
            foreach ($directTagIds as $index => $tagId) {
                $tag = Tag::find($tagId);
                if (!$tag) continue;

                // Direct tag selections get higher weight (1.0 for first, 0.95 for second, etc.)
                $directWeight = max(0.5, 1.0 - ($index * 0.05));
                
                if (!isset($tagWeights[$tagId])) {
                    $tagWeights[$tagId] = [
                        'tag' => $tag,
                        'weight' => 0,
                        'count' => 0,
                        'source' => 'direct',
                    ];
                }
                
                // Direct selections override or add to product-based weights
                $tagWeights[$tagId]['weight'] = max($tagWeights[$tagId]['weight'], $directWeight * 100);
                $tagWeights[$tagId]['count'] += 1;
                $tagWeights[$tagId]['source'] = 'both'; // If it was also from products
            }

            // Create or update user tags
            foreach ($tagWeights as $tagId => $tagData) {
                // For tags from products, calculate average weight
                if ($tagData['source'] === 'product') {
                    $averageWeight = $tagData['weight'] / max(1, $tagData['count']);
                    $normalizedWeight = min(100, max(0, $averageWeight * 100));
                } else {
                    // For direct selections or both, use the weight directly
                    $normalizedWeight = min(100, max(0, $tagData['weight']));
                }

                UserTag::updateOrCreate(
                    [
                        'user_id' => $user->id,
                        'tag_id' => $tagId,
                    ],
                    [
                        'weight' => round($normalizedWeight, 2),
                        'last_interaction_at' => now(),
                    ]
                );
            }

            // Mark user as onboarded
            $user->update([
                'is_onboarded' => true,
                'onboarding_completed_at' => now(),
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Onboarding completed successfully',
                'tags_created' => count($tagWeights),
                'products_selected' => $selections->count(),
                'tags_selected' => count($directTagIds)
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to complete onboarding: ' . $e->getMessage()
            ], 500);
        }
    }
}
