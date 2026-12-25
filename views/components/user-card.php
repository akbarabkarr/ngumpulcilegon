<?php
/**
 * Komponen kartu pengguna untuk hasil Global Search.
 * Hanya menampilkan informasi publik: nama, avatar, bio, kecamatan,
 * dan status penyelenggara.
 *
 * Properti:
 * - $userResult (array) hasil GlobalSearchService::presentUser()
 */
$userResult = is_array($userResult ?? null) ? $userResult : [];
$name = (string) ($userResult['name'] ?? 'Pengguna');
$profileUrl = (string) ($userResult['profile_url'] ?? '#');
$avatarUrl = (string) ($userResult['avatar_url'] ?? '');
$initial = (string) ($userResult['initial'] ?? mb_strtoupper(mb_substr($name, 0, 1)));
$bio = (string) ($userResult['bio_excerpt'] ?? '');
$districtName = (string) ($userResult['district_name'] ?? '');
$joinedLabel = (string) ($userResult['joined_label'] ?? '');
$isVerified = !empty($userResult['organizer_verified']);
$organizerUrl = (string) ($userResult['organizer_url'] ?? '');
?>
<article class="sr-card sr-card-user">
    <a class="sr-user-avatar" href="<?= e($profileUrl) ?>" aria-label="Lihat profil <?= e($name) ?>">
        <?php if ($avatarUrl !== ''): ?>
            <img src="<?= e($avatarUrl) ?>" alt="Foto profil <?= e($name) ?>" loading="lazy">
        <?php else: ?>
            <span class="sr-user-initial" aria-hidden="true"><?= e($initial) ?></span>
        <?php endif; ?>
    </a>

    <div class="sr-card-body">
        <div class="sr-card-tags">
            <span class="sr-tag">
                <i data-lucide="user-round" aria-hidden="true"></i>
                Pengguna
            </span>
            <?php if ($isVerified): ?>
                <span class="sr-tag is-verified">
                    <i data-lucide="shield-check" aria-hidden="true"></i>
                    Penyelenggara Terverifikasi
                </span>
            <?php endif; ?>
        </div>

        <h3 class="sr-card-title">
            <a href="<?= e($profileUrl) ?>"><?= e($name) ?></a>
        </h3>

        <?php if ($bio !== ''): ?>
            <p class="sr-card-desc"><?= e($bio) ?></p>
        <?php endif; ?>

        <div class="sr-card-meta">
            <?php if ($districtName !== ''): ?>
                <span><i data-lucide="map-pin" aria-hidden="true"></i> Kec. <?= e($districtName) ?></span>
            <?php endif; ?>
            <?php if ($joinedLabel !== ''): ?>
                <span><i data-lucide="calendar" aria-hidden="true"></i> Bergabung <?= e($joinedLabel) ?></span>
            <?php endif; ?>
        </div>

        <div class="sr-card-actions">
            <a href="<?= e($profileUrl) ?>" class="sr-link-btn">
                <span>Lihat Profil</span>
                <i data-lucide="arrow-right" aria-hidden="true"></i>
            </a>
            <?php if ($organizerUrl !== ''): ?>
                <a href="<?= e($organizerUrl) ?>" class="sr-link-btn is-secondary">
                    <span>Profil Penyelenggara</span>
                    <i data-lucide="external-link" aria-hidden="true"></i>
                </a>
            <?php endif; ?>
        </div>
    </div>
</article>
