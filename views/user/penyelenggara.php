<?php
/**
 * Halaman Profil Penyelenggara milik pengguna.
 * Mengelola profil organisasi, mengajukan verifikasi dengan bukti pendukung,
 * melihat status verifikasi, riwayat pengajuan, dan reputasi faktual.
 *
 * Variabel: $profile, $districts, $organizationTypes, $verificationMeta,
 *           $submissionMeta, $errors, $verificationErrors
 */
$organizer = is_array($profile ?? null) ? $profile : null;
$districts = is_array($districts ?? null) ? $districts : [];
$organizationTypes = is_array($organizationTypes ?? null) ? $organizationTypes : [];
$verificationMeta = is_array($verificationMeta ?? null) ? $verificationMeta : [];
$submissionMeta = is_array($submissionMeta ?? null) ? $submissionMeta : [];
$errors = is_array($errors ?? null) ? $errors : [];
$verificationErrors = is_array($verificationErrors ?? null) ? $verificationErrors : [];

$verificationStatus = (string) ($organizer['verification_status'] ?? 'unverified');
$statusMeta = $verificationMeta[$verificationStatus] ?? ['label' => 'Belum Terverifikasi', 'variant' => 'neutral', 'icon' => 'shield', 'hint' => ''];
$reputation = is_array($organizer['reputation'] ?? null) ? $organizer['reputation'] : [
    'events_organized' => 0,
    'total_participants' => 0,
    'total_checkins' => 0,
    'cancellations' => 0,
    'confirmed_violations' => 0,
];
$reputationLabel = (string) ($organizer['reputation_label'] ?? 'new');
$pending = is_array($organizer['pending_verification'] ?? null) ? $organizer['pending_verification'] : null;
$latest = is_array($organizer['latest_verification'] ?? null) ? $organizer['latest_verification'] : null;
$history = is_array($organizer['verifications'] ?? null) ? $organizer['verifications'] : [];
$canSubmitVerification = $organizer !== null && $pending === null && in_array($verificationStatus, ['unverified', 'rejected'], true);

$oldName = (string) old('organization_name', $organizer['organization_name'] ?? '');
$oldType = (string) old('organization_type', $organizer['organization_type'] ?? '');
$oldContact = (string) old('contact', $organizer['contact'] ?? '');
$oldDescription = (string) old('description', $organizer['description'] ?? '');
$oldDistrict = (string) old('district_id', $organizer['district_id'] ?? '');

