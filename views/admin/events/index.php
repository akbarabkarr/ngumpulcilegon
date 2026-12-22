<?php
/**
 * Daftar semua event untuk admin.
 *
 * Variabel: $events, $statusMeta, $registrationMeta, $statusFilter, $search, $counts.
 */
$statusMeta = is_array($statusMeta ?? null) ? $statusMeta : [];
$registrationMeta = is_array($registrationMeta ?? null) ? $registrationMeta : [];
$counts = is_array($counts ?? null) ? $counts : [];
$tabs = ['' => 'Semua'] + array_map(static fn (array $meta): string => (string) $meta['label'], $statusMeta);
$totalEventCount = array_sum(array_map('intval', $counts));
?>

<div class="admin-page-head">
    <div>
        <h1>Daftar Event</h1>
        <p>Seluruh event yang belum dihapus beserta status publikasi otomatis, moderasi, dan status pendaftarannya.</p>
    </div>
    <div class="admin-head-actions">
        <a class="btn btn-primary btn-md" href="<?= e(url('/admin/moderasi')) ?>">
            <i data-lucide="shield-alert" aria-hidden="true"></i>
            <span class="btn-label">Moderasi Konten (<?= (int) ($counts['rejected'] ?? 0) ?>)</span>
        </a>
    </div>
</div>

<div class="admin-stat-grid">
    <article class="admin-stat" data-tone="primary">
        <div class="admin-stat-top"><span class="admin-stat-icon" aria-hidden="true"><i data-lucide="calendar-days"></i></span></div>
        <div class="admin-stat-value"><?= number_format($totalEventCount, 0, ',', '.') ?></div>
        <div class="admin-stat-label">Total Event</div>
    </article>
    <article class="admin-stat" data-tone="success">
        <div class="admin-stat-top"><span class="admin-stat-icon is-success" aria-hidden="true"><i data-lucide="check-circle-2"></i></span></div>
        <div class="admin-stat-value"><?= number_format((int) ($counts['approved'] ?? 0), 0, ',', '.') ?></div>
        <div class="admin-stat-label">Terbit</div>
    </article>
    <article class="admin-stat" data-tone="warning">
        <div class="admin-stat-top"><span class="admin-stat-icon is-warning" aria-hidden="true"><i data-lucide="clock"></i></span></div>
        <div class="admin-stat-value"><?= number_format((int) ($counts['pending'] ?? 0), 0, ',', '.') ?></div>
        <div class="admin-stat-label">Menunggu Moderasi</div>
    </article>
    <article class="admin-stat" data-tone="danger">
        <div class="admin-stat-top"><span class="admin-stat-icon is-danger" aria-hidden="true"><i data-lucide="shield-x"></i></span></div>
        <div class="admin-stat-value"><?= number_format((int) ($counts['rejected'] ?? 0), 0, ',', '.') ?></div>
        <div class="admin-stat-label">Ditolak</div>
    </article>
</div>

