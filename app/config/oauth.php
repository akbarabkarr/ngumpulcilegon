<?php

declare(strict_types=1);

/**
 * Konfigurasi Google OAuth 2.0.
 *
 * Nilai sensitif (client secret) hanya dibaca dari environment.
 * Daftar admin memakai Google ID (klaim sub) yang sudah terverifikasi,
 * bukan email dari browser.
 */
return [
    'google' => [
        'client_id' => env('OAUTH_GOOGLE_CLIENT_ID', ''),
        'client_secret' => env('OAUTH_GOOGLE_CLIENT_SECRET', ''),
        'redirect_uri' => env('OAUTH_GOOGLE_REDIRECT_URI', ''),
        'scopes' => ['openid', 'email', 'profile'],

        // Opsional: batasi login hanya untuk domain email tertentu.
        'allowed_domains' => array_values(array_filter(array_map(
            static fn (string $domain): string => strtolower(trim($domain)),
            explode(',', (string) env('OAUTH_GOOGLE_ALLOWED_DOMAINS', ''))
        ))),

        // Google ID (sub) yang ditetapkan sebagai admin melalui konfigurasi server.
        'admin_google_ids' => array_values(array_filter(array_map(
            static fn (string $id): string => trim($id),
            explode(',', (string) env('OAUTH_ADMIN_GOOGLE_IDS', ''))
        ))),

        'state_ttl' => (int) env('OAUTH_STATE_TTL', 600),
        'http_timeout' => (int) env('OAUTH_HTTP_TIMEOUT', 10),
        'jwks_ttl' => (int) env('OAUTH_JWKS_TTL', 3600),
        'leeway' => (int) env('OAUTH_CLOCK_LEEWAY', 60),

        'endpoints' => [
            'authorization' => 'https://accounts.google.com/o/oauth2/v2/auth',
            'token' => 'https://oauth2.googleapis.com/token',
            'user_info' => 'https://openidconnect.googleapis.com/v1/userinfo',
            'jwks' => 'https://www.googleapis.com/oauth2/v3/certs',
        ],
        'issuers' => [
            'https://accounts.google.com',
            'accounts.google.com',
        ],
    ],
];
