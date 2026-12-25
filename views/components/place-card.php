<?php
/**
 * Komponen kartu tempat Cilegon Places.
 *
 * Properti:
 * - $place (array) data tempat hasil PlaceService::present()
 */
$place = is_array($place ?? null) ? $place : [];
$category = is_array($place['category'] ?? null) ? $place['category'] : [];
$district = is_array($place['district'] ?? null) ? $place['district'] : [];
$village = is_array($place['village'] ?? null) ? $place['village'] : [];
$photoUrl = (string) ($place['photo_url'] ?? '');
$detailUrl = (string) ($place['detail_url'] ?? '#');
$mapsUrl = (string) ($place['maps_url'] ?? '#');
$facilities = is_array($place['facilities'] ?? null) ? $place['facilities'] : [];
$categoryIcon = preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($category['icon'] ?? ''))) ?: 'map-pin';
$locationLine = 'Kec. ' . (string) ($district['name'] ?? '-');
if (($village['name'] ?? '') !== '') {
    $locationLine = 'Kel. ' . (string) $village['name'] . ', ' . $locationLine;
}
$extraFacilities = max(0, count($facilities) - 3);
?>
<article class="place-card">
    <a href="<?= e($detailUrl) ?>" class="place-card-media<?= $photoUrl === '' ? ' is-placeholder' : '' ?>" aria-label="Lihat detail <?= e((string) ($place['name'] ?? 'tempat')) ?>">
        <?php if ($photoUrl !== ''): ?>
            <img src="<?= e($photoUrl) ?>" alt="Foto <?= e((string) ($place['name'] ?? 'tempat')) ?>" loading="lazy">
        <?php else: ?>
            <span class="place-card-placeholder" aria-hidden="true">
                <i data-lucide="<?= e($categoryIcon) ?>"></i>
                <span><?= e((string) ($category['name'] ?? 'Tempat')) ?></span>
            </span>
        <?php endif; ?>
        <?php if (!empty($place['is_verified'])): ?>
            <span class="place-card-verified">
                <i data-lucide="badge-check" aria-hidden="true"></i>
                Terverifikasi
            </span>
        <?php endif; ?>
    </a>

    <div class="place-card-body">
        <div class="place-card-badges">
            <span class="badge badge-primary">
                <i data-lucide="<?= e($categoryIcon) ?>" aria-hidden="true"></i>
                <?= e((string) ($category['name'] ?? 'Lainnya')) ?>
            </span>
        </div>

        <h3 class="place-card-title">
            <a href="<?= e($detailUrl) ?>"><?= e((string) ($place['name'] ?? 'Tempat')) ?></a>
        </h3>

        <p class="place-card-meta">
            <i data-lucide="map-pin" aria-hidden="true"></i>
            <span><?= e($locationLine) ?></span>
        </p>

        <p class="place-card-desc">
            <?= e((string) ($place['excerpt'] ?? '')) ?>
        </p>

        <?php if ($facilities !== []): ?>
            <div class="place-card-facilities" aria-label="Fasilitas">
                <?php foreach (array_slice($facilities, 0, 3) as $facility): ?>
                    <span class="place-chip"><?= e((string) $facility) ?></span>
                <?php endforeach; ?>
                <?php if ($extraFacilities > 0): ?>
                    <span class="place-chip is-more">+<?= $extraFacilities ?></span>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="place-card-actions">
            <a href="<?= e($detailUrl) ?>" class="btn btn-primary btn-sm">
                <i data-lucide="eye" class="btn-icon-left" aria-hidden="true"></i>
                <span class="btn-label">Detail</span>
            </a>
            <a href="<?= e($mapsUrl) ?>" class="btn btn-secondary btn-sm" target="_blank" rel="noopener noreferrer">
                <i data-lucide="navigation" class="btn-icon-left" aria-hidden="true"></i>
                <span class="btn-label">Lihat Lokasi</span>
            </a>
        </div>
    </div>
</article>
