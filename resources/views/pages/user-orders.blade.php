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
                                                ? 'In Progress...'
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
                                        @elseif ($statusKey == 'shipping' || $statusKey == 'delivered')
                                            <button class="" data-order-id="{{ $order['id'] }}"
                                                onclick="viewShipping('{{ $order['id'] }}')">
                                                View Address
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

        <!-- CAD Details Modal -->
        <div class="modal fade" id="cadDetailsModal" tabindex="-1" aria-labelledby="cadDetailsModalLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered">
                <div class="modal-content py-5">
                    <div class="modal-header border-secondary">
                        <h5 class="modal-title text-white pro-title text-center text-uppercase w-100">Cad Details</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row mt-4 mx-auto" style="max-width: 746px;">
                            <div id="cadslide" class="carousel slide" data-bs-ride="carousel">
                                <!-- Indicators/dots -->
                                <div class="carousel-indicators">
                                    <button type="button" data-bs-target="#cadslide" data-bs-slide-to="0"
                                        class="active"></button>
                                    <button type="button" data-bs-target="#cadslide" data-bs-slide-to="1"></button>
                                    <button type="button" data-bs-target="#cadslide" data-bs-slide-to="2"></button>
                                </div>

                                <!-- The slideshow/carousel -->
                                <div class="carousel-inner" id="cadImages">
                                    <!-- Will be populated dynamically -->
                                </div>

                                <!-- Left and right controls/icons -->
                                <button class="carousel-control-prev" type="button" data-bs-target="#cadslide"
                                    data-bs-slide="prev">
                                    <svg xmlns="http://www.w3.org/2000/svg" height="32px" viewBox="0 -960 960 960"
                                        width="32px" fill="#000">
                                        <path d="M400-240 160-480l240-240 56 58-142 142h486v80H314l142 142-56 58Z" />
                                    </svg>
                                </button>
                                <button class="carousel-control-next" type="button" data-bs-target="#cadslide"
                                    data-bs-slide="next">
                                    <svg xmlns="http://www.w3.org/2000/svg" height="32px" viewBox="0 -960 960 960"
                                        width="32px" fill="#000">
                                        <path d="m560-240-56-58 142-142H160v-80h486L504-662l56-58 240 240-240 240Z" />
                                    </svg>
                                </button>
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
                        <h5 class="modal-title text-white pro-title text-center text-uppercase w-100"> Diamond Details</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row mt-4 mx-auto" style="max-width: 746px;">
                            <!-- Left Column -->
                            <div class="col-md-12 details-generate text-start">
                                <h6 class="mb-3 text-white text-start"> Diamond Size </h6>
                                <p class="text-white" id="diamondSize"> Loading... </p>

                                <h6 class="mb-3 text-white text-start mt-4"> Diamond Process </h6>
                                <p class="text-white" id="diamondProcess"> Loading... </p>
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
                        <h5 class="modal-title text-white pro-title text-center text-uppercase w-100"> Ring Status </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row mt-4 mx-auto" style="max-width: 746px;">
                            <!-- Left Column -->
                            <div class="col-md-6 details-generate text-start">
                                <div class="row">
                                    <h5 class="mb-3 text-white"> Molding & Casting </h5>
                                    <p class="text-white"> Your piece has been formed in precious metal. </p>
                                </div>

                                <div class="row mt-4">
                                    <h5 class="mb-3 text-white"> Stone Setting </h5>
                                    <p class="text-white"> Each diamond is secured under microscope by our setters. </p>
                                </div>

                                <div class="row mt-4">
                                    <h5 class="mb-3 text-white"> Finishing & Polish </h5>
                                    <p class="text-white"> Surfaces refined, edges softened, brilliance elevated. </p>
                                </div>
                            </div>

                            <div class="col-sm-6">
                                <img id="ringStatusImage" src="" alt="Ring" class="w-100">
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
                        <h5 class="modal-title text-white pro-title text-center text-uppercase w-100"> Certification </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row mt-4 mx-auto" style="max-width: 746px;">
                            <!-- Left Column -->
                            <div class="col-md-12 details-generate">
                                <div class="row mb-5 text-start">
                                    <h5 class="mb-3 text-white"> CERTIFICATE STATUS: <span class="ml-2"
                                            id="certStatus"> Ongoing/Certified/failed </span> </h5>
                                    <h5 class="mb-3 text-white"> CERTIFICATE DETAILS: <span class="ml-2"
                                            id="certDetails">Your certificate is being generated by...... </span> </h5>
                                </div>
                                <a href="#" class="btn-secondary text-white w-auto mx-auto mt-5" id="viewCertLink">
                                    View Certification </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function() {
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
                        fetch(`/orders/${orderId}`)
                            .then(response => response.json())
                            .then(data => {
                                const cadImagesDiv = document.getElementById('cadImages');
                                cadImagesDiv.innerHTML = '';

                                // Use product images if available
                                if (data.order.product && data.productImage) {
                                    cadImagesDiv.innerHTML = `
                                        <div class="carousel-item active">
                                            <img src="${data.productImage}" alt="CAD" class="d-block w-100">
                                        </div>
                                    `;
                                } else {
                                    cadImagesDiv.innerHTML =
                                        '<div class="carousel-item active"><p class="text-white">No CAD images available</p></div>';
                                }
                            })
                            .catch(error => {
                                console.error('Error fetching CAD details:', error);
                            });
                    });
                });

                // Handle Diamond Details Modal
                document.querySelectorAll('[data-bs-target="#diamondDetailsModal"]').forEach(function(btn) {
                    btn.addEventListener('click', function() {
                        const orderId = this.getAttribute('data-order-id');
                        fetch(`/orders/${orderId}`)
                            .then(response => response.json())
                            .then(data => {
                                const orderInfo = data.orderInfo || {};
                                const centerCarat = orderInfo.centerStoneCarat || 'N/A';
                                const totalCarat = orderInfo.totalCaratWeight || 'N/A';
                                document.getElementById('diamondSize').textContent =
                                    `Center Stone: ${centerCarat} carat, Total: ${totalCarat} carat`;
                                document.getElementById('diamondProcess').textContent = orderInfo
                                    .quality ? `Quality: ${orderInfo.quality}` :
                                    'Details will be updated soon.';
                            })
                            .catch(error => {
                                console.error('Error fetching diamond details:', error);
                            });
                    });
                });

                // Handle Ring Status Modal
                document.querySelectorAll('[data-bs-target="#ringstatusModal"]').forEach(function(btn) {
                    btn.addEventListener('click', function() {
                        const orderId = this.getAttribute('data-order-id');
                        fetch(`/orders/${orderId}`)
                            .then(response => response.json())
                            .then(data => {
                                if (data.productImage) {
                                    document.getElementById('ringStatusImage').src = data
                                        .productImage;
                                }
                            })
                            .catch(error => {
                                console.error('Error fetching ring status:', error);
                            });
                    });
                });

                // Handle Certification Modal
                document.querySelectorAll('[data-bs-target="#certificationModal"]').forEach(function(btn) {
                    btn.addEventListener('click', function() {
                        const orderId = this.getAttribute('data-order-id');
                        fetch(`/orders/${orderId}`)
                            .then(response => response.json())
                            .then(data => {
                                document.getElementById('certStatus').textContent = 'Ongoing';
                                document.getElementById('certDetails').textContent =
                                    'Your certificate is being generated.';
                                // Update certification link if available
                                const certLink = document.getElementById('viewCertLink');
                                if (data.order.attachments && data.order.attachments.certificate) {
                                    certLink.href = data.order.attachments.certificate;
                                    certLink.style.display = 'inline-block';
                                } else {
                                    certLink.style.display = 'none';
                                }
                            })
                            .catch(error => {
                                console.error('Error fetching certification details:', error);
                            });
                    });
                });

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

                function viewShipping(orderId) {
                    fetch(`/orders/${orderId}`)
                        .then(response => response.json())
                        .then(data => {
                            const address = data.shippingAddress || {};
                            const addressText = [
                                address.address,
                                address.address2,
                                address.city,
                                address.state,
                                address.zip,
                                address.country
                            ].filter(Boolean).join(', ');

                            Swal.fire({
                                title: 'Shipping Address',
                                text: addressText || 'No shipping address provided',
                                icon: 'info',
                                confirmButtonText: 'OK'
                            });
                        })
                        .catch(error => {
                            console.error('Error fetching shipping address:', error);
                            Swal.fire({
                                title: 'Error',
                                text: 'Failed to load shipping address',
                                icon: 'error',
                                confirmButtonText: 'OK'
                            });
                        });
                }

                window.viewShipping = viewShipping;
            });
        </script>
    </div>
@endsection
