<?php
/**
 * Modal internal permintaan izin lokasi/kamera.
 *
 * Dipakai oleh public/assets/js/permissions.js.
 * Konten (ikon, judul, teks) diisi secara dinamis oleh JS sesuai jenis izin.
 */
?>
<dialog id="permission-modal"
        class="modal modal-sm permission-modal"
        aria-labelledby="permission-modal-title"
        aria-describedby="permission-modal-desc"
        data-permission-modal>
    <div class="modal-card permission-card">
        <div class="permission-icon-wrap" aria-hidden="true" data-permission-icon-wrap>
            <i data-lucide="map-pin" data-permission-icon></i>
        </div>

        <h2 id="permission-modal-title" class="permission-title" data-permission-title>
            Izinkan Akses Lokasi
        </h2>

        <p id="permission-modal-desc" class="permission-desc" data-permission-desc>
            Akses ini dibutuhkan untuk menjalankan fitur.
        </p>

        <div class="permission-privacy" data-permission-privacy>
            Data Anda tetap aman dan hanya digunakan untuk fitur ini.
        </div>

        <div class="permission-actions" data-permission-request-actions>
            <button type="button" class="btn btn-secondary btn-md" data-permission-cancel>
                <span class="btn-label">Batal</span>
            </button>
            <button type="button" class="btn btn-primary btn-md" data-permission-allow>
                <i data-lucide="check" class="btn-icon-left" aria-hidden="true"></i>
                <span class="btn-label">Izinkan &amp; Lanjutkan</span>
            </button>
        </div>

        <div class="permission-actions" data-permission-denied-actions hidden>
            <button type="button" class="btn btn-secondary btn-md" data-permission-understood>
                <span class="btn-label">Mengerti</span>
            </button>
            <button type="button" class="btn btn-primary btn-md" data-permission-retry>
                <i data-lucide="refresh-cw" class="btn-icon-left" aria-hidden="true"></i>
                <span class="btn-label">Coba Lagi</span>
            </button>
        </div>
    </div>
</dialog>