$fieldError = static function (string $key) use ($errors): string {
    return isset($errors[$key]) ? '<p class="form-error">' . e((string) $errors[$key]) . '</p>' : '';
};
?>
<div class="page-shell is-narrow organizer-shell">
    <div class="page-heading organizer-heading">
        <div class="page-heading-copy">
            <h1>Profil Penyelenggara</h1>
        </div>
        <div class="page-heading-actions">
            <a href="<?= e(url('/profil')) ?>" class="btn btn-secondary btn-md">
                <i data-lucide="arrow-left" aria-hidden="true"></i>
                <span class="btn-label">Profil Saya</span>
            </a>
            <?php if ($organizer !== null): ?>
                <a href="<?= e(url('/penyelenggara/' . (int) $organizer['id'])) ?>" class="btn btn-secondary btn-md">
                    <i data-lucide="external-link" aria-hidden="true"></i>
                    <span class="btn-label">Lihat Profil Publik</span>
                </a>
                <a href="<?= e(url('/event/saya')) ?>" class="btn btn-primary btn-md">
                    <i data-lucide="calendar-days" aria-hidden="true"></i>
                    <span class="btn-label">Event Saya</span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <section class="card organizer-status-card" aria-label="Status penyelenggara">
        <div class="organizer-status-head">
            <span class="organizer-status-icon" aria-hidden="true">
                <i data-lucide="<?= e((string) $statusMeta['icon']) ?>"></i>
            </span>
            <div class="organizer-status-badges">
                <?= render_component('badge', [
                    'label' => (string) $statusMeta['label'],
                    'variant' => (string) $statusMeta['variant'],
                    'icon' => (string) $statusMeta['icon'],
                ]) ?>
                <span class="badge <?= $reputationLabel === 'good' ? 'badge-success' : 'badge-neutral' ?> badge-dot">
                    Reputasi <?= $reputationLabel === 'good' ? 'Baik' : 'Baru' ?>
                </span>
            </div>
        </div>
        <?php if ($organizer === null): ?>
            <div class="organizer-status-body">
                <div class="alert alert-info" role="status">
                    <i data-lucide="info" aria-hidden="true"></i>
                    <div>
                        <p class="alert-title">Profil penyelenggara belum dibuat</p>
                        <p>Isi formulir di bawah untuk mendaftarkan organisasi atau komunitas Anda.</p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </section>

    <section class="card organizer-form-card" aria-labelledby="organizer-profile-title">
        <div class="profile-card-head">
            <span class="profile-card-icon" aria-hidden="true"><i data-lucide="building-2"></i></span>
            <div>
                <h2 id="organizer-profile-title" class="profile-card-title"><?= $organizer === null ? 'Buat Profil Penyelenggara' : 'Ubah Profil Penyelenggara' ?></h2>
                <p class="profile-card-subtitle">Informasi organisasi untuk halaman publik penyelenggara.</p>
            </div>
        </div>
        <div class="profile-card-body">
            <form method="POST" action="<?= e(url('/penyelenggara/profil')) ?>" class="form-stack" data-loading-form>
                <?= csrf_field() ?>

                <div class="form-group">
                    <label class="form-label" for="organizer-name">
                        <span>Nama Organisasi atau Komunitas <span class="form-required" aria-hidden="true">*</span></span>
                    </label>
                    <input type="text" id="organizer-name" name="organization_name" class="form-control" value="<?= e($oldName) ?>" required minlength="3" maxlength="150" autocomplete="organization" <?= isset($errors['organization_name']) ? 'aria-invalid="true"' : '' ?>>
                    <?= $fieldError('organization_name') ?>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="organizer-type">
                            <span>Jenis Organisasi <span class="form-required" aria-hidden="true">*</span></span>
                        </label>
                        <select id="organizer-type" name="organization_type" class="form-control" required <?= isset($errors['organization_type']) ? 'aria-invalid="true"' : '' ?>>
                            <option value="">Pilih jenis organisasi</option>
                            <?php foreach ($organizationTypes as $type): ?>
                                <option value="<?= e((string) $type) ?>" <?= $oldType === (string) $type ? 'selected' : '' ?>><?= e((string) $type) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= $fieldError('organization_type') ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="organizer-district">Kecamatan</label>
                        <select id="organizer-district" name="district_id" class="form-control" <?= isset($errors['district_id']) ? 'aria-invalid="true"' : '' ?>>
                            <option value="">Belum memilih kecamatan</option>
                            <?php foreach ($districts as $district): ?>
                                <?php $districtId = (string) ($district['id'] ?? ''); ?>
                                <option value="<?= e($districtId) ?>" <?= $oldDistrict !== '' && $oldDistrict === $districtId ? 'selected' : '' ?>>
                                    <?= e((string) ($district['name'] ?? '')) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?= $fieldError('district_id') ?>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="organizer-contact">
                        <span>Kontak Resmi <span class="form-required" aria-hidden="true">*</span></span>
                    </label>
                    <input type="text" id="organizer-contact" name="contact" class="form-control" value="<?= e($oldContact) ?>" required maxlength="150" placeholder="Contoh: WhatsApp 0812xxxx atau Instagram @komunitas" <?= isset($errors['contact']) ? 'aria-invalid="true"' : '' ?>>
                    <p class="form-hint">Ditampilkan di halaman event agar peserta dapat menghubungi penyelenggara.</p>
                    <?= $fieldError('contact') ?>
                </div>

                <div class="form-group">
                    <label class="form-label" for="organizer-description">
                        <span>Deskripsi Organisasi</span>
                        <span class="form-counter" id="organizer-description-counter" aria-live="polite"></span>
                    </label>
                    <textarea id="organizer-description" name="description" class="form-control" rows="4" maxlength="1000" placeholder="Ceritakan tujuan, fokus kegiatan, atau pengalaman komunitas Anda..." data-char-counter="organizer-description-counter" <?= isset($errors['description']) ? 'aria-invalid="true"' : '' ?>><?= e($oldDescription) ?></textarea>
                    <p class="form-hint">Maksimal 1000 karakter dan tampil di halaman publik penyelenggara.</p>
                    <?= $fieldError('description') ?>
                </div>

                <div class="form-actions-end">
                    <?= render_component('button', [
                        'label' => $organizer === null ? 'Simpan Profil' : 'Simpan Perubahan',
                        'type' => 'submit',
                        'variant' => 'primary',
                        'icon' => 'save',
                    ]) ?>
                </div>
            </form>
        </div>
    </section>

    <section class="card organizer-reputation-card" aria-labelledby="organizer-reputation-title">
        <div class="card-header">
            <div>
                <h2 id="organizer-reputation-title" class="card-title">Reputasi Penyelenggara</h2>
                <p class="card-subtitle">Data faktual kegiatan yang sudah berjalan.</p>
            </div>
        </div>
        <div class="card-body">
            <div class="reputation-grid">
                <div class="reputation-item">
                    <span class="reputation-icon" aria-hidden="true"><i data-lucide="calendar-check"></i></span>
                    <span class="reputation-value"><?= (int) $reputation['events_organized'] ?></span>
                    <span class="reputation-label">Event Terselenggara</span>
                </div>
                <div class="reputation-item">
                    <span class="reputation-icon" aria-hidden="true"><i data-lucide="users"></i></span>
                    <span class="reputation-value"><?= (int) $reputation['total_participants'] ?></span>
                    <span class="reputation-label">Total Peserta</span>
                </div>
                <div class="reputation-item">
                    <span class="reputation-icon" aria-hidden="true"><i data-lucide="user-check"></i></span>
                    <span class="reputation-value"><?= (int) $reputation['total_checkins'] ?></span>
                    <span class="reputation-label">Total Check-in</span>
                </div>
                <div class="reputation-item">
                    <span class="reputation-icon" aria-hidden="true"><i data-lucide="ban"></i></span>
                    <span class="reputation-value"><?= (int) $reputation['cancellations'] ?></span>
                    <span class="reputation-label">Event Dibatalkan</span>
                </div>
                <div class="reputation-item<?= (int) $reputation['confirmed_violations'] > 0 ? ' is-danger' : '' ?>">
                    <span class="reputation-icon" aria-hidden="true"><i data-lucide="shield-alert"></i></span>
                    <span class="reputation-value"><?= (int) $reputation['confirmed_violations'] ?></span>
                    <span class="reputation-label">Pelanggaran Terkonfirmasi</span>
                </div>
            </div>
        </div>
    </section>

    <section class="card organizer-verification-card" id="verifikasi" aria-labelledby="organizer-verification-title">
        <div class="profile-card-head">
            <span class="profile-card-icon" aria-hidden="true"><i data-lucide="shield-check"></i></span>
            <div>
                <h2 id="organizer-verification-title" class="profile-card-title">Pengajuan Verifikasi</h2>
                <p class="profile-card-subtitle">Unggah satu bukti pendukung. Bukti hanya dapat dilihat admin.</p>
            </div>
        </div>
        <div class="profile-card-body">
            <?php if ($organizer === null): ?>
                <div class="alert alert-info" role="status">
                    <i data-lucide="info" aria-hidden="true"></i>
                    <div>Simpan profil penyelenggara terlebih dahulu sebelum mengajukan verifikasi.</div>
                </div>
            <?php elseif ($pending !== null): ?>
                <div class="alert alert-warning" role="status">
                    <i data-lucide="clock" aria-hidden="true"></i>
                    <div>
                        <p class="alert-title">Pengajuan sedang ditinjau</p>
                        <p>Pengajuan dikirim <?= e(tanggal_indonesia($pending['submitted_at'] ?? null, true)) ?>. Formulir pengajuan baru tersedia setelah ada keputusan admin.</p>
                    </div>
                </div>
            <?php elseif ($verificationStatus === 'approved'): ?>
                <div class="alert alert-success" role="status">
                    <i data-lucide="shield-check" aria-hidden="true"></i>
                    <div>
                        <p class="alert-title">Sudah terverifikasi</p>
                        <p>Profil penyelenggara Anda sudah diverifikasi admin. Tidak perlu mengajukan verifikasi lagi.</p>
                    </div>
                </div>
            <?php else: ?>
                <?php if ($verificationStatus === 'rejected'): ?>
                    <div class="alert alert-danger" role="alert" style="margin-bottom:0.9rem">
                        <i data-lucide="shield-x" aria-hidden="true"></i>
                        <div>
                            <p class="alert-title">Pengajuan sebelumnya ditolak</p>
                            <p><?= e((string) ($latest['review_note'] ?? 'Periksa kembali data dan bukti pendukung.')) ?></p>
                            <?php if ($latest !== null && !empty($latest['reviewed_at'])): ?>
                                <p class="organizer-alert-meta">Ditinjau <?= e(tanggal_indonesia($latest['reviewed_at'] ?? null, true)) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="organizer-upload-note">
                    <p><strong>Bukti yang dapat diunggah:</strong> dokumen identitas organisasi, surat tugas, SK, surat izin, atau tangkapan layar resmi yang menunjukkan keberadaan dan aktivitas organisasi.</p>
                    <p>Format JPG, PNG, WEBP, atau PDF. Ukuran maksimal mengikuti batas unggah server (2 MB).</p>
                </div>

                <form method="POST" action="<?= e(url('/penyelenggara/verifikasi')) ?>" enctype="multipart/form-data" class="form-stack" data-loading-form>
                    <?= csrf_field() ?>

                    <div class="form-group">
                        <label class="form-label" for="verification-evidence">
                            <span>Bukti Pendukung <span class="form-required" aria-hidden="true">*</span></span>
                        </label>
                        <input type="file" id="verification-evidence" name="evidence" class="form-control form-file" required accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf" <?= isset($verificationErrors['evidence']) ? 'aria-invalid="true"' : '' ?>>
                        <?php if (isset($verificationErrors['evidence'])): ?>
                            <p class="form-error"><?= e((string) $verificationErrors['evidence']) ?></p>
                        <?php endif; ?>
                        <p class="form-hint">Satu file bukti pendukung yang jelas dan dapat diverifikasi admin.</p>
                    </div>

                    <div class="form-check">
                        <input type="checkbox" id="verification-confirm" name="confirm_truth" value="1" <?= isset($verificationErrors['confirm_truth']) ? 'aria-invalid="true"' : '' ?>>
                        <label for="verification-confirm">Saya menyatakan data profil dan bukti yang diunggah benar serta dapat dipertanggungjawabkan.</label>
                    </div>
                    <?php if (isset($verificationErrors['confirm_truth'])): ?>
                        <p class="form-error"><?= e((string) $verificationErrors['confirm_truth']) ?></p>
                    <?php endif; ?>

                    <div class="form-actions-end">
                        <?= render_component('button', [
                            'label' => $verificationStatus === 'rejected' ? 'Ajukan Ulang Verifikasi' : 'Kirim Pengajuan Verifikasi',
                            'type' => 'submit',
                            'variant' => 'primary',
                            'icon' => 'send',
                        ]) ?>
                    </div>
                </form>
            <?php endif; ?>

            <?php if ($history !== []): ?>
                <div class="organizer-history">
                    <h3 class="organizer-history-title">Riwayat Pengajuan</h3>
                    <div class="list-plain">
                        <?php foreach ($history as $item): ?>
                            <?php
                            $itemStatus = (string) ($item['status'] ?? 'pending');
                            $itemMeta = $submissionMeta[$itemStatus] ?? ['label' => ucfirst($itemStatus), 'variant' => 'neutral', 'icon' => 'clock'];
                            ?>
                            <div class="list-row">
                                <span class="icon-tile icon-tile-sm" aria-hidden="true"><i data-lucide="<?= e((string) $itemMeta['icon']) ?>"></i></span>
                                <div class="list-row-body">
                                    <p class="list-row-title">Pengajuan #<?= (int) ($item['id'] ?? 0) ?></p>
                                    <div class="list-row-meta">
                                        <span><i data-lucide="send" aria-hidden="true"></i> Dikirim <?= e(tanggal_indonesia($item['submitted_at'] ?? null, true)) ?></span>
                                        <?php if (!empty($item['reviewed_at'])): ?>
                                            <span><i data-lucide="calendar-check" aria-hidden="true"></i> Ditinjau <?= e(tanggal_indonesia((string) $item['reviewed_at'], true)) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (trim((string) ($item['review_note'] ?? '')) !== ''): ?>
                                        <p class="organizer-history-note">Catatan admin: <?= e((string) $item['review_note']) ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="list-row-side">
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
