<?php
/**
 * Halaman pengelolaan komunitas untuk pengelola.
 *
 * Variabel: $community, $detail, $members, $categories, $districts,
 *           $socialPlatforms, $verificationMeta, $submissionMeta, $memberStatusMeta,
 *           $errors, $verificationErrors, $announcementErrors,
 *           $verificationOld, $announcementOld
 */
use App\Services\CommunityService;

$community = is_array($community ?? null) ? $community : [];
$detail = is_array($detail ?? null) ? $detail : [];
$members = is_array($members ?? null) ? $members : [];
$categories = is_array($categories ?? null) ? $categories : [];
$districts = is_array($districts ?? null) ? $districts : [];
$socialPlatforms = is_array($socialPlatforms ?? null) ? $socialPlatforms : [];
$verificationMeta = is_array($verificationMeta ?? null) ? $verificationMeta : [];
$submissionMeta = is_array($submissionMeta ?? null) ? $submissionMeta : [];
$memberStatusMeta = is_array($memberStatusMeta ?? null) ? $memberStatusMeta : [];
$errors = is_array($errors ?? null) ? $errors : [];
$verificationErrors = is_array($verificationErrors ?? null) ? $verificationErrors : [];
$announcementErrors = is_array($announcementErrors ?? null) ? $announcementErrors : [];
$verificationOld = is_array($verificationOld ?? null) ? $verificationOld : [];
$announcementOld = is_array($announcementOld ?? null) ? $announcementOld : [];

$slug = (string) ($community['slug'] ?? '');
$name = trim((string) ($community['name'] ?? 'Komunitas'));
$name = $name !== '' ? $name : 'Komunitas';
$detailUrl = url('/komunitas/' . rawurlencode($slug));
$manageUrl = url('/komunitas/' . rawurlencode($slug) . '/kelola');
$eventUrl = url('/event/buat?komunitas=' . rawurlencode($slug));

$verificationStatus = (string) ($community['verification_status'] ?? 'unverified');
$statusMeta = $verificationMeta[$verificationStatus] ?? ['label' => 'Belum Terverifikasi', 'variant' => 'neutral', 'icon' => 'shield', 'hint' => ''];
$statusActive = (string) ($community['status'] ?? 'active') === 'active';

$announcements = is_array($detail['announcements'] ?? null) ? $detail['announcements'] : [];
$pendingMembers = is_array($detail['pendingMembers'] ?? null) ? $detail['pendingMembers'] : [];
$pendingCount = (int) ($detail['pendingMembersCount'] ?? count($pendingMembers));
$verificationHistory = is_array($detail['verificationHistory'] ?? null) ? $detail['verificationHistory'] : [];
$latestVerification = is_array($detail['latestVerification'] ?? null) ? $detail['latestVerification'] : null;
$hasPendingVerification = $verificationStatus === 'pending';
$canSubmitVerification = in_array($verificationStatus, ['unverified', 'rejected'], true);

$approvedMembersCount = 0;

foreach ($members as $memberRow) {
    if ((string) ($memberRow['status'] ?? '') === 'approved') {
        $approvedMembersCount++;
    }
}

$fieldError = static function (array $bag, string $field, string $idPrefix): string {
    if (!isset($bag[$field])) {
        return '';
    }

    return '<p class="form-error" id="' . e($idPrefix . '-' . $field) . '-error">' . e((string) $bag[$field]) . '</p>';
};
$invalidAttr = static function (array $bag, string $field, string $idPrefix): string {
    return isset($bag[$field]) ? ' aria-invalid="true" aria-describedby="' . e($idPrefix . '-' . $field) . '-error"' : '';
};

$oldName = (string) old('name', (string) ($community['name'] ?? ''));
$oldCategory = (string) old('category_id', (string) ($community['category_id'] ?? ''));
$oldDistrict = (string) old('district_id', (string) ($community['district_id'] ?? ''));
$oldShort = (string) old('short_description', (string) ($community['short_description'] ?? ''));
$oldDescription = (string) old('description', (string) ($community['description'] ?? ''));
$oldFounded = (string) old('founded_year', isset($community['founded_year']) && $community['founded_year'] !== null ? (string) $community['founded_year'] : '');
$oldLocation = (string) old('activity_location', (string) ($community['activity_location'] ?? ''));
$oldContact = (string) old('contact', (string) ($community['contact'] ?? ''));
$oldMembership = (string) old('membership_info', (string) ($community['membership_info'] ?? ''));
$currentSocial = CommunityService::parseSocial(isset($community['social_media']) ? (string) $community['social_media'] : null);
$oldSocialRaw = old('social', $currentSocial);
$oldSocial = is_array($oldSocialRaw) ? $oldSocialRaw : [];

$logo = trim((string) ($community['logo'] ?? ''));
$logoUrl = $logo !== '' ? url($logo) : '';
$cover = trim((string) ($community['cover'] ?? ''));
$coverUrl = $cover !== '' ? url($cover) : '';

$oldAnnouncementTitle = isset($announcementOld['title']) && is_scalar($announcementOld['title']) ? (string) $announcementOld['title'] : '';
$oldAnnouncementBody = isset($announcementOld['body']) && is_scalar($announcementOld['body']) ? (string) $announcementOld['body'] : '';
$oldAnnouncementPinned = !empty($announcementOld['is_pinned']);

