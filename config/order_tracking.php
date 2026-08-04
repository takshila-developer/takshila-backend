<?php

/**
 * Standard order tracking — stages seeded into order_stages at order time.
 * Custom production stages (artisan-defined) are inserted between
 * product_approved and final_product at runtime.
 */
return [
    'sort_bands' => [
        'order_confirmed' => 100,
        'product_approved' => 200,
        'custom_production_min' => 300,
        'custom_production_max' => 399,
        'final_product' => 400,
        'product_verified' => 500,
        'shipping' => 600,
        'delivered' => 700,
    ],

    'pipelines' => [
        'standard' => [
            'label' => 'Standard order tracking',
            'stages' => [
                'order_confirmed' => [
                    'label' => 'Order Confirmed',
                    'order' => 100,
                    'view' => 'order_confirmed',
                    'submission_types' => [],
                ],
                'product_approved' => [
                    'label' => 'Product Approval',
                    'order' => 200,
                    'view' => 'product_approved',
                    'submission_types' => ['cad'],
                    'requires_customer_approval' => true,
                    'jewellery_only' => true,
                ],
                'final_product' => [
                    'label' => 'Final Product',
                    'order' => 400,
                    'view' => 'final_product',
                    'submission_types' => ['final_product'],
                ],
                'product_verified' => [
                    'label' => 'Product Verified',
                    'order' => 500,
                    'view' => 'product_verified',
                    'submission_types' => ['product_verified'],
                    'certification_only' => true,
                ],
                'shipping' => [
                    'label' => 'Shipping',
                    'order' => 600,
                    'view' => 'shipping',
                    'submission_types' => ['shipping'],
                ],
                'delivered' => [
                    'label' => 'Delivered',
                    'order' => 700,
                    'view' => 'delivered',
                    'submission_types' => ['delivered'],
                ],
            ],
        ],
    ],

    'default_pipeline' => 'standard',
];
