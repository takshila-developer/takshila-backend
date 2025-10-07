<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use App\Services\ImageUrlService;

class UserOrderController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $imageUrlService = new ImageUrlService();
        
        $orders = Order::with('product.user')->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($order) use ($imageUrlService) {
                $customer = is_string($order->customer_info) ? json_decode($order->customer_info, true) : ($order->customer_info ?? []);
                $shipping = is_string($order->shipping_address) ? json_decode($order->shipping_address, true) : ($order->shipping_address ?? []);
                $billing = is_string($order->billing_address) ? json_decode($order->billing_address, true) : ($order->billing_address ?? []);

                // Generate product image URL
                $productImage = $order->product ? $imageUrlService->getProductImageUrl($order->product) : '/assets/images/no-image.jpeg';

                return [
                    'id' => $order->id, // Actual order ID for fetching details
                    'order_number' => $order->order_number ?? $order->id,
                    'customer' => $customer,
                    'shipping' => $shipping,
                    'billing' => $billing,
                    'date' => $order->created_at,
                    'status' => ucfirst($order->payment_status),
                    'total' => $order->amount,
                    'product' => $order->product ? [
                        'id' => $order->product->id,
                        'name' => $order->product->name,
                        'image' => $productImage,
                        'designer' => $order->product->user ? $order->product->user->name : 'Unknown',
                    ] : null,
                ];
            });
        return view('pages.user-orders', ['orders' => $orders]);
    }

    public function show(Order $order)
    {
        // Ensure the order belongs to the authenticated user
        if ($order->user_id !== Auth::id()) {
            return response()->json(['error' => 'Unauthorized access'], 403);
        }

        // Handle JSON decoding for existing encoded data
        $orderInfo = $order->order_info ?? [];
        $customerInfo = $order->customer_info ?? [];
        $shippingAddress = $order->shipping_address ?? [];
        $billingAddress = $order->billing_address ?? [];

        // If data is still JSON string (from pre-fix data), decode it
        if (is_string($orderInfo)) {
            $orderInfo = json_decode($orderInfo, true) ?? [];
        }

        if (is_string($customerInfo)) {
            $customerInfo = json_decode($customerInfo, true) ?? [];
        }

        if (is_string($shippingAddress)) {
            $shippingAddress = json_decode($shippingAddress, true) ?? [];
        }

        if (is_string($billingAddress)) {
            $billingAddress = json_decode($billingAddress, true) ?? [];
        }

        // Generate product image URL
        $imageUrlService = new ImageUrlService();
        $productImage = $imageUrlService->getProductImageUrl($order->product);

        $customerName = ($customerInfo['firstName'] ?? '') . (isset($customerInfo['lastName']) ? ' ' . $customerInfo['lastName'] : '');

        return response()->json([
            'order' => $order,
            'orderInfo' => $orderInfo,
            'customerInfo' => $customerInfo,
            'shippingAddress' => $shippingAddress,
            'billingAddress' => $billingAddress,
            'customerName' => $customerName,
            'productImage' => $productImage,
            'totalAmount' => $order->amount,
        ]);
    }
}