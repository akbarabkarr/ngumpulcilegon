<?php
/**
 * Halaman Profil pengguna.
 * Menampilkan data akun Google, profil, ringkasan penyelenggara, dan modal edit profil.
 *
 * Variabel: $user, $summary, $errors
 */
$summary = is_array($summary ?? null) ? $summary : [];
$errors = is_array($errors ?? null) ? $errors : [];
$organizer = is_array($summary['organizer'] ?? null) ? $summary['organizer'] : null;
$joinedCommunities = is_array($joinedCommunities ?? null) ? $joinedCommunities : [];
$pendingCommunities = is_array($pendingCommunities ?? null) ? $pendingCommunities : [];

$name = trim((string) ($user['name'] ?? 'Pengguna'));
$bio = trim((string) ($user['bio'] ?? ''));
$avatarUser = is_array($user ?? null) ? $user : [];
$canDeleteAvatar = \App\Services\AvatarService::canDelete($avatarUser);
$avatarMaxBytes = (int) config('app.security.uploads.max_size', 2097152);
$joinedAt = isset($summary['joined_at']) ? (string) $summary['joined_at'] : (string) ($user['created_at'] ?? '');
$joinedLabel = tanggal_indonesia($joinedAt !== '' ? $joinedAt : null, false);

$oldName = (string) old('name', $name);
$oldBio = (string) old('bio', $bio);

$nameError = isset($errors['name']) ? (string) $errors['name'] : '';
$bioError = isset($errors['bio']) ? (string) $errors['bio'] : '';
$hasErrors = $nameError !== '' || $bioError !== '';

