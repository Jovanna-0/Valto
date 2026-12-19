<?php

use Illuminate\Support\Str;

return [

    // session driver (vercel uses cookie)
    'driver' => env('SESSION_DRIVER', 'database'),

    // session lifetime in minutes
    'lifetime' => (int) env('SESSION_LIFETIME', 120),
    'expire_on_close' => env('SESSION_EXPIRE_ON_CLOSE', false),

    // encrypt session data
    'encrypt' => env('SESSION_ENCRYPT', false),

    // session files directory
    'files' => storage_path('framework/sessions'),

    // session db connection
    'connection' => env('SESSION_CONNECTION'),

    // session db table
    'table' => env('SESSION_TABLE', 'sessions'),

    // session cache store
    'store' => env('SESSION_STORE'),

    // old session cleanup odds
    'lottery' => [2, 100],

    // session cookie name
    'cookie' => env(
        'SESSION_COOKIE',
        Str::slug(env('APP_NAME', 'laravel'), '_').'_session'
    ),

    // cookie path
    'path' => env('SESSION_PATH', '/'),

    // cookie domain
    'domain' => env('SESSION_DOMAIN'),

    // https-only cookies (true on vercel)
    'secure' => env('SESSION_SECURE_COOKIE'),

    // block js access to session cookie
    'http_only' => env('SESSION_HTTP_ONLY', true),

    // same-site policy for csrf protection
    'same_site' => env('SESSION_SAME_SITE', 'lax'),

    // partitioned cookie flag
    'partitioned' => env('SESSION_PARTITIONED_COOKIE', false),

];
