<!DOCTYPE html>
<html>

<head>
    <title>Order Status Update - Takshila Jewelry</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!--[if mso]>
    <noscript>
        <xml>
            <o:OfficeDocumentSettings>
                <o:PixelsPerInch>96</o:PixelsPerInch>
            </o:OfficeDocumentSettings>
        </xml>
    </noscript>
    <![endif]-->
    <style>
        /* Reset styles for email clients */
        body,
        table,
        td,
        p,
        a,
        li,
        blockquote {
            -webkit-text-size-adjust: 100%;
            -ms-text-size-adjust: 100%;
        }

        table,
        td {
            mso-table-lspace: 0pt;
            mso-table-rspace: 0pt;
        }

        img {
            -ms-interpolation-mode: bicubic;
            border: 0;
            outline: none;
            text-decoration: none;
        }

        /* Main styles */
        body {
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            min-width: 100%;
            font-family: Arial, sans-serif;
            line-height: 1.4;
            color: #333333;
            background-color: #f4f4f4;
        }

        .email-container {
            max-width: 600px;
            margin: 0 auto;
            background-color: #ffffff;
        }

        .header {
            background-color: #000000;
            padding: 30px 20px;
            text-align: center;
        }

        .header img {
            max-width: 150px;
            height: auto;
            display: block;
            margin: 0 auto 15px auto;
        }

        .header h1 {
            color: #ffffff;
            margin: 0;
            font-size: 28px;
            font-weight: bold;
        }

        .header p {
            color: #ffffff;
            margin: 10px 0 0 0;
            font-size: 16px;
            opacity: 0.9;
        }

        .content {
            padding: 30px 20px;
        }

        .status-box {
            border-left: 4px solid #17a2b8;
            padding: 25px;
            margin-bottom: 20px;
            background-color: #ffffff;
            border: 1px solid #e9ecef;
        }

        .status-processing {
            border-left-color: #ffc107;
        }

        .status-shipped {
            border-left-color: #17a2b8;
        }

        .status-completed {
            border-left-color: #28a745;
        }

        .status-cancelled {
            border-left-color: #dc3545;
        }

        .status-paid {
            border-left-color: #6f42c1;
        }

        .order-info {
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #e9ecef;
        }

        .order-info table {
            width: 100%;
            border-collapse: collapse;
        }

        .order-info td {
            padding: 5px 0;
            vertical-align: top;
        }

        .order-info .label {
            font-weight: bold;
            color: #2c3e50;
            width: 120px;
        }

        .product-section {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #e9ecef;
        }

        .product-image {
            width: 80px;
            height: 80px;
            border-radius: 8px;
            border: 2px solid #f0f0f0;
            display: block;
        }

        .product-info {
            padding-left: 20px;
            vertical-align: top;
        }

        .product-name {
            font-size: 16px;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .designer-name {
            color: #666666;
            font-size: 13px;
            margin-bottom: 10px;
            font-style: italic;
        }

        .tracking-info {
            background-color: #e7f3ff;
            padding: 15px;
            border-radius: 6px;
            margin-top: 15px;
            border-left: 4px solid #17a2b8;
        }

        .footer {
            background-color: #f8f9fa;
            padding: 20px;
            text-align: center;
            border-top: 1px solid #e9ecef;
        }

        .footer p {
            margin: 5px 0;
            color: #666666;
        }

        /* Mobile styles */
        @media only screen and (max-width: 600px) {
            .email-container {
                width: 100% !important;
            }

            .header {
                padding: 20px 15px !important;
            }

            .header h1 {
                font-size: 24px !important;
            }

            .content {
                padding: 20px 15px !important;
            }

            .status-box {
                padding: 15px !important;
            }

            .product-info {
                padding-left: 0 !important;
                padding-top: 15px;
            }
        }
    </style>
</head>

<body>
    <div class="email-container">
        <!-- Header -->
        <table width="100%" border="0" cellspacing="0" cellpadding="0">
            <tr>
                <td class="header">
                    <img src="{{ env('ASSET_URL') }}/assets/images/takshilla-logo1.png" alt="Takshila Jewelry"
                        class="logo">
                    <h1>📦 Order Status Update</h1>
                    <p>Your order status has been updated</p>
                </td>
            </tr>
        </table>

        <!-- Content -->
        <table width="100%" border="0" cellspacing="0" cellpadding="0">
            <tr>
                <td class="content">
                    <div class="status-box status-{{ $order->payment_status }}">
                        <table class="order-info" width="100%" border="0" cellspacing="0" cellpadding="0">
                            <tr>
                                <td class="label">Order Number:</td>
                                <td>{{ $order->order_number ?? 'ORD' . $order->id }}</td>
                            </tr>
                            <tr>
                                <td class="label">Status:</td>
                                <td>
                                    @switch($order->payment_status)
                                        @case('processing')
                                            <span style="color: #ffc107;">🔄 Processing</span>
                                        @break

                                        @case('shipped')
                                            <span style="color: #17a2b8;">📦 Shipped</span>
                                        @break

                                        @case('completed')
                                            <span style="color: #28a745;">✅ Completed</span>
                                        @break

                                        @case('cancelled')
                                            <span style="color: #dc3545;">❌ Cancelled</span>
                                        @break

                                        @case('paid')
                                            <span style="color: #6f42c1;">💳 Paid</span>
                                        @break

                                        @default
                                            <span style="color: #6c757d;">{{ ucfirst($order->payment_status) }}</span>
                                    @endswitch
                                </td>
                            </tr>
                        </table>

                        @switch($order->payment_status)
                            @case('processing')
                                <h3>Your order is being processed</h3>
                                <p>We're preparing your jewelry for shipment. This usually takes 2-3 business days.</p>
                                <p>We'll send you another update when your order ships.</p>
                            @break

                            @case('shipped')
                                <h3>Your order has been shipped!</h3>
                                <p>Great news! Your jewelry is on its way to you.</p>
                                @if ($order->tracking_number ?? false)
                                    @php
                                        $trackingValue = trim((string) $order->tracking_number);
                                        $isTrackingLink = (bool) preg_match('/^(https?:\/\/|www\.)/i', $trackingValue);
                                        $trackingHref = $isTrackingLink
                                            ? (preg_match('/^https?:\/\//i', $trackingValue) ? $trackingValue : 'https://'.$trackingValue)
                                            : null;
                                    @endphp
                                    <div class="tracking-info">
                                        <strong>Tracking ID/Link:</strong>
                                        @if ($trackingHref)
                                            <a href="{{ $trackingHref }}" target="_blank" rel="noopener noreferrer">{{ $trackingValue }}</a>
                                        @else
                                            {{ $trackingValue }}
                                        @endif
                                    </div>
                                @endif
                                <p>You should receive your order within 5-7 business days.</p>
                            @break

                            @case('completed')
                                <h3>Order completed successfully!</h3>
                                <p>Your order has been delivered successfully. We hope you love your new jewelry!</p>
                                <p>Thank you for choosing Takshila Jewelry.</p>
                            @break

                            @case('cancelled')
                                <h3>Order cancelled</h3>
                                <p>Your order has been cancelled. If you have any questions about this cancellation, please
                                    contact us.</p>
                            @break

                            @case('paid')
                                <h3>Payment received!</h3>
                                <p>Your payment has been processed successfully. We'll start preparing your order shortly.</p>
                            @break

                            @default
                                <h3>Status Update</h3>
                                <p>Your order status has been updated to: {{ ucfirst($order->payment_status) }}</p>
                        @endswitch

                        @if ($order->product)
                            @php
                                $imageUrlService = new \App\Services\ImageUrlService();
                                $productImageUrl = $imageUrlService->getProductImageUrl($order->product);
                                $designerName = $order->product->user
                                    ? $order->product->user->name
                                    : 'Unknown Designer';
                            @endphp

                            <table class="product-section" width="100%" border="0" cellspacing="0"
                                cellpadding="0">
                                <tr>
                                    <td>
                                        <img src="{{ $productImageUrl }}" alt="Product Image" class="product-image">
                                    </td>
                                    <td class="product-info">
                                        <div class="product-name">{{ $order->product->name }}</div>
                                        <div class="designer-name">Designed by: {{ $designerName }}</div>
                                        <div style="color: #666; font-size: 14px;">
                                            <strong>Price:</strong> ${{ number_format($order->amount, 2) }}
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        @endif

                        @if ($order->additional_details)
                            <table width="100%" border="0" cellspacing="0" cellpadding="0"
                                style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #e9ecef;">
                                <tr>
                                    <td>
                                        <h3 style="color: #2c3e50; margin-bottom: 15px; font-size: 16px;">Additional
                                            Details</h3>
                                        <table width="100%" border="0" cellspacing="0" cellpadding="0">
                                            <tr>
                                                <td
                                                    style="padding: 10px; background-color: #f8f9fa; border-radius: 4px;">
                                                    <p
                                                        style="color: #666666; line-height: 1.6; margin: 0; white-space: pre-wrap; font-size: 14px;">
                                                        {{ $order->additional_details }}</p>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        @endif
                    </div>
                </td>
            </tr>
        </table>

        <!-- Footer -->
        <table width="100%" border="0" cellspacing="0" cellpadding="0">
            <tr>
                <td class="footer">
                    <p>If you have any questions about your order, please don't hesitate to contact us.</p>
                    <p><strong>Takshila Jewelry</strong></p>
                </td>
            </tr>
        </table>
    </div>
</body>

</html>
