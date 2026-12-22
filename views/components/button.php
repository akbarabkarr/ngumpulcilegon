<?php
/**
 * Komponen tombol.
 *
 * Properti:
 * - $label (string) teks tombol
 * - $href (?string) bila diisi dirender sebagai <a>
 * - $variant (string) primary|secondary|soft|ghost|danger
 * - $size (string) sm|md|lg
 * - $icon (?string) nama ikon Lucide di kiri
 * - $iconRight (?string) nama ikon Lucide di kanan
 * - $type (string) tipe tombol (default button)
 * - $block (bool) lebar penuh
 * - $loading (bool) tampilkan spinner
 * - $disabled (bool)
 * - $attrs (string) atribut tambahan tepercaya dari kode server
 * - $class (string) kelas tambahan
 */
$variant = $variant ?? 'primary';
$size = $size ?? 'md';
$label = $label ?? '';
$href = $href ?? null;
$icon = $icon ?? null;
$iconRight = $iconRight ?? null;
$type = $type ?? 'button';
$block = !empty($block);
$loading = !empty($loading);
$disabled = !empty($disabled);
$attrs = isset($attrs) ? (string) $attrs : '';
$class = isset($class) ? (string) $class : '';

$classes = ['btn', 'btn-' . $variant, 'btn-' . $size];

if ($block) {
    $classes[] = 'btn-block';
}

if ($loading) {
    $classes[] = 'is-loading';
}

if ($class !== '') {
    $classes[] = $class;
}

$extra = '';

if ($attrs !== '') {
    $extra .= ' ' . $attrs;
}

if ($loading) {
    $extra .= ' aria-busy="true"';
}
?>
<?php if ($href !== null): ?>
<a href="<?= e($href) ?>" class="<?= e(implode(' ', $classes)) ?>"<?= $extra ?><?= $disabled ? ' aria-disabled="true"' : '' ?>>
    <span class="btn-spinner" aria-hidden="true"></span>
    <?php if ($icon !== null): ?><i data-lucide="<?= e($icon) ?>" class="btn-icon-left" aria-hidden="true"></i><?php endif; ?>
    <span class="btn-label"><?= e($label) ?></span>
    <?php if ($iconRight !== null): ?><i data-lucide="<?= e($iconRight) ?>" class="btn-icon-right" aria-hidden="true"></i><?php endif; ?>
</a>
<?php else: ?>
<button type="<?= e($type) ?>" class="<?= e(implode(' ', $classes)) ?>"<?= $extra ?><?= $disabled ? ' disabled' : '' ?>>
    <span class="btn-spinner" aria-hidden="true"></span>
    <?php if ($icon !== null): ?><i data-lucide="<?= e($icon) ?>" class="btn-icon-left" aria-hidden="true"></i><?php endif; ?>
    <span class="btn-label"><?= e($label) ?></span>
    <?php if ($iconRight !== null): ?><i data-lucide="<?= e($iconRight) ?>" class="btn-icon-right" aria-hidden="true"></i><?php endif; ?>
</button>
<?php endif; ?>
