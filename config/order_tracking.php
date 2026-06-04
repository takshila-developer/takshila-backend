<?php

/**
 * Order tracking pipelines — stages per product type.
 *
 * Keys are stored on order_items.tracking_pipeline.
 * At order time, all stages for the resolved pipeline are inserted into order_stages
 * (with sort_order + label). Runtime UI reads order_stages only — not the product.
 * Stage keys match order_stages.stage and submission routing.
 */
return [
    'pipelines' => [
        'jewellery_ring' => [
            'label' => 'Jewellery (ring)',
            'stages' => [
                'order_placed' => [
                    'label' => 'Order Placed',
                    'order' => 1,
                    'view' => 'order_placed',
                    'submission_types' => [],
                ],
                'cad_approved' => [
                    'label' => 'CAD Approved',
                    'order' => 2,
                    'view' => 'cad_approved',
                    'submission_types' => ['cad'],
                    'requires_customer_approval' => true,
                ],
                'diamond_sourced' => [
                    'label' => 'Diamond Sourced',
                    'order' => 3,
                    'view' => 'diamond_sourced',
                    'submission_types' => ['diamond_sourced'],
                ],
                'ring_in_production' => [
                    'label' => 'Ring In Production',
                    'order' => 4,
                    'view' => 'ring_in_production',
                    'submission_types' => ['ring_status'],
                ],
                'certification' => [
                    'label' => 'Certification',
                    'order' => 5,
                    'view' => 'certification',
                    'submission_types' => ['certification'],
                ],
                'shipping' => [
                    'label' => 'Shipping',
                    'order' => 6,
                    'view' => 'shipping',
                    'submission_types' => [],
                ],
                'delivered' => [
                    'label' => 'Delivered',
                    'order' => 7,
                    'view' => 'delivered',
                    'submission_types' => [],
                ],
            ],
        ],

        'jewellery' => [
            'label' => 'Jewellery',
            'stages' => [
                'order_placed' => [
                    'label' => 'Order Placed',
                    'order' => 1,
                    'view' => 'order_placed',
                    'submission_types' => [],
                ],
                'ring_in_production' => [
                    'label' => 'In Production',
                    'order' => 2,
                    'view' => 'ring_in_production',
                    'submission_types' => ['ring_status'],
                ],
                'certification' => [
                    'label' => 'Certification',
                    'order' => 3,
                    'view' => 'certification',
                    'submission_types' => ['certification'],
                ],
                'shipping' => [
                    'label' => 'Shipping',
                    'order' => 4,
                    'view' => 'shipping',
                    'submission_types' => [],
                ],
                'delivered' => [
                    'label' => 'Delivered',
                    'order' => 5,
                    'view' => 'delivered',
                    'submission_types' => [],
                ],
            ],
        ],

        'catalog' => [
            'label' => 'Catalog / custom',
            'stages' => [
                'order_placed' => [
                    'label' => 'Order Placed',
                    'order' => 1,
                    'view' => 'order_placed',
                    'submission_types' => [],
                ],
                'in_production' => [
                    'label' => 'In Production',
                    'order' => 2,
                    'view' => 'ring_in_production',
                    'submission_types' => ['ring_status'],
                    'submission_stage' => 'in_production',
                ],
                'shipping' => [
                    'label' => 'Shipping',
                    'order' => 3,
                    'view' => 'shipping',
                    'submission_types' => [],
                ],
                'delivered' => [
                    'label' => 'Delivered',
                    'order' => 4,
                    'view' => 'delivered',
                    'submission_types' => [],
                ],
            ],
        ],
    ],

    /** Fallback when product/category is missing (legacy orders). */
    'default_pipeline' => 'jewellery_ring',
];
