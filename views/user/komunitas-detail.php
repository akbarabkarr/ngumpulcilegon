<?php
/**
 * Halaman detail komunitas.
 *
 * Variabel: $community, $detail, $verificationMeta, $memberStatusMeta,
 *           $socialPlatforms, $socialLinks, $isManager, $user
 */
$community = is_array($community ?? null) ? $community : [];
$detail = is_array($detail ?? null) ? $detail : [];
$verificationMeta = is_array($verificationMeta ?? null) ? $verificationMeta : [];
$memberStatusMeta = is_array($memberStatusMeta ?? null) ? $memberStatusMeta : [];
$socialPlatforms = is_array($socialPlatforms ?? null) ? $socialPlatforms : [];
$socialLinks = is_array($socialLinks ?? null) ? $socialLinks : [];

$slug = (string) ($community['slug'] ?? '');
$name = trim((string) ($community['name'] ?? 'Komunitas'));
$name = $name !== '' ? $name : 'Komunitas';
$communityUrl = url('/komunitas/' . rawurlencode($slug));
$manageUrl = url('/komunitas/' . rawurlencode($slug) . '/kelola');
$communityEventUrl = url('/event/buat?komunitas=' . rawurlencode($slug));

$categoryName = (string) ($community['category_name'] ?? 'Komunitas');
$categoryIcon = preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($community['category_icon'] ?? ''))) ?: 'users-round';
$districtName = (string) ($community['district_name'] ?? '');
$shortDescription = trim((string) ($community['short_description'] ?? ''));
$description = trim((string) ($community['description'] ?? ''));
$foundedYear = isset($community['founded_year']) && $community['founded_year'] !== null ? (int) $community['founded_year'] : 0;
$activityLocation = trim((string) ($community['activity_location'] ?? ''));
$contact = trim((string) ($community['contact'] ?? ''));
$membershipInfo = trim((string) ($community['membership_info'] ?? ''));
$membersCount = (int) ($community['members_count'] ?? 0);
$eventsCount = (int) ($community['events_count'] ?? 0);
$verificationStatus = (string) ($community['verification_status'] ?? 'unverified');
$statusMeta = $verificationMeta[$verificationStatus] ?? ['label' => 'Belum Terverifikasi', 'variant' => 'neutral', 'icon' => 'shield', 'hint' => ''];
$cover = trim((string) ($community['cover'] ?? ''));
$coverUrl = $cover !== '' ? url($cover) : '';
$isFeatured = (int) ($community['is_featured'] ?? 0) === 1;
$managerName = trim((string) ($community['manager_name'] ?? 'Pengelola'));
$managerName = $managerName !== '' ? $managerName : 'Pengelola';
$createdLabel = tanggal_indonesia(isset($community['created_at']) ? (string) $community['created_at'] : null);
$verifiedLabel = !empty($community['verified_at']) ? tanggal_indonesia((string) $community['verified_at']) : '';

$isManager = !empty($isManager) || !empty($detail['isManager']);
$membership = is_array($detail['membership'] ?? null) ? $detail['membership'] : null;
$membershipStatus = (string) ($membership['status'] ?? '');
$membershipRole = (string) ($membership['role'] ?? '');
$membershipMeta = $memberStatusMeta[$membershipStatus] ?? null;
$membershipNote = trim((string) ($membership['review_note'] ?? ''));
$requestedLabel = $membership !== null ? tanggal_indonesia(isset($membership['created_at']) ? (string) $membership['created_at'] : null) : '';
$joinedLabel = $membership !== null && !empty($membership['joined_at']) ? tanggal_indonesia((string) $membership['joined_at']) : '';

$members = is_array($detail['members'] ?? null) ? $detail['members'] : [];
$events = is_array($detail['events'] ?? null) ? $detail['events'] : [];
$announcements = is_array($detail['announcements'] ?? null) ? $detail['announcements'] : [];
$latestVerification = is_array($detail['latestVerification'] ?? null) ? $detail['latestVerification'] : null;
$pendingMembersCount = (int) ($detail['pendingMembersCount'] ?? 0);

