<?php
/**
 * Form tambah/edit produk UMKM.
 *
 * Variabel: $product, $umkm, $values, $errors, $categories
 */
$product = is_array($product ?? null) ? $product : null;
$values = is_array($values ?? null) ? $values : [];
$errors = is_array($errors ?? null) ? $errors : [];
$categories = is_array($categories ?? null) ? $categories : [];
$isEdit = $product !== null;
$productId = $isEdit ? (int) $product['id'] : 0;
$action = $isEdit ? url('/produk/' . $productId) : url('/produk');
$currentPhoto = $isEdit ? trim((string) ($product['photo'] ?? '')) : '';
$currentPhotoUrl = $currentPhoto !== '' ? url(ltrim($currentPhoto, '/')) : '';
$umkmName = is_array($umkm ?? null) ? (string) ($umkm['name'] ?? 'UMKM') : 'UMKM';
$maxUploadMb = rtrim(rtrim(number_format(((int) config('app.security.uploads.max_size', 2097152)) / 1048576, 2, ',', ''), '0'), ',');

$fieldError = static function (string $field) use ($errors): string {
    if (!isset($errors[$field])) {
        return '';
    }

    return '<p class="form-error" id="produk-' . e($field) . '-error">' . e((string) $errors[$field]) . '</p>';
};
$invalid = static function (string $field) use ($errors): string {
    return isset($errors[$field]) ? ' aria-invalid="true" aria-describedby="produk-' . e($field) . '-error"' : '';
};
?>