<section class="admin-panel">
    <div class="admin-panel-head">
        <div>
            <h2>Daftar Event</h2>
            <p><?= count($events) ?> event ditampilkan<?= $statusFilter !== '' || $search !== '' ? ' sesuai filter' : '' ?>.</p>
        </div>
    </div>

    <form class="admin-filter-bar" method="GET" action="<?= e(url('/admin/event')) ?>">
        <div class="admin-field">
            <label for="event-search">Cari event atau penyelenggara</label>
            <input class="admin-input" id="event-search" type="search" name="q" value="<?= e((string) $search) ?>" placeholder="Judul event atau nama penyelenggara">
        </div>
        <div class="admin-field is-narrow">
            <label for="event-status">Status event</label>
            <select class="admin-input" id="event-status" name="status">
                <?php foreach ($tabs as $value => $label): ?>
                    <option value="<?= e((string) $value) ?>" <?= (string) $statusFilter === (string) $value ? 'selected' : '' ?>>
                        <?= e($label) ?><?= $value !== '' && isset($counts[$value]) ? ' (' . (int) $counts[$value] . ')' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="admin-form-actions">
            <button type="submit" class="btn btn-primary btn-md">
                <i data-lucide="filter" aria-hidden="true"></i>
                <span class="btn-label">Terapkan</span>
            </button>
            <?php if ((string) $statusFilter !== '' || (string) $search !== ''): ?>
                <a class="btn btn-secondary btn-md" href="<?= e(url('/admin/event')) ?>">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if (empty($events)): ?>
        <div class="admin-empty">Tidak ada event yang cocok dengan filter saat ini.</div>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Event</th>
                        <th>Penyelenggara</th>
                        <th>Jadwal</th>
                        <th>Status Event</th>
                        <th>Pendaftaran</th>
                        <th class="admin-col-actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($events as $event): ?>
                        <?php
                        $status = (string) ($event['event_status'] ?? 'draft');
                        $meta = $statusMeta[$status] ?? ['label' => ucfirst($status), 'variant' => 'neutral', 'icon' => 'circle'];
                        $regStatus = (string) ($event['registration_status'] ?? 'closed');
                        $regMeta = $registrationMeta[$regStatus] ?? ['label' => ucfirst($regStatus), 'variant' => 'neutral', 'icon' => 'circle'];
                        $hasRevision = !empty($event['revision_note']);
                        $canCancel = in_array($status, ['pending', 'approved'], true);
                        $actionItems = [
                            [
                                'type' => 'link',
                                'label' => 'Lihat Detail',
                                'icon' => 'search-check',
                                'href' => url('/admin/event/' . (int) $event['id']),
                                'tone' => 'primary',
                            ],
                        ];

                        if ($status === 'approved') {
                            $actionItems[] = [
                                'type' => 'link',
                                'label' => 'Lihat Halaman Publik',
                                'icon' => 'external-link',
                                'href' => url('/event/' . rawurlencode((string) $event['slug'])),
                                'target' => '_blank',
                                'rel' => 'noopener',
                            ];
                        }

                        if ($canCancel) {
                            $actionItems[] = ['type' => 'divider'];
                            $actionItems[] = [
                                'type' => 'form',
                                'label' => 'Batalkan Event',
                                'icon' => 'ban',
                                'tone' => 'danger',
                                'action' => url('/admin/event/' . (int) $event['id'] . '/batalkan'),
                                'fields' => ['return_to' => '/admin/event'],
                                'confirm' => 'Batalkan event ini? Event tidak akan tampil di publik dan pendaftaran ditutup.',
                                'confirm_title' => 'Batalkan Event',
                                'confirm_label' => 'Ya, batalkan',
                            ];
                        }
                        ?>
                        <tr>
                            <td>
                                <a class="admin-table-title" href="<?= e(url('/admin/event/' . (int) $event['id'])) ?>"><?= e((string) $event['title']) ?></a>
                                <span class="admin-table-sub">
                                    #<?= (int) $event['id'] ?> · <?= e((string) ($event['category_name'] ?? '-')) ?> · <?= e((string) ($event['district_name'] ?? '-')) ?>
                                </span>
                                <?php if ($hasRevision): ?>
                                    <span class="admin-badge is-warning">Diminta perbaikan</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="admin-table-name"><?= e((string) ($event['organizer_name'] ?? '-')) ?></span>
                                <span class="admin-table-sub"><?= e((string) ($event['organizer_email'] ?? '')) ?></span>
                            </td>
                            <td>
                                <span><?= e(tanggal_indonesia((string) ($event['start_at'] ?? ''), true)) ?></span>
                                <span class="admin-table-sub">s.d. <?= e(tanggal_indonesia((string) ($event['end_at'] ?? ''), true)) ?></span>
                            </td>
                            <td>
                                <span class="admin-badge is-<?= e((string) $meta['variant']) ?>">
                                    <i data-lucide="<?= e((string) $meta['icon']) ?>" aria-hidden="true"></i>
                                    <?= e((string) $meta['label']) ?>
                                </span>
                            </td>
                            <td>
                                <span class="admin-badge is-<?= e((string) $regMeta['variant']) ?>">
                                    <?= e((string) $regMeta['label']) ?>
                                </span>
                            </td>
                            <td class="admin-cell-actions">
                                <?= render_component('action-menu', [
                                    'id' => 'event-actions-' . (int) $event['id'],
                                    'label' => 'Aksi untuk event ' . (string) $event['title'],
                                    'items' => $actionItems,
                                ]) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
