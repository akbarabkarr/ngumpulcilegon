<?php
/**
 * Halaman Notifikasi pengguna.
 *
 * Variabel: $user, $notifications, $unreadCount
 */
$notifications = is_array($notifications ?? null) ? $notifications : [];
$unreadCount = (int) ($unreadCount ?? 0);

$typeMeta = [
    'event_approved' => ['icon' => 'calendar-check', 'tone' => 'primary'],
    'event_rejected' => ['icon' => 'calendar-x', 'tone' => 'danger'],
    'event_cancelled' => ['icon' => 'x-circle', 'tone' => 'danger'],
    'verification_approved' => ['icon' => 'badge-check', 'tone' => 'success'],
    'verification_rejected' => ['icon' => 'shield-x', 'tone' => 'danger'],
    'umkm_submitted' => ['icon' => 'send', 'tone' => 'primary'],
    'umkm_under_review' => ['icon' => 'search', 'tone' => 'primary'],
    'umkm_needs_revision' => ['icon' => 'triangle-alert', 'tone' => 'warning'],
    'umkm_approved' => ['icon' => 'badge-check', 'tone' => 'success'],
    'umkm_rejected' => ['icon' => 'x-circle', 'tone' => 'danger'],
    'report_resolved' => ['icon' => 'shield-check', 'tone' => 'success'],
    'report_dismissed' => ['icon' => 'flag', 'tone' => 'neutral'],
    'violation_confirmed' => ['icon' => 'shield-alert', 'tone' => 'warning'],
];
$defaultTypeMeta = ['icon' => 'bell', 'tone' => 'primary'];
?>
<div class="page-shell is-narrow notification-page">
    <header class="notification-page-head">
        <div class="notification-page-heading">
            <h1>Notifikasi</h1>
            <p class="notification-page-summary<?= $unreadCount === 0 ? ' is-clear' : '' ?>">
                <?php if ($unreadCount > 0): ?>
                    <span class="notification-summary-dot" aria-hidden="true"></span>
                    <span><?= e((string) $unreadCount) ?> belum dibaca</span>
                <?php else: ?>
                    <i data-lucide="check-circle-2" aria-hidden="true"></i>
                    <span>Semua sudah dibaca</span>
                <?php endif; ?>
            </p>
        </div>

        <?php if ($unreadCount > 0): ?>
            <form method="POST" action="<?= e(url('/notifikasi/baca')) ?>" class="notification-mark-all" data-loading-form>
                <?= csrf_field() ?>
                <?= render_component('button', [
                    'label' => 'Tandai Semua Dibaca',
                    'type' => 'submit',
                    'variant' => 'secondary',
                    'icon' => 'check-check',
                    'size' => 'sm',
                ]) ?>
            </form>
        <?php endif; ?>
    </header>

    <?php if ($notifications === []): ?>
        <section class="card notification-empty-card" aria-label="Daftar notifikasi">
            <div class="card-body">
                <?= render_component('empty-state', [
                    'compact' => true,
                    'variant' => 'empty',
                    'title' => 'Belum ada notifikasi',
                    'description' => 'Saat ada kabar tentang event yang Anda ikuti, event yang Anda buat, atau aktivitas akun, pemberitahuannya akan muncul di sini.',
                    'actionHref' => url('/peta'),
                    'actionLabel' => 'Buka Peta Kegiatan',
                    'actionIcon' => 'map',
                ]) ?>
            </div>
        </section>
    <?php else: ?>
        <section class="notification-list" aria-label="Daftar notifikasi">
            <?php foreach ($notifications as $notification): ?>
                <?php
                $isUnread = (int) ($notification['is_read'] ?? 0) === 0;
                $type = (string) ($notification['type'] ?? '');
                $meta = $typeMeta[$type] ?? $defaultTypeMeta;
                $createdAt = (string) ($notification['created_at'] ?? '');
                $relatedId = (int) ($notification['related_id'] ?? 0);
                $isUmkmNotification = str_starts_with($type, 'umkm_') && $relatedId > 0;
                $detailUrl = $isUmkmNotification ? url('/umkm/saya/' . $relatedId) : '';
                ?>
                <article class="notification-card<?= $isUnread ? ' is-unread' : '' ?>"
                         data-notification-id="<?= e((string) ($notification['id'] ?? '')) ?>">
                    <span class="notification-card-icon is-<?= e((string) $meta['tone']) ?>" aria-hidden="true">
                        <i data-lucide="<?= e((string) $meta['icon']) ?>"></i>
                    </span>

                    <div class="notification-card-body">
                        <div class="notification-card-head">
                            <h2 class="notification-card-title">
                                <?php if ($isUnread): ?>
                                    <span class="sr-only">Belum dibaca:</span>
                                <?php else: ?>
                                    <span class="sr-only">Sudah dibaca:</span>
                                <?php endif; ?>
                                <span><?= e((string) ($notification['title'] ?? 'Notifikasi')) ?></span>
                            </h2>

                            <?php if ($isUnread): ?>
                                <span class="notification-unread-badge">
                                    <span class="notification-dot" aria-hidden="true"></span>
                                    Belum dibaca
                                </span>
                            <?php endif; ?>
                        </div>

                        <p class="notification-card-message"><?= nl2br(e((string) ($notification['message'] ?? ''))) ?></p>

                        <p class="notification-card-time">
                            <i data-lucide="clock" aria-hidden="true"></i>
                            <time datetime="<?= e($createdAt) ?>">
                                <?= e(tanggal_indonesia($createdAt, true)) ?>
                            </time>
                        </p>

                        <?php if ($detailUrl !== ''): ?>
                            <a href="<?= e($detailUrl) ?>" class="btn btn-secondary btn-sm" style="margin-top:0.5rem">
                                <i data-lucide="arrow-right" class="btn-icon-left" aria-hidden="true"></i>
                                <span class="btn-label">Lihat Detail Pengajuan UMKM</span>
                            </a>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</div>
