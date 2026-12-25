<?php
/**
 * Formulir tambah/edit UMKM (UMKM Discovery).
 *
 * Variabel: $umkm, $values, $errors, $districts, $villages, $categories, $gallery.
 */
$umkm = is_array($umkm ?? null) ? $umkm : null;
$values = is_array($values ?? null) ? $values : [];
$errors = is_array($errors ?? null) ? $errors : [];
$districts = is_array($districts ?? null) ? $districts : [];
$villages = is_array($villages ?? null) ? $villages : [];
$categories = is_array($categories ?? null) ? $categories : [];
$gallery = is_array($gallery ?? null) ? $gallery : [];
$owners = is_array($owners ?? null) ? $owners : [];
$isEdit = $umkm !== null;
$umkmId = $isEdit ? (int) $umkm['id'] : 0;
$action = $isEdit ? url('/admin/umkm/' . $umkmId) : url('/admin/umkm');
$currentPhoto = $isEdit ? trim((string) ($umkm['logo'] ?? '')) : '';
?>

<div class="admin-page-head">
    <div>
        <h1><?= $isEdit ? 'Edit UMKM' : 'Tambah UMKM' ?></h1>
        <p>UMKM harus berada di wilayah Kota Cilegon. Koordinat boleh dikosongkan bila lokasi belum diketahui.</p>
    </div>
    <div class="admin-head-actions">
        <a class="btn btn-secondary btn-md" href="<?= e(url('/admin/umkm')) ?>">
            <i data-lucide="arrow-left" aria-hidden="true"></i>
            <span class="btn-label">Kembali</span>
        </a>
    </div>
</div>

