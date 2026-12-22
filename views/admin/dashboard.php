<?php
/**
 * Overview dashboard admin.
 *
 * Variabel: $users, $events, $registrations, $checkins, $platform, $governance,
 * $moderation, $recent_rejected, $statusMeta, $registrationMeta.
 */
$statusMeta = is_array($statusMeta ?? null) ? $statusMeta : [];
$moderation = is_array($moderation ?? null) ? $moderation : [
    'forbidden_words' => 0,
    'rejected_total' => 0,
];
$recentRejected = is_array($recent_rejected ?? null) ? $recent_rejected : [];
$registrationMeta = is_array($registrationMeta ?? null) ? $registrationMeta : [];
$governance = is_array($governance ?? null) ? $governance : [
    'verifications_pending' => 0,
    'reports_open' => 0,
    'reports_pending' => 0,
];
?>

<div class="admin-page-head">
    <div>
        <h1>Overview Dashboard</h1>
        <p>Ringkasan pengguna, event, registrasi, dan moderasi konten otomatis NGUMPULCILEGON.</p>
    </div>
    <div class="admin-head-actions">
        <a class="btn btn-secondary btn-md" href="<?= e(url('/admin/event')) ?>">
            <i data-lucide="clipboard-list" aria-hidden="true"></i>
            <span class="btn-label">Daftar Event</span>
        </a>
    </div>
</div>

<div class="admin-stat-grid">
    <article class="admin-stat" data-tone="primary">
        <div class="admin-stat-top">
            <span class="admin-stat-icon" aria-hidden="true"><i data-lucide="users"></i></span>
        </div>
        <div class="admin-stat-value"><?= number_format((int) $users['total'], 0, ',', '.') ?></div>
        <div class="admin-stat-label">Total Pengguna</div>
    </article>

    <article class="admin-stat" data-tone="neutral">
        <div class="admin-stat-top">
            <span class="admin-stat-icon is-dark" aria-hidden="true"><i data-lucide="calendar-days"></i></span>
        </div>
        <div class="admin-stat-value"><?= number_format((int) $events['total'], 0, ',', '.') ?></div>
        <div class="admin-stat-label">Total Event</div>
    </article>

    <article class="admin-stat" data-tone="warning">
        <div class="admin-stat-top">
            <span class="admin-stat-icon is-warning" aria-hidden="true"><i data-lucide="shield-alert"></i></span>
        </div>
        <div class="admin-stat-value"><?= number_format((int) ($moderation['rejected_total'] ?? 0), 0, ',', '.') ?></div>
        <div class="admin-stat-label">Ditolak Otomatis</div>
    </article>

    <article class="admin-stat" data-tone="info">
        <div class="admin-stat-top">
            <span class="admin-stat-icon is-info" aria-hidden="true"><i data-lucide="ticket"></i></span>
        </div>
        <div class="admin-stat-value"><?= number_format((int) $registrations['total'], 0, ',', '.') ?></div>
        <div class="admin-stat-label">Total Registrasi</div>
    </article>
</div>

