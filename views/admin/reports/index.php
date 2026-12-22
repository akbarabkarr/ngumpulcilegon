<?php
/**
 * Daftar laporan pengguna untuk admin.
 *
 * Variabel: $reports, $counts, $statusFilter, $typeFilter, $search,
 *           $statusMeta, $categoryMeta.
 */
$reports = is_array($reports ?? null) ? $reports : [];
$counts = is_array($counts ?? null) ? $counts : ['pending' => 0, 'reviewing' => 0, 'resolved' => 0, 'dismissed' => 0, 'total' => 0];
$statusMeta = is_array($statusMeta ?? null) ? $statusMeta : [];
$categoryMeta = is_array($categoryMeta ?? null) ? $categoryMeta : [];
$statusFilter = (string) ($statusFilter ?? '');
$typeFilter = (string) ($typeFilter ?? '');
$search = (string) ($search ?? '');
?>

<div class="admin-page-head">
    <div>
        <h1>Laporan Pengguna</h1>
        <p>Tinjau laporan event dan penyelenggara, lakukan investigasi, catat tindakan, lalu selesaikan atau tutup laporan. Laporan tidak otomatis menjadi pelanggaran.</p>
    </div>
</div>

<div class="admin-stat-grid">
    <article class="admin-stat" data-tone="warning">
        <div class="admin-stat-top"><span class="admin-stat-icon is-warning" aria-hidden="true"><i data-lucide="clock"></i></span></div>
        <div class="admin-stat-value"><?= (int) ($counts['pending'] ?? 0) ?></div>
        <div class="admin-stat-label">Menunggu Tinjauan</div>
    </article>
    <article class="admin-stat" data-tone="info">
        <div class="admin-stat-top"><span class="admin-stat-icon is-info" aria-hidden="true"><i data-lucide="search-check"></i></span></div>
        <div class="admin-stat-value"><?= (int) ($counts['reviewing'] ?? 0) ?></div>
        <div class="admin-stat-label">Sedang Diinvestigasi</div>
    </article>
    <article class="admin-stat" data-tone="success">
        <div class="admin-stat-top"><span class="admin-stat-icon is-success" aria-hidden="true"><i data-lucide="check-circle-2"></i></span></div>
        <div class="admin-stat-value"><?= (int) ($counts['resolved'] ?? 0) ?></div>
        <div class="admin-stat-label">Selesai Ditindaklanjuti</div>
    </article>
    <article class="admin-stat" data-tone="neutral">
        <div class="admin-stat-top"><span class="admin-stat-icon is-dark" aria-hidden="true"><i data-lucide="archive"></i></span></div>
        <div class="admin-stat-value"><?= (int) ($counts['dismissed'] ?? 0) ?></div>
        <div class="admin-stat-label">Ditutup Tanpa Tindakan</div>
    </article>
</div>

