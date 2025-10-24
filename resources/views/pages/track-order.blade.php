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

        .tracking-info {
            background: transparent;
            border-radius: 10px;
            overflow: hidden;
            border: 1px solid #000;
            margin-bottom: 20px;
        }

        .tracking-info-header {
            padding: 20px 25px;
            background: rgba(0, 0, 0, 0.05);
            border-bottom: 1px solid #000;
        }

        .tracking-info-header h3 {
            color: #000;
            font-weight: 600;
            font-size: 1.3rem;
            margin: 0;
        }

        .tracking-info-content {
            padding: 25px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 15px;
        }

        .info-item {
            padding: 15px;
            background: transparent;
            border-radius: 8px;
            border: 1px solid #000;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .info-label {
            font-weight: 600;
            color: #000;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 5px;
            word-wrap: break-word;
        }

        .info-value {
            font-size: 1.1rem;
            color: #000;
            font-weight: 500;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .tracking-steps {
            background: transparent;
            border-radius: 10px;
            overflow: hidden;
            border: 1px solid #000;
            margin-bottom: 20px;
        }

        .steps-header {
            padding: 20px 25px;
            background: rgba(0, 0, 0, 0.05);
            border-bottom: 1px solid #000;
        }

        .steps-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: #000;
            margin: 0;
        }

        .steps-content {
            padding: 25px;
        }

        .step {
            display: flex;
            align-items: flex-start;
            margin-bottom: 15px;
            position: relative;
            padding: 15px;
            border: 1px solid #000;
            border-radius: 8px;
            background: transparent;
        }

        .step:not(:last-child)::after {
            content: '';
            position: absolute;
            left: 30px;
            top: 60px;
            width: 2px;
            height: calc(100% + 5px);
            background: #000;
            z-index: 1;
        }

        .step-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 20px;
            position: relative;
            z-index: 2;
            font-weight: bold;
            font-size: 1.2rem;
            border: 2px solid #000;
        }

        .step-icon.completed {
            background: #28a745;
            color: white;
            border-color: #28a745;
        }

        .step-icon.pending {
            background: transparent;
            color: #000;
        }

        .step-content {
            flex: 1;
            padding-top: 5px;
            min-width: 0;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .step-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: #000;
            margin-bottom: 5px;
            word-wrap: break-word;
        }

        .step-description {
            color: #000;
            margin-bottom: 8px;
            line-height: 1.5;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .step-date {
            font-size: 0.9rem;
            color: #8B4513;
            font-weight: 500;
        }

        .product-info {
            background: transparent;
            border-radius: 10px;
            overflow: hidden;
            border: 1px solid #000;
            margin-bottom: 20px;
        }

        .product-header {
            padding: 20px 25px;
            background: rgba(0, 0, 0, 0.05);
            border-bottom: 1px solid #000;
        }

        .product-header h3 {
            color: #000;
            font-weight: 600;
            font-size: 1.3rem;
            margin: 0;
        }

        .product-content {
            padding: 25px;
        }

        .product-grid {
            display: flex;
            align-items: center;
            gap: 25px;
        }

        .product-image {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #8B4513;
            flex-shrink: 0;
        }

        .product-details {
            flex: 1;
            min-width: 0;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .product-details h4 {
            color: #000;
            font-weight: 600;
            font-size: 1.1rem;
            margin-bottom: 5px;
            word-wrap: break-word;
        }

        .product-price {
            font-size: 1.4rem;
            font-weight: 700;
            color: #8B4513;
            margin-bottom: 5px;
            word-wrap: break-word;
        }

        .product-designer {
            color: #000;
            font-size: 0.85rem;
            font-style: italic;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .back-button {
            background: #6c757d;
            color: white;
            padding: 8px 16px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9rem;
            display: inline-block;
            margin-bottom: 20px;
            transition: background 0.3s ease;
        }

        .back-button:hover {
            background: #5a6268;
            color: white;
            text-decoration: none;
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: inline-block;
        }

        .status-paid {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }

        .contact-info {
            background: transparent;
            border-radius: 10px;
            overflow: hidden;
            border: 1px solid #000;
        }

        .contact-header {
            padding: 20px 25px;
            background: rgba(0, 0, 0, 0.05);
            border-bottom: 1px solid #000;
        }

        .contact-header h3 {
            color: #000;
            font-weight: 600;
            font-size: 1.3rem;
            margin: 0;
        }

        .contact-content {
            padding: 25px;
        }

        .contact-content p {
            color: #000;
            margin-bottom: 15px;
        }

        @media (max-width: 768px) {
            .product-grid {
                flex-direction: column;
                text-align: center;
            }

            .info-grid {
                grid-template-columns: 1fr;
            }

            .order-header h1 {
                font-size: 2rem;
            }
        }
    </style>

    <div class="container">
        <a href="/orders" class="back-button">← Back to Orders</a>

        <!-- Header -->
        <div class="order-header">
            <h1>Track Your Order</h1>
            <p class="order-subtitle">Monitor the progress of your jewelry order</p>
        </div>

        <!-- Order Information -->
        <div class="tracking-info">
            <div class="tracking-info-header">
                <h3>Order Information</h3>
            </div>
            <div class="tracking-info-content">
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Order Number</div>
                        <div class="info-value">{{ $trackingData['order_number'] }}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Tracking Number</div>
                        <div class="info-value">{{ $trackingData['tracking_number'] }}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Status</div>
                        <div class="info-value">
                            <span class="status-badge status-{{ strtolower($trackingData['status']) }}">
                                {{ $trackingData['status'] }}
                            </span>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Estimated Delivery</div>
                        <div class="info-value">{{ $trackingData['estimated_delivery'] }}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Carrier</div>
                        <div class="info-value">{{ $trackingData['carrier'] }}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Order Date</div>
                        <div class="info-value">{{ $order->created_at->format('M d, Y') }}</div>
                    </div>
                </div>
            </div>

            <!-- Product Information -->
            <div class="product-info">
                <div class="product-header">
                    <h3>Ordered Product</h3>
                </div>
                <div class="product-content">
                    <div class="product-grid">
                        <img src="{{ $productImage }}" alt="{{ $order->product->name ?? 'Product' }}" class="product-image">
                        <div class="product-details">
                            <h4>{{ $order->product->name ?? 'Custom Jewelry' }}</h4>
                            <div class="product-price">${{ number_format($totalAmount, 2) }}</div>
                            @if ($order->product && $order->product->user)
                                <div class="product-designer">Designed by: {{ $order->product->user->name }}</div>
                            @endif
                            @if ($customerName)
                                <div class="product-designer">Ordered by: {{ $customerName }}</div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tracking Steps -->
            <div class="tracking-steps">
                <div class="steps-header">
                    <h3 class="steps-title">Order Progress</h3>
                </div>
                <div class="steps-content">
                    @foreach ($trackingData['steps'] as $index => $step)
                        <div class="step">
                            <div class="step-icon {{ $step['completed'] ? 'completed' : 'pending' }}">
                                @if ($step['completed'])
                                    ✓
                                @else
                                    {{ $index + 1 }}
                                @endif
                            </div>
                            <div class="step-content">
                                <div class="step-title">{{ $step['title'] }}</div>
                                <div class="step-description">{{ $step['description'] }}</div>
                                @if ($step['completed'] && $step['date'])
                                    <div class="step-date">
                                        Completed on {{ $step['date'] }} at {{ $step['time'] }}
                                    </div>
                                @elseif(!$step['completed'])
                                    <div class="step-date">Pending</div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Shipping Address -->
            @if ($shippingAddress && count($shippingAddress) > 0)
                <div class="tracking-info">
                    <div class="tracking-info-header">
                        <h3>Shipping Address</h3>
                    </div>
                    <div class="tracking-info-content">
                        <div class="info-grid">
                            @foreach ($shippingAddress as $key => $value)
                                @if ($value)
                                    <div class="info-item">
                                        <div class="info-label">{{ ucfirst(str_replace('_', ' ', $key)) }}</div>
                                        <div class="info-value">{{ $value }}</div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            <!-- Contact Information -->
            <div class="contact-info">
                <div class="contact-header">
                    <h3>Need Help?</h3>
                </div>
                <div class="contact-content">
                    <p>If you have any questions about your order or need assistance, please contact our customer service
                        team:</p>
                    <div class="info-grid">
                        <div class="info-item">
                            <div class="info-label">Email</div>
                            <div class="info-value">support@takshila.com</div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Phone</div>
                            <div class="info-value">+1 (555) 123-4567</div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Hours</div>
                            <div class="info-value">Mon-Fri: 9AM-6PM EST</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endsection
