<?php

namespace App\Http\Controllers\Api\Artisan;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Models\Product;
use App\Services\Artisan\PostService;
use App\Support\StoryContentType;
use App\Services\ImageUrlService;
use App\Services\ProductMediaStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function __construct(
        private readonly PostService $postService,
    ) {}

    /**
     * Artisan product management — own pre-fabricated listings only.
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->input('per_page', 50), 1), 100);
        $search = trim((string) $request->input('search', ''));

        $query = Product::query()
            ->where('user_id', Auth::id())
            ->where(function ($q) {
                $q->where('fabrication_type', Product::FABRICATION_PRE_FABRICATED)
                    ->orWhereNull('fabrication_type');
            })
            ->with(['category.parent', 'mediaItems'])
            ->withCount('orderItems');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%');

                if (ctype_digit($search)) {
                    $q->orWhere('id', (int) $search);
                }
            });
        }

        $status = strtolower(trim((string) $request->input('status', '')));
        if (in_array($status, ['active', 'paused'], true)) {
            $query->where('is_active', $status === 'active');
        } elseif ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $community = strtolower(trim((string) $request->input('community', '')));
        if (in_array($community, ['yes', 'posted', '1'], true)) {
            $query->where('is_community_uploaded', true);
        } elseif (in_array($community, ['no', 'not_posted', '0'], true)) {
            $query->where('is_community_uploaded', false);
        }

        $categoryIds = Product::categoryIdsFromRequest($request);
        if ($categoryIds !== []) {
            $query->whereMatchesCategoryIdsFilter($categoryIds);
        } elseif ($request->filled('root_category_id')) {
            $query->whereMatchesRootCategoryFilter((int) $request->input('root_category_id'));
        }

        $datePreset = strtolower(trim((string) $request->input('date', $request->input('date_range', 'all'))));
        $this->applyDatePresetFilter($query, $datePreset);

        $sortBy = strtolower(trim((string) $request->input('sort', $request->input('sort_by', 'updated_at'))));
        $sortDir = strtolower(trim((string) $request->input('sort_dir', 'desc'))) === 'asc' ? 'asc' : 'desc';
        $this->applyManagementSort($query, $sortBy, $sortDir);

        $products = $query->paginate($perPage);

        $items = $products->getCollection()
            ->map(fn (Product $product) => $this->managementListItem($product))
            ->values();

        return response()->json([
            'success' => true,
            'data' => [
                'products' => $items,
                'pagination' => [
                    'current_page' => $products->currentPage(),
                    'last_page' => $products->lastPage(),
                    'per_page' => $products->perPage(),
                    'total' => $products->total(),
                ],
                'filters' => [
                    'status' => $status !== '' ? $status : 'all',
                    'community' => $community !== '' ? $community : 'all',
                    'date' => $datePreset !== '' ? $datePreset : 'all',
                    'sort' => $sortBy,
                    'sort_dir' => $sortDir,
                    'category_id' => $request->input('category_id'),
                    'root_category_id' => $request->input('root_category_id'),
                ],
            ],
        ]);
    }

    /**
     * Artisan product detail — own listing only.
     */
    public function show(int $id): JsonResponse
    {
        $product = Product::query()
            ->with(['post.mediaItems', 'mediaItems', 'tags', 'category.parent'])
            ->withCount('orderItems')
            ->findOrFail($id);

        if ((int) $product->user_id !== (int) Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to view this product',
            ], 403);
        }

        $isPreFabricated = $product->fabrication_type === Product::FABRICATION_PRE_FABRICATED
            || blank($product->fabrication_type);

        if (! $isPreFabricated) {
            return response()->json([
                'success' => false,
                'message' => 'Only pre-fabricated listings can be managed here.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'product' => $this->productPayload($product),
            ],
        ]);
    }

    /**
     * Soft-delete own product listing (keeps order history).
     */
    public function destroy(int $id): JsonResponse
    {
        $product = Product::query()->findOrFail($id);

        if ((int) $product->user_id !== (int) Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to delete this product',
            ], 403);
        }

        $productId = $product->id;
        $productName = $product->name;

        $product->deleteAllMedia(Media::COLLECTION_PRODUCT);
        $product->delete();

        return response()->json([
            'success' => true,
            'message' => 'Product removed successfully',
            'data' => [
                'product' => [
                    'id' => $productId,
                    'name' => $productName,
                ],
            ],
        ]);
    }

    /**
     * Soft-delete multiple owned products.
     */
    public function bulkDestroy(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'distinct'],
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['ids'])));

        $products = Product::query()
            ->where('user_id', Auth::id())
            ->whereIn('id', $ids)
            ->get();

        if ($products->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No matching products found to delete.',
            ], 404);
        }

        foreach ($products as $product) {
            $product->deleteAllMedia(Media::COLLECTION_PRODUCT);
            $product->delete();
        }

        $deletedCount = $products->count();

        return response()->json([
            'success' => true,
            'message' => $deletedCount.' product(s) deleted successfully.',
            'deleted_count' => $deletedCount,
            'deleted_ids' => $products->pluck('id')->values()->all(),
        ]);
    }

    /**
     * SPA artisan listing create — appendable detail fields + manual pricing (no jewellery calc).
     */
    public function storeListing(Request $request): JsonResponse
    {
        try {
            $validated = $this->validateListingProduct($request, requireProductMedia: true);

            $mediaStorage = new ProductMediaStorage;
            $productMedia = $this->storeProductMedia($request, $mediaStorage, $validated);
            $storyMedia = $this->postService->storeStoryMedia($request, $validated);

            $categoryId = Product::resolveCategoryIdFromRequest($request, true);

            $product = Product::create([
                'name' => $validated['name'],
                'user_id' => Auth::id(),
                'category_id' => $categoryId,
                'meta_data' => json_encode($this->listingMetaFromValidated($validated)),
                'price' => $validated['price'],
                'fabrication_type' => Product::FABRICATION_PRE_FABRICATED,
                'is_community_uploaded' => $request->boolean('is_community_uploaded', false),
            ]);

            $product->syncMediaCollection(Media::COLLECTION_PRODUCT, $productMedia);
            $this->postService->persistProductStory($product, $request, $validated, $storyMedia);
            $this->syncListingTags($product, $validated);

            return response()->json([
                'success' => true,
                'message' => 'Product listing created successfully.',
                'data' => ['product' => $this->productPayload($product->fresh(['post.mediaItems', 'mediaItems', 'tags', 'category']))],
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Artisan listing create failed', ['error' => $e->getMessage(), 'user_id' => Auth::id()]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to create product listing: '.$e->getMessage(),
            ], 500);
        }
    }

    public function updateListing(Request $request, int $id): JsonResponse
    {
        try {
            $product = Product::with(['post.mediaItems', 'mediaItems', 'tags'])->findOrFail($id);

            if ($product->user_id !== Auth::id()) {
                return response()->json(['success' => false, 'message' => 'You do not have permission to update this product'], 403);
            }

            $validated = $this->validateListingProduct($request, requireProductMedia: false);
            $mediaStorage = new ProductMediaStorage;

            $deleteMediaIds = array_values(array_filter(array_map(
                'intval',
                (array) ($validated['delete_media_ids'] ?? $request->input('delete_media_ids', []))
            )));
            if ($deleteMediaIds !== []) {
                $product->deleteMediaByIds(Media::COLLECTION_PRODUCT, $deleteMediaIds);
            }

            if ($request->has('delete_images') && is_array($request->delete_images)) {
                $product->deleteMediaByFileNames(
                    Media::COLLECTION_PRODUCT,
                    array_values(array_filter(array_map('strval', $request->delete_images)))
                );
            }

            if ($request->hasFile('product_media')) {
                // Append new uploads; use delete_media_ids / delete_images to remove existing items.
                $product->syncMediaCollection(
                    Media::COLLECTION_PRODUCT,
                    $this->storeProductMedia($request, $mediaStorage, $validated),
                    replace: false
                );
            }

            $storyMedia = $this->postService->storeStoryMedia($request, $validated);

            $metaData = is_string($product->meta_data)
                ? (json_decode($product->meta_data, true) ?? [])
                : (is_array($product->meta_data) ? $product->meta_data : []);

            $product->name = $validated['name'];
            if ($request->filled('category_slug') || $request->filled('category_id')) {
                $categoryId = Product::resolveCategoryIdFromRequest($request, false);
                if ($categoryId !== null) {
                    $product->category_id = $categoryId;
                }
            }

            $product->meta_data = json_encode(array_merge($metaData, $this->listingMetaFromValidated($validated)));
            $product->price = $validated['price'];
            $product->is_community_uploaded = $request->boolean('is_community_uploaded', $product->is_community_uploaded);
            $product->save();

            $this->postService->persistProductStory($product, $request, $validated, $storyMedia);
            $this->syncListingTags($product, $validated);

            return response()->json([
                'success' => true,
                'message' => 'Product listing updated successfully.',
                'data' => ['product' => $this->productPayload($product->fresh(['post.mediaItems', 'mediaItems', 'tags', 'category']))],
            ]);
        } catch (ValidationException $e) {
            return response()->json(['success' => false, 'message' => 'Validation failed', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            Log::error('Artisan listing update failed', ['error' => $e->getMessage(), 'product_id' => $id, 'user_id' => Auth::id()]);

            return response()->json(['success' => false, 'message' => 'Failed to update product listing: '.$e->getMessage()], 500);
        }
    }

    public function listingFormOptions(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'story_content_types' => StoryContentType::options(),
                'default_story_content_type' => StoryContentType::default(),
            ],
        ]);
    }

    public function storeCustom(Request $request): JsonResponse
    {
        try {
            $validated = $this->validateCustomProduct($request, requireProductMedia: true);

            $mediaStorage = new ProductMediaStorage;
            $productMedia = $this->storeProductMedia($request, $mediaStorage, $validated);
            $storyMedia = $this->postService->storeStoryMedia($request, $validated);

            $categoryId = Product::resolveCategoryIdFromRequest($request, true);

            $product = Product::create([
                'name' => $validated['name'],
                'user_id' => Auth::id(),
                'category_id' => $categoryId,
                'meta_data' => json_encode(['description' => $validated['description'] ?? '']),
                'price' => $validated['price'],
                'fabrication_type' => Product::FABRICATION_PRE_FABRICATED,
                'is_community_uploaded' => $request->boolean('is_community_uploaded', false),
            ]);

            $product->syncMediaCollection(Media::COLLECTION_PRODUCT, $productMedia);
            $this->postService->persistProductStory($product, $request, $validated, $storyMedia);

            return response()->json([
                'success' => true,
                'message' => 'Custom product created successfully.',
                'data' => ['product' => $this->productPayload($product->fresh(['post.mediaItems', 'mediaItems']))],
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Custom product create failed', ['error' => $e->getMessage(), 'user_id' => Auth::id()]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to create custom product: '.$e->getMessage(),
            ], 500);
        }
    }

    public function storeJewellery(Request $request): JsonResponse
    {
        try {
            $validated = $this->validateJewelleryProduct($request, requireProductMedia: true);

            $mediaStorage = new ProductMediaStorage;
            $productMedia = $this->storeProductMedia($request, $mediaStorage, $validated);
            $storyMedia = $this->postService->storeStoryMedia($request, $validated);

            $categoryId = Product::resolveCategoryIdFromRequest($request, true);

            $requiresCertification = Product::isCertificationRequiredForStoneType($validated['stoneType'] ?? null);

            $product = Product::create([
                'name' => $validated['name'],
                'user_id' => Auth::id(),
                'category_id' => $categoryId,
                'meta_data' => json_encode(array_merge(
                    $this->jewelleryMetaFromValidated($validated),
                    ['description' => $validated['description']]
                )),
                'price' => $validated['price'],
                'fabrication_type' => Product::FABRICATION_PRE_FABRICATED,
                'is_community_uploaded' => $request->boolean('is_community_uploaded', false),
                'is_certification' => $requiresCertification,
            ]);

            $product->syncMediaCollection(Media::COLLECTION_PRODUCT, $productMedia);
            $this->postService->persistProductStory($product, $request, $validated, $storyMedia);
            $this->syncListingTags($product, $validated);

            return response()->json([
                'success' => true,
                'message' => 'Jewellery product created successfully.',
                'data' => ['product' => $this->productPayload($product->fresh(['post.mediaItems', 'mediaItems', 'tags']))],
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Jewellery product create failed', ['error' => $e->getMessage(), 'user_id' => Auth::id()]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to create jewellery product: '.$e->getMessage(),
            ], 500);
        }
    }

    public function updateJewellery(Request $request, int $id): JsonResponse
    {
        try {
            $product = Product::with(['post.mediaItems', 'mediaItems'])->findOrFail($id);

            if ($product->user_id !== Auth::id()) {
                return response()->json(['success' => false, 'message' => 'You do not have permission to update this product'], 403);
            }

            if ($product->isCustomListing()) {
                return response()->json(['success' => false, 'message' => 'This product is not a jewellery listing.'], 422);
            }

            $validated = $this->validateJewelleryProduct($request, requireProductMedia: false);
            $mediaStorage = new ProductMediaStorage;

            if ($request->hasFile('product_media')) {
                $product->syncMediaCollection(
                    Media::COLLECTION_PRODUCT,
                    $this->storeProductMedia($request, $mediaStorage, $validated)
                );
            }

            $storyMedia = $this->postService->storeStoryMedia($request, $validated);

            $metaData = is_string($product->meta_data)
                ? (json_decode($product->meta_data, true) ?? [])
                : (is_array($product->meta_data) ? $product->meta_data : []);

            $product->name = $validated['name'];
            if ($request->filled('category_slug') || $request->filled('category_id')) {
                $categoryId = Product::resolveCategoryIdFromRequest($request, false);
                if ($categoryId !== null) {
                    $product->category_id = $categoryId;
                }
            }
            $requiresCertification = Product::isCertificationRequiredForStoneType($validated['stoneType'] ?? null);

            $product->meta_data = json_encode(array_merge($metaData, $this->jewelleryMetaFromValidated($validated), [
                'description' => $validated['description'],
            ]));
            $product->price = $validated['price'];
            $product->is_community_uploaded = $request->boolean('is_community_uploaded', $product->is_community_uploaded);
            $product->is_certification = $requiresCertification;
            $product->save();

            $this->postService->persistProductStory($product, $request, $validated, $storyMedia);
            $this->syncListingTags($product, $validated);

            return response()->json([
                'success' => true,
                'message' => 'Jewellery product updated successfully.',
                'data' => ['product' => $this->productPayload($product->fresh(['post.mediaItems', 'mediaItems', 'tags']))],
            ]);
        } catch (ValidationException $e) {
            return response()->json(['success' => false, 'message' => 'Validation failed', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            Log::error('Jewellery product update failed', ['error' => $e->getMessage(), 'product_id' => $id, 'user_id' => Auth::id()]);

            return response()->json(['success' => false, 'message' => 'Failed to update jewellery product: '.$e->getMessage()], 500);
        }
    }

    public function updateCustom(Request $request, int $id): JsonResponse
    {
        try {
            $product = Product::with(['post.mediaItems', 'mediaItems'])->findOrFail($id);

            if ($product->user_id !== Auth::id()) {
                return response()->json(['success' => false, 'message' => 'You do not have permission to update this product'], 403);
            }

            if (! $product->isCustomListing()) {
                return response()->json(['success' => false, 'message' => 'This product is not a custom listing.'], 422);
            }

            $validated = $this->validateCustomProduct($request, requireProductMedia: false);
            $mediaStorage = new ProductMediaStorage;

            if ($request->hasFile('product_media')) {
                $product->syncMediaCollection(
                    Media::COLLECTION_PRODUCT,
                    $this->storeProductMedia($request, $mediaStorage, $validated)
                );
            }

            $storyMedia = $this->postService->storeStoryMedia($request, $validated);

            $metaData = is_string($product->meta_data)
                ? (json_decode($product->meta_data, true) ?? [])
                : (is_array($product->meta_data) ? $product->meta_data : []);
            $metaData['description'] = $validated['description'] ?? '';

            $product->name = $validated['name'];
            if ($request->filled('category_slug') || $request->filled('category_id')) {
                $categoryId = Product::resolveCategoryIdFromRequest($request, false);
                if ($categoryId !== null) {
                    $product->category_id = $categoryId;
                }
            }
            $product->meta_data = json_encode($metaData);
            $product->price = $validated['price'];
            $product->is_community_uploaded = $request->boolean('is_community_uploaded', $product->is_community_uploaded);
            $product->save();

            $this->postService->persistProductStory($product, $request, $validated, $storyMedia);

            return response()->json([
                'success' => true,
                'message' => 'Custom product updated successfully.',
                'data' => ['product' => $this->productPayload($product->fresh(['post.mediaItems', 'mediaItems']))],
            ]);
        } catch (ValidationException $e) {
            return response()->json(['success' => false, 'message' => 'Validation failed', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            Log::error('Custom product update failed', ['error' => $e->getMessage(), 'product_id' => $id, 'user_id' => Auth::id()]);

            return response()->json(['success' => false, 'message' => 'Failed to update custom product: '.$e->getMessage()], 500);
        }
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, array{url: string, type: string}>
     */
    private function storeProductMedia(Request $request, ProductMediaStorage $mediaStorage, array $validated): array
    {
        if (! $request->hasFile('product_media')) {
            return [];
        }

        $type = $validated['product_media_input'] ?? 'auto';

        return $mediaStorage->storeMany($request->file('product_media', []), $type);
    }

    private function applyProductMediaFileRules(
        array &$rules,
        Request $request,
        string $field,
        string $inputKey,
        int $maxKilobytes = 102400,
    ): void {
        $imageMimes = 'jpeg,png,jpg,gif,webp';
        $videoMimes = 'mp4,mov,quicktime,webm,avi';
        $input = $request->input($inputKey, 'auto');
        $imageMax = min($maxKilobytes, 10240);

        if ($input === 'video') {
            $rules[$field.'.*'] = ['file', 'mimes:'.$videoMimes, 'max:'.$maxKilobytes];
        } elseif ($input === 'image') {
            $rules[$field.'.*'] = ['file', 'image', 'mimes:'.$imageMimes, 'max:'.$imageMax];
        } else {
            $rules[$field.'.*'] = ['file', 'mimes:'.$imageMimes.','.$videoMimes, 'max:'.$maxKilobytes];
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function validateJewelleryProduct(Request $request, bool $requireProductMedia): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'min:0'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('status', 1)],
            'category_slug' => ['nullable', 'string', 'max:64', Rule::exists('categories', 'slug')->where('status', 1)],
            'product_story' => ['nullable', 'string', 'max:5000'],
            'story_content_type' => ['nullable', 'string', Rule::in(StoryContentType::keys())],
            'product_media_input' => ['nullable', Rule::in(['image', 'video', 'auto'])],
            'story_media_input' => ['nullable', Rule::in(['image', 'video', 'auto'])],
            'content_media_input' => ['nullable', Rule::in(['image', 'video', 'auto'])],
            'is_community_uploaded' => ['sometimes', 'boolean'],
            'publish_to_feed' => ['sometimes', 'boolean'],
            'create_post' => ['sometimes', 'boolean'],
            'story_media' => ['nullable', 'array'],
            'content_media' => ['nullable', 'array'],
            'goldType' => ['nullable', 'string', 'in:rose,yellow,white'],
            'goldKarat' => ['nullable', 'string', 'in:10K,14K,18K'],
            'goldPlating' => ['nullable', 'string', 'in:none,yellow,white,rose'],
            'metalType' => ['required', 'string', 'in:gold,silver,platinum'],
            'stoneType' => ['required', 'string', 'in:diamond,moissanite,sapphire,none'],
            'diamondShape' => ['nullable', 'string', 'max:64'],
            'quality' => ['nullable', 'string', 'in:good,premium,excellent'],
            'centerStoneCarat' => ['nullable', 'numeric', 'min:0'],
            'sideStoneCarat' => ['nullable', 'numeric', 'min:0'],
            'ringSize' => ['nullable', 'numeric', 'min:0'],
            'weight' => ['nullable', 'numeric', 'min:0'],
            'lengthInches' => ['nullable', 'numeric', 'min:0'],
            'royalties' => ['nullable', 'numeric', 'min:0'],
            'commission' => ['nullable', 'numeric', 'min:0'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer', 'exists:tags,id'],
        ];

        $rules['product_media'] = $requireProductMedia
            ? ['required', 'array', 'min:1']
            : ['nullable', 'array'];

        $this->applyProductMediaFileRules($rules, $request, 'product_media', 'product_media_input');
        $this->postService->applyStoryMediaFileRules($rules, $request, 'story_media', 'story_media_input');
        $this->postService->applyStoryMediaFileRules($rules, $request, 'content_media', 'content_media_input');

        $validated = $request->validate($rules);

        if (($validated['metalType'] ?? '') === 'platinum' && ! in_array($validated['stoneType'] ?? '', ['diamond', 'none'], true)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'stoneType' => ['Platinum is only available with diamond or with no stone.'],
            ]);
        }

        return $validated;
    }

    /**
     * @return array<string, mixed>
     */
    private function validateCustomProduct(Request $request, bool $requireProductMedia): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'min:0'],
            'product_story' => ['nullable', 'string', 'max:5000'],
            'story_content_type' => ['nullable', 'string', Rule::in(StoryContentType::keys())],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('status', 1)],
            'category_slug' => ['nullable', 'string', 'max:64', Rule::exists('categories', 'slug')->where('status', 1)],
            'product_media_input' => ['nullable', Rule::in(['image', 'video', 'auto'])],
            'story_media_input' => ['nullable', Rule::in(['image', 'video', 'auto'])],
            'content_media_input' => ['nullable', Rule::in(['image', 'video', 'auto'])],
            'is_community_uploaded' => ['sometimes', 'boolean'],
            'publish_to_feed' => ['sometimes', 'boolean'],
            'create_post' => ['sometimes', 'boolean'],
            'story_media' => ['nullable', 'array'],
            'content_media' => ['nullable', 'array'],
        ];

        $rules['product_media'] = $requireProductMedia
            ? ['required', 'array', 'min:1']
            : ['nullable', 'array'];

        $this->applyProductMediaFileRules($rules, $request, 'product_media', 'product_media_input');
        $this->postService->applyStoryMediaFileRules($rules, $request, 'story_media', 'story_media_input');
        $this->postService->applyStoryMediaFileRules($rules, $request, 'content_media', 'content_media_input');

        return $request->validate($rules);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateListingProduct(Request $request, bool $requireProductMedia): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'min:0'],
            'base_price' => ['nullable', 'numeric', 'min:0'],
            'labor_cost' => ['nullable', 'numeric', 'min:0'],
            'materials_cost' => ['nullable', 'numeric', 'min:0'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('status', 1)],
            'category_slug' => ['nullable', 'string', 'max:64', Rule::exists('categories', 'slug')->where('status', 1)],
            'custom_fields' => ['nullable', 'array', 'max:50'],
            'custom_fields.*.label' => ['nullable', 'string', 'max:120'],
            'custom_fields.*.value' => ['nullable', 'string', 'max:500'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer', 'exists:tags,id'],
            'product_story' => ['nullable', 'string', 'max:5000'],
            'story_content_type' => ['nullable', 'string', Rule::in(StoryContentType::keys())],
            'product_media_input' => ['nullable', Rule::in(['image', 'video', 'auto'])],
            'story_media_input' => ['nullable', Rule::in(['image', 'video', 'auto'])],
            'content_media_input' => ['nullable', Rule::in(['image', 'video', 'auto'])],
            'is_community_uploaded' => ['sometimes', 'boolean'],
            'publish_to_feed' => ['sometimes', 'boolean'],
            'create_post' => ['sometimes', 'boolean'],
            'story_media' => ['nullable', 'array'],
            'content_media' => ['nullable', 'array'],
            'delete_media_ids' => ['nullable', 'array'],
            'delete_media_ids.*' => ['integer', 'min:1'],
            'delete_images' => ['nullable', 'array'],
            'delete_images.*' => ['string', 'max:255'],
            'delete_story_media_ids' => ['nullable', 'array'],
            'delete_story_media_ids.*' => ['integer', 'min:1'],
            'delete_story_images' => ['nullable', 'array'],
            'delete_story_images.*' => ['string', 'max:255'],
        ];

        $rules['product_media'] = $requireProductMedia
            ? ['required', 'array', 'min:1']
            : ['nullable', 'array'];

        // SPA listing create: 10MB max for product + story media (image or video).
        $this->applyProductMediaFileRules($rules, $request, 'product_media', 'product_media_input', 10240);
        $this->postService->applyStoryMediaFileRules($rules, $request, 'story_media', 'story_media_input', false, 10240);
        $this->postService->applyStoryMediaFileRules($rules, $request, 'content_media', 'content_media_input', false, 10240);

        $validated = $request->validate($rules);
        $validated['custom_fields'] = $this->normalizeCustomFields($validated['custom_fields'] ?? []);

        return $validated;
    }

    /**
     * @param  array<int, mixed>  $fields
     * @return list<array{label: string, value: string}>
     */
    private function normalizeCustomFields(array $fields): array
    {
        $normalized = [];

        foreach ($fields as $field) {
            if (! is_array($field)) {
                continue;
            }

            $label = trim((string) ($field['label'] ?? ''));
            $value = trim((string) ($field['value'] ?? ''));

            if ($label === '' && $value === '') {
                continue;
            }

            if ($label === '' || $value === '') {
                continue;
            }

            $normalized[] = [
                'label' => mb_substr($label, 0, 120),
                'value' => mb_substr($value, 0, 500),
            ];
        }

        return $normalized;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function listingMetaFromValidated(array $validated): array
    {
        $meta = [
            'listing_format' => 'appendable',
            'description' => $validated['description'] ?? '',
            'custom_fields' => $validated['custom_fields'] ?? [],
        ];

        foreach (['base_price', 'labor_cost', 'materials_cost'] as $priceKey) {
            if (array_key_exists($priceKey, $validated) && $validated[$priceKey] !== null && $validated[$priceKey] !== '') {
                $meta[$priceKey] = (float) $validated[$priceKey];
            }
        }

        return $meta;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function syncListingTags(Product $product, array $validated): void
    {
        if (! array_key_exists('tag_ids', $validated)) {
            return;
        }

        $tagIds = array_values(array_unique(array_filter(
            array_map('intval', $validated['tag_ids'] ?? []),
            fn (int $id) => $id > 0
        )));

        $syncData = [];
        foreach ($tagIds as $tagId) {
            $syncData[$tagId] = ['source' => 'manual'];
        }

        $product->tags()->sync($syncData);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function jewelleryMetaFromValidated(array $validated): array
    {
        $center = (float) ($validated['centerStoneCarat'] ?? 0);
        $side = (float) ($validated['sideStoneCarat'] ?? 0);

        $requiresCertification = Product::isCertificationRequiredForStoneType($validated['stoneType'] ?? null);

        $meta = [
            'ringSize' => number_format((float) ($validated['ringSize'] ?? 7), 1, '.', ''),
            'metalType' => $validated['metalType'],
            'stoneType' => $validated['stoneType'],
            'is_certification' => $requiresCertification ? 1 : 0,
            'goldKarat' => $validated['goldKarat'] ?? '14K',
            'goldType' => $validated['goldType'] ?? 'rose',
            'quality' => $validated['quality'] ?? 'good',
            'diamondShape' => $validated['diamondShape'] ?? 'Round',
            'centerStoneCarat' => $center,
            'sideStoneCarat' => $side,
            'totalCaratWeight' => $center + $side,
            'weight' => $validated['weight'] ?? null,
            'lengthInches' => $validated['lengthInches'] ?? null,
            'royalties' => $validated['royalties'] ?? 0,
            'commission' => $validated['commission'] ?? 0,
        ];

        if (($validated['metalType'] ?? '') === 'silver') {
            $meta['goldPlating'] = $validated['goldPlating'] ?? 'none';
        }

        return $meta;
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<\App\Models\Product>  $query
     */
    private function applyDatePresetFilter($query, string $preset): void
    {
        $preset = strtolower(trim($preset));
        if ($preset === '' || $preset === 'all') {
            return;
        }

        $now = now();

        match ($preset) {
            'today' => $query->whereDate('products.updated_at', $now->toDateString()),
            'week' => $query->where('products.updated_at', '>=', $now->copy()->startOfWeek()),
            'month' => $query->where('products.updated_at', '>=', $now->copy()->startOfMonth()),
            'year' => $query->where('products.updated_at', '>=', $now->copy()->startOfYear()),
            'last_30_days', '30_days' => $query->where('products.created_at', '>=', $now->copy()->subDays(30)->startOfDay()),
            'last_3_months', '3_months' => $query->where('products.created_at', '>=', $now->copy()->subMonths(3)->startOfDay()),
            'last_6_months', '6_months' => $query->where('products.created_at', '>=', $now->copy()->subMonths(6)->startOfDay()),
            default => null,
        };
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<\App\Models\Product>  $query
     */
    private function applyManagementSort($query, string $sortBy, string $sortDir): void
    {
        $dir = $sortDir === 'asc' ? 'asc' : 'desc';

        match ($sortBy) {
            'name' => $query->orderBy('products.name', $dir),
            'price' => $query->orderBy('products.price', $dir),
            'sales', 'order_items_count' => $query->orderBy('order_items_count', $dir),
            'created_at', 'created' => $query->orderBy('products.created_at', $dir),
            'status' => $query->orderBy('products.is_active', $dir),
            default => $query->orderBy('products.updated_at', $dir),
        };

        $query->orderBy('products.id', 'desc');
    }

    /**
     * Compact row for artisan product-management table.
     *
     * @return array<string, mixed>
     */
    private function managementListItem(Product $product): array
    {
        $imageUrlService = new ImageUrlService;
        $product->loadMissing(['category.parent', 'mediaItems']);

        $categoryLabel = $product->resolvedProductTypeLabel()
            ?: ($product->category?->name ?: '—');

        $dateSource = $product->updated_at ?? $product->created_at;
        $isActive = (bool) $product->is_active;

        return [
            'id' => $product->id,
            'name' => $product->name ?? 'Untitled',
            'image' => $imageUrlService->getProductImageUrl($product),
            'price' => $product->isCustomListing()
                ? round((float) ($product->price ?? 0), 2)
                : round((float) $product->getDisplayPrice(), 2),
            'sales' => (int) ($product->order_items_count ?? 0),
            'category' => $categoryLabel,
            'date' => $dateSource?->format('d/m/Y'),
            'created_at' => $product->created_at?->toIso8601String(),
            'updated_at' => $product->updated_at?->toIso8601String(),
            'status' => $isActive ? 'Active' : 'Paused',
            'is_active' => $isActive,
            'is_community_uploaded' => (bool) $product->is_community_uploaded,
            ...$product->fabricationTypeForApi(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function productPayload(Product $product): array
    {
        $imageUrlService = new ImageUrlService;
        $product->loadMissing(['post.mediaItems', 'mediaItems', 'category']);

        $meta = is_string($product->meta_data)
            ? (json_decode($product->meta_data, true) ?? [])
            : ($product->meta_data ?? []);

        $listing = $product->mediaItems
            ->where('collection', Media::COLLECTION_PRODUCT)
            ->sortBy('sort_order')
            ->values()
            ->map(function (Media $item) use ($imageUrlService) {
                $path = (string) $item->path;
                $pathForName = parse_url($path, PHP_URL_PATH) ?: $path;

                return [
                    'id' => $item->id,
                    'url' => $imageUrlService->getImageUrl($path),
                    'type' => $item->type ?: 'image',
                    'file' => basename((string) $pathForName),
                ];
            })
            ->all();

        if ($listing === []) {
            $listing = ProductMediaStorage::entriesForApi($product->getLegacyMediaMap(Media::COLLECTION_PRODUCT));
        }

        $feed = $product->feedContentForApi();
        $firstListing = $listing[0] ?? null;
        $storyFields = PostService::storyFieldsForForm($product);

        return [
            'id' => $product->id,
            'name' => $product->name,
            'description' => $meta['description'] ?? '',
            'custom_fields' => is_array($meta['custom_fields'] ?? null) ? $meta['custom_fields'] : [],
            'meta_data' => Product::metaDataForApiResponse($meta),
            'image' => $firstListing
                ? $firstListing['url']
                : $imageUrlService->getProductImageUrl($product),
            'images' => array_column($listing, 'url'),
            'media' => $listing,
            'product_story' => $storyFields['product_story'],
            'story_content_type' => $storyFields['story_content_type'],
            'story_content_type_label' => $storyFields['story_content_type_label'],
            'story_media' => $feed['content_media'],
            'content_media' => $feed['content_media'],
            'content_media_entries' => $feed['content_media_entries'] ?? [],
            'price' => $product->price,
            'category_id' => $product->category_id,
            'root_category_id' => $product->category?->parent_id ?: $product->category_id,
            'product_category' => $product->resolvedRootCategorySlug(),
            'category' => Product::categoryForApi($product->category),
            'category_parent' => $product->category?->relationLoaded('parent') && $product->category->parent
                ? Product::categoryForApi($product->category->parent)
                : ($product->category?->parent
                    ? Product::categoryForApi($product->category->parent)
                    : null),
            'product_type' => Product::productTypeForApi($product->category),
            'product_type_label' => $product->resolvedProductTypeLabel(),
            'is_custom_listing' => $product->isCustomListing(),
            ...$product->fabricationTypeForApi(),
            'product_media_input' => $firstListing['type'] ?? 'image',
            'story_media_input' => $storyFields['story_media_input'],
            'content_media_input' => $feed['content_media_input'],
            'publish_to_feed' => $storyFields['publish_to_feed'],
            'create_post' => $storyFields['publish_to_feed'],
            'has_post' => $storyFields['publish_to_feed'],
            'post_id' => $product->post?->id,
            'is_active' => (bool) $product->is_active,
            'is_community_uploaded' => (bool) $product->is_community_uploaded,
            'is_certification' => $product->certificationIsRequired(),
            'sales' => (int) ($product->order_items_count ?? 0),
            'tags' => $product->relationLoaded('tags')
                ? $product->tags->map(fn ($tag) => [
                    'id' => $tag->id,
                    'name' => $tag->name,
                    'slug' => $tag->slug,
                ])->values()->all()
                : [],
            'created_at' => $product->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $product->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
