<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Order;
use App\Models\Cart;
use Illuminate\Http\Request;
use Stripe\Stripe;
use Stripe\Checkout\Session as StripeSession;
use Illuminate\Support\Facades\Auth;
use App\Services\S3StorageService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Mail\OrderMail;
use App\Models\CustomerInfo;
class CheckoutController extends Controller
{
    public function createStripeSession(Request $request)
    {
        // Validation for product and customer info
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'customer.firstName' => 'required',
            'customer.lastName' => 'required',
            'customer.email' => 'required|email',
            'shipping.address' => 'required',
            'shipping.city' => 'required',
            'shipping.country' => 'required',
            'shipping.state' => 'required',
            'shipping.zip' => 'required',
            'same_address' => 'required|boolean',
            'additional_details' => 'nullable|string|max:1000',
            'terms_accepted' => 'required|accepted',
            // If not same, require billing fields
            'billing.address' => 'required_if:same_address,false',
            'billing.city' => 'required_if:same_address,false',
            'billing.country' => 'required_if:same_address,false',
            'billing.state' => 'required_if:same_address,false',
            'billing.zip' => 'required_if:same_address,false',
        ]);
        $request->validate([
            'cart_id' => 'required|exists:carts,id',
        ]);

        $cartItem = Cart::with('product')->findOrFail($request->cart_id);

        // Ensure cart belongs to authenticated user
        if ($cartItem->user_id !== Auth::id()) {
            return redirect()->back()->with('error', 'Unauthorized access to cart item');
        }

        $product = $cartItem->product;

        // Handle file uploads with S3 fallback
        $attachmentPaths = [];
        if ($request->hasFile('attachments')) {
            $s3Service = new S3StorageService();

            foreach ($request->file('attachments') as $index => $file) {
                try {
                    $fileName = 'orders/attachments/attachment_' . uniqid() . '_' . time() . '.' . $file->getClientOriginalExtension();
                    $storageResult = $s3Service->storeFile($fileName, file_get_contents($file), 'public');

                    if ($storageResult['success']) {
                        $attachmentPaths[] = $storageResult['path'];
                    } else {
                        Log::error('Failed to store order attachment', [
                            'error' => $storageResult['error'],
                            'index' => $index
                        ]);
                        // Continue with other attachments even if one fails
                    }
                } catch (\Exception $e) {
                    Log::error('Order attachment storage failed', [
                        'error' => $e->getMessage(),
                        'index' => $index
                    ]);
                    // Continue with other attachments even if one fails
                }
            }
        }

        // Prepare customer info JSON
        $customerInfo = [
            'firstName' => $request->input('customer.firstName'),
            'lastName' => $request->input('customer.lastName'),
            'email' => $request->input('customer.email'),
            'additional_details' => $request->input('additional_details'),
        ];

        // Prepare shipping and billing info JSON
        $shippingInfo = [
            'address' => $request->input('shipping.address'),
            'address2' => $request->input('shipping.address2'),
            'city' => $request->input('shipping.city'),
            'country' => $request->input('shipping.country'),
            'state' => $request->input('shipping.state'),
            'zip' => $request->input('shipping.zip'),
        ];
        if ($request->input('same_address')) {
            $billingInfo = $shippingInfo;
        } else {
            $billingInfo = [
                'address' => $request->input('billing.address'),
                'address2' => $request->input('billing.address2'),
                'city' => $request->input('billing.city'),
                'country' => $request->input('billing.country'),
                'state' => $request->input('billing.state'),
                'zip' => $request->input('billing.zip'),
            ];
        }

        // Generate unique order number (e.g., ORD20250727XXXX)
        $orderNumber = 'ORD' . date('Ymd') . strtoupper(uniqid());

        $productOptions = $cartItem->product_options ?? [];

        $price = $cartItem->amount;
        $commission = isset($productOptions['commission']) ? (float) $productOptions['commission'] : 0;
        $royalties = isset($productOptions['royalties']) ? (float) $productOptions['royalties'] : 0;

        // Create order with JSON columns
        $order = Order::create([
            'user_id' => Auth::id(),
            'product_id' => $product->id,
            'customer_info' => $customerInfo, // Laravel will auto-cast to JSON
            'order_info' => $productOptions, // Store cart product options
            'shipping_address' => $shippingInfo,
            'billing_address' => $billingInfo,
            'attachments' => $attachmentPaths,
            'additional_details' => $request->input('additional_details'),
            'payment_status' => 'pending',
            'amount' => $price,
            'commission' => $commission,
            'royalties' => $royalties,
            'order_number' => $orderNumber,
        ]);

        // Mark cart item as ordered
        $cartItem->update(['status' => 'ordered']);

        // Save customer info if user opted in
        if ($request->has('save_customer_info') && $request->input('save_customer_info') == '1') {
            // Remove old default if exists
            CustomerInfo::where('user_id', Auth::id())
                ->where('is_default', true)
                ->update(['is_default' => false]);

            // Create or update customer info
            CustomerInfo::updateOrCreate(
                [
                    'user_id' => Auth::id(),
                    'first_name' => $request->input('customer.firstName'),
                    'last_name' => $request->input('customer.lastName'),
                    'email' => $request->input('customer.email'),
                ],
                [
                    'shipping_address' => $request->input('shipping.address'),
                    'shipping_address2' => $request->input('shipping.address2'),
                    'shipping_city' => $request->input('shipping.city'),
                    'shipping_country' => $request->input('shipping.country'),
                    'shipping_state' => $request->input('shipping.state'),
                    'shipping_zip' => $request->input('shipping.zip'),
                    'billing_address' => $request->input('same_address') ? $request->input('shipping.address') : $request->input('billing.address'),
                    'billing_address2' => $request->input('same_address') ? $request->input('shipping.address2') : $request->input('billing.address2'),
                    'billing_city' => $request->input('same_address') ? $request->input('shipping.city') : $request->input('billing.city'),
                    'billing_country' => $request->input('same_address') ? $request->input('shipping.country') : $request->input('billing.country'),
                    'billing_state' => $request->input('same_address') ? $request->input('shipping.state') : $request->input('billing.state'),
                    'billing_zip' => $request->input('same_address') ? $request->input('shipping.zip') : $request->input('billing.zip'),
                    'same_address' => $request->input('same_address', true),
                    'is_default' => true,
                ]
            );
        }

        Stripe::setApiKey(env('STRIPE_SECRET'));

        $checkoutSession = StripeSession::create([
            'payment_method_types' => ['card'],
            'line_items' => [
                [
                    'price_data' => [
                        'currency' => 'usd',
                        'unit_amount' => $price * 100,
                        'product_data' => [
                            'name' => $product->name,
                        ],
                    ],
                    'quantity' => 1,
                ]
            ],
            'mode' => 'payment',
            'success_url' => route('checkout.success', ['order' => $order->id]),
            'cancel_url' => route('checkout.cancel', ['order' => $order->id]),
            'metadata' => [
                'order_id' => $order->id,
            ],
            'customer_email' => $customerInfo['email'],
        ]);

        return redirect($checkoutSession->url);
    }

    public function success(Request $request, $orderId)
    {
        $order = Order::with('product')->findOrFail($orderId);
        $order->update([
            'payment_status' => 'paid',
        ]);

        // Automatically create order_placed status history when payment is confirmed
        try {
            $order->updateOrderStatus('order_placed');
        } catch (\Exception $e) {
            Log::error('Failed to create order status history', [
                'order_id' => $order->id,
                'error' => $e->getMessage()
            ]);
        }

        // Send order confirmation email
        try {
            // Ensure customer info is properly decoded
            $customerInfo = $order->customer_info;
            if (is_string($customerInfo)) {
                $customerInfo = json_decode($customerInfo, true);
            }
            $customerEmail = $customerInfo['email'] ?? null;

            if ($customerEmail) {
                Mail::to($customerEmail)
                    ->bcc([
                        'developer@takshila.co',
                        'support.no-reply@takshila.co',

                        // 'sanchitbhargava@takshila.co',
                        // 'aikanshtyagi@takshila.co',
                    ])
                    ->send(new OrderMail($order, 'confirmation', $customerInfo));
            }

        } catch (\Exception $e) {
            Log::error('Failed to send order confirmation email', [
                'order_id' => $order->id,
                'error' => $e->getMessage()
            ]);
        }

        // Prepare complete data for confirmation page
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
        $imageUrlService = new \App\Services\ImageUrlService();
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

    public function cancel(Request $request, $orderId)
    {
        $order = Order::findOrFail($orderId);
        $order->update([
            'payment_status' => 'cancelled',
        ]);

        return view('pages.error', ['order' => $order]);
    }

    public function renewPayment(Order $order)
    {
        // Ensure the order belongs to the authenticated user
        if ($order->user_id !== Auth::id()) {
            abort(403, 'Unauthorized access to order');
        }

        // Ensure the order is not already paid
        if ($order->payment_status === 'paid') {
            return redirect('/orders')->with('error', 'This order has already been paid');
        }

        Stripe::setApiKey(env('STRIPE_SECRET'));

        // Decode customer info
        $customerInfo = $order->customer_info ?? [];
        if (is_string($customerInfo)) {
            $customerInfo = json_decode($customerInfo, true) ?? [];
        }

        $checkoutSession = StripeSession::create([
            'payment_method_types' => ['card'],
            'line_items' => [
                [
                    'price_data' => [
                        'currency' => 'usd',
                        'unit_amount' => $order->amount * 100,
                        'product_data' => [
                            'name' => $order->product->name ?? 'Order',
                        ],
                    ],
                    'quantity' => 1,
                ]
            ],
            'mode' => 'payment',
            'success_url' => route('checkout.success', ['order' => $order->id]),
            'cancel_url' => route('checkout.cancel', ['order' => $order->id]),
            'metadata' => [
                'order_id' => $order->id,
            ],
            'customer_email' => $customerInfo['email'] ?? null,
        ]);

        return redirect($checkoutSession->url);
    }

}
