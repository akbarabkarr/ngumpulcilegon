<?php
/**
 * Komponen hitung mundur (countdown) yang diperbarui oleh cilegon-live.js.
 *
 * Properti:
 * - $targetMs (int) waktu target dalam milidetik (epoch)
 * - $mode (string) start|end
 * - $label (string) teks label di atas nilai
 * - $doneLabel (string) teks saat hitungan habis
 * - $size (string) sm|md
 * - $icon (string) nama ikon Lucide
 * - $class (string) kelas tambahan
 */
$targetMs = (int) ($targetMs ?? 0);
$mode = (string) ($mode ?? 'start') === 'end' ? 'end' : 'start';
$defaults = $mode === 'end'
    ? ['label' => 'Berakhir dalam', 'done' => 'Berakhir', 'icon' => 'hourglass']
    : ['label' => 'Mulai dalam', 'done' => 'Dimulai sekarang', 'icon' => 'timer'];
$label = (string) ($label ?? $defaults['label']);
$doneLabel = (string) ($doneLabel ?? $defaults['done']);
$size = (string) ($size ?? 'md') === 'sm' ? 'sm' : 'md';
$icon = (string) ($icon ?? $defaults['icon']);
$class = trim((string) ($class ?? ''));

$remainingSeconds = max(0, (int) ceil(($targetMs - (int) round(microtime(true) * 1000)) / 1000));
$days = intdiv($remainingSeconds, 86400);
$remainingSeconds %= 86400;
$hours = intdiv($remainingSeconds, 3600);
$remainingSeconds %= 3600;
$minutes = intdiv($remainingSeconds, 60);
$seconds = $remainingSeconds % 60;

if ($targetMs <= 0) {
    $initial = $doneLabel;
} elseif ($days > 0) {
    $initial = $days . ' hari ' . sprintf('%02d', $hours) . ' jam ' . sprintf('%02d', $minutes) . ' mnt';
} elseif ($hours > 0) {
    $initial = sprintf('%02d', $hours) . ' jam ' . sprintf('%02d', $minutes) . ' mnt ' . sprintf('%02d', $seconds) . ' dtk';
} elseif ($minutes > 0) {
    $initial = sprintf('%02d', $minutes) . ' mnt ' . sprintf('%02d', $seconds) . ' dtk';
} else {
    $initial = sprintf('%02d', $seconds) . ' dtk';
}
?>
<span class="cl-countdown cl-countdown-<?= e($size) ?><?= $class !== '' ? ' ' . e($class) : '' ?>"
      data-countdown
      data-countdown-to="<?= $targetMs ?>"
      data-countdown-done="<?= e($doneLabel) ?>"
      data-countdown-mode="<?= e($mode) ?>">
    <i data-lucide="<?= e($icon) ?>" aria-hidden="true"></i>
    <span class="cl-countdown-copy">
        <span class="cl-countdown-label"><?= e($label) ?></span>
        <span class="cl-countdown-value" data-countdown-value><?= e($initial) ?></span>
    </span>
</span>
