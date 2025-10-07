<?php $__env->startSection('content'); ?>
    <title> Success Page</title>
    <style>
        .order-id {
            margin-top: 10px;
            font-size: 1rem;
            color: #000;
        }

        .section {
            margin-top: 30px;
            background: transparent;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .section h2 {
            font-size: 1.3rem;
            margin-bottom: 15px;
            border-bottom: 2px solid #000;
            padding-bottom: 8px;
            color: #000;
        }

        .product-row {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
            padding: 15px;
            background: transparent;
            border-radius: 8px;
            border: 1px solid #000;
        }

        .product-image {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #000;
        }

        .product-details {
            flex: 1;
        }

        .product-title {
            font-size: 1.3rem;
            font-weight: bold;
            color: #000;
            margin-bottom: 10px;
        }

        .price-info {
            font-size: 1.2rem;
            font-weight: bold;
            color: #000;
        }

        .specification-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }

        .spec-item {
            background: transparent;
            padding: 12px;
            border-radius: 6px;
            border-left: 4px solid #000;
            border: 1px solid #000;
        }

        .spec-label {
            font-weight: bold;
            color: #000;
            font-size: 0.9rem;
        }

        .spec-value {
            color: #000;
            font-weight: 500;
        }

        .customer-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }

        .info-item {
            background: transparent;
            padding: 12px;
            border-radius: 6px;
            border-left: 4px solid #000;
            border: 1px solid #000;
        }

        .shipping-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
        }

        .summary-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #000;
        }

        .summary-item:last-child {
            border-bottom: none;
            font-weight: bold;
            font-size: 1.2rem;
            color: #000;
        }

        .status-success {
            display: inline-block;
            background: #d4edda;
            color: #155724;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: bold;
        }
    </style>



    <div class="container pb-4 pt-5">
        <div class="py-5 text-center">
            <div class="confirmation-box rounded-5 p-5" style="background: transparent;">

                <div class="text-center mb-4">
                    <h1>Thank You, <?php echo e($customerName ?? 'Customer'); ?>!</h1>
                    <div class="order-id">Order Number: <strong><?php echo e($orderNumber); ?></strong></div>
                    <div class="mt-2">
                        <span class="status-success">Payment Successful</span>
                    </div>
                </div>

                <!-- Product Details Section -->
                <div class="section">
                    <h2>Product Details</h2>
                    <div class="product-row">
                        <img src="<?php echo e($productImage); ?>" alt="<?php echo e($order->product->name); ?>" class="product-image">
                        <div class="product-details">
                            <div class="product-title"><?php echo e($order->product->name); ?></div>
                            <?php if($order->product->details): ?>
                                <p class="text-muted"><?php echo e($order->product->details); ?></p>
                            <?php endif; ?>
                            <div class="price-info">$<?php echo e(number_format($totalAmount, 2)); ?></div>

                            <?php if($order->product->user): ?>
                                <div class="mt-2">
                                    <small class="text-muted">Designed by:
                                        <strong><?php echo e($order->product->user->name); ?></strong></small>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Product Specifications -->
                <?php if(!empty($orderInfo)): ?>
                    <div class="section">
                        <h2>Custom Specifications</h2>
                        <div class="specification-grid">
                            <?php if(isset($orderInfo['goldType'])): ?>
                                <div class="spec-item">
                                    <div class="spec-label">Gold Type</div>
                                    <div class="spec-value"><?php echo e(ucfirst($orderInfo['goldType'])); ?></div>
                                </div>
                            <?php endif; ?>

                            <?php if(isset($orderInfo['goldKarat'])): ?>
                                <div class="spec-item">
                                    <div class="spec-label">Gold Karat</div>
                                    <div class="spec-value"><?php echo e($orderInfo['goldKarat']); ?></div>
                                </div>
                            <?php endif; ?>

                            <?php if(isset($orderInfo['ringSize'])): ?>
                                <div class="spec-item">
                                    <div class="spec-label">Ring Size</div>
                                    <div class="spec-value"><?php echo e($orderInfo['ringSize']); ?> (US)</div>
                                </div>
                            <?php endif; ?>

                            <?php if(isset($orderInfo['quality'])): ?>
                                <div class="spec-item">
                                    <div class="spec-label">Quality</div>
                                    <div class="spec-value"><?php echo e(ucfirst($orderInfo['quality'])); ?></div>
                                </div>
                            <?php endif; ?>

                            <?php if(isset($orderInfo['totalCaratWeight'])): ?>
                                <div class="spec-item">
                                    <div class="spec-label">Total Carat Weight</div>
                                    <div class="spec-value"><?php echo e($orderInfo['totalCaratWeight']); ?> carat</div>
                                </div>
                            <?php endif; ?>

                            <?php if(isset($orderInfo['diamondShape'])): ?>
                                <div class="spec-item">
                                    <div class="spec-label">Diamond Shape</div>
                                    <div class="spec-value"><?php echo e($orderInfo['diamondShape']); ?></div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Customer Information -->
                <div class="section">
                    <h2>Customer Information</h2>
                    <div class="customer-info">
                        <div class="info-item">
                            <div class="spec-label">Customer Name</div>
                            <div class="spec-value"><?php echo e($customerName); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="spec-label">Email</div>
                            <div class="spec-value"><?php echo e($customerInfo['email'] ?? 'Not provided'); ?></div>
                        </div>
                        <?php if(isset($customerInfo['additional_details'])): ?>
                            <div class="info-item">
                                <div class="spec-label">Additional Details</div>
                                <div class="spec-value"><?php echo e($customerInfo['additional_details']); ?></div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Shipping Information -->
                <div class="section">
                    <h2>Shipping Information</h2>
                    <div class="shipping-info">
                        <div class="info-item">
                            <div class="spec-label">Address</div>
                            <div class="spec-value">
                                <?php echo e($shippingAddress['address'] ?? 'Not provided'); ?>

                                <?php if(isset($shippingAddress['address2'])): ?>
                                    <br><?php echo e($shippingAddress['address2']); ?>

                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="spec-label">City, State ZIP</div>
                            <div class="spec-value">
                                <?php echo e($shippingAddress['state'] ?? 'Not provided'); ?>,
                                <?php echo e($shippingAddress['zip'] ?? 'Not provided'); ?>

                            </div>
                        </div>
                        <div class="info-item">
                            <div class="spec-label">Country</div>
                            <div class="spec-value"><?php echo e($shippingAddress['country'] ?? 'Not provided'); ?></div>
                        </div>
                    </div>
                </div>

                <!-- Order Summary -->
                <div class="section">
                    <h2>Order Summary</h2>
                    <div class="summary-item">
                        <span>Product Price</span>
                        <span>$<?php echo e(number_format($totalAmount, 2)); ?></span>
                    </div>
                    <div class="summary-item">
                        <span>Payment Method</span>
                        <span><?php echo e($paymentMethod); ?></span>
                    </div>
                    <div class="summary-item">
                        <span><strong>Total Amount</strong></span>
                        <span><strong>$<?php echo e(number_format($totalAmount, 2)); ?></strong></span>
                    </div>
                </div>


                <div class="text-center mt-4">
                    <a href="/" class="btn generate-btn rounded-5 me-3">Continue Shopping</a>
                    <a href="/community" class="btn btn-outline-primary rounded-5">Browse More Products</a>
                </div>
            </div>
        </div>

    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Hasnat Khan\Desktop\companies\KB-Solution\takshila\live2\resources\views/pages/order-confirmation.blade.php ENDPATH**/ ?>