<?php
/**
 * Katalog produk UMKM Cilegon (Product Catalog).
 *
 * Variabel: $catalog, $ownerUmkm
 */
$catalog = is_array($catalog ?? null) ? $catalog : [];
$items = is_array($catalog['items'] ?? null) ? $catalog['items'] : [];
$filters = is_array($catalog['filters'] ?? null)
    ? $catalog['filters']
    : ['q' => '', 'category' => '', 'umkm' => '', 'availability' => '', 'sort' => 'newest'];
$options = is_array($catalog['options'] ?? null) ? $catalog['options'] : [];
$categoryOptions = is_array($options['categories'] ?? null) ? $options['categories'] : [];
$umkmOptions = is_array($options['umkms'] ?? null) ? $options['umkms'] : [];
$sortOptions = is_array($catalog['sortOptions'] ?? null) ? $catalog['sortOptions'] : [];
$total = (int) ($catalog['total'] ?? count($items));
$hasActiveFilters = !empty($catalog['hasActiveFilters']);
$ownerUmkm = is_array($ownerUmkm ?? null) ? $ownerUmkm : null;

$q = (string) ($filters['q'] ?? '');
$selectedCategory = (string) ($filters['category'] ?? '');
$selectedUmkm = (string) ($filters['umkm'] ?? '');
$selectedAvailability = (string) ($filters['availability'] ?? '');
$selectedSort = (string) ($filters['sort'] ?? 'newest');
?>

<div class="page-shell places-shell product-shell">
    <section class="product-hero">
        <div class="product-hero-copy">
            <span class="badge badge-primary">
                <i data-lucide="shopping-bag" aria-hidden="true"></i>
                Product Catalog
            </span>
            <h1 class="product-hero-title">Katalog Produk UMKM Cilegon</h1>
            <p class="product-hero-desc">Temukan produk dari UMKM lokal Kota Cilegon, lalu hubungi pemilik usaha secara langsung.</p>
        </div>
        <div class="product-hero-actions">
            <a href="<?= e(url('/produk/saya')) ?>" class="btn btn-primary btn-md">
                <i data-lucide="package" class="btn-icon-left" aria-hidden="true"></i>
                <span class="btn-label"><?= $ownerUmkm !== null ? 'Kelola Produk Saya' : 'Produk Saya' ?></span>
            </a>
        </div>
    </section>

    <section class="places-section" aria-labelledby="product-catalog-title">
        <div class="places-section-head">
            <div>
                <h2 id="product-catalog-title" class="places-section-title">Cari dan Filter Produk</h2>
                <p class="places-section-desc">
                    <?= $total === 0
                        ? 'Belum ada produk yang cocok dengan pencarian atau filter.'
                        : $total . ' produk ditemukan' . ($hasActiveFilters ? ' sesuai pencarian dan filter.' : ' dari UMKM Kota Cilegon.') ?>
                </p>
            </div>
        </div>

        <form method="GET" action="<?= e(url('/produk')) ?>" class="places-filter-bar product-filter-bar" aria-label="Filter produk">
            <div class="places-filter-field product-filter-search">
                <label for="product-filter-q">Cari produk</label>
                <input id="product-filter-q" type="search" name="q" value="<?= e($q) ?>" maxlength="100" placeholder="Cari nama produk...">
            </div>

            <div class="places-filter-field">
                <label for="product-filter-category">Kategori</label>
                <select id="product-filter-category" name="category">
                    <option value="">Semua kategori</option>
                    <?php foreach ($categoryOptions as $category): ?>
                        <?php $slug = (string) ($category['slug'] ?? ''); ?>
                        <option value="<?= e($slug) ?>" <?= $selectedCategory === $slug ? 'selected' : '' ?>>
                            <?= e((string) ($category['name'] ?? '')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="places-filter-field">
                <label for="product-filter-umkm">UMKM</label>
                <select id="product-filter-umkm" name="umkm">
                    <option value="">Semua UMKM</option>
                    <?php foreach ($umkmOptions as $umkmOption): ?>
                        <?php $slug = (string) ($umkmOption['slug'] ?? ''); ?>
                        <option value="<?= e($slug) ?>" <?= $selectedUmkm === $slug ? 'selected' : '' ?>>
                            <?= e((string) ($umkmOption['name'] ?? '')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="places-filter-field">
                <label for="product-filter-availability">Ketersediaan</label>
                <select id="product-filter-availability" name="availability">
                    <option value="">Semua status</option>
                    <option value="available" <?= $selectedAvailability === 'available' ? 'selected' : '' ?>>Tersedia</option>
                    <option value="unavailable" <?= $selectedAvailability === 'unavailable' ? 'selected' : '' ?>>Tidak Tersedia</option>
                </select>
            </div>

            <div class="places-filter-field">
                <label for="product-filter-sort">Urutkan</label>
                <select id="product-filter-sort" name="sort">
                    <?php foreach ($sortOptions as $sortKey => $sortLabel): ?>
                        <option value="<?= e((string) $sortKey) ?>" <?= $selectedSort === (string) $sortKey ? 'selected' : '' ?>>
                            <?= e((string) $sortLabel) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="places-filter-actions">
                <button type="submit" class="btn btn-primary btn-md">
                    <i data-lucide="filter" class="btn-icon-left" aria-hidden="true"></i>
                    <span class="btn-label">Terapkan Filter</span>
                </button>
                <?php if ($hasActiveFilters): ?>
                    <a href="<?= e(url('/produk')) ?>" class="btn btn-secondary btn-md">
                        <i data-lucide="rotate-ccw" class="btn-icon-left" aria-hidden="true"></i>
                        <span class="btn-label">Reset</span>
                    </a>
                <?php endif; ?>
            </div>
        </form>

        <?php if ($items === []): ?>
            <?= render_component('empty-state', [
                'title' => $hasActiveFilters ? 'Produk tidak ditemukan' : 'Belum ada produk UMKM',
                'description' => $hasActiveFilters
                    ? 'Coba kata kunci lain atau longgarkan filter kategori, UMKM, dan ketersediaan untuk melihat produk lainnya.'
                    : 'Pemilik UMKM belum menambahkan produk ke etalase digital mereka. Silakan kembali lagi nanti.',
                'variant' => 'empty',
                'actionHref' => $hasActiveFilters ? url('/produk') : null,
                'actionLabel' => $hasActiveFilters ? 'Reset Filter' : null,
                'actionIcon' => 'rotate-ccw',
            ]) ?>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($items as $product): ?>
                    <?= render_component('product-card', ['product' => $product, 'showUmkm' => true]) ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
