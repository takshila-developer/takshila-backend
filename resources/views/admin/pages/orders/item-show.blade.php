@extends('admin.layouts.app')

@section('content')
    @php
        $paymentBadge = match (strtolower((string) $order->payment_status)) {
            'paid', 'completed', 'success' => 'success',
            'pending' => 'warning',
            'failed', 'cancelled', 'refunded' => 'danger',
            default => 'secondary',
        };
        $customerName = trim(($customer['firstName'] ?? '') . ' ' . ($customer['lastName'] ?? ''));
    @endphp

    <div class="container-xxl flex-grow-1 container-p-y">
        <div class="row mb-3 align-items-center">
            <div class="col">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-1">
                        <li class="breadcrumb-item"><a href="{{ route('admin.orders.index') }}">Orders</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('admin.orders.items', $order->id) }}">{{ $order->order_number }}</a></li>
                        <li class="breadcrumb-item active">{{ $orderItem->order_item_number }}</li>
                    </ol>
                </nav>
                <h4 class="fw-bold mb-0 text-dark">Order Item Details</h4>
                <p class="text-muted mb-0">{{ $orderItem->order_item_number }}</p>
            </div>
            <div class="col-auto d-flex gap-2">
                <a href="{{ route('admin.orders.items', $order->id) }}" class="btn btn-outline-secondary btn-sm">
                    <i class="mdi mdi-arrow-left me-1"></i> Back to items
                </a>
                <a href="{{ route('admin.order-items.manage', $orderItem->id) }}" class="btn btn-primary btn-sm">
                    <i class="mdi mdi-truck-fast me-1"></i> Manage tracking
                </a>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header">
                        <h5 class="mb-0">Summary</h5>
                    </div>
                    <div class="card-body">
                        <div class="text-center mb-3">
                            <img src="{{ $productImage }}" alt="{{ $product?->name ?? 'Product' }}"
                                class="img-fluid rounded border"
                                style="max-height: 280px; width: 100%; object-fit: contain; background: #f8f9fa;">
                        </div>

                        @if (count($productImages) > 1)
                            <div class="d-flex flex-wrap gap-2 justify-content-center mb-3">
                                @foreach ($productImages as $imageUrl)
                                    <a href="{{ $imageUrl }}" target="_blank" rel="noopener noreferrer">
                                        <img src="{{ $imageUrl }}" alt="Product image"
                                            class="rounded border"
                                            style="width: 64px; height: 64px; object-fit: cover;">
                                    </a>
                                @endforeach
                            </div>
                        @endif

                        <h5 class="mb-1">{{ $product?->name ?? 'N/A' }}</h5>
                        @if ($productTypeLabel)
                            <p class="text-muted small mb-2">{{ $productTypeLabel }}</p>
                        @endif

                        @if ($designerName)
                            <p class="mb-1"><strong>Designer:</strong> {{ $designerName }}</p>
                            @if ($designerEmail)
                                <p class="text-muted small mb-3">{{ $designerEmail }}</p>
                            @endif
                        @endif

                        <table class="table table-sm table-borderless mb-0">
                            <tr>
                                <td class="text-muted">Item amount</td>
                                <td class="text-end">
                                    @include('admin.pages.orders.partials.item-price-inline', [
                                        'order' => $order,
                                        'item' => $orderItem,
                                        'pricing' => $itemPricing ?? null,
                                    ])
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted">Commission</td>
                                <td class="text-end">${{ number_format($orderItem->commission ?? 0, 2) }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Royalties</td>
                                <td class="text-end">${{ number_format($orderItem->royalties ?? 0, 2) }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Primary order</td>
                                <td class="text-end">
                                    <a href="{{ route('admin.orders.items', $order->id) }}">{{ $order->order_number }}</a>
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted">Payment</td>
                                <td class="text-end">
                                    <span class="badge bg-{{ $paymentBadge }}">{{ ucfirst($order->payment_status) }}</span>
                                </td>
                            </tr>
                            <tr>
                                <td class="text-muted">Customer</td>
                                <td class="text-end">{{ $customerName ?: '—' }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Email</td>
                                <td class="text-end small">{{ $customer['email'] ?? '—' }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Placed</td>
                                <td class="text-end">{{ $orderItem->created_at?->format('M d, Y H:i') ?? '—' }}</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Product Image</h5>
                    </div>
                    <div class="card-body text-center">
                        <a href="{{ $productImage }}" target="_blank" rel="noopener noreferrer">
                            <img src="{{ $productImage }}" alt="{{ $product?->name ?? 'Product' }}"
                                class="img-fluid rounded border"
                                style="max-height: 420px; max-width: 100%; object-fit: contain; background: #f8f9fa;">
                        </a>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Product Specifications</h5>
                    </div>
                    <div class="card-body">
                        @if (count($productSpecs))
                            <div class="row g-3">
                                @foreach ($productSpecs as $spec)
                                    <div class="col-sm-6 col-md-4">
                                        <div class="border rounded p-3 h-100 bg-light">
                                            <div class="text-muted small text-uppercase mb-1">{{ $spec['label'] }}</div>
                                            <div class="fw-medium text-dark">{{ $spec['value'] }}</div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-muted mb-0">No specification data was saved for this item.</p>
                        @endif

                        @if ($product?->description)
                            <hr>
                            <h6 class="text-muted text-uppercase small">Description</h6>
                            <p class="mb-0">{{ $product->description }}</p>
                        @endif
                    </div>
                </div>

                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Cost Breakdown</h5>
                        <span class="fw-semibold text-dark">List total: ${{ number_format($costBreakdown['itemTotal'] ?? 0, 2) }}</span>
                    </div>
                    <div class="card-body p-0">
                        @if ($hasCostBreakdown)
                            <div class="table-responsive">
                                <table class="table table-striped mb-0">
                                    <tbody>
                                        <tr class="table-light">
                                            <td colspan="2" class="fw-semibold">Raw Material</td>
                                        </tr>
                                        <tr>
                                            <td>Stone Cost</td>
                                            <td class="text-end">${{ number_format($costBreakdown['qualityCost'], 2) }}</td>
                                        </tr>
                                        <tr>
                                            <td>Metal Cost</td>
                                            <td class="text-end">${{ number_format($costBreakdown['metalCost'], 2) }}</td>
                                        </tr>
                                        @if ($costBreakdown['rodiumCost'] > 0)
                                            <tr>
                                                <td>Rhodium Plating</td>
                                                <td class="text-end">${{ number_format($costBreakdown['rodiumCost'], 2) }}</td>
                                            </tr>
                                        @endif

                                        <tr class="table-light">
                                            <td colspan="2" class="fw-semibold">Crafting Charges</td>
                                        </tr>
                                        <tr>
                                            <td>Working Charges</td>
                                            <td class="text-end">${{ number_format($costBreakdown['workingChargesCost'], 2) }}</td>
                                        </tr>
                                        <tr>
                                            <td>Stone Setting</td>
                                            <td class="text-end">${{ number_format($costBreakdown['diamondSettingCost'], 2) }}</td>
                                        </tr>

                                        @if ($costBreakdown['royalties'] > 0 || $costBreakdown['commission'] > 0)
                                            <tr class="table-light">
                                                <td colspan="2" class="fw-semibold">Designer Payout</td>
                                            </tr>
                                        @endif
                                        @if ($costBreakdown['royalties'] > 0)
                                            <tr>
                                                <td>Royalties</td>
                                                <td class="text-end">${{ number_format($costBreakdown['royalties'], 2) }}</td>
                                            </tr>
                                        @endif
                                        @if ($costBreakdown['commission'] > 0)
                                            <tr>
                                                <td>Commission</td>
                                                <td class="text-end">${{ number_format($costBreakdown['commission'], 2) }}</td>
                                            </tr>
                                        @endif

                                        <tr class="table-light">
                                            <td colspan="2" class="fw-semibold">Certification &amp; Shipment</td>
                                        </tr>
                                        <tr>
                                            <td>Certification</td>
                                            <td class="text-end">${{ number_format($costBreakdown['certificationCost'], 2) }}</td>
                                        </tr>
                                        <tr>
                                            <td>Shipment incl. Insurance</td>
                                            <td class="text-end">${{ number_format($costBreakdown['shipmentCost'], 2) }}</td>
                                        </tr>

                                        <tr>
                                            <td>Platform Fee</td>
                                            <td class="text-end">${{ number_format($costBreakdown['platformFee'], 2) }}</td>
                                        </tr>

                                        <tr class="table-light fw-bold">
                                            <td>Total</td>
                                            <td class="text-end">${{ number_format($costBreakdown['itemTotal'], 2) }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            @if (abs($costBreakdown['breakdownTotal'] - $costBreakdown['itemTotal']) > 0.02)
                                <p class="text-muted small px-3 py-2 mb-0 border-top">
                                    Line items may not fully reconcile for older orders. The item amount above is the charged total.
                                </p>
                            @endif
                        @else
                            <div class="p-4">
                                <p class="text-muted mb-0">No cost breakdown was stored for this order item.</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
