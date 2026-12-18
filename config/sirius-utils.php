<?php

declare(strict_types=1);

return [
    'country_code'      => env('SIRIUS_UTILS_COUNTRY_CODE', 'ID'),
    'currency_locale'   => env('SIRIUS_UTILS_CURRENCY_LOCALE'),
    'currency'          => env('SIRIUS_UTILS_CURRENCY'),
    'fallback_currency' => env('SIRIUS_UTILS_FALLBACK_CURRENCY', 'USD'),
    'macros'            => false,

    'countries' => [
        'api_key' => env('REST_COUNTRIES_API_KEY'),
        'timeout' => 10, // Seconds per attempt.
        'retries' => 2,
        // Cache successful lookups forever by default. A finite TTL is in seconds.
        'enabled' => true,
        'store'   => null,
        'ttl'     => null,
    ],
];
