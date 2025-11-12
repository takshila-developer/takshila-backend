<!DOCTYPE html>
<html>

<head>
    <title>Order Confirmation - Takshila Jewelry</title>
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

        .order-info {
            margin-bottom: 30px;
            padding-bottom: 20px;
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
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #e9ecef;
        }

        .product-image {
            width: 120px;
            height: 120px;
            border-radius: 8px;
            border: 2px solid #f0f0f0;
            display: block;
        }

        .product-info {
            padding-left: 20px;
            vertical-align: top;
        }

        .product-name {
            font-size: 18px;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 10px;
        }

        .designer-name {
            color: #666666;
            font-size: 14px;
            margin-bottom: 15px;
            font-style: italic;
        }

        .attributes-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .attributes-table td {
            padding: 8px;
            background-color: #f8f9fa;
            border-radius: 4px;
            font-size: 13px;
            width: 50%;
        }

        .attribute-label {
            font-weight: bold;
            color: #495057;
            display: block;
        }

        .attribute-value {
            color: #6c757d;
            display: block;
        }

        .order-summary {
            margin-bottom: 30px;
        }

        .order-summary h3 {
            color: #2c3e50;
            margin-bottom: 15px;
            font-size: 18px;
        }

        .order-item {
            padding: 10px 0;
            border-bottom: 1px dashed #ddd;
        }

        .order-item:last-child {
            border-bottom: none;
        }

        .total {
            font-weight: bold;
            font-size: 18px;
            text-align: right;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 2px solid #2c3e50;
            color: #2c3e50;
        }

        .address-section {
            margin-top: 30px;
        }

        .address-box {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 15px;
            width: 48%;
            vertical-align: top;
            display: inline-block;
        }

        .address-title {
            color: #2c3e50;
            font-weight: bold;
            margin-bottom: 10px;
            font-size: 16px;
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

            .address-box {
                width: 100% !important;
                display: block !important;
                margin-bottom: 15px !important;
            }

            .attributes-table td {
                width: 100% !important;
                display: block !important;
                margin-bottom: 8px !important;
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
                    <h1>Order Confirmed!</h1>
                    <p>Thank you for your purchase with Takshila Jewelry</p>
                </td>
            </tr>
        </table>

        <!-- Content -->
        <table width="100%" border="0" cellspacing="0" cellpadding="0">
            <tr>
                <td class="content">
                    <!-- Order Info -->
                    <table class="order-info" width="100%" border="0" cellspacing="0" cellpadding="0">
                        <tr>
                            <td class="label">Order Number:</td>
                            <td>{{ $order->order_number ?? 'ORD' . $order->id }}</td>
                        </tr>
                        <tr>
                            <td class="label">Order Date:</td>
                            <td>{{ $order->created_at->format('M d, Y') }}</td>
                        </tr>
                    </table>

                    <!-- Product Section -->
                    @if ($order->product)
                        @php
                            $imageUrlService = new \App\Services\ImageUrlService();
                            $productImageUrl = $imageUrlService->getProductImageUrl($order->product);
                            // Use order_info for customer selections, fallback to product meta_data
                            $orderInfo = is_string($order->order_info)
                                ? json_decode($order->order_info, true)
                                : $order->order_info ?? [];

                            // If order_info exists, use it; otherwise fall back to product meta_data
                            $productMetaData = !empty($orderInfo)
                                ? $orderInfo
                                : (is_string($order->product->meta_data)
                                    ? json_decode($order->product->meta_data, true)
                                    : $order->product->meta_data ?? []);
                            $designerName = $order->product->user ? $order->product->user->name : 'Unknown Designer';
                        @endphp

                        <table class="product-section" width="100%" border="0" cellspacing="0" cellpadding="0">
                            <tr>
                                <td>
                                    <img src="{{ $productImageUrl }}" alt="Product Image" class="product-image">
                                </td>
                                <td class="product-info">
                                    <div class="product-name">{{ $order->product->name }}</div>
                                    <div class="designer-name">Designed by: {{ $designerName }}</div>

                                    @if ($productMetaData && is_array($productMetaData))
                                        <table class="attributes-table" border="0" cellspacing="0" cellpadding="0">
                                            <tr>
                                                @if (isset($productMetaData['goldType']))
                                                    <td>
                                                        <span class="attribute-label">Gold Type:</span>
                                                        <span
                                                            class="attribute-value">{{ $productMetaData['goldType'] }}</span>
                                                    </td>
                                                @endif
                                                @if (isset($productMetaData['goldKarat']))
                                                    <td>
                                                        <span class="attribute-label">Gold Karat:</span>
                                                        <span
                                                            class="attribute-value">{{ $productMetaData['goldKarat'] }}</span>
                                                    </td>
                                                @endif
                                            </tr>
                                            <tr>
                                                @if (isset($productMetaData['ringSize']))
                                                    <td>
                                                        <span class="attribute-label">Ring Size:</span>
                                                        <span
                                                            class="attribute-value">{{ $productMetaData['ringSize'] }}</span>
                                                    </td>
                                                @endif
                                                @if (isset($productMetaData['diamondShape']))
                                                    <td>
                                                        <span class="attribute-label">Diamond Shape:</span>
                                                        <span
                                                            class="attribute-value">{{ $productMetaData['diamondShape'] }}</span>
                                                    </td>
                                                @endif
                                            </tr>
                                            <tr>
                                                @if (isset($productMetaData['quality']))
                                                    <td>
                                                        <span class="attribute-label">Quality:</span>
                                                        <span
                                                            class="attribute-value">{{ $productMetaData['quality'] }}</span>
                                                    </td>
                                                @endif
                                                @if (isset($productMetaData['centerStoneCarat']))
                                                    <td>
                                                        <span class="attribute-label">Center Stone Carat:</span>
                                                        <span
                                                            class="attribute-value">{{ $productMetaData['centerStoneCarat'] }}</span>
                                                    </td>
                                                @endif
                                            </tr>
                                            <tr>
                                                @if (isset($productMetaData['totalCaratWeight']))
                                                    <td>
                                                        <span class="attribute-label">Total Carat Weight:</span>
                                                        <span
                                                            class="attribute-value">{{ $productMetaData['totalCaratWeight'] }}</span>
                                                    </td>
                                                @endif
                                                @if (isset($productMetaData['cut']))
                                                    <td>
                                                        <span class="attribute-label">Cut:</span>
                                                        <span
                                                            class="attribute-value">{{ $productMetaData['cut'] }}</span>
                                                    </td>
                                                @endif
                                            </tr>
                                            <tr>
                                                @if (isset($productMetaData['clarity']))
                                                    <td>
                                                        <span class="attribute-label">Clarity:</span>
                                                        <span
                                                            class="attribute-value">{{ $productMetaData['clarity'] }}</span>
                                                    </td>
                                                @endif
                                                @if (isset($productMetaData['color']))
                                                    <td>
                                                        <span class="attribute-label">Color:</span>
                                                        <span
                                                            class="attribute-value">{{ $productMetaData['color'] }}</span>
                                                    </td>
                                                @endif
                                            </tr>
                                        </table>
                                    @endif
                                </td>
                            </tr>
                        </table>
                    @endif

                    <!-- Order Summary -->
                    <div class="order-summary">
                        <h3>Order Summary</h3>
                        @if ($order->product)
                            <div class="order-item">
                                <table width="100%" border="0" cellspacing="0" cellpadding="0">
                                    <tr>
                                        <td>{{ $order->product->name }}</td>
                                        <td style="text-align: right;">${{ number_format($order->amount, 2) }}</td>
                                    </tr>
                                </table>
                            </div>
                        @endif
                        <div class="total">Total: ${{ number_format($order->amount, 2) }}</div>

                        <table width="100%" border="0" cellspacing="0" cellpadding="0" style="margin-top: 20px;">
                            <tr>
                                <td class="label">Payment Status:</td>
                                <td>Paid</td>
                            </tr>
                            <tr>
                                <td class="label">Payment Method:</td>
                                <td>Credit Card</td>
                            </tr>
                        </table>
                    </div>

                    <!-- Additional Details Section -->
                    @if ($order->additional_details)
                        <table width="100%" border="0" cellspacing="0" cellpadding="0"
                            style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #e9ecef;">
                            <tr>
                                <td>
                                    <h3 style="color: #2c3e50; margin-bottom: 15px; font-size: 18px;">Additional Details
                                    </h3>
                                    <table width="100%" border="0" cellspacing="0" cellpadding="0">
                                        <tr>
                                            <td style="padding: 10px; background-color: #f8f9fa; border-radius: 4px;">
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

                    <!-- Address Section -->
                    @if ($customerInfo)
                        @php
                            $shippingAddress = is_string($order->shipping_address)
                                ? json_decode($order->shipping_address, true)
                                : $order->shipping_address;
                            $billingAddress = is_string($order->billing_address)
                                ? json_decode($order->billing_address, true)
                                : $order->billing_address;
                        @endphp

                        <table class="address-section" width="100%" border="0" cellspacing="0" cellpadding="0">
                            <tr>
                                <td class="address-box">
                                    <div class="address-title">📦 Shipping Address</div>
                                    <p style="margin: 0; line-height: 1.5;">
                                        {{ $customerInfo['firstName'] ?? '' }}
                                        {{ $customerInfo['lastName'] ?? '' }}<br>
                                        {{ $shippingAddress['address'] ?? '' }}<br>
                                        @if (!empty($shippingAddress['address2']))
                                            {{ $shippingAddress['address2'] }}<br>
                                        @endif
                                        {{ $shippingAddress['state'] ?? '' }}, {{ $shippingAddress['zip'] ?? '' }}<br>
                                        {{ $shippingAddress['country'] ?? '' }}
                                    </p>
                                </td>
                                <td style="width: 4%;"></td>
                                <td class="address-box">
                                    <div class="address-title">💳 Billing Address</div>
                                    <p style="margin: 0; line-height: 1.5;">
                                        {{ $customerInfo['firstName'] ?? '' }}
                                        {{ $customerInfo['lastName'] ?? '' }}<br>
                                        {{ $billingAddress['address'] ?? '' }}<br>
                                        @if (!empty($billingAddress['address2']))
                                            {{ $billingAddress['address2'] }}<br>
                                        @endif
                                        {{ $billingAddress['state'] ?? '' }}, {{ $billingAddress['zip'] ?? '' }}<br>
                                        {{ $billingAddress['country'] ?? '' }}
                                    </p>
                                </td>
                            </tr>
                        </table>
                    @endif
                </td>
            </tr>
        </table>

        <!-- Footer -->
        <table width="100%" border="0" cellspacing="0" cellpadding="0">
            <tr>
                <td class="footer">
                    <p>We'll send you another email when your order ships.</p>
                    <p>If you have any questions, please contact us.</p>
                    <p><strong>Takshila Jewelry</strong></p>
                </td>
            </tr>
        </table>
    </div>
</body>

</html>
