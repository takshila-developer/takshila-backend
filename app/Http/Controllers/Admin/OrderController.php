<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use Yajra\DataTables\DataTables;
use Illuminate\Support\Facades\Storage;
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
                ->addColumn('payment_status', fn($order) => $order->payment_status)
                ->addColumn('action', function ($order) {
                    return '<button class="btn btn-sm btn-info view-details" data-id="' . $order->id . '">View</button>';
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('admin.pages.orders.index');
    }

    public function show(Order $order)
    {
        $order->load('user', 'product.user');
        $customer = is_array($order->customer_info) ? $order->customer_info : (is_string($order->customer_info) ? json_decode($order->customer_info, true) : []);
        $shipping = is_array($order->shipping_address) ? $order->shipping_address : (is_string($order->shipping_address) ? json_decode($order->shipping_address, true) : []);
        $billing = is_array($order->billing_address) ? $order->billing_address : (is_string($order->billing_address) ? json_decode($order->billing_address, true) : []);
        $attachments = is_array($order->attachments) ? $order->attachments : (is_string($order->attachments) ? json_decode($order->attachments, true) : []);
        $meta_data = [];
        $images = [];
        if ($order->product) {
            $meta_data = is_array($order->product->meta_data ?? null) ? $order->product->meta_data : (is_string($order->product->meta_data ?? null) ? json_decode($order->product->meta_data, true) : []);
            $images = is_array($order->product->images ?? null) ? $order->product->images : (is_string($order->product->images ?? null) ? json_decode($order->product->images, true) : []);
        }
        $productOwner = null;
        if ($order->product && $order->product->user) {
            $productOwner = [
                'name' => $order->product->user->name ?? '',
                'email' => $order->product->user->email ?? '',
            ];
        }
        return response()->json([
            'order' => $order,
            'customer' => $customer,
            'shipping' => $shipping,
            'billing' => $billing,
            'attachments' => $attachments,
            'product' => [
                'meta_data' => $meta_data,
                'images' => $images,
            ],
            'product_owner' => $productOwner,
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
