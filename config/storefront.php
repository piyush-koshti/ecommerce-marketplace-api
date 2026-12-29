<?php

return [
    'indexing' => env('STOREFRONT_INDEXING_APPROVED', false),
    'public_url' => env('STOREFRONT_PUBLIC_URL', env('APP_URL', 'http://localhost')),
    /*
    |--------------------------------------------------------------------------
    | Storefront content
    |--------------------------------------------------------------------------
    |
    | These are presentation-only campaign messages. Product, category,
    | brand, stock and price information always comes from the database.
    | Replace these strings when approved campaign content is available.
    |
    */
    'brand_name' => env('STOREFRONT_BRAND_NAME', env('APP_NAME', 'Marketplace')),

    'hero' => [
        'eyebrow' => 'THE MARKETPLACE, MADE SIMPLE',
        'title' => 'Find the things you love.',
        'description' => 'Explore products from approved sellers, compare available offers and shop with confidence.',
        'primary_label' => 'Explore products',
        'secondary_label' => 'Browse categories',
    ],

    'promotions' => [
        [
            'eyebrow' => 'DISCOVER MORE',
            'title' => 'A better way to shop',
            'description' => 'Explore a growing collection from marketplace sellers.',
            'tone' => 'lavender',
        ],
        [
            'eyebrow' => 'SHOP WITH CONFIDENCE',
            'title' => 'Products from approved sellers',
            'description' => 'Browse active offers with available inventory.',
            'tone' => 'mint',
        ],
    ],
];
