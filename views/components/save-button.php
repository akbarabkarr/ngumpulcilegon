<?php
/**
 * Komponen tombol simpan event.
 *
 * Properti:
 * - $slug (string) slug event
 * - $saved (bool) status tersimpan
 * - $buttonClass (string) kelas tombol
 * - $formClass (string) kelas form
 * - $labelOff (string) teks saat belum tersimpan
 * - $labelOn (string) teks saat tersimpan
 * - $removeOnUnsave (bool) hapus kartu di halaman tersimpan setelah unsave
 */
$slug = trim((string) ($slug ?? ''));
$saved = !empty($saved);
$buttonClass = (string) ($buttonClass ?? 'btn btn-secondary btn-sm');
$formClass = trim((string) ($formClass ?? 'save-event-form'));
$labelOff = (string) ($labelOff ?? 'Simpan');
$labelOn = (string) ($labelOn ?? 'Tersimpan');
$removeOnUnsave = !empty($removeOnUnsave);

if ($slug === '') {
    return;
}

$classes = trim($buttonClass . ' save-event-btn' . ($saved ? ' is-active' : ''));
?>
<form method="POST"
      action="<?= e(url('/event/' . rawurlencode($slug) . '/simpan')) ?>"
      class="<?= e($formClass) ?>"
      data-save-event-form
      data-saved="<?= $saved ? '1' : '0' ?>"<?= $removeOnUnsave ? ' data-remove-on-unsave="1"' : '' ?>>
    <?= csrf_field() ?>
    <button type="submit"
            class="<?= e($classes) ?>"
            data-save-event-button
            aria-pressed="<?= $saved ? 'true' : 'false' ?>">
        <i data-lucide="bookmark" aria-hidden="true"></i>
        <span class="save-event-label-off"><?= e($labelOff) ?></span>
        <span class="save-event-label-on"><?= e($labelOn) ?></span>
    </button>
</form>
