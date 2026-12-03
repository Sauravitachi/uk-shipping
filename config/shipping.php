<?php

declare(strict_types=1);

return [
    'cache_store' => env('SHIPPING_CACHE_STORE', env('CACHE_STORE', 'redis')),

    'postcode_cache_ttl_seconds' => (int) env('POSTCODE_CACHE_TTL_SECONDS', 60 * 60 * 24 * 30),

    'quotes_cache_ttl_seconds' => (int) env('QUOTES_CACHE_TTL_SECONDS', 60 * 15),

    'volumetric_divisor' => 5000,

    'margin' => [
        'flat_pence' => (int) env('SHIPPING_MARGIN_FLAT_PENCE', 150),
        'percentage_bps' => (int) env('SHIPPING_MARGIN_BPS', 1200),
    ],

    'rate_limits' => [
        'quotes_per_minute' => (int) env('QUOTES_RATE_LIMIT_PER_MINUTE', 30),
    ],

    'alerts' => [
        'admin_email' => env('SHIPPING_ADMIN_ALERT_EMAIL', 'ops@freightlinecarriers.co.uk'),
    ],
];