$verificationBadges = [
    'unverified' => ['Belum Terverifikasi', 'neutral', 'shield'],
    'pending' => ['Menunggu Verifikasi', 'warning', 'clock'],
    'approved' => ['Terverifikasi', 'success', 'shield-check'],
    'rejected' => ['Ditolak', 'danger', 'shield-x'],
];
$verificationStatus = (string) ($organizer['verification_status'] ?? 'unverified');
$verificationBadge = $verificationBadges[$verificationStatus] ?? $verificationBadges['unverified'];
$reputationStatus = (string) ($organizer['reputation_status'] ?? 'new');
$reputationLabel = $reputationStatus === 'good' ? 'Baik' : 'Baru';
$reputationVariant = $reputationStatus === 'good' ? 'success' : 'neutral';
?>
<div class="page-shell is-narrow profile-shell">
    <div class="page-heading">
        <div class="page-heading-copy">
            <h1>Profil Saya</h1>
        </div>
    </div>

    <section class="profile-hero" aria-labelledby="profile-name">
        <div class="profile-cover" aria-hidden="true"></div>

        <div class="profile-hero-body">
            <div class="profile-avatar">
                <div class="profile-avatar-media"
                     data-profile-avatar
                     data-badi-src="<?= e(asset('images/badi-welcome.png')) ?>"
                     data-has-avatar="<?= $canDeleteAvatar ? '1' : '0' ?>"
                     data-avatar-upload-url="<?= e(url('/profil/foto')) ?>"
                     data-avatar-delete-url="<?= e(url('/profil/foto/hapus')) ?>">
                    <?= render_component('avatar', ['user' => $user, 'size' => 'xl']) ?>
                </div>
                <button type="button"
                        class="profile-avatar-edit"
                        data-avatar-menu-toggle
                        aria-haspopup="menu"
                        aria-expanded="false"
                        aria-controls="avatar-menu"
                        aria-label="Ubah foto profil"
                        title="Ubah foto profil">
                    <i data-lucide="camera" aria-hidden="true"></i>
                </button>
            </div>

            <div class="profile-identity">
                <div class="profile-name-row">
                    <h2 id="profile-name" class="profile-name"><?= e($name) ?></h2>
                </div>

                <div class="profile-meta">
                    <span class="meta-chip">
                        <i data-lucide="calendar" aria-hidden="true"></i>
                        <span><?= e($joinedLabel !== '' ? 'Bergabung sejak ' . $joinedLabel : 'Waktu bergabung belum tersedia') ?></span>
                    </span>
                </div>

                <?php if ($bio !== ''): ?>
                    <p class="profile-bio"><?= nl2br(e($bio)) ?></p>
                <?php endif; ?>
            </div>

            <div class="profile-actions">
                <?= render_component('button', [
                    'label' => 'Edit Profil',
                    'variant' => 'primary',
                    'icon' => 'pencil',
                    'attrs' => 'data-modal-open="edit-profile-modal"',
                ]) ?>
                <?= render_component('button', [
                    'label' => 'Aktivitas',
                    'href' => url('/aktivitas'),
                    'variant' => 'secondary',
                    'icon' => 'activity',
                ]) ?>
            </div>
        </div>
    </section>

    <div id="avatar-menu" class="profile-avatar-menu" data-avatar-menu-list role="menu" aria-label="Opsi foto profil" hidden>
        <button type="button" class="profile-avatar-menu-item" role="menuitem" data-avatar-change>
            <i data-lucide="image-up" aria-hidden="true"></i>
            <span>Ganti</span>
        </button>
        <button type="button" class="profile-avatar-menu-item is-danger" role="menuitem" data-avatar-delete<?= $canDeleteAvatar ? '' : ' disabled' ?>>
            <i data-lucide="trash-2" aria-hidden="true"></i>
            <span>Hapus</span>
        </button>
    </div>
    <input type="file"
           id="avatar-file-inline"
           class="sr-only"
           accept="image/jpeg,image/png,image/webp"
           data-avatar-input
           data-max-size="<?= $avatarMaxBytes ?>"
           aria-label="Pilih foto profil baru">

    <div class="profile-grid">
        <section class="card profile-card" aria-labelledby="profile-organizer-title">
            <div class="profile-card-head">
                <span class="profile-card-icon" aria-hidden="true">
                    <i data-lucide="shield"></i>
                </span>
                <div>
                    <h2 id="profile-organizer-title" class="profile-card-title">Status Penyelenggara</h2>
                    <p class="profile-card-subtitle">Informasi organisasi dan verifikasi Anda.</p>
                </div>
            </div>

            <div class="profile-card-body">
                <?php if ($organizer === null): ?>
                    <?= render_component('empty-state', [
                        'compact' => true,
                        'variant' => 'empty',
                        'title' => 'Belum memiliki profil penyelenggara',
                        'actionHref' => url('/penyelenggara'),
                        'actionLabel' => 'Buat Profil Penyelenggara',
                        'actionIcon' => 'building-2',
                    ]) ?>
                <?php else: ?>
                    <div class="info-list">
                        <div class="info-row">
                            <span class="info-label">Nama Organisasi</span>
                            <span class="info-value"><?= e((string) ($organizer['organization_name'] ?? '-')) ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Jenis Organisasi</span>
                            <span class="info-value"><?= e((string) ($organizer['organization_type'] ?? '-') ?: '-') ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Status Verifikasi</span>
                            <span class="info-value">
                                <?= render_component('badge', [
                                    'label' => $verificationBadge[0],
                                    'variant' => $verificationBadge[1],
                                    'icon' => $verificationBadge[2],
                                ]) ?>
                            </span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Reputasi</span>
                            <span class="info-value">
                                <?= render_component('badge', [
                                    'label' => $reputationLabel,
                                    'variant' => $reputationVariant,
                                    'dot' => true,
                                ]) ?>
                            </span>
                        </div>
                    </div>
                    <?php if ($verificationStatus === 'rejected' && !empty($organizer['latest_verification']['review_note'])): ?>
                        <div class="alert alert-danger" role="alert" style="margin-top:0.85rem">
                            <i data-lucide="shield-x" aria-hidden="true"></i>
                            <div>
                                <p class="alert-title">Pengajuan verifikasi ditolak</p>
                                <p>Catatan admin: <?= e((string) $organizer['latest_verification']['review_note']) ?></p>
                            </div>
                        </div>
                    <?php endif; ?>
                    <div class="profile-actions" style="margin-top:0.9rem">
                        <?= render_component('button', [
                            'label' => 'Kelola Profil Penyelenggara',
                            'href' => url('/penyelenggara'),
                            'variant' => 'primary',
                            'icon' => 'shield',
                        ]) ?>
                        <a href="<?= e(url('/penyelenggara/' . (int) $organizer['id'])) ?>" class="btn btn-secondary btn-md">
                            <i data-lucide="external-link" aria-hidden="true"></i>
                            <span class="btn-label">Profil Publik</span>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </div>

    <section class="card profile-card cm-profile-card" aria-labelledby="profile-communities-title">
        <div class="profile-card-head">
            <span class="profile-card-icon" aria-hidden="true">
                <i data-lucide="users-round"></i>
            </span>
            <div>
                <h2 id="profile-communities-title" class="profile-card-title">Komunitas Saya</h2>
                <p class="profile-card-subtitle">Komunitas yang Anda ikuti dan permintaan bergabung yang sedang ditinjau.</p>
            </div>
            <a href="<?= e(url('/komunitas')) ?>" class="cm-head-link">
                <span>Cari Komunitas</span>
                <i data-lucide="arrow-up-right" aria-hidden="true"></i>
            </a>
        </div>
        <div class="profile-card-body">
            <?php if ($joinedCommunities === [] && $pendingCommunities === []): ?>
                <div class="cm-inline-empty">
                    <span class="cm-inline-empty-icon" aria-hidden="true"><i data-lucide="users-round"></i></span>
                    <div>
                        <p class="cm-inline-empty-title">Belum mengikuti komunitas</p>
                        <p class="cm-inline-empty-desc">Temukan komunitas warga Kota Cilegon sesuai minat dan kecamatanmu di direktori.</p>
                    </div>
                    <a href="<?= e(url('/komunitas')) ?>" class="btn btn-primary btn-sm">
                        <i data-lucide="compass" aria-hidden="true"></i>
                        <span class="btn-label">Jelajahi Komunitas</span>
                    </a>
                </div>
            <?php else: ?>
                <?php if ($pendingCommunities !== []): ?>
                    <div class="cm-subsection">
                        <div class="cm-subsection-head">
                            <h3 class="cm-subsection-title">Menunggu Persetujuan</h3>
                            <span class="cm-subsection-count"><?= count($pendingCommunities) ?> permintaan</span>
                        </div>
                        <div class="cm-profile-community-list">
                            <?php foreach ($pendingCommunities as $pendingCommunity): ?>
                                <?php $pendingSlug = (string) ($pendingCommunity['slug'] ?? ''); ?>
                                <a href="<?= e(url('/komunitas/' . rawurlencode($pendingSlug))) ?>" class="cm-profile-community-item">
                                    <?= render_component('community-logo', ['community' => $pendingCommunity, 'size' => 'sm']) ?>
                                    <div class="cm-profile-community-copy">
                                        <strong><?= e((string) ($pendingCommunity['name'] ?? 'Komunitas')) ?></strong>
                                        <span><?= e((string) ($pendingCommunity['category_name'] ?? 'Komunitas')) ?><?= !empty($pendingCommunity['district_name']) ? ' - ' . e((string) $pendingCommunity['district_name']) : '' ?></span>
                                    </div>
                                    <?= render_component('badge', ['label' => 'Menunggu Persetujuan', 'variant' => 'warning', 'icon' => 'clock']) ?>
                                    <i data-lucide="chevron-right" class="cm-profile-community-arrow" aria-hidden="true"></i>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($joinedCommunities !== []): ?>
                    <div class="cm-subsection">
                        <div class="cm-subsection-head">
                            <h3 class="cm-subsection-title">Komunitas yang Diikuti</h3>
                            <span class="cm-subsection-count"><?= count($joinedCommunities) ?> komunitas</span>
                        </div>
                        <div class="cm-profile-community-list">
                            <?php foreach ($joinedCommunities as $joinedCommunity): ?>
                                <?php
                                $joinedSlug = (string) ($joinedCommunity['slug'] ?? '');
                                $joinedVerified = (string) ($joinedCommunity['verification_status'] ?? 'unverified') === 'approved';
                                $joinedRole = (string) ($joinedCommunity['role'] ?? 'member') === 'manager';
                                ?>
                                <a href="<?= e(url('/komunitas/' . rawurlencode($joinedSlug))) ?>" class="cm-profile-community-item">
                                    <?= render_component('community-logo', ['community' => $joinedCommunity, 'size' => 'sm']) ?>
                                    <div class="cm-profile-community-copy">
                                        <strong><?= e((string) ($joinedCommunity['name'] ?? 'Komunitas')) ?></strong>
                                        <span><?= e((string) ($joinedCommunity['category_name'] ?? 'Komunitas')) ?><?= !empty($joinedCommunity['district_name']) ? ' - ' . e((string) $joinedCommunity['district_name']) : '' ?></span>
                                        <?php if (!empty($joinedCommunity['joined_at'])): ?>
                                            <small>Bergabung <?= e(tanggal_indonesia((string) $joinedCommunity['joined_at'])) ?></small>
                                        <?php endif; ?>
                                    </div>
                                    <div class="cm-profile-community-badges">
                                        <?php if ($joinedRole): ?>
                                            <?= render_component('badge', ['label' => 'Pengelola', 'variant' => 'primary', 'icon' => 'shield']) ?>
                                        <?php endif; ?>
                                        <?php if ($joinedVerified): ?>
                                            <?= render_component('badge', ['label' => 'Terverifikasi', 'variant' => 'success', 'icon' => 'shield-check']) ?>
                                        <?php endif; ?>
                                    </div>
                                    <i data-lucide="chevron-right" class="cm-profile-community-arrow" aria-hidden="true"></i>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>
