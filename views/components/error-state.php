<?php
/**
 * Komponen error state dengan ilustrasi Badi.
 *
 * Properti:
 * - $title (string)
 * - $description (string)
 * - $code (?string) kode kesalahan, mis. "404"
 * - $variant (string) kondisi Badi, default "error"
 * - $image (?string) override path aset relatif terhadap public/assets
 * - $actionHref (?string), $actionLabel (?string), $actionIcon (string), $actionVariant (string)
 * - $secondaryHref (?string), $secondaryLabel (?string), $secondaryIcon (?string)
 */
$title = (string) ($title ?? 'Terjadi kesalahan');
$description = (string) ($description ?? 'Silakan coba lagi beberapa saat lagi.');
$code = $code ?? null;
$variant = (string) ($variant ?? 'error');
$image = isset($image) && is_string($image) ? $image : null;
$actionHref = $actionHref ?? null;
$actionLabel = $actionLabel ?? null;
$actionIcon = (string) ($actionIcon ?? 'arrow-left');
$actionVariant = (string) ($actionVariant ?? 'primary');
$secondaryHref = $secondaryHref ?? null;
$secondaryLabel = $secondaryLabel ?? null;
$secondaryIcon = $secondaryIcon ?? null;
?>
<div class="empty-state error-state">
    <div class="empty-state-media">
        <?= render_component('badi', [
            'variant' => $variant,
            'image' => $image,
            'alt' => 'Badi, maskot NGUMPULCILEGON',
        ]) ?>
    </div>

    <?php if ($code !== null && $code !== ''): ?>
        <span class="badge badge-danger">Kode <?= e($code) ?></span>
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
