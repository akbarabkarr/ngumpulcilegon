<?php
/**
 * Komponen badge / label status.
 *
 * Properti:
 * - $label (string)
 * - $variant (string) primary|neutral|success|warning|danger|info
 * - $icon (?string) nama ikon Lucide
 * - $dot (bool) titik warna di kiri
 * - $class (string) kelas tambahan
 */
$label = (string) ($label ?? '');
$variant = $variant ?? 'neutral';
$icon = $icon ?? null;
$dot = !empty($dot);
$class = isset($class) ? (string) $class : '';

$classes = ['badge', 'badge-' . $variant];

if ($dot) {
    $classes[] = 'badge-dot';
}

if ($class !== '') {
    $classes[] = $class;
}
?>
<span class="<?= e(implode(' ', $classes)) ?>">
    <?php if ($icon !== null && !$dot): ?><i data-lucide="<?= e($icon) ?>" aria-hidden="true"></i><?php endif; ?>
    <?= e($label) ?>
</span>
