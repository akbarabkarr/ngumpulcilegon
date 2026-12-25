<?php
/**
 * Kelola produk milik UMKM pengguna yang login.
 *
 * Variabel: $umkm, $products, $productCount
 */
$umkm = is_array($umkm ?? null) ? $umkm : null;
$products = is_array($products ?? null) ? $products : [];
$productCount = (int) ($productCount ?? count($products));
?>

<div class="page-shell places-shell product-shell">
    <nav class="places-breadcrumb" aria-label="Jejak navigasi">
        <a href="<?= e(url('/produk')) ?>">
            <i data-lucide="arrow-left" aria-hidden="true"></i>
            <span>Katalog Produk</span>
        </a>
        <span aria-hidden="true">/</span>
        <span>Produk UMKM Saya</span>
    </nav>

    <?php if ($umkm === null): ?>
        <?= render_component('empty-state', [
            'title' => 'Akun Anda belum terhubung ke profil UMKM',
            'description' => 'Pengelolaan produk tersedia untuk pemilik UMKM yang profil usahanya sudah terdaftar di direktori UMKM Cilegon. Hubungi admin bila usaha Anda belum tertaut ke akun ini.',
            'variant' => 'empty',
            'actionHref' => url('/umkm'),
            'actionLabel' => 'Lihat Direktori UMKM',
            'actionIcon' => 'store',
        ]) ?>
    <?php else: ?>
        <?php
        $umkmName = (string) ($umkm['name'] ?? 'UMKM');
        $umkmSlug = (string) ($umkm['slug'] ?? '');
        $umkmLogo = trim((string) ($umkm['logo'] ?? ''));
        $umkmUrl = $umkmSlug !== '' ? url('/umkm/' . rawurlencode($umkmSlug)) : url('/umkm');
        ?>
        <section class="product-hero">
            <div class="product-hero-copy">
                <span class="badge badge-primary">
                    <i data-lucide="package" aria-hidden="true"></i>
                    Kelola Produk
                </span>
                <h1 class="product-hero-title"><?= e($umkmName) ?></h1>
                <p class="product-hero-desc">Tambahkan, ubah, atau hapus produk yang tampil pada halaman profil UMKM Anda.</p>
            </div>
            <div class="product-hero-actions">
                <a href="<?= e($umkmUrl) ?>" class="btn btn-secondary btn-md">
                    <i data-lucide="store" class="btn-icon-left" aria-hidden="true"></i>
                    <span class="btn-label">Lihat Profil UMKM</span>
                </a>
                <a href="<?= e(url('/produk/buat')) ?>" class="btn btn-primary btn-md">
                    <i data-lucide="plus" class="btn-icon-left" aria-hidden="true"></i>
                    <span class="btn-label">Tambah Produk</span>
                </a>
            </div>
        </section>

        <section class="places-section" aria-labelledby="produk-saya-title">
            <div class="places-section-head">
                <div>
                    <h2 id="produk-saya-title" class="places-section-title">Daftar Produk</h2>
                    <p class="places-section-desc"><?= $productCount ?> produk terdaftar di etalase UMKM Anda.</p>
                </div>
            </div>

            <?php if ($products === []): ?>
                <?= render_component('empty-state', [
                    'title' => 'Belum ada produk',
                    'description' => 'Tambahkan produk pertama Anda agar masyarakat Kota Cilegon dapat menemukan dan melihatnya di katalog produk.',
                    'variant' => 'empty',
                    'actionHref' => url('/produk/buat'),
                    'actionLabel' => 'Tambah Produk',
                    'actionIcon' => 'plus',
                ]) ?>
            <?php else: ?>
                <div class="product-manage-list">
                    <?php foreach ($products as $product): ?>
                        <?php
                        $productName = (string) ($product['name'] ?? 'Produk');
                        $photoUrl = (string) ($product['photo_url'] ?? '');
                        $isAvailable = !empty($product['is_available']);
                        $category = is_array($product['category'] ?? null) ? $product['category'] : [];
                        ?>
                        <article class="product-manage-card<?= $isAvailable ? '' : ' is-unavailable' ?>">
                            <a href="<?= e((string) ($product['detail_url'] ?? '#')) ?>" class="product-manage-thumb<?= $photoUrl === '' ? ' is-placeholder' : '' ?>" aria-label="Lihat detail <?= e($productName) ?>">
                                <?php if ($photoUrl !== ''): ?>
                                    <img src="<?= e($photoUrl) ?>" alt="Foto <?= e($productName) ?>" loading="lazy">
                                <?php else: ?>
                                    <i data-lucide="package" aria-hidden="true"></i>
                                <?php endif; ?>
                            </a>

                            <div class="product-manage-body">
                                <div class="product-manage-tags">
                                    <span class="product-category-pill">
                                        <i data-lucide="<?= e(preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($category['icon'] ?? ''))) ?: 'package') ?>" aria-hidden="true"></i>
                                        <?= e((string) ($category['name'] ?? 'Lainnya')) ?>
                                    </span>
                                    <span class="product-badge is-inline <?= $isAvailable ? 'is-available' : 'is-unavailable' ?>">
                                        <i data-lucide="<?= $isAvailable ? 'check-circle-2' : 'x-circle' ?>" aria-hidden="true"></i>
                                        <?= e((string) ($product['availability_label'] ?? 'Tersedia')) ?>
                                    </span>
                                </div>
                                <h3 class="product-manage-title">
                                    <a href="<?= e((string) ($product['detail_url'] ?? '#')) ?>"><?= e($productName) ?></a>
                                </h3>
                                <p class="product-card-price"><?= e((string) ($product['price_label'] ?? 'Rp 0')) ?></p>
                            </div>

                            <div class="product-manage-actions">
                                <a href="<?= e((string) ($product['edit_url'] ?? '#')) ?>" class="btn btn-secondary btn-sm">
                                    <i data-lucide="pencil" class="btn-icon-left" aria-hidden="true"></i>
                                    <span class="btn-label">Edit</span>
                                </a>
                                <form method="POST"
                                      action="<?= e((string) ($product['delete_url'] ?? '#')) ?>"
                                      data-confirm="Produk &quot;<?= e($productName) ?>&quot; akan dihapus permanen dari katalog. Lanjutkan?"
                                      data-confirm-title="Hapus Produk?"
                                      data-confirm-label="Ya, Hapus">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-danger btn-sm">
                                        <i data-lucide="trash-2" class="btn-icon-left" aria-hidden="true"></i>
                                        <span class="btn-label">Hapus</span>
                                    </button>
                                </form>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</div>
