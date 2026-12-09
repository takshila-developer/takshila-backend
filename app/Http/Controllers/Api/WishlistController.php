<?php

namespace App\Http\Controllers\Api;

use App\Models\Product;
use App\Models\Wishlist;
use App\Services\CartProductOptionsService;
use App\Services\ImageUrlService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class WishlistController extends SavedProductItemController
{
    public function index(Request $request): JsonResponse
    {
        try {
            $wishlistItems = Wishlist::with(['product.category', 'product.user'])
                ->where('user_id', $request->user()->id)
                ->latest()
                ->get();

            return $this->listResponse($wishlistItems, 'wishlist_items');
        } catch (\Exception $e) {
            Log::error('Get wishlist API error: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch wishlist items',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $request->validate($this->addRules());

            $product = Product::with(['category', 'user'])->findOrFail($request->product_id);
            if ($response = $this->validateProduct($product)) {
                return $response;
            }

            $user = Auth::user();
            $resolved = (new CartProductOptionsService())->resolve($product, $request, strict: false);

            $wishlistItem = Wishlist::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'product_id' => $product->id,
                ],
                [
                    'product_options' => $resolved['product_options'],
                    'amount' => $resolved['amount'],
                ]
            );

            $payload = $this->formatAddedItem(
                $wishlistItem,
                $product,
                $resolved['amount'],
                new ImageUrlService(),
                'wishlist_item'
            );
            $payload['message'] = 'Product added to wishlist successfully';

            return response()->json($payload, 201);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found',
            ], 404);
        } catch (\Exception $e) {
            Log::error('Add to wishlist API error: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to add product to wishlist',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        try {
            $user = Auth::user();

            $wishlistItem = Wishlist::where('id', $id)
                ->where('user_id', $user->id)
                ->first();

            if (! $wishlistItem) {
                return response()->json([
                    'success' => false,
                    'message' => 'Wishlist item not found',
                ], 404);
            }

            $product = Product::find($wishlistItem->product_id);
            $productName = $product ? $product->name : 'Unknown Product';
            $wishlistItem->delete();

            return response()->json([
                'success' => true,
                'message' => 'Product removed from wishlist successfully',
                'data' => [
                    'removed_item_id' => $id,
                    'product_name' => $productName,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Remove from wishlist API error: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to remove product from wishlist',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    protected function addedMessage(): string
    {
        return 'Product added to wishlist successfully';
    }

    protected function deleteByIds(array $ids): void
    {
        Wishlist::whereIn('id', $ids)->delete();
    }
}
