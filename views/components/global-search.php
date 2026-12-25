<?php
/**
 * Dialog Global Search (pencarian terpadu).
 *
 * Berisi kolom pencarian, autocomplete terkelompok per kategori,
 * dan riwayat pencarian pengguna. Data diambil dari endpoint API
 * /api/search/suggest dan /api/search/history.
 */
$gsConfig = [
    'searchUrl' => url('/cari'),
    'suggestUrl' => url('/api/search/suggest'),
    'historyUrl' => url('/api/search/history'),
    'deleteUrl' => url('/cari/riwayat/hapus'),
    'clearUrl' => url('/cari/riwayat/hapus-semua'),
    'csrf' => csrf_token(),
];
?>
<dialog id="global-search-dialog" class="gs-dialog" aria-labelledby="gs-dialog-title">
    <div class="gs-panel">
        <div class="gs-head">
            <h2 id="gs-dialog-title" class="sr-only">Pencarian Terpadu</h2>
            <form class="gs-form" action="<?= e(url('/cari')) ?>" method="GET" role="search" data-global-search-form>
                <span class="gs-head-icon" aria-hidden="true"><i data-lucide="search"></i></span>
                <label class="sr-only" for="gs-input">Cari di NGUMPULCILEGON</label>
                <input id="gs-input"
                       class="gs-input"
                       type="search"
                       name="q"
                       placeholder="Cari event, komunitas, tempat, UMKM, produk, atau pengguna..."
                       maxlength="100"
                       autocomplete="off"
                       data-global-search-input>
                <button type="button" class="gs-clear" data-global-search-clear aria-label="Hapus kata kunci" hidden>
                    <i data-lucide="x" aria-hidden="true"></i>
                </button>
                <button type="submit" class="btn btn-primary btn-sm gs-submit">
                    <span class="btn-label">Cari</span>
                </button>
            </form>
            <button type="button" class="gs-close" data-global-search-close aria-label="Tutup pencarian">
                <i data-lucide="x" aria-hidden="true"></i>
            </button>
        </div>

        <div class="gs-body" data-global-search-body>
            <section class="gs-section" data-global-search-history-section aria-label="Riwayat pencarian">
                <div class="gs-section-head">
                    <span class="gs-section-title"><i data-lucide="history" aria-hidden="true"></i> Pencarian Terakhir</span>
                    <button type="button" class="gs-text-btn" data-global-search-history-clear>Hapus semua</button>
                </div>
                <div class="gs-history" data-global-search-history></div>
                <p class="gs-muted" data-global-search-history-empty>Belum ada riwayat pencarian.</p>
            </section>

            <div class="gs-state" data-global-search-state hidden role="status" aria-live="polite"></div>
            <div class="gs-results" data-global-search-results hidden></div>
        </div>
    </div>
</dialog>

<script type="application/json" id="global-search-config"><?= json_encode($gsConfig, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
