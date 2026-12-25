<?php
/**
 * Formulir Buat / Edit Event.
 *
 * Variabel: $event, $isEdit, $values, $contacts, $contactTypes, $errors, $moderationLog, $oldRemovePoster,
 *           $categories, $districts, $villages, $mapConfig, $eventStatusMeta, $user
 */
use App\Services\ContentModerationService;
use App\Services\EventContactService;

$values = is_array($values ?? null) ? $values : [];
$errors = is_array($errors ?? null) ? $errors : [];
$categories = is_array($categories ?? null) ? $categories : [];
$districts = is_array($districts ?? null) ? $districts : [];
$villages = is_array($villages ?? null) ? $villages : [];
$checkinMethodMeta = is_array($checkinMethodMeta ?? null) ? $checkinMethodMeta : [];
$contactRows = is_array($contacts ?? null) ? array_values($contacts) : [];
$contactTypes = is_array($contactTypes ?? null) && $contactTypes !== [] ? $contactTypes : EventContactService::types();
$event = is_array($event ?? null) ? $event : null;
$isEdit = !empty($isEdit) && $event !== null;
$mapConfigJson = json_encode(
    is_array($mapConfig ?? null) ? $mapConfig : [],
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT,
);
$value = static fn (string $key, string $default = ''): string => (string) ($values[$key] ?? $default);
$invalid = static fn (string $key): string => isset($errors[$key]) ? ' aria-invalid="true"' : '';
$error = static function (string $key) use ($errors): string {
    return isset($errors[$key]) ? '<p class="form-error">' . e((string) $errors[$key]) . '</p>' : '';
};
$renderContactRow = static function (string $index, string $type, string $value) use ($contactTypes, $errors): string {
    $selectedType = array_key_exists($type, $contactTypes) ? $type : 'email';
    $typeErrorKey = 'contacts_' . $index . '_type';
    $valueErrorKey = 'contacts_' . $index . '_value';
    $typeError = isset($errors[$typeErrorKey]) ? (string) $errors[$typeErrorKey] : '';
    $valueError = isset($errors[$valueErrorKey]) ? (string) $errors[$valueErrorKey] : '';
    $placeholder = (string) ($contactTypes[$selectedType]['placeholder'] ?? '');

    ob_start();
    ?>
    <div class="event-contact-row" data-contact-row>
        <div class="form-group event-contact-type">
            <label class="event-field-sublabel" for="event-contact-type-<?= e($index) ?>">Jenis Kontak</label>
            <select id="event-contact-type-<?= e($index) ?>"
                    name="contacts[<?= e($index) ?>][type]"
                    class="form-control"
                    data-contact-type
                    <?= $typeError !== '' ? 'aria-invalid="true" aria-describedby="event-contact-type-error-' . e($index) . '"' : '' ?>>
                <?php foreach ($contactTypes as $typeKey => $typeMeta): ?>
                    <option value="<?= e((string) $typeKey) ?>"
                            data-placeholder="<?= e((string) ($typeMeta['placeholder'] ?? '')) ?>"
                            <?= $selectedType === (string) $typeKey ? 'selected' : '' ?>>
                        <?= e((string) ($typeMeta['label'] ?? $typeKey)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if ($typeError !== ''): ?>
                <p class="form-error" id="event-contact-type-error-<?= e($index) ?>"><?= e($typeError) ?></p>
            <?php endif; ?>
        </div>
        <div class="form-group event-contact-field-value">
            <label class="event-field-sublabel" for="event-contact-value-<?= e($index) ?>">Nilai Kontak</label>
            <input type="text"
                   id="event-contact-value-<?= e($index) ?>"
                   name="contacts[<?= e($index) ?>][value]"
                   class="form-control"
                   value="<?= e($value) ?>"
                   maxlength="255"
                   autocomplete="off"
                   placeholder="<?= e($placeholder) ?>"
                   data-contact-value
                   <?= $valueError !== '' ? 'aria-invalid="true" aria-describedby="event-contact-value-error-' . e($index) . '"' : '' ?>>
            <?php if ($valueError !== ''): ?>
                <p class="form-error" id="event-contact-value-error-<?= e($index) ?>"><?= e($valueError) ?></p>
            <?php endif; ?>
        </div>
        <button type="button" class="event-contact-remove" data-contact-remove aria-label="Hapus kontak">
            <i data-lucide="trash-2" aria-hidden="true"></i>
        </button>
    </div>
    <?php
    return (string) ob_get_clean();
};
$communityContext = is_array($communityContext ?? null) ? $communityContext : null;
$currentStatus = $isEdit ? (string) ($event['event_status'] ?? 'draft') : 'draft';
$statusMeta = is_array($eventStatusMeta ?? null) ? $eventStatusMeta : [];
$currentPoster = $isEdit && !empty($event['poster']) && empty($oldRemovePoster)
    ? url(ltrim((string) $event['poster'], '/'))
    : '';
$currentPosterName = $currentPoster !== '' ? basename((string) ($event['poster'] ?? '')) : '';
$isApproved = $currentStatus === 'approved';
$moderationLog = is_array($moderationLog ?? null) ? $moderationLog : null;
$moderationLabels = ContentModerationService::fieldLabels();
$moderationFieldLabels = [];

if (isset($errors['moderation'])) {
    foreach (array_keys($errors) as $errorKey) {
        if (isset($moderationLabels[(string) $errorKey])) {
            $moderationFieldLabels[] = $moderationLabels[(string) $errorKey];
        }
    }
}

$latestRejectedFields = [];

if ($isEdit && $currentStatus === 'rejected' && $moderationLog !== null) {
    $decodedFields = json_decode((string) ($moderationLog['matched_fields'] ?? ''), true);

    if (is_array($decodedFields)) {
        foreach (array_keys($decodedFields) as $fieldKey) {
            if (isset($moderationLabels[(string) $fieldKey])) {
                $latestRejectedFields[] = $moderationLabels[(string) $fieldKey];
            }
        }
    }
}

$submitLabel = $isEdit
    ? ($isApproved ? 'Simpan & Periksa Ulang' : 'Simpan & Terbitkan')
    : 'Terbitkan Event';

$splitDateTime = static function (string $combined): array {
    $combined = trim($combined);

    if (preg_match('/^(\d{4}-\d{2}-\d{2})[T ](\d{2}):(\d{2})/', $combined, $matches) === 1) {
        return ['date' => $matches[1], 'time' => $matches[2] . ':' . $matches[3]];
    }

    if (preg_match('/^(\d{4}-\d{2}-\d{2})$/', $combined, $matches) === 1) {
        return ['date' => $matches[1], 'time' => ''];
    }

    return ['date' => '', 'time' => ''];
};
$scheduleParts = static function (string $prefix, string $target) use ($values, $splitDateTime): array {
    $parts = $splitDateTime((string) ($values[$target] ?? ''));

    if (array_key_exists($prefix . '_date', $values)) {
        $parts['date'] = (string) $values[$prefix . '_date'];
    }

    if (array_key_exists($prefix . '_time', $values)) {
        $parts['time'] = (string) $values[$prefix . '_time'];
    }

    return $parts;
};
$startSchedule = $scheduleParts('start', 'start_at');
$endSchedule = $scheduleParts('end', 'end_at');
$deadlineSchedule = $scheduleParts('deadline', 'registration_deadline');
$scheduleFields = [
    [
        'id' => 'event-start',
        'prefix' => 'start',
        'label' => 'Tanggal & Waktu Mulai',
        'picker_label' => 'waktu mulai',
        'error' => 'start_at',
        'parts' => $startSchedule,
    ],
    [
        'id' => 'event-end',
        'prefix' => 'end',
        'label' => 'Tanggal & Waktu Selesai',
        'picker_label' => 'waktu selesai',
        'error' => 'end_at',
        'parts' => $endSchedule,
    ],
];
?>
<div class="page-shell is-narrow event-form-shell">
    <div class="page-heading">
        <div class="page-heading-copy">
            <h1><?= $isEdit ? 'Edit Event' : ($communityContext !== null ? 'Buat Event Komunitas' : 'Buat Event') ?></h1>
        </div>
    </div>

    <?php if (!$isEdit && $communityContext !== null): ?>
        <div class="alert alert-info event-form-alert" role="status">
            <i data-lucide="users-round" aria-hidden="true"></i>
            <div>
                <p class="alert-title">Event untuk komunitas <?= e((string) $communityContext['name']) ?></p>
                <p>Event ini dibuat lewat sistem event yang sama dan akan tampil di halaman Event Komunitas. Setelah terbit, event otomatis tercatat sebagai kegiatan komunitas.</p>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($errors !== []): ?>
        <div class="alert alert-danger event-form-alert alert-with-badi" role="alert">
            <span class="alert-badi" aria-hidden="true">
                <?= render_component('badi', ['variant' => 'warning', 'decorative' => true]) ?>
            </span>
            <div>
                <?php if (isset($errors['moderation'])): ?>
                    <p class="alert-title">Event belum dapat diterbitkan</p>
                    <p><?= e((string) $errors['moderation']) ?></p>
                    <?php if ($moderationFieldLabels !== []): ?>
                        <p>Bagian yang perlu diperbaiki: <?= e(implode(', ', $moderationFieldLabels)) ?>.</p>
                    <?php endif; ?>
                    <?php if (isset($errors['organizer_name'])): ?>
                        <p><?= e((string) $errors['organizer_name']) ?> <a href="<?= e(url('/profil')) ?>">Perbarui profil</a>.</p>
                    <?php endif; ?>
                    <?php if (isset($errors['organization_name'])): ?>
                        <p><?= e((string) $errors['organization_name']) ?> <a href="<?= e(url('/penyelenggara')) ?>">Perbarui profil penyelenggara</a>.</p>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="alert-title">Periksa kembali isian formulir</p>
                    <p>Masih ada data yang belum benar. Perbaiki isian yang ditandai di bawah ini.</p>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($isEdit && $isApproved): ?>
        <div class="alert alert-info event-form-alert" role="status">
            <i data-lucide="info" aria-hidden="true"></i>
            <div>
                <p class="alert-title">Event sudah terbit</p>
                <p>Jika Anda menyimpan perubahan, sistem akan memeriksa ulang konten secara otomatis. Event tetap terbit bila lolos, atau ditolak bila ditemukan konten terlarang.</p>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($isEdit && $currentStatus === 'rejected' && (!empty($event['rejection_reason']) || $latestRejectedFields !== [])): ?>
        <div class="alert alert-danger event-form-alert alert-with-badi" role="status">
            <span class="alert-badi" aria-hidden="true">
                <?= render_component('badi', ['variant' => 'warning', 'decorative' => true]) ?>
            </span>
            <div>
                <p class="alert-title">Event belum dapat diterbitkan</p>
                <p><?= e((string) (!empty($event['rejection_reason']) ? $event['rejection_reason'] : ContentModerationService::REJECTION_MESSAGE)) ?></p>
                <?php if ($latestRejectedFields !== []): ?>
                    <p>Bagian yang perlu diperbaiki: <?= e(implode(', ', $latestRejectedFields)) ?>.</p>
                <?php endif; ?>
                <p>Perbaiki isian lalu kirim ulang. Sistem akan memeriksa konten lagi secara otomatis.</p>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($isEdit && $currentStatus === 'pending' && !empty($event['revision_note'])): ?>
        <div class="alert alert-warning event-form-alert alert-with-badi" role="status">
            <span class="alert-badi" aria-hidden="true">
                <?= render_component('badi', ['variant' => 'warning', 'decorative' => true]) ?>
            </span>
            <div>
                <p class="alert-title">Admin meminta perbaikan event</p>
                <p>Catatan: <?= e((string) $event['revision_note']) ?>. Perbaiki isian lalu simpan untuk mengajukan ulang.</p>
            </div>
        </div>
    <?php endif; ?>

    <form method="POST"
          action="<?= e($isEdit ? url('/event/' . rawurlencode((string) $event['slug'])) : url('/event')) ?>"
          enctype="multipart/form-data"
          class="event-form"
          data-loading-form
          novalidate>
        <?= csrf_field() ?>
        <?php if ($isEdit): ?>
            <?= method_field('PATCH') ?>
        <?php elseif ($communityContext !== null): ?>
            <input type="hidden" name="community_id" value="<?= (int) $communityContext['id'] ?>">
        <?php endif; ?>

        <section class="card event-form-card" aria-labelledby="event-form-main-title">
            <div class="profile-card-head">
                <span class="profile-card-icon" aria-hidden="true">
                    <i data-lucide="calendar-plus"></i>
                </span>
                <div>
                    <h2 id="event-form-main-title" class="profile-card-title">Informasi Utama</h2>
                    <p class="profile-card-subtitle">Nama, kategori, deskripsi, dan poster event.</p>
                </div>
            </div>
            <div class="profile-card-body">
                <div class="form-stack">
                    <div class="form-group">
                        <label class="form-label" for="event-title">
                            <span>Nama Event <span class="form-required" aria-hidden="true">*</span></span>
                        </label>
                        <input type="text"
                               id="event-title"
                               name="title"
                               class="form-control"
                               value="<?= e($value('title')) ?>"
                               required
                               maxlength="180"
                               placeholder="Contoh: Senam Pagi Warga Cilegon"
                               <?= $invalid('title') ?>>
                        <?= $error('title') ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="event-category">
                            <span>Kategori <span class="form-required" aria-hidden="true">*</span></span>
                        </label>
                        <select id="event-category"
                                name="category_id"
                                class="form-control"
                                required
                                <?= $invalid('category_id') ?>>
                            <option value="">Pilih kategori</option>
                            <?php foreach ($categories as $category): ?>
                                <?php $categoryId = (string) ($category['id'] ?? ''); ?>
                                <option value="<?= e($categoryId) ?>" <?= $value('category_id') === $categoryId ? 'selected' : '' ?>>
                                    <?= e((string) ($category['name'] ?? '')) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?= $error('category_id') ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="event-description">
                            <span>Deskripsi Event <span class="form-required" aria-hidden="true">*</span></span>
                        </label>
                        <textarea id="event-description"
                                  name="description"
                                  class="form-control"
                                  rows="6"
                                  required
                                  maxlength="5000"
                                  placeholder="Jelaskan kegiatan, agenda, dan hal yang perlu diketahui peserta..."
                                  <?= $invalid('description') ?>><?= e($value('description')) ?></textarea>
                        <?= $error('description') ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="event-poster">
                            <span>Poster Event <span class="event-form-optional">(opsional)</span></span>
                        </label>
                        <?php
                        $posterMaxBytes = (int) config('app.security.uploads.max_size', 2097152);
                        $posterMaxMb = rtrim(rtrim(number_format(max(1, $posterMaxBytes / 1048576), 2, ',', ''), '0'), ',');
                        ?>
                        <div class="event-poster-field"
                             data-poster-field
                             data-current-poster="<?= e($currentPoster) ?>"
                             data-current-name="<?= e($currentPosterName) ?>">
                            <input type="file"
                                   id="event-poster"
                                   name="poster"
                                   class="event-poster-file"
                                   accept="image/jpeg,image/png,image/webp"
                                   data-poster-input
                                   data-max-size="<?= $posterMaxBytes ?>"
                                   <?= $invalid('poster') ?>>

                            <label for="event-poster" class="event-poster-dropzone" data-poster-dropzone>
                                <span class="event-poster-dropzone-icon" aria-hidden="true">
                                    <i data-lucide="image-up"></i>
                                </span>
                                <span class="event-poster-dropzone-copy">
                                    <strong>Unggah poster event kamu</strong>
                                    <span>Klik atau seret file gambar ke area ini.</span>
                                </span>
                                <span class="event-poster-dropzone-meta">JPG, PNG, atau WEBP · Maks. <?= e($posterMaxMb) ?> MB</span>
                            </label>

                            <div class="event-poster-preview" data-poster-preview <?= $currentPoster === '' ? 'hidden' : '' ?>>
                                <div class="event-poster-preview-media">
                                    <img src="<?= $currentPoster !== '' ? e($currentPoster) : '' ?>" alt="Pratinjau poster event" data-poster-preview-img>
                                </div>
                                <div class="event-poster-preview-info">
                                    <p class="event-poster-preview-title">Poster siap digunakan</p>
                                    <p class="event-poster-name" data-poster-name><?= $currentPosterName !== '' ? 'Poster saat ini: ' . e($currentPosterName) : '' ?></p>
                                    <div class="event-poster-preview-actions">
                                        <button type="button" class="btn btn-secondary btn-sm" data-poster-change>
                                            <i data-lucide="refresh-cw" aria-hidden="true"></i>
                                            <span class="btn-label">Ganti Poster</span>
                                        </button>
                                        <button type="button" class="btn btn-secondary btn-sm" data-poster-delete>
                                            <i data-lucide="trash-2" aria-hidden="true"></i>
                                            <span class="btn-label">Hapus Poster</span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <input type="checkbox"
                                   name="remove_poster"
                                   value="1"
                                   class="sr-only"
                                   data-poster-remove
                                   <?= !empty($oldRemovePoster) ? 'checked' : '' ?>>
                        </div>
                        <p class="form-hint">Format JPG, PNG, atau WEBP. Maksimal <?= e($posterMaxMb) ?> MB.</p>
                        <?= $error('poster') ?>
                    </div>
                </div>
            </div>
        </section>

        <section class="card event-form-card" aria-labelledby="event-form-contact-title">
            <div class="profile-card-head">
                <span class="profile-card-icon" aria-hidden="true">
                    <i data-lucide="contact"></i>
                </span>
                <div>
                    <h2 id="event-form-contact-title" class="profile-card-title">Kontak Penyelenggara</h2>
                    <p class="profile-card-subtitle">Tambahkan kontak agar peserta dapat menghubungi penyelenggara jika membutuhkan informasi lebih lanjut.</p>
                </div>
            </div>
            <div class="profile-card-body">
                <div class="event-contact-builder" data-contact-builder>
                    <div class="event-contact-rows" data-contact-rows>
                        <p class="event-contact-empty" data-contact-empty <?= $contactRows !== [] ? 'hidden' : '' ?>>Belum ada kontak ditambahkan. Klik "+ Tambah Kontak" untuk menambahkan.</p>
                        <?php foreach ($contactRows as $contactIndex => $contactRow): ?>
                            <?= $renderContactRow((string) $contactIndex, (string) ($contactRow['type'] ?? 'email'), (string) ($contactRow['value'] ?? '')) ?>
                        <?php endforeach; ?>
                    </div>

                    <template data-contact-template>
                        <?= $renderContactRow('__INDEX__', 'email', '') ?>
                    </template>

                    <div class="event-contact-actions">
                        <button type="button" class="btn btn-secondary btn-sm" data-contact-add>
                            <i data-lucide="plus" aria-hidden="true"></i>
                            <span>Tambah Kontak</span>
                        </button>
                    </div>

                    <p class="form-hint">Kontak bersifat opsional. Anda dapat menambahkan lebih dari satu kontak, termasuk beberapa kontak dengan kategori yang sama.</p>
                    <?= $error('contacts') ?>
                </div>
            </div>
        </section>

        <section class="card event-form-card" aria-labelledby="event-form-location-title">
            <div class="profile-card-head">
                <span class="profile-card-icon" aria-hidden="true">
                    <i data-lucide="map-pin"></i>
                </span>
                <div>
                    <h2 id="event-form-location-title" class="profile-card-title">Lokasi Event</h2>
                    <p class="profile-card-subtitle">Pilih titik lokasi di peta. Event hanya boleh di wilayah Kota Cilegon dan wajib sesuai kecamatan serta kelurahan.</p>
                </div>
            </div>
            <div class="profile-card-body">
                <div class="form-stack">
                    <div class="event-form-grid">
                        <div class="form-group">
                            <label class="form-label" for="event-location-name">
                                <span>Nama Lokasi <span class="form-required" aria-hidden="true">*</span></span>
                            </label>
                            <input type="text"
                                   id="event-location-name"
                                   name="location_name"
                                   class="form-control"
                                   value="<?= e($value('location_name')) ?>"
                                   required
                                   maxlength="150"
                                   placeholder="Contoh: Alun-alun Kota Cilegon"
                                   data-location-name
                                   <?= $invalid('location_name') ?>>
                            <?= $error('location_name') ?>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="event-district">
                                <span>Kecamatan <span class="form-required" aria-hidden="true">*</span></span>
                            </label>
                            <select id="event-district"
                                    name="district_id"
                                    class="form-control"
                                    required
                                    data-location-district
                                    <?= $invalid('district_id') ?>>
                                <option value="">Pilih kecamatan</option>
                                <?php foreach ($districts as $district): ?>
                                    <?php $districtId = (string) ($district['id'] ?? ''); ?>
                                    <option value="<?= e($districtId) ?>"
                                            data-slug="<?= e((string) ($district['slug'] ?? '')) ?>"
                                            <?= $value('district_id') === $districtId ? 'selected' : '' ?>>
                                        <?= e((string) ($district['name'] ?? '')) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?= $error('district_id') ?>
                        </div>
                    </div>

                    <div class="event-form-grid">
                        <div class="form-group">
                            <label class="form-label" for="event-village">
                                <span>Kelurahan <span class="form-required" aria-hidden="true">*</span></span>
                            </label>
                            <select id="event-village"
                                    name="village_id"
                                    class="form-control"
                                    data-location-village
                                    <?= $villages !== [] ? 'required' : 'disabled' ?>
                                    <?= $invalid('village_id') ?>>
                                <option value=""><?= $villages === [] ? 'Data kelurahan belum tersedia' : 'Pilih kelurahan' ?></option>
                                <?php foreach ($villages as $village): ?>
                                    <?php $villageId = (string) ($village['id'] ?? ''); ?>
                                    <option value="<?= e($villageId) ?>"
                                            data-district-id="<?= (int) ($village['district_id'] ?? 0) ?>"
                                            data-district-slug="<?= e((string) ($village['district_slug'] ?? '')) ?>"
                                            data-slug="<?= e((string) ($village['slug'] ?? '')) ?>"
                                            <?= $value('village_id') === $villageId ? 'selected' : '' ?>>
                                        <?= e((string) ($village['name'] ?? '')) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if ($villages === []): ?>
                                <p class="form-hint">Data batas kelurahan belum tersedia; lokasi sementara divalidasi hingga kecamatan.</p>
                            <?php else: ?>
                                <p class="form-hint">Pilih kecamatan terlebih dahulu, lalu pilih kelurahannya.</p>
                            <?php endif; ?>
                            <?= $error('village_id') ?>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="event-address">
                                <span>Alamat Lengkap <span class="form-required" aria-hidden="true">*</span></span>
                            </label>
                            <input type="text"
                                   id="event-address"
                                   name="address"
                                   class="form-control"
                                   value="<?= e($value('address')) ?>"
                                   required
                                   maxlength="255"
                                   placeholder="Nama jalan, kelurahan, patokan lokasi"
                                   <?= $invalid('address') ?>>
                            <?= $error('address') ?>
                        </div>
                    </div>

                    <div class="event-picker" data-event-picker>
                        <div class="event-picker-head">
                            <p class="form-hint">Klik, klik dua kali, atau tahan peta untuk menandai lokasi event. Geser marker untuk memindahkan titik.</p>
                            <button type="button" class="btn btn-secondary btn-sm" data-pick-locate>
                                <i data-lucide="locate-fixed" aria-hidden="true"></i>
                                <span class="btn-label">Gunakan Lokasi Saya</span>
                            </button>
                        </div>

                        <div class="event-pick-map"
                             data-event-pick-map
                             role="application"
                             aria-label="Peta pemilihan lokasi event"></div>

                        <p class="event-location-status" data-location-status aria-live="polite"></p>
                        <?= $error('location') ?>
                        <?= $error('latitude') ?>
                        <?= $error('longitude') ?>

                        <div class="event-form-grid">
                            <div class="form-group">
                                <label class="form-label" for="event-latitude">Latitude</label>
                                <input type="text"
                                       id="event-latitude"
                                       name="latitude"
                                       class="form-control"
                                       value="<?= e($value('latitude')) ?>"
                                       readonly
                                       data-location-latitude
                                       <?= $invalid('latitude') ?>>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="event-longitude">Longitude</label>
                                <input type="text"
                                       id="event-longitude"
                                       name="longitude"
                                       class="form-control"
                                       value="<?= e($value('longitude')) ?>"
                                       readonly
                                       data-location-longitude
                                       <?= $invalid('longitude') ?>>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="card event-form-card" aria-labelledby="event-form-schedule-title">
            <div class="profile-card-head">
                <span class="profile-card-icon" aria-hidden="true">
                    <i data-lucide="calendar-clock"></i>
                </span>
                <div>
                    <h2 id="event-form-schedule-title" class="profile-card-title">Jadwal Event</h2>
                    <p class="profile-card-subtitle">Tentukan waktu mulai dan selesai dalam WIB (format 24 jam).</p>
                </div>
            </div>
            <div class="profile-card-body">
                <div class="form-stack">
                    <div class="event-form-grid event-schedule-grid">
                        <?php foreach ($scheduleFields as $field): ?>
                            <div class="event-schedule-item">
                                <div class="event-schedule-head">
                                    <span class="form-label"><?= e($field['label']) ?> <span class="form-required" aria-hidden="true">*</span></span>
                                    <span class="event-wib-badge">WIB</span>
                                </div>
                                <div class="event-date-time-row">
                                    <div class="form-group">
                                        <label class="event-field-sublabel" for="<?= e($field['id']) ?>-date">Tanggal</label>
                                        <input type="date"
                                               id="<?= e($field['id']) ?>-date"
                                               name="<?= e($field['prefix']) ?>_date"
                                               class="form-control"
                                               value="<?= e($field['parts']['date']) ?>"
                                               required
                                               <?= $invalid($field['error']) ?>>
                                    </div>
                                    <div class="form-group">
                                        <label class="event-field-sublabel" for="<?= e($field['id']) ?>-time">Jam (WIB)</label>
                                        <div class="event-time-field">
                                            <input type="text"
                                                   id="<?= e($field['id']) ?>-time"
                                                   name="<?= e($field['prefix']) ?>_time"
                                                   class="form-control event-time-input"
                                                   value="<?= e($field['parts']['time']) ?>"
                                                   placeholder="--:--"
                                                   maxlength="5"
                                                   inputmode="numeric"
                                                   autocomplete="off"
                                                   required
                                                   data-time-input
                                                   <?= $invalid($field['error']) ?>>
                                            <button type="button"
                                                    class="event-time-trigger"
                                                    data-time-open
                                                    data-time-target="<?= e($field['id']) ?>-time"
                                                    data-time-label="<?= e($field['label']) ?>"
                                                    aria-label="Buka pemilih <?= e($field['picker_label']) ?>"
                                                    aria-haspopup="dialog">
                                                <i data-lucide="clock" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <?= $error($field['error']) ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </section>

        <section class="card event-form-card" aria-labelledby="event-form-registration-title">
            <div class="profile-card-head">
                <span class="profile-card-icon" aria-hidden="true">
                    <i data-lucide="clipboard-list"></i>
                </span>
                <div>
                    <h2 id="event-form-registration-title" class="profile-card-title">Pendaftaran &amp; Kuota</h2>
                    <p class="profile-card-subtitle">Atur batas waktu pendaftaran (WIB) dan kapasitas peserta.</p>
                </div>
            </div>
            <div class="profile-card-body">
                <div class="event-form-grid event-schedule-grid">
                    <div class="event-schedule-item">
                        <div class="event-schedule-head">
                            <span class="form-label">Batas Waktu Pendaftaran <span class="form-required" aria-hidden="true">*</span></span>
                            <span class="event-wib-badge">WIB</span>
                        </div>
                        <div class="event-date-time-row">
                            <div class="form-group">
                                <label class="event-field-sublabel" for="event-deadline-date">Tanggal</label>
                                <input type="date"
                                       id="event-deadline-date"
                                       name="deadline_date"
                                       class="form-control"
                                       value="<?= e($deadlineSchedule['date']) ?>"
                                       required
                                       <?= $invalid('registration_deadline') ?>>
                            </div>
                            <div class="form-group">
                                <label class="event-field-sublabel" for="event-deadline-time">Jam (WIB)</label>
                                <div class="event-time-field">
                                    <input type="text"
                                           id="event-deadline-time"
                                           name="deadline_time"
                                           class="form-control event-time-input"
                                           value="<?= e($deadlineSchedule['time']) ?>"
                                           placeholder="--:--"
                                           maxlength="5"
                                           inputmode="numeric"
                                           autocomplete="off"
                                           required
                                           data-time-input
                                           <?= $invalid('registration_deadline') ?>>
                                    <button type="button"
                                            class="event-time-trigger"
                                            data-time-open
                                            data-time-target="event-deadline-time"
                                            data-time-label="Batas Waktu Pendaftaran"
                                            aria-label="Buka pemilih batas waktu pendaftaran"
                                            aria-haspopup="dialog">
                                        <i data-lucide="clock" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <p class="form-hint">Tidak boleh melewati waktu mulai event.</p>
                        <?= $error('registration_deadline') ?>
                    </div>

                    <div class="event-schedule-item">
                        <div class="event-schedule-head">
                            <span class="form-label">Kuota Peserta</span>
                        </div>
                        <div class="form-group">
                            <label class="event-field-sublabel" for="event-quota">Jumlah peserta</label>
                            <input type="number"
                                   id="event-quota"
                                   name="quota"
                                   class="form-control"
                                   value="<?= e($value('quota')) ?>"
                                   min="1"
                                   max="100000"
                                   step="1"
                                   inputmode="numeric"
                                   placeholder="Kosongkan untuk tanpa batas"
                                   <?= $invalid('quota') ?>>
                        </div>
                        <p class="form-hint">Biarkan kosong bila tidak ada batas peserta.</p>
                        <?= $error('quota') ?>
                    </div>
                </div>
            </div>
        </section>

        <section class="card event-form-card" aria-labelledby="event-form-price-title">
            <div class="profile-card-head">
                <span class="profile-card-icon" aria-hidden="true">
                    <i data-lucide="wallet"></i>
                </span>
                <div>
                    <h2 id="event-form-price-title" class="profile-card-title">Harga Tiket</h2>
                    <p class="profile-card-subtitle">Pilih gratis atau berbayar, lalu isi nominal jika berbayar.</p>
                </div>
            </div>
            <div class="profile-card-body">
                <div class="event-form-grid">
                    <div class="form-group">
                        <label class="form-label" for="event-price-type">Jenis Harga</label>
                        <select id="event-price-type"
                                name="price_type"
                                class="form-control"
                                data-price-type
                                <?= $invalid('price_type') ?>>
                            <option value="free" <?= $value('price_type', 'free') === 'free' ? 'selected' : '' ?>>Gratis</option>
                            <option value="paid" <?= $value('price_type', 'free') === 'paid' ? 'selected' : '' ?>>Berbayar</option>
                        </select>
                        <?= $error('price_type') ?>
                    </div>

                    <div class="form-group" data-price-field <?= $value('price_type', 'free') !== 'paid' ? 'hidden' : '' ?>>
                        <label class="form-label" for="event-price">Nominal Tiket (Rp)</label>
                        <input type="text"
                               id="event-price"
                               name="price"
                               class="form-control"
                               value="<?= e($value('price')) ?>"
                               inputmode="decimal"
                               autocomplete="off"
                               maxlength="20"
                               placeholder="Contoh: 25.000"
                               data-price-input
                               <?= $invalid('price') ?>>
                        <?= $error('price') ?>
                    </div>
                </div>
            </div>
        </section>

        <section class="card event-form-card" aria-labelledby="event-form-checkin-title">
            <div class="profile-card-head">
                <span class="profile-card-icon" aria-hidden="true">
                    <i data-lucide="qr-code"></i>
                </span>
                <div>
                    <h2 id="event-form-checkin-title" class="profile-card-title">Metode Check-in</h2>
                    <p class="profile-card-subtitle">Pilih cara penyelenggara memverifikasi kehadiran peserta.</p>
                </div>
            </div>
            <div class="profile-card-body">
                <div class="form-group">
                    <label class="form-label" for="event-checkin-method">
                        <span>Metode Check-in Peserta <span class="form-required" aria-hidden="true">*</span></span>
                    </label>
                    <select id="event-checkin-method"
                            name="checkin_method"
                            class="form-control"
                            required
                            <?= $invalid('checkin_method') ?>>
                        <?php foreach ($checkinMethodMeta as $methodKey => $methodInfo): ?>
                            <option value="<?= e((string) $methodKey) ?>" <?= $value('checkin_method', 'qr') === (string) $methodKey ? 'selected' : '' ?>>
                                <?= e((string) ($methodInfo['label'] ?? $methodKey)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="form-hint">Pengaturan ini hanya berlaku untuk event ini. QR Code dibuat otomatis untuk setiap peserta yang berhasil mendaftar. Tanpa QR Code, peserta diverifikasi manual oleh penyelenggara.</p>
                    <?= $error('checkin_method') ?>
                </div>
            </div>
        </section>

        <section class="card event-form-card" aria-labelledby="event-form-extra-title">
            <div class="profile-card-head">
                <span class="profile-card-icon" aria-hidden="true">
                    <i data-lucide="info"></i>
                </span>
                <div>
                    <h2 id="event-form-extra-title" class="profile-card-title">Informasi Tambahan</h2>
                    <p class="profile-card-subtitle">Syarat peserta dan catatan tambahan (opsional).</p>
                </div>
            </div>
            <div class="profile-card-body">
                <div class="form-stack">
                    <div class="form-group">
                        <label class="form-label" for="event-terms">Syarat Peserta</label>
                        <textarea id="event-terms"
                                  name="participant_terms"
                                  class="form-control"
                                  rows="4"
                                  maxlength="2000"
                                  placeholder="Contoh: Membawa perlengkapan olahraga pribadi."
                                  <?= $invalid('participant_terms') ?>><?= e($value('participant_terms')) ?></textarea>
                        <?= $error('participant_terms') ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="event-additional">Informasi Tambahan</label>
                        <textarea id="event-additional"
                                  name="additional_info"
                                  class="form-control"
                                  rows="4"
                                  maxlength="2000"
                                  placeholder="Contoh: Parkir tersedia di area timur."
                                  <?= $invalid('additional_info') ?>><?= e($value('additional_info')) ?></textarea>
                        <?= $error('additional_info') ?>
                    </div>
                </div>
            </div>
        </section>

        <div class="event-form-actions">
            <?= render_component('button', [
                'label' => 'Batal',
                'href' => $isEdit ? url('/event/' . rawurlencode((string) $event['slug'])) : url('/event/saya'),
                'variant' => 'ghost',
                'icon' => 'arrow-left',
            ]) ?>

            <?php if (!$isApproved): ?>
                <button type="submit" name="action" value="draft" class="btn btn-secondary btn-md">
                    <i data-lucide="file-pen" aria-hidden="true"></i>
                    <span class="btn-label">Simpan Draf</span>
                </button>
            <?php endif; ?>

            <button type="submit" name="action" value="submit" class="btn btn-primary btn-md">
                <i data-lucide="send" aria-hidden="true"></i>
                <span class="btn-label"><?= e($submitLabel) ?></span>
            </button>
        </div>
    </form>
</div>

<script type="application/json" id="event-form-config"><?= $mapConfigJson !== false ? $mapConfigJson : '{}' ?></script>

<dialog id="event-time-picker" class="modal modal-sm event-time-modal" aria-labelledby="event-time-picker-title">
    <div class="modal-card event-time-card">
        <div class="event-time-modal-head">
            <div>
                <h2 id="event-time-picker-title" class="modal-title">Pilih Waktu (WIB)</h2>
                <p class="event-time-modal-sub" data-time-modal-label>Waktu mulai</p>
            </div>
            <button type="button" class="modal-close-btn" data-modal-close aria-label="Tutup pemilih jam">
                <i data-lucide="x" aria-hidden="true"></i>
            </button>
        </div>

        <div class="event-time-preview" aria-live="polite">
            <span class="event-time-preview-value" data-time-preview>--:--</span>
            <span class="event-time-preview-zone">WIB</span>
        </div>

        <div class="event-time-step-tabs" role="tablist" aria-label="Pilih jam atau menit">
            <button type="button" class="event-time-step is-active" data-time-step="hour" role="tab" aria-selected="true">Jam</button>
            <span class="event-time-step-sep" aria-hidden="true">:</span>
            <button type="button" class="event-time-step" data-time-step="minute" role="tab" aria-selected="false">Menit</button>
        </div>

        <div class="event-time-clock" data-time-clock>
            <div class="event-time-clock-face" data-time-clock-face></div>
            <span class="event-time-clock-hand" data-time-clock-hand aria-hidden="true"></span>
        </div>

        <p class="event-time-modal-hint" data-time-modal-hint>Pilih jam (00–23), lalu pilih menit.</p>

        <div class="event-time-modal-actions">
            <button type="button" class="btn btn-secondary btn-md" data-modal-close>Batal</button>
            <button type="button" class="btn btn-primary btn-md" data-time-confirm disabled>
                <i data-lucide="check" aria-hidden="true"></i>
                <span class="btn-label">Pakai Waktu</span>
            </button>
        </div>
    </div>
</dialog>