</div>

<dialog id="edit-profile-modal"
        class="modal"
        aria-labelledby="edit-profile-title"
        aria-describedby="edit-profile-desc"
        <?= $hasErrors ? 'data-modal-auto-open' : '' ?>>
    <div class="modal-card profile-modal-card">
        <div class="profile-card-head profile-modal-head">
            <span class="profile-card-icon" aria-hidden="true">
                <i data-lucide="pencil"></i>
            </span>
            <div class="profile-modal-heading">
                <h2 id="edit-profile-title" class="profile-card-title">Edit Profil</h2>
                <p id="edit-profile-desc" class="profile-card-subtitle">Perbarui nama dan bio.</p>
            </div>
            <button type="button" class="modal-close-btn profile-modal-close" data-modal-close aria-label="Tutup dialog">
                <i data-lucide="x" aria-hidden="true"></i>
            </button>
        </div>

        <form method="POST" action="<?= e(url('/profil')) ?>" class="form-stack profile-modal-body" data-loading-form>
            <?= csrf_field() ?>
            <?= method_field('PATCH') ?>

            <div class="form-group">
                <label class="form-label" for="profile-name-input">
                    <span>Nama Lengkap <span class="form-required" aria-hidden="true">*</span></span>
                </label>
                <input type="text"
                       id="profile-name-input"
                       name="name"
                       class="form-control"
                       value="<?= e($oldName) ?>"
                       required
                       maxlength="120"
                       autocomplete="name"
                       <?= $nameError !== '' ? 'aria-invalid="true" aria-describedby="profile-name-error"' : '' ?>>
                <?php if ($nameError !== ''): ?>
                    <p class="form-error" id="profile-name-error"><?= e($nameError) ?></p>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="profile-bio-input">
                    <span>Bio</span>
                    <span class="form-counter" id="profile-bio-counter" aria-live="polite"></span>
                </label>
                <textarea id="profile-bio-input"
                          name="bio"
                          class="form-control"
                          rows="4"
                          maxlength="500"
                          placeholder="Ceritakan sedikit tentang diri atau komunitas Anda..."
                          data-char-counter="profile-bio-counter"
                          <?= $bioError !== '' ? 'aria-invalid="true" aria-describedby="profile-bio-error"' : '' ?>><?= e($oldBio) ?></textarea>
                <?php if ($bioError !== ''): ?>
                    <p class="form-error" id="profile-bio-error"><?= e($bioError) ?></p>
                <?php else: ?>
                    <p class="form-hint">Bio maksimal 500 karakter dan dapat dilihat oleh warga lain.</p>
                <?php endif; ?>
            </div>

            <div class="modal-actions">
                <?= render_component('button', [
                    'label' => 'Batal',
                    'type' => 'button',
                    'variant' => 'secondary',
                    'attrs' => 'data-modal-close',
                ]) ?>
                <?= render_component('button', [
                    'label' => 'Simpan Perubahan',
                    'type' => 'submit',
                    'variant' => 'primary',
                    'icon' => 'save',
                ]) ?>
            </div>
        </form>
    </div>
</dialog>

<dialog id="avatar-delete-modal"
        class="modal modal-sm confirm-modal avatar-delete-modal"
        aria-labelledby="avatar-delete-title">
    <div class="modal-card confirm-card">
        <button type="button" class="modal-close-btn confirm-close" data-modal-close aria-label="Tutup dialog">
            <i data-lucide="x" aria-hidden="true"></i>
        </button>

        <div class="confirm-media" aria-hidden="true">
            <?= render_component('badi', [
                'variant' => 'question',
                'decorative' => true,
            ]) ?>
        </div>

        <div class="confirm-body">
            <h2 id="avatar-delete-title" class="confirm-title">Yakin ingin menghapus foto profil kamu?</h2>

            <div class="confirm-actions">
                <button type="button" class="btn btn-secondary btn-md" data-modal-close>
                    <span class="btn-label">Batal</span>
                </button>
                <button type="button" class="btn btn-danger btn-md" data-avatar-delete-confirm>
                    <i data-lucide="trash-2" class="btn-icon-left" aria-hidden="true"></i>
                    <span class="btn-label">Ya, Hapus</span>
                </button>
            </div>
        </div>
    </div>
</dialog>

