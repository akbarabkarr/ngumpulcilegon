<?php
/**
 * Modal konfirmasi check-in berhasil dengan maskot Badi.
 *
 * Ditampilkan setelah server mengonfirmasi check-in berhasil (QR maupun manual).
 * Properti:
 * - $eventTitle (string) nama event untuk ringkasan
 * - $participantName (string) nama peserta untuk ringkasan
 * - $autoOpen (bool) buka otomatis saat halaman dimuat (flash check-in manual)
 */
$eventTitle = trim((string) ($eventTitle ?? ''));
$participantName = trim((string) ($participantName ?? ''));
$autoOpen = !empty($autoOpen);
?>
<dialog id="checkin-success-modal"
        class="modal modal-checkin-success"
        aria-labelledby="checkin-success-title"
        aria-describedby="checkin-success-desc"
        data-checkin-success-modal
        data-event-title="<?= e($eventTitle) ?>"<?= $autoOpen ? ' data-modal-auto-open' : '' ?>>
    <div class="modal-card checkin-success-card">
        <div class="checkin-success-hero" aria-hidden="true">
            <span class="checkin-success-ring checkin-success-ring-one"></span>
            <span class="checkin-success-ring checkin-success-ring-two"></span>
            <span class="checkin-success-spark checkin-success-spark-one"><i data-lucide="sparkles"></i></span>
            <span class="checkin-success-spark checkin-success-spark-two"><i data-lucide="badge-check"></i></span>
            <span class="checkin-success-spark checkin-success-spark-three"><i data-lucide="star"></i></span>
            <div class="checkin-success-badi">
                <?= render_component('badi', [
                    'variant' => 'success',
                    'decorative' => true,
                    'loading' => 'lazy',
                ]) ?>
            </div>
            <span class="checkin-success-check">
                <i data-lucide="check"></i>
            </span>
        </div>

        <div class="checkin-success-body">
            <span class="checkin-success-eyebrow">
                <i data-lucide="check-circle-2" aria-hidden="true"></i>
                <span>Kehadiran Tercatat</span>
            </span>

            <h2 id="checkin-success-title" class="checkin-success-title">Check-in Berhasil!</h2>

            <p id="checkin-success-desc" class="checkin-success-desc">
                Yeay! Peserta berhasil dicatat hadir. Selamat mengikuti acara!
            </p>

            <dl class="checkin-success-summary">
                <div class="checkin-success-row">
                    <dt>Nama Peserta</dt>
                    <dd data-checkin-success-name><?= e($participantName !== '' ? $participantName : '-') ?></dd>
                </div>
                <div class="checkin-success-row">
                    <dt>Event</dt>
                    <dd data-checkin-success-event><?= e($eventTitle !== '' ? $eventTitle : '-') ?></dd>
                </div>
            </dl>

            <div class="checkin-success-actions">
                <button type="button" class="btn btn-primary btn-lg checkin-success-primary" data-modal-close autofocus>
                    <span>Mengerti</span>
                </button>
            </div>
        </div>
    </div>
</dialog>
