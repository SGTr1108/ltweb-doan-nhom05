<?php

declare(strict_types=1);

return [

    'currency' => 'VND',

    'timezone' => 'Asia/Ho_Chi_Minh',

    'inventory' => [
        'low_stock_threshold' => 5,
    ],

    'delivery' => [
        'quote_ttl_minutes' => env('DELIVERY_QUOTE_TTL_MINUTES', 15),
        'base_fee' => 5000,
        'fee_per_km' => 3000,
        'minimum_fee' => 10000,
        'max_distance_km' => 10,
    ],

    'review' => [
        'min_rating' => 1,
        'max_rating' => 5,
    ],

    'upload' => [
        'max_size_kb' => 2048,
        'allowed_extensions' => ['jpg', 'jpeg', 'png', 'webp'],
        'disk' => 'public',
        'directory' => 'products',
    ],

];
