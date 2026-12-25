<?php
/**
 * Formulir pendaftaran / edit UMKM (UMKM Registration).
 *
 * Variabel: $profile, $isEdit, $status, $statusMeta, $isApprovedProfile,
 *           $values, $errors, $categories, $districts, $currentLogo,
 *           $currentPhoto, $currentEvidence, $mapConfig.
 */
$profile = is_array($profile ?? null) ? $profile : null;
$isEdit = !empty($isEdit ?? false);
$status = (string) ($status ?? 'draft');
$statusMeta = is_array($statusMeta ?? null) ? $statusMeta : [];
$isApprovedProfile = !empty($isApprovedProfile ?? false);
$values = is_array($values ?? null) ? $values : [];
$errors = is_array($errors ?? null) ? $errors : [];
$categories = is_array($categories ?? null) ? $categories : [];
$districts = is_array($districts ?? null) ? $districts : [];
$currentLogo = trim((string) ($currentLogo ?? ''));
$currentPhoto = trim((string) ($currentPhoto ?? ''));
$currentEvidence = trim((string) ($currentEvidence ?? ''));
$profileId = $profile !== null ? (int) ($profile['id'] ?? 0) : 0;
$actionUrl = $isEdit ? url('/umkm/saya/' . $profileId) : url('/umkm/daftar');
$cancelUrl = $isEdit ? url('/umkm/saya/' . $profileId) : url('/umkm/saya');
$statusInfo = $statusMeta[$status] ?? null;
$maxUploadMb = rtrim(rtrim(number_format(((int) config('app.security.uploads.max_size', 2097152)) / 1048576, 2, ',', ''), '0'), ',');
$mapConfigJson = json_encode(is_array($mapConfig ?? null) ? $mapConfig : [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

$fieldError = static function (string $field) use ($errors): string {
    if (!isset($errors[$field])) {
        return '';
    }

    return '<p class="form-error" id="umkmreg-' . e($field) . '-error">' . e((string) $errors[$field]) . '</p>';
};
$invalid = static function (string $field) use ($errors): string {
    return isset($errors[$field]) ? ' aria-invalid="true" aria-describedby="umkmreg-' . e($field) . '-error"' : '';
};
$value = static fn (string $key): string => (string) ($values[$key] ?? '');
?>

<div class="page-shell places-shell umkmreg-shell">
    <nav class="places-breadcrumb" aria-label="Jejak navigasi">
        <a href="<?= e(url('/umkm/saya')) ?>">
            <i data-lucide="arrow-left" aria-hidden="true"></i>
            <span>UMKM Saya</span>
        </a>
        <span aria-hidden="true">/</span>
        <span><?= $isEdit ? 'Edit UMKM' : 'Daftarkan UMKM' ?></span>
    </nav>

    <section class="product-hero">
        <div class="product-hero-copy">
            <span class="badge badge-primary">
                <i data-lucide="store" aria-hidden="true"></i>
                Pendaftaran UMKM
            </span>
            <h1 class="product-hero-title"><?= $isEdit ? 'Edit Data UMKM' : 'Daftarkan UMKM Anda' ?></h1>
            <p class="product-hero-desc">
                Lengkapi data usaha Anda. Pengajuan akan diperiksa sistem lalu dimoderasi admin sebelum tampil di direktori UMKM Cilegon.
            </p>
        </div>
    </section>

    <?php if ($isApprovedProfile): ?>
        <div class="alert alert-info" role="status">
            <i data-lucide="info" aria-hidden="true"></i>
            <div>
                <p class="alert-title">Perubahan data publik menunggu moderasi</p>
                <p>Profil UMKM Anda sudah tampil publik. Perubahan yang Anda kirim tidak mengganti data publik sampai admin menyetujuinya.</p>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($isEdit && $statusInfo !== null && in_array($status, ['needs_revision', 'rejected', 'draft'], true)): ?>
        <div class="alert alert-<?= $status === 'rejected' ? 'danger' : 'warning' ?>" role="status">
            <i data-lucide="<?= e((string) ($statusInfo['icon'] ?? 'info')) ?>" aria-hidden="true"></i>
            <div>
                <p class="alert-title">Status pengajuan: <?= e((string) ($statusInfo['label'] ?? $status)) ?></p>
                <p><?= e((string) ($statusInfo['hint'] ?? '')) ?></p>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($errors !== []): ?>
        <div class="alert alert-danger" role="alert">
            <i data-lucide="circle-alert" aria-hidden="true"></i>
            <div>
                <p class="alert-title">Periksa kembali data UMKM</p>
                <p>Beberapa kolom belum valid. Perbaiki bagian yang ditandai lalu simpan atau kirim ulang.</p>
            </div>
        </div>
    <?php endif; ?>

    <form method="POST"
          action="<?= e($actionUrl) ?>"
          enctype="multipart/form-data"
          class="umkmreg-form"
          data-loading-form>
        <?= csrf_field() ?>

        <section class="card profile-card">
            <div class="profile-card-head">
                <span class="profile-card-icon" aria-hidden="true"><i data-lucide="store"></i></span>
                <div>
                    <h2 class="profile-card-title">Informasi Usaha</h2>
                    <p class="profile-card-subtitle">Data utama usaha yang akan tampil di direktori UMKM.</p>
                </div>
            </div>
            <div class="profile-card-body">
                <div class="form-stack">
                    <div class="form-group">
                        <label class="form-label" for="umkmreg-name">
                            <span>Nama Usaha <span class="form-required" aria-hidden="true">*</span></span>
                        </label>
                        <input type="text" id="umkmreg-name" name="name" class="form-control"
                               value="<?= e($value('name')) ?>" maxlength="150" required
                               placeholder="Contoh: Warung Sate Cilegon" <?= $invalid('name') ?>>
                        <?= $fieldError('name') ?>
                    </div>

                    <div class="umkmreg-grid">
                        <div class="form-group">
                            <label class="form-label" for="umkmreg-category">
                                <span>Kategori UMKM <span class="form-required" aria-hidden="true">*</span></span>
                            </label>
                            <select id="umkmreg-category" name="category_id" class="form-control" <?= $invalid('category_id') ?>>
                                <option value="">Pilih kategori</option>
                                <?php foreach ($categories as $category): ?>
                                    <?php $categoryId = (string) ($category['id'] ?? ''); ?>
                                    <option value="<?= e($categoryId) ?>" <?= $value('category_id') === $categoryId ? 'selected' : '' ?>>
                                        <?= e((string) ($category['name'] ?? '')) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?= $fieldError('category_id') ?>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="umkmreg-owner">
                                <span>Nama Pemilik / Penanggung Jawab <span class="form-required" aria-hidden="true">*</span></span>
                            </label>
                            <input type="text" id="umkmreg-owner" name="owner_name" class="form-control"
                                   value="<?= e($value('owner_name')) ?>" maxlength="150" required
                                   placeholder="Nama pemilik usaha" <?= $invalid('owner_name') ?>>
                            <?= $fieldError('owner_name') ?>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="umkmreg-description">
                            <span>Deskripsi Usaha <span class="form-required" aria-hidden="true">*</span></span>
                        </label>
                        <textarea id="umkmreg-description" name="description" class="form-control" rows="4"
                                  maxlength="2000" required
                                  placeholder="Ceritakan usaha, produk atau jasa yang ditawarkan, dan keunggulannya."
                                  <?= $invalid('description') ?>><?= e($value('description')) ?></textarea>
                        <?= $fieldError('description') ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="umkmreg-address">
                            <span>Alamat Lengkap <span class="form-required" aria-hidden="true">*</span></span>
                        </label>
                        <textarea id="umkmreg-address" name="address" class="form-control" rows="2"
                                  maxlength="255" required placeholder="Nama jalan, kelurahan, patokan lokasi usaha"
                                  <?= $invalid('address') ?>><?= e($value('address')) ?></textarea>
                        <?= $fieldError('address') ?>
                    </div>

                    <div class="umkmreg-grid">
                        <div class="form-group">
                            <label class="form-label" for="umkmreg-contact">
                                <span>Nomor Kontak <span class="form-required" aria-hidden="true">*</span></span>
                            </label>
                            <input type="tel" id="umkmreg-contact" name="contact" class="form-control"
                                   value="<?= e($value('contact')) ?>" maxlength="20" required
                                   placeholder="Contoh: 081234567890" <?= $invalid('contact') ?>>
                            <?= $fieldError('contact') ?>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="umkmreg-whatsapp">
                                <span>Nomor WhatsApp <span class="form-required" aria-hidden="true">*</span></span>
                            </label>
                            <input type="tel" id="umkmreg-whatsapp" name="whatsapp" class="form-control"
                                   value="<?= e($value('whatsapp')) ?>" maxlength="20" required
                                   placeholder="Contoh: 081234567890" <?= $invalid('whatsapp') ?>>
                            <?= $fieldError('whatsapp') ?>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="umkmreg-opening-hours">
                            <span>Jam Operasional <span class="form-required" aria-hidden="true">*</span></span>
                        </label>
                        <input type="text" id="umkmreg-opening-hours" name="opening_hours" class="form-control"
                               value="<?= e($value('opening_hours')) ?>" maxlength="120" required
                               placeholder="Contoh: Setiap hari, 08.00-21.00 WIB" <?= $invalid('opening_hours') ?>>
                        <?= $fieldError('opening_hours') ?>
                    </div>
                </div>
            </div>
        </section>

        <section class="card profile-card">
            <div class="profile-card-head">
                <span class="profile-card-icon" aria-hidden="true"><i data-lucide="map-pin"></i></span>
                <div>
                    <h2 class="profile-card-title">Lokasi Usaha</h2>
                    <p class="profile-card-subtitle">Pilih titik lokasi di peta. Lokasi wajib berada di Kota Cilegon dan sesuai kecamatan.</p>
                </div>
            </div>
            <div class="profile-card-body">
                <div class="form-stack">
                    <div class="umkmreg-grid">
                        <div class="form-group">
                            <label class="form-label" for="umkmreg-district">
                                <span>Kecamatan <span class="form-required" aria-hidden="true">*</span></span>
                            </label>
                            <select id="umkmreg-district" name="district_id" class="form-control" required
                                    data-umkmreg-district <?= $invalid('district_id') ?>>
                                <option value="">Pilih kecamatan</option>
                                <?php foreach ($districts as $district): ?>
                                    <?php $districtId = (string) ($district['id'] ?? ''); ?>
                                    <option value="<?= e($districtId) ?>" <?= $value('district_id') === $districtId ? 'selected' : '' ?>>
                                        <?= e((string) ($district['name'] ?? '')) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?= $fieldError('district_id') ?>
                        </div>

                        <div class="form-group">
                            <span class="form-label">Koordinat</span>
                            <div class="umkmreg-coord-grid">
                                <div>
                                    <label class="sr-only" for="umkmreg-latitude">Latitude</label>
                                    <input type="text" id="umkmreg-latitude" name="latitude" class="form-control"
                                           value="<?= e($value('latitude')) ?>" inputmode="decimal"
                                           placeholder="Latitude, mis. -6.0027000" data-umkmreg-lat <?= $invalid('latitude') ?>>
                                </div>
                                <div>
                                    <label class="sr-only" for="umkmreg-longitude">Longitude</label>
                                    <input type="text" id="umkmreg-longitude" name="longitude" class="form-control"
                                           value="<?= e($value('longitude')) ?>" inputmode="decimal"
                                           placeholder="Longitude, mis. 106.0531000" data-umkmreg-lng <?= $invalid('longitude') ?>>
                                </div>
                            </div>
                            <?= $fieldError('latitude') ?>
                            <?= $fieldError('longitude') ?>
                        </div>
                    </div>

                    <?= $fieldError('location') ?>

                    <div class="umkmreg-map-wrap">
                        <div id="umkmreg-map" class="umkmreg-map" data-umkmreg-map role="region" aria-label="Peta lokasi usaha di Kota Cilegon"></div>
                        <p class="form-hint">
                            <i data-lucide="mouse-pointer-click" aria-hidden="true"></i>
                            Klik peta untuk memilih titik lokasi usaha. Titik akan divalidasi terhadap batas wilayah Kota Cilegon.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <section class="card profile-card">
            <div class="profile-card-head">
                <span class="profile-card-icon" aria-hidden="true"><i data-lucide="image"></i></span>
                <div>
                    <h2 class="profile-card-title">Logo, Foto, dan Bukti Pendukung</h2>
                    <p class="profile-card-subtitle">Format logo dan foto: JPG, PNG, atau WEBP. Maksimal <?= e($maxUploadMb) ?> MB.</p>
                </div>
            </div>
            <div class="profile-card-body">
                <div class="form-stack">
                    <div class="umkmreg-upload-grid">
                        <div class="form-group">
                            <label class="form-label" for="umkmreg-logo">Logo Usaha <span class="form-required" aria-hidden="true">*</span></label>
                            <div class="product-photo-preview<?= $currentLogo === '' ? ' is-empty' : '' ?>">
                                <img src="<?= e($currentLogo !== '' ? url(ltrim($currentLogo, '/')) : '') ?>"
                                     alt="Pratinjau logo usaha" data-umkmreg-logo-preview
                                     <?= $currentLogo === '' ? 'hidden' : '' ?>>
                                <span class="product-photo-placeholder" data-umkmreg-logo-placeholder <?= $currentLogo !== '' ? 'hidden' : '' ?>>
                                    <i data-lucide="store" aria-hidden="true"></i>
                                    <span>Pratinjau logo</span>
                                </span>
                            </div>
                            <input type="file" id="umkmreg-logo" name="logo" class="form-control"
                                   accept="image/jpeg,image/png,image/webp" data-umkmreg-logo-input <?= $invalid('logo') ?>>
                            <?php if ($currentLogo !== ''): ?>
                                <label class="product-photo-remove">
                                    <input type="checkbox" name="remove_logo" value="1" data-umkmreg-logo-remove>
                                    <span>Hapus logo saat ini</span>
                                </label>
                            <?php endif; ?>
                            <?= $fieldError('logo') ?>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="umkmreg-photo">Foto Usaha</label>
                            <div class="product-photo-preview<?= $currentPhoto === '' ? ' is-empty' : '' ?>">
                                <img src="<?= e($currentPhoto !== '' ? url(ltrim($currentPhoto, '/')) : '') ?>"
                                     alt="Pratinjau foto usaha" data-umkmreg-photo-preview
                                     <?= $currentPhoto === '' ? 'hidden' : '' ?>>
                                <span class="product-photo-placeholder" data-umkmreg-photo-placeholder <?= $currentPhoto !== '' ? 'hidden' : '' ?>>
                                    <i data-lucide="image" aria-hidden="true"></i>
                                    <span>Pratinjau foto usaha</span>
                                </span>
                            </div>
                            <input type="file" id="umkmreg-photo" name="photo" class="form-control"
                                   accept="image/jpeg,image/png,image/webp" data-umkmreg-photo-input <?= $invalid('photo') ?>>
                            <?php if ($currentPhoto !== ''): ?>
                                <label class="product-photo-remove">
                                    <input type="checkbox" name="remove_photo" value="1" data-umkmreg-photo-remove>
                                    <span>Hapus foto saat ini</span>
                                </label>
                            <?php endif; ?>
                            <?= $fieldError('photo') ?>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="umkmreg-evidence">Bukti Pendukung Keberadaan Usaha (opsional)</label>
                        <input type="file" id="umkmreg-evidence" name="evidence" class="form-control"
                               accept="image/jpeg,image/png,image/webp,application/pdf" <?= $invalid('evidence') ?>>
                        <p class="form-hint">Contoh: foto tempat usaha, surat keterangan, atau dokumen izin. Format JPG, PNG, WEBP, atau PDF.</p>
                        <?php if ($currentEvidence !== ''): ?>
                            <p class="form-hint">
                                <i data-lucide="paperclip" aria-hidden="true"></i>
                                Bukti pendukung sudah tersimpan. Unggah berkas baru untuk menggantinya.
                            </p>
                        <?php endif; ?>
                        <?= $fieldError('evidence') ?>
                    </div>
                </div>
            </div>
        </section>

        <section class="card profile-card">
            <div class="profile-card-body">
                <div class="form-stack">
                    <label class="umkmreg-agreement">
                        <input type="checkbox" name="agreement" value="1" <?= $value('agreement') === '1' ? 'checked' : '' ?> <?= $invalid('agreement') ?>>
                        <span>Saya menyatakan data usaha ini benar dan setuju dengan ketentuan pendaftaran UMKM NGUMPULCILEGON. Saya memahami pengajuan akan dimoderasi admin sebelum tampil publik.</span>
                    </label>
                    <?= $fieldError('agreement') ?>

                    <div class="product-form-actions">
                        <?php if ($isApprovedProfile): ?>
                            <button type="submit" name="action" value="submit" class="btn btn-primary btn-md">
                                <i data-lucide="send" class="btn-icon-left" aria-hidden="true"></i>
                                <span class="btn-label">Kirim Perubahan untuk Moderasi</span>
                            </button>
                        <?php elseif (!$isEdit): ?>
                            <button type="submit" name="action" value="submit" class="btn btn-primary btn-md">
                                <i data-lucide="send" class="btn-icon-left" aria-hidden="true"></i>
                                <span class="btn-label">Kirim Pengajuan</span>
                            </button>
                            <button type="submit" name="action" value="draft" class="btn btn-secondary btn-md">
                                <i data-lucide="save" class="btn-icon-left" aria-hidden="true"></i>
                                <span class="btn-label">Simpan Draft</span>
                            </button>
                        <?php else: ?>
                            <button type="submit" name="action" value="submit" class="btn btn-primary btn-md">
                                <i data-lucide="send" class="btn-icon-left" aria-hidden="true"></i>
                                <span class="btn-label"><?= $status === 'draft' ? 'Kirim Pengajuan' : 'Kirim Ulang Pengajuan' ?></span>
                            </button>
                            <button type="submit" name="action" value="draft" class="btn btn-secondary btn-md">
                                <i data-lucide="save" class="btn-icon-left" aria-hidden="true"></i>
                                <span class="btn-label"><?= $status === 'draft' ? 'Simpan Draft' : 'Simpan Perubahan' ?></span>
                            </button>
                        <?php endif; ?>
                        <a href="<?= e($cancelUrl) ?>" class="btn btn-ghost btn-md">
                            <span class="btn-label">Batal</span>
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </form>
</div>

<script type="application/json" id="umkm-registration-map-config"><?= $mapConfigJson !== false ? $mapConfigJson : '{}' ?></script>
