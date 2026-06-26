<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\OrderItem;
use Yajra\DataTables\DataTables;
use App\Services\ImageUrlService;
class OrderController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $orders = Order::with('items')->withCount('items')->latest();

            return DataTables::of($orders)
                ->addColumn('primary_order_id', function ($order) {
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
                ->addColumn('items_count', fn($order) => $order->items_count)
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
                    return '<a href="' . route('admin.orders.items', $order->id) . '" class="btn btn-sm btn-success">View Order Items</a>';
                })
                ->rawColumns(['primary_order_id', 'payment_status', 'action'])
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

    public function items(Request $request, Order $order)
    {
        if ($request->ajax()) {
            $items = $order->items()->with('product.user')->latest();

            return DataTables::of($items)
                ->addColumn('order_item_id', fn($item) => $item->order_item_number)
                ->addColumn('product_name', fn($item) => $item->product->name ?? 'N/A')
                ->addColumn('product_owner', function ($item) {
                    if ($item->product && $item->product->user) {
                        return $item->product->user->name . ' (' . $item->product->user->email . ')';
                    }

                    return 'N/A';
                })
                ->addColumn('amount', fn($item) => $item->amount ?? 0)
                ->addColumn('commission', fn($item) => $item->commission ?? 0)
                ->addColumn('royalties', fn($item) => $item->royalties ?? 0)
                ->addColumn('action', function ($item) {
                    return '<a href="' . route('admin.order-items.manage', $item->id) . '" class="btn btn-sm btn-primary">Manage Order Item</a>';
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('admin.pages.orders.items', compact('order'));
    }


    public function manage(OrderItem $orderItem)
    {
        $orderItem->load('order.user', 'order.items.product.user', 'product.user', 'stages', 'submissions.orderStage');
        $order = $orderItem->order;
        $imageUrlService = new ImageUrlService();
        $orderItems = $order->items->sortBy('id')->values();
        $selectedOrderItem = $orderItem;

        // Handle JSON decoding
        $customer = is_array($order->customer_info) ? $order->customer_info : (is_string($order->customer_info) ? json_decode($order->customer_info, true) : []);
        $shipping = is_array($order->shipping_address) ? $order->shipping_address : (is_string($order->shipping_address) ? json_decode($order->shipping_address, true) : []);
        $billing = is_array($order->billing_address) ? $order->billing_address : (is_string($order->billing_address) ? json_decode($order->billing_address, true) : []);
        $attachments = is_array($order->attachments) ? $order->attachments : (is_string($order->attachments) ? json_decode($order->attachments, true) : []);

        // Convert attachment paths to full URLs
        $attachmentUrls = [];
        if (!empty($attachments)) {
            foreach ($attachments as $attachment) {
                $attachmentUrls[] = [
                    'url' => $imageUrlService->getImageUrl($attachment),
                    'path' => $attachment
                ];
            }
        }

        // Get product images
        $images = [];
        if ($selectedOrderItem->product) {
            $rawImages = is_array($selectedOrderItem->product->images ?? null) ? $selectedOrderItem->product->images : (is_string($selectedOrderItem->product->images ?? null) ? json_decode($selectedOrderItem->product->images, true) : []);
            if (!empty($rawImages)) {
                foreach ($rawImages as $key => $imagePath) {
                    $images[$key] = $imageUrlService->getImageUrl($imagePath);
                }
            }
        }

        // Get order stages with status
        $stages = [
            'order_placed' => ['label' => 'Order Placed', 'order' => 1],
            'cad_approved' => ['label' => 'CAD Approved', 'order' => 2],
            'diamond_sourced' => ['label' => 'Diamond Sourced', 'order' => 3],
            'ring_in_production' => ['label' => 'Ring In Production', 'order' => 4],
            'certification' => ['label' => 'Certification', 'order' => 5],
            'shipping' => ['label' => 'Shipping', 'order' => 6],
            'delivered' => ['label' => 'Delivered', 'order' => 7],
        ];

        // Get current stage
        $currentStage = $selectedOrderItem->stages()->where('is_active', true)->first();
        $currentStageName = $currentStage ? $currentStage->stage : null;

        // Get all completed stages
        $completedStages = $selectedOrderItem->stages()->where('is_active', false)->pluck('stage')->toArray();

        // Get submissions grouped by type
        $submissions = [];
        foreach (['cad', 'diamond_sourced', 'ring_status', 'certification'] as $type) {
            $submissions[$type] = $selectedOrderItem->submissions()
                ->where('type', $type)
                ->with('orderStage')
                ->orderBy('version', 'desc')
                ->get()
                ->map(function ($submission) use ($imageUrlService) {
                    $files = $submission->files ?? [];
                    $filesWithUrls = [];
                    if (is_array($files)) {
                        foreach ($files as $file) {
                            if (isset($file['path'])) {
                                $filesWithUrls[] = array_merge($file, [
                                    'url' => $imageUrlService->getImageUrl($file['path'])
                                ]);
                            } else {
                                $filesWithUrls[] = $file;
                            }
                        }
                    }
                    return [
                        'id' => $submission->id,
                        'version' => $submission->version,
                        'files' => $filesWithUrls,
                        'notes' => $submission->notes,
                        'status' => $submission->status,
                        'feedback' => $submission->feedback,
                        'submitted_at' => $submission->submitted_at,
                        'reviewed_at' => $submission->reviewed_at,
                    ];
                });
        }

        // Check which stages have submissions (for stages that don't require explicit completion)
        $stagesWithSubmissions = [];
        $diamondSourcedSubmission = $selectedOrderItem->submissions()->where('type', 'diamond_sourced')->exists();
        $ringStatusSubmission = $selectedOrderItem->submissions()->where('type', 'ring_status')->exists();
        $certificationSubmission = $selectedOrderItem->submissions()->where('type', 'certification')->exists();

        if ($diamondSourcedSubmission) {
            $stagesWithSubmissions[] = 'diamond_sourced';
        }
        if ($ringStatusSubmission) {
            $stagesWithSubmissions[] = 'ring_in_production';
        }
        if ($certificationSubmission) {
            $stagesWithSubmissions[] = 'certification';
        }

        // Determine which steps are available
        $availableSteps = [];
        foreach ($stages as $stageKey => $stageInfo) {
            // Special handling for CAD: Only completed if there's an approved submission
            if ($stageKey === 'cad_approved') {
                $cadStage = $selectedOrderItem->stages()->where('stage', 'cad_approved')->first();
                $hasApprovedCad = $selectedOrderItem->submissions()
                    ->where('type', 'cad')
                    ->where('status', 'approved')
                    ->exists();
                $hasPendingCad = $selectedOrderItem->submissions()
                    ->where('type', 'cad')
                    ->whereIn('status', ['under_review', 'pending'])
                    ->exists();

                // CAD is considered completed as soon as a submission is approved
                $isCompleted = $hasApprovedCad;

                // CAD is in progress only if not completed and there is an active stage or pending submission
                $isCurrent = !$isCompleted && $cadStage && ($cadStage->is_active || $hasPendingCad);
            } elseif ($stageKey === 'diamond_sourced') {
                // Consider diamond stage completed as soon as content is submitted
                $isCompleted = in_array($stageKey, $completedStages) || $diamondSourcedSubmission;
                $isCurrent = $isCompleted ? false : $currentStageName === $stageKey;
            } else {
                $isCompleted = in_array($stageKey, $completedStages);
                $isCurrent = $currentStageName === $stageKey;
            }

            // Determine if step is available (can be accessed)
            $canAccess = false;
            if ($stageKey === 'order_placed') {
                $canAccess = true; // Always available
            } elseif ($stageKey === 'cad_approved') {
                $canAccess = in_array('order_placed', $completedStages);
            } elseif ($stageKey === 'diamond_sourced') {
                // Can access only if CAD is completed (approved)
                // First check if order_placed is completed
                if (!in_array('order_placed', $completedStages)) {
                    $canAccess = false;
                } else {
                    // Check if CAD exists and is approved
                    $cadStage = $selectedOrderItem->stages()->where('stage', 'cad_approved')->first();
                    if ($cadStage) {
                        $cadApproved = $selectedOrderItem->submissions()
                            ->where('type', 'cad')
                            ->where('status', 'approved')
                            ->exists();
                        $canAccess = $cadApproved;
                    } else {
                        // CAD stage doesn't exist yet, so diamond_sourced should be locked
                        $canAccess = false;
                    }
                }
            } elseif ($stageKey === 'ring_in_production') {
                // Can access only if diamond_sourced is completed
                $canAccess = in_array('diamond_sourced', $completedStages);
            } elseif ($stageKey === 'certification') {
                // Can access only if ring_in_production is completed
                $canAccess = in_array('ring_in_production', $completedStages);
            } elseif ($stageKey === 'shipping') {
                // Can access only if certification is completed
                $canAccess = in_array('certification', $completedStages);
            } elseif ($stageKey === 'delivered') {
                // Can access if shipping is completed OR is currently active
                $canAccess = in_array('shipping', $completedStages) || $currentStageName === 'shipping';
            }

            $availableSteps[$stageKey] = [
                'label' => $stageInfo['label'],
                'order' => $stageInfo['order'],
                'is_completed' => $isCompleted,
                'is_current' => $isCurrent,
                'can_access' => $canAccess,
                'stage_data' => $selectedOrderItem->stages()->where('stage', $stageKey)->first(),
            ];
        }

        return view('admin.pages.orders.manage', compact(
            'order',
            'orderItems',
            'selectedOrderItem',
            'customer',
            'shipping',
            'billing',
            'attachmentUrls',
            'images',
            'stages',
            'availableSteps',
            'currentStageName',
            'submissions',
            'imageUrlService'
        ));
    }

    public function destroy(Order $order)
    {
        $order->delete();

        return response()->json(['success' => true]);
    }
}
