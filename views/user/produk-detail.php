<?php
/**
 * Detail produk (Product Catalog).
 *
 * Variabel: $product (hasil ProductCatalogService::present), $isOwner
 */
$product = is_array($product ?? null) ? $product : [];
$isOwner = !empty($isOwner ?? false);
$category = is_array($product['category'] ?? null) ? $product['category'] : [];
$umkm = is_array($product['umkm'] ?? null) ? $product['umkm'] : [];
$name = (string) ($product['name'] ?? 'Produk');
$photoUrl = (string) ($product['photo_url'] ?? '');
$priceLabel = (string) ($product['price_label'] ?? 'Rp 0');
$description = (string) ($product['description'] ?? '');
$categoryName = (string) ($category['name'] ?? 'Lainnya');
$categoryIcon = preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($category['icon'] ?? ''))) ?: 'package';
$isAvailable = !empty($product['is_available']);
$availabilityLabel = (string) ($product['availability_label'] ?? ($isAvailable ? 'Tersedia' : 'Tidak Tersedia'));
$umkmName = (string) ($umkm['name'] ?? 'UMKM');
$umkmLogo = (string) ($umkm['logo_url'] ?? '');
$umkmUrl = (string) ($umkm['detail_url'] ?? '#');
$contact = (string) ($umkm['contact'] ?? '');
$contactUrl = (string) ($umkm['contact_url'] ?? '');
$createdLabel = (string) ($product['created_label'] ?? '');
?>

<div class="page-shell places-shell places-detail-shell product-detail-shell">
    <nav class="places-breadcrumb" aria-label="Jejak navigasi">
        <a href="<?= e(url('/produk')) ?>">
            <i data-lucide="arrow-left" aria-hidden="true"></i>
            <span>Katalog Produk</span>
        </a>
        <span aria-hidden="true">/</span>
        <span><?= e($name) ?></span>
    </nav>

    <article class="product-detail">
        <div class="product-detail-media<?= $photoUrl === '' ? ' is-placeholder' : '' ?>">
            <?php if ($photoUrl !== ''): ?>
                <img src="<?= e($photoUrl) ?>" alt="Foto <?= e($name) ?>">
            <?php else: ?>
                <span class="product-detail-placeholder" aria-hidden="true">
                    <i data-lucide="package"></i>
                    <span>Belum ada foto produk</span>
                </span>
            <?php endif; ?>
        </div>

        <div class="product-detail-info">
            <div class="product-detail-badges">
                <span class="badge badge-primary">
                    <i data-lucide="<?= e($categoryIcon) ?>" aria-hidden="true"></i>
                    <?= e($categoryName) ?>
                </span>
                <span class="badge <?= $isAvailable ? 'badge-success' : 'badge-danger' ?>">
                    <i data-lucide="<?= $isAvailable ? 'check-circle-2' : 'x-circle' ?>" aria-hidden="true"></i>
                    <?= e($availabilityLabel) ?>
                </span>
            </div>

            <h1 class="product-detail-title"><?= e($name) ?></h1>
            <p class="product-detail-price"><?= e($priceLabel) ?></p>

            <?php if ($createdLabel !== ''): ?>
                <p class="product-detail-meta">
                    <i data-lucide="calendar" aria-hidden="true"></i>
                    <span>Ditambahkan <?= e($createdLabel) ?></span>
                </p>
            <?php endif; ?>

            <section class="product-detail-section" aria-labelledby="product-desc-title">
                <h2 id="product-desc-title">Deskripsi Produk</h2>
                <?php if ($description !== ''): ?>
                    <p class="product-detail-desc"><?= nl2br(e($description)) ?></p>
                <?php else: ?>
                    <p class="product-detail-muted">Pemilik UMKM belum menambahkan deskripsi untuk produk ini.</p>
                <?php endif; ?>
            </section>

            <section class="product-owner-card" aria-labelledby="product-owner-title">
                <div class="product-owner-head">
                    <div class="product-owner-logo<?= $umkmLogo === '' ? ' is-placeholder' : '' ?>">
                        <?php if ($umkmLogo !== ''): ?>
                            <img src="<?= e($umkmLogo) ?>" alt="Logo <?= e($umkmName) ?>">
                        <?php else: ?>
                            <i data-lucide="store" aria-hidden="true"></i>
                        <?php endif; ?>
                    </div>
                    <div class="product-owner-copy">
                        <span class="product-owner-label">Dijual oleh UMKM</span>
                        <h2 id="product-owner-title" class="product-owner-name"><?= e($umkmName) ?></h2>
                    </div>
                </div>

                <div class="product-owner-actions">
                    <a href="<?= e($umkmUrl) ?>" class="btn btn-secondary btn-md">
                        <i data-lucide="store" class="btn-icon-left" aria-hidden="true"></i>
                        <span class="btn-label">Lihat Profil UMKM</span>
                    </a>
                    <?php if ($contactUrl !== ''): ?>
                        <a href="<?= e($contactUrl) ?>" class="btn btn-primary btn-md" target="_blank" rel="noopener noreferrer">
                            <i data-lucide="message-circle" class="btn-icon-left" aria-hidden="true"></i>
                            <span class="btn-label">Hubungi Pemilik</span>
                        </a>
                    <?php endif; ?>
                </div>

                <?php if ($contactUrl === ''): ?>
                    <p class="product-detail-muted product-owner-note">
                        <?= $contact !== ''
                            ? 'Kontak pemilik: ' . e($contact)
                            : 'Informasi kontak atau WhatsApp pemilik belum tersedia di profil UMKM.' ?>
                    </p>
                <?php endif; ?>

                <?php if ($isOwner): ?>
                    <div class="product-owner-manage">
                        <a href="<?= e((string) ($product['edit_url'] ?? '#')) ?>" class="btn btn-soft btn-sm">
                            <i data-lucide="pencil" class="btn-icon-left" aria-hidden="true"></i>
                            <span class="btn-label">Edit Produk</span>
                        </a>
                        <a href="<?= e(url('/produk/saya')) ?>" class="btn btn-ghost btn-sm">
                            <i data-lucide="layout-grid" class="btn-icon-left" aria-hidden="true"></i>
                            <span class="btn-label">Kelola Produk</span>
                        </a>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </article>
</div>