$isPendingMember = !$isManager && $membership !== null && $membershipStatus === 'pending';
$isApprovedMember = !$isManager && $membership !== null && $membershipStatus === 'approved';
$wasRejected = !$isManager && $membership !== null && $membershipStatus === 'rejected';
$wasCancelled = !$isManager && $membership !== null && $membershipStatus === 'cancelled';
$canJoin = !$isManager && !$isPendingMember && !$isApprovedMember;
$defaultMembershipInfo = 'Ajukan permintaan bergabung, lalu tunggu persetujuan pengelola komunitas. Setelah disetujui, Anda dapat mengikuti kabar dan kegiatan komunitas.';
?>
<div class="page-shell cm-shell cm-detail-shell">
    <div class="cm-detail-topbar">
        <a href="<?= e(url('/komunitas')) ?>" class="cm-detail-back">
            <i data-lucide="arrow-left" aria-hidden="true"></i>
            <span>Direktori Komunitas</span>
        </a>

        <div class="cm-detail-topbar-actions">
            <?php if ($isManager): ?>
                <a href="<?= e($manageUrl) ?>" class="btn btn-secondary btn-sm">
                    <i data-lucide="settings-2" aria-hidden="true"></i>
                    <span class="btn-label">Kelola Komunitas</span>
                </a>
                <a href="<?= e($communityEventUrl) ?>" class="btn btn-primary btn-sm">
                    <i data-lucide="calendar-plus" aria-hidden="true"></i>
                    <span class="btn-label">Buat Event</span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ((string) ($community['status'] ?? 'active') !== 'active'): ?>
        <div class="alert alert-warning cm-detail-notice" role="status">
            <i data-lucide="pause-circle" aria-hidden="true"></i>
            <div>
                <p class="alert-title">Komunitas sedang nonaktif</p>
                <p>Komunitas ini tidak tampil di direktori publik. Halaman ini hanya dapat diakses oleh pengelola dan admin.</p>
            </div>
        </div>
    <?php endif; ?>

    <section class="cm-detail-hero" aria-labelledby="cm-detail-title">
        <div class="cm-detail-cover<?= $coverUrl === '' ? ' is-placeholder' : '' ?>" aria-hidden="true">
            <?php if ($coverUrl !== ''): ?>
                <img src="<?= e($coverUrl) ?>" alt="">
            <?php else: ?>
                <span class="cm-detail-cover-icon"><i data-lucide="<?= e($categoryIcon) ?>"></i></span>
                <span class="cm-detail-cover-pattern"></span>
            <?php endif; ?>
        </div>

        <div class="cm-detail-hero-body">
            <div class="cm-detail-logo">
                <?= render_component('community-logo', ['community' => $community, 'size' => 'xl']) ?>
            </div>

            <div class="cm-detail-identity">
                <div class="cm-detail-badges">
                    <span class="cm-category-pill">
                        <i data-lucide="<?= e($categoryIcon) ?>" aria-hidden="true"></i>
                        <?= e($categoryName) ?>
                    </span>
                    <?= render_component('badge', [
                        'label' => (string) $statusMeta['label'],
                        'variant' => (string) $statusMeta['variant'],
                        'icon' => (string) $statusMeta['icon'],
                    ]) ?>
                    <?php if ($isFeatured): ?>
                        <?= render_component('badge', ['label' => 'Unggulan', 'variant' => 'primary', 'icon' => 'sparkles']) ?>
                    <?php endif; ?>
                    <?php if ($isManager): ?>
                        <?= render_component('badge', ['label' => 'Anda Pengelola', 'variant' => 'info', 'icon' => 'shield']) ?>
                    <?php elseif ($isApprovedMember): ?>
                        <?= render_component('badge', ['label' => 'Anggota', 'variant' => 'success', 'icon' => 'user-check']) ?>
                    <?php endif; ?>
                </div>

                <h1 id="cm-detail-title" class="cm-detail-title"><?= e($name) ?></h1>
                <p class="cm-detail-desc"><?= e($shortDescription) ?></p>

                <div class="cm-detail-meta">
                    <?php if ($districtName !== ''): ?>
                        <span class="cm-meta-chip">
                            <i data-lucide="map-pin" aria-hidden="true"></i>
                            Kec. <?= e($districtName) ?>
                        </span>
                    <?php endif; ?>
                    <?php if ($foundedYear > 0): ?>
                        <span class="cm-meta-chip">
                            <i data-lucide="calendar" aria-hidden="true"></i>
                            Berdiri sejak <?= $foundedYear ?>
                        </span>
                    <?php endif; ?>
                    <span class="cm-meta-chip">
                        <i data-lucide="users" aria-hidden="true"></i>
                        <?= e(number_format($membersCount, 0, ',', '.')) ?> anggota
                    </span>
                    <span class="cm-meta-chip">
                        <i data-lucide="calendar-days" aria-hidden="true"></i>
                        <?= e(number_format($eventsCount, 0, ',', '.')) ?> event
                    </span>
                </div>
            </div>
        </div>
    </section>

    <nav class="cm-detail-tabs" aria-label="Bagian komunitas">
        <a href="#tentang"><i data-lucide="info" aria-hidden="true"></i> Tentang</a>
        <a href="#aktivitas"><i data-lucide="megaphone" aria-hidden="true"></i> Aktivitas</a>
        <a href="#event"><i data-lucide="calendar-days" aria-hidden="true"></i> Event</a>
        <a href="#anggota"><i data-lucide="users" aria-hidden="true"></i> Anggota</a>
        <a href="#keanggotaan"><i data-lucide="user-plus" aria-hidden="true"></i> Keanggotaan</a>
    </nav>

    <div class="cm-detail-grid">
        <div class="cm-detail-main">
            <section class="card profile-card cm-panel" id="tentang" aria-labelledby="cm-about-title">
                <div class="profile-card-head">
                    <span class="profile-card-icon" aria-hidden="true"><i data-lucide="align-left"></i></span>
                    <div>
                        <h2 id="cm-about-title" class="profile-card-title">Tentang Komunitas</h2>
                        <p class="profile-card-subtitle">Profil dan informasi umum komunitas.</p>
                    </div>
                </div>
                <div class="profile-card-body">
                    <p class="cm-prose"><?= nl2br(e($description)) ?></p>

                    <dl class="cm-info-grid">
                        <div class="cm-info-item">
                            <dt>Kategori</dt>
                            <dd>
                                <span class="cm-info-inline">
                                    <i data-lucide="<?= e($categoryIcon) ?>" aria-hidden="true"></i>
                                    <?= e($categoryName) ?>
                                </span>
                            </dd>
                        </div>
                        <div class="cm-info-item">
                            <dt>Kecamatan</dt>
                            <dd><?= e($districtName !== '' ? 'Kec. ' . $districtName : 'Belum dicantumkan') ?>, Kota Cilegon</dd>
                        </div>
                        <div class="cm-info-item">
                            <dt>Tahun Berdiri</dt>
                            <dd><?= $foundedYear > 0 ? $foundedYear : 'Belum dicantumkan' ?></dd>
                        </div>
                        <div class="cm-info-item">
                            <dt>Lokasi Kegiatan</dt>
                            <dd><?= e($activityLocation !== '' ? $activityLocation : 'Belum dicantumkan') ?></dd>
                        </div>
                        <div class="cm-info-item">
                            <dt>Status Verifikasi</dt>
                            <dd>
                                <?= render_component('badge', [
                                    'label' => (string) $statusMeta['label'],
                                    'variant' => (string) $statusMeta['variant'],
                                    'icon' => (string) $statusMeta['icon'],
                                ]) ?>
                            </dd>
                        </div>
                        <div class="cm-info-item">
                            <dt>Pengelola Utama</dt>
                            <dd><?= e($managerName) ?></dd>
                        </div>
                    </dl>
                </div>
            </section>

            <section class="card profile-card cm-panel" id="aktivitas" aria-labelledby="cm-activity-title">
                <div class="profile-card-head">
                    <span class="profile-card-icon" aria-hidden="true"><i data-lucide="megaphone"></i></span>
                    <div>
                        <h2 id="cm-activity-title" class="profile-card-title">Aktivitas Komunitas</h2>
                        <p class="profile-card-subtitle">Kabar, pengumuman, dan kegiatan terbaru dari pengelola.</p>
                    </div>
                </div>
                <div class="profile-card-body">
                    <?php if ($announcements === []): ?>
                        <div class="cm-inline-empty">
                            <span class="cm-inline-empty-icon" aria-hidden="true"><i data-lucide="megaphone"></i></span>
                            <div>
                                <p class="cm-inline-empty-title">Belum ada aktivitas atau pengumuman</p>
                                <p class="cm-inline-empty-desc">Pengumuman dan kabar kegiatan komunitas akan tampil di bagian ini.</p>
                            </div>
                            <?php if ($isManager): ?>
                                <a href="<?= e($manageUrl . '#pengumuman') ?>" class="btn btn-secondary btn-sm">
                                    <i data-lucide="plus" aria-hidden="true"></i>
                                    <span class="btn-label">Kirim Pengumuman</span>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="cm-announcement-list">
                            <?php foreach ($announcements as $announcement): ?>
                                <?php $pinned = (int) ($announcement['is_pinned'] ?? 0) === 1; ?>
                                <article class="cm-announcement">
                                    <div class="cm-announcement-head">
                                        <div class="cm-announcement-heading">
                                            <h3 class="cm-announcement-title"><?= e((string) ($announcement['title'] ?? 'Pengumuman')) ?></h3>
                                            <p class="cm-announcement-meta">
                                                <span><i data-lucide="user-round" aria-hidden="true"></i> <?= e((string) ($announcement['author_name'] ?? 'Pengelola')) ?></span>
                                                <span><i data-lucide="clock" aria-hidden="true"></i> <?= e(tanggal_indonesia((string) ($announcement['created_at'] ?? ''), true)) ?></span>
                                            </p>
                                        </div>
                                        <?php if ($pinned): ?>
                                            <?= render_component('badge', ['label' => 'Disematkan', 'variant' => 'primary', 'icon' => 'pin']) ?>
                                        <?php endif; ?>
                                    </div>
                                    <p class="cm-announcement-body"><?= nl2br(e((string) ($announcement['body'] ?? ''))) ?></p>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <section class="card profile-card cm-panel" id="event" aria-labelledby="cm-event-title">
                <div class="profile-card-head">
                    <span class="profile-card-icon" aria-hidden="true"><i data-lucide="calendar-days"></i></span>
                    <div>
                        <h2 id="cm-event-title" class="profile-card-title">Event Komunitas</h2>
                        <p class="profile-card-subtitle">Kegiatan komunitas yang terdaftar di sistem event NGUMPULCILEGON.</p>
                    </div>
                </div>
                <div class="profile-card-body">
                    <?php if ($events === []): ?>
                        <div class="cm-inline-empty">
                            <span class="cm-inline-empty-icon" aria-hidden="true"><i data-lucide="calendar-x"></i></span>
                            <div>
                                <p class="cm-inline-empty-title">Belum ada event komunitas</p>
                                <p class="cm-inline-empty-desc">Event yang diterbitkan pengelola akan tampil di sini.</p>
                            </div>
                            <?php if ($isManager): ?>
                                <a href="<?= e($communityEventUrl) ?>" class="btn btn-primary btn-sm">
                                    <i data-lucide="calendar-plus" aria-hidden="true"></i>
                                    <span class="btn-label">Buat Event Komunitas</span>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="cm-event-grid">
                            <?php foreach ($events as $eventItem): ?>
                                <?= render_component('event-card', [
                                    'event' => $eventItem,
                                    'saved' => !empty($eventItem['is_saved']),
                                ]) ?>
                            <?php endforeach; ?>
                        </div>
                        <?php if ($isManager): ?>
                            <div class="cm-section-foot">
                                <a href="<?= e($communityEventUrl) ?>" class="btn btn-secondary btn-sm">
                                    <i data-lucide="calendar-plus" aria-hidden="true"></i>
                                    <span class="btn-label">Buat Event Komunitas Baru</span>
                                </a>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </section>

            <section class="card profile-card cm-panel" id="anggota" aria-labelledby="cm-members-title">
                <div class="profile-card-head">
                    <span class="profile-card-icon" aria-hidden="true"><i data-lucide="users"></i></span>
                    <div>
                        <h2 id="cm-members-title" class="profile-card-title">Anggota Komunitas</h2>
                        <p class="profile-card-subtitle"><?= e(number_format($membersCount, 0, ',', '.')) ?> anggota aktif terdaftar.</p>
                    </div>
                    <?php if ($isManager): ?>
                        <a href="<?= e($manageUrl . '#anggota') ?>" class="cm-head-link">
                            <span>Kelola Anggota</span>
                            <i data-lucide="arrow-up-right" aria-hidden="true"></i>
                        </a>
                    <?php endif; ?>
                </div>
                <div class="profile-card-body">
                    <?php if ($members === []): ?>
                        <p class="cm-muted-note">Belum ada anggota aktif yang ditampilkan.</p>
                    <?php else: ?>
                        <div class="cm-member-grid">
                            <?php foreach ($members as $member): ?>
                                <?php $memberIsManager = (string) ($member['role'] ?? 'member') === 'manager'; ?>
                                <div class="cm-member-row">
                                    <?= render_component('avatar', ['user' => $member, 'size' => 'sm']) ?>
                                    <div class="cm-member-copy">
                                        <strong><?= e((string) ($member['name'] ?? 'Anggota')) ?></strong>
                                        <span>
                                            <?= e($memberIsManager ? 'Pengelola' : 'Anggota') ?>
                                            <?php if (!empty($member['joined_at'])): ?>
                                                &middot; bergabung <?= e(tanggal_indonesia((string) $member['joined_at'])) ?>
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                    <?php if ($memberIsManager): ?>
                                        <span class="cm-member-role" title="Pengelola"><i data-lucide="shield" aria-hidden="true"></i></span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </div>

        <aside class="cm-detail-side">
            <section class="card profile-card cm-panel cm-membership-card" id="keanggotaan" aria-labelledby="cm-membership-title">
                <div class="profile-card-head">
                    <span class="profile-card-icon" aria-hidden="true"><i data-lucide="user-plus"></i></span>
                    <div>
                        <h2 id="cm-membership-title" class="profile-card-title">Informasi Keanggotaan</h2>
                        <p class="profile-card-subtitle">Status dan cara bergabung.</p>
                    </div>
                </div>
                <div class="profile-card-body">
                    <div class="cm-membership-summary">
                        <span class="cm-membership-count"><strong><?= e(number_format($membersCount, 0, ',', '.')) ?></strong> anggota aktif</span>
                        <?php if ($isManager): ?>
                            <?= render_component('badge', ['label' => 'Pengelola', 'variant' => 'primary', 'icon' => 'shield']) ?>
                        <?php elseif ($isPendingMember): ?>
                            <?= render_component('badge', ['label' => 'Menunggu Persetujuan', 'variant' => 'warning', 'icon' => 'clock']) ?>
                        <?php elseif ($isApprovedMember): ?>
                            <?= render_component('badge', ['label' => 'Anggota Aktif', 'variant' => 'success', 'icon' => 'check-circle-2']) ?>
                        <?php endif; ?>
                    </div>

                    <p class="cm-membership-info"><?= nl2br(e($membershipInfo !== '' ? $membershipInfo : $defaultMembershipInfo)) ?></p>

                    <?php if ($isManager): ?>
                        <div class="alert alert-info cm-compact-alert" role="status">
                            <i data-lucide="shield" aria-hidden="true"></i>
                            <div>
                                <p class="alert-title">Anda pengelola komunitas ini</p>
                                <p>Kelola informasi, anggota, pengumuman, verifikasi, dan event komunitas.</p>
                            </div>
                        </div>
                        <?php if ($pendingMembersCount > 0): ?>
                            <div class="alert alert-warning cm-compact-alert" role="status">
                                <i data-lucide="user-round-plus" aria-hidden="true"></i>
                                <div>
                                    <p class="alert-title"><?= $pendingMembersCount ?> permintaan bergabung menunggu</p>
                                    <p>Tinjau dan setujui atau tolak permintaan anggota baru.</p>
                                </div>
                            </div>
                        <?php endif; ?>
                        <div class="cm-action-stack">
                            <a href="<?= e($manageUrl) ?>" class="btn btn-primary btn-md btn-block">
                                <i data-lucide="settings-2" aria-hidden="true"></i>
                                <span class="btn-label">Kelola Komunitas</span>
                            </a>
                            <a href="<?= e($manageUrl . '#anggota') ?>" class="btn btn-secondary btn-md btn-block">
                                <i data-lucide="users" aria-hidden="true"></i>
                                <span class="btn-label">Kelola Anggota<?= $pendingMembersCount > 0 ? ' (' . $pendingMembersCount . ')' : '' ?></span>
                            </a>
                        </div>
                    <?php elseif ($isPendingMember): ?>
                        <div class="cm-membership-note">
                            <p>Permintaan bergabung dikirim <?= e($requestedLabel) ?>. Pengelola komunitas akan meninjau permintaan Anda.</p>
                            <?php if (!empty($membership['message'])): ?>
                                <p class="cm-membership-message">Pesan Anda: "<?= e((string) $membership['message']) ?>"</p>
                            <?php endif; ?>
                        </div>
                        <form method="POST"
                              action="<?= e(url('/komunitas/' . rawurlencode($slug) . '/batal')) ?>"
                              data-confirm="Batalkan permintaan bergabung dengan komunitas ini?"
                              data-confirm-title="Batalkan Permintaan"
                              data-confirm-label="Ya, Batalkan">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-secondary btn-md btn-block">
                                <i data-lucide="x" aria-hidden="true"></i>
                                <span class="btn-label">Batalkan Permintaan</span>
                            </button>
                        </form>
                    <?php elseif ($isApprovedMember): ?>
                        <div class="cm-membership-note is-success">
                            <p><i data-lucide="check-circle-2" aria-hidden="true"></i> Anda terdaftar sebagai <?= e($membershipRole === 'manager' ? 'pengelola' : 'anggota') ?> sejak <?= e($joinedLabel !== '' ? $joinedLabel : '-') ?>.</p>
                        </div>
                        <form method="POST"
                              action="<?= e(url('/komunitas/' . rawurlencode($slug) . '/keluar')) ?>"
                              data-confirm="Keluar dari komunitas ini? Anda dapat mengajukan bergabung kembali nanti."
                              data-confirm-title="Keluar dari Komunitas"
                              data-confirm-label="Ya, Keluar">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-danger btn-md btn-block">
                                <i data-lucide="log-out" aria-hidden="true"></i>
                                <span class="btn-label">Keluar dari Komunitas</span>
                            </button>
                        </form>
                    <?php else: ?>
                        <?php if ($wasRejected): ?>
                            <div class="alert alert-danger cm-compact-alert" role="alert">
                                <i data-lucide="x-circle" aria-hidden="true"></i>
                                <div>
                                    <p class="alert-title">Permintaan sebelumnya ditolak</p>
                                    <?php if ($membershipNote !== ''): ?>
                                        <p>Catatan pengelola: <?= e($membershipNote) ?></p>
                                    <?php else: ?>
                                        <p>Anda dapat mengajukan bergabung kembali dengan pesan yang lebih jelas.</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php elseif ($wasCancelled): ?>
                            <p class="cm-muted-note">Keanggotaan atau permintaan sebelumnya telah dibatalkan. Anda dapat mengajukan bergabung kembali.</p>
                        <?php endif; ?>

                        <?php if ($canJoin): ?>
                            <form method="POST" action="<?= e(url('/komunitas/' . rawurlencode($slug) . '/gabung')) ?>" class="form-stack cm-join-form" data-loading-form>
                                <?= csrf_field() ?>
                                <div class="form-group">
                                    <label class="form-label" for="cm-join-message">
                                        <span>Pesan untuk pengelola <span class="cm-optional">(opsional)</span></span>
                                        <span class="form-counter" id="cm-join-message-counter" aria-live="polite"></span>
                                    </label>
                                    <textarea id="cm-join-message"
                                              name="message"
                                              class="form-control"
                                              rows="3"
                                              maxlength="300"
                                              data-char-counter="cm-join-message-counter"
                                              placeholder="Ceritakan singkat alasan ingin bergabung..."></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary btn-md btn-block">
                                    <i data-lucide="user-plus" aria-hidden="true"></i>
                                    <span class="btn-label">Ajukan Bergabung</span>
                                </button>
                            </form>
                            <p class="cm-membership-footnote">Permintaan akan ditinjau oleh pengelola komunitas sebelum Anda resmi menjadi anggota.</p>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </section>

            <section class="card profile-card cm-panel" aria-labelledby="cm-contact-title">
                <div class="profile-card-head">
                    <span class="profile-card-icon" aria-hidden="true"><i data-lucide="contact-round"></i></span>
                    <div>
                        <h2 id="cm-contact-title" class="profile-card-title">Kontak &amp; Media Sosial</h2>
                        <p class="profile-card-subtitle">Hubungi atau ikuti kabar komunitas.</p>
                    </div>
                </div>
                <div class="profile-card-body">
                    <div class="cm-contact-block">
                        <span class="cm-contact-label">Kontak</span>
                        <p class="cm-contact-value"><?= e($contact !== '' ? $contact : 'Belum dicantumkan') ?></p>
                    </div>

                    <?php if ($socialLinks === []): ?>
                        <p class="cm-muted-note">Belum ada tautan media sosial yang dicantumkan.</p>
                    <?php else: ?>
                        <div class="cm-social-list">
                            <?php foreach ($socialLinks as $platform => $link): ?>
                                <?php
                                $platformMeta = $socialPlatforms[$platform] ?? ['label' => ucfirst((string) $platform), 'icon' => 'link'];
                                $platformIcon = preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($platformMeta['icon'] ?? 'link'))) ?: 'link';
                                $linkString = trim((string) $link);
                                if ($linkString === '') {
                                    continue;
                                }
                                ?>
                                <a href="<?= e($linkString) ?>"
                                   class="cm-social-link"
                                   target="_blank"
                                   rel="noopener noreferrer nofollow">
                                    <span class="cm-social-icon" aria-hidden="true"><i data-lucide="<?= e($platformIcon) ?>"></i></span>
                                    <span class="cm-social-name"><?= e((string) ($platformMeta['label'] ?? ucfirst((string) $platform))) ?></span>
                                    <i data-lucide="external-link" class="cm-social-external" aria-hidden="true"></i>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <section class="card profile-card cm-panel" aria-labelledby="cm-verification-title">
                <div class="profile-card-head">
                    <span class="profile-card-icon" aria-hidden="true"><i data-lucide="shield-check"></i></span>
                    <div>
                        <h2 id="cm-verification-title" class="profile-card-title">Status Verifikasi</h2>
                        <p class="profile-card-subtitle">Peninjauan oleh admin NGUMPULCILEGON.</p>
                    </div>
                </div>
                <div class="profile-card-body">
                    <div class="cm-verification-status">
                        <?= render_component('badge', [
                            'label' => (string) $statusMeta['label'],
                            'variant' => (string) $statusMeta['variant'],
                            'icon' => (string) $statusMeta['icon'],
                        ]) ?>
                        <?php if ($verificationStatus === 'approved' && $verifiedLabel !== ''): ?>
                            <span class="cm-verified-date">Sejak <?= e($verifiedLabel) ?></span>
                        <?php endif; ?>
                    </div>
                    <p class="cm-muted-note"><?= e((string) ($statusMeta['hint'] ?? '')) ?></p>

                    <?php if ($verificationStatus === 'rejected' && $latestVerification !== null && trim((string) ($latestVerification['review_note'] ?? '')) !== ''): ?>
                        <div class="alert alert-danger cm-compact-alert" role="alert">
                            <i data-lucide="shield-x" aria-hidden="true"></i>
                            <div>
                                <p class="alert-title">Catatan admin</p>
                                <p><?= e((string) $latestVerification['review_note']) ?></p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($isManager && in_array($verificationStatus, ['unverified', 'rejected'], true)): ?>
                        <a href="<?= e($manageUrl . '#verifikasi') ?>" class="btn btn-primary btn-md btn-block">
                            <i data-lucide="shield-plus" aria-hidden="true"></i>
                            <span class="btn-label">Ajukan Verifikasi</span>
                        </a>
                    <?php elseif ($isManager && $verificationStatus === 'pending'): ?>
                        <a href="<?= e($manageUrl . '#verifikasi') ?>" class="btn btn-secondary btn-md btn-block">
                            <i data-lucide="clock" aria-hidden="true"></i>
                            <span class="btn-label">Lihat Status Pengajuan</span>
                        </a>
                    <?php endif; ?>

                    <p class="cm-membership-footnote">Komunitas terdaftar sejak <?= e($createdLabel) ?>.</p>
                </div>
            </section>
        </aside>
    </div>
</div>
