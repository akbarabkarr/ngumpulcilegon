<?php
/**
 * Wilayah toast notification.
 * Menampilkan flash "toast" dari server: ['type' => success|error|warning|info, 'title' => ?, 'message' => string].
 */
$toast = flash('toast');
$toastType = 'info';
$toastTitle = null;
$toastMessage = '';
$toastDuration = 5000;

if (is_array($toast)) {
    $candidateType = (string) ($toast['type'] ?? 'info');
    $toastType = in_array($candidateType, ['success', 'error', 'warning', 'info'], true) ? $candidateType : 'info';
    $toastTitle = isset($toast['title']) ? trim((string) $toast['title']) : null;
    $toastMessage = trim((string) ($toast['message'] ?? ''));
    $toastDuration = max(0, (int) ($toast['duration'] ?? 5000));
} elseif (is_string($toast)) {
    $toastMessage = trim($toast);
}

$titles = [
    'success' => 'Berhasil',
    'error' => 'Terjadi kesalahan',
    'warning' => 'Perhatian',
    'info' => 'Informasi',
];

$icons = [
    'success' => 'check-circle-2',
    'error' => 'circle-alert',
    'warning' => 'triangle-alert',
    'info' => 'info',
];

$badiVariants = [
    'success' => 'success',
    'error' => 'error',
    'warning' => 'warning',
];

if ($toastTitle === null || $toastTitle === '') {
    $toastTitle = $titles[$toastType];
}
?>
<div class="toast-region" data-toast-region aria-live="polite" aria-atomic="false">
    <?php if ($toastMessage !== ''): ?>
        <div class="toast toast-<?= e($toastType) ?>"
             role="<?= $toastType === 'error' ? 'alert' : 'status' ?>"
             data-toast
             data-toast-duration="<?= e((string) $toastDuration) ?>"
             style="--toast-duration: <?= e((string) $toastDuration) ?>ms">
            <?php if (isset($badiVariants[$toastType])): ?>
                <span class="toast-badi" aria-hidden="true">
                    <?= render_component('badi', [
                        'variant' => $badiVariants[$toastType],
                        'decorative' => true,
                        'loading' => 'eager',
                    ]) ?>
                </span>
            <?php else: ?>
                <span class="toast-icon" aria-hidden="true">
                    <i data-lucide="<?= e($icons[$toastType]) ?>"></i>
                </span>
            <?php endif; ?>
            <div class="toast-content">
                <p class="toast-title"><?= e($toastTitle) ?></p>
                <p class="toast-message"><?= e($toastMessage) ?></p>
            </div>
            <span class="toast-progress" aria-hidden="true"></span>
        </div>
    <?php endif; ?>
</div>
