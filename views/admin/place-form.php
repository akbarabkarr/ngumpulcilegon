<?php
/**
 * Formulir tambah/edit tempat.
 *
 * Variabel: $place, $values, $errors, $districts, $villages.
 */
$place = is_array($place ?? null) ? $place : null;
$values = is_array($values ?? null) ? $values : [];
$errors = is_array($errors ?? null) ? $errors : [];
$districts = is_array($districts ?? null) ? $districts : [];
$villages = is_array($villages ?? null) ? $villages : [];
$isEdit = $place !== null;
$placeId = $isEdit ? (int) $place['id'] : 0;
$action = $isEdit ? url('/admin/tempat/' . $placeId) : url('/admin/tempat');
?>

<div class="admin-page-head">
    <div>
        <h1><?= $isEdit ? 'Edit Tempat' : 'Tambah Tempat' ?></h1>
        <p>Tempat harus berada di wilayah Kota Cilegon dan kecamatan serta kelurahannya harus sesuai dengan koordinat.</p>
    </div>
    <div class="admin-head-actions">
        <a class="btn btn-secondary btn-md" href="<?= e(url('/admin/tempat')) ?>">
            <i data-lucide="arrow-left" aria-hidden="true"></i>
            <span class="btn-label">Kembali</span>
        </a>
    </div>
</div>

<section class="admin-panel admin-form-panel">
    <div class="admin-panel-head">
        <div>
            <h2><?= $isEdit ? 'Formulir Edit Tempat' : 'Formulir Tempat Baru' ?></h2>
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

        <form method="POST" action="<?= e($action) ?>" class="admin-form-grid">
            <?= csrf_field() ?>
            <div class="admin-field is-full">
                <label for="place-name">Nama tempat</label>
                <input class="admin-input<?= isset($errors['name']) ? ' has-error' : '' ?>" id="place-name" type="text" name="name" value="<?= e((string) ($values['name'] ?? '')) ?>" maxlength="150" required placeholder="Contoh: Alun-Alun Kota Cilegon">
                <?php if (isset($errors['name'])): ?><span class="admin-field-error"><?= e((string) $errors['name']) ?></span><?php endif; ?>
            </div>
            <div class="admin-field is-full">
                <label for="place-address">Alamat lengkap</label>
                <textarea class="admin-input<?= isset($errors['address']) ? ' has-error' : '' ?>" id="place-address" name="address" maxlength="255" required placeholder="Nama jalan, kelurahan, patokan lokasi"><?= e((string) ($values['address'] ?? '')) ?></textarea>
                <?php if (isset($errors['address'])): ?><span class="admin-field-error"><?= e((string) $errors['address']) ?></span><?php endif; ?>
            </div>
            <div class="admin-field is-full">
                <label for="place-district">Kecamatan</label>
                <select class="admin-input<?= isset($errors['district_id']) ? ' has-error' : '' ?>" id="place-district" name="district_id" required>
                    <option value="">Pilih kecamatan</option>
                    <?php foreach ($districts as $district): ?>
                        <option value="<?= (int) $district['id'] ?>" <?= (string) ($values['district_id'] ?? '') === (string) $district['id'] ? 'selected' : '' ?>>
                            <?= e((string) $district['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['district_id'])): ?><span class="admin-field-error"><?= e((string) $errors['district_id']) ?></span><?php endif; ?>
            </div>
            <div class="admin-field is-full">
                <label for="place-village">Kelurahan</label>
                <?php if ($villages !== []): ?>
                    <select class="admin-input<?= isset($errors['village_id']) ? ' has-error' : '' ?>" id="place-village" name="village_id" required>
                        <option value="">Pilih kelurahan</option>
                        <?php foreach ($villages as $village): ?>
                            <?php $villageId = (string) ($village['id'] ?? ''); ?>
                            <option value="<?= e($villageId) ?>" <?= (string) ($values['village_id'] ?? '') === $villageId ? 'selected' : '' ?>>
                                <?= e((string) ($village['name'] ?? '')) ?> (Kec. <?= e((string) ($village['district_name'] ?? '')) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php else: ?>
                    <select class="admin-input" id="place-village" name="village_id" disabled>
                        <option value="">Data kelurahan belum tersedia</option>
                    </select>
                    <span class="admin-field-hint">Pilih kecamatan dan koordinat; kelurahan akan ditentukan otomatis setelah data batas kelurahan tersedia.</span>
                <?php endif; ?>
                <?php if (isset($errors['village_id'])): ?><span class="admin-field-error"><?= e((string) $errors['village_id']) ?></span><?php endif; ?>
            </div>
            <div class="admin-field">
                <label for="place-latitude">Latitude</label>
                <input class="admin-input<?= isset($errors['latitude']) ? ' has-error' : '' ?>" id="place-latitude" type="text" inputmode="decimal" name="latitude" value="<?= e((string) ($values['latitude'] ?? '')) ?>" required placeholder="-6.0027000">
                <?php if (isset($errors['latitude'])): ?><span class="admin-field-error"><?= e((string) $errors['latitude']) ?></span><?php endif; ?>
            </div>
            <div class="admin-field">
                <label for="place-longitude">Longitude</label>
                <input class="admin-input<?= isset($errors['longitude']) ? ' has-error' : '' ?>" id="place-longitude" type="text" inputmode="decimal" name="longitude" value="<?= e((string) ($values['longitude'] ?? '')) ?>" required placeholder="106.0531000">
                <?php if (isset($errors['longitude'])): ?><span class="admin-field-error"><?= e((string) $errors['longitude']) ?></span><?php endif; ?>
            </div>
            <div class="admin-field is-full">
                <?php if (isset($errors['location'])): ?><span class="admin-field-error"><?= e((string) $errors['location']) ?></span><?php endif; ?>
                <span class="admin-field-hint">Koordinat wajib berada di dalam batas Kota Cilegon dan cocok dengan kecamatan serta kelurahan yang dipilih. Anda dapat menyalin koordinat dari Google Maps.</span>
            </div>
            <div class="admin-field">
                <label for="place-status">Status</label>
                <select class="admin-input<?= isset($errors['status']) ? ' has-error' : '' ?>" id="place-status" name="status">
                    <option value="active" <?= (string) ($values['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Aktif</option>
                    <option value="inactive" <?= (string) ($values['status'] ?? 'active') === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
                </select>
                <?php if (isset($errors['status'])): ?><span class="admin-field-error"><?= e((string) $errors['status']) ?></span><?php endif; ?>
            </div>
            <div class="admin-form-actions is-full">
                <button type="submit" class="btn btn-primary btn-md">
                    <i data-lucide="save" aria-hidden="true"></i>
                    <span class="btn-label"><?= $isEdit ? 'Simpan Perubahan' : 'Tambah Tempat' ?></span>
                </button>
                <a class="btn btn-secondary btn-md" href="<?= e(url('/admin/tempat')) ?>">Batal</a>
            </div>
        </form>
    </div>
</section>
