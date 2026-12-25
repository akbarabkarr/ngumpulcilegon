<?php
/**
 * Komponen kartu produk (Product Catalog).
 *
 * Properti:
 * - $product (array) hasil ProductCatalogService::present()
 * - $showUmkm (bool) tampilkan nama UMKM pemilik (default true)
 */
$product = is_array($product ?? null) ? $product : [];
$showUmkm = !empty($showUmkm ?? true);
$category = is_array($product['category'] ?? null) ? $product['category'] : [];
$umkm = is_array($product['umkm'] ?? null) ? $product['umkm'] : [];
$name = (string) ($product['name'] ?? 'Produk');
$photoUrl = (string) ($product['photo_url'] ?? '');
$detailUrl = (string) ($product['detail_url'] ?? '#');
$priceLabel = (string) ($product['price_label'] ?? 'Rp 0');
$categoryName = (string) ($category['name'] ?? 'Lainnya');
$categoryIcon = preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($category['icon'] ?? ''))) ?: 'package';
$isAvailable = !empty($product['is_available']);
$availabilityLabel = (string) ($product['availability_label'] ?? ($isAvailable ? 'Tersedia' : 'Tidak Tersedia'));
$umkmName = (string) ($umkm['name'] ?? '');
$umkmUrl = (string) ($umkm['detail_url'] ?? '#');
?>

<article class="product-card<?= $isAvailable ? '' : ' is-unavailable' ?>">
    <a href="<?= e($detailUrl) ?>" class="product-card-media<?= $photoUrl === '' ? ' is-placeholder' : '' ?>" aria-label="Lihat detail <?= e($name) ?>">
        <?php if ($photoUrl !== ''): ?>
            <img src="<?= e($photoUrl) ?>" alt="Foto <?= e($name) ?>" loading="lazy">
        <?php else: ?>
            <span class="product-card-placeholder" aria-hidden="true">
                <i data-lucide="package"></i>
                <span>Belum ada foto</span>
            </span>
        <?php endif; ?>
        <span class="product-badge <?= $isAvailable ? 'is-available' : 'is-unavailable' ?>">
            <i data-lucide="<?= $isAvailable ? 'check-circle-2' : 'x-circle' ?>" aria-hidden="true"></i>
            <?= e($availabilityLabel) ?>
        </span>
    </a>

    <div class="product-card-body">
        <span class="product-category-pill">
            <i data-lucide="<?= e($categoryIcon) ?>" aria-hidden="true"></i>
            <?= e($categoryName) ?>
        </span>

        <h3 class="product-card-title">
            <a href="<?= e($detailUrl) ?>"><?= e($name) ?></a>
        </h3>

        <p class="product-card-price"><?= e($priceLabel) ?></p>

        <?php if ($showUmkm && $umkmName !== ''): ?>
            <a href="<?= e($umkmUrl) ?>" class="product-card-umkm">
                <i data-lucide="store" aria-hidden="true"></i>
                <span><?= e($umkmName) ?></span>
            </a>
        <?php endif; ?>

        <a href="<?= e($detailUrl) ?>" class="btn btn-primary btn-sm product-card-detail-btn">
            <span class="btn-label">Lihat Detail</span>
            <i data-lucide="arrow-right" class="btn-icon-right" aria-hidden="true"></i>
        </a>
    </div>
</article>
