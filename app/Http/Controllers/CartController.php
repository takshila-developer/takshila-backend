<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\JewelryCalculationService;

class CartController extends Controller
{
    public function add(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'goldType' => 'nullable|string',
            'goldKarat' => 'nullable|string',
            'ringSize' => 'nullable|string',
            'quality' => 'nullable|string',
            'diamondShape' => 'nullable|string',
            'centerStoneCarat' => 'nullable|numeric',
            'totalCaratWeight' => 'nullable|numeric',
        ]);

        $product = Product::findOrFail($request->product_id);

        // Validate that product name is set and not 'N/A'
        if (empty($product->name) || trim($product->name) === '' || trim($product->name) === 'N/A') {
            return response()->json([
                'success' => false,
                'message' => 'Please assign a name to your product before purchasing.'
            ], 422);
        }

        $user = Auth::user();


        // Prepare product options from customer selections
        $productOptions = [];
        $calculatedPrice = $product->getDisplayPrice(); // Use dynamic pricing as default

        // Get customer specifications if provided
        $customerSpecs = $request->only([
            'goldType',
            'goldKarat',
            'ringSize',
            'quality',
            'diamondShape',
            'centerStoneCarat',
            'totalCaratWeight'
        ]);

        // Filter out empty values
        $customerSpecs = array_filter($customerSpecs, function ($value) {
            return $value !== null && $value !== '';
        });

        if (!empty($customerSpecs)) {
            // Customer provided selections, calculate price
            $calculationService = new JewelryCalculationService();

            // Ensure ring size is in decimal format (e.g., "3.0", "7.5")
            $ringSize = isset($customerSpecs['ringSize'])
                ? number_format((float) $customerSpecs['ringSize'], 1, '.', '')
                : '1.0';

            $calculationData = [
                'ringSize' => $ringSize,
                'goldKarat' => $customerSpecs['goldKarat'] ?? '14K',
                'goldType' => $customerSpecs['goldType'] ?? 'yellow',
                'totalCaratWeight' => floatval($customerSpecs['totalCaratWeight'] ?? 1.0),
                'quality' => $customerSpecs['quality'] ?? 'good'
            ];

            $calculationResult = $calculationService->calculatePrice($calculationData);

            if ($calculationResult['success']) {
                $calculatedPrice = $calculationResult['totalPrice'];
                $productOptions = array_merge($customerSpecs, [
                    'calculatedPrice' => $calculatedPrice,
                    'commission' => $calculationResult['commission'],
                    'qualityCost' => $calculationResult['qualityCost'],
                    'metalCost' => $calculationResult['metalCost'],
                    'workingChargesCost' => $calculationResult['workingChargesCost'],
                    'diamondSettingCost' => $calculationResult['diamondSettingCost'],
                    'certificationCost' => $calculationResult['certificationCost'],
                    'shipmentCost' => $calculationResult['shipmentCost'],
                ]);
            }
        } else {
            // No customer specs, use product's existing meta_data and calculate dynamically
            $metaData = json_decode($product->meta_data, true) ?? [];

            // Check if we have the required fields for calculation
            $hasRequiredFields = isset($metaData['ringSize'])
                && isset($metaData['goldKarat'])
                && isset($metaData['goldType'])
                && isset($metaData['totalCaratWeight'])
                && isset($metaData['quality']);

            if ($hasRequiredFields) {
                // Recalculate price to get fresh cost breakdown
                $calculationService = new JewelryCalculationService();

                // Ensure ring size is in decimal format (e.g., "3.0", "7.5")
                $ringSize = number_format((float) $metaData['ringSize'], 1, '.', '');

                $calculationData = [
                    'ringSize' => $ringSize,
                    'goldKarat' => $metaData['goldKarat'],
                    'goldType' => $metaData['goldType'],
                    'totalCaratWeight' => floatval($metaData['totalCaratWeight']),
                    'quality' => $metaData['quality']
                ];

                $calculationResult = $calculationService->calculatePrice($calculationData);

                if ($calculationResult['success']) {
                    $calculatedPrice = $calculationResult['totalPrice'];

                    // Add royalties if present
                    $royalties = $metaData['royalties'] ?? 0;
                    $calculatedPrice += $royalties;

                    // Build complete product options with all cost breakdown
                    $productOptions = array_merge($metaData, [
                        'calculatedPrice' => $calculatedPrice,
                        'commission' => $calculationResult['commission'],
                        'qualityCost' => $calculationResult['qualityCost'],
                        'metalCost' => $calculationResult['metalCost'],
                        'workingChargesCost' => $calculationResult['workingChargesCost'],
                        'diamondSettingCost' => $calculationResult['diamondSettingCost'],
                        'certificationCost' => $calculationResult['certificationCost'],
                        'shipmentCost' => $calculationResult['shipmentCost'],
                    ]);
                } else {
                    // Calculation failed, use stored meta_data and price
                    $productOptions = $metaData;
                    $calculatedPrice = $product->price ?? 0;
                }
            } else {
                // Missing required fields, use stored data
                $productOptions = $metaData;
                $calculatedPrice = $product->price ?? 0;
            }
        }

        // Remove or update existing cart item for this product
        Cart::where('user_id', $user->id)
            ->where('product_id', $request->product_id)
            ->delete();

        // Create new cart item
        $cartItem = Cart::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'product_options' => $productOptions,
            'quantity' => 1,
            'amount' => $calculatedPrice,
            'status' => 'active',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Product added to cart',
            'cart_id' => $cartItem->id,
            'amount' => $calculatedPrice
        ]);
    }

    public function get($user_id)
    {
        $cartItems = Cart::with('product')
            ->where('user_id', $user_id)
            ->where('status', 'active')
            ->get();

        return response()->json($cartItems);
    }

    public function remove(Request $request)
    {
        $request->validate([
            'cart_id' => 'required|exists:cart,id'
        ]);

        $cartItem = Cart::where('id', $request->cart_id)
            ->where('user_id', Auth::id())
            ->first();

        if ($cartItem) {
            $cartItem->delete();
            return response()->json(['success' => true, 'message' => 'Item removed from cart']);
        }

        return response()->json(['success' => false, 'message' => 'Item not found'], 404);
    }
}
