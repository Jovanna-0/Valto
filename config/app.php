<?php

return [

    // app name
    'name' => env('APP_NAME', 'Laravel'),

    // app environment
    'env' => env('APP_ENV', 'production'),

    // debug mode (detailed errors when true)
    'debug' => (bool) env('APP_DEBUG', false),

    // base app url
    'url' => env('APP_URL', 'http://localhost'),

    // default timezone
    'timezone' => env('APP_TIMEZONE', 'UTC'),

    // language settings
    'locale' => env('APP_LOCALE', 'en'),
    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),
    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    // encryption key and cipher
    'cipher' => 'AES-256-CBC',
    'key' => env('APP_KEY'),
    'previous_keys' => [
        ...array_filter(
            explode(',', env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    // maintenance mode storage
    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

];
