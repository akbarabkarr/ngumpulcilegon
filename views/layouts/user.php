<?php
/**
 * Layout halaman pengguna yang sudah login.
 *
 * - Top navigation (desktop & tablet): logo, Peta, Jelajahi, Buat Event, Notifikasi, Profil.
 * - Bottom navigation (mobile): Beranda, Jelajahi, Buat Event, Aktivitas, Profil.
 * - Tanpa sidebar permanen.
 *
 * Variabel: $title, $content, $user, $activeNav
 */

use App\Core\Auth;
use App\Models\Notification;

$user = is_array($user ?? null) ? $user : (Auth::user() ?? []);
$activeNav = (string) ($activeNav ?? 'peta');
$metaDescription = $metaDescription ?? 'NGUMPULCILEGON — platform kegiatan warga Kota Cilegon.';
$mainClass = trim((string) ($mainClass ?? ''));

$unreadCount = isset($user['id']) ? Notification::unreadCountForUser((int) $user['id']) : 0;
$unreadLabel = $unreadCount > 99 ? '99+' : (string) $unreadCount;
$isAdmin = Auth::isAdmin();

$desktopNav = [
    ['key' => 'peta', 'label' => 'Peta', 'href' => '/peta', 'icon' => 'map'],
    ['key' => 'jelajahi', 'label' => 'Jelajahi', 'href' => '/jelajahi', 'icon' => 'compass'],
    ['key' => 'buat', 'label' => 'Buat Event', 'href' => '/event/buat', 'icon' => 'circle-plus'],
];

$bottomNav = [
    ['key' => 'peta', 'label' => 'Beranda', 'href' => '/peta', 'icon' => 'map', 'center' => false],
    ['key' => 'jelajahi', 'label' => 'Jelajahi', 'href' => '/jelajahi', 'icon' => 'compass', 'center' => false],
    ['key' => 'buat', 'label' => 'Buat Event', 'href' => '/event/buat', 'icon' => 'plus', 'center' => true],
    ['key' => 'aktivitas', 'label' => 'Aktivitas', 'href' => '/aktivitas', 'icon' => 'activity', 'center' => false],
    ['key' => 'profil', 'label' => 'Profil', 'href' => '/profil', 'icon' => 'user-round', 'center' => false],
];

$accountActive = in_array($activeNav, ['profil', 'aktivitas', 'saya', 'tersimpan', 'laporan'], true);

