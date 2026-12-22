<?php
/**
 * Kerangka halaman error standalone (tanpa layout aplikasi).
 *
 * Variabel:
 * - $statusCode (int)
 * - $pageTitle (string)
 * - $heading (string)
 * - $message (string)
 * - $homeHref (string)
 * - $homeLabel (string)
 * - $badiVariant (string, default "error")
 * - $image (string, override path relatif terhadap public/assets)
 */
$statusCode = (int) ($statusCode ?? 0);
$pageTitle = (string) ($pageTitle ?? 'Terjadi kesalahan');
$heading = (string) ($heading ?? 'Terjadi kesalahan');
$message = (string) ($message ?? 'Silakan coba lagi beberapa saat lagi.');
$homeHref = (string) ($homeHref ?? url('/'));
$homeLabel = (string) ($homeLabel ?? 'Kembali ke Beranda');
$badiVariant = (string) ($badiVariant ?? 'error');
$image = isset($image) && is_string($image) ? $image : null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#FF6B00">
    <title><?= e($pageTitle) ?> — NGUMPULCILEGON</title>

    <link rel="icon" type="image/png" href="<?= e(asset('icons/favicon.png')) ?>">
    <link rel="apple-touch-icon" href="<?= e(asset('icons/favicon.png')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <script defer src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
</head>
<body class="error-page-shell">
    <main class="error-state empty-state" role="main">
        <div class="empty-state-media">
            <?= render_component('badi', [
                'variant' => $badiVariant,
                'image' => $image,
                'alt' => 'Badi, maskot NGUMPULCILEGON',
                'loading' => 'eager',
            ]) ?>
        </div>

        <?php if ($statusCode > 0): ?>
        <span class="badge badge-danger">Kode <?= e((string) $statusCode) ?></span>
        <?php endif; ?>
        <h1 class="empty-state-title"><?= e($heading) ?></h1>
        <p class="empty-state-desc"><?= e($message) ?></p>

        <div class="empty-state-actions">
            <a href="<?= e($homeHref) ?>" class="btn btn-primary">
                <span class="btn-spinner" aria-hidden="true"></span>
                <i data-lucide="arrow-left" class="btn-icon-left" aria-hidden="true"></i>
                <span class="btn-label"><?= e($homeLabel) ?></span>
            </a>
        </div>
    </main>

    <script>
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    </script>
</body>
</html>
