<?php
/**
 * Detail UMKM (UMKM Discovery).
 *
 * Variabel: $umkm (hasil UmkmService::present)
 */
$umkm = is_array($umkm ?? null) ? $umkm : [];
$category = is_array($umkm['category'] ?? null) ? $umkm['category'] : [];
$district = is_array($umkm['district'] ?? null) ? $umkm['district'] : [];
$village = is_array($umkm['village'] ?? null) ? $umkm['village'] : [];
$gallery = is_array($umkm['gallery'] ?? null) ? $umkm['gallery'] : [];
$categoryIcon = preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($category['icon'] ?? ''))) ?: 'store';
$name = (string) ($umkm['name'] ?? 'UMKM');
$slug = (string) ($umkm['slug'] ?? '');
$detailUrl = (string) ($umkm['detail_url'] ?? url('/umkm/' . rawurlencode($slug)));
$mapsUrl = (string) ($umkm['maps_url'] ?? '');
$hasLocation = !empty($umkm['has_location']);
$saveUrl = (string) ($umkm['save_url'] ?? '');
$saved = !empty($umkm['is_saved']);
$contact = (string) ($umkm['contact'] ?? '');
$contactUrl = (string) ($umkm['contact_url'] ?? '');
$latitude = (string) ($umkm['latitude_label'] ?? '');
$longitude = (string) ($umkm['longitude_label'] ?? '');
?>