require __DIR__ . '/_head.php';
?>
<body class="min-h-full bg-surface font-sans text-ink antialiased selection:bg-highlight selection:text-ink">
    <a class="skip-link" href="#konten">Lewati ke konten utama</a>

    <div class="app-shell">
        <header class="topbar">
            <div class="topbar-inner">
                <a href="<?= e(url('/peta')) ?>" class="brand" aria-label="NGUMPULCILEGON — Peta Kegiatan">
                    <span class="brand-mark" aria-hidden="true">
                        <img src="<?= e(asset('icons/favicon.png')) ?>" alt="">
                    </span>
                    <span class="brand-text">
                        <span class="brand-name">NGUMPULCILEGON</span>
                        <span class="brand-sub">Kota Cilegon, Banten</span>
                    </span>
                </a>

                <nav class="nav-links" aria-label="Navigasi utama">
                    <?php foreach ($desktopNav as $item): ?>
                        <?php $isActive = $activeNav === $item['key']; ?>
                        <a href="<?= e(url($item['href'])) ?>"
                           class="nav-link<?= $isActive ? ' is-active' : '' ?>"
                           <?= $isActive ? 'aria-current="page"' : '' ?>>
                            <i data-lucide="<?= e($item['icon']) ?>" aria-hidden="true"></i>
                            <span><?= e($item['label']) ?></span>
                        </a>
                    <?php endforeach; ?>
                </nav>

                <div class="nav-actions">
                    <a href="<?= e(url('/notifikasi')) ?>"
                       class="nav-icon-btn<?= $activeNav === 'notifikasi' ? ' is-active' : '' ?>"
                       aria-label="Notifikasi<?= $unreadCount > 0 ? ', ' . $unreadCount . ' belum dibaca' : '' ?>"
                       <?= $activeNav === 'notifikasi' ? 'aria-current="page"' : '' ?>>
                        <i data-lucide="bell" aria-hidden="true"></i>
                        <?php if ($unreadCount > 0): ?>
                            <span class="nav-count" aria-hidden="true"><?= e($unreadLabel) ?></span>
                        <?php endif; ?>
                    </a>

                    <div class="dropdown" data-dropdown>
                        <button type="button"
                                class="nav-user-btn<?= $accountActive ? ' is-active' : '' ?>"
                                data-dropdown-toggle
                                aria-haspopup="menu"
                                aria-expanded="false"
                                aria-controls="user-menu"
                                aria-label="Menu akun <?= e((string) ($user['name'] ?? 'Pengguna')) ?>">
                            <?= render_component('avatar', ['user' => $user, 'size' => 'sm']) ?>
                            <span class="nav-user-name"><?= e((string) ($user['name'] ?? 'Pengguna')) ?></span>
                            <i data-lucide="chevron-down" class="nav-user-chevron" aria-hidden="true"></i>
                        </button>

                        <div id="user-menu" class="dropdown-menu" data-dropdown-menu role="menu" aria-label="Menu akun">
                            <div class="dropdown-header">
                                <?= render_component('avatar', ['user' => $user, 'size' => 'md']) ?>
                                <div class="dropdown-header-copy">
                                    <p class="dropdown-name"><?= e((string) ($user['name'] ?? 'Pengguna')) ?></p>
                                    <p class="dropdown-email"><?= e((string) ($user['email'] ?? '')) ?></p>
                                </div>
                            </div>

                            <div class="dropdown-divider"></div>

                            <?php
                            $profileMenu = [
                                ['key' => 'profil', 'label' => 'Profil Saya', 'href' => '/profil', 'icon' => 'user-round'],
                                ['key' => 'aktivitas', 'label' => 'Aktivitas', 'href' => '/aktivitas', 'icon' => 'activity'],
                                ['key' => 'saya', 'label' => 'Event Saya', 'href' => '/event/saya', 'icon' => 'calendar-plus'],
                                ['key' => 'tersimpan', 'label' => 'Event Tersimpan', 'href' => '/event/tersimpan', 'icon' => 'bookmark'],
                                ['key' => 'laporan', 'label' => 'Laporan Saya', 'href' => '/laporan', 'icon' => 'flag'],
                            ];
                            ?>
                            <?php foreach ($profileMenu as $menuItem): ?>
                                <?php $isMenuActive = $activeNav === $menuItem['key']; ?>
                                <a href="<?= e(url($menuItem['href'])) ?>"
                                   class="dropdown-item<?= $isMenuActive ? ' is-active' : '' ?>"
                                   role="menuitem"
                                   <?= $isMenuActive ? 'aria-current="page"' : '' ?>>
                                    <i data-lucide="<?= e($menuItem['icon']) ?>" aria-hidden="true"></i>
                                    <span><?= e($menuItem['label']) ?></span>
                                </a>
                            <?php endforeach; ?>
                            <?php if ($isAdmin): ?>
                                <a href="<?= e(url('/admin')) ?>" class="dropdown-item" role="menuitem">
                                    <i data-lucide="shield" aria-hidden="true"></i>
                                    <span>Dashboard Admin</span>
                                </a>
                            <?php endif; ?>

                            <div class="dropdown-divider"></div>

                            <button type="button" class="dropdown-item dropdown-item-danger" role="menuitem" data-modal-open="logout-modal">
                                <i data-lucide="log-out" aria-hidden="true"></i>
                                <span>Keluar</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <main id="konten" class="user-main<?= $mainClass !== '' ? ' ' . e($mainClass) : '' ?>">
            <?= $content ?>
        </main>

        <nav class="bottom-nav" aria-label="Navigasi bawah">
            <?php foreach ($bottomNav as $item): ?>
                <?php $isActive = $activeNav === $item['key']; ?>
                <a href="<?= e(url($item['href'])) ?>"
                   class="bottom-nav-item<?= $item['center'] ? ' is-center' : '' ?><?= $isActive ? ' is-active' : '' ?>"
                   <?= $isActive ? 'aria-current="page"' : '' ?>>
                    <span class="bottom-nav-icon" aria-hidden="true">
                        <i data-lucide="<?= e($item['icon']) ?>"></i>
                    </span>
                    <span><?= e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>

    <dialog id="logout-modal" class="modal modal-sm" aria-labelledby="logout-modal-title" aria-describedby="logout-modal-desc">
        <div class="modal-card logout-card">
            <div class="logout-head">
                <span class="logout-badge" aria-hidden="true">
                    <i data-lucide="log-out"></i>
                </span>
                <button type="button" class="logout-close" data-modal-close aria-label="Tutup dialog">
                    <i data-lucide="x" aria-hidden="true"></i>
                </button>
            </div>

            <div class="logout-media" aria-hidden="true">
                <?= render_component('badi', [
                    'variant' => 'question',
                    'decorative' => true,
                    'loading' => 'eager',
                ]) ?>
            </div>

            <div class="logout-body">
                <h2 id="logout-modal-title" class="logout-title">Keluar dari akun?</h2>
                <p id="logout-modal-desc" class="logout-desc">Masuk lagi dengan Google untuk lanjut.</p>

                <div class="logout-actions">
                    <?= render_component('button', [
                        'label' => 'Batal',
                        'variant' => 'secondary',
                        'attrs' => 'data-modal-close',
                    ]) ?>

                    <form method="POST" action="<?= e(url('/logout')) ?>" data-loading-form>
                        <?= csrf_field() ?>
                        <?= render_component('button', [
                            'label' => 'Keluar',
                            'type' => 'submit',
                            'variant' => 'danger',
                            'icon' => 'log-out',
                        ]) ?>
                    </form>
                </div>
            </div>
        </div>
    </dialog>

    <?php if (flash('welcome_modal')): ?>
        <?= render_component('welcome-modal', ['name' => (string) ($user['name'] ?? '')]) ?>
    <?php endif; ?>

    <?= render_component('confirm-modal') ?>

    <?= render_component('permission-modal') ?>

    <?= render_component('toast-region') ?>

    <script src="<?= e(asset('js/permissions.js')) ?>"></script>
</body>
</html>