<section class="admin-panel">
    <div class="admin-panel-head">
        <div>
            <h2>Daftar Laporan</h2>
            <p><?= count($reports) ?> laporan ditampilkan<?= $search !== '' || $statusFilter !== '' || $typeFilter !== '' ? ' sesuai filter' : '' ?>.</p>
        </div>
    </div>

    <form class="admin-filter-bar" method="GET" action="<?= e(url('/admin/laporan')) ?>">
        <div class="admin-field">
            <label for="report-search">Cari laporan</label>
            <input class="admin-input" id="report-search" type="search" name="q" value="<?= e($search) ?>" placeholder="Deskripsi, pelapor, terlapor, atau judul event">
        </div>
        <div class="admin-field is-narrow">
            <label for="report-status">Status laporan</label>
            <select class="admin-input" id="report-status" name="status">
                <option value="">Semua status</option>
                <?php foreach ($statusMeta as $key => $meta): ?>
                    <option value="<?= e((string) $key) ?>" <?= $statusFilter === (string) $key ? 'selected' : '' ?>>
                        <?= e((string) $meta['label']) ?> (<?= (int) ($counts[$key] ?? 0) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="admin-field is-narrow">
            <label for="report-type">Kategori laporan</label>
            <select class="admin-input" id="report-type" name="type">
                <option value="">Semua kategori</option>
                <?php foreach ($categoryMeta as $key => $meta): ?>
                    <option value="<?= e((string) $key) ?>" <?= $typeFilter === (string) $key ? 'selected' : '' ?>>
                        <?= e((string) $meta['label']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="admin-form-actions">
            <button type="submit" class="btn btn-primary btn-md">
                <i data-lucide="filter" aria-hidden="true"></i>
                <span class="btn-label">Terapkan</span>
            </button>
            <?php if ($search !== '' || $statusFilter !== '' || $typeFilter !== ''): ?>
                <a class="btn btn-secondary btn-md" href="<?= e(url('/admin/laporan')) ?>">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if ($reports === []): ?>
        <div class="admin-empty">Tidak ada laporan yang cocok dengan filter saat ini.</div>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table is-xl">
                <thead>
                    <tr>
                        <th>Laporan</th>
                        <th>Pelapor</th>
                        <th>Terlapor</th>
                        <th>Dibuat</th>
                        <th>Status</th>
                        <th class="admin-col-actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reports as $report): ?>
                        <?php
                        $reportId = (int) $report['id'];
                        $reportStatus = (string) ($report['status'] ?? 'pending');
                        $statusInfo = $statusMeta[$reportStatus] ?? ['label' => ucfirst($reportStatus), 'variant' => 'neutral', 'icon' => 'circle'];
                        $type = (string) ($report['report_type'] ?? '');
                        $typeInfo = $categoryMeta[$type] ?? null;
                        $targetLabel = !empty($report['event_title'])
                            ? (string) $report['event_title']
                            : (!empty($report['reported_name']) ? (string) $report['reported_name'] : '-');
                        ?>
                        <tr>
                            <td>
                                <a class="admin-table-title" href="<?= e(url('/admin/laporan/' . $reportId)) ?>">Laporan #<?= $reportId ?></a>
                                <span class="admin-table-sub">
                                    <?= e($typeInfo !== null ? (string) $typeInfo['label'] : $type) ?>
                                    <?= !empty($report['evidence_path']) ? ' - Ada bukti' : ' - Tanpa bukti' ?>
                                </span>
                            </td>
                            <td>
                                <span class="admin-table-name"><?= e((string) ($report['reporter_name'] ?? '-')) ?></span>
                                <span class="admin-table-sub">Pelapor</span>
                            </td>
                            <td>
                                <span><?= e($targetLabel) ?></span>
                                <?php if (!empty($report['event_title']) && !empty($report['reported_name'])): ?>
                                    <span class="admin-table-sub">Penyelenggara: <?= e((string) $report['reported_name']) ?></span>
                                <?php elseif (!empty($report['event_title'])): ?>
                                    <span class="admin-table-sub">Laporan event</span>
                                <?php else: ?>
                                    <span class="admin-table-sub">Laporan penyelenggara</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e(tanggal_indonesia((string) ($report['created_at'] ?? ''), true)) ?></td>
                            <td>
                                <span class="admin-badge is-<?= e((string) $statusInfo['variant']) ?>">
                                    <i data-lucide="<?= e((string) $statusInfo['icon']) ?>" aria-hidden="true"></i>
                                    <?= e((string) $statusInfo['label']) ?>
                                </span>
                            </td>
                            <td class="admin-cell-actions">
                                <?= render_component('action-menu', [
                                    'id' => 'report-actions-' . $reportId,
                                    'label' => 'Aksi untuk laporan #' . $reportId,
                                    'items' => [
                                        [
                                            'type' => 'link',
                                            'label' => in_array($reportStatus, ['pending', 'reviewing'], true) ? 'Investigasi Laporan' : 'Lihat Detail',
                                            'icon' => 'search-check',
                                            'href' => url('/admin/laporan/' . $reportId),
                                            'tone' => 'primary',
                                        ],
                                    ],
                                ]) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