<section class="admin-panel admin-form-panel">
    <div class="admin-panel-head">
        <div>
            <h2><?= $isEdit ? 'Formulir Edit UMKM' : 'Formulir UMKM Baru' ?></h2>
            <p>Semua kolom bertanda wajib harus diisi sebelum menyimpan.</p>
        </div>
    </div>
    <div class="admin-panel-body">
        <?php if (!empty($errors)): ?>
            <div class="admin-alert is-danger is-spaced">
                <i data-lucide="circle-alert" aria-hidden="true"></i>
                <div>
                    <?php foreach ($errors as $message): ?>
                        <div><?= e((string) $message) ?></div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= e($action) ?>" class="admin-form-grid" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="admin-field is-full">
                <label for="umkm-name">Nama UMKM *</label>
                <input class="admin-input<?= isset($errors['name']) ? ' has-error' : '' ?>" id="umkm-name" type="text" name="name" value="<?= e((string) ($values['name'] ?? '')) ?>" maxlength="150" required placeholder="Contoh: Warung Sate Cilegon">
                <?php if (isset($errors['name'])): ?><span class="admin-field-error"><?= e((string) $errors['name']) ?></span><?php endif; ?>
            </div>
            <div class="admin-field is-full">
                <label for="umkm-category">Kategori UMKM *</label>
                <select class="admin-input<?= isset($errors['category_id']) ? ' has-error' : '' ?>" id="umkm-category" name="category_id" required>
                    <option value="">Pilih kategori</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>" <?= (string) ($values['category_id'] ?? '') === (string) $category['id'] ? 'selected' : '' ?>>
                            <?= e((string) $category['name']) ?><?= (string) ($category['status'] ?? 'active') !== 'active' ? ' (nonaktif)' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['category_id'])): ?><span class="admin-field-error"><?= e((string) $errors['category_id']) ?></span><?php endif; ?>
                <span class="admin-field-hint">Kategori dikelola melalui menu <a href="<?= e(url('/admin/umkm/kategori')) ?>">Kategori UMKM</a>.</span>
            </div>
            <div class="admin-field is-full">
                <label for="umkm-description">Deskripsi usaha *</label>
                <textarea class="admin-input<?= isset($errors['description']) ? ' has-error' : '' ?>" id="umkm-description" name="description" rows="4" maxlength="2000" required placeholder="Ceritakan singkat usaha ini, produk atau jasa yang ditawarkan, dan keunggulannya."><?= e((string) ($values['description'] ?? '')) ?></textarea>
                <?php if (isset($errors['description'])): ?><span class="admin-field-error"><?= e((string) $errors['description']) ?></span><?php endif; ?>
            </div>
            <div class="admin-field is-full">
                <label for="umkm-owner">Pemilik UMKM (akun pengguna)</label>
                <select class="admin-input<?= isset($errors['user_id']) ? ' has-error' : '' ?>" id="umkm-owner" name="user_id">
                    <option value="">Belum ada pemilik</option>
                    <?php foreach ($owners as $owner): ?>
                        <option value="<?= (int) $owner['id'] ?>" <?= (string) ($values['user_id'] ?? '') === (string) $owner['id'] ? 'selected' : '' ?>>
                            <?= e((string) $owner['name']) ?> (<?= e((string) $owner['email']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['user_id'])): ?><span class="admin-field-error"><?= e((string) $errors['user_id']) ?></span><?php endif; ?>
                <span class="admin-field-hint">Akun yang ditautkan dapat mengelola katalog produk UMKM ini melalui halaman Produk UMKM Saya.</span>
            </div>
            <div class="admin-field is-full">
                <label for="umkm-address">Alamat lengkap *</label>
                <textarea class="admin-input<?= isset($errors['address']) ? ' has-error' : '' ?>" id="umkm-address" name="address" maxlength="255" required placeholder="Nama jalan, kelurahan, patokan lokasi usaha"><?= e((string) ($values['address'] ?? '')) ?></textarea>
                <?php if (isset($errors['address'])): ?><span class="admin-field-error"><?= e((string) $errors['address']) ?></span><?php endif; ?>
            </div>
            <div class="admin-field">
                <label for="umkm-district">Kecamatan *</label>
                <select class="admin-input<?= isset($errors['district_id']) ? ' has-error' : '' ?>" id="umkm-district" name="district_id" required>
                    <option value="">Pilih kecamatan</option>
                    <?php foreach ($districts as $district): ?>
                        <option value="<?= (int) $district['id'] ?>" <?= (string) ($values['district_id'] ?? '') === (string) $district['id'] ? 'selected' : '' ?>>
                            <?= e((string) $district['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['district_id'])): ?><span class="admin-field-error"><?= e((string) $errors['district_id']) ?></span><?php endif; ?>
            </div>
            <div class="admin-field">
                <label for="umkm-village">Kelurahan</label>
                <?php if ($villages !== []): ?>
                    <select class="admin-input<?= isset($errors['village_id']) ? ' has-error' : '' ?>" id="umkm-village" name="village_id">
                        <option value="">Pilih kelurahan</option>
                        <?php foreach ($villages as $village): ?>
                            <?php $villageId = (string) ($village['id'] ?? ''); ?>
                            <option value="<?= e($villageId) ?>" <?= (string) ($values['village_id'] ?? '') === $villageId ? 'selected' : '' ?>>
                                <?= e((string) ($village['name'] ?? '')) ?> (Kec. <?= e((string) ($village['district_name'] ?? '')) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php else: ?>
                    <select class="admin-input" id="umkm-village" name="village_id" disabled>
                        <option value="">Data kelurahan belum tersedia</option>
                    </select>
                <?php endif; ?>
                <?php if (isset($errors['village_id'])): ?><span class="admin-field-error"><?= e((string) $errors['village_id']) ?></span><?php endif; ?>
            </div>
            <div class="admin-field">
                <label for="umkm-latitude">Latitude (opsional)</label>
                <input class="admin-input<?= isset($errors['latitude']) ? ' has-error' : '' ?>" id="umkm-latitude" type="text" inputmode="decimal" name="latitude" value="<?= e((string) ($values['latitude'] ?? '')) ?>" placeholder="-6.0027000">
                <?php if (isset($errors['latitude'])): ?><span class="admin-field-error"><?= e((string) $errors['latitude']) ?></span><?php endif; ?>
            </div>
            <div class="admin-field">
                <label for="umkm-longitude">Longitude (opsional)</label>
                <input class="admin-input<?= isset($errors['longitude']) ? ' has-error' : '' ?>" id="umkm-longitude" type="text" inputmode="decimal" name="longitude" value="<?= e((string) ($values['longitude'] ?? '')) ?>" placeholder="106.0531000">
                <?php if (isset($errors['longitude'])): ?><span class="admin-field-error"><?= e((string) $errors['longitude']) ?></span><?php endif; ?>
            </div>
            <div class="admin-field is-full">
                <?php if (isset($errors['location'])): ?><span class="admin-field-error"><?= e((string) $errors['location']) ?></span><?php endif; ?>
                <span class="admin-field-hint">Isi latitude dan longitude bersamaan, atau kosongkan keduanya. Bila diisi, koordinat wajib berada di dalam batas Kota Cilegon dan cocok dengan kecamatan yang dipilih. Koordinat dipakai untuk menampilkan UMKM di peta.</span>
            </div>
            <div class="admin-field">
                <label for="umkm-opening-hours">Jam operasional</label>
                <input class="admin-input<?= isset($errors['opening_hours']) ? ' has-error' : '' ?>" id="umkm-opening-hours" type="text" name="opening_hours" value="<?= e((string) ($values['opening_hours'] ?? '')) ?>" maxlength="120" placeholder="Contoh: Setiap hari, 08.00-21.00 WIB">
                <?php if (isset($errors['opening_hours'])): ?><span class="admin-field-error"><?= e((string) $errors['opening_hours']) ?></span><?php endif; ?>
            </div>
            <div class="admin-field">
                <label for="umkm-contact">Kontak pemilik usaha</label>
                <input class="admin-input<?= isset($errors['contact']) ? ' has-error' : '' ?>" id="umkm-contact" type="text" name="contact" value="<?= e((string) ($values['contact'] ?? '')) ?>" maxlength="150" placeholder="Contoh: 0812xxxx atau https://instagram.com/akun">
                <?php if (isset($errors['contact'])): ?><span class="admin-field-error"><?= e((string) $errors['contact']) ?></span><?php endif; ?>
                <span class="admin-field-hint">Nomor telepon/WhatsApp atau tautan media sosial/website.</span>
            </div>

            <div class="admin-field is-full">
                <label for="umkm-photo">Logo atau foto utama usaha</label>
                <?php if ($currentPhoto !== ''): ?>
                    <div class="admin-place-photo-current">
                        <img src="<?= e(url(ltrim($currentPhoto, '/'))) ?>" alt="Logo/foto utama saat ini">
                        <label class="admin-check">
                            <input type="checkbox" name="remove_photo" value="1">
                            <span>Hapus foto utama</span>
                        </label>
                    </div>
                <?php endif; ?>
                <input class="admin-input<?= isset($errors['photo']) ? ' has-error' : '' ?>" id="umkm-photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp">
                <span class="admin-field-hint">Format JPG, PNG, atau WEBP. Maksimal ukuran mengikuti konfigurasi upload server.</span>
                <?php if (isset($errors['photo'])): ?><span class="admin-field-error"><?= e((string) $errors['photo']) ?></span><?php endif; ?>
            </div>

            <div class="admin-field is-full">
                <label for="umkm-gallery">Foto galeri tambahan</label>
                <?php if ($gallery !== []): ?>
                    <div class="admin-place-gallery">
                        <?php foreach ($gallery as $imagePath): ?>
                            <label class="admin-place-gallery-item">
                                <img src="<?= e(url(ltrim((string) $imagePath, '/'))) ?>" alt="">
                                <span class="admin-check">
                                    <input type="checkbox" name="remove_gallery[]" value="<?= e((string) $imagePath) ?>">
                                    <span>Hapus</span>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <input class="admin-input<?= isset($errors['gallery']) ? ' has-error' : '' ?>" id="umkm-gallery" type="file" name="gallery[]" accept="image/jpeg,image/png,image/webp" multiple>
                <span class="admin-field-hint">Opsional. Maksimal 6 foto galeri (termasuk yang sudah ada).</span>
                <?php if (isset($errors['gallery'])): ?><span class="admin-field-error"><?= e((string) $errors['gallery']) ?></span><?php endif; ?>
            </div>

            <div class="admin-field">
                <label for="umkm-status">Status</label>
                <select class="admin-input<?= isset($errors['status']) ? ' has-error' : '' ?>" id="umkm-status" name="status">
                    <option value="active" <?= (string) ($values['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Aktif (tampil di direktori)</option>
                    <option value="inactive" <?= (string) ($values['status'] ?? 'active') === 'inactive' ? 'selected' : '' ?>>Nonaktif (disembunyikan)</option>
                </select>
                <?php if (isset($errors['status'])): ?><span class="admin-field-error"><?= e((string) $errors['status']) ?></span><?php endif; ?>
            </div>

            <div class="admin-field">
                <label>Tampilan &amp; verifikasi</label>
                <input type="hidden" name="is_featured" value="0">
                <label class="admin-check">
                    <input type="checkbox" name="is_featured" value="1" <?= (string) ($values['is_featured'] ?? '0') === '1' ? 'checked' : '' ?>>
                    <span>Jadikan UMKM Pilihan (rekomendasi)</span>
                </label>
                <input type="hidden" name="is_verified" value="0">
                <label class="admin-check">
                    <input type="checkbox" name="is_verified" value="1" <?= (string) ($values['is_verified'] ?? '0') === '1' ? 'checked' : '' ?>>
                    <span>Tandai UMKM sudah terverifikasi admin</span>
                </label>
            </div>

            <div class="admin-form-actions is-full">
                <button type="submit" class="btn btn-primary btn-md">
                    <i data-lucide="save" aria-hidden="true"></i>
                    <span class="btn-label"><?= $isEdit ? 'Simpan Perubahan' : 'Tambah UMKM' ?></span>
                </button>
                <a class="btn btn-secondary btn-md" href="<?= e(url('/admin/umkm')) ?>">Batal</a>
            </div>
        </form>
    </div>
</section>