<div class="page-shell places-shell product-shell">
    <nav class="places-breadcrumb" aria-label="Jejak navigasi">
        <a href="<?= e(url('/produk/saya')) ?>">
            <i data-lucide="arrow-left" aria-hidden="true"></i>
            <span>Produk UMKM Saya</span>
        </a>
        <span aria-hidden="true">/</span>
        <span><?= $isEdit ? 'Edit Produk' : 'Tambah Produk' ?></span>
    </nav>

    <section class="product-form-head">
        <span class="badge badge-primary">
            <i data-lucide="package" aria-hidden="true"></i>
            <?= e($umkmName) ?>
        </span>
        <h1 class="product-hero-title"><?= $isEdit ? 'Edit Produk' : 'Tambah Produk Baru' ?></h1>
        <p class="product-hero-desc">Lengkapi informasi produk agar mudah ditemukan masyarakat Kota Cilegon di katalog produk UMKM.</p>
    </section>

    <?php if ($errors !== []): ?>
        <div class="alert alert-danger" role="alert">
            <i data-lucide="circle-alert" aria-hidden="true"></i>
            <div>
                <p class="alert-title">Periksa kembali data produk</p>
                <p>Beberapa kolom belum valid. Perbaiki bagian yang ditandai lalu simpan ulang.</p>
            </div>
        </div>
    <?php endif; ?>

    <form method="POST"
          action="<?= e($action) ?>"
          enctype="multipart/form-data"
          class="product-form"
          data-loading-form>
        <?= csrf_field() ?>

        <section class="card profile-card product-form-panel">
            <div class="profile-card-head">
                <span class="profile-card-icon" aria-hidden="true"><i data-lucide="info"></i></span>
                <div>
                    <h2 class="profile-card-title">Informasi Produk</h2>
                    <p class="profile-card-subtitle">Kolom bertanda wajib harus diisi sebelum menyimpan.</p>
                </div>
            </div>
            <div class="profile-card-body">
                <div class="form-stack">
                    <div class="form-group">
                        <label class="form-label" for="produk-name">
                            <span>Nama Produk <span class="form-required" aria-hidden="true">*</span></span>
                        </label>
                        <input type="text"
                               id="produk-name"
                               name="name"
                               class="form-control"
                               value="<?= e((string) ($values['name'] ?? '')) ?>"
                               maxlength="150"
                               required
                               placeholder="Contoh: Keripik Pisang Cokelat"
                               <?= $invalid('name') ?>>
                        <?= $fieldError('name') ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="produk-price">
                            <span>Harga Produk (Rp) <span class="form-required" aria-hidden="true">*</span></span>
                        </label>
                        <input type="text"
                               id="produk-price"
                               name="price"
                               class="form-control"
                               value="<?= e((string) ($values['price'] ?? '')) ?>"
                               inputmode="decimal"
                               required
                               placeholder="Contoh: 25000"
                               <?= $invalid('price') ?>>
                        <p class="form-hint">Masukkan angka saja tanpa titik ribuan. Contoh: 25000 atau 25000.50.</p>
                        <?= $fieldError('price') ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="produk-category">
                            <span>Kategori Produk <span class="form-required" aria-hidden="true">*</span></span>
                        </label>
                        <select id="produk-category" name="category_id" class="form-control" required <?= $invalid('category_id') ?>>
                            <option value="">Pilih kategori</option>
                            <?php foreach ($categories as $category): ?>
                                <?php $categoryId = (string) ($category['id'] ?? ''); ?>
                                <option value="<?= e($categoryId) ?>" <?= (string) ($values['category_id'] ?? '') === $categoryId ? 'selected' : '' ?>>
                                    <?= e((string) ($category['name'] ?? '')) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?= $fieldError('category_id') ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="produk-availability">
                            <span>Status Ketersediaan <span class="form-required" aria-hidden="true">*</span></span>
                        </label>
                        <select id="produk-availability" name="availability" class="form-control" required <?= $invalid('availability') ?>>
                            <option value="available" <?= (string) ($values['availability'] ?? 'available') === 'available' ? 'selected' : '' ?>>Tersedia</option>
                            <option value="unavailable" <?= (string) ($values['availability'] ?? 'available') === 'unavailable' ? 'selected' : '' ?>>Tidak Tersedia</option>
                        </select>
                        <?= $fieldError('availability') ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="produk-description">
                            <span>Deskripsi Produk</span>
                        </label>
                        <textarea id="produk-description"
                                  name="description"
                                  class="form-control"
                                  rows="5"
                                  maxlength="2000"
                                  placeholder="Jelaskan bahan, keunggulan, ukuran, atau cara pemakaian produk..."
                                  <?= $invalid('description') ?>><?= e((string) ($values['description'] ?? '')) ?></textarea>
                        <?= $fieldError('description') ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="produk-photo">
                            <span>Foto Produk</span>
                        </label>

                        <div class="product-photo-preview<?= $currentPhotoUrl === '' ? ' is-empty' : '' ?>" data-product-photo-wrap>
                            <img src="<?= e($currentPhotoUrl) ?>"
                                 alt="Pratinjau foto produk"
                                 data-product-photo-preview
                                 <?= $currentPhotoUrl === '' ? 'hidden' : '' ?>>
                            <span class="product-photo-placeholder" data-product-photo-placeholder <?= $currentPhotoUrl !== '' ? 'hidden' : '' ?>>
                                <i data-lucide="image" aria-hidden="true"></i>
                                <span>Pratinjau foto produk</span>
                            </span>
                        </div>

                        <input type="file"
                               id="produk-photo"
                               name="photo"
                               class="form-control"
                               accept="image/jpeg,image/png,image/webp"
                               data-product-photo-input
                               <?= $invalid('photo') ?>>
                        <p class="form-hint">Format JPG, PNG, atau WEBP. Maksimal <?= e($maxUploadMb) ?> MB. Foto akan tampil sebagai pratinjau sebelum disimpan.</p>
                        <?= $fieldError('photo') ?>

                        <?php if ($currentPhotoUrl !== ''): ?>
                            <label class="product-photo-remove">
                                <input type="checkbox" name="remove_photo" value="1" data-product-photo-remove>
                                <span>Hapus foto saat ini</span>
                            </label>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>

        <div class="product-form-actions">
            <button type="submit" class="btn btn-primary btn-md">
                <i data-lucide="save" class="btn-icon-left" aria-hidden="true"></i>
                <span class="btn-label">Simpan</span>
            </button>
            <a href="<?= e(url('/produk/saya')) ?>" class="btn btn-secondary btn-md">
                <span class="btn-label">Batal</span>
            </a>
        </div>
    </form>
</div>
