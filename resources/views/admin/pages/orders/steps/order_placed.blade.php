<div class="step-body">
    <div class="row">
        <div class="col-md-6">
            <h6 class="mb-3 text-white">Order Information</h6>
            <table class="table table-sm text-white">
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
                    <td>${{ number_format($order->amount, 2) }}</td>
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

            <h6 class="mb-3 mt-4 text-white">Customer Information</h6>
            <table class="table table-sm text-white">
                <tr>
                    <td><strong>Name:</strong></td>
                    <td>{{ ($customer['firstName'] ?? '') . ' ' . ($customer['lastName'] ?? '') }}</td>
                </tr>
                <tr>
                    <td><strong>Email:</strong></td>
                    <td>{{ $customer['email'] ?? 'N/A' }}</td>
                </tr>
            </table>

            <h6 class="mb-3 mt-4 text-white">Shipping Address</h6>
            <address class="mb-0 text-white">
                {{ $shipping['address'] ?? 'N/A' }}<br>
                @if (!empty($shipping['address2']))
                    {{ $shipping['address2'] }}<br>
                @endif
                {{ $shipping['city'] ?? '' }}, {{ $shipping['state'] ?? '' }} {{ $shipping['zip'] ?? '' }}<br>
                {{ $shipping['country'] ?? 'N/A' }}
            </address>
        </div>

        <div class="col-md-6">
            <h6 class="mb-3 text-white">Product Information</h6>
            @if ($order->product)
                <p><strong>Name:</strong> {{ $order->product->name }}</p>
                @if ($order->product->user)
                    <p><strong>Designer:</strong> {{ $order->product->user->name }}</p>
                @endif
            @endif

            @if (!empty($attachmentUrls))
                <h6 class="mb-3 mt-4 text-white">Order Attachments</h6>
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
                                    <i class="bx bxs-file"></i>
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
                <h6 class="mb-3 mt-4 text-white">Additional Details</h6>
                <p class="text-white-50">{{ $order->additional_details }}</p>
            @endif
        </div>
    </div>

    @if (!$isCompleted)
        <div class="mt-4 pt-3 border-top border-secondary">
            <button type="button" class="btn btn-primary" onclick="updateOrderStatus('diamond_sourced')">
                <i class="bx bx-check me-1"></i> Mark as Ready for Next Step
            </button>
            <small class="text-white-50 d-block mt-2">
                This will mark the order as placed and allow you to proceed to CAD submission or Diamond Sourcing.
            </small>
        </div>
    @endif
</div>
