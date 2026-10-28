<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\OrderItem;
use Yajra\DataTables\DataTables;
use App\Services\ImageUrlService;
use App\Services\Order\OrderItemDetailPresenter;
use App\Services\Order\OrderItemPricingAllocator;
use App\Services\Order\OrderItemTrackingService;
use App\Services\Order\OrderManagePresenter;
use App\Services\Order\OrderStageMetadata;
use App\Services\Order\OrderTrackingPipeline;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $orders = Order::with('items')->withCount('items')->latest();

            $this->applyOrderFilters($orders, $request);

            return DataTables::of($orders)
                ->editColumn('order_number', function ($order) {
                    return '<a href="' . route('admin.orders.items', $order->id) . '">' . e($order->order_number) . '</a>';
                })
                ->addColumn('customer', function ($order) {
                    $info = is_array($order->customer_info) ? $order->customer_info : json_decode($order->customer_info, true);
                    return trim(($info['firstName'] ?? '') . ' ' . ($info['lastName'] ?? ''));
                })
                ->addColumn('customer_email', function ($order) {
                    $info = is_array($order->customer_info) ? $order->customer_info : json_decode($order->customer_info, true);
                    return $info['email'] ?? 'N/A';
                })
                ->addColumn('amount_display', function ($order) {
                    return app(OrderItemPricingAllocator::class)->formatOrderAmountHtml($order);
                })
                ->addColumn('items_count', fn ($order) => $order->items_count)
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
                        case 'shipped':
                            $badgeClass = 'info';
                            break;
                    }

                    return '<span class="badge bg-' . $badgeClass . '">' . ucfirst($order->payment_status) . '</span>';
                })
                ->addColumn('nft', function ($order) {
                    return $order->nft_minted
                        ? '<span class="badge bg-success">Minted</span>'
                        : '<span class="text-muted">—</span>';
                })
                ->addColumn('created', function ($order) {
                    return $order->created_at?->format('Y-m-d H:i') ?? '—';
                })
                ->addColumn('action', function ($order) {
                    return '
                    <div class="dropdown">
                        <button type="button" class="btn btn-sm btn-light dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <i class="mdi mdi-dots-vertical"></i>
                        </button>
                        <div class="dropdown-menu dropdown-menu-right">
                            <a class="dropdown-item" href="'.route('admin.orders.items', $order->id).'"><i class="mdi mdi-eye-outline mr-1"></i> View Order Items</a>
                        </div>
                    </div>';
                })
                ->filterColumn('order_number', function ($query, $keyword) {
                    $query->where('order_number', 'like', '%'.$keyword.'%');
                })
                ->filterColumn('customer', function ($query, $keyword) {
                    $query->where(function ($q) use ($keyword) {
                        $q->where('customer_info->firstName', 'like', '%'.$keyword.'%')
                            ->orWhere('customer_info->lastName', 'like', '%'.$keyword.'%')
                            ->orWhereRaw(
                                "CONCAT(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(customer_info, '$.firstName')), ''), ' ', COALESCE(JSON_UNQUOTE(JSON_EXTRACT(customer_info, '$.lastName')), '')) LIKE ?",
                                ['%'.$keyword.'%']
                            );
                    });
                })
                ->filterColumn('customer_email', function ($query, $keyword) {
                    $query->where('customer_info->email', 'like', '%'.$keyword.'%');
                })
                ->rawColumns(['order_number', 'amount_display', 'payment_status', 'nft', 'action'])
                ->make(true);
        }

        $paidStatuses = ['paid', 'completed', 'shipped', 'success'];

        return view('admin.pages.orders.index', [
            'stats' => [
                'total' => Order::count(),
                'pending' => Order::where('payment_status', 'pending')->count(),
                'paid' => Order::whereIn('payment_status', $paidStatuses)->count(),
                'cancelled' => Order::whereIn('payment_status', ['cancelled', 'failed', 'refunded'])->count(),
                'revenue' => (float) Order::whereIn('payment_status', $paidStatuses)->sum('amount'),
                'nft_minted' => Order::where('nft_minted', true)->count(),
            ],
            'paymentStatuses' => Order::query()
                ->select('payment_status')
                ->distinct()
                ->whereNotNull('payment_status')
                ->orderBy('payment_status')
                ->pluck('payment_status'),
        ]);
    }

    private function applyOrderFilters($query, Request $request): void
    {
        if ($request->filled('payment_status')) {
            $query->where('payment_status', (string) $request->input('payment_status'));
        }

        if ($request->filled('nft_minted') && in_array($request->input('nft_minted'), ['0', '1'], true)) {
            $query->where('nft_minted', $request->input('nft_minted') === '1');
        }

        if ($request->filled('customer')) {
            $customer = trim((string) $request->input('customer'));
            if ($customer !== '') {
                $query->where(function ($q) use ($customer) {
                    $q->where('order_number', 'like', '%'.$customer.'%')
                        ->orWhere('customer_info->email', 'like', '%'.$customer.'%')
                        ->orWhere('customer_info->firstName', 'like', '%'.$customer.'%')
                        ->orWhere('customer_info->lastName', 'like', '%'.$customer.'%')
                        ->orWhereHas('user', function ($uq) use ($customer) {
                            $uq->where('name', 'like', '%'.$customer.'%')
                                ->orWhere('email', 'like', '%'.$customer.'%');
                        });
                });
            }
        }

        if ($request->filled('date_from')) {
            try {
                $query->where('created_at', '>=', \Illuminate\Support\Carbon::parse($request->input('date_from'))->startOfDay());
            } catch (\Exception) {
            }
        }

        if ($request->filled('date_to')) {
            try {
                $query->where('created_at', '<=', \Illuminate\Support\Carbon::parse($request->input('date_to'))->endOfDay());
            } catch (\Exception) {
            }
        }
    }

    public function show(Order $order)
    {
        $order->load('user', 'items.product.user', 'items.stages');
        $imageUrlService = new ImageUrlService();
        $trackingService = app(OrderItemTrackingService::class);
        $allocator = app(OrderItemPricingAllocator::class);
        $paidAllocations = $allocator->allocate($order);

        $customer = is_array($order->customer_info) ? $order->customer_info : (is_string($order->customer_info) ? json_decode($order->customer_info, true) : []);
        $shipping = is_array($order->shipping_address) ? $order->shipping_address : (is_string($order->shipping_address) ? json_decode($order->shipping_address, true) : []);
        $billing = is_array($order->billing_address) ? $order->billing_address : (is_string($order->billing_address) ? json_decode($order->billing_address, true) : []);
        $attachments = is_array($order->attachments) ? $order->attachments : (is_string($order->attachments) ? json_decode($order->attachments, true) : []);

        $attachmentUrls = [];
        foreach ($attachments as $attachment) {
            if (! is_string($attachment) || $attachment === '') {
                continue;
            }
            $attachmentUrls[] = $imageUrlService->getImageUrl($attachment);
        }

        $items = $order->items->map(function (OrderItem $item) use ($trackingService, $order, $allocator, $paidAllocations) {
            $trackingService->initialize($item);
            $item->load('stages');
            $pipeline = OrderTrackingPipeline::forOrderItem($item);
            $currentStage = $item->stages->firstWhere('is_active', true);
            $currentStageLabel = 'Not Started';

            if ($currentStage) {
                $meta = OrderStageMetadata::forRecord($currentStage, $pipeline);
                $currentStageLabel = $meta['label'] ?? $currentStage->label ?? ucfirst(str_replace('_', ' ', $currentStage->stage));
            }

            $pricing = $paidAllocations[(int) $item->id] ?? $allocator->forItem($order, $item);

            return [
                'id' => $item->id,
                'order_item_number' => $item->order_item_number,
                'product_name' => $item->product?->name ?? 'N/A',
                'amount' => (float) $pricing['paid_amount'],
                'list_amount' => (float) $pricing['list_amount'],
                'discount_share' => (float) $pricing['discount_share'],
                'tracking_pipeline' => $pipeline->key,
                'tracking_pipeline_label' => $pipeline->label(),
                'current_stage' => $currentStage?->stage,
                'current_stage_label' => $currentStageLabel,
                'manage_url' => route('admin.order-items.manage', $item->id),
            ];
        })->values();

        return response()->json([
            'order' => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'payment_status' => $order->payment_status,
                'amount' => $order->amount,
                'subtotal_amount' => $order->subtotal_amount,
                'discount_code' => $order->discount_code,
                'discount_amount' => $order->discount_amount,
                'created_at' => $order->created_at?->format('Y-m-d H:i:s'),
                'additional_details' => $order->additional_details,
                'gift_options' => $order->gift_options,
                'gift_packaging_fee' => $order->gift_packaging_fee,
            ],
            'customer' => $customer,
            'shipping' => $shipping,
            'billing' => $billing,
            'attachments' => $attachmentUrls,
            'items' => $items,
        ]);
    }

    public function items(Request $request, Order $order)
    {
        $order->loadMissing('items');
        $allocator = app(OrderItemPricingAllocator::class);
        $paidAllocations = $allocator->allocate($order);

        if ($request->ajax()) {
            $items = $order->items()->with(['product.user', 'stages'])->latest();
            $trackingService = app(OrderItemTrackingService::class);

            return DataTables::of($items)
                ->addColumn('order_item_id', fn ($item) => $item->order_item_number)
                ->addColumn('product_name', fn ($item) => $item->product->name ?? 'N/A')
                ->addColumn('product_owner', function ($item) {
                    if ($item->product && $item->product->user) {
                        return $item->product->user->name.' ('.$item->product->user->email.')';
                    }

                    return 'N/A';
                })
                ->addColumn('current_stage', function ($item) use ($trackingService) {
                    $trackingService->initialize($item);
                    $item->load('stages');
                    $pipeline = OrderTrackingPipeline::forOrderItem($item);
                    $currentStage = $item->stages->firstWhere('is_active', true);

                    if (! $currentStage) {
                        return '<span class="badge bg-secondary">Not Started</span>';
                    }

                    $meta = OrderStageMetadata::forRecord($currentStage, $pipeline);
                    $label = e($meta['label'] ?? $currentStage->label ?? ucfirst(str_replace('_', ' ', $currentStage->stage)));

                    return '<span class="badge bg-info">'.$label.'</span>';
                })
                ->addColumn('tracking_pipeline', function ($item) use ($trackingService) {
                    $trackingService->initialize($item);
                    $pipeline = OrderTrackingPipeline::forOrderItem($item);

                    return e($pipeline->label());
                })
                ->addColumn('amount', function ($item) use ($order, $allocator, $paidAllocations) {
                    $pricing = $paidAllocations[(int) $item->id] ?? $allocator->forItem($order, $item);

                    return $allocator->formatItemAmountHtml($order, $pricing);
                })
                ->addColumn('commission', fn ($item) => $item->commission ?? 0)
                ->addColumn('royalties', fn ($item) => $item->royalties ?? 0)
                ->addColumn('action', function ($item) {
                    $detailsUrl = route('admin.order-items.show', $item->id);
                    $manageUrl = route('admin.order-items.manage', $item->id);

                    return '<a href="'.$detailsUrl.'" class="btn btn-sm btn-info mr-1">View Details</a>'
                        .'<a href="'.$manageUrl.'" class="btn btn-sm btn-primary">Manage Tracking</a>';
                })
                ->rawColumns(['current_stage', 'amount', 'action'])
                ->make(true);
        }

        return view('admin.pages.orders.items', compact('order'));
    }


    public function showItem(OrderItem $orderItem)
    {
        $data = app(OrderItemDetailPresenter::class)->build($orderItem);

        return view('admin.pages.orders.item-show', $data);
    }

    public function manage(OrderItem $orderItem)
    {
        return view(
            'admin.pages.orders.manage',
            app(OrderManagePresenter::class)->build($orderItem)
        );
    }

    public function destroy(Order $order)
    {
        $order->delete();

        return response()->json(['success' => true]);
    }
}
