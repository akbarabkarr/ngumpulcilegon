<?php
/**
 * Komponen kartu UMKM Discovery.
 *
 * Properti:
 * - $umkm (array) hasil UmkmService::present()
 * - $showSave (bool) tampilkan tombol Simpan (default true untuk pengguna login)
 */
$umkm = is_array($umkm ?? null) ? $umkm : [];
$showSave = !empty($showSave ?? true);

$category = is_array($umkm['category'] ?? null) ? $umkm['category'] : [];
$district = is_array($umkm['district'] ?? null) ? $umkm['district'] : [];
$logoUrl = (string) ($umkm['logo_url'] ?? '');
$detailUrl = (string) ($umkm['detail_url'] ?? '#');
$name = (string) ($umkm['name'] ?? 'UMKM');
$excerpt = (string) ($umkm['excerpt'] ?? '');
$categoryIcon = preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($category['icon'] ?? ''))) ?: 'store';
$categoryName = (string) ($category['name'] ?? 'Lainnya');
$districtName = (string) ($district['name'] ?? '');
$isVerified = !empty($umkm['is_verified']);
$isFeatured = !empty($umkm['is_featured']);
$saved = !empty($umkm['is_saved']);
$saveUrl = (string) ($umkm['save_url'] ?? '');
?>

<article class="umkm-card" data-card-link="<?= e($detailUrl) ?>" tabindex="0" role="link" aria-label="Lihat detail UMKM <?= e($name) ?>">
    <a href="<?= e($detailUrl) ?>" class="umkm-card-media<?= $logoUrl === '' ? ' is-placeholder' : '' ?>" aria-label="Lihat detail <?= e($name) ?>" data-card-ignore>
        <?php if ($logoUrl !== ''): ?>
            <img src="<?= e($logoUrl) ?>" alt="Logo atau foto <?= e($name) ?>" loading="lazy">
        <?php else: ?>
            <span class="umkm-card-placeholder" aria-hidden="true">
                <i data-lucide="<?= e($categoryIcon) ?>"></i>
                <span><?= e($categoryName) ?></span>
            </span>
        <?php endif; ?>
        <span class="umkm-card-badges">
            <?php if ($isVerified): ?>
                <span class="umkm-badge is-verified">
                    <i data-lucide="badge-check" aria-hidden="true"></i>
                    Terverifikasi
                </span>
            <?php endif; ?>
            <?php if ($isFeatured): ?>
                <span class="umkm-badge is-featured">
                    <i data-lucide="star" aria-hidden="true"></i>
                    Pilihan
                </span>
            <?php endif; ?>
        </span>
    </a>

    <div class="umkm-card-body">
        <div class="umkm-card-tags">
            <span class="umkm-category-pill">
                <i data-lucide="<?= e($categoryIcon) ?>" aria-hidden="true"></i>
                <?= e($categoryName) ?>
            </span>
            <?php if ($districtName !== ''): ?>
                <span class="umkm-location">
                    <i data-lucide="map-pin" aria-hidden="true"></i>
                    Kec. <?= e($districtName) ?>
                </span>
            <?php endif; ?>
        </div>

        <h3 class="umkm-card-title">
            <a href="<?= e($detailUrl) ?>"><?= e($name) ?></a>
        </h3>

        <p class="umkm-card-desc"><?= e($excerpt !== '' ? $excerpt : 'UMKM lokal Kota Cilegon.') ?></p>

        <div class="umkm-card-actions">
            <a href="<?= e($detailUrl) ?>" class="btn btn-primary btn-sm umkm-card-detail-btn" data-card-ignore>
                <span class="btn-label">Lihat Detail</span>
                <i data-lucide="arrow-right" class="btn-icon-right" aria-hidden="true"></i>
            </a>

            <?php if ($showSave && $saveUrl !== ''): ?>
                <form method="POST"
                      action="<?= e($saveUrl) ?>"
                      class="save-event-form umkm-save-form"
                      data-save-event-form
                      data-card-ignore
                      data-saved="<?= $saved ? '1' : '0' ?>">
                    <?= csrf_field() ?>
                    <button type="submit"
                            class="btn btn-secondary btn-sm save-event-btn umkm-save-btn<?= $saved ? ' is-active' : '' ?>"
                            data-save-event-button
                            aria-pressed="<?= $saved ? 'true' : 'false' ?>"
                            aria-label="<?= $saved ? 'Batalkan simpan ' . e($name) : 'Simpan ' . e($name) ?>">
                        <i data-lucide="bookmark" aria-hidden="true"></i>
                        <span class="save-event-label-off">Simpan</span>
                        <span class="save-event-label-on">Tersimpan</span>
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</article>
