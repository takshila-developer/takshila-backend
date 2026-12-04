<?php

namespace App\Http\Controllers\Api;

use App\Hub\HubEvents;
use App\Models\Cart;
use App\Models\Product;
use App\Services\CartProductOptionsService;
use App\Services\Design\Studio\StudioContentPolicy;
use App\Services\Design\Studio\StudioPack;
use App\Services\ImageUrlService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class CartController extends SavedProductItemController
{
    public function index(Request $request): JsonResponse
    {
        try {
            $cartItems = Cart::with('product.category')
                ->where('user_id', $request->user()->id)
                ->where('status', 'active')
                ->latest()
                ->get();

            return $this->listResponse($cartItems, 'cart_items');
        } catch (\Exception $e) {
            Log::error('Get cart API error: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch cart items',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $request->validate($this->addRules());

            $product = Product::findOrFail($request->product_id);
            if ($response = $this->validateProduct($product)) {
                return $response;
            }

            $blocked = StudioContentPolicy::refusalForProduct($product);
            if ($blocked !== null) {
                return response()->json([
                    'success' => false,
                    'message' => StudioPack::refusalText($blocked),
                    'code' => $blocked,
                ], 422);
            }

            $user = Auth::user();
            $resolved = (new CartProductOptionsService())->resolve($product, $request);

            Cart::where('user_id', $user->id)
                ->where('product_id', $product->id)
                ->where('status', 'active')
                ->delete();

            $cartItem = Cart::create([
                'user_id' => $user->id,
                'product_id' => $product->id,
                'product_options' => $resolved['product_options'],
                'quantity' => $request->quantity ?? 1,
                'amount' => $resolved['amount'],
                'status' => 'active',
            ]);

            app(HubEvents::class)->send('cart_item_added', $user, [
                'product_id' => (string) $product->id,
                'name' => $product->name,
                'price' => round((float) $resolved['amount'], 2),
            ], $request);

            $payload = $this->formatAddedItem(
                $cartItem,
                $product,
                $resolved['amount'],
                new ImageUrlService(),
                'cart_item'
            );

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
            Log::error('Add to cart API error: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to add product to cart',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        try {
            $user = Auth::user();

            $cartItem = Cart::where('id', $id)
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->first();

            if (! $cartItem) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cart item not found',
                ], 404);
            }

            $product = Product::find($cartItem->product_id);
            $productName = $product ? $product->name : 'Unknown Product';
            $cartItem->delete();

            app(HubEvents::class)->send('cart_item_removed', $user, [
                'product_id' => (string) $cartItem->product_id,
                'name' => $product?->name,
                'price' => round((float) $cartItem->amount, 2),
            ], request());

            return response()->json([
                'success' => true,
                'message' => 'Product removed from cart successfully',
                'data' => [
                    'removed_item_id' => $id,
                    'product_name' => $productName,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('Remove from cart API error: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to remove product from cart',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    protected function addedMessage(): string
    {
        return 'Product added to cart successfully';
    }

    protected function deleteByIds(array $ids): void
    {
        Cart::whereIn('id', $ids)->delete();
    }
}
