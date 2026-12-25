<?php
/**
 * Formulir pembuatan komunitas baru.
 *
 * Variabel: $categories, $districts, $socialPlatforms, $errors
 */
$categories = is_array($categories ?? null) ? $categories : [];
$districts = is_array($districts ?? null) ? $districts : [];
$socialPlatforms = is_array($socialPlatforms ?? null) ? $socialPlatforms : [];
$errors = is_array($errors ?? null) ? $errors : [];

$fieldError = static function (string $field) use ($errors): string {
    if (!isset($errors[$field])) {
        return '';
    }

    return '<p class="form-error" id="cm-' . e($field) . '-error">' . e((string) $errors[$field]) . '</p>';
};
$invalid = static function (string $field) use ($errors): string {
    return isset($errors[$field]) ? ' aria-invalid="true" aria-describedby="cm-' . e($field) . '-error"' : '';
};

$oldName = (string) old('name', '');
$oldCategory = (string) old('category_id', '');
$oldDistrict = (string) old('district_id', '');
$oldShort = (string) old('short_description', '');
$oldDescription = (string) old('description', '');
$oldFounded = (string) old('founded_year', '');
$oldLocation = (string) old('activity_location', '');
$oldContact = (string) old('contact', '');
$oldMembership = (string) old('membership_info', '');
$oldSocial = old('social', []);
$oldSocial = is_array($oldSocial) ? $oldSocial : [];
$maxUploadMb = 2;
?>

