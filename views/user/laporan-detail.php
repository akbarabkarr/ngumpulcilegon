<?php
/**
 * Detail laporan milik pengguna yang sedang login.
 *
 * Variabel: $report, $statusMeta, $categoryMeta
 */
$report = is_array($report ?? null) ? $report : [];
$statusMeta = is_array($statusMeta ?? null) ? $statusMeta : [];
$categoryMeta = is_array($categoryMeta ?? null) ? $categoryMeta : [];

$reportId = (int) ($report['id'] ?? 0);
$status = (string) ($report['status'] ?? 'pending');
$statusInfo = $statusMeta[$status] ?? ['label' => ucfirst($status), 'variant' => 'neutral', 'icon' => 'circle'];
$type = (string) ($report['report_type'] ?? '');
$typeInfo = $categoryMeta[$type] ?? null;
$typeLabel = $typeInfo !== null ? (string) $typeInfo['label'] : ($type !== '' ? $type : 'Laporan');

$eventTitle = trim((string) ($report['event_title'] ?? ''));
$reportedName = trim((string) ($report['reported_name'] ?? ''));
$targetName = $eventTitle !== '' ? $eventTitle : ($reportedName !== '' ? $reportedName : 'Target tidak tersedia');
$isEventReport = !empty($report['event_id']) || $eventTitle !== '';
$isResolved = in_array($status, ['resolved', 'dismissed'], true);
$followUpNote = trim((string) ($report['admin_note'] ?? ''));
$statusDescription = match ($status) {
    'pending' => 'Laporan sudah diterima dan menunggu tinjauan admin.',
    'reviewing' => 'Admin sedang memeriksa laporan Anda.',
    'resolved' => 'Laporan telah selesai ditindaklanjuti oleh admin.',
    'dismissed' => 'Laporan telah ditinjau dan ditutup tanpa tindakan.',
    default => 'Status laporan saat ini.',
};
$descriptionText = trim((string) ($report['description'] ?? ''));
?>
<div class="page-shell is-narrow">
    <div class="event-detail-topbar">
        <a href="<?= e(url('/laporan')) ?>" class="event-detail-back">
            <i data-lucide="arrow-left" aria-hidden="true"></i>
            <span>Laporan Saya</span>
        </a>
    </div>

    <div class="page-heading">
        <div class="page-heading-copy">
            <span class="eyebrow">
                <i data-lucide="flag" class="h-3.5 w-3.5" aria-hidden="true"></i>
                Pusat Pelaporan
            </span>
            <h1>Detail Laporan #<?= e((string) $reportId) ?></h1>
            <p>Informasi laporan yang Anda kirim beserta status dan tindak lanjutnya.</p>
        </div>
    </div>

    <div class="report-detail-grid">
        <div class="form-stack">
            <section class="card profile-card" aria-labelledby="report-detail-info-title">
                <div class="profile-card-head">
                    <span class="profile-card-icon" aria-hidden="true">
                        <i data-lucide="file-text"></i>
                    </span>
                    <div>
                        <h2 id="report-detail-info-title" class="profile-card-title">Informasi Laporan</h2>
                        <p class="profile-card-subtitle">Objek yang dilaporkan dan kronologi singkat.</p>
                    </div>
                </div>
                <div class="profile-card-body">
                    <div class="info-list">
                        <div class="info-row">
                            <span class="info-label"><?= $isEventReport ? 'Nama Event' : 'Nama Penyelenggara' ?></span>
                            <span class="info-value"><?= e($targetName) ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Jenis Laporan</span>
                            <span class="info-value"><?= e($typeLabel) ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Tanggal Laporan</span>
                            <span class="info-value"><?= e(tanggal_indonesia((string) ($report['created_at'] ?? ''), true)) ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">ID Laporan</span>
                            <span class="info-value">#<?= e((string) $reportId) ?></span>
                        </div>
                    </div>

                    <div class="report-detail-section">
                        <h3 class="report-detail-subtitle">Deskripsi Laporan</h3>
                        <p class="report-detail-description"><?= $descriptionText !== '' ? nl2br(e($descriptionText)) : '-' ?></p>
                    </div>

                    <?php if (!empty($report['event_slug'])): ?>
                        <p class="report-item-link">
                            <a href="<?= e(url('/event/' . rawurlencode((string) $report['event_slug']))) ?>">
                                <i data-lucide="calendar-days" aria-hidden="true"></i>
                                Lihat event terkait
                            </a>
                        </p>
                    <?php endif; ?>
                </div>
            </section>
        </div>

        <aside class="form-stack">
            <section class="card profile-card" aria-labelledby="report-detail-status-title">
                <div class="profile-card-head">
                    <span class="profile-card-icon" aria-hidden="true">
                        <i data-lucide="shield-alert"></i>
                    </span>
                    <div>
                        <h2 id="report-detail-status-title" class="profile-card-title">Status Laporan</h2>
                        <p class="profile-card-subtitle">Pemantauan pemeriksaan oleh admin.</p>
                    </div>
                </div>
                <div class="profile-card-body">
                    <div class="report-detail-status">
                        <?= render_component('badge', [
                            'label' => (string) $statusInfo['label'],
                            'variant' => (string) $statusInfo['variant'],
                            'icon' => (string) $statusInfo['icon'],
                        ]) ?>
                    </div>
                    <p class="report-detail-description"><?= e($statusDescription) ?></p>

                    <?php if (!empty($report['resolved_at'])): ?>
                        <div class="info-list report-detail-followup">
                            <div class="info-row">
                                <span class="info-label">Selesai Ditinjau</span>
                                <span class="info-value"><?= e(tanggal_indonesia((string) $report['resolved_at'], true)) ?></span>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($followUpNote !== ''): ?>
                        <div class="report-detail-followup">
                            <h3 class="report-detail-subtitle">Tindak Lanjut</h3>
                            <p class="report-detail-description"><?= nl2br(e($followUpNote)) ?></p>
                        </div>
                    <?php endif; ?>
                    <?php if (!$isResolved): ?>
                        <div class="alert alert-info report-detail-note" role="note">
                            <i data-lucide="info" aria-hidden="true"></i>
                            <div>
                                <p>Laporan belum menjadi bukti pelanggaran. Admin akan memeriksa laporan sebelum menentukan tindak lanjut.</p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </aside>
    </div>
</div>
