<div class="step-body">
    <div class="row">
        <div class="col-md-6">
            <h6 class="mb-3 text-dark">Order Information</h6>
            <table class="table table-sm text-dark">
                <tr>
                    <td><strong>Order Number:</strong></td>
                    <td>{{ $order->order_number }}</td>
                </tr>
                <tr>
                    <td><strong>Order Date:</strong></td>
                    <td>{{ $order->created_at->format('M d, Y h:i A') }}</td>
                </tr>
                <tr>
                    <td><strong>Amount:</strong></td>
                    <td>
                        @include('admin.pages.orders.partials.item-price-inline', [
                            'order' => $order,
                            'item' => $selectedOrderItem,
                            'pricing' => $itemPricing ?? null,
                        ])
                    </td>
                </tr>
                <tr>
                    <td><strong>Payment Status:</strong></td>
                    <td>
                        <span
                            class="badge bg-{{ strtolower($order->payment_status) === 'paid' ? 'success' : 'warning' }}">
                            {{ ucfirst($order->payment_status) }}
                        </span>
                    </td>
                </tr>
            </table>

            <h6 class="mb-3 mt-4 text-dark">Customer Information</h6>
            <table class="table table-sm text-dark">
                <tr>
                    <td><strong>Name:</strong></td>
                    <td>{{ ($customer['firstName'] ?? '') . ' ' . ($customer['lastName'] ?? '') }}</td>
                </tr>
                <tr>
                    <td><strong>Email:</strong></td>
                    <td>{{ $customer['email'] ?? 'N/A' }}</td>
                </tr>
            </table>

            <h6 class="mb-3 mt-4 text-dark">Shipping Address</h6>
            <address class="mb-0 text-dark">
                {{ $shipping['address'] ?? 'N/A' }}<br>
                @if (!empty($shipping['address2']))
                    {{ $shipping['address2'] }}<br>
                @endif
                {{ $shipping['city'] ?? '' }}, {{ $shipping['state'] ?? '' }} {{ $shipping['zip'] ?? '' }}<br>
                {{ $shipping['country'] ?? 'N/A' }}
            </address>
        </div>

        <div class="col-md-6">
            <h6 class="mb-3 text-dark">Product Information</h6>
            @if ($selectedOrderItem && $selectedOrderItem->product)
                <p><strong>Order Item ID:</strong> {{ $selectedOrderItem->order_item_number }}</p>
                <p><strong>Name:</strong> {{ $selectedOrderItem->product->name }}</p>
                @if ($selectedOrderItem->product->user)
                    <p><strong>Designer:</strong> {{ $selectedOrderItem->product->user->name }}</p>
                @endif
            @endif

            @if (!empty($orderItems) && $orderItems->count() > 1)
                <h6 class="mb-3 mt-4 text-dark">All Items In This Order</h6>
                <ul class="mb-0">
                    @foreach ($orderItems as $item)
                        <li>
                            <a href="{{ route('admin.order-items.manage', $item->id) }}">
                                {{ $item->order_item_number }}
                            </a>
                            - {{ $item->product->name ?? 'N/A' }}
                        </li>
                    @endforeach
                </ul>
            @endif

            @if (!empty($attachmentUrls))
                <h6 class="mb-3 mt-4 text-dark">Order Attachments</h6>
                <div class="file-preview-container">
                    @foreach ($attachmentUrls as $attachment)
                        @php
                            $extension = pathinfo($attachment['path'], PATHINFO_EXTENSION);
                            $isImage = in_array(strtolower($extension), ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                        @endphp
                        <div class="file-preview-item">
                            @if ($isImage)
                                <img src="{{ $attachment['url'] }}" alt="Attachment"
                                    onclick="window.open('{{ $attachment['url'] }}', '_blank')"
                                    style="cursor: pointer;">
                            @else
                                <div class="file-icon">
                                    <i class="fas fa-file"></i>
                                </div>
                            @endif
                            <div class="file-name">
                                <a href="{{ $attachment['url'] }}" target="_blank" class="text-decoration-none">
                                    View File
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            @if ($order->additional_details)
                <h6 class="mb-3 mt-4 text-dark">Additional Details</h6>
                <p class="text-dark">{{ $order->additional_details }}</p>
            @endif

            @if (!empty($order->gift_options['enabled']))
                @php
                    $gift = $order->gift_options;
                @endphp
                <h6 class="mb-3 mt-4 text-dark">Gift Options</h6>
                <ul class="list-unstyled text-dark mb-0">
                    <li><strong>Packaging:</strong> {{ $gift['packaging_name'] ?? $gift['packaging'] ?? '—' }}
                        @if (!empty($order->gift_packaging_fee) && (float) $order->gift_packaging_fee > 0)
                            (${{ number_format((float) $order->gift_packaging_fee, 2) }})
                        @else
                            (Free)
                        @endif
                    </li>
                    @if (!empty($gift['to']))
                        <li><strong>To:</strong> {{ $gift['to'] }}</li>
                    @endif
                    @if (!empty($gift['from']))
                        <li><strong>From:</strong> {{ $gift['from'] }}</li>
                    @endif
                    @if (!empty($gift['message']))
                        <li><strong>Message:</strong> {{ $gift['message'] }}</li>
                    @endif
                    <li><strong>Hide prices:</strong> {{ !empty($gift['hide_prices']) ? 'Yes' : 'No' }}</li>
                    @if (!empty($gift['notify_recipient']))
                        <li><strong>Recipient updates:</strong> {{ $gift['recipient_email'] ?? '—' }}</li>
                    @endif
                </ul>
            @endif
        </div>
    </div>

    @if (!$isCompleted)
        <div class="mt-4 pt-3 border-top border-secondary">
            <button type="button" class="btn btn-primary" onclick="updateOrderStatus('{{ $confirmStatus ?? 'order_confirmed' }}')">
                <i class="fas fa-check me-1"></i> Confirm Order
            </button>
            <small class="text-dark d-block mt-2">
                This will confirm the order and allow you to proceed to CAD submission.
            </small>
        </div>
    @endif
</div>
