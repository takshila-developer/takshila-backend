@extends('layouts.app')

@section('content')
    <style>
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        .order-header {
            text-align: center;
            margin-bottom: 20px;
            padding: 40px 20px 10px;
            border-radius: 10px;
            border: 0px solid #8B4513;
        }

        .order-header h1 {
            color: #000;
            font-weight: 700;
            font-size: 2.5rem;
            margin-bottom: 10px;
        }

        .order-subtitle {
            color: #000;
            font-size: 1.1rem;
        }

        .order-list {
            background: transparent;
            overflow: hidden;
        }

        .order-item {
            padding: 25px;
            border-bottom: 1px solid #000;
            transition: background-color 0.3s ease;
        }

        .order-item:hover {
            background-color: rgba(0, 0, 0, 0.05);
        }

        .order-item:last-child {
            border-bottom: none;
        }

        .order-content {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .product-image {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 12px;
            border: 1px solid #bbbbbb;
            flex-shrink: 0;
        }

        .order-details {
            flex: 1;
            min-width: 0;
            cursor: pointer;
        }

        .order-number {
            color: #000;
            font-weight: 600;
            font-size: 1.2rem;
            margin-bottom: 5px;
        }

        .product-name {
            color: #000;
            font-weight: 500;
            margin-bottom: 5px;
            font-size: 1rem;
        }

        .order-date {
            color: #000;
            font-size: 0.9rem;
            margin-bottom: 3px;
        }

        .designer-name {
            color: #000;
            font-size: 0.9rem;
            font-style: normal;
        }

        .order-pricing {
            text-align: center;
            margin-left: auto;
            flex: 0 0 23%;
            padding-right: 4%;
        }

        .order-amount {
            color: #322;
            font-weight: 600;
            font-size: 18px;
            margin-bottom: 10px;
        }

        .status-badge {
            padding: 3px 12px;
            border-radius: 0px;
            font-weight: 500;
            font-size: 1rem;
            text-transform: capitalize;
            letter-spacing: 0.5px;
            margin-bottom: 10px;
            display: inline-block;
        }

        .status-paid {
            color: #155724;
        }

        .status-pending {
            color: #856404;
        }

        .status-cancelled {
            color: #721c24;
        }

        .status-failed {
            color: #721c24;
        }

        .order-actions {
            margin-top: 10px;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .btn {
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 0.9rem;
            text-decoration: none;
            display: inline-block;
            margin-right: 8px;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .buy-btn {
            display: inline-block;
            text-align: center;
            width: auto;
            float: right;
            margin-top: 7px;
            font-size: 15px;
            padding: 8px 28px;
            text-decoration: none;
            color: #d1ffff;
            border: 1px solid #537d7f;
        }

        .btn-secondary {
            background: linear-gradient(90deg, rgb(24 51 55) 16%, rgb(83 125 127) 80%);
            color: #fff;
            border-radius: 30px 30px;
            padding: 13px 31px;
            margin-top: 4px;
            font-weight: 600;
            border: 1px solid #406a6c;
            font-size: 14px;
            text-decoration: none;
            display: inline-block;
            margin-right: 0;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
        }

        .btn-secondary:hover {
            background: linear-gradient(90deg, rgb(20 45 49) 16%, rgb(75 115 117) 80%);
            color: #fff;
            transform: translateY(-1px);
        }

        .btn-success {
            background: #28a745;
            color: white;
        }

        .btn-success:hover {
            background: #218838;
            color: white;
            transform: translateY(-1px);
        }

        .no-orders {
            text-align: center;
            padding: 60px 40px;
            background: transparent;
            border-radius: 10px;
            border: 1px solid #8B4513;
        }

        .no-orders h3 {
            color: #000;
            font-size: 1.8rem;
            margin-bottom: 15px;
        }

        .no-orders p {
            color: #000;
            font-size: 1.1rem;
            margin-bottom: 25px;
        }

        .btn-browse {
            background: #6c757d;
            color: white;
            padding: 12px 24px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
        }

        .btn-browse:hover {
            background: #5a6268;
            color: white;
        }

        .modal-content {
            background-color: #92918ed9;
            padding: 20px;
            border-radius: 29px;
            text-align: center;
            width: 100%;
            color: #fff;
            backdrop-filter: blur(6px);
            box-shadow: -1px 1px 1px 4px #585653;
            border: 0px;
        }

        .modal-header {
            border: 0px;
            padding: 0px 15px;
        }

        .order-cont strong {
            display: inline-block;
            width: 112px;
            font-weight: 500;
        }

        .order-cont strong,
        .order-cont span {
            color: #f5e6d7;
            font-size: 14px;
            padding-bottom: 4px;
        }

        #modalSpecifications div {
            color: #f5e6d7;
            font-size: 14px;
            padding-bottom: 4px;
        }

        .cad-carousel-shell {
            position: relative;
            padding: 10px 0 12px;
        }

        .cad-carousel-shell .carousel-indicators [data-bs-target] {
            width: 32px;
            height: 4px;
            border-radius: 10px;
            background-color: rgba(255, 255, 255, 0.35);
        }

        .cad-carousel-shell .carousel-indicators .active {
            background-color: #d1b48c;
        }

        .cad-slide-card {
            background: rgba(255, 255, 255, 0.07);
            border-radius: 18px;
            padding: 22px 20px;
            border: 1px solid rgba(255, 255, 255, 0.12);
            text-align: left;
        }

        .cad-slide-meta {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 18px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            padding-bottom: 16px;
            margin-bottom: 20px;
        }

        .cad-info-block {
            flex: 1;
            min-width: 260px;
        }

        .cad-status-block {
            min-width: 160px;
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 6px;
        }

        .cad-info-grid {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .cad-info-row {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            font-size: 0.95rem;
        }

        .cad-info-label {
            width: 130px;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: 0.75rem;
            color: #d5c7b7;
        }

        .cad-info-value {
            flex: 1;
            color: #f9f5ef;
        }

        .cad-file-name {
            display: inline-block;
            margin-right: 12px;
            color: #f9f5ef;
            font-size: 0.9rem;
        }

        .cad-status-pill {
            padding: 6px 18px;
            border-radius: 999px;
            font-size: 0.85rem;
            font-weight: 600;
            letter-spacing: 0.3px;
            text-transform: uppercase;
        }

        .cad-status-pill.approved {
            background: rgba(76, 175, 80, 0.15);
            color: #9fdeac;
        }

        .cad-status-pill.rejected {
            background: rgba(220, 53, 69, 0.15);
            color: #ffa7a7;
        }

        .cad-status-pill.pending,
        .cad-status-pill.under_review {
            background: rgba(255, 193, 7, 0.16);
            color: #ffe0a6;
        }

        .cad-gallery {
            background: rgba(0, 0, 0, 0.38);
            border-radius: 18px;
            padding: 10px;
            margin-bottom: 18px;
        }

        .cad-gallery .carousel-inner img {
            max-height: 330px;
            object-fit: contain;
            background: #111;
            border-radius: 16px;
        }

        .cad-action-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 20px;
        }

        .cad-empty-state {
            background: rgba(255, 255, 255, 0.05);
            border: 1px dashed rgba(241, 218, 191, 0.4);
            border-radius: 18px;
            padding: 40px 30px;
            text-align: center;
            color: #f9ecdf;
        }

        .shipping-info-grid {
            margin-top: 18px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .shipping-info-row {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }

        .shipping-info-label {
            width: 140px;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: 0.75rem;
            color: #d5c7b7;
        }

        .shipping-info-value {
            flex: 1;
            font-size: 1rem;
            color: #f9f7f2;
        }

        .shipping-tracking-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.08);
            padding: 8px 14px;
            border-radius: 999px;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
        }

        .btn-close {
            right: 17px;
            top: 17px;
            font-size: 13px;
            outline: none;
            box-shadow: 0px 0px;
        }

        .track-table {
            width: 100%;
            max-width: 915px;
            margin: 0px auto;
        }

        .track-table tbody tr td {
            background-color: transparent;
            font-size: 15px;
            font-weight: 400;
            border: 0px;
            padding: 12px 10px;
            letter-spacing: 0.3px;
            color: #413e3e;
        }

        .track-table tbody tr td button {
            background: transparent;
            border: 0px;
            text-decoration: 2px underline;
            color: #413e3e;
            cursor: pointer;
        }

        .fill-check {
            background-color: #323131;
            color: #fff;
            border-radius: 5px 5px;
            display: inline-block;
            padding: 3px 4px;
            font-size: 20px;
            line-height: 1;
            position: relative;
        }

        .no-fill {
            background-color: #BBBBBB;
            border-radius: 5px 5px;
            display: inline-block;
            padding: 3px 4px;
            font-size: 20px;
            line-height: 1;
            width: 30px;
            height: 29px;
        }

        .fill-check:before {
            content: "";
            position: absolute;
            left: 0;
            right: 0;
            width: 1px;
            height: 100%;
            background-color: #222;
            bottom: -26px;
            margin: auto;
        }

        .track-table tbody tr:last-child td:last-child .fill-check:before {
            background: transparent;
        }

        .modal-body .details-generate h5 {
            font-weight: 600;
            letter-spacing: 1px;
            font-size: 18px;
        }

        .modal-body .details-generate h6 {
            margin-bottom: 10px !important;
            font-size: 17px;
        }

        .modal-body .details-generate p {
            font-weight: 300;
            font-size: 15px;
            max-width: 269px;
            line-height: 1.4;
        }

        .modal-body .carousel .carousel-inner {
            width: 75%;
            margin: auto;
            border-radius: 15px 15px;
        }

        .modal-body .carousel .carousel-control-prev svg,
        .modal-body .carousel .carousel-control-next svg {
            background-color: #fff;
            border-radius: 16px;
            padding: 8px;
            width: 46px;
            height: 46px;
        }

        .modal-body .carousel .carousel-indicators {
            position: absolute;
            bottom: -47px;
        }

        .modal-body .carousel .carousel-indicators button {
            width: 9px;
            height: 9px;
            border-radius: 50% 50%;
            margin: 0px 4px;
        }
    </style>

    <div class="container">
        <!-- Header -->
        <div class="order-header">
            <h1>Your Orders</h1>
        </div>

        @if (count($orders) > 0)
            <div class="order-list">
                @foreach ($orders as $index => $order)
                    <div class="order-item">
                        <div class="order-content">
                            <!-- Product Image -->
                            @if ($order['product'])
                                <img src="{{ $order['product']['image'] }}" alt="{{ $order['product']['name'] ?? 'Product' }}"
                                    class="product-image">
                            @else
                                <img src="/assets/images/no-image.jpeg" alt="No Image" class="product-image">
                            @endif

                            <!-- Order Details -->
                            <div class="order-details" data-bs-toggle="collapse"
                                data-bs-target="#product-show{{ $order['id'] }}">
                                <div class="order-number">
                                    {{ $order['product']['name'] ?? 'Product ' . ($index + 1) }}
                                </div>

                                <div class="order-date">
                                    Ordered on: {{ \Carbon\Carbon::parse($order['date'])->format('d/m/y') }}
                                </div>
                                <div class="designer-name">
                                    Order id: {{ $order['order_number'] }}
                                </div>
                            </div>

                            <!-- Pricing and Actions -->
                            <div class="order-pricing">
                                <div class="order-amount">${{ number_format($order['total'], 2) }}</div>

                                <div class="mb-2">
                                    @php
                                        $statusLower = strtolower($order['status']);
                                        $statusClass = 'status-' . $statusLower;
                                        if ($statusLower == 'paid') {
                                            $statusText = 'Process';
                                            $statusClass .= ' text-success';
                                        } elseif ($statusLower == 'pending') {
                                            $statusText = 'Payment Pending';
                                            $statusClass .= ' text-warning';
                                        } elseif ($statusLower == 'failed') {
                                            $statusText = 'Payment Failed!';
                                            $statusClass .= ' text-danger';
                                        } else {
                                            $statusText = ucfirst($statusLower);
                                        }
                                    @endphp
                                    <span class="status-badge {{ $statusClass }}">
                                        {{ $statusText }}
                                    </span>
                                </div>

                                @if (strtolower($order['status']) !== 'paid')
                                    <div class="order-actions">
                                        <button class="btn-secondary complete-payment border-0"
                                            data-order-id="{{ $order['id'] }}">
                                            Complete Payment
                                        </button>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Collapsible Status Tracking -->
                    <div id="product-show{{ $order['id'] }}" class="collapse pb-3 border-bottom mb-4 border-dark">
                        <table class="table track-table bg-transparent">
                            @php
                                // Define all possible statuses in order
                                $statusOrder = [
                                    'order_placed' => ['label' => 'Order Status', 'modal' => 'orderDetailsModal'],
                                    'cad_approved' => ['label' => 'CAD Approved', 'modal' => 'cadDetailsModal'],
                                    'diamond_sourced' => [
                                        'label' => 'Diamond Sourced',
                                        'modal' => 'diamondDetailsModal',
                                    ],
                                    'ring_in_production' => ['label' => 'Ring Status', 'modal' => 'ringstatusModal'],
                                    'certification' => ['label' => 'Certification', 'modal' => 'certificationModal'],
                                    'shipping' => ['label' => 'Shipping', 'modal' => null],
                                    'delivered' => ['label' => 'Delivered', 'modal' => null],
                                ];

                                // Get order stages for this order
                                $orderStages = collect($order['status_history'] ?? []);
                                $completedStatuses = $orderStages->pluck('status')->toArray();

                                // Find the current status (is_current = true)
                                $currentStatus = $orderStages->firstWhere('is_current', true);
                                $currentStatusName = $currentStatus ? $currentStatus['status'] : null;

                                // Determine which status we're at
                                $foundCurrent = false;
                            @endphp

                            @foreach ($statusOrder as $statusKey => $statusInfo)
                                @php
                                    $isCompleted = in_array($statusKey, $completedStatuses);
                                    $isCurrent = $currentStatusName == $statusKey;

                                    // Special handling for CAD Approved - show if there's a pending submission
if ($statusKey == 'cad_approved' && !$isCompleted && !$isCurrent) {
    $hasPendingCad = $order['has_pending_cad'] ?? false;
    if ($hasPendingCad) {
        $isCurrent = true; // Show as current/pending for review
    }
}

// Get order stage entry for this status
$statusEntry = $orderStages->firstWhere('status', $statusKey);

$completedDate = null;
if ($statusEntry && $statusEntry['ended_at']) {
    $completedDate = \Carbon\Carbon::parse($statusEntry['ended_at'])->format(
        'd/m/Y',
    );
} elseif ($isCompleted && $statusEntry && $statusEntry['started_at']) {
    $completedDate = \Carbon\Carbon::parse($statusEntry['started_at'])->format(
        'd/m/Y',
    );
}

$statusText =
    $isCompleted && $completedDate
        ? "Completed on: {$completedDate}"
        : ($isCurrent
            ? ($statusKey == 'cad_approved' && !$isCompleted
                ? 'Pending Your Approval...'
                : 'In Progress...')
            : 'Pending...');
                                @endphp

                                <tr>
                                    <td>
                                        @if ($isCompleted || $isCurrent)
                                            <strong>{{ $statusInfo['label'] }}</strong>
                                        @else
                                            {{ $statusInfo['label'] }}
                                        @endif
                                    </td>
                                    <td>{{ $statusText }}</td>
                                    <td>
                                        @if ($statusInfo['modal'] && ($isCompleted || $isCurrent))
                                            @php
                                                // Special check for diamond_sourced: only show button if admin has uploaded submission
                                                $canViewDiamond = true;
                                                if ($statusKey == 'diamond_sourced') {
                                                    $canViewDiamond = $order['has_diamond_sourced_submission'] ?? false;
                                                }
                                            @endphp
                                            @if ($statusKey == 'diamond_sourced' && !$canViewDiamond)
                                                <span class="text-muted">Not available yet</span>
                                            @else
                                                <button class="" data-bs-toggle="modal"
                                                    data-bs-target="#{{ $statusInfo['modal'] }}"
                                                    data-order-id="{{ $order['id'] }}">
                                                    @if ($statusKey == 'order_placed')
                                                        View Details
                                                    @elseif ($statusKey == 'cad_approved')
                                                        View CAD
                                                    @elseif ($statusKey == 'diamond_sourced')
                                                        View Diamond
                                                    @elseif ($statusKey == 'ring_in_production')
                                                        View Info
                                                    @elseif ($statusKey == 'certification')
                                                        View Cert
                                                    @else
                                                        View
                                                    @endif
                                                </button>
                                            @endif
                                        @elseif ($statusKey == 'shipping' || $statusKey == 'delivered')
                                            <button class="" data-bs-toggle="modal"
                                                data-bs-target="#shippingDetailsModal" data-order-id="{{ $order['id'] }}"
                                                data-view-type="{{ $statusKey }}">
                                                View {{ $statusInfo['label'] }}
                                            </button>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($isCompleted || $isCurrent)
                                            <span class="fill-check">
                                                <svg xmlns="http://www.w3.org/2000/svg" height="21px"
                                                    viewBox="0 -960 960 960" width="21px" fill="#fff">
                                                    <path d="M382-240 154-468l57-57 171 171 367-367 57 57-424 424Z" />
                                                </svg>
                                            </span>
                                        @else
                                            <span class="no-fill"></span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </table>
                    </div>
                @endforeach
            </div>
        @else
            <div class="no-orders">
                <h3>No Orders Yet</h3>
                <p>You haven't placed any orders yet. Start shopping to see your orders here!</p>
                <a href="/community" class="btn-browse">Browse Products</a>
            </div>
        @endif

        <!-- Order Details Modal -->
        <div class="modal fade" id="orderDetailsModal" tabindex="-1" aria-labelledby="orderDetailsModalLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered">
                <div class="modal-content py-5">
                    <div class="modal-header border-secondary">
                        <h5 class="modal-title text-white pro-title text-center text-uppercase w-100">Order Details</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row mt-4 mx-auto" style="max-width: 746px;">
                            <!-- Left Column -->
                            <div class="col-md-12 details-generate text-start">
                                <div class="row">
                                    <div class="col-sm-6">
                                        <h5 class="mb-3 text-white text-uppercase"> Payment Received </h5>
                                    </div>
                                    <div class="col-sm-6 text-end">
                                        <h5 class="text-white mb-0">Order Amount: $<span id="modalOrderAmount">0.00</span>
                                        </h5>
                                    </div>
                                </div>
                                <h6 class="mb-3 text-white text-start"> Order Secured </h6>
                                <p class="text-white"> Payment verified and your build slot is reserved. </p>


                                <div class="row mt-5">
                                    <div class="col-sm-6">
                                        <h5 class="mb-3 text-white text-uppercase"> ORDER CONFIRMED </h5>
                                    </div>
                                    <div class="col-sm-6 text-end">
                                        <h5 class="text-white mb-0">Order id: <span id="modalOrderId">-</span></h5>
                                    </div>
                                </div>
                                <h6 class="mb-3 text-white text-start"> Artisan Assigned </h6>
                                <p class="text-white"> Your order is now with our master atelier. </p>

                                <div class="mt-4 text-center">
                                    <a href="#" id="orderDetailsLink" class="text-white"
                                        style="text-decoration: underline;">
                                        for more details
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Reject Feedback Modal -->
        <div class="modal fade" id="rejectFeedbackModal" tabindex="-1" aria-labelledby="rejectFeedbackModalLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content" style="background-color: #92918ed9; border: 1px solid #585653;">
                    <div class="modal-header border-secondary">
                        <h5 class="modal-title text-white pro-title text-center text-uppercase w-100">Reject CAD Submission
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <form id="rejectFeedbackForm">
                            <div class="mb-3">
                                <label for="rejectFeedbackText" class="form-label text-white">Please provide feedback for
                                    rejection:</label>
                                <textarea class="form-control" id="rejectFeedbackText" rows="5" placeholder="Enter your feedback..." required
                                    style="background-color: rgba(124, 124, 124, 0.3); border-color: #252525; color: #fff;"></textarea>
                            </div>
                            <div class="d-flex gap-2 justify-content-end">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-danger">Reject</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- CAD Details Modal -->
        <div class="modal fade" id="cadDetailsModal" tabindex="-1" aria-labelledby="cadDetailsModalLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered">
                <div class="modal-content py-5">
                    <div class="modal-header border-secondary">
                        <h5 class="modal-title text-white pro-title text-center text-uppercase w-100">CAD Details</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row justify-content-center">
                            <div class="col-12 col-xl-10">
                                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                                    <div>
                                        <h5 class="mb-1 text-uppercase text-white">Review CAD submissions</h5>
                                    </div>
                                </div>
                                <div id="cadSubmissionsContainer" class="cad-carousel-shell">
                                    <!-- Populated via JS -->
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Diamond Details Modal -->
        <div class="modal fade" id="diamondDetailsModal" tabindex="-1" aria-labelledby="diamondDetailsModalLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered">
                <div class="modal-content py-5">
                    <div class="modal-header border-secondary">
                        <h5 class="modal-title text-white pro-title text-center text-uppercase w-100">Diamond Sourced</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row justify-content-center">
                            <div class="col-12 col-xl-10">
                                <div id="diamondSourcedSubmissionsContainer" class="cad-carousel-shell">
                                    <!-- Populated via JS -->
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Ring status Modal -->
        <div class="modal fade" id="ringstatusModal" tabindex="-1" aria-labelledby="ringstatusModalLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered">
                <div class="modal-content py-5">
                    <div class="modal-header border-secondary">
                        <h5 class="modal-title text-white pro-title text-center text-uppercase w-100">Ring Status</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row justify-content-center">
                            <div class="col-12 col-xl-10">
                                <div id="ringStatusSubmissionsContainer" class="cad-carousel-shell">
                                    <!-- Populated via JS -->
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Certification Modal -->
        <div class="modal fade" id="certificationModal" tabindex="-1" aria-labelledby="certificationModalLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered">
                <div class="modal-content py-5">
                    <div class="modal-header border-secondary">
                        <h5 class="modal-title text-white pro-title text-center text-uppercase w-100">Certification</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row justify-content-center">
                            <div class="col-12 col-xl-10">
                                <div id="certificationSubmissionsContainer" class="cad-carousel-shell">
                                    <!-- Populated via JS -->
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Shipping / Delivery Modal -->
        <div class="modal fade" id="shippingDetailsModal" tabindex="-1" aria-labelledby="shippingDetailsModalLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered">
                <div class="modal-content py-5">
                    <div class="modal-header border-secondary">
                        <h5 class="modal-title text-white pro-title text-center text-uppercase w-100 shipping-modal-title">
                            Shipping Details
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row justify-content-center">
                            <div class="col-12 col-xl-9">
                                <div class="d-flex justify-content-between flex-wrap gap-3 mb-4">
                                    <div>
                                        <h5 class="text-uppercase mb-1" id="shippingModalHeading">Shipping Information
                                        </h5>
                                        <p class="mb-0 text-white-50" id="shippingModalSubheading">Tracking and address
                                            details will appear here.</p>
                                    </div>
                                    <div>
                                        <span class="shipping-tracking-pill" id="shippingTrackingBadge">Tracking:
                                            N/A</span>
                                    </div>
                                </div>

                                <div class="shipping-info-grid">
                                    <div class="shipping-info-row">
                                        <span class="shipping-info-label">Status</span>
                                        <span class="shipping-info-value" id="shippingStatusValue">—</span>
                                    </div>
                                    <div class="shipping-info-row">
                                        <span class="shipping-info-label">Estimated arrival</span>
                                        <span class="shipping-info-value" id="shippingEtaValue">—</span>
                                    </div>
                                    <div class="shipping-info-row">
                                        <span class="shipping-info-label">Shipping address</span>
                                        <span class="shipping-info-value" id="shippingAddressValue">—</span>
                                    </div>
                                    <div class="shipping-info-row">
                                        <span class="shipping-info-label">Tracking Details</span>
                                        <span class="shipping-info-value" id="shippingTrackingDetailsValue">No tracking details available</span>
                                    </div>
                                    <div class="shipping-info-row">
                                        <span class="shipping-info-label">Delivery notes</span>
                                        <span class="shipping-info-value" id="shippingNotesValue">No additional
                                            notes</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function() {
                function formatAddressParts(address = {}) {
                    const parts = [
                        address.address,
                        address.address2,
                        address.city,
                        address.state,
                        address.zip,
                        address.country
                    ].filter(Boolean);
                    return parts.length ? parts.join(', ') : 'No shipping address provided';
                }

                // Handle Order Details Modal
                document.querySelectorAll('[data-bs-target="#orderDetailsModal"]').forEach(function(btn) {
                    btn.addEventListener('click', function() {
                        const orderId = this.getAttribute('data-order-id');
                        fetch(`/orders/${orderId}`)
                            .then(response => response.json())
                            .then(data => {
                                document.getElementById('modalOrderAmount').textContent =
                                    parseFloat(data.totalAmount).toFixed(2);
                                document.getElementById('modalOrderId').textContent = data.order
                                    .order_number || data.order.id;

                                // Set the "for more details" link with dynamic order ID
                                const orderDetailsLink = document.getElementById(
                                    'orderDetailsLink');
                                if (orderDetailsLink) {
                                    orderDetailsLink.href = `/orders/${orderId}/details`;
                                }
                            })
                            .catch(error => {
                                console.error('Error fetching order details:', error);
                            });
                    });
                });

                // Handle CAD Details Modal
                document.querySelectorAll('[data-bs-target="#cadDetailsModal"]').forEach(function(btn) {
                    btn.addEventListener('click', function() {
                        const orderId = this.getAttribute('data-order-id');
                        loadCadSubmissions(orderId);
                    });
                });

                function loadCadSubmissions(orderId) {
                    fetch(`/orders/${orderId}/submissions/cad`)
                        .then(response => response.json())
                        .then(data => {
                            const container = document.getElementById('cadSubmissionsContainer');

                            if (!data.success || !data.submissions || data.submissions.length === 0) {
                                container.innerHTML =
                                    '<div class="cad-empty-state"><h5 class="text-uppercase mb-2">CAD coming soon</h5><p class="mb-0">Our studio team is crafting your first CAD preview. We’ll notify you as soon as it is ready for review.</p></div>';
                                return;
                            }

                            // Clear previous STL files list
                            window.stlFilesToLoad = [];

                            let carouselIndicators = '';
                            let carouselSlides = '';
                            const statusLabels = {
                                approved: {
                                    text: 'Approved',
                                    class: 'approved'
                                },
                                rejected: {
                                    text: 'Revisions Requested',
                                    class: 'rejected'
                                },
                                under_review: {
                                    text: 'Under Review',
                                    class: 'under_review'
                                },
                                pending: {
                                    text: 'Pending Review',
                                    class: 'pending'
                                }
                            };

                            data.submissions.forEach(function(submission, submissionIndex) {
                                const statusInfo = statusLabels[submission.status] || statusLabels.pending;
                                const statusBadge =
                                    `<span class="cad-status-pill ${statusInfo.class}">${statusInfo.text}</span>`;

                                const files = submission.files || [];
                                let filesHtml = '';
                                let imageCarouselItems = '';
                                let imageCarouselIndicators = '';
                                let modelViewers = '';

                                files.forEach(function(file, index) {
                                    const fileName = file.name || (file.path ? file.path.split('/')
                                        .pop() : '') || '';
                                    const fileExtension = file.extension || (fileName ? fileName
                                        .split('.').pop() : '') || (file.path ? file.path.split(
                                        '.').pop() : '') || '';

                                    const isImage = /\.(jpg|jpeg|png|gif)$/i.test(fileName) || [
                                        'jpg', 'jpeg', 'png', 'gif'
                                    ].includes(fileExtension.toLowerCase());
                                    const is3D = /\.(glb|stl)$/i.test(fileName) || ['glb', 'stl']
                                        .includes(fileExtension.toLowerCase());
                                    const fileUrl = file.url || file.path;

                                    if (isImage) {
                                        imageCarouselIndicators +=
                                            `<button type="button" data-bs-target="#cadCarousel${submission.id}" data-bs-slide-to="${index}" ${index === 0 ? 'class="active"' : ''}></button>`;
                                        imageCarouselItems += `
                                            <div class="carousel-item ${index === 0 ? 'active' : ''}">
                                                <img src="${fileUrl}" alt="CAD File" class="d-block w-100" style="max-height: 330px; object-fit: contain;">
                                        </div>
                                    `;
                                    } else if (is3D) {
                                        // Add 3D model viewer for GLB/STL files
                                        const modelId = `model-${submission.id}-${index}`;
                                        const isGLB = /\.glb$/i.test(fileName) || fileExtension
                                            .toLowerCase() === 'glb';
                                        const isSTL = /\.stl$/i.test(fileName) || fileExtension
                                            .toLowerCase() === 'stl';

                                        if (isGLB) {
                                            // Use model-viewer for GLB files
                                            modelViewers += `
                                                <div class="mb-4">
                                                    <h6 class="text-white mb-2">${fileName || '3D Model (GLB)'}</h6>
                                                    <model-viewer 
                                                        id="${modelId}"
                                                        src="${fileUrl}" 
                                                        alt="${fileName || '3D Model'}"
                                                        style="width: 100%; height: 390px; background-color: #f0f0f0;"
                                                        camera-controls 
                                                        auto-rotate
                                                        interaction-policy="allow-when-focused">
                                                    </model-viewer>
                                                </div>
                                            `;
                                        } else if (isSTL) {
                                            // Use Three.js for STL files
                                            modelViewers += `
                                                <div class="mb-4">
                                                    <h6 class="text-white mb-2">${fileName || '3D Model (STL)'}</h6>
                                                    <div id="${modelId}" style="width: 100%; height: 390px; background-color: #f0f0f0; border: 1px solid #ddd;"></div>
                                                </div>
                                            `;

                                            // Store STL file info for later initialization
                                            if (!window.stlFilesToLoad) {
                                                window.stlFilesToLoad = [];
                                            }
                                            window.stlFilesToLoad.push({
                                                containerId: modelId,
                                                fileUrl: fileUrl
                                            });
                                        }
                                    } else {
                                        filesHtml +=
                                            `<span class="cad-file-name">${fileName || 'Attachment'}</span>`;
                                    }
                                });

                                const canApproveReject = submission.status === 'pending' || submission
                                    .status === 'under_review';
                                const approveRejectButtons = canApproveReject ? `
                                    <div class="cad-action-buttons">
                                        <button class="btn btn-success px-4 approve-cad" data-order-id="${orderId}" data-submission-id="${submission.id}">
                                            Approve CAD
                                        </button>
                                        <button class="btn btn-danger px-4 reject-cad" data-order-id="${orderId}" data-submission-id="${submission.id}">
                                            Request Revision
                                        </button>
                                    </div>
                                ` : '';

                                const submittedAt = submission.submitted_at ? new Date(submission
                                    .submitted_at).toLocaleString() : 'Pending timestamp';
                                const slideIndicatorActive = submissionIndex === 0 ? 'class="active"' : '';
                                const slideActiveClass = submissionIndex === 0 ? 'active' : '';

                                carouselIndicators +=
                                    `<button type="button" data-bs-target="#cadSubmissionCarousel" data-bs-slide-to="${submissionIndex}" ${slideIndicatorActive} aria-label="Submission ${submissionIndex + 1}"></button>`;

                                const feedbackBlock = submission.feedback ?
                                    `<p class="mb-0 text-warning small"><strong>Your feedback:</strong> ${submission.feedback}</p>` :
                                    '';
                                const studioNotesRow = submission.notes ?
                                    `<div class="cad-info-row">
                                        <span class="cad-info-label">Studio notes</span>
                                        <span class="cad-info-value">${submission.notes}</span>
                                    </div>` : '';
                                const filesRow = filesHtml ?
                                    `<div class="cad-info-row cad-info-files">
                                        <span class="cad-info-label">Files</span>
                                        <span class="cad-info-value">${filesHtml}</span>
                                    </div>` : '';
                                const infoRows = `
                                    <div class="cad-info-grid">
                                        <div class="cad-info-row">
                                            <span class="cad-info-label">Version</span>
                                            <span class="cad-info-value">V${submission.version}</span>
                                        </div>
                                        <div class="cad-info-row">
                                            <span class="cad-info-label">Submitted</span>
                                            <span class="cad-info-value">${submittedAt}</span>
                                        </div>
                                        ${studioNotesRow}
                                        ${filesRow}
                                    </div>
                                `;
                                const imageCarouselBlock = imageCarouselItems ? `
                                    <div class="cad-gallery mb-4">
                                        <div id="cadCarousel${submission.id}" class="carousel slide" data-bs-ride="false">
                                            <div class="carousel-indicators">${imageCarouselIndicators}</div>
                                            <div class="carousel-inner">${imageCarouselItems}</div>
                                            <button class="carousel-control-prev" type="button" data-bs-target="#cadCarousel${submission.id}" data-bs-slide="prev">
                                                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                                                <span class="visually-hidden">Previous</span>
                                            </button>
                                            <button class="carousel-control-next" type="button" data-bs-target="#cadCarousel${submission.id}" data-bs-slide="next">
                                                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                                                <span class="visually-hidden">Next</span>
                                            </button>
                                        </div>
                                    </div>
                                ` : '';

                                carouselSlides += `
                                    <div class="carousel-item ${slideActiveClass}">
                                        <div class="cad-slide-card">
                                            <div class="cad-slide-meta">
                                                <div class="cad-info-block">
                                                    ${infoRows}
                                                </div>
                                                <div class="cad-status-block">
                                                    ${statusBadge}
                                                    ${feedbackBlock}
                                                </div>
                                            </div>

                                            ${imageCarouselBlock}
                                            ${modelViewers}
                                            ${approveRejectButtons}
                                        </div>
                                    </div>
                                `;
                            });

                            const controlsHtml = data.submissions.length > 1 ?
                                `
                                <button class="carousel-control-prev" type="button" data-bs-target="#cadSubmissionCarousel" data-bs-slide="prev">
                                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                                    <span class="visually-hidden">Previous</span>
                                </button>
                                <button class="carousel-control-next" type="button" data-bs-target="#cadSubmissionCarousel" data-bs-slide="next">
                                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                                    <span class="visually-hidden">Next</span>
                                </button>
                                ` : '';

                            container.innerHTML = `
                                <div id="cadSubmissionCarousel" class="carousel slide" data-bs-interval="false">
                                    <div class="carousel-indicators">
                                        ${carouselIndicators}
                                    </div>
                                    <div class="carousel-inner">
                                        ${carouselSlides}
                                    </div>
                                    ${controlsHtml}
                                </div>
                            `;

                            // Initialize GLB viewers after HTML is inserted (model-viewer should auto-initialize, but ensure it's ready)
                            setTimeout(function() {
                                const glbViewers = container.querySelectorAll('model-viewer');
                                glbViewers.forEach(function(viewer) {
                                    // Ensure model-viewer is properly initialized
                                    if (viewer && !viewer.loaded) {
                                        // Force reload if not loaded
                                        const src = viewer.src;
                                        if (src) {
                                            viewer.removeAttribute('src');
                                            setTimeout(function() {
                                                viewer.src = src;
                                            }, 100);
                                        }
                                    }
                                });
                            }, 200);

                            // Initialize STL viewers after HTML is inserted
                            if (window.stlFilesToLoad && window.stlFilesToLoad.length > 0) {
                                setTimeout(function() {
                                    window.stlFilesToLoad.forEach(function(stlFile) {
                                        initializeSTLViewer(stlFile.containerId, stlFile.fileUrl);
                                    });
                                    window.stlFilesToLoad = [];
                                }, 100);
                            }
                        })
                        .catch(error => {
                            console.error('Error fetching CAD submissions:', error);
                            document.getElementById('cadSubmissionsContainer').innerHTML =
                                '<div class="cad-empty-state"><h5 class="text-uppercase mb-2">Unable to load CAD</h5><p class="mb-0">Please refresh the page or try again in a few minutes.</p></div>';
                        });
                }

                // Function to initialize STL viewer
                function initializeSTLViewer(containerId, fileUrl) {
                    const container = document.getElementById(containerId);
                    if (!container || typeof THREE === 'undefined') {
                        console.error('THREE.js not loaded or container not found');
                        return;
                    }

                    // Wait for STLLoader to be available
                    if (typeof THREE.STLLoader === 'undefined') {
                        setTimeout(function() {
                            initializeSTLViewer(containerId, fileUrl);
                        }, 100);
                        return;
                    }

                    try {
                        const scene = new THREE.Scene();
                        scene.background = new THREE.Color(0xf0f0f0);

                        const camera = new THREE.PerspectiveCamera(75, container.clientWidth / container.clientHeight,
                            0.1, 1000);
                        const renderer = new THREE.WebGLRenderer({
                            antialias: true
                        });
                        renderer.setSize(container.clientWidth, container.clientHeight);
                        renderer.setPixelRatio(window.devicePixelRatio);
                        container.appendChild(renderer.domElement);

                        // Add lights
                        const ambientLight = new THREE.AmbientLight(0xffffff, 0.6);
                        scene.add(ambientLight);
                        const directionalLight = new THREE.DirectionalLight(0xffffff, 0.8);
                        directionalLight.position.set(10, 10, 5);
                        scene.add(directionalLight);

                        // Load STL file
                        const loader = new THREE.STLLoader();
                        loader.load(fileUrl, function(geometry) {
                            const material = new THREE.MeshPhongMaterial({
                                color: 0xcccccc,
                                specular: 0x111111,
                                shininess: 200
                            });
                            const mesh = new THREE.Mesh(geometry, material);
                            scene.add(mesh);

                            // Center and scale model
                            geometry.computeBoundingBox();
                            const center = new THREE.Vector3();
                            geometry.boundingBox.getCenter(center);
                            mesh.position.sub(center);

                            const size = geometry.boundingBox.getSize(new THREE.Vector3());
                            const maxDim = Math.max(size.x, size.y, size.z);
                            const scale = 2 / maxDim;
                            mesh.scale.multiplyScalar(scale);

                            // Position camera
                            camera.position.set(0, 0, 3);
                            camera.lookAt(0, 0, 0);

                            // Add orbit controls if available
                            let controls = null;
                            if (typeof THREE.OrbitControls !== 'undefined') {
                                controls = new THREE.OrbitControls(camera, renderer.domElement);
                                controls.enableDamping = true;
                                controls.dampingFactor = 0.05;
                            }

                            function animate() {
                                requestAnimationFrame(animate);
                                if (controls) {
                                    controls.update();
                                } else {
                                    mesh.rotation.y += 0.005;
                                }
                                renderer.render(scene, camera);
                            }
                            animate();

                            // Handle resize
                            const resizeHandler = function() {
                                camera.aspect = container.clientWidth / container.clientHeight;
                                camera.updateProjectionMatrix();
                                renderer.setSize(container.clientWidth, container.clientHeight);
                            };
                            window.addEventListener('resize', resizeHandler);

                            // Store resize handler for cleanup if needed
                            container.dataset.resizeHandler = 'true';
                        }, undefined, function(error) {
                            console.error('Error loading STL:', error);
                            container.innerHTML =
                                '<p class="text-center p-4 text-white">Error loading 3D model. <a href="' +
                                fileUrl + '" download class="text-white">Download file</a> instead.</p>';
                        });
                    } catch (error) {
                        console.error('Error initializing STL viewer:', error);
                        container.innerHTML =
                            '<p class="text-center p-4 text-white">Error initializing 3D viewer. <a href="' + fileUrl +
                            '" download class="text-white">Download file</a> instead.</p>';
                    }
                }

                // Approve CAD submission
                document.addEventListener('click', function(e) {
                    if (e.target.closest('.approve-cad')) {
                        const btn = e.target.closest('.approve-cad');
                        const orderId = btn.getAttribute('data-order-id');
                        const submissionId = btn.getAttribute('data-submission-id');

                        if (confirm('Are you sure you want to approve this CAD submission?')) {
                            fetch(`/orders/${orderId}/submissions/${submissionId}/approve`, {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                    }
                                })
                                .then(response => response.json())
                                .then(data => {
                                    if (data.success) {
                                        Swal.fire({
                                            icon: 'success',
                                            title: 'Approved!',
                                            text: 'CAD submission approved successfully.',
                                            timer: 2000,
                                            showConfirmButton: false
                                        });
                                        loadCadSubmissions(orderId);
                                    } else {
                                        Swal.fire({
                                            icon: 'error',
                                            title: 'Error',
                                            text: data.message || 'Failed to approve submission'
                                        });
                                    }
                                })
                                .catch(error => {
                                    console.error('Error:', error);
                                    Swal.fire({
                                        icon: 'error',
                                        title: 'Error',
                                        text: 'Failed to approve submission. Please try again.'
                                    });
                                });
                        }
                    }

                    // Reject CAD submission
                    if (e.target.closest('.reject-cad')) {
                        const btn = e.target.closest('.reject-cad');
                        const orderId = btn.getAttribute('data-order-id');
                        const submissionId = btn.getAttribute('data-submission-id');

                        // Store order and submission IDs for form submission
                        document.getElementById('rejectFeedbackForm').setAttribute('data-order-id', orderId);
                        document.getElementById('rejectFeedbackForm').setAttribute('data-submission-id',
                            submissionId);

                        // Clear previous feedback
                        document.getElementById('rejectFeedbackText').value = '';

                        // Close the CAD Details modal first
                        const cadModal = bootstrap.Modal.getInstance(document.getElementById(
                            'cadDetailsModal'));
                        if (cadModal) {
                            cadModal.hide();

                            // Wait for modal to close, then show feedback modal
                            document.getElementById('cadDetailsModal').addEventListener('hidden.bs.modal',
                                function showFeedbackModal() {
                                    // Show feedback modal
                                    const rejectModal = new bootstrap.Modal(document.getElementById(
                                        'rejectFeedbackModal'));
                                    rejectModal.show();

                                    // Remove event listener to prevent multiple triggers
                                    document.getElementById('cadDetailsModal').removeEventListener(
                                        'hidden.bs.modal', showFeedbackModal);
                                }, {
                                    once: true
                                });
                        } else {
                            // If CAD modal is not open, show feedback modal directly
                            const rejectModal = new bootstrap.Modal(document.getElementById(
                                'rejectFeedbackModal'));
                            rejectModal.show();
                        }
                    }
                });

                // Handle Reject Feedback Form Submission
                document.getElementById('rejectFeedbackForm').addEventListener('submit', function(e) {
                    e.preventDefault();

                    const form = e.target;
                    const orderId = form.getAttribute('data-order-id');
                    const submissionId = form.getAttribute('data-submission-id');
                    const feedback = document.getElementById('rejectFeedbackText').value.trim();

                    if (!feedback) {
                        alert('Please provide feedback for rejection');
                        return;
                    }

                    // Disable submit button
                    const submitBtn = form.querySelector('button[type="submit"]');
                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Submitting...';

                    fetch(`/orders/${orderId}/submissions/${submissionId}/reject`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({
                                feedback: feedback
                            })
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                // Close modal
                                const rejectModal = bootstrap.Modal.getInstance(document.getElementById(
                                    'rejectFeedbackModal'));
                                rejectModal.hide();

                                // Show success message
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Rejected',
                                    text: 'CAD submission rejected. Admin will be notified to upload a new version.',
                                    timer: 3000,
                                    showConfirmButton: false
                                });

                                // Reload CAD submissions
                                loadCadSubmissions(orderId);
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error',
                                    text: data.message || 'Failed to reject submission'
                                });
                                submitBtn.disabled = false;
                                submitBtn.textContent = 'Reject';
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: 'Failed to reject submission. Please try again.'
                            });
                            submitBtn.disabled = false;
                            submitBtn.textContent = 'Reject';
                        });
                });

                // Handle Diamond Sourced Modal
                document.querySelectorAll('[data-bs-target="#diamondDetailsModal"]').forEach(function(btn) {
                    btn.addEventListener('click', function() {
                        const orderId = this.getAttribute('data-order-id');
                        loadContentSubmission(orderId, 'diamond_sourced',
                            'diamondSourcedSubmissionsContainer');
                    });
                });

                // Handle Ring Status Modal
                document.querySelectorAll('[data-bs-target="#ringstatusModal"]').forEach(function(btn) {
                    btn.addEventListener('click', function() {
                        const orderId = this.getAttribute('data-order-id');
                        loadContentSubmission(orderId, 'ring_status', 'ringStatusSubmissionsContainer');
                    });
                });

                // Handle Certification Modal
                document.querySelectorAll('[data-bs-target="#certificationModal"]').forEach(function(btn) {
                    btn.addEventListener('click', function() {
                        const orderId = this.getAttribute('data-order-id');
                        loadContentSubmission(orderId, 'certification',
                            'certificationSubmissionsContainer');
                    });
                });

                // Generic function to load content submissions (text, video, or audio)
                function loadContentSubmission(orderId, type, containerId) {
                    fetch(`/orders/${orderId}/submissions/${type}`)
                        .then(response => response.json())
                        .then(data => {
                            const container = document.getElementById(containerId);

                            if (!data.success || !data.submissions || data.submissions.length === 0) {
                                const typeLabel = type === 'diamond_sourced' ? 'Diamond Sourced' :
                                    type === 'ring_status' ? 'Ring Status' : 'Certification';
                                container.innerHTML =
                                    `<div class="cad-empty-state"><h5 class="text-uppercase mb-2">${typeLabel} coming soon</h5><p class="mb-0">Our team is preparing the ${typeLabel.toLowerCase()} information. We'll notify you as soon as it's ready.</p></div>`;
                                return;
                            }

                            // Get the latest submission (only one shown to customer)
                            const submission = data.submissions[0];
                            let contentHtml = '';
                            let textContent = '';
                            let filesContent = '';

                            // Check if it's text content
                            if (submission.notes) {
                                textContent = `
                                    <div class="mb-4">
                                        <h5 class="mb-3 text-uppercase text-white">Text Content</h5>
                                        <p class="text-white" style="white-space: pre-wrap;">${submission.notes}</p>
                                    </div>
                                `;
                            }

                            // Check if it's file content (can be multiple files now)
                            if (submission.files && Array.isArray(submission.files) && submission.files.length >
                                0) {
                                let filesHtml =
                                    '<div class="mb-4"><h5 class="mb-3 text-uppercase text-white">Files</h5><div class="d-flex flex-wrap gap-3">';

                                submission.files.forEach((file, index) => {
                                    const fileUrl = file.url || file.path;
                                    const extension = (file.extension || '').toLowerCase();
                                    const isVideo = ['mp4', 'mov', 'avi', 'mkv', 'webm'].includes(
                                    extension);
                                    const isImage = ['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(
                                        extension);
                                    const isPdf = extension === 'pdf';

                                    let mediaHtml = '';
                                    if (isVideo) {
                                        mediaHtml =
                                            `<video controls style="max-width: 100%; max-height: 400px; background: #000;"><source src="${fileUrl}" type="video/${extension || 'mp4'}"></video>`;
                                    } else if (isImage) {
                                        mediaHtml =
                                            `<img src="${fileUrl}" alt="${file.name || 'Image'}" style="max-width: 100%; max-height: 400px; object-fit: contain; cursor: pointer;" onclick="window.open('${fileUrl}', '_blank')">`;
                                    } else if (isPdf) {
                                        mediaHtml =
                                            `<iframe src="${fileUrl}" style="width: 100%; height: 500px; border: none;" type="application/pdf"></iframe><br><a href="${fileUrl}" target="_blank" class="btn btn-outline-light mt-2">Download PDF</a>`;
                                    } else {
                                        mediaHtml =
                                            `<a href="${fileUrl}" target="_blank" class="btn btn-outline-light">${file.name || 'Download File'}</a>`;
                                    }

                                    filesHtml += `
                                        <div class="mb-3" style="flex: 0 0 calc(50% - 12px); min-width: 300px;">
                                            <div class="border rounded p-2" style="background: rgba(255,255,255,0.05);">
                                                ${mediaHtml}
                                                ${file.name ? `<p class="text-white-50 mt-2 mb-0 small">${file.name}</p>` : ''}
                                            </div>
                                        </div>
                                    `;
                                });

                                filesHtml += '</div></div>';
                                filesContent = filesHtml;
                            }

                            // Combine text and files content
                            contentHtml = `
                                <div class="cad-slide-card">
                                    <div class="cad-slide-meta">
                                        <div class="cad-info-block">
                                            ${textContent}
                                            ${filesContent}
                                        </div>
                                        <div class="cad-status-block">
                                            <div class="cad-info-grid">
                                                <div class="cad-info-row">
                                                    <span class="cad-info-label">Version</span>
                                                    <span class="cad-info-value">V${submission.version}</span>
                                                </div>
                                                <div class="cad-info-row">
                                                    <span class="cad-info-label">Submitted</span>
                                                    <span class="cad-info-value">${new Date(submission.submitted_at).toLocaleString()}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            `;

                            container.innerHTML = contentHtml ||
                                '<div class="cad-empty-state"><p class="mb-0">No content available.</p></div>';
                        })
                        .catch(error => {
                            console.error(`Error fetching ${type} submissions:`, error);
                            document.getElementById(containerId).innerHTML =
                                '<div class="cad-empty-state"><h5 class="text-uppercase mb-2">Unable to load content</h5><p class="mb-0">Please refresh the page or try again in a few minutes.</p></div>';
                        });
                }

                // Complete Payment Button
                document.querySelectorAll('.complete-payment').forEach(function(btn) {
                    btn.addEventListener('click', function() {
                        const orderId = this.getAttribute('data-order-id');
                        if (confirm(
                                'This will redirect you to Stripe to complete your payment. Continue?'
                            )) {
                            window.location.href = `/checkout/renew/${orderId}`;
                        }
                    });
                });

                const shippingModalEl = document.getElementById('shippingDetailsModal');
                if (shippingModalEl) {
                    shippingModalEl.addEventListener('show.bs.modal', function(event) {
                        const trigger = event.relatedTarget;
                        if (!trigger) {
                            return;
                        }
                        const orderId = trigger.getAttribute('data-order-id');
                        const viewType = trigger.getAttribute('data-view-type') || 'shipping';

                        const titleEl = shippingModalEl.querySelector('.shipping-modal-title');
                        const headingEl = document.getElementById('shippingModalHeading');
                        const subheadingEl = document.getElementById('shippingModalSubheading');
                        const trackingEl = document.getElementById('shippingTrackingBadge');
                        const statusEl = document.getElementById('shippingStatusValue');
                        const etaEl = document.getElementById('shippingEtaValue');
                        const addressEl = document.getElementById('shippingAddressValue');
                        const trackingDetailsEl = document.getElementById('shippingTrackingDetailsValue');
                        const notesEl = document.getElementById('shippingNotesValue');

                        const isDeliveredView = viewType === 'delivered';
                        titleEl.textContent = isDeliveredView ? 'Delivery Details' : 'Shipping Details';
                        headingEl.textContent = isDeliveredView ? 'Delivery Information' :
                            'Shipping Information';
                        subheadingEl.textContent = isDeliveredView ?
                            'Final destination and confirmation information.' :
                            'Tracking and address details will appear here.';
                        trackingEl.textContent = 'Tracking: Loading...';
                                statusEl.textContent = 'Loading...';
                                etaEl.textContent = 'Loading...';
                                addressEl.textContent = 'Loading address...';
                                trackingDetailsEl.textContent = 'Loading...';
                                notesEl.textContent = 'Loading notes...';

                        fetch(`/orders/${orderId}`)
                            .then(response => response.json())
                            .then(data => {
                                const order = data.order || {};
                                const orderInfo = data.orderInfo || {};
                                const shippingAddress = data.shippingAddress || {};
                                const trackingInfo = data.trackingInfo || {};

                                // Get tracking number from tracking_info or fallback to old fields
                                const trackingNumber = trackingInfo.tracking_number || order.tracking_number || order.tracking_no || order.tracking ||
                                    (order.order_number ? `${order.order_number}` : null);
                                trackingEl.textContent =
                                    `Tracking: ${trackingNumber || 'Pending assignment'}`;

                                // Display tracking details if available
                                if (trackingInfo.tracking_details) {
                                    trackingDetailsEl.textContent = trackingInfo.tracking_details;
                                } else {
                                    trackingDetailsEl.textContent = 'No tracking details available';
                                }

                                const shippingStatus = order.shipping_status || (isDeliveredView ?
                                    'Delivered to customer' :
                                    'Preparing for shipment');
                                statusEl.textContent = shippingStatus;

                                const etaSource = order.estimated_delivery || order.delivery_eta ||
                                    orderInfo.deliveryDate;
                                if (etaSource) {
                                    const eta = new Date(etaSource);
                                    etaEl.textContent = eta.toLocaleDateString(undefined, {
                                        month: 'short',
                                        day: 'numeric',
                                        year: 'numeric'
                                    });
                                } else {
                                    const eta = new Date(order.updated_at || Date.now());
                                    eta.setDate(eta.getDate() + (isDeliveredView ? 0 : 5));
                                    etaEl.textContent = eta.toLocaleDateString(undefined, {
                                        month: 'short',
                                        day: 'numeric',
                                        year: 'numeric'
                                    });
                                }

                                addressEl.textContent = formatAddressParts(shippingAddress);
                                notesEl.textContent = orderInfo.deliveryNotes || order.shipping_notes ||
                                    'No additional notes';
                            })
                            .catch(error => {
                                console.error('Error fetching shipping details:', error);
                                trackingEl.textContent = 'Tracking: unavailable';
                                statusEl.textContent = 'Unable to load status';
                                etaEl.textContent = 'Unable to load ETA';
                                addressEl.textContent = 'Unable to load address';
                                trackingDetailsEl.textContent = 'Unable to load tracking details';
                                notesEl.textContent = 'Unable to load notes';
                            });
                    });
                }
            });
        </script>

        <!-- Model Viewer for 3D files (GLB) -->
        <script type="module" src="https://ajax.googleapis.com/ajax/libs/model-viewer/3.3.0/model-viewer.min.js"></script>

        <!-- Three.js for STL file preview -->
        <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
        <script>
            // Load STLLoader and OrbitControls from unpkg (UMD builds)
            (function() {
                const scripts = [
                    'https://unpkg.com/three@0.128.0/examples/js/loaders/STLLoader.js',
                    'https://unpkg.com/three@0.128.0/examples/js/controls/OrbitControls.js'
                ];

                let loaded = 0;
                scripts.forEach(function(src) {
                    const script = document.createElement('script');
                    script.src = src;
                    script.async = false;
                    script.onload = function() {
                        loaded++;
                        if (loaded === scripts.length) {
                            console.log('Three.js loaders loaded successfully');
                        }
                    };
                    document.head.appendChild(script);
                });
            })();
        </script>
    </div>
@endsection
