<?php

declare(strict_types=1);

/**
 * Konfigurasi navigasi pengguna NGUMPULCILEGON.
 *
 * Modul baru (misalnya UMKM atau Chat) dapat ditambahkan di sini setelah
 * route, controller, dan halamannya benar-benar tersedia. Saat ini hanya
 * fitur yang sudah ada di proyek yang ditampilkan.
 */
return [
    // Navigasi utama desktop & tablet.
    'desktop' => [
        ['key' => 'peta', 'label' => 'Peta', 'href' => '/peta', 'icon' => 'map'],
        ['key' => 'jelajahi', 'label' => 'Jelajahi', 'href' => '/jelajahi', 'icon' => 'compass'],
        ['key' => 'komunitas', 'label' => 'Komunitas', 'href' => '/komunitas', 'icon' => 'users-round'],
        ['key' => 'tempat', 'label' => 'Tempat', 'href' => '/tempat', 'icon' => 'map-pin'],
        ['key' => 'umkm', 'label' => 'UMKM', 'href' => '/umkm', 'icon' => 'store'],
    ],

    // Aksi cepat di topbar (desktop & tablet).
    'quick_action' => [
        'key' => 'buat',
        'label' => 'Buat Event',
        'short_label' => 'Buat',
        'href' => '/event/buat',
        'icon' => 'circle-plus',
    ],

    // Navigasi bawah mobile (maksimal lima menu).
    'mobile' => [
        ['key' => 'peta', 'label' => 'Beranda', 'href' => '/peta', 'icon' => 'map', 'center' => false],
        ['key' => 'jelajahi', 'label' => 'Jelajahi', 'href' => '/jelajahi', 'icon' => 'compass', 'center' => false],
        ['key' => 'buat', 'label' => 'Buat Event', 'href' => '/event/buat', 'icon' => 'plus', 'center' => true],
        ['key' => 'tempat', 'label' => 'Tempat', 'href' => '/tempat', 'icon' => 'map-pin', 'center' => false],
        ['key' => 'profil', 'label' => 'Profil', 'href' => '/profil', 'icon' => 'user-round', 'center' => false],
    ],
];
