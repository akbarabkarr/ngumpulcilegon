<?php
/**
 * Detail tempat Cilegon Places.
 *
 * Variabel: $place, $events
 */
$place = is_array($place ?? null) ? $place : [];
$events = is_array($events ?? null) ? $events : [];
$category = is_array($place['category'] ?? null) ? $place['category'] : [];
$district = is_array($place['district'] ?? null) ? $place['district'] : [];
$village = is_array($place['village'] ?? null) ? $place['village'] : [];
$gallery = is_array($place['gallery'] ?? null) ? $place['gallery'] : [];
$facilities = is_array($place['facilities'] ?? null) ? $place['facilities'] : [];
$categoryIcon = preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($category['icon'] ?? ''))) ?: 'map-pin';
$mapsUrl = (string) ($place['maps_url'] ?? '#');
$latitude = number_format((float) ($place['latitude'] ?? 0), 7, '.', '');
$longitude = number_format((float) ($place['longitude'] ?? 0), 7, '.', '');
$name = (string) ($place['name'] ?? 'Tempat');
?>
<div class="page-shell places-shell places-detail-shell">
    <nav class="places-breadcrumb" aria-label="Jejak navigasi">
        <a href="<?= e(url('/tempat')) ?>">
            <i data-lucide="arrow-left" aria-hidden="true"></i>
            <span>Cilegon Places</span>
        </a>
        <span aria-hidden="true">/</span>
        <span><?= e($name) ?></span>
    </nav>

    <article class="place-detail">
        <header class="place-detail-head">
            <div class="place-detail-badges">
                <span class="badge badge-primary">
                    <i data-lucide="<?= e($categoryIcon) ?>" aria-hidden="true"></i>
                    <?= e((string) ($category['name'] ?? 'Lainnya')) ?>
                </span>
                <?php if (!empty($place['is_verified'])): ?>
                    <span class="badge badge-success">
                        <i data-lucide="badge-check" aria-hidden="true"></i>
                        Terverifikasi
                    </span>
                <?php endif; ?>
                <?php if (!empty($place['is_featured'])): ?>
                    <span class="badge badge-warning">
                        <i data-lucide="star" aria-hidden="true"></i>
                        Unggulan
                    </span>
                <?php endif; ?>
            </div>

            <h1 class="place-detail-title"><?= e($name) ?></h1>
            <p class="place-detail-address">
                <i data-lucide="map-pin" aria-hidden="true"></i>
                <span><?= e((string) ($place['address'] ?? '')) ?></span>
            </p>
        </header>

        <div class="place-detail-gallery<?= $gallery === [] ? ' is-empty' : '' ?>">
            <?php if ($gallery !== []): ?>
                <?php foreach (array_slice($gallery, 0, 6) as $index => $imageUrl): ?>
                    <figure class="place-gallery-item<?= $index === 0 ? ' is-main' : '' ?>">
                        <img src="<?= e((string) $imageUrl) ?>" alt="Foto <?= $index + 1 ?> <?= e($name) ?>" loading="<?= $index === 0 ? 'eager' : 'lazy' ?>">
                    </figure>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="place-gallery-placeholder" aria-hidden="true">
                    <i data-lucide="<?= e($categoryIcon) ?>"></i>
                    <span>Belum ada foto untuk tempat ini</span>
                </div>
            <?php endif; ?>
        </div>

        <div class="place-detail-layout">
            <div class="place-detail-main">
                <section class="place-detail-section" aria-labelledby="place-about-title">
                    <h2 id="place-about-title">Tentang Tempat</h2>
                    <p class="place-detail-desc"><?= nl2br(e((string) ($place['description'] ?? ''))) ?></p>
                </section>

                <section class="place-detail-section" aria-labelledby="place-facility-title">
                    <h2 id="place-facility-title">Informasi Fasilitas</h2>
                    <?php if ($facilities !== []): ?>
                        <div class="place-facilities-list">
                            <?php foreach ($facilities as $facility): ?>
                                <span class="place-chip is-lg">
                                    <i data-lucide="check" aria-hidden="true"></i>
                                    <?= e((string) $facility) ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="place-detail-muted">Belum ada informasi fasilitas.</p>
                    <?php endif; ?>
                </section>

                <section class="place-detail-section" aria-labelledby="place-events-title" id="event-tempat">
                    <div class="place-detail-section-head">
                        <h2 id="place-events-title">Event di Tempat Ini</h2>
                        <span class="badge badge-neutral"><?= count($events) ?> event mendatang</span>
                    </div>
                    <?php if ($events !== []): ?>
                        <div class="places-events-grid">
                            <?php foreach ($events as $event): ?>
                                <?= render_component('event-card', ['event' => $event]) ?>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <?= render_component('empty-state', [
                            'title' => 'Belum ada event mendatang di tempat ini',
                            'description' => 'Saat ini belum ada kegiatan terjadwal yang berlangsung di ' . $name . '. Lihat event lain di sekitar Cilegon.',
                            'variant' => 'empty',
                            'compact' => true,
                            'actionHref' => url('/jelajahi'),
                            'actionLabel' => 'Jelajahi Event',
                            'actionIcon' => 'compass',
                        ]) ?>
                    <?php endif; ?>
                </section>
            </div>

            <aside class="place-detail-side">
                <section class="place-info-card" aria-labelledby="place-info-title">
                    <h2 id="place-info-title">Informasi Tempat</h2>
                    <dl class="place-info-list">
                        <div>
                            <dt>Kategori</dt>
                            <dd><?= e((string) ($category['name'] ?? 'Lainnya')) ?></dd>
                        </div>
                        <div>
                            <dt>Alamat</dt>
                            <dd><?= e((string) ($place['address'] ?? '-')) ?></dd>
                        </div>
                        <div>
                            <dt>Kecamatan</dt>
                            <dd><?= e((string) ($district['name'] ?? '-')) ?></dd>
                        </div>
                        <div>
                            <dt>Kelurahan</dt>
                            <dd><?= e((string) ($village['name'] ?? '-')) ?></dd>
                        </div>
                        <div>
                            <dt>Latitude</dt>
                            <dd><span class="place-coord"><?= e($latitude) ?></span></dd>
                        </div>
                        <div>
                            <dt>Longitude</dt>
                            <dd><span class="place-coord"><?= e($longitude) ?></span></dd>
                        </div>
                        <?php if ((string) ($place['opening_hours'] ?? '') !== ''): ?>
                            <div>
                                <dt>Jam Operasional</dt>
                                <dd><?= e((string) $place['opening_hours']) ?></dd>
                            </div>
                        <?php endif; ?>
                        <?php if ((string) ($place['contact'] ?? '') !== ''): ?>
                            <div>
                                <dt>Kontak</dt>
                                <dd><?= e((string) $place['contact']) ?></dd>
                            </div>
                        <?php endif; ?>
                    </dl>

                    <div class="place-info-actions">
                        <a href="<?= e($mapsUrl) ?>" class="btn btn-primary btn-md btn-block" target="_blank" rel="noopener noreferrer">
                            <i data-lucide="navigation" class="btn-icon-left" aria-hidden="true"></i>
                            <span class="btn-label">Buka Navigasi ke Lokasi</span>
                        </a>
                        <a href="<?= e(url('/peta?mode=tempat')) ?>" class="btn btn-secondary btn-md btn-block">
                            <i data-lucide="map" class="btn-icon-left" aria-hidden="true"></i>
                            <span class="btn-label">Lihat di Peta Cilegon</span>
                        </a>
                    </div>
                </section>

                <section class="place-mini-map-card" aria-labelledby="place-map-title">
                    <h2 id="place-map-title">Lokasi di Peta</h2>
                    <div id="place-mini-map"
                         class="place-mini-map"
                         data-place-mini
                         data-lat="<?= e($latitude) ?>"
                         data-lng="<?= e($longitude) ?>"
                         data-name="<?= e($name) ?>"
                         data-icon="<?= e($categoryIcon) ?>"
                         role="region"
                         aria-label="Peta lokasi <?= e($name) ?>"></div>
                </section>
            </aside>
        </div>
    </article>
</div>
