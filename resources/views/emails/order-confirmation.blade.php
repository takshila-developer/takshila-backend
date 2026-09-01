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
            <td style="background-color: #000; padding: 0px; text-align: center;">
                <img src="{{ env('ASSET_URL') }}/assets/images/email-logo.png" width="290" />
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
        @php
            $emailSubtotal = $order->subtotal_amount !== null
                ? (float) $order->subtotal_amount
                : (float) $order->amount;
            $emailDiscount = (float) ($order->discount_amount ?? 0);
            $emailTotal = (float) $order->amount;
        @endphp
        <tr>
            <td
                style="font-family: 'Montserrat', sans-serif; font-size: 16px; text-align: right; padding: 18px 15px; border-left: 1px solid #cecece; border-right: 1px solid #cecece;">
                @if ($emailDiscount > 0)
                    <p style="margin: 0 0 8px 0;">
                        <strong style="color: #000;">Subtotal:</strong>
                        ${{ number_format($emailSubtotal, 2) }}
                    </p>
                    <p style="margin: 0 0 8px 0; color: #0a7a2f;">
                        <strong>Discount{{ $order->discount_code ? ' ('.$order->discount_code.')' : '' }}:</strong>
                        -${{ number_format($emailDiscount, 2) }}
                    </p>
                @endif
                <p style="margin: 0; font-size: 22px;">
                    <strong style="font-family: 'Montserrat', sans-serif; color: #000;">Total:</strong>
                    ${{ number_format($emailTotal, 2) }}
                </p>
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
                                    {{ $shippingAddress['state'] ?? '' }},{{ $shippingAddress['city'] ?? '' }}, {{ $shippingAddress['zip'] ?? '' }}<br>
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
                                    {{ $billingAddress['state'] ?? '' }}, {{ $billingAddress['city'] ?? '' }}, {{ $billingAddress['zip'] ?? '' }}<br>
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
                <a href="https://www.instagram.com/takshila.co/?igsh=NWZudm9lbWx4OGRn&utm_source=qr#" target="_blank" style="color: #333; background-color: #cfcbc6;  border: 1px solid #cfcbc6; display: inline-block; padding: 11px; border-radius: 50% 50%; width: 16px; height: 16px; font-size: 16px; margin: 0px 6px;line-height: 1;"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-instagram" viewBox="0 0 16 16">
                  <path d="M8 0C5.829 0 5.556.01 4.703.048 3.85.088 3.269.222 2.76.42a3.9 3.9 0 0 0-1.417.923A3.9 3.9 0 0 0 .42 2.76C.222 3.268.087 3.85.048 4.7.01 5.555 0 5.827 0 8.001c0 2.172.01 2.444.048 3.297.04.852.174 1.433.372 1.942.205.526.478.972.923 1.417.444.445.89.719 1.416.923.51.198 1.09.333 1.942.372C5.555 15.99 5.827 16 8 16s2.444-.01 3.298-.048c.851-.04 1.434-.174 1.943-.372a3.9 3.9 0 0 0 1.416-.923c.445-.445.718-.891.923-1.417.197-.509.332-1.09.372-1.942C15.99 10.445 16 10.173 16 8s-.01-2.445-.048-3.299c-.04-.851-.175-1.433-.372-1.941a3.9 3.9 0 0 0-.923-1.417A3.9 3.9 0 0 0 13.24.42c-.51-.198-1.092-.333-1.943-.372C10.443.01 10.172 0 7.998 0zm-.717 1.442h.718c2.136 0 2.389.007 3.232.046.78.035 1.204.166 1.486.275.373.145.64.319.92.599s.453.546.598.92c.11.281.24.705.275 1.485.039.843.047 1.096.047 3.231s-.008 2.389-.047 3.232c-.035.78-.166 1.203-.275 1.485a2.5 2.5 0 0 1-.599.919c-.28.28-.546.453-.92.598-.28.11-.704.24-1.485.276-.843.038-1.096.047-3.232.047s-2.39-.009-3.233-.047c-.78-.036-1.203-.166-1.485-.276a2.5 2.5 0 0 1-.92-.598 2.5 2.5 0 0 1-.6-.92c-.109-.281-.24-.705-.275-1.485-.038-.843-.046-1.096-.046-3.233s.008-2.388.046-3.231c.036-.78.166-1.204.276-1.486.145-.373.319-.64.599-.92s.546-.453.92-.598c.282-.11.705-.24 1.485-.276.738-.034 1.024-.044 2.515-.045zm4.988 1.328a.96.96 0 1 0 0 1.92.96.96 0 0 0 0-1.92m-4.27 1.122a4.109 4.109 0 1 0 0 8.217 4.109 4.109 0 0 0 0-8.217m0 1.441a2.667 2.667 0 1 1 0 5.334 2.667 2.667 0 0 1 0-5.334"/>
                </svg></a>
                <a href="https://www.linkedin.com/company/takshila-inc/abou t/?viewAsMember=true" target="_blank" style="color: #333;background-color: #cfcbc6; border: 1px solid #cfcbc6; display: inline-block; padding: 11px; border-radius: 50% 50%; width: 16px; height: 16px; font-size: 16px; line-height: 1;"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-linkedin" viewBox="0 0 16 16">
                  <path d="M0 1.146C0 .513.526 0 1.175 0h13.65C15.474 0 16 .513 16 1.146v13.708c0 .633-.526 1.146-1.175 1.146H1.175C.526 16 0 15.487 0 14.854zm4.943 12.248V6.169H2.542v7.225zm-1.2-8.212c.837 0 1.358-.554 1.358-1.248-.015-.709-.52-1.248-1.342-1.248S2.4 3.226 2.4 3.934c0 .694.521 1.248 1.327 1.248zm4.908 8.212V9.359c0-.216.016-.432.08-.586.173-.431.568-.878 1.232-.878.869 0 1.216.662 1.216 1.634v3.865h2.401V9.25c0-2.22-1.184-3.252-2.764-3.252-1.274 0-1.845.7-2.165 1.193v.025h-.016l.016-.025V6.169h-2.4c.03.678 0 7.225 0 7.225z"/>
                </svg></a>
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
