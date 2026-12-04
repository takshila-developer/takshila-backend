<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Product;
use App\Services\CartProductOptionsService;
use App\Services\ImageUrlService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

abstract class SavedProductItemController extends Controller
{
    protected function addRules(): array
    {
        return [
            'product_id' => ['required', Rule::exists('products', 'id')->whereNull('deleted_at')],
            'metalType' => 'nullable|string|in:gold,silver,platinum',
            'stoneType' => 'nullable|string|in:diamond,moissanite,sapphire,none',
            'goldType' => 'nullable|string|in:rose,yellow,white',
            'goldKarat' => 'nullable|string|in:10K,14K,18K',
            'goldPlating' => 'nullable|string|in:none,yellow,white,rose',
            'ringSize' => 'nullable|numeric|min:3|max:13.5',
            'weight' => 'nullable|numeric|min:0',
            'quality' => 'nullable|string|in:moissanites,lab_diamond_premium,lab_diamond_excellent,good,premium,excellent',
            'diamondShape' => 'nullable|string',
            'centerStoneCarat' => 'nullable|numeric|min:0',
            'sideStoneCarat' => 'nullable|numeric|min:0',
            'totalCaratWeight' => 'nullable|numeric|min:0',
            'quantity' => 'sometimes|integer|min:1|max:10',
        ];
    }

    protected function validateProduct(Product $product): ?JsonResponse
    {
        if (! $product->is_active || ! $product->isVisibleTo(Auth::user())) {
            return response()->json([
                'success' => false,
                'message' => 'Product is not available',
            ], 404);
        }

        if (empty($product->name) || trim($product->name) === '') {
            return response()->json([
                'success' => false,
                'message' => 'Please assign a name to your product before purchasing.',
            ], 422);
        }

        return null;
    }

    protected function formatListItem(Model $item, ImageUrlService $imageUrlService): ?array
    {
        $product = $item->product;
        if (! $product) {
            return null;
        }

        $product->loadMissing('user', 'category');
        $metaData = json_decode($product->meta_data ?? '{}', true) ?? [];
        $designer = $product->user;

        return [
            'id' => $item->id,
            'product_id' => $item->product_id,
            'quantity' => $item->quantity ?? 1,
            'amount' => $item->amount,
            'status' => $item->status ?? null,
            'product_options' => $item->product_options ?? [],
            'created_at' => $item->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $item->updated_at->format('Y-m-d H:i:s'),
            'product' => [
                'id' => $product->id,
                'name' => $product->name ?? 'Untitled',
                'description' => $metaData['description'] ?? '',
                'image' => $imageUrlService->getProductImageUrl($product),
                'images' => array_values($imageUrlService->getProductImageUrls($product)),
                'price' => $product->getDisplayPrice(),
                'is_community_uploaded' => $product->is_community_uploaded ?? false,
                'product_type' => Product::productTypeForApi($product->category),
                'designer' => $designer ? [
                    'id' => $designer->id,
                    'name' => $designer->name,
                    'username' => $designer->username,
                    'avatar' => $designer->avatar ? $imageUrlService->getImageUrl($designer->avatar) : null,
                ] : null,
            ],
        ];
    }

    protected function formatAddedItem(Model $item, Product $product, float $amount, ImageUrlService $imageUrlService, string $itemKey): array
    {
        $product->loadMissing('user', 'category');
        $designer = $product->user;

        return [
            'success' => true,
            'message' => $this->addedMessage(),
            'data' => [
                $itemKey => [
                    'id' => $item->id,
                    'product_id' => $item->product_id,
                    'quantity' => $item->quantity ?? 1,
                    'amount' => $item->amount,
                    'status' => $item->status ?? null,
                    'product_options' => $item->product_options,
                    'created_at' => $item->created_at->format('Y-m-d H:i:s'),
                ],
                'product' => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'image' => $imageUrlService->getProductImageUrl($product),
                    'product_type' => Product::productTypeForApi($product->category),
                    'price' => $amount,
                    'designer' => $designer ? [
                        'id' => $designer->id,
                        'name' => $designer->name,
                        'username' => $designer->username,
                        'avatar' => $designer->avatar ? $imageUrlService->getImageUrl($designer->avatar) : null,
                    ] : null,
                ],
            ],
        ];
    }

    protected function listResponse(Collection $items, string $itemsKey): JsonResponse
    {
        $imageUrlService = new ImageUrlService();

        $formatted = $items->filter(fn ($item) => $item->product !== null)
            ->map(fn ($item) => $this->formatListItem($item, $imageUrlService))
            ->filter()
            ->values();

        $deletedIds = $items->filter(fn ($item) => $item->product === null)->pluck('id');
        if ($deletedIds->isNotEmpty()) {
            $this->deleteByIds($deletedIds->all());
        }

        return response()->json([
            'success' => true,
            'data' => [
                $itemsKey => $formatted,
                'summary' => [
                    'total_items' => $formatted->count(),
                    'total_amount' => round($formatted->sum('amount'), 2),
                    'currency' => 'USD',
                ],
            ],
        ]);
    }

    abstract protected function addedMessage(): string;

    /**
     * @param  list<int>  $ids
     */
    abstract protected function deleteByIds(array $ids): void;
}
