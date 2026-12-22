<?php
/**
 * Halaman error untuk login Google OAuth gagal.
 *
 * Menampilkan hanya halaman error dengan gambar Badi2 sebagai objek,
 * tanpa welcome screen.
 *
 * Variabel:
 * - $message (string)
 */
$message = (string) ($message ?? 'Login dengan Google gagal. Silakan coba lagi.');
$pageTitle = 'Login dengan Google';
$heading = 'Login belum berhasil';
$homeHref = url('/');
$homeLabel = 'Kembali ke Beranda';
$badiVariant = 'error';

require __DIR__ . '/_page.php';
