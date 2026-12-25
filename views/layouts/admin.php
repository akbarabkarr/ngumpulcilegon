<?php
/**
 * Layout area admin dengan sidebar terpisah.
 *
 * Variabel: $user, $adminActive, $adminPendingCount, $siteSettings, $content.
 */
$useAdminCss = true;
$adminActive = (string) ($adminActive ?? 'dashboard');
$adminPendingCount = (int) ($adminPendingCount ?? 0);
$adminRejectedCount = (int) ($adminRejectedCount ?? 0);
$adminVerificationPendingCount = (int) ($adminVerificationPendingCount ?? 0);
$adminCommunityVerificationPendingCount = (int) ($adminCommunityVerificationPendingCount ?? 0);
$adminUmkmPendingCount = (int) ($adminUmkmPendingCount ?? 0);
$adminOpenReportCount = (int) ($adminOpenReportCount ?? 0);
$siteSettings = is_array($siteSettings ?? null) ? $siteSettings : [];
$siteName = trim((string) ($siteSettings['site_name'] ?? '')) ?: config('app.name');
$adminUser = is_array($user ?? null) ? $user : [];

$adminNavGroups = [
    [
        'label' => 'Utama',
        'items' => [
            ['key' => 'dashboard', 'label' => 'Overview', 'href' => '/admin', 'icon' => 'layout-dashboard'],
        ],
    ],
    [
        'label' => 'Moderasi & Pengawasan',
        'items' => [
            ['key' => 'events', 'label' => 'Semua Event', 'href' => '/admin/event', 'icon' => 'calendar-days'],
            ['key' => 'moderation', 'label' => 'Moderasi Konten', 'href' => '/admin/moderasi', 'icon' => 'shield-alert', 'badge' => $adminRejectedCount],
            ['key' => 'verifications', 'label' => 'Verifikasi', 'href' => '/admin/verifikasi', 'icon' => 'shield-check', 'badge' => $adminVerificationPendingCount],
            ['key' => 'community_verifications', 'label' => 'Verifikasi Komunitas', 'href' => '/admin/komunitas/verifikasi', 'icon' => 'badge-check', 'badge' => $adminCommunityVerificationPendingCount],
            ['key' => 'umkm_moderation', 'label' => 'Moderasi UMKM', 'href' => '/admin/umkm/pengajuan', 'icon' => 'store', 'badge' => $adminUmkmPendingCount],
            ['key' => 'reports', 'label' => 'Laporan', 'href' => '/admin/laporan', 'icon' => 'flag', 'badge' => $adminOpenReportCount],
        ],
    ],
    [
        'label' => 'Data & Pengguna',
        'items' => [
            ['key' => 'communities', 'label' => 'Komunitas', 'href' => '/admin/komunitas', 'icon' => 'users-round'],
            ['key' => 'categories', 'label' => 'Kategori', 'href' => '/admin/kategori', 'icon' => 'shapes'],
            ['key' => 'places', 'label' => 'Tempat', 'href' => '/admin/tempat', 'icon' => 'map-pin'],
            ['key' => 'place_categories', 'label' => 'Kategori Tempat', 'href' => '/admin/tempat/kategori', 'icon' => 'map'],
            ['key' => 'umkm', 'label' => 'UMKM', 'href' => '/admin/umkm', 'icon' => 'store'],
            ['key' => 'umkm_categories', 'label' => 'Kategori UMKM', 'href' => '/admin/umkm/kategori', 'icon' => 'tags'],
            ['key' => 'users', 'label' => 'Pengguna', 'href' => '/admin/pengguna', 'icon' => 'users'],
        ],
    ],
    [
        'label' => 'Sistem',
        'items' => [
            ['key' => 'logs', 'label' => 'Log Aktivitas', 'href' => '/admin/log-aktivitas', 'icon' => 'scroll-text'],
        ],
    ],
];

$adminCurrentLabel = 'Overview';

foreach ($adminNavGroups as $group) {
    foreach ($group['items'] as $item) {
        if ($adminActive === $item['key']) {
            $adminCurrentLabel = (string) $item['label'];
        }
    }
}

