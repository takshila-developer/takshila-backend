<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use Yajra\DataTables\DataTables;
use Illuminate\Support\Facades\Storage;
use App\Services\ImageUrlService;
class OrderController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $orders = Order::with(['user', 'product.user'])->latest();

            return DataTables::of($orders)
                ->addColumn('order_number', fn($order) => $order->order_number)
                ->addColumn('product_owner', function ($order) {
                    if ($order->product && $order->product->user) {
                        return $order->product->user->name . ' (' . $order->product->user->email . ')';
                    }
                    return 'N/A';
                })
                ->addColumn('customer', function ($order) {
                    $info = is_array($order->customer_info) ? $order->customer_info : json_decode($order->customer_info, true);
                    return trim(($info['firstName'] ?? '') . ' ' . ($info['lastName'] ?? ''));
                })
                ->addColumn('product', fn($order) => $order->product->name ?? 'N/A')
                ->addColumn('amount', fn($order) => $order->amount)
                ->addColumn('commission', fn($order) => $order->commission)
                ->addColumn('royalties', fn($order) => $order->royalties)
                ->addColumn('payment_status', function ($order) {
                    $status = strtolower($order->payment_status);
                    $badgeClass = 'secondary';

                    switch ($status) {
                        case 'paid':
                        case 'completed':
                        case 'success':
                            $badgeClass = 'success';
                            break;
                        case 'pending':
                            $badgeClass = 'warning';
                            break;
                        case 'failed':
                        case 'cancelled':
                        case 'refunded':
                            $badgeClass = 'danger';
                            break;
                        case 'processing':
                            $badgeClass = 'info';
                            break;
                    }

                    return '<span class="badge bg-' . $badgeClass . '">' . ucfirst($order->payment_status) . '</span>';
                })
                ->addColumn('action', function ($order) {
                    return '<button class="btn btn-sm btn-info view-details" data-id="' . $order->id . '">View</button> ' .
                        '<button class="btn btn-sm btn-success track-order" data-id="' . $order->id . '">Track Order</button>';
                })
                ->rawColumns(['payment_status', 'action'])
                ->make(true);
        }

        return view('admin.pages.orders.index');
    }

    public function show(Order $order)
    {
        $order->load('user', 'product.user', 'orderStages');
        $imageUrlService = new ImageUrlService();

        $customer = is_array($order->customer_info) ? $order->customer_info : (is_string($order->customer_info) ? json_decode($order->customer_info, true) : []);
        $shipping = is_array($order->shipping_address) ? $order->shipping_address : (is_string($order->shipping_address) ? json_decode($order->shipping_address, true) : []);
        $billing = is_array($order->billing_address) ? $order->billing_address : (is_string($order->billing_address) ? json_decode($order->billing_address, true) : []);
        $attachments = is_array($order->attachments) ? $order->attachments : (is_string($order->attachments) ? json_decode($order->attachments, true) : []);

        // Convert attachment paths to full URLs
        $attachmentUrls = [];
        if (!empty($attachments)) {
            foreach ($attachments as $attachment) {
                $attachmentUrls[] = $imageUrlService->getImageUrl($attachment);
            }
        }

        $meta_data = [];
        $images = [];
        if ($order->product) {
            $meta_data = is_array($order->product->meta_data ?? null) ? $order->product->meta_data : (is_string($order->product->meta_data ?? null) ? json_decode($order->product->meta_data, true) : []);
            $rawImages = is_array($order->product->images ?? null) ? $order->product->images : (is_string($order->product->images ?? null) ? json_decode($order->product->images, true) : []);

            // Convert product image paths to full URLs
            if (!empty($rawImages)) {
                foreach ($rawImages as $key => $imagePath) {
                    $images[$key] = $imageUrlService->getImageUrl($imagePath);
                }
            }
        }

        $productOwner = null;
        if ($order->product && $order->product->user) {
            $productOwner = [
                'name' => $order->product->user->name ?? '',
                'email' => $order->product->user->email ?? '',
            ];
        }

        // Get order_info (customized product data)
        $orderInfo = is_array($order->order_info) ? $order->order_info : (is_string($order->order_info) ? json_decode($order->order_info, true) : []);

        // Get additional_details (plain text column)
        $additionalDetails = $order->additional_details;

        // Map order stages to match expected format
        $statusHistory = $order->orderStages->map(function ($stage) {
            return [
                'status' => $stage->stage,
                'started_at' => $stage->started_at,
                'ended_at' => $stage->completed_at,
                'is_current' => $stage->is_active,
            ];
        });

        return response()->json([
            'order' => $order,
            'customer' => $customer,
            'shipping' => $shipping,
            'billing' => $billing,
            'attachments' => $attachmentUrls,
            'order_info' => $orderInfo,
            'additional_details' => $additionalDetails,
            'product' => [
                'meta_data' => $meta_data,
                'images' => $images,
            ],
            'product_owner' => $productOwner,
            'status_history' => $statusHistory,
        ]);
    }


    public function destroy(Order $order)
    {
        // Delete attachments
        $attachments = is_array($order->attachments) ? $order->attachments : (is_string($order->attachments) ? json_decode($order->attachments, true) : []);
        if ($attachments) {
            foreach ($attachments as $file) {
                Storage::disk('public')->delete($file);
            }
        }

        $order->delete();

        return response()->json(['success' => true]);
    }
}
