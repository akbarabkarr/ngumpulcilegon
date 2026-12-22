<?php

declare(strict_types=1);

return [
    'driver' => env('DB_CONNECTION', 'mysql'),
    'host' => env('DB_HOST', '127.0.0.1'),
    'port' => env('DB_PORT', '3306'),
    'database' => env('DB_DATABASE', 'ngumpulcilegon'),
    'username' => env('DB_USERNAME', 'root'),
    'password' => env('DB_PASSWORD', ''),
    'charset' => env('DB_CHARSET', 'utf8mb4'),
    'collation' => env('DB_COLLATION', 'utf8mb4_unicode_ci'),
    // Koneksi database memakai UTC; tampilan dikonversi ke Asia/Jakarta.
    'timezone' => env('DB_TIMEZONE', '+00:00'),
    // Simpan waktu dalam UTC.
    'session_timezone' => 'UTC',
];
