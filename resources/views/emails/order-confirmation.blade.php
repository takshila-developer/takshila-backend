<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,100..900;1,100..900&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <title>Takshila Email</title>
</head>

<body style="margin: 0px;">
    <div class="email-container">
        <!-- Header -->
        <table width="100%" border="0" cellspacing="0" cellpadding="0">
            <tr>
                <td class="header">
                    <img src="{{ env('ASSET_URL') }}/assets/images/email-logo.png" alt="Takshila Jewelry"
                        class="logo">
                    <h1>Order Confirmed!</h1>
                    <p>Thank you for your purchase with Takshila Jewelry</p>
                </td>
            </tr>
        </table>

    @php
        // Get product metadata and image URL
        $productMetaData = [];
        $productImageUrl = '';
        $designerName = 'Unknown Designer';

        if ($order->product) {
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
        }

        // Get addresses
        $shippingAddress = is_string($order->shipping_address)
            ? json_decode($order->shipping_address, true)
            : $order->shipping_address;
        $billingAddress = is_string($order->billing_address)
            ? json_decode($order->billing_address, true)
            : $order->billing_address;
    @endphp

    <table style="display: table; width: 100%; max-width: 700px; margin: auto; border-spacing: 0px;">
        <tr>
            <td style="background-color: #000; padding: 30px; text-align: center;">
                <img src="{{ env('ASSET_URL') }}/assets/images/3d-logo-tak.png" width="110" />
            </td>
        </tr>
        <tr>
            <td style="background-color: #000; padding: 17px; border-top: 1px solid #414141;">
                <h5
                    style="margin: 0px; font-family: 'Montserrat', sans-serif; color: #fff; font-size: 19px; text-align: center; text-transform: uppercase;">
                    Order Confirmed!</h5>
                <p
                    style="color: #fff; text-align: center; font-size: 15px; font-family: 'Montserrat', sans-serif; margin-top: 5px; margin-bottom: 5px;">
                    Thank you for your purchase with Takshila Jewelry</p>
            </td>
        </tr>
        <tr>
            <td style="padding: 20px 10px;">
                <table style="width: 100%;">
                    <tr>
                        <td>
                            <p style="font-size: 14px; font-family: 'Montserrat', sans-serif; margin: 0px 0px 5px;">
                                <strong>Order Number:</strong> {{ $order->order_number ?? 'ORD' . $order->id }}
                            </p>
                            <p style="font-size: 14px; font-family: 'Montserrat', sans-serif; margin: 4px 0px;">
                                <strong>Order Date:</strong> {{ $order->created_at->format('M d, Y') }}
                            </p>
                        </td>
                        <td style="text-align: right;">
                            <h3
                                style="font-family: 'Montserrat', sans-serif; font-size: 19px; margin-top: 4px; margin-bottom: 5px;">
                                {{ $order->product ? $order->product->name : 'N/A' }}</h3>
                            <p style="font-family: 'Montserrat', sans-serif; font-size: 15px; margin-top: 3px;">Designed
                                by: {{ $designerName }}</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        @if ($order->product && $productImageUrl)
            <tr>
                <td style="border: 1px solid #cecece;">
                    <table>
                        <tr>
                            <td>
                                <img src="{{ $productImageUrl }}" width="230" style="border-radius: 10px;">
                            </td>
                            <td style="padding-left: 40px; border-left: 1px solid #cecece;">
                                <table style="font-family: 'Montserrat', sans-serif;">
                                    @if (isset($productMetaData['goldType']) || isset($productMetaData['goldKarat']))
                                        <tr style="font-size: 15px;">
                                            @if (isset($productMetaData['goldType']))
                                                <td style="padding: 6px;"><strong>Gold Type:</strong>
                                                    {{ $productMetaData['goldType'] }}</td>
                                            @endif
                                            @if (isset($productMetaData['goldKarat']))
                                                <td style="padding: 6px;"><strong>Gold Karat:</strong>
                                                    {{ $productMetaData['goldKarat'] }}</td>
                                            @endif
                                        </tr>
                                    @endif
                                    @if (isset($productMetaData['ringSize']) || isset($productMetaData['diamondShape']))
                                        <tr style="font-size: 15px;">
                                            @if (isset($productMetaData['ringSize']))
                                                <td style="padding: 6px;"><strong>Ring Size:</strong>
                                                    {{ $productMetaData['ringSize'] }}</td>
                                            @endif
                                            @if (isset($productMetaData['diamondShape']))
                                                <td style="padding: 6px;"><strong>Diamond Shape:</strong>
                                                    {{ $productMetaData['diamondShape'] }}</td>
                                            @endif
                                        </tr>
                                    @endif
                                    @if (isset($productMetaData['quality']) || isset($productMetaData['centerStoneCarat']))
                                        <tr style="font-size: 15px;">
                                            @if (isset($productMetaData['quality']))
                                                <td style="padding: 6px;"><strong>Quality:</strong>
                                                    {{ $productMetaData['quality'] }}</td>
                                            @endif
                                            @if (isset($productMetaData['centerStoneCarat']))
                                                <td style="padding: 6px;"><strong>Center Stone Carat:</strong>
                                                    {{ $productMetaData['centerStoneCarat'] }}</td>
                                            @endif
                                        </tr>
                                    @endif
                                    @if (isset($productMetaData['totalCaratWeight']))
                                        <tr style="font-size: 15px;">
                                            <td style="padding: 6px;"><strong>Total Carat Weight:</strong>
                                                {{ $productMetaData['totalCaratWeight'] }}</td>
                                            <td style="padding: 6px;"></td>
                                        </tr>
                                    @endif
                                </table>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        @endif

        <tr>
            <td style="text-align: center; border: 1px solid #cecece; border-top: 0px;">
                <h3
                    style="font-family: 'Montserrat', sans-serif; font-weight: 700; color: #000; font-size: 26px; margin-bottom: 10px; margin-top: 10px;">
                    Order Summary</h3>
            </td>
        </tr>
        <tr>
            <td
                style="font-family: 'Montserrat', sans-serif; font-size: 22px; text-align: right; padding: 18px 15px; border-left: 1px solid #cecece; border-right: 1px solid #cecece;">
                <strong style="font-family: 'Montserrat', sans-serif; color: #000;">Total:</strong>
                ${{ number_format($order->amount, 2) }}
            </td>
        </tr>

        <tr>
            <td style="border: 1px solid #cecece; padding: 5px 15px;">
                <p style="font-family: 'Montserrat', sans-serif; font-size: 16px;">
                    <strong>Payment Method:</strong>
                    <span style="float: right;">Credit Card</span>
                </p>
            </td>
        </tr>

        @if ($order->additional_details)
            <tr>
                <td style="text-align: center; border: 1px solid #cecece; border-top: 0px;">
                    <h3
                        style="font-family: 'Montserrat', sans-serif; font-weight: 700; color: #000; font-size: 26px; margin-bottom: 10px; margin-top: 10px;">
                        Additional Details</h3>
                </td>
            </tr>
            <tr>
                <td>
                    <p style="font-family: 'Montserrat', sans-serif; font-size: 15px;">{{ $order->additional_details }}
                    </p>
                </td>
            </tr>
        @endif

        @if ($customerInfo && ($shippingAddress || $billingAddress))
            <tr>
                <td style="border: 1px solid #cecece;">
                    <table style="width: 100%">
                        <tr style="font-family: 'Montserrat', sans-serif; font-size: 15px;">
                            <td style="border-right: 1px solid #cecece; width: 50%; padding: 20px 15px;">
                                <h5 style="font-size: 19px; font-weight: 700; margin-bottom: 5px; margin-top: 0px;">
                                    Shipping Address</h5>
                                <p style="margin-top: 4px; max-width: 150px; line-height: 1.4; margin-bottom: 4px;">
                                    {{ $customerInfo['firstName'] ?? '' }} {{ $customerInfo['lastName'] ?? '' }}<br>
                                    {{ $shippingAddress['address'] ?? '' }}<br>
                                    @if (!empty($shippingAddress['address2']))
                                        {{ $shippingAddress['address2'] }}<br>
                                    @endif
                                    {{ $shippingAddress['state'] ?? '' }}, {{ $shippingAddress['zip'] ?? '' }}<br>
                                    {{ $shippingAddress['country'] ?? '' }}
                                </p>
                            </td>
                            <td style="padding: 20px 15px;">
                                <h5 style="font-size: 19px; font-weight: 700; margin-bottom: 5px; margin-top: 0px;">
                                    Billing Address</h5>
                                <p style="margin-top: 4px; max-width: 150px; line-height: 1.4; margin-bottom: 4px;">
                                    {{ $customerInfo['firstName'] ?? '' }} {{ $customerInfo['lastName'] ?? '' }}<br>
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
                </td>
            </tr>
        @endif

        <tr>
            <td style="background-color: #000; text-align: center; padding: 15px 12px;">
                <a href="https://www.facebook.com/profile.php?id=61573803892092" target="_blank"
                    style="color: #333; background-color: #cfcbc6; border: 1px solid #cfcbc6; display: inline-block; padding: 11px; border-radius: 50% 50%; width: 16px; height: 16px; font-size: 16px; line-height: 1;"><i
                        class="fa fa-facebook"></i></a>
                <a href="https://www.instagram.com/takshila.co/?igsh=NWZudm9lbWx4OGRn&utm_source=qr#" target="_blank"
                    style="color: #333; background-color: #cfcbc6; border: 1px solid #cfcbc6; display: inline-block; padding: 11px; border-radius: 50% 50%; width: 16px; height: 16px; font-size: 16px; margin: 0px 6px; line-height: 1;"><i
                        class="fa fa-instagram"></i></a>
                <a href="https://www.linkedin.com/company/takshila-inc/about/?viewAsMember=true" target="_blank"
                    style="color: #333; background-color: #cfcbc6; border: 1px solid #cfcbc6; display: inline-block; padding: 11px; border-radius: 50% 50%; width: 16px; height: 16px; font-size: 16px; line-height: 1;"><i
                        class="fa fa-linkedin"></i></a>
            </td>
        </tr>
        <tr>
            <td
                style="text-align: center; background-color: #000; padding: 14px; border-top: 1px solid #414141; color: #fff; font-family: 'Montserrat', sans-serif;">
                <a href="#"
                    style="color: #fff; text-decoration: none; font-family: 'Montserrat', sans-serif; font-size: 13px; margin-right: 5px;">Privacy
                    Policy</a> |
                <a href="#" style="color: #fff; text-decoration: none; font-size: 13px; margin-left: 5px;">Terms &
                    Conditions</a>
            </td>
        </tr>
    </table>

</body>

</html>
