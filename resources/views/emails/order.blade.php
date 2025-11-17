<!DOCTYPE html>
<html>

<head>
    <title>Your Ring Design Details - Takshila Jewelry</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 10px;
            background-color: #f8f9fa;
        }

        .header {
            background: linear-gradient(135deg, #000000 0%, #333333 100%);
            padding: 20px 15px;
            text-align: center;
            border-radius: 8px;
            margin-bottom: 20px;
            color: white;
        }

        .logo {
            max-width: 150px;
            height: auto;
            margin-bottom: 15px;
        }

        .header h1 {
            color: white;
            margin: 0;
            font-size: 28px;
        }

        .header p {
            margin: 10px 0 0 0;
            font-size: 16px;
            opacity: 0.9;
        }

        .design-details {
            background-color: #ffffff;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .design-item {
            background-color: #f8f9fa;
            padding: 12px 15px;
            margin-bottom: 8px;
            border-radius: 6px;
            border-left: 4px solid #000000;
        }

        .design-label {
            font-weight: bold;
            color: #495057;
            display: inline-block;
            min-width: 140px;
        }

        .design-value {
            color: #6c757d;
        }

        .image-section {
            text-align: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #e9ecef;
        }

        .generated-image {
            max-width: 100%;
            height: auto;
            border-radius: 8px;
            border: 2px solid #f0f0f0;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e9ecef;
            color: #666;
        }

        @media only screen and (max-width: 600px) {
            body {
                padding: 5px;
            }

            .header {
                padding: 15px 10px;
                margin-bottom: 15px;
            }

            .header h1 {
                font-size: 24px !important;
            }

            .design-details {
                padding: 15px !important;
            }

            .design-item {
                padding: 10px 12px !important;
            }

            .design-label {
                min-width: 120px !important;
                font-size: 14px;
            }

            .design-value {
                font-size: 14px;
            }
        }
    </style>
</head>

<body>
    <div class="header">
        <img src="{{ env('ASSET_URL') }}/assets/images/takshilla-logo1.png" alt="Takshila Jewelry" class="logo">
        <h1>💎 Your Ring Design Details</h1>
        <p>Custom jewelry design specifications</p>
    </div>

    <div class="design-details">
        <h2 style="color: #2c3e50; margin-bottom: 20px;">Design Specifications</h2>

        <div class="design-item">
            <span class="design-label">Gold Type:</span>
            <span class="design-value">{{ $order['goldType'] ?? 'N/A' }}</span>
        </div>

        <div class="design-item">
            <span class="design-label">Gold Karat:</span>
            <span class="design-value">{{ $order['goldKarat'] ?? 'N/A' }}</span>
        </div>

        <div class="design-item">
            <span class="design-label">Ring Size:</span>
            <span class="design-value">{{ $order['ringSize'] ?? 'N/A' }}</span>
        </div>

        <div class="design-item">
            <span class="design-label">Diamond Shape:</span>
            <span class="design-value">{{ $order['diamondShape'] ?? 'N/A' }}</span>
        </div>

        @if (!empty($order['cut']))
            <div class="design-item">
                <span class="design-label">Cut:</span>
                <span class="design-value">{{ $order['cut'] }}</span>
            </div>
        @endif

        @if (!empty($order['clarity']))
            <div class="design-item">
                <span class="design-label">Clarity:</span>
                <span class="design-value">{{ $order['clarity'] }}</span>
            </div>
        @endif

        @if (!empty($order['color']))
            <div class="design-item">
                <span class="design-label">Color:</span>
                <span class="design-value">{{ $order['color'] }}</span>
            </div>
        @endif

        @if (!empty($order['centerStoneCarat']))
            <div class="design-item">
                <span class="design-label">Center Stone Carat:</span>
                <span class="design-value">{{ $order['centerStoneCarat'] }}</span>
            </div>
        @endif

        @if (!empty($order['totalCaratWeight']))
            <div class="design-item">
                <span class="design-label">Total Carat Weight:</span>
                <span class="design-value">{{ $order['totalCaratWeight'] }}</span>
            </div>
        @endif

        @if (!empty($order['ringDesign']))
            <div class="design-item">
                <span class="design-label">Custom Ring Design:</span>
                <span class="design-value">{{ $order['ringDesign'] }}</span>
            </div>
        @endif

        @if (!empty($order['generatedImageUrl']))
            <div class="image-section">
                <h3 style="color: #2c3e50; margin-bottom: 15px;">Generated Design</h3>
                <img src="{{ $order['generatedImageUrl'] }}" alt="Generated Ring Design" class="generated-image">
            </div>
        @endif

        @if (isset($order['additional_details']) && !empty($order['additional_details']))
            <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #e9ecef;">
                <h3 style="color: #2c3e50; margin-bottom: 15px;">Additional Details</h3>
                <div class="design-item" style="background-color: #f8f9fa; padding: 15px; border-radius: 6px;">
                    <p style="color: #6c757d; line-height: 1.6; margin: 0; white-space: pre-wrap; font-size: 14px;">
                        {{ $order['additional_details'] }}</p>
                </div>
            </div>
        @endif
    </div>

    <div class="footer">
        <p>Thank you for choosing Takshila Jewelry for your custom design!</p>
        <p>If you have any questions about this design, please contact us.</p>
        <p><strong>Takshila Jewelry</strong></p>
    </div>
</body>

</html>
