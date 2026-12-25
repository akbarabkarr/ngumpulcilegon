<?php
/**
 * Logo komunitas dengan fallback inisial.
 *
 * Properti:
 * - $community (array) data komunitas: name, logo, category_icon
 * - $size (string) xs|sm|md|lg|xl
 * - $class (string) kelas tambahan
 */
$community = is_array($community ?? null) ? $community : [];
$size = (string) ($size ?? 'md');

if (!in_array($size, ['xs', 'sm', 'md', 'lg', 'xl'], true)) {
    $size = 'md';
}

$class = isset($class) ? (string) $class : '';
$name = trim((string) ($community['name'] ?? 'Komunitas'));

if ($name === '') {
    $name = 'Komunitas';
}

$logo = trim((string) ($community['logo'] ?? ''));
$logoUrl = $logo !== '' ? url($logo) : '';
$icon = preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($community['category_icon'] ?? ''))) ?: 'users-round';
$words = preg_split('/\s+/u', $name) ?: [];
$initials = '';

foreach (array_slice($words, 0, 2) as $word) {
    if ($word !== '') {
        $initials .= mb_strtoupper(mb_substr($word, 0, 1));
    }
}

if ($initials === '') {
    $initials = 'K';
}

$classes = ['cm-logo', 'cm-logo-' . $size];

if ($class !== '') {
    $classes[] = $class;
}
?>
<span class="<?= e(implode(' ', $classes)) ?>">
    <?php if ($logoUrl !== ''): ?>
        <img src="<?= e($logoUrl) ?>" alt="Logo <?= e($name) ?>" loading="lazy">
    <?php else: ?>
        <span class="cm-logo-fallback" aria-hidden="true">
            <i data-lucide="<?= e($icon) ?>"></i>
            <span class="cm-logo-initials"><?= e($initials) ?></span>
        </span>
    <?php endif; ?>
</span>
