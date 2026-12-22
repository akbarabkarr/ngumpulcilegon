<?php

declare(strict_types=1);

return [
    'name' => env('APP_NAME', 'NGUMPULCILEGON'),
    'version' => '0.1.0',
    'tagline' => 'Ada Apa di Cilegon Hari Ini? Yuk Ngumpul!',
    'pass_key' => env('APP_KEY') ?: env('OAUTH_GOOGLE_CLIENT_SECRET', 'ngumpulcilegon-event-pass'),
    'env' => env('APP_ENV', 'production'),
    'debug' => env('APP_DEBUG', false),
    'url' => env('APP_URL', 'http://localhost'),
    'timezone' => env('APP_TIMEZONE', 'Asia/Jakarta'),
    'display_timezone' => 'Asia/Jakarta',
    'locale' => env('APP_LOCALE', 'id'),

    'session' => [
        'name' => env('SESSION_NAME', 'ngumpulcilegon_session'),
        'lifetime' => (int) env('SESSION_LIFETIME', 120),
        'idle_timeout' => (int) env('SESSION_IDLE_TIMEOUT', 30),
        'secure' => env('SESSION_SECURE_COOKIE', false),
        'same_site' => env('SESSION_SAME_SITE', 'Lax'),
        'path' => env('SESSION_PATH', '/'),
        'domain' => env('SESSION_DOMAIN', ''),
    ],

    'security' => [
        'headers' => env('SECURITY_HEADERS', true),

        'rate_limit' => [
            'max' => (int) env('RATE_LIMIT_MAX', 60),
            'window' => (int) env('RATE_LIMIT_WINDOW', 60),
        ],

        'uploads' => [
            'max_size' => (int) env('UPLOAD_MAX_SIZE', 2097152),
            'poster_mimes' => ['image/jpeg', 'image/png', 'image/webp'],
            'avatar_mimes' => ['image/jpeg', 'image/png', 'image/webp'],
            'evidence_mimes' => ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'],
        ],
    ],

    'logging' => [
        'level' => env('LOG_LEVEL', 'warning'),
        'channel' => env('LOG_CHANNEL', 'daily'),
    ],
];
