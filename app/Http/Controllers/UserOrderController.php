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

        $orders = Order::with('product.user', 'orderStages')->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($order) use ($imageUrlService) {
                // Handle customer_info - can be array or JSON string
                if (is_array($order->customer_info)) {
                    $customer = $order->customer_info;
                } elseif (is_string($order->customer_info)) {
                    $customer = json_decode($order->customer_info, true) ?? [];
                } else {
                    $customer = [];
                }

                // Handle shipping_address - can be array or JSON string
                if (is_array($order->shipping_address)) {
                    $shipping = $order->shipping_address;
                } elseif (is_string($order->shipping_address)) {
                    $shipping = json_decode($order->shipping_address, true) ?? [];
                } else {
                    $shipping = [];
                }

                // Handle billing_address - can be array or JSON string
                if (is_array($order->billing_address)) {
                    $billing = $order->billing_address;
                } elseif (is_string($order->billing_address)) {
                    $billing = json_decode($order->billing_address, true) ?? [];
                } else {
                    $billing = [];
                }

                // Generate product image URL
                $productImage = $order->product ? $imageUrlService->getProductImageUrl($order->product) : '/assets/images/no-image.jpeg';

                // Get order stages and map it
                $orderStages = $order->orderStages->map(function ($stage) {
                    return [
                        'status' => $stage->stage,
                        'started_at' => $stage->started_at,
                        'ended_at' => $stage->completed_at,
                        'is_current' => $stage->is_active,
                    ];
                });

                // Check if CAD has pending/under_review submissions (for display purposes)
                $cadStage = $order->orderStages()->where('stage', 'cad_approved')->first();
                $hasPendingCadSubmission = false;
                $hasApprovedCad = false;
                if ($cadStage) {
                    $hasPendingCadSubmission = $order->submissions()
                        ->where('order_stage_id', $cadStage->id)
                        ->where('type', 'cad')
                        ->whereIn('status', ['pending', 'under_review'])
                        ->exists();

                    $hasApprovedCad = $order->submissions()
                        ->where('order_stage_id', $cadStage->id)
                        ->where('type', 'cad')
                        ->where('status', 'approved')
                        ->exists();

                    // If CAD stage exists but not active, and has pending/under_review submission, show it as available
                    if (!$cadStage->is_active && $hasPendingCadSubmission) {
                        // Add CAD stage to order stages if not already there
                        $orderStages->push([
                            'status' => 'cad_approved',
                            'started_at' => $cadStage->started_at,
                            'ended_at' => null,
                            'is_current' => false, // Not current, but has pending submission
                        ]);
                    }
                }

                // Check if diamond_sourced has submissions (for customer view access)
                $hasDiamondSourcedSubmission = $order->submissions()
                    ->where('type', 'diamond_sourced')
                    ->exists();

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
                    'status_history' => $orderStages,
                    'has_pending_cad' => $hasPendingCadSubmission,
                    'has_approved_cad' => $hasApprovedCad,
                    'has_diamond_sourced_submission' => $hasDiamondSourcedSubmission,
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

        // Handle tracking_info JSON decoding
        $trackingInfo = [];
        if (is_array($order->tracking_info)) {
            $trackingInfo = $order->tracking_info;
        } elseif (is_string($order->tracking_info)) {
            $trackingInfo = json_decode($order->tracking_info, true) ?? [];
        }

        return response()->json([
            'order' => $order,
            'orderInfo' => $orderInfo,
            'customerInfo' => $customerInfo,
            'shippingAddress' => $shippingAddress,
            'billingAddress' => $billingAddress,
            'trackingInfo' => $trackingInfo,
            'customerName' => $customerName,
            'productImage' => $productImage,
            'totalAmount' => $order->amount,
        ]);
    }

    public function track(Order $order)
    {
        // Ensure the order belongs to the authenticated user
        if ($order->user_id !== Auth::id()) {
            abort(403, 'Unauthorized access');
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

        // Static tracking data - you can modify this to be dynamic later
        $trackingData = [
            'order_number' => $order->order_number ?? $order->id,
            'status' => ucfirst($order->payment_status),
            'estimated_delivery' => now()->addDays(7)->format('M d, Y'),
            'tracking_number' => 'TK' . str_pad($order->order_number ?? $order->id, 8, '0', STR_PAD_LEFT),
            'carrier' => 'Takshila Express',
            'steps' => [
                [
                    'title' => 'Order Placed',
                    'description' => 'Your order has been received and is being processed.',
                    'completed' => true,
                    'date' => $order->created_at->format('M d, Y'),
                    'time' => $order->created_at->format('h:i A')
                ],
                [
                    'title' => 'Payment Confirmed',
                    'description' => 'Payment has been processed successfully.',
                    'completed' => strtolower($order->payment_status) === 'paid',
                    'date' => strtolower($order->payment_status) === 'paid' ? $order->updated_at->format('M d, Y') : null,
                    'time' => strtolower($order->payment_status) === 'paid' ? $order->updated_at->format('h:i A') : null
                ],
                [
                    'title' => 'In Production',
                    'description' => 'Your jewelry is being crafted by our skilled artisans.',
                    'completed' => strtolower($order->payment_status) === 'paid',
                    'date' => strtolower($order->payment_status) === 'paid' ? now()->addDays(1)->format('M d, Y') : null,
                    'time' => strtolower($order->payment_status) === 'paid' ? '9:00 AM' : null
                ],
                [
                    'title' => 'Quality Check',
                    'description' => 'Your jewelry is undergoing quality inspection.',
                    'completed' => false,
                    'date' => null,
                    'time' => null
                ],
                [
                    'title' => 'Shipped',
                    'description' => 'Your order has been shipped and is on its way.',
                    'completed' => false,
                    'date' => null,
                    'time' => null
                ],
                [
                    'title' => 'Delivered',
                    'description' => 'Your order has been delivered successfully.',
                    'completed' => false,
                    'date' => null,
                    'time' => null
                ]
            ]
        ];

        return view('pages.track-order', [
            'order' => $order,
            'orderInfo' => $orderInfo,
            'customerInfo' => $customerInfo,
            'shippingAddress' => $shippingAddress,
            'billingAddress' => $billingAddress,
            'customerName' => $customerName,
            'productImage' => $productImage,
            'totalAmount' => $order->amount,
            'trackingData' => $trackingData
        ]);
    }

    public function trackByOrderNumber($orderNumber)
    {
        // Find order by order_number instead of ID
        $order = Order::with('product.user')->where('order_number', $orderNumber)->first();

        if (!$order) {
            abort(404, 'Order not found');
        }

        // Ensure the order belongs to the authenticated user
        if ($order->user_id !== Auth::id()) {
            abort(403, 'Unauthorized access');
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

        // Static tracking data - you can modify this to be dynamic later
        $trackingData = [
            'order_number' => $order->order_number ?? $order->id,
            'status' => ucfirst($order->payment_status),
            'estimated_delivery' => now()->addDays(7)->format('M d, Y'),
            'tracking_number' => 'TK' . str_pad($order->order_number ?? $order->id, 8, '0', STR_PAD_LEFT),
            'carrier' => 'Takshila Express',
            'steps' => [
                [
                    'title' => 'Order Placed',
                    'description' => 'Your order has been received and is being processed.',
                    'completed' => true,
                    'date' => $order->created_at->format('M d, Y'),
                    'time' => $order->created_at->format('h:i A')
                ],
                [
                    'title' => 'Payment Confirmed',
                    'description' => 'Payment has been processed successfully.',
                    'completed' => strtolower($order->payment_status) === 'paid',
                    'date' => strtolower($order->payment_status) === 'paid' ? $order->updated_at->format('M d, Y') : null,
                    'time' => strtolower($order->payment_status) === 'paid' ? $order->updated_at->format('h:i A') : null
                ],
                [
                    'title' => 'In Production',
                    'description' => 'Your jewelry is being crafted by our skilled artisans.',
                    'completed' => strtolower($order->payment_status) === 'paid',
                    'date' => strtolower($order->payment_status) === 'paid' ? now()->addDays(1)->format('M d, Y') : null,
                    'time' => strtolower($order->payment_status) === 'paid' ? '9:00 AM' : null
                ],
                [
                    'title' => 'Quality Check',
                    'description' => 'Your jewelry is undergoing quality inspection.',
                    'completed' => false,
                    'date' => null,
                    'time' => null
                ],
                [
                    'title' => 'Shipped',
                    'description' => 'Your order has been shipped and is on its way.',
                    'completed' => false,
                    'date' => null,
                    'time' => null
                ],
                [
                    'title' => 'Delivered',
                    'description' => 'Your order has been delivered successfully.',
                    'completed' => false,
                    'date' => null,
                    'time' => null
                ]
            ]
        ];

        return view('pages.track-order', [
            'order' => $order,
            'orderInfo' => $orderInfo,
            'customerInfo' => $customerInfo,
            'shippingAddress' => $shippingAddress,
            'billingAddress' => $billingAddress,
            'customerName' => $customerName,
            'productImage' => $productImage,
            'totalAmount' => $order->amount,
            'trackingData' => $trackingData
        ]);
    }

    public function viewDetails(Order $order)
    {
        // Ensure the order belongs to the authenticated user
        if ($order->user_id !== Auth::id()) {
            abort(403, 'Unauthorized access');
        }

        // Load order with relationships
        $order = Order::with('product.user')->find($order->id);

        // Handle JSON decoding for existing encoded data
        $orderInfo = $order->order_info ?? [];
        $customerInfo = $order->customer_info ?? [];
        $shippingAddress = $order->shipping_address ?? [];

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

        $orderNumber = $order->order_number ?? $order->id;
        $customerName = ($customerInfo['firstName'] ?? '') . (isset($customerInfo['lastName']) ? ' ' . $customerInfo['lastName'] : '');

        // Fallback: try to get name from different possible field names
        if (empty($customerName) && isset($customerInfo['name'])) {
            $customerName = $customerInfo['name'];
        }
        if (empty($customerName) && isset($customerInfo['fullName'])) {
            $customerName = $customerInfo['fullName'];
        }

        // Generate product image URL
        $imageUrlService = new ImageUrlService();
        $productImage = $imageUrlService->getProductImageUrl($order->product);

        return view('pages.order-confirmation', [
            'order' => $order,
            'orderInfo' => $orderInfo,
            'customerInfo' => $customerInfo,
            'shippingAddress' => $shippingAddress,
            'orderNumber' => $orderNumber,
            'customerName' => $customerName,
            'productImage' => $productImage,
            'totalAmount' => $order->amount,
            'paymentMethod' => 'Card',
        ]);
    }
}