<div class="admin-overview-grid">
    <section class="admin-panel">
        <div class="admin-panel-head">
            <div>
                <h2>Verifikasi &amp; Laporan</h2>
                <p>Antrean tata kelola yang menunggu tindakan admin.</p>
            </div>
        </div>
        <div class="admin-panel-body">
            <dl class="admin-dl">
                <div>
                    <dt>Verifikasi Penyelenggara Menunggu</dt>
                    <dd>
                        <?= (int) ($governance['verifications_pending'] ?? 0) ?> pengajuan
                        <small>Tinjau bukti pendukung sebelum menyetujui atau menolak.</small>
                    </dd>
                </div>
                <div>
                    <dt>Laporan Pengguna Terbuka</dt>
                    <dd>
                        <?= (int) ($governance['reports_open'] ?? 0) ?> laporan
                        <small>Menunggu tinjauan: <?= (int) ($governance['reports_pending'] ?? 0) ?> laporan</small>
                    </dd>
                </div>
            </dl>
            <div class="admin-panel-actions">
                <a class="btn btn-secondary btn-sm" href="<?= e(url('/admin/verifikasi')) ?>">
                    <i data-lucide="shield-check" aria-hidden="true"></i>
                    <span class="btn-label">Verifikasi</span>
                </a>
                <a class="btn btn-secondary btn-sm" href="<?= e(url('/admin/laporan')) ?>">
                    <i data-lucide="flag" aria-hidden="true"></i>
                    <span class="btn-label">Laporan</span>
                </a>
            </div>
        </div>
    </section>

    <section class="admin-panel">
        <div class="admin-panel-head">
            <div>
                <h2>Statistik Status Event</h2>
                <p>Sebaran seluruh event yang belum dihapus.</p>
            </div>
        </div>
        <div class="admin-panel-body">
            <dl class="admin-dl">
                <?php foreach (['pending', 'approved', 'rejected', 'draft', 'cancelled', 'completed'] as $statusKey): ?>
                    <?php $meta = $statusMeta[$statusKey] ?? ['label' => ucfirst($statusKey), 'variant' => 'neutral', 'icon' => 'circle']; ?>
                    <div>
                        <dt><?= e((string) $meta['label']) ?></dt>
                        <dd>
                            <?= number_format((int) ($events[$statusKey] ?? 0), 0, ',', '.') ?> event
                            <small><span class="admin-badge is-<?= e((string) $meta['variant']) ?>"><?= e((string) $statusKey) ?></span></small>
                        </dd>
                    </div>
                <?php endforeach; ?>
            </dl>
        </div>
    </section>

    <section class="admin-panel admin-overview-wide">
        <div class="admin-panel-head">
            <div>
                <h2>Event Ditolak Otomatis Terbaru</h2>
                <p>Event yang tidak diterbitkan karena pemeriksaan konten otomatis.</p>
            </div>
            <a class="admin-panel-link" href="<?= e(url('/admin/moderasi#riwayat')) ?>">
                <span>Lihat semua</span>
                <i data-lucide="arrow-right" aria-hidden="true"></i>
            </a>
        </div>

        <?php if (empty($recentRejected)): ?>
            <div class="admin-empty">Belum ada event yang ditolak otomatis.</div>
        <?php else: ?>
            <div class="admin-queue-list">
                <?php foreach ($recentRejected as $event): ?>
                    <?php
                    $status = (string) ($event['event_status'] ?? 'rejected');
                    $meta = $statusMeta[$status] ?? ['label' => 'Ditolak', 'variant' => 'danger', 'icon' => 'x-circle'];
                    ?>
                    <article class="admin-queue-item">
                        <div class="admin-queue-head">
                            <h3 class="admin-queue-title">
                                <a href="<?= e(url('/admin/event/' . (int) $event['id'])) ?>"><?= e((string) $event['title']) ?></a>
                            </h3>
                            <span class="admin-badge is-<?= e((string) $meta['variant']) ?>">
                                <i data-lucide="<?= e((string) $meta['icon']) ?>" aria-hidden="true"></i>
                                <?= e((string) $meta['label']) ?>
                            </span>
                        </div>
                        <p class="admin-queue-meta">
                            <span><i data-lucide="user" aria-hidden="true"></i><?= e((string) ($event['organizer_name'] ?? '-')) ?></span>
                            <span><i data-lucide="shapes" aria-hidden="true"></i><?= e((string) ($event['category_name'] ?? '-')) ?></span>
                            <span><i data-lucide="calendar" aria-hidden="true"></i><?= e(tanggal_indonesia((string) ($event['created_at'] ?? ''), true)) ?></span>
                        </p>
                        <div class="admin-queue-actions">
                            <?= render_component('action-menu', [
                                'id' => 'dashboard-event-actions-' . (int) $event['id'],
                                'label' => 'Aksi untuk event ' . (string) $event['title'],
                                'items' => [
                                    [
                                        'type' => 'link',
                                        'label' => 'Lihat Detail',
                                        'icon' => 'search-check',
                                        'href' => url('/admin/event/' . (int) $event['id']),
                                        'tone' => 'primary',
                                    ],
                                ],
                            ]) ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
