<?php
/**
 * Halaman profil publik pengguna (tujuan hasil pencarian kategori Pengguna).
 * Hanya menampilkan informasi publik: nama, avatar, bio, kecamatan,
 * status penyelenggara, dan ringkasan event publik.
 *
 * Variabel: $profile, $eventStats, $isSelf
 */
$profile = is_array($profile ?? null) ? $profile : [];
$eventStats = is_array($eventStats ?? null) ? $eventStats : ['total' => 0, 'upcoming' => 0];
$isSelf = !empty($isSelf);

$name = (string) ($profile['name'] ?? 'Pengguna');
$profileUrl = (string) ($profile['profile_url'] ?? '#');
$avatarUrl = (string) ($profile['avatar_url'] ?? '');
$initial = (string) ($profile['initial'] ?? mb_strtoupper(mb_substr($name, 0, 1)));
$bio = trim((string) ($profile['bio'] ?? ''));
$districtName = (string) ($profile['district_name'] ?? '');
$joinedLabel = (string) ($profile['joined_label'] ?? '');
$organizerUrl = (string) ($profile['organizer_url'] ?? '');
$organizationName = (string) ($profile['organization_name'] ?? '');
$isVerified = !empty($profile['organizer_verified']);
$organizerVerification = (string) ($profile['organizer_verification'] ?? '');
?>

<div class="page-shell is-narrow public-user-shell">
    <div class="event-detail-topbar">
        <a href="<?= e(url('/cari?type=pengguna')) ?>" class="event-detail-back">
            <i data-lucide="arrow-left" aria-hidden="true"></i>
            <span>Cari Pengguna</span>
        </a>
    </div>

    <section class="profile-hero public-user-hero" aria-labelledby="public-user-name">
        <div class="profile-cover" aria-hidden="true"></div>
        <div class="profile-hero-body">
            <div class="profile-avatar public-user-avatar">
                <?php if ($avatarUrl !== ''): ?>
                    <img src="<?= e($avatarUrl) ?>" alt="Foto profil <?= e($name) ?>">
                <?php else: ?>
                    <span class="public-user-initial" aria-hidden="true"><?= e($initial) ?></span>
                <?php endif; ?>
            </div>

            <div class="profile-identity">
                <div class="profile-name-row">
                    <h1 id="public-user-name" class="profile-name"><?= e($name) ?></h1>
                    <?php if ($isVerified): ?>
                        <?= render_component('badge', [
                            'label' => 'Penyelenggara Terverifikasi',
                            'variant' => 'success',
                            'icon' => 'shield-check',
                        ]) ?>
                    <?php endif; ?>
                </div>

                <?php if ($districtName !== ''): ?>
                    <div class="profile-meta">
                        <span class="meta-chip">
                            <i data-lucide="map-pin" aria-hidden="true"></i>
                            <span>Kec. <?= e($districtName) ?></span>
                        </span>
                        <?php if ($joinedLabel !== ''): ?>
                            <span class="meta-chip">
                                <i data-lucide="calendar" aria-hidden="true"></i>
                                <span>Bergabung <?= e($joinedLabel) ?></span>
                            </span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="profile-actions">
                <?php if ($isSelf): ?>
                    <?= render_component('button', [
                        'label' => 'Profil Saya',
                        'href' => url('/profil'),
                        'variant' => 'primary',
                        'icon' => 'settings',
                    ]) ?>
                <?php elseif ($organizerUrl !== ''): ?>
                    <?= render_component('button', [
                        'label' => 'Profil Penyelenggara',
                        'href' => $organizerUrl,
                        'variant' => 'secondary',
                        'icon' => 'building-2',
                    ]) ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <div class="profile-grid public-user-grid">
        <section class="card profile-card" aria-labelledby="public-user-bio-title">
            <div class="profile-card-head">
                <span class="profile-card-icon" aria-hidden="true"><i data-lucide="user-round"></i></span>
                <div>
                    <h2 id="public-user-bio-title" class="profile-card-title">Tentang Pengguna</h2>
                    <p class="profile-card-subtitle">Informasi publik yang dibagikan pengguna.</p>
                </div>
            </div>
            <div class="profile-card-body">
                <?php if ($bio !== ''): ?>
                    <p class="public-user-bio"><?= nl2br(e($bio)) ?></p>
                <?php else: ?>
                    <p class="public-user-bio is-empty">Pengguna ini belum menulis bio.</p>
                <?php endif; ?>
            </div>
        </section>

        <section class="card profile-card" aria-labelledby="public-user-info-title">
            <div class="profile-card-head">
                <span class="profile-card-icon" aria-hidden="true"><i data-lucide="info"></i></span>
                <div>
                    <h2 id="public-user-info-title" class="profile-card-title">Aktivitas Publik</h2>
                    <p class="profile-card-subtitle">Data faktual dari event yang sudah terbit.</p>
                </div>
            </div>
            <div class="profile-card-body">
                <div class="info-list">
                    <div class="info-row">
                        <span class="info-label">Event Publik</span>
                        <span class="info-value"><?= e((string) (int) ($eventStats['total'] ?? 0)) ?> event</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Event Akan Datang</span>
                        <span class="info-value"><?= e((string) (int) ($eventStats['upcoming'] ?? 0)) ?> event</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Status Penyelenggara</span>
                        <span class="info-value">
                            <?php if ($organizerUrl !== ''): ?>
                                <?= e($organizationName !== '' ? $organizationName : 'Penyelenggara') ?>
                                <?= $isVerified ? ' (Terverifikasi)' : ($organizerVerification === 'pending' ? ' (Menunggu Verifikasi)' : '') ?>
                            <?php else: ?>
                                Belum memiliki profil penyelenggara
                            <?php endif; ?>
                        </span>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>
