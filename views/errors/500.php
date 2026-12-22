<?php
$statusCode = (int) ($status ?? 500);
$pageTitle = 'Kesalahan ' . $statusCode;
$heading = 'Terjadi kesalahan';
$message = (string) ($message ?? 'Terjadi kesalahan pada server. Silakan coba lagi nanti.');
$homeHref = url('/');
$homeLabel = 'Kembali ke Beranda';

require __DIR__ . '/_page.php';