<div class="page-shell places-shell places-detail-shell umkm-detail-shell">
    <nav class="places-breadcrumb" aria-label="Jejak navigasi">
        <a href="<?= e(url('/umkm')) ?>">
            <i data-lucide="arrow-left" aria-hidden="true"></i>
            <span>UMKM Cilegon</span>
        </a>
        <span aria-hidden="true">/</span>
        <span><?= e($name) ?></span>
    </nav>

    <article class="place-detail umkm-detail">
        <header class="place-detail-head">
            <div class="place-detail-badges">
                <span class="badge badge-primary">
                    <i data-lucide="<?= e($categoryIcon) ?>" aria-hidden="true"></i>
                    <?= e((string) ($category['name'] ?? 'Lainnya')) ?>
                </span>
                <?php if (!empty($umkm['is_verified'])): ?>
                    <span class="badge badge-success">
                        <i data-lucide="badge-check" aria-hidden="true"></i>
                        Terverifikasi
                    </span>
                <?php endif; ?>
                <?php if (!empty($umkm['is_featured'])): ?>
                    <span class="badge badge-warning">
                        <i data-lucide="star" aria-hidden="true"></i>
                        UMKM Pilihan
                    </span>
                <?php endif; ?>
            </div>

            <h1 class="place-detail-title"><?= e($name) ?></h1>
            <p class="place-detail-address">
                <i data-lucide="map-pin" aria-hidden="true"></i>
                <span><?= e((string) ($umkm['address'] ?? '')) ?></span>
            </p>

            <div class="umkm-detail-head-actions">
                <?php if ($saveUrl !== ''): ?>
                    <form method="POST"
                          action="<?= e($saveUrl) ?>"
                          class="save-event-form"
                          data-save-event-form
                          data-saved="<?= $saved ? '1' : '0' ?>">
                        <?= csrf_field() ?>
                        <button type="submit"
                                class="btn btn-secondary btn-md save-event-btn<?= $saved ? ' is-active' : '' ?>"
                                data-save-event-button
                                aria-pressed="<?= $saved ? 'true' : 'false' ?>">
                            <i data-lucide="bookmark" aria-hidden="true"></i>
                            <span class="save-event-label-off">Simpan UMKM</span>
                            <span class="save-event-label-on">Tersimpan</span>
                        </button>
                    </form>
                <?php endif; ?>
                <button type="button"
                        class="btn btn-secondary btn-md"
                        data-umkm-share
                        data-share-url="<?= e($detailUrl) ?>"
                        data-share-title="<?= e($name) ?>">
                    <i data-lucide="share-2" aria-hidden="true"></i>
                    <span class="btn-label">Bagikan</span>
                </button>
            </div>
        </header>

        <div class="place-detail-gallery<?= $gallery === [] ? ' is-empty' : '' ?> umkm-detail-gallery">
            <?php if ($gallery !== []): ?>
                <?php foreach (array_slice($gallery, 0, 6) as $index => $imageUrl): ?>
                    <figure class="place-gallery-item<?= $index === 0 ? ' is-main' : '' ?> umkm-gallery-item">
                        <img src="<?= e((string) $imageUrl) ?>" alt="Foto <?= $index + 1 ?> <?= e($name) ?>" loading="<?= $index === 0 ? 'eager' : 'lazy' ?>">
                    </figure>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="place-gallery-placeholder" aria-hidden="true">
                    <i data-lucide="<?= e($categoryIcon) ?>"></i>
                    <span>Belum ada foto untuk UMKM ini</span>
                </div>
            <?php endif; ?>
        </div>

        <div class="place-detail-layout">
            <div class="place-detail-main">
                <section class="place-detail-section" aria-labelledby="umkm-about-title">
                    <h2 id="umkm-about-title">Tentang UMKM</h2>
                    <p class="place-detail-desc"><?= nl2br(e((string) ($umkm['description'] ?? ''))) ?></p>
                </section>

                <?php if ($contact !== '' || $umkm['opening_hours'] !== ''): ?>
                    <section class="place-detail-section" aria-labelledby="umkm-contact-title">
                        <h2 id="umkm-contact-title">Kontak dan Jam Usaha</h2>
                        <div class="place-facilities-list">
                            <?php if ($umkm['opening_hours'] !== ''): ?>
                                <span class="place-chip is-lg">
                                    <i data-lucide="clock" aria-hidden="true"></i>
                                    <?= e((string) $umkm['opening_hours']) ?>
                                </span>
                            <?php endif; ?>
                            <?php if ($contact !== ''): ?>
                                <span class="place-chip is-lg">
                                    <i data-lucide="phone" aria-hidden="true"></i>
                                    <?= e($contact) ?>
                                </span>
                            <?php endif; ?>
                            <?php if (trim((string) ($umkm['whatsapp'] ?? '')) !== ''): ?>
                                <span class="place-chip is-lg">
                                    <i data-lucide="message-circle" aria-hidden="true"></i>
                                    WhatsApp: <?= e((string) $umkm['whatsapp']) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </section>
                <?php endif; ?>
            </div>

            <aside class="place-detail-side">
                <section class="place-info-card" aria-labelledby="umkm-info-title">
                    <h2 id="umkm-info-title">Informasi UMKM</h2>
                    <dl class="place-info-list">
                        <div>
                            <dt>Kategori</dt>
                            <dd><?= e((string) ($category['name'] ?? 'Lainnya')) ?></dd>
                        </div>
                        <div>
                            <dt>Alamat</dt>
                            <dd><?= e((string) ($umkm['address'] ?? '-')) ?></dd>
                        </div>
                        <div>
                            <dt>Kecamatan</dt>
                            <dd><?= e((string) ($district['name'] ?? '-')) ?></dd>
                        </div>
                        <div>
                            <dt>Kelurahan</dt>
                            <dd><?= e((string) ($village['name'] ?? '-')) ?></dd>
                        </div>
                        <?php if ($umkm['opening_hours'] !== ''): ?>
                            <div>
                                <dt>Jam Operasional</dt>
                                <dd><?= e((string) $umkm['opening_hours']) ?></dd>
                            </div>
                        <?php endif; ?>
                        <?php if ($contact !== ''): ?>
                            <div>
                                <dt>Kontak</dt>
                                <dd><?= e($contact) ?></dd>
                            </div>
                        <?php endif; ?>
                        <?php if ((string) ($umkm['created_label'] ?? '') !== ''): ?>
                            <div>
                                <dt>Terdaftar</dt>
                                <dd><?= e((string) $umkm['created_label']) ?></dd>
                            </div>
                        <?php endif; ?>
                        <?php if ($hasLocation): ?>
                            <div>
                                <dt>Latitude</dt>
                                <dd><span class="place-coord"><?= e($latitude) ?></span></dd>
                            </div>
                            <div>
                                <dt>Longitude</dt>
                                <dd><span class="place-coord"><?= e($longitude) ?></span></dd>
                            </div>
                        <?php endif; ?>
                    </dl>

                    <div class="place-info-actions">
                        <?php if ($contactUrl !== ''): ?>
                            <a href="<?= e($contactUrl) ?>" class="btn btn-primary btn-md btn-block" target="_blank" rel="noopener noreferrer">
                                <i data-lucide="message-circle" class="btn-icon-left" aria-hidden="true"></i>
                                <span class="btn-label">Hubungi Pemilik Usaha</span>
                            </a>
                        <?php endif; ?>
                        <?php if ($hasLocation): ?>
                            <a href="<?= e($mapsUrl) ?>" class="btn <?= $contactUrl !== '' ? 'btn-secondary' : 'btn-primary' ?> btn-md btn-block" target="_blank" rel="noopener noreferrer">
                                <i data-lucide="navigation" class="btn-icon-left" aria-hidden="true"></i>
                                <span class="btn-label">Navigasi ke Lokasi</span>
                            </a>
                            <a href="<?= e(url('/peta?mode=umkm')) ?>" class="btn btn-secondary btn-md btn-block">
                                <i data-lucide="map" class="btn-icon-left" aria-hidden="true"></i>
                                <span class="btn-label">Lihat di Peta Cilegon</span>
                            </a>
                        <?php else: ?>
                            <p class="place-detail-muted">Koordinat lokasi UMKM ini belum tersedia. Gunakan alamat di atas untuk menemukan tempat usaha.</p>
                        <?php endif; ?>
                    </div>
                </section>

                <?php if ($hasLocation): ?>
                    <section class="place-mini-map-card" aria-labelledby="umkm-map-title">
                        <h2 id="umkm-map-title">Lokasi di Peta</h2>
                        <div id="umkm-mini-map"
                             class="place-mini-map"
                             data-umkm-mini
                             data-lat="<?= e($latitude) ?>"
                             data-lng="<?= e($longitude) ?>"
                             data-name="<?= e($name) ?>"
                             data-icon="<?= e($categoryIcon) ?>"
                             role="region"
                             aria-label="Peta lokasi <?= e($name) ?>"></div>
                    </section>
                <?php endif; ?>
            </aside>
        </div>
    </article>

    <?php
    $products = is_array($products ?? null) ? $products : [];
    $productCount = (int) ($productCount ?? count($products));
    $isOwner = !empty($isOwner ?? false);
    ?>
    <section class="umkm-catalog-section" aria-labelledby="umkm-catalog-title" id="katalog-produk">
        <div class="umkm-catalog-head">
            <div>
                <h2 id="umkm-catalog-title" class="umkm-catalog-title">Katalog Produk</h2>
                <p class="umkm-catalog-desc">
                    <?= $productCount === 0
                        ? 'UMKM ini belum menambahkan produk ke etalase digital.'
                        : $productCount . ' produk dari ' . e($name) ?>
                </p>
            </div>
            <div class="product-hero-actions">
                <?php if ($isOwner): ?>
                    <a href="<?= e(url('/produk/saya')) ?>" class="btn btn-secondary btn-md">
                        <i data-lucide="pencil" class="btn-icon-left" aria-hidden="true"></i>
                        <span class="btn-label">Kelola Produk</span>
                    </a>
                    <a href="<?= e(url('/produk/buat')) ?>" class="btn btn-primary btn-md">
                        <i data-lucide="plus" class="btn-icon-left" aria-hidden="true"></i>
                        <span class="btn-label">Tambah Produk</span>
                    </a>
                <?php else: ?>
                    <a href="<?= e(url('/produk?umkm=' . rawurlencode($slug))) ?>" class="btn btn-secondary btn-md">
                        <i data-lucide="shopping-bag" class="btn-icon-left" aria-hidden="true"></i>
                        <span class="btn-label">Lihat di Katalog Produk</span>
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($products === []): ?>
            <?= render_component('empty-state', [
                'compact' => true,
                'title' => 'Belum ada produk',
                'description' => 'UMKM ini belum menampilkan produk apa pun. Hubungi pemilik usaha untuk informasi produk yang tersedia.',
                'variant' => 'empty',
            ]) ?>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($products as $product): ?>
                    <?= render_component('product-card', ['product' => $product, 'showUmkm' => false]) ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