<div class="page-shell cm-shell cm-form-shell">
    <div class="cm-detail-topbar">
        <a href="<?= e(url('/komunitas')) ?>" class="cm-detail-back">
            <i data-lucide="arrow-left" aria-hidden="true"></i>
            <span>Direktori Komunitas</span>
        </a>
    </div>

    <div class="cm-form-head">
        <span class="eyebrow">Daftar Komunitas</span>
        <h1>Buat Komunitas Baru</h1>
        <p>Lengkapi identitas komunitas wargamu di Kota Cilegon. Setelah tersimpan, Anda menjadi pengelola utama dan dapat mengelola anggota, pengumuman, event, serta pengajuan verifikasi.</p>
    </div>

    <?php if ($errors !== []): ?>
        <div class="alert alert-danger" role="alert">
            <i data-lucide="circle-alert" aria-hidden="true"></i>
            <div>
                <p class="alert-title">Periksa kembali data komunitas</p>
                <p>Beberapa kolom belum valid. Perbaiki bagian yang ditandai lalu simpan ulang.</p>
            </div>
        </div>
    <?php endif; ?>

    <form method="POST"
          action="<?= e(url('/komunitas')) ?>"
          enctype="multipart/form-data"
          class="cm-form-layout"
          data-loading-form>
        <?= csrf_field() ?>

        <div class="cm-form-main">
            <section class="card profile-card cm-panel">
                <div class="profile-card-head">
                    <span class="profile-card-icon" aria-hidden="true"><i data-lucide="info"></i></span>
                    <div>
                        <h2 class="profile-card-title">Identitas Komunitas</h2>
                        <p class="profile-card-subtitle">Informasi utama yang tampil di direktori.</p>
                    </div>
                </div>
                <div class="profile-card-body">
                    <div class="form-stack">
                        <div class="form-group">
                            <label class="form-label" for="cm-name">
                                <span>Nama Komunitas <span class="form-required" aria-hidden="true">*</span></span>
                            </label>
                            <input type="text"
                                   id="cm-name"
                                   name="name"
                                   class="form-control"
                                   value="<?= e($oldName) ?>"
                                   required
                                   minlength="3"
                                   maxlength="150"
                                   placeholder="Contoh: Cilegon Runners"
                                   <?= $invalid('name') ?>>
                            <?= $fieldError('name') ?>
                        </div>

                        <div class="cm-form-row">
                            <div class="form-group">
                                <label class="form-label" for="cm-category">
                                    <span>Kategori <span class="form-required" aria-hidden="true">*</span></span>
                                </label>
                                <select id="cm-category" name="category_id" class="form-control" required <?= $invalid('category_id') ?>>
                                    <option value="">Pilih kategori</option>
                                    <?php foreach ($categories as $category): ?>
                                        <?php $categoryId = (string) ($category['id'] ?? ''); ?>
                                        <option value="<?= e($categoryId) ?>" <?= $oldCategory === $categoryId ? 'selected' : '' ?>>
                                            <?= e((string) ($category['name'] ?? 'Kategori')) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?= $fieldError('category_id') ?>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="cm-district">
                                    <span>Kecamatan <span class="form-required" aria-hidden="true">*</span></span>
                                </label>
                                <select id="cm-district" name="district_id" class="form-control" required <?= $invalid('district_id') ?>>
                                    <option value="">Pilih kecamatan</option>
                                    <?php foreach ($districts as $district): ?>
                                        <?php $districtId = (string) ($district['id'] ?? ''); ?>
                                        <option value="<?= e($districtId) ?>" <?= $oldDistrict === $districtId ? 'selected' : '' ?>>
                                            <?= e((string) ($district['name'] ?? 'Kecamatan')) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?= $fieldError('district_id') ?>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="cm-short">
                                <span>Deskripsi Singkat <span class="form-required" aria-hidden="true">*</span></span>
                                <span class="form-counter" id="cm-short-counter" aria-live="polite"></span>
                            </label>
                            <textarea id="cm-short"
                                      name="short_description"
                                      class="form-control"
                                      rows="2"
                                      required
                                      minlength="10"
                                      maxlength="255"
                                      data-char-counter="cm-short-counter"
                                      placeholder="Satu atau dua kalimat tentang fokus komunitas..."
                                      <?= $invalid('short_description') ?>><?= e($oldShort) ?></textarea>
                            <p class="form-hint">Tampil pada kartu direktori. 10 sampai 255 karakter.</p>
                            <?= $fieldError('short_description') ?>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="cm-description">
                                <span>Deskripsi Lengkap <span class="form-required" aria-hidden="true">*</span></span>
                                <span class="form-counter" id="cm-description-counter" aria-live="polite"></span>
                            </label>
                            <textarea id="cm-description"
                                      name="description"
                                      class="form-control"
                                      rows="6"
                                      required
                                      minlength="20"
                                      maxlength="5000"
                                      data-char-counter="cm-description-counter"
                                      placeholder="Ceritakan latar belakang, tujuan, dan kegiatan rutin komunitas..."
                                      <?= $invalid('description') ?>><?= e($oldDescription) ?></textarea>
                            <p class="form-hint">Tampil di bagian Tentang Komunitas. 20 sampai 5000 karakter.</p>
                            <?= $fieldError('description') ?>
                        </div>

                        <div class="cm-form-row">
                            <div class="form-group">
                                <label class="form-label" for="cm-founded">Tahun Berdiri</label>
                                <input type="number"
                                       id="cm-founded"
                                       name="founded_year"
                                       class="form-control"
                                       value="<?= e($oldFounded) ?>"
                                       min="1900"
                                       max="<?= (int) gmdate('Y') + 1 ?>"
                                       placeholder="Contoh: 2018"
                                       <?= $invalid('founded_year') ?>>
                                <?= $fieldError('founded_year') ?>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="cm-location">Lokasi Kegiatan</label>
                                <input type="text"
                                       id="cm-location"
                                       name="activity_location"
                                       class="form-control"
                                       value="<?= e($oldLocation) ?>"
                                       maxlength="255"
                                       placeholder="Contoh: Alun-alun Cilegon & Lapangan Krakatau"
                                       <?= $invalid('activity_location') ?>>
                                <?= $fieldError('activity_location') ?>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="card profile-card cm-panel">
                <div class="profile-card-head">
                    <span class="profile-card-icon" aria-hidden="true"><i data-lucide="contact-round"></i></span>
                    <div>
                        <h2 class="profile-card-title">Kontak &amp; Media Sosial</h2>
                        <p class="profile-card-subtitle">Cara warga menghubungi dan mengikuti kabar komunitas.</p>
                    </div>
                </div>
                <div class="profile-card-body">
                    <div class="form-stack">
                        <div class="form-group">
                            <label class="form-label" for="cm-contact">
                                <span>Kontak Komunitas <span class="form-required" aria-hidden="true">*</span></span>
                            </label>
                            <input type="text"
                                   id="cm-contact"
                                   name="contact"
                                   class="form-control"
                                   value="<?= e($oldContact) ?>"
                                   required
                                   minlength="5"
                                   maxlength="150"
                                   placeholder="Contoh: WhatsApp 0812xxxx atau email komunitas"
                                   <?= $invalid('contact') ?>>
                            <p class="form-hint">Ditampilkan publik di halaman detail komunitas.</p>
                            <?= $fieldError('contact') ?>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="cm-membership">
                                <span>Informasi Keanggotaan</span>
                                <span class="form-counter" id="cm-membership-counter" aria-live="polite"></span>
                            </label>
                            <textarea id="cm-membership"
                                      name="membership_info"
                                      class="form-control"
                                      rows="4"
                                      maxlength="2000"
                                      data-char-counter="cm-membership-counter"
                                      placeholder="Syarat, iuran, atau alur bergabung menjadi anggota..."
                                      <?= $invalid('membership_info') ?>><?= e($oldMembership) ?></textarea>
                            <p class="form-hint">Opsional. Jika kosong, halaman detail menampilkan informasi standar pengajuan bergabung.</p>
                            <?= $fieldError('membership_info') ?>
                        </div>

                        <div class="cm-social-form-grid">
                            <?php foreach ($socialPlatforms as $platform => $meta): ?>
                                <?php
                                $platformKey = (string) $platform;
                                $socialValue = isset($oldSocial[$platformKey]) && is_scalar($oldSocial[$platformKey]) ? (string) $oldSocial[$platformKey] : '';
                                $socialLabel = (string) ($meta['label'] ?? ucfirst($platformKey));
                                $socialIcon = preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($meta['icon'] ?? 'link'))) ?: 'link';
                                $socialPlaceholder = (string) ($meta['placeholder'] ?? '');
                                ?>
                                <div class="form-group">
                                    <label class="form-label" for="cm-social-<?= e($platformKey) ?>">
                                        <span><?= e($socialLabel) ?></span>
                                    </label>
                                    <div class="cm-social-input">
                                        <i data-lucide="<?= e($socialIcon) ?>" aria-hidden="true"></i>
                                        <input type="text"
                                               id="cm-social-<?= e($platformKey) ?>"
                                               name="social[<?= e($platformKey) ?>]"
                                               class="form-control"
                                               value="<?= e($socialValue) ?>"
                                               maxlength="255"
                                               placeholder="<?= e($socialPlaceholder) ?>"
                                               <?= $invalid('social_' . $platformKey) ?>>
                                    </div>
                                    <?= $fieldError('social_' . $platformKey) ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <aside class="cm-form-side">
            <section class="card profile-card cm-panel">
                <div class="profile-card-head">
                    <span class="profile-card-icon" aria-hidden="true"><i data-lucide="image-up"></i></span>
                    <div>
                        <h2 class="profile-card-title">Logo &amp; Sampul</h2>
                        <p class="profile-card-subtitle">Opsional. Bisa ditambahkan nanti.</p>
                    </div>
                </div>
                <div class="profile-card-body">
                    <div class="form-stack">
                        <div class="form-group">
                            <label class="form-label" for="cm-logo">Logo Komunitas</label>
                            <input type="file"
                                   id="cm-logo"
                                   name="logo"
                                   class="form-control form-file"
                                   accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                   <?= $invalid('logo') ?>>
                            <p class="form-hint">JPG, PNG, atau WEBP. Maksimal <?= $maxUploadMb ?> MB.</p>
                            <?= $fieldError('logo') ?>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="cm-cover">Gambar Sampul</label>
                            <input type="file"
                                   id="cm-cover"
                                   name="cover"
                                   class="form-control form-file"
                                   accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                   <?= $invalid('cover') ?>>
                            <p class="form-hint">JPG, PNG, atau WEBP. Maksimal <?= $maxUploadMb ?> MB.</p>
                            <?= $fieldError('cover') ?>
                        </div>
                    </div>
                </div>
            </section>

            <section class="card profile-card cm-panel cm-submit-card">
                <div class="profile-card-body">
                    <p class="cm-muted-note">Komunitas langsung aktif di direktori setelah disimpan. Badge terverifikasi hanya tampil setelah pengajuan verifikasi disetujui admin.</p>
                    <div class="cm-action-stack">
                        <button type="submit" class="btn btn-primary btn-md btn-block">
                            <i data-lucide="save" aria-hidden="true"></i>
                            <span class="btn-label">Simpan &amp; Mulai Kelola</span>
                        </button>
                        <a href="<?= e(url('/komunitas')) ?>" class="btn btn-secondary btn-md btn-block">
                            <span class="btn-label">Batal</span>
                        </a>
                    </div>
                </div>
            </section>
        </aside>
    </form>
</div>
