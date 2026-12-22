<?php
/**
 * Ilustrasi maskot Badi yang dapat dipanggil berdasarkan kondisi antarmuka.
 *
 * Properti:
 * - $variant (string) empty|error|question|success|warning|welcome|announce
 * - $image (?string) path aset relatif terhadap public/assets (opsional, override)
 * - $alt (string) teks alternatif gambar
 * - $decorative (bool) tandai gambar dekoratif (alt kosong, aria-hidden)
 * - $loading (string) lazy|eager (default lazy)
 * - $class (string) kelas tambahan
 */
$variant = strtolower(trim((string) ($variant ?? 'empty')));
$aliases = [
    'badi-empty' => 'empty',
    'badi-error' => 'error',
    'badi-question' => 'question',
    'badi-success' => 'success',
    'badi-warning' => 'warning',
    'badi-welcome' => 'welcome',
    'badi-announce' => 'announce',
];

if (isset($aliases[$variant])) {
    $variant = $aliases[$variant];
}

$sources = [
    'empty' => 'images/badi-empty.png',
    'error' => 'images/badi-error.png',
    'question' => 'images/badi-question.png',
    'success' => 'images/badi-success.png',
    'warning' => 'images/badi-warning.png',
    'welcome' => 'images/badi-welcome.png',
    'announce' => 'images/badi-announce.png',
];

$imageOverride = isset($image) && is_string($image) ? trim($image) : '';
$source = $imageOverride !== '' ? ltrim($imageOverride, '/') : ($sources[$variant] ?? $sources['empty']);
$decorative = !empty($decorative);
$alt = $decorative ? '' : (string) ($alt ?? 'Badi, maskot NGUMPULCILEGON');
$loading = (string) ($loading ?? 'lazy') === 'eager' ? 'eager' : 'lazy';
$class = trim((string) ($class ?? ''));
?>
<img src="<?= e(asset($source)) ?>"
     alt="<?= e($alt) ?>"
     class="badi-illustration<?= $class !== '' ? ' ' . e($class) : '' ?>"
     loading="<?= e($loading) ?>"
     decoding="async"<?= $decorative ? ' aria-hidden="true"' : '' ?>>
