<?php
/**
 * Komponen empty state dengan ilustrasi Badi.
 *
 * Properti:
 * - $title (string)
 * - $description (string)
 * - $variant (string) kondisi Badi, default "empty"
 * - $image (?string) override path aset relatif terhadap public/assets
 * - $eyebrow (?string)
 * - $actionHref (?string), $actionLabel (?string), $actionIcon (string), $actionVariant (string)
 * - $secondaryHref (?string), $secondaryLabel (?string), $secondaryIcon (?string)
 * - $compact (bool)
 * - $class (string)
 */
$title = (string) ($title ?? 'Belum ada data');
$description = (string) ($description ?? '');
$variant = (string) ($variant ?? 'empty');
$image = isset($image) && is_string($image) ? $image : null;
$eyebrow = $eyebrow ?? null;
$actionHref = $actionHref ?? null;
$actionLabel = $actionLabel ?? null;
$actionIcon = (string) ($actionIcon ?? 'arrow-right');
$actionVariant = (string) ($actionVariant ?? 'primary');
$secondaryHref = $secondaryHref ?? null;
$secondaryLabel = $secondaryLabel ?? null;
$secondaryIcon = $secondaryIcon ?? null;
$compact = !empty($compact);
$class = isset($class) ? (string) $class : '';

$classes = ['empty-state'];

if ($compact) {
    $classes[] = 'is-compact';
}

if ($class !== '') {
    $classes[] = $class;
}
?>
<div class="<?= e(implode(' ', $classes)) ?>">
    <div class="empty-state-media">
        <?= render_component('badi', [
            'variant' => $variant,
            'image' => $image,
            'alt' => 'Badi, maskot NGUMPULCILEGON',
        ]) ?>
    </div>

    <?php if ($eyebrow !== null && $eyebrow !== ''): ?>
        <span class="badge badge-primary"><?= e($eyebrow) ?></span>
    <?php endif; ?>

    <h2 class="empty-state-title"><?= e($title) ?></h2>

    <?php if ($description !== ''): ?>
        <p class="empty-state-desc"><?= e($description) ?></p>
    <?php endif; ?>

    <?php if (($actionHref !== null && $actionLabel !== null) || ($secondaryHref !== null && $secondaryLabel !== null)): ?>
        <div class="empty-state-actions">
            <?php if ($actionHref !== null && $actionLabel !== null): ?>
                <?= render_component('button', [
                    'label' => $actionLabel,
                    'href' => $actionHref,
                    'variant' => $actionVariant,
                    'icon' => $actionIcon,
                ]) ?>
            <?php endif; ?>

            <?php if ($secondaryHref !== null && $secondaryLabel !== null): ?>
                <?= render_component('button', [
                    'label' => $secondaryLabel,
                    'href' => $secondaryHref,
                    'variant' => 'secondary',
                    'icon' => $secondaryIcon,
                ]) ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