require __DIR__ . '/_head.php';
?>
<body class="admin-body">
    <a class="skip-link" href="#konten-admin">Lewati ke konten</a>

    <div class="admin-shell" data-admin-shell>
        <aside class="admin-sidebar" id="admin-sidebar" data-admin-sidebar aria-label="Navigasi admin">
            <div class="admin-sidebar-brand">
                <span class="admin-brand-mark" aria-hidden="true"><img src="<?= e(asset('icons/favicon.png')) ?>" alt=""></span>
                <div class="admin-brand-text">
                    <span class="admin-brand-name"><?= e($siteName) ?></span>
                    <span class="admin-brand-sub">Panel Admin</span>
                </div>
                <button type="button" class="admin-sidebar-close" data-admin-sidebar-close aria-label="Tutup menu admin">
                    <i data-lucide="x" aria-hidden="true"></i>
                </button>
            </div>

            <nav class="admin-nav" aria-label="Menu admin">
                <?php foreach ($adminNavGroups as $group): ?>
                    <div class="admin-nav-group">
                        <p class="admin-nav-label"><?= e((string) $group['label']) ?></p>
                        <?php foreach ($group['items'] as $item): ?>
                            <a class="admin-nav-link<?= $adminActive === $item['key'] ? ' is-active' : '' ?>"
                               href="<?= e(url($item['href'])) ?>"
                               <?= $adminActive === $item['key'] ? 'aria-current="page"' : '' ?>>
                                <i data-lucide="<?= e($item['icon']) ?>" aria-hidden="true"></i>
                                <span class="admin-nav-text"><?= e($item['label']) ?></span>
                                <?php if (!empty($item['badge'])): ?>
                                    <span class="admin-nav-badge"><?= (int) $item['badge'] ?></span>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </nav>

            <div class="admin-sidebar-foot">
                <div class="admin-sidebar-user">
                    <?= render_component('avatar', ['user' => $adminUser, 'size' => 'sm']) ?>
                    <div class="admin-sidebar-user-text">
                        <span class="admin-sidebar-user-name"><?= e((string) ($adminUser['name'] ?? 'Admin')) ?></span>
                        <span class="admin-sidebar-user-role">Administrator</span>
                    </div>
                </div>
                <form method="POST" action="<?= e(url('/logout')) ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="admin-logout-btn">
                        <i data-lucide="log-out" aria-hidden="true"></i>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        <button type="button" class="admin-sidebar-backdrop" data-admin-sidebar-close aria-label="Tutup menu admin" tabindex="-1"></button>

        <div class="admin-main">
            <header class="admin-topbar">
                <div class="admin-topbar-left">
                    <button type="button" class="admin-menu-btn" data-admin-sidebar-toggle aria-controls="admin-sidebar" aria-expanded="false" aria-label="Buka menu admin">
                        <i data-lucide="menu" aria-hidden="true"></i>
                    </button>
                    <div class="admin-topbar-heading">
                        <span class="admin-topbar-label">Area Administrasi</span>
                        <span class="admin-topbar-current"><?= e($adminCurrentLabel) ?></span>
                    </div>
                </div>
                <div class="admin-topbar-right">
                    <a class="admin-topbar-link" href="<?= e(url('/peta')) ?>">
                        <i data-lucide="external-link" aria-hidden="true"></i>
                        <span>Lihat Situs</span>
                    </a>
                </div>
            </header>

            <main class="admin-content" id="konten-admin">
                <?= $content ?>
            </main>

            <footer class="admin-footer">
                <span><?= e($siteName) ?> — Panel Admin</span>
            </footer>
        </div>
    </div>

    <?php if (flash('welcome_modal')): ?>
        <?= render_component('welcome-modal', ['name' => (string) ($adminUser['name'] ?? '')]) ?>
    <?php endif; ?>

    <?= render_component('confirm-modal') ?>

    <?= render_component('toast-region') ?>
</body>
</html>
