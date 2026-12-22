<?php
/**
 * Komponen kartu statistik.
 *
 * Properti:
 * - $icon (string) nama ikon Lucide
 * - $label (string)
 * - $value (int|string)
 * - $hint (?string)
 * - $tone (string) primary|neutral|success|warning|danger|info
 */
$icon = (string) ($icon ?? 'activity');
$label = (string) ($label ?? '');
$value = $value ?? 0;
$hint = $hint ?? null;
$tone = (string) ($tone ?? 'primary');
$toneClass = $tone === 'primary' ? '' : ' icon-tile-' . $tone;
?>
<div class="stat-card" data-tone="<?= e($tone) ?>">
    <span class="icon-tile<?= e($toneClass) ?>" aria-hidden="true">
        <i data-lucide="<?= e($icon) ?>"></i>
    </span>
    <div class="stat-card-body">
        <p class="stat-value"><?= e((string) $value) ?></p>
        <p class="stat-label"><?= e($label) ?></p>
        <?php if ($hint !== null && $hint !== ''): ?>
            <p class="stat-hint"><?= e($hint) ?></p>
        <?php endif; ?>
    </div>
</div>
