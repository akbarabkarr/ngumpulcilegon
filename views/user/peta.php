<?php
/**
 * Halaman utama pengguna: Peta Kegiatan Kota Cilegon.
 *
 * Peta interaktif Leaflet + OpenStreetMap:
 * - Batas delapan kecamatan dan kelurahan dari GeoJSON lokal (kelurahan tampil saat zoom dekat).
 * - Marker event dari database via /api/events (hanya event approved mendatang).
 * - Pencarian, filter kategori, filter kecamatan, filter kelurahan, marker clustering.
 * - Kartu pratinjau event (desktop) / bottom sheet (mobile).
 * - Tombol lokasi pengguna: koordinat GPS hanya tampil di perangkat pengguna.
 *
 * Variabel: $user, $categories, $districts, $villages, $filters, $mapConfig
 */
$categories = is_array($categories ?? null) ? $categories : [];
$districts = is_array($districts ?? null) ? $districts : [];
$villages = is_array($villages ?? null) ? $villages : [];
$filters = is_array($filters ?? null) ? $filters : ['q' => '', 'category' => '', 'district' => '', 'village' => ''];
$mapMode = (string) ($mapMode ?? 'event');
$mapMode = in_array($mapMode, ['tempat', 'umkm'], true) ? $mapMode : 'event';
$mapConfigJson = json_encode(
    is_array($mapConfig ?? null) ? $mapConfig : [],
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT,
);
?>
<div class="map-page" data-map-page>
    <div class="map-explorer" data-map-root>
        <div id="cilegon-map"
             class="map-canvas"
             data-map-canvas
             role="region"
             aria-label="Peta interaktif kegiatan di Kota Cilegon"></div>

        <div class="map-loading" data-map-loading role="status" aria-live="polite">
            <span class="spinner" aria-hidden="true"></span>
            <span>Memuat peta Kota Cilegon...</span>
        </div>

        <section class="map-toolbar" aria-label="Pencarian dan filter peta">
            <div class="map-mode-switch" role="group" aria-label="Pilih jenis data di peta">
                <button type="button" class="map-mode-btn<?= $mapMode === 'event' ? ' is-active' : '' ?>" data-map-mode="event" aria-pressed="<?= $mapMode === 'event' ? 'true' : 'false' ?>">
                    <i data-lucide="calendar-days" aria-hidden="true"></i>
                    <span>Event</span>
                </button>
                <button type="button" class="map-mode-btn<?= $mapMode === 'tempat' ? ' is-active' : '' ?>" data-map-mode="tempat" aria-pressed="<?= $mapMode === 'tempat' ? 'true' : 'false' ?>">
                    <i data-lucide="map-pin" aria-hidden="true"></i>
                    <span>Tempat</span>
                </button>
                <button type="button" class="map-mode-btn<?= $mapMode === 'umkm' ? ' is-active' : '' ?>" data-map-mode="umkm" aria-pressed="<?= $mapMode === 'umkm' ? 'true' : 'false' ?>">
                    <i data-lucide="store" aria-hidden="true"></i>
                    <span>UMKM</span>
                </button>
                <a class="map-mode-link" data-map-directory-link href="<?= e(url($mapMode === 'umkm' ? '/umkm' : '/tempat')) ?>">
                    <i data-lucide="list" aria-hidden="true"></i>
                    <span>Direktori</span>
                </a>
            </div>

            <form class="map-toolbar-form" data-map-filters role="search">
                <?php $mapSearchExpanded = trim((string) ($filters['q'] ?? '')) !== ''; ?>
                <div class="map-search-field<?= $mapSearchExpanded ? '' : ' is-collapsed' ?>" data-map-search-field>
                    <button type="button"
                            class="map-search-toggle"
                            data-map-search-toggle
                            aria-label="<?= $mapSearchExpanded ? 'Tutup pencarian event' : 'Buka pencarian event' ?>"
                            aria-expanded="<?= $mapSearchExpanded ? 'true' : 'false' ?>"
                            aria-controls="map-search">
                        <i data-lucide="search" class="map-field-icon" aria-hidden="true"></i>
                    </button>
                    <label class="sr-only" for="map-search">Cari event</label>
                    <input id="map-search"
                           type="search"
                           name="q"
                           class="map-input"
                           value="<?= e((string) ($filters['q'] ?? '')) ?>"
                           placeholder="Cari event, lokasi, kelurahan, atau kategori..."
                           maxlength="100"
                           autocomplete="off"
                           data-map-search>
                    <button type="button"
                            class="map-search-clear"
                            data-map-search-clear
                            aria-label="Hapus kata kunci pencarian"
                            <?= ($filters['q'] ?? '') === '' ? 'hidden' : '' ?>>
                        <i data-lucide="x" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="map-select-field">
                    <i data-lucide="layout-grid" class="map-field-icon" aria-hidden="true"></i>
                    <label class="sr-only" for="map-category">Filter kategori</label>
                    <select id="map-category" name="category" class="map-select" data-map-category>
                        <option value="">Semua Kategori</option>
                        <?php foreach ($categories as $category): ?>
                            <?php $slug = (string) ($category['slug'] ?? ''); ?>
                            <option value="<?= e($slug) ?>" <?= ($filters['category'] ?? '') === $slug ? 'selected' : '' ?>>
                                <?= e((string) ($category['name'] ?? '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <i data-lucide="chevron-down" class="map-select-chevron" aria-hidden="true"></i>
                </div>

                <div class="map-select-field">
                    <i data-lucide="map-pin" class="map-field-icon" aria-hidden="true"></i>
                    <label class="sr-only" for="map-district">Filter kecamatan</label>
                    <select id="map-district" name="district" class="map-select" data-map-district>
                        <option value="">Semua Kecamatan</option>
                        <?php foreach ($districts as $district): ?>
                            <?php $slug = (string) ($district['slug'] ?? ''); ?>
                            <option value="<?= e($slug) ?>" <?= ($filters['district'] ?? '') === $slug ? 'selected' : '' ?>>
                                <?= e((string) ($district['name'] ?? '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <i data-lucide="chevron-down" class="map-select-chevron" aria-hidden="true"></i>
                </div>

                <div class="map-select-field map-village-field">
                    <i data-lucide="building-2" class="map-field-icon" aria-hidden="true"></i>
                    <label class="sr-only" for="map-village">Filter kelurahan</label>
                    <select id="map-village" name="village" class="map-select" data-map-village<?= $villages === [] ? ' disabled' : '' ?>>
                        <option value="">Semua Kelurahan</option>
                        <?php foreach ($villages as $village): ?>
                            <?php $vSlug = (string) ($village['slug'] ?? ''); ?>
                            <option value="<?= e($vSlug) ?>"
                                    data-district-slug="<?= e((string) ($village['district_slug'] ?? '')) ?>"
                                    data-district-name="<?= e((string) ($village['district_name'] ?? '')) ?>"
                                    <?= ($filters['village'] ?? '') === $vSlug ? 'selected' : '' ?>>
                                <?= e((string) ($village['name'] ?? '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <i data-lucide="chevron-down" class="map-select-chevron" aria-hidden="true"></i>
                </div>
            </form>

            <div class="map-toolbar-meta">
                <p class="map-result-count" data-map-count aria-live="polite">Memuat event...</p>
                <button type="button" class="map-reset-inline" data-map-reset hidden>
                    <i data-lucide="rotate-ccw" aria-hidden="true"></i>
                    <span>Reset filter</span>
                </button>
            </div>
        </section>

        <div class="map-controls" role="group" aria-label="Kontrol peta">
            <button type="button" class="map-control-btn" data-map-zoom-in aria-label="Perbesar peta" title="Perbesar">
                <i data-lucide="plus" aria-hidden="true"></i>
            </button>
            <button type="button" class="map-control-btn" data-map-zoom-out aria-label="Perkecil peta" title="Perkecil">
                <i data-lucide="minus" aria-hidden="true"></i>
            </button>
            <button type="button" class="map-control-btn" data-map-reset-view aria-label="Tampilkan seluruh wilayah Kota Cilegon" title="Seluruh Kota Cilegon">
                <i data-lucide="maximize-2" aria-hidden="true"></i>
            </button>
            <button type="button" class="map-control-btn map-control-locate" data-map-locate aria-label="Tampilkan lokasi saya di peta ini saja" title="Tampilkan lokasi saya (tidak dikirim ke server)">
                <i data-lucide="locate-fixed" aria-hidden="true"></i>
            </button>
        </div>

        <aside class="map-empty-panel" data-map-empty hidden aria-live="polite">
            <span class="map-empty-media" aria-hidden="true">
                <?= render_component('badi', [
                    'variant' => 'empty',
                    'decorative' => true,
                ]) ?>
            </span>
            <div class="map-empty-copy">
                <p class="map-empty-eyebrow" data-map-empty-eyebrow></p>
                <h2 class="map-empty-title" data-map-empty-title></h2>
                <p class="map-empty-desc" data-map-empty-desc></p>
                <div class="map-empty-actions">
                    <button type="button" class="btn btn-primary btn-sm" data-map-empty-action hidden>
                        <i data-lucide="rotate-ccw" data-map-empty-action-icon aria-hidden="true"></i>
                        <span class="btn-label" data-map-empty-action-label>Coba Lagi</span>
                    </button>
                    <a class="btn btn-secondary btn-sm" data-map-empty-link href="#" hidden>
                        <i data-lucide="arrow-right" data-map-empty-link-icon aria-hidden="true"></i>
                        <span class="btn-label" data-map-empty-link-label>Buka</span>
                    </a>
                </div>
            </div>
        </aside>

        <section class="event-preview"
                 data-event-preview
                 aria-label="Pratinjau event"
                 aria-hidden="true"
                 tabindex="-1">
            <span class="event-preview-handle" aria-hidden="true"></span>
            <button type="button" class="event-preview-close" data-event-preview-close aria-label="Tutup pratinjau event">
                <i data-lucide="x" aria-hidden="true"></i>
            </button>
            <div class="event-preview-scroll" data-event-preview-content></div>
        </section>
    </div>

    <noscript>
        <div class="map-noscript">
            Peta interaktif membutuhkan JavaScript. Aktifkan JavaScript, atau gunakan halaman
            <a href="<?= e(url('/jelajahi')) ?>">Jelajahi Event</a>.
        </div>
    </noscript>
</div>

<script type="application/json" id="map-config"><?= $mapConfigJson !== false ? $mapConfigJson : '{}' ?></script>
