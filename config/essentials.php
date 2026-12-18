<?php

declare(strict_types=1);

use Mpietrucha\Laravel\Essentials\Favicon\FaviconProviders\GoogleFaviconProvider;
use Mpietrucha\Laravel\Essentials\Favicon\Http\Controllers\FaviconController;
use Mpietrucha\Laravel\Essentials\Money\Models\Discount;
use Mpietrucha\Laravel\Essentials\Money\Models\Discount\Quota;

return [
    'favicon' => [
        'route' => [
            'enabled' => env('ESSENTIALS_FAVICON_ROUTE_ENABLED', true),
            'path' => 'favicon/{domain}',
            'controller' => FaviconController::class,
            'middleware' => [],
            'name' => 'essentials.favicon',
        ],

        'provider' => GoogleFaviconProvider::class,

        'disk' => [
            'driver' => 'local',
            'root' => storage_path('app/favicons'),
        ],

        'sizes' => [16, 32, 64, 128, 256, 512],

        'ttl' => (int) env('ESSENTIALS_FAVICON_TTL', 60 * 60 * 24 * 7),
        'throttle' => (int) env('ESSENTIALS_FAVICON_THROTTLE', 60 * 5),

        'fallback' => [
            'path' => null,
            'max_age' => (int) env('ESSENTIALS_FAVICON_FALLBACK_MAX_AGE', 60),
        ],
    ],

    'locale' => [
        'currency' => env('ESSENTIALS_LOCALE_CURRENCY'),
    ],

    'money' => [
        'discounts' => [
            'enabled' => true,

            'quota' => [
                'table' => 'discount_quotas',
                'model' => Quota::class,
            ],

            'discount' => [
                'table' => 'discounts',
                'model' => Discount::class,
            ],

            'touch_stale_phases' => [
                'schedule' => env('ESSENTIALS_TOUCH_STALE_PHASES_SCHEDULE', true),
            ],
        ],
        'normalize_prices' => [
            'schedule' => env('ESSENTIALS_NORMALIZE_PRICES_SCHEDULE', true),
            'log_activity' => env('ESSENTIALS_NORMALIZE_PRICES_LOG_ACTIVITY', false),
        ],
    ],
];
