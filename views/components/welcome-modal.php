<?php
/**
 * Modal sambutan setelah login berhasil.
 *
 * Ditampilkan satu kali per login melalui flash session "welcome_modal".
 * Memakai dialog native + data-modal-auto-open (lihat initModals di app.js).
 *
 * Properti:
 * - $name (string) nama pengguna untuk sapaan personal (opsional)
 */
$name = trim((string) ($name ?? ''));
$firstName = $name !== '' ? (string) (preg_split('/\s+/u', $name)[0] ?? $name) : '';
?>
<dialog id="welcome-modal"
        class="modal modal-welcome"
        aria-labelledby="welcome-modal-title"
        aria-describedby="welcome-modal-desc"
        data-modal-auto-open
        data-welcome-modal>
    <div class="modal-card welcome-modal-card">
        <div class="welcome-modal-hero" aria-hidden="true">
            <span class="welcome-modal-ring welcome-modal-ring-one"></span>
            <span class="welcome-modal-ring welcome-modal-ring-two"></span>
            <span class="welcome-modal-spark welcome-modal-spark-one"><i data-lucide="sparkles"></i></span>
            <span class="welcome-modal-spark welcome-modal-spark-two"><i data-lucide="map-pin"></i></span>
            <span class="welcome-modal-spark welcome-modal-spark-three"><i data-lucide="star"></i></span>
            <div class="welcome-modal-badi">
                <?= render_component('badi', [
                    'variant' => 'welcome',
                    'decorative' => true,
                    'loading' => 'eager',
                ]) ?>
            </div>
        </div>

        <div class="welcome-modal-body">
            <span class="welcome-modal-eyebrow">
                <i data-lucide="sparkles" aria-hidden="true"></i>
                <span><?= $firstName !== '' ? 'Hai, ' . e($firstName) . '!' : 'Halo!' ?></span>
            </span>

            <h2 id="welcome-modal-title" class="welcome-modal-title">
                Halo, selamat datang di <span class="welcome-modal-brand">NGUMPULCILEGON!</span>
            </h2>

            <p id="welcome-modal-desc" class="welcome-modal-desc">
                Yuk, temukan keseruan dan kegiatan menarik di sekitar Cilegon!
            </p>

            <div class="welcome-modal-actions">
                <button type="button" class="btn btn-primary btn-lg welcome-modal-primary" data-modal-close autofocus>
                    <span>GASKEUNZZZ</span>
                    <i data-lucide="arrow-right" class="welcome-modal-arrow" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </div>
</dialog>
