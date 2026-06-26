<?php

namespace App\Http\Controllers\Api\Artisan;

use App\Http\Controllers\Controller;
use App\Models\Product;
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
    public function storeCustom(Request $request): JsonResponse
    {
        try {
            $validated = $this->validateCustomProduct($request, requireProductMedia: true);

            $mediaStorage = new ProductMediaStorage();
            $productMedia = $mediaStorage->storeMany(
                $request->file('product_media', []),
                $validated['product_media_input']
            );

            $contentMedia = [];
            if ($request->hasFile('content_media')) {
                $contentMedia = $mediaStorage->storeManyWithPrefix(
                    $request->file('content_media', []),
                    $validated['content_media_input'] ?? 'image',
                    'content'
                );
            }

            $metaData = [
                'description' => $validated['description'] ?? '',
                'content_media' => $contentMedia,
            ];

            $product = Product::create([
                'name' => $validated['name'],
                'user_id' => Auth::id(),
                'product_category' => filled($validated['product_category'] ?? null) ? $validated['product_category'] : null,
                'product_type' => $validated['product_type'],
                'product_type_id' => null,
                'content_type' => filled($validated['content_type'] ?? null) ? $validated['content_type'] : null,
                'media_input' => $validated['product_media_input'],
                'content_media_input' => $contentMedia !== [] ? ($validated['content_media_input'] ?? 'image') : null,
                'meta_data' => json_encode($metaData),
                'images' => json_encode($productMedia),
                'price' => $validated['price'],
                'is_community_uploaded' => $request->boolean('is_community_uploaded', true),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Custom product created successfully.',
                'data' => [
                    'product' => $this->productPayload($product),
                ],
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Custom product create failed', [
                'error' => $e->getMessage(),
                'user_id' => Auth::id(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to create custom product: '.$e->getMessage(),
            ], 500);
        }
    }

    public function updateCustom(Request $request, int $id): JsonResponse
    {
        try {
            $product = Product::findOrFail($id);

            if ($product->user_id !== Auth::id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to update this product',
                ], 403);
            }

            if (! $product->isCustomListing()) {
                return response()->json([
                    'success' => false,
                    'message' => 'This product is not a custom listing.',
                ], 422);
            }

            $validated = $this->validateCustomProduct($request, requireProductMedia: false);

            $mediaStorage = new ProductMediaStorage();

            if ($request->hasFile('product_media')) {
                $product->images = json_encode($mediaStorage->storeMany(
                    $request->file('product_media', []),
                    $validated['product_media_input']
                ));
            }

            $metaData = is_string($product->meta_data)
                ? (json_decode($product->meta_data, true) ?? [])
                : (is_array($product->meta_data) ? $product->meta_data : []);

            if ($request->hasFile('content_media')) {
                $metaData['content_media'] = $mediaStorage->storeManyWithPrefix(
                    $request->file('content_media', []),
                    $validated['content_media_input'] ?? 'image',
                    'content'
                );
                $product->content_media_input = $validated['content_media_input'] ?? 'image';
            }

            $metaData['description'] = $validated['description'] ?? '';

            $product->name = $validated['name'];
            $product->product_type = $validated['product_type'];
            $product->content_type = filled($validated['content_type'] ?? null) ? $validated['content_type'] : null;
            $product->product_category = filled($validated['product_category'] ?? null) ? $validated['product_category'] : null;
            $product->media_input = $validated['product_media_input'];
            if (! $request->hasFile('content_media')) {
                $product->content_media_input = filled($validated['content_media_input'] ?? null)
                    ? $validated['content_media_input']
                    : $product->content_media_input;
            }
            $product->meta_data = json_encode($metaData);
            $product->price = $validated['price'];
            $product->is_community_uploaded = $request->boolean('is_community_uploaded', $product->is_community_uploaded);
            $product->save();

            return response()->json([
                'success' => true,
                'message' => 'Custom product updated successfully.',
                'data' => [
                    'product' => $this->productPayload($product->fresh()),
                ],
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Custom product update failed', [
                'error' => $e->getMessage(),
                'product_id' => $id,
                'user_id' => Auth::id(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update custom product: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function validateCustomProduct(
        Request $request,
        bool $requireProductMedia,
    ): array {
        $imageMimes = 'jpeg,png,jpg,gif,webp';
        $videoMimes = 'mp4,mov,quicktime,webm,avi';

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'product_type' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'content_type' => ['nullable', 'string', 'max:255'],
            'product_category' => ['nullable', 'string', 'max:255'],
            'product_media_input' => ['required', Rule::in(['image', 'video'])],
            'content_media_input' => ['nullable', Rule::in(['image', 'video'])],
            'is_community_uploaded' => ['sometimes', 'boolean'],
            'content_media' => ['nullable', 'array'],
        ];

        $rules['product_media'] = $requireProductMedia
            ? ['required', 'array', 'min:1']
            : ['nullable', 'array'];

        if ($request->input('product_media_input') === 'video') {
            $rules['product_media.*'] = ['file', 'mimes:'.$videoMimes, 'max:102400'];
        } else {
            $rules['product_media.*'] = ['file', 'image', 'mimes:'.$imageMimes, 'max:10240'];
        }

        if ($request->input('content_media_input') === 'video') {
            $rules['content_media.*'] = ['file', 'mimes:'.$videoMimes, 'max:102400'];
        } else {
            $rules['content_media.*'] = ['file', 'image', 'mimes:'.$imageMimes, 'max:10240'];
        }

        return $request->validate($rules);
    }

    /**
     * @return array<string, mixed>
     */
    private function productPayload(Product $product): array
    {
        $imageUrlService = new ImageUrlService();
        $decodedImages = is_string($product->images)
            ? (json_decode($product->images, true) ?? [])
            : ($product->images ?? []);

        $meta = is_string($product->meta_data)
            ? (json_decode($product->meta_data, true) ?? [])
            : ($product->meta_data ?? []);

        $contentMediaRaw = is_array($meta['content_media'] ?? null) ? $meta['content_media'] : [];
        $productMediaUrls = ProductMediaStorage::urlsForApi($decodedImages);
        $contentMediaUrls = ProductMediaStorage::urlsForApi($contentMediaRaw);

        $firstPath = ProductMediaStorage::entryUrl(
            $decodedImages['media_1'] ?? $decodedImages['image_1'] ?? reset($decodedImages)
        );

        return [
            'id' => $product->id,
            'name' => $product->name,
            'description' => $meta['description'] ?? '',
            'image' => $imageUrlService->getImageUrl($firstPath ?: 'default.jpg'),
            'images' => $productMediaUrls,
            'content_media' => $contentMediaUrls,
            'price' => $product->price,
            'product_category' => $product->product_category,
            'product_type' => $product->product_type,
            'product_type_label' => $product->product_type,
            'content_type' => $product->content_type,
            'product_media_input' => $product->media_input,
            'content_media_input' => $product->content_media_input,
            'media_input' => $product->media_input,
            'is_community_uploaded' => $product->is_community_uploaded,
            'created_at' => $product->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
