<?php
/**
 * Kartu komunitas untuk direktori, profil, dan daftar pengelolaan.
 *
 * Properti:
 * - $community (array) data komunitas hasil query Community
 * - $showStatus (bool) tampilkan status publikasi (untuk pengelola/admin)
 */
use App\Services\CommunityService;

$community = is_array($community ?? null) ? $community : [];
$showStatus = !empty($showStatus ?? false);

$verificationMeta = is_array($verificationMeta ?? null) ? $verificationMeta : CommunityService::verificationMeta();
$name = trim((string) ($community['name'] ?? 'Komunitas'));
$name = $name !== '' ? $name : 'Komunitas';
$slug = (string) ($community['slug'] ?? '');
$detailUrl = url('/komunitas/' . rawurlencode($slug));
$categoryName = (string) ($community['category_name'] ?? 'Komunitas');
$categoryIcon = preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($community['category_icon'] ?? ''))) ?: 'users-round';
$districtName = (string) ($community['district_name'] ?? '');
$shortDescription = trim((string) ($community['short_description'] ?? ''));
$membersCount = (int) ($community['members_count'] ?? 0);
$eventsCount = (int) ($community['events_count'] ?? 0);
$verificationStatus = (string) ($community['verification_status'] ?? 'unverified');
$isVerified = $verificationStatus === 'approved';
$isFeatured = (int) ($community['is_featured'] ?? 0) === 1;
$isActive = (string) ($community['status'] ?? 'active') === 'active';
$cover = trim((string) ($community['cover'] ?? ''));
$coverUrl = $cover !== '' ? url($cover) : '';
?>
<article class="cm-card">
    <div class="cm-card-cover<?= $coverUrl === '' ? ' is-placeholder' : '' ?>" aria-hidden="true">
        <?php if ($coverUrl !== ''): ?>
            <img src="<?= e($coverUrl) ?>" alt="" loading="lazy">
        <?php else: ?>
            <span class="cm-card-cover-icon"><i data-lucide="<?= e($categoryIcon) ?>"></i></span>
            <span class="cm-card-cover-pattern"></span>
        <?php endif; ?>
        <?php if ($isFeatured): ?>
            <span class="cm-featured-tag"><i data-lucide="sparkles" aria-hidden="true"></i> Unggulan</span>
        <?php endif; ?>
    </div>

    <div class="cm-card-body">
        <div class="cm-card-main">
            <div class="cm-card-logo">
                <?= render_component('community-logo', ['community' => $community, 'size' => 'md']) ?>
            </div>

            <div class="cm-card-heading">
                <div class="cm-card-badges">
                    <span class="cm-category-pill">
                        <i data-lucide="<?= e($categoryIcon) ?>" aria-hidden="true"></i>
                        <?= e($categoryName) ?>
                    </span>
                    <?php if ($isVerified): ?>
                        <?= render_component('badge', [
                            'label' => 'Terverifikasi',
                            'variant' => 'success',
                            'icon' => 'shield-check',
                            'class' => 'cm-verified-badge',
                        ]) ?>
                    <?php endif; ?>
                    <?php if ($showStatus && !$isActive): ?>
                        <?= render_component('badge', [
                            'label' => 'Nonaktif',
                            'variant' => 'warning',
                            'icon' => 'pause-circle',
                        ]) ?>
                    <?php endif; ?>
                </div>

                <h3 class="cm-card-title">
                    <a href="<?= e($detailUrl) ?>"><?= e($name) ?></a>
                </h3>

                <?php if ($districtName !== ''): ?>
                    <p class="cm-card-location">
                        <i data-lucide="map-pin" aria-hidden="true"></i>
                        <span>Kec. <?= e($districtName) ?>, Kota Cilegon</span>
                    </p>
                <?php endif; ?>
            </div>
        </div>

        <p class="cm-card-desc"><?= e($shortDescription !== '' ? $shortDescription : 'Komunitas warga Kota Cilegon.') ?></p>

        <div class="cm-card-stats">
            <span class="cm-card-stat">
                <i data-lucide="users" aria-hidden="true"></i>
                <span><strong><?= e(number_format($membersCount, 0, ',', '.')) ?></strong> anggota</span>
            </span>
            <?php if ($eventsCount > 0): ?>
                <span class="cm-card-stat">
                    <i data-lucide="calendar-days" aria-hidden="true"></i>
                    <span><strong><?= e(number_format($eventsCount, 0, ',', '.')) ?></strong> event</span>
                </span>
            <?php endif; ?>
        </div>

        <div class="cm-card-foot">
            <a href="<?= e($detailUrl) ?>" class="btn btn-primary btn-md btn-block">
                <span class="btn-label">Lihat Komunitas</span>
                <i data-lucide="arrow-right" class="btn-icon-right" aria-hidden="true"></i>
            </a>
        </div>
    </div>
</article>