$verificationField = static function (string $field, string $fallback = '') use ($verificationOld): string {
    return isset($verificationOld[$field]) && is_scalar($verificationOld[$field]) ? (string) $verificationOld[$field] : $fallback;
};
$maxUploadMb = 2;
?>

<div class="page-shell cm-shell cm-manage-shell">
    <div class="cm-detail-topbar">
        <a href="<?= e($detailUrl) ?>" class="cm-detail-back">
            <i data-lucide="arrow-left" aria-hidden="true"></i>
            <span>Kembali ke Halaman Komunitas</span>
        </a>
        <div class="cm-detail-topbar-actions">
            <a href="<?= e($detailUrl) ?>" class="btn btn-secondary btn-sm">
                <i data-lucide="eye" aria-hidden="true"></i>
                <span class="btn-label">Lihat Halaman Publik</span>
            </a>
            <a href="<?= e($eventUrl) ?>" class="btn btn-primary btn-sm">
                <i data-lucide="calendar-plus" aria-hidden="true"></i>
                <span class="btn-label">Buat Event Komunitas</span>
            </a>
        </div>
    </div>

    <section class="cm-manage-hero">
        <div class="cm-manage-hero-main">
            <?= render_component('community-logo', ['community' => $community, 'size' => 'lg']) ?>
            <div class="cm-manage-hero-copy">
                <span class="eyebrow">Kelola Komunitas</span>
                <h1><?= e($name) ?></h1>
                <div class="cm-manage-badges">
                    <?= render_component('badge', [
                        'label' => (string) $statusMeta['label'],
                        'variant' => (string) $statusMeta['variant'],
                        'icon' => (string) $statusMeta['icon'],
                    ]) ?>
                    <?php if ($statusActive): ?>
                        <?= render_component('badge', ['label' => 'Aktif di Direktori', 'variant' => 'success', 'icon' => 'check-circle-2']) ?>
                    <?php else: ?>
                        <?= render_component('badge', ['label' => 'Nonaktif', 'variant' => 'warning', 'icon' => 'pause-circle']) ?>
                    <?php endif; ?>
                    <span class="cm-manage-meta"><i data-lucide="users" aria-hidden="true"></i> <?= e(number_format($approvedMembersCount, 0, ',', '.')) ?> anggota</span>
                    <span class="cm-manage-meta"><i data-lucide="megaphone" aria-hidden="true"></i> <?= e(number_format(count($announcements), 0, ',', '.')) ?> pengumuman</span>
                </div>
            </div>
        </div>

        <nav class="cm-manage-nav" aria-label="Bagian pengelolaan">
            <a href="#edit"><i data-lucide="pencil" aria-hidden="true"></i> Edit Informasi</a>
            <a href="#anggota"><i data-lucide="users" aria-hidden="true"></i> Anggota<?= $pendingCount > 0 ? ' <span class="cm-nav-count">' . $pendingCount . '</span>' : '' ?></a>
            <a href="#pengumuman"><i data-lucide="megaphone" aria-hidden="true"></i> Pengumuman</a>
            <a href="#verifikasi"><i data-lucide="shield-check" aria-hidden="true"></i> Verifikasi</a>
        </nav>
    </section>

    <?php if (!$statusActive): ?>
        <div class="alert alert-warning" role="status">
            <i data-lucide="pause-circle" aria-hidden="true"></i>
            <div>
                <p class="alert-title">Komunitas sedang nonaktif</p>
                <p>Komunitas dinonaktifkan admin sehingga tidak tampil di direktori publik. Hubungi admin jika perlu diaktifkan kembali.</p>
            </div>
        </div>
    <?php endif; ?>

    <div class="cm-manage-grid">
        <section class="card profile-card cm-panel" id="edit" aria-labelledby="cm-edit-title">
            <div class="profile-card-head">
                <span class="profile-card-icon" aria-hidden="true"><i data-lucide="pencil"></i></span>
                <div>
                    <h2 id="cm-edit-title" class="profile-card-title">Edit Informasi Komunitas</h2>
                    <p class="profile-card-subtitle">Perbarui identitas, kontak, media sosial, logo, dan sampul.</p>
                </div>
            </div>
            <div class="profile-card-body">
                <?php if ($errors !== []): ?>
                    <div class="alert alert-danger" role="alert">
                        <i data-lucide="circle-alert" aria-hidden="true"></i>
                        <div>
                            <p class="alert-title">Perubahan belum tersimpan</p>
                            <p>Periksa kembali kolom yang ditandai di bawah.</p>
                        </div>
                    </div>
                <?php endif; ?>

                <form method="POST"
                      action="<?= e(url('/komunitas/' . rawurlencode($slug))) ?>"
                      enctype="multipart/form-data"
                      class="form-stack"
                      data-loading-form>
                    <?= csrf_field() ?>

                    <div class="cm-form-row">
                        <div class="form-group">
                            <label class="form-label" for="cm-edit-name">
                                <span>Nama Komunitas <span class="form-required" aria-hidden="true">*</span></span>
                            </label>
                            <input type="text" id="cm-edit-name" name="name" class="form-control" value="<?= e($oldName) ?>" required minlength="3" maxlength="150" <?= $invalidAttr($errors, 'name', 'cm-edit') ?>>
                            <?= $fieldError($errors, 'name', 'cm-edit') ?>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="cm-edit-founded">Tahun Berdiri</label>
                            <input type="number" id="cm-edit-founded" name="founded_year" class="form-control" value="<?= e($oldFounded) ?>" min="1900" max="<?= (int) gmdate('Y') + 1 ?>" <?= $invalidAttr($errors, 'founded_year', 'cm-edit') ?>>
                            <?= $fieldError($errors, 'founded_year', 'cm-edit') ?>
                        </div>
                    </div>

                    <div class="cm-form-row">
                        <div class="form-group">
                            <label class="form-label" for="cm-edit-category">
                                <span>Kategori <span class="form-required" aria-hidden="true">*</span></span>
                            </label>
                            <select id="cm-edit-category" name="category_id" class="form-control" required <?= $invalidAttr($errors, 'category_id', 'cm-edit') ?>>
                                <option value="">Pilih kategori</option>
                                <?php foreach ($categories as $category): ?>
                                    <?php $categoryId = (string) ($category['id'] ?? ''); ?>
                                    <option value="<?= e($categoryId) ?>" <?= $oldCategory === $categoryId ? 'selected' : '' ?>><?= e((string) ($category['name'] ?? 'Kategori')) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?= $fieldError($errors, 'category_id', 'cm-edit') ?>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="cm-edit-district">
                                <span>Kecamatan <span class="form-required" aria-hidden="true">*</span></span>
                            </label>
                            <select id="cm-edit-district" name="district_id" class="form-control" required <?= $invalidAttr($errors, 'district_id', 'cm-edit') ?>>
                                <option value="">Pilih kecamatan</option>
                                <?php foreach ($districts as $district): ?>
                                    <?php $districtId = (string) ($district['id'] ?? ''); ?>
                                    <option value="<?= e($districtId) ?>" <?= $oldDistrict === $districtId ? 'selected' : '' ?>><?= e((string) ($district['name'] ?? 'Kecamatan')) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?= $fieldError($errors, 'district_id', 'cm-edit') ?>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="cm-edit-short">
                            <span>Deskripsi Singkat <span class="form-required" aria-hidden="true">*</span></span>
                            <span class="form-counter" id="cm-edit-short-counter" aria-live="polite"></span>
                        </label>
                        <textarea id="cm-edit-short" name="short_description" class="form-control" rows="2" required minlength="10" maxlength="255" data-char-counter="cm-edit-short-counter" <?= $invalidAttr($errors, 'short_description', 'cm-edit') ?>><?= e($oldShort) ?></textarea>
                        <?= $fieldError($errors, 'short_description', 'cm-edit') ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="cm-edit-description">
                            <span>Deskripsi Lengkap <span class="form-required" aria-hidden="true">*</span></span>
                            <span class="form-counter" id="cm-edit-description-counter" aria-live="polite"></span>
                        </label>
                        <textarea id="cm-edit-description" name="description" class="form-control" rows="6" required minlength="20" maxlength="5000" data-char-counter="cm-edit-description-counter" <?= $invalidAttr($errors, 'description', 'cm-edit') ?>><?= e($oldDescription) ?></textarea>
                        <?= $fieldError($errors, 'description', 'cm-edit') ?>
                    </div>

                    <div class="cm-form-row">
                        <div class="form-group">
                            <label class="form-label" for="cm-edit-location">Lokasi Kegiatan</label>
                            <input type="text" id="cm-edit-location" name="activity_location" class="form-control" value="<?= e($oldLocation) ?>" maxlength="255" <?= $invalidAttr($errors, 'activity_location', 'cm-edit') ?>>
                            <?= $fieldError($errors, 'activity_location', 'cm-edit') ?>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="cm-edit-contact">
                                <span>Kontak Komunitas <span class="form-required" aria-hidden="true">*</span></span>
                            </label>
                            <input type="text" id="cm-edit-contact" name="contact" class="form-control" value="<?= e($oldContact) ?>" required minlength="5" maxlength="150" <?= $invalidAttr($errors, 'contact', 'cm-edit') ?>>
                            <?= $fieldError($errors, 'contact', 'cm-edit') ?>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="cm-edit-membership">
                            <span>Informasi Keanggotaan</span>
                            <span class="form-counter" id="cm-edit-membership-counter" aria-live="polite"></span>
                        </label>
                        <textarea id="cm-edit-membership" name="membership_info" class="form-control" rows="4" maxlength="2000" data-char-counter="cm-edit-membership-counter" <?= $invalidAttr($errors, 'membership_info', 'cm-edit') ?>><?= e($oldMembership) ?></textarea>
                        <?= $fieldError($errors, 'membership_info', 'cm-edit') ?>
                    </div>

                    <div class="cm-subsection">
                        <h3 class="cm-subsection-title">Media Sosial</h3>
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
                                    <label class="form-label" for="cm-edit-social-<?= e($platformKey) ?>"><span><?= e($socialLabel) ?></span></label>
                                    <div class="cm-social-input">
                                        <i data-lucide="<?= e($socialIcon) ?>" aria-hidden="true"></i>
                                        <input type="text" id="cm-edit-social-<?= e($platformKey) ?>" name="social[<?= e($platformKey) ?>]" class="form-control" value="<?= e($socialValue) ?>" maxlength="255" placeholder="<?= e($socialPlaceholder) ?>" <?= $invalidAttr($errors, 'social_' . $platformKey, 'cm-edit') ?>>
                                    </div>
                                    <?= $fieldError($errors, 'social_' . $platformKey, 'cm-edit') ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="cm-subsection">
                        <h3 class="cm-subsection-title">Logo &amp; Sampul</h3>
                        <div class="cm-media-edit-grid">
                            <div class="cm-media-edit-item">
                                <div class="cm-media-preview is-logo">
                                    <?php if ($logoUrl !== ''): ?>
                                        <img src="<?= e($logoUrl) ?>" alt="Logo <?= e($name) ?>">
                                    <?php else: ?>
                                        <span class="cm-media-preview-empty"><i data-lucide="image" aria-hidden="true"></i> Belum ada logo</span>
                                    <?php endif; ?>
                                </div>
                                <div class="form-group">
                                    <label class="form-label" for="cm-edit-logo">Ganti Logo</label>
                                    <input type="file" id="cm-edit-logo" name="logo" class="form-control form-file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" <?= $invalidAttr($errors, 'logo', 'cm-edit') ?>>
                                    <p class="form-hint">JPG, PNG, atau WEBP. Maksimal <?= $maxUploadMb ?> MB.</p>
                                    <?= $fieldError($errors, 'logo', 'cm-edit') ?>
                                    <?php if ($logoUrl !== ''): ?>
                                        <label class="cm-checkline" for="cm-remove-logo">
                                            <input type="checkbox" id="cm-remove-logo" name="remove_logo" value="1">
                                            <span>Hapus logo saat ini</span>
                                        </label>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="cm-media-edit-item">
                                <div class="cm-media-preview is-cover">
                                    <?php if ($coverUrl !== ''): ?>
                                        <img src="<?= e($coverUrl) ?>" alt="Sampul <?= e($name) ?>">
                                    <?php else: ?>
                                        <span class="cm-media-preview-empty"><i data-lucide="image-off" aria-hidden="true"></i> Belum ada sampul</span>
                                    <?php endif; ?>
                                </div>
                                <div class="form-group">
                                    <label class="form-label" for="cm-edit-cover">Ganti Sampul</label>
                                    <input type="file" id="cm-edit-cover" name="cover" class="form-control form-file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" <?= $invalidAttr($errors, 'cover', 'cm-edit') ?>>
                                    <p class="form-hint">JPG, PNG, atau WEBP. Maksimal <?= $maxUploadMb ?> MB.</p>
                                    <?= $fieldError($errors, 'cover', 'cm-edit') ?>
                                    <?php if ($coverUrl !== ''): ?>
                                        <label class="cm-checkline" for="cm-remove-cover">
                                            <input type="checkbox" id="cm-remove-cover" name="remove_cover" value="1">
                                            <span>Hapus sampul saat ini</span>
                                        </label>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-actions-end">
                        <button type="submit" class="btn btn-primary btn-md">
                            <i data-lucide="save" aria-hidden="true"></i>
                            <span class="btn-label">Simpan Perubahan</span>
                        </button>
                    </div>
                </form>
            </div>
        </section>

        <section class="card profile-card cm-panel" id="anggota" aria-labelledby="cm-members-manage-title">
            <div class="profile-card-head">
                <span class="profile-card-icon" aria-hidden="true"><i data-lucide="users"></i></span>
                <div>
                    <h2 id="cm-members-manage-title" class="profile-card-title">Permintaan &amp; Anggota</h2>
                    <p class="profile-card-subtitle">Tinjau permintaan bergabung dan lihat daftar anggota komunitas.</p>
                </div>
            </div>
            <div class="profile-card-body">
                <div class="cm-subsection">
                    <div class="cm-subsection-head">
                        <h3 class="cm-subsection-title">Menunggu Persetujuan</h3>
                        <?= render_component('badge', [
                            'label' => $pendingCount . ' permintaan',
                            'variant' => $pendingCount > 0 ? 'warning' : 'neutral',
                            'icon' => 'user-round-clock',
                        ]) ?>
                    </div>

                    <?php if ($pendingMembers === []): ?>
                        <div class="cm-inline-empty">
                            <span class="cm-inline-empty-icon" aria-hidden="true"><i data-lucide="user-check"></i></span>
                            <div>
                                <p class="cm-inline-empty-title">Tidak ada permintaan baru</p>
                                <p class="cm-inline-empty-desc">Permintaan bergabung dari warga akan muncul di sini untuk ditinjau.</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="cm-request-list">
                            <?php foreach ($pendingMembers as $request): ?>
                                <?php
                                $membershipId = (int) ($request['id'] ?? 0);
                                $applicantName = trim((string) ($request['name'] ?? 'Pengguna'));
                                $applicantMessage = trim((string) ($request['message'] ?? ''));
                                ?>
                                <article class="cm-request-item">
                                    <div class="cm-request-head">
                                        <?= render_component('avatar', ['user' => $request, 'size' => 'sm']) ?>
                                        <div class="cm-request-copy">
                                            <strong><?= e($applicantName !== '' ? $applicantName : 'Pengguna') ?></strong>
                                            <span><?= e((string) ($request['email'] ?? '')) ?> &middot; mengajukan <?= e(tanggal_indonesia(isset($request['created_at']) ? (string) $request['created_at'] : null, true)) ?></span>
                                        </div>
                                    </div>
                                    <?php if ($applicantMessage !== ''): ?>
                                        <p class="cm-request-message"><i data-lucide="message-square-quote" aria-hidden="true"></i> "<?= e($applicantMessage) ?>"</p>
                                    <?php endif; ?>
                                    <div class="cm-request-actions">
                                        <form method="POST" action="<?= e(url('/komunitas/' . rawurlencode($slug) . '/anggota/' . $membershipId . '/setujui')) ?>" class="cm-request-form" data-loading-form>
                                            <?= csrf_field() ?>
                                            <label class="sr-only" for="cm-approve-note-<?= $membershipId ?>">Catatan persetujuan untuk <?= e($applicantName) ?></label>
                                            <input type="text" id="cm-approve-note-<?= $membershipId ?>" name="review_note" class="form-control" maxlength="500" placeholder="Catatan persetujuan (opsional)">
                                            <button type="submit" class="btn btn-primary btn-sm">
                                                <i data-lucide="check" aria-hidden="true"></i>
                                                <span class="btn-label">Setujui</span>
                                            </button>
                                        </form>
                                        <form method="POST" action="<?= e(url('/komunitas/' . rawurlencode($slug) . '/anggota/' . $membershipId . '/tolak')) ?>" class="cm-request-form" data-loading-form>
                                            <?= csrf_field() ?>
                                            <label class="sr-only" for="cm-reject-note-<?= $membershipId ?>">Alasan penolakan untuk <?= e($applicantName) ?></label>
                                            <input type="text" id="cm-reject-note-<?= $membershipId ?>" name="review_note" class="form-control" minlength="3" maxlength="500" required placeholder="Alasan penolakan (wajib)">
                                            <button type="submit" class="btn btn-danger btn-sm">
                                                <i data-lucide="x" aria-hidden="true"></i>
                                                <span class="btn-label">Tolak</span>
                                            </button>
                                        </form>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="cm-subsection">
                    <div class="cm-subsection-head">
                        <h3 class="cm-subsection-title">Semua Anggota &amp; Riwayat</h3>
                        <span class="cm-subsection-count"><?= count($members) ?> data</span>
                    </div>

                    <?php if ($members === []): ?>
                        <p class="cm-muted-note">Belum ada data keanggotaan.</p>
                    <?php else: ?>
                        <div class="cm-manage-members">
                            <?php foreach ($members as $member): ?>
                                <?php
                                $memberStatus = (string) ($member['status'] ?? 'pending');
                                $memberMeta = $memberStatusMeta[$memberStatus] ?? ['label' => ucfirst($memberStatus), 'variant' => 'neutral', 'icon' => 'clock'];
                                $isManagerRole = (string) ($member['role'] ?? 'member') === 'manager';
                                $memberName = trim((string) ($member['name'] ?? 'Pengguna'));
                                ?>
                                <div class="cm-manage-member">
                                    <?= render_component('avatar', ['user' => $member, 'size' => 'sm']) ?>
                                    <div class="cm-manage-member-copy">
                                        <strong><?= e($memberName !== '' ? $memberName : 'Pengguna') ?><?= $isManagerRole ? ' <span class="cm-role-tag">Pengelola</span>' : '' ?></strong>
                                        <span><?= e((string) ($member['email'] ?? '')) ?></span>
                                        <span class="cm-manage-member-meta">
                                            Diajukan <?= e(tanggal_indonesia(isset($member['created_at']) ? (string) $member['created_at'] : null)) ?>
                                            <?php if (!empty($member['joined_at'])): ?>
                                                &middot; bergabung <?= e(tanggal_indonesia((string) $member['joined_at'])) ?>
                                            <?php endif; ?>
                                            <?php if (!empty($member['reviewer_name'])): ?>
                                                &middot; ditinjau <?= e((string) $member['reviewer_name']) ?>
                                            <?php endif; ?>
                                        </span>
                                        <?php if (trim((string) ($member['review_note'] ?? '')) !== ''): ?>
                                            <span class="cm-manage-member-note">Catatan: <?= e((string) $member['review_note']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="cm-manage-member-side">
                                        <?= render_component('badge', [
                                            'label' => (string) $memberMeta['label'],
                                            'variant' => (string) $memberMeta['variant'],
                                            'icon' => (string) $memberMeta['icon'],
                                        ]) ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <section class="card profile-card cm-panel" id="pengumuman" aria-labelledby="cm-announcements-title">
            <div class="profile-card-head">
                <span class="profile-card-icon" aria-hidden="true"><i data-lucide="megaphone"></i></span>
                <div>
                    <h2 id="cm-announcements-title" class="profile-card-title">Pengumuman Komunitas</h2>
                    <p class="profile-card-subtitle">Kirim kabar baru. Anggota terdaftar menerima notifikasi.</p>
                </div>
            </div>
            <div class="profile-card-body">
                <?php if ($announcementErrors !== []): ?>
                    <div class="alert alert-danger" role="alert">
                        <i data-lucide="circle-alert" aria-hidden="true"></i>
                        <div>
                            <p class="alert-title">Pengumuman belum terkirim</p>
                            <p>Periksa kembali judul dan isi pengumuman.</p>
                        </div>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?= e(url('/komunitas/' . rawurlencode($slug) . '/pengumuman')) ?>" class="form-stack cm-announcement-form" data-loading-form>
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label class="form-label" for="cm-announcement-title">
                            <span>Judul Pengumuman <span class="form-required" aria-hidden="true">*</span></span>
                            <span class="form-counter" id="cm-announcement-title-counter" aria-live="polite"></span>
                        </label>
                        <input type="text" id="cm-announcement-title" name="title" class="form-control" value="<?= e($oldAnnouncementTitle) ?>" required minlength="3" maxlength="150" data-char-counter="cm-announcement-title-counter" placeholder="Contoh: Latihan Rutin Minggu Ini" <?= $invalidAttr($announcementErrors, 'title', 'cm-ann') ?>>
                        <?= $fieldError($announcementErrors, 'title', 'cm-ann') ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="cm-announcement-body">
                            <span>Isi Pengumuman <span class="form-required" aria-hidden="true">*</span></span>
                            <span class="form-counter" id="cm-announcement-body-counter" aria-live="polite"></span>
                        </label>
                        <textarea id="cm-announcement-body" name="body" class="form-control" rows="4" required minlength="5" maxlength="2000" data-char-counter="cm-announcement-body-counter" placeholder="Tulis informasi kegiatan, jadwal, atau kabar terbaru komunitas..." <?= $invalidAttr($announcementErrors, 'body', 'cm-ann') ?>><?= e($oldAnnouncementBody) ?></textarea>
                        <?= $fieldError($announcementErrors, 'body', 'cm-ann') ?>
                    </div>

                    <div class="cm-announcement-form-foot">
                        <label class="cm-checkline" for="cm-announcement-pinned">
                            <input type="checkbox" id="cm-announcement-pinned" name="is_pinned" value="1" <?= $oldAnnouncementPinned ? 'checked' : '' ?>>
                            <span>Sematan di bagian atas halaman komunitas</span>
                        </label>
                        <button type="submit" class="btn btn-primary btn-md">
                            <i data-lucide="send" aria-hidden="true"></i>
                            <span class="btn-label">Kirim Pengumuman</span>
                        </button>
                    </div>
                </form>

                <div class="cm-subsection">
                    <div class="cm-subsection-head">
                        <h3 class="cm-subsection-title">Pengumuman Terkirim</h3>
                        <span class="cm-subsection-count"><?= count($announcements) ?> pengumuman</span>
                    </div>

                    <?php if ($announcements === []): ?>
                        <p class="cm-muted-note">Belum ada pengumuman yang dikirim.</p>
                    <?php else: ?>
                        <div class="cm-manage-announcements">
                            <?php foreach ($announcements as $announcement): ?>
                                <?php
                                $announcementId = (int) ($announcement['id'] ?? 0);
                                $announcementPinned = (int) ($announcement['is_pinned'] ?? 0) === 1;
                                ?>
                                <article class="cm-manage-announcement">
                                    <div class="cm-manage-announcement-head">
                                        <div>
                                            <h4><?= e((string) ($announcement['title'] ?? 'Pengumuman')) ?></h4>
                                            <p class="cm-announcement-meta">
                                                <span><i data-lucide="user-round" aria-hidden="true"></i> <?= e((string) ($announcement['author_name'] ?? 'Pengelola')) ?></span>
                                                <span><i data-lucide="clock" aria-hidden="true"></i> <?= e(tanggal_indonesia(isset($announcement['created_at']) ? (string) $announcement['created_at'] : null, true)) ?></span>
                                            </p>
                                        </div>
                                        <?php if ($announcementPinned): ?>
                                            <?= render_component('badge', ['label' => 'Disematkan', 'variant' => 'primary', 'icon' => 'pin']) ?>
                                        <?php endif; ?>
                                    </div>
                                    <p class="cm-announcement-body"><?= nl2br(e((string) ($announcement['body'] ?? ''))) ?></p>
                                    <form method="POST"
                                          action="<?= e(url('/komunitas/' . rawurlencode($slug) . '/pengumuman/' . $announcementId . '/hapus')) ?>"
                                          class="cm-manage-announcement-delete"
                                          data-confirm="Hapus pengumuman ini dari halaman komunitas?"
                                          data-confirm-title="Hapus Pengumuman"
                                          data-confirm-label="Ya, Hapus">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-ghost btn-sm cm-text-danger">
                                            <i data-lucide="trash-2" aria-hidden="true"></i>
                                            <span class="btn-label">Hapus</span>
                                        </button>
                                    </form>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <section class="card profile-card cm-panel" id="verifikasi" aria-labelledby="cm-verification-manage-title">
            <div class="profile-card-head">
                <span class="profile-card-icon" aria-hidden="true"><i data-lucide="shield-check"></i></span>
                <div>
                    <h2 id="cm-verification-manage-title" class="profile-card-title">Verifikasi Komunitas</h2>
                    <p class="profile-card-subtitle">Ajukan verifikasi agar badge terverifikasi tampil di direktori.</p>
                </div>
                <?= render_component('badge', [
                    'label' => (string) $statusMeta['label'],
                    'variant' => (string) $statusMeta['variant'],
                    'icon' => (string) $statusMeta['icon'],
                ]) ?>
            </div>
            <div class="profile-card-body">
                <?php if ($verificationErrors !== []): ?>
                    <div class="alert alert-danger" role="alert">
                        <i data-lucide="circle-alert" aria-hidden="true"></i>
                        <div>
                            <p class="alert-title">Pengajuan verifikasi belum terkirim</p>
                            <p>Periksa kembali data dan lampiran yang ditandai.</p>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($hasPendingVerification): ?>
                    <div class="alert alert-warning" role="status">
                        <i data-lucide="clock" aria-hidden="true"></i>
                        <div>
                            <p class="alert-title">Pengajuan sedang ditinjau admin</p>
                            <p>Pengajuan dikirim <?= e(tanggal_indonesia(isset($latestVerification['submitted_at']) ? (string) $latestVerification['submitted_at'] : null, true)) ?>. Formulir pengajuan baru tersedia setelah ada keputusan admin.</p>
                        </div>
                    </div>
                <?php elseif ($verificationStatus === 'approved'): ?>
                    <div class="alert alert-success" role="status">
                        <i data-lucide="shield-check" aria-hidden="true"></i>
                        <div>
                            <p class="alert-title">Komunitas sudah terverifikasi</p>
                            <p>Badge terverifikasi aktif sejak <?= e(tanggal_indonesia(isset($community['verified_at']) ? (string) $community['verified_at'] : null)) ?>. Tidak perlu mengajukan verifikasi lagi.</p>
                        </div>
                    </div>
                <?php elseif ($verificationStatus === 'rejected'): ?>
                    <div class="alert alert-danger" role="alert">
                        <i data-lucide="shield-x" aria-hidden="true"></i>
                        <div>
                            <p class="alert-title">Pengajuan sebelumnya ditolak</p>
                            <p><?= e(trim((string) ($latestVerification['review_note'] ?? '')) !== '' ? (string) $latestVerification['review_note'] : 'Periksa kembali data dan bukti pendukung.') ?></p>
                            <?php if ($latestVerification !== null && !empty($latestVerification['reviewed_at'])): ?>
                                <p class="cm-alert-meta">Ditinjau <?= e(tanggal_indonesia((string) $latestVerification['reviewed_at'], true)) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($canSubmitVerification): ?>
                    <div class="cm-upload-note">
                        <p><strong>Bukti yang diminta:</strong> data pengelola, nomor identitas penanggung jawab, ringkasan kegiatan, serta satu bukti pendukung (foto kegiatan, surat, SK, atau dokumen resmi).</p>
                        <p>Bukti disimpan privat dan hanya dapat dilihat admin. Format JPG, PNG, WEBP, atau PDF, maksimal <?= $maxUploadMb ?> MB per berkas.</p>
                    </div>

                    <form method="POST" action="<?= e(url('/komunitas/' . rawurlencode($slug) . '/verifikasi')) ?>" enctype="multipart/form-data" class="form-stack" data-loading-form>
                        <?= csrf_field() ?>

                        <div class="cm-form-row">
                            <div class="form-group">
                                <label class="form-label" for="cm-ver-applicant">
                                    <span>Nama Penanggung Jawab <span class="form-required" aria-hidden="true">*</span></span>
                                </label>
                                <input type="text" id="cm-ver-applicant" name="applicant_name" class="form-control" value="<?= e($verificationField('applicant_name', (string) ($user['name'] ?? ''))) ?>" required minlength="3" maxlength="150" <?= $invalidAttr($verificationErrors, 'applicant_name', 'cm-ver') ?>>
                                <?= $fieldError($verificationErrors, 'applicant_name', 'cm-ver') ?>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="cm-ver-identity">
                                    <span>Nomor Identitas <span class="form-required" aria-hidden="true">*</span></span>
                                </label>
                                <input type="text" id="cm-ver-identity" name="identity_number" class="form-control" value="<?= e($verificationField('identity_number')) ?>" required minlength="6" maxlength="30" placeholder="KTP, SIM, atau nomor identitas lain" <?= $invalidAttr($verificationErrors, 'identity_number', 'cm-ver') ?>>
                                <p class="form-hint">Hanya dilihat admin, tidak ditampilkan publik.</p>
                                <?= $fieldError($verificationErrors, 'identity_number', 'cm-ver') ?>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="cm-ver-contact">
                                <span>Kontak Penanggung Jawab <span class="form-required" aria-hidden="true">*</span></span>
                            </label>
                            <input type="text" id="cm-ver-contact" name="contact" class="form-control" value="<?= e($verificationField('contact', (string) ($community['contact'] ?? ''))) ?>" required minlength="5" maxlength="150" <?= $invalidAttr($verificationErrors, 'contact', 'cm-ver') ?>>
                            <?= $fieldError($verificationErrors, 'contact', 'cm-ver') ?>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="cm-ver-management">
                                <span>Susunan Pengelola <span class="form-required" aria-hidden="true">*</span></span>
                                <span class="form-counter" id="cm-ver-management-counter" aria-live="polite"></span>
                            </label>
                            <textarea id="cm-ver-management" name="management_info" class="form-control" rows="4" required minlength="20" maxlength="2000" data-char-counter="cm-ver-management-counter" placeholder="Jelaskan struktur pengelola, pembina, atau penanggung jawab komunitas..." <?= $invalidAttr($verificationErrors, 'management_info', 'cm-ver') ?>><?= e($verificationField('management_info')) ?></textarea>
                            <?= $fieldError($verificationErrors, 'management_info', 'cm-ver') ?>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="cm-ver-activity">
                                <span>Uraian Kegiatan &amp; Bukti <span class="form-required" aria-hidden="true">*</span></span>
                                <span class="form-counter" id="cm-ver-activity-counter" aria-live="polite"></span>
                            </label>
                            <textarea id="cm-ver-activity" name="activity_summary" class="form-control" rows="4" required minlength="20" maxlength="2000" data-char-counter="cm-ver-activity-counter" placeholder="Ceritakan kegiatan nyata yang sudah atau sedang berjalan..." <?= $invalidAttr($verificationErrors, 'activity_summary', 'cm-ver') ?>><?= e($verificationField('activity_summary')) ?></textarea>
                            <?= $fieldError($verificationErrors, 'activity_summary', 'cm-ver') ?>
                        </div>

                        <div class="cm-form-row">
                            <div class="form-group">
                                <label class="form-label" for="cm-ver-evidence">
                                    <span>Bukti Pendukung Utama <span class="form-required" aria-hidden="true">*</span></span>
                                </label>
                                <input type="file" id="cm-ver-evidence" name="evidence" class="form-control form-file" required accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf" <?= $invalidAttr($verificationErrors, 'evidence', 'cm-ver') ?>>
                                <p class="form-hint">JPG, PNG, WEBP, atau PDF. Maksimal <?= $maxUploadMb ?> MB.</p>
                                <?= $fieldError($verificationErrors, 'evidence', 'cm-ver') ?>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="cm-ver-document">
                                    <span>Dokumen Tambahan <span class="cm-optional">(opsional)</span></span>
                                </label>
                                <input type="file" id="cm-ver-document" name="document" class="form-control form-file" accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf" <?= $invalidAttr($verificationErrors, 'document', 'cm-ver') ?>>
                                <p class="form-hint">Maksimal <?= $maxUploadMb ?> MB.</p>
                                <?= $fieldError($verificationErrors, 'document', 'cm-ver') ?>
                            </div>
                        </div>

                        <div class="form-actions-end">
                            <button type="submit" class="btn btn-primary btn-md">
                                <i data-lucide="send" aria-hidden="true"></i>
                                <span class="btn-label"><?= $verificationStatus === 'rejected' ? 'Ajukan Ulang Verifikasi' : 'Kirim Pengajuan Verifikasi' ?></span>
                            </button>
                        </div>
                    </form>
                <?php endif; ?>

                <?php if ($verificationHistory !== []): ?>
                    <div class="cm-subsection">
                        <div class="cm-subsection-head">
                            <h3 class="cm-subsection-title">Riwayat Pengajuan</h3>
                            <span class="cm-subsection-count"><?= count($verificationHistory) ?> pengajuan</span>
                        </div>
                        <div class="cm-history-list">
                            <?php foreach ($verificationHistory as $item): ?>
                                <?php
                                $itemStatus = (string) ($item['status'] ?? 'pending');
                                $itemMeta = $submissionMeta[$itemStatus] ?? ['label' => ucfirst($itemStatus), 'variant' => 'neutral', 'icon' => 'clock'];
                                ?>
                                <div class="cm-history-row">
                                    <span class="icon-tile icon-tile-sm" aria-hidden="true"><i data-lucide="<?= e((string) $itemMeta['icon']) ?>"></i></span>
                                    <div class="cm-history-copy">
                                        <strong>Pengajuan #<?= (int) ($item['id'] ?? 0) ?></strong>
                                        <span>
                                            Dikirim <?= e(tanggal_indonesia(isset($item['submitted_at']) ? (string) $item['submitted_at'] : null, true)) ?>
                                            <?php if (!empty($item['reviewed_at'])): ?>
                                                &middot; ditinjau <?= e(tanggal_indonesia((string) $item['reviewed_at'], true)) ?>
                                            <?php endif; ?>
                                        </span>
                                        <?php if (trim((string) ($item['review_note'] ?? '')) !== ''): ?>
                                            <p class="cm-history-note">Catatan admin: <?= e((string) $item['review_note']) ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="cm-history-side">
                                        <?= render_component('badge', [
                                            'label' => (string) $itemMeta['label'],
                                            'variant' => (string) $itemMeta['variant'],
                                            'icon' => (string) $itemMeta['icon'],
                                        ]) ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>
