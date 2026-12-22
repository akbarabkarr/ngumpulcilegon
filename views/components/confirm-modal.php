<?php
/**
 * Modal konfirmasi aksi dengan ilustrasi Question Badi.
 *
 * Dipakai oleh form[data-confirm] (lihat initConfirmForms di app.js).
 * Judul dan label tombol mengikuti atribut data-confirm-title dan data-confirm-label.
 *
 * Properti:
 * - $image (?string) override path aset relatif terhadap public/assets
 */
$image = isset($image) && is_string($image) ? $image : null;
?>
<dialog id="confirm-modal" class="modal modal-sm confirm-modal" aria-labelledby="confirm-modal-title" aria-describedby="confirm-modal-desc">
    <div class="modal-card confirm-card">
        <button type="button" class="modal-close-btn confirm-close" data-modal-close aria-label="Tutup dialog">
            <i data-lucide="x" aria-hidden="true"></i>
        </button>

        <div class="confirm-media" aria-hidden="true">
            <?= render_component('badi', [
                'variant' => 'question',
                'image' => $image,
                'decorative' => true,
            ]) ?>
        </div>

        <div class="confirm-body">
            <h2 id="confirm-modal-title" class="confirm-title">Konfirmasi</h2>
            <p id="confirm-modal-desc" class="confirm-desc">Apakah Anda yakin?</p>

            <div class="confirm-actions">
                <?= render_component('button', [
                    'label' => 'Kembali',
                    'variant' => 'secondary',
                    'attrs' => 'data-modal-close',
                ]) ?>

                <button type="button" class="btn btn-danger btn-md" data-confirm-accept>
                    <i data-lucide="check" class="btn-icon-left" aria-hidden="true"></i>
                    <span class="btn-label" data-confirm-accept-label>Ya, lanjutkan</span>
                </button>
            </div>
        </div>
    </div>
</dialog>
