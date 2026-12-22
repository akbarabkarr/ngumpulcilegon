<?php
/**
 * Daftar laporan yang pernah dikirim pengguna.
 *
 * Variabel: $reports, $openCount, $statusMeta, $categoryMeta
 */
$reports = is_array($reports ?? null) ? $reports : [];
$openCount = (int) ($openCount ?? 0);
$statusMeta = is_array($statusMeta ?? null) ? $statusMeta : [];
$categoryMeta = is_array($categoryMeta ?? null) ? $categoryMeta : [];
$tabs = [
    '' => 'Semua',
    'pending' => 'Menunggu',
    'reviewing' => 'Investigasi',
    'resolved' => 'Selesai',
    'dismissed' => 'Ditutup',
];
?>

<div class="page-shell is-narrow">
    <div class="page-heading">
        <div class="page-heading-copy">
            <h1>Laporan Saya</h1>
        </div>
    </div>

    <div class="stat-grid report-stats mb-5">
        <?= render_component('stat-card', [
            'icon' => 'flag',
            'label' => 'Total Laporan',
            'value' => count($reports),
            'tone' => 'primary',
        ]) ?>
        <?= render_component('stat-card', [
            'icon' => 'clock',
            'label' => 'Laporan Terbuka',
            'value' => $openCount,
            'tone' => 'warning',
        ]) ?>
        <?= render_component('stat-card', [
            'icon' => 'check-circle-2',
            'label' => 'Selesai Ditindaklanjuti',
            'value' => count(array_filter($reports, static fn (array $row): bool => (string) ($row['status'] ?? '') === 'resolved')),
            'tone' => 'success',
        ]) ?>
        <?= render_component('stat-card', [
            'icon' => 'archive',
            'label' => 'Ditutup Tanpa Tindakan',
            'value' => count(array_filter($reports, static fn (array $row): bool => (string) ($row['status'] ?? '') === 'dismissed')),
            'tone' => 'neutral',
        ]) ?>
    </div>

    <section class="card report-list-card" aria-labelledby="reports-list-title" x-data="{ tab: '' }">
        <div class="card-header">
            <div>
                <h2 id="reports-list-title" class="card-title">Riwayat Laporan</h2>
            </div>
            <span class="badge badge-neutral"><?= count($reports) ?></span>
        </div>
        <div class="card-body">
            <?php if ($reports === []): ?>
                <?= render_component('empty-state', [
                    'compact' => true,
                    'variant' => 'empty',
                    'title' => 'Belum ada laporan',
                ]) ?>
            <?php else: ?>
                <div class="activity-tabs" role="tablist" aria-label="Filter status laporan">
                    <?php foreach ($tabs as $value => $label): ?>
                        <?php
                        $count = $value === ''
                            ? count($reports)
                            : count(array_filter($reports, static fn (array $row): bool => (string) ($row['status'] ?? '') === $value));
                        ?>
                        <button type="button" role="tab" class="activity-tab" :class="{ 'is-active': tab === '<?= e($value) ?>' }" :aria-selected="tab === '<?= e($value) ?>'" @click="tab = '<?= e($value) ?>'">
                            <span><?= e($label) ?></span>
                            <span class="activity-tab-count"><?= $count ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>

                <div class="list-plain activity-list" style="margin-top:1rem">
                    <?php foreach ($reports as $report): ?>
                        <?php
                        $reportStatus = (string) ($report['status'] ?? 'pending');
                        $statusInfo = $statusMeta[$reportStatus] ?? ['label' => ucfirst($reportStatus), 'variant' => 'neutral', 'icon' => 'circle'];
                        $type = (string) ($report['report_type'] ?? '');
                        $typeInfo = $categoryMeta[$type] ?? null;
                        $eventTitle = (string) ($report['event_title'] ?? '');
                        $reportedName = (string) ($report['reported_name'] ?? '');
                        $targetName = $eventTitle !== '' ? $eventTitle : ($reportedName !== '' ? $reportedName : 'Target tidak tersedia');
                        $isResolved = in_array($reportStatus, ['resolved', 'dismissed'], true);
                        ?>
                        <div class="list-row activity-item" x-show="tab === '' || tab === '<?= e($reportStatus) ?>'">
                            <span class="icon-tile icon-tile-sm<?= $reportStatus === 'resolved' ? ' icon-tile-success' : ($reportStatus === 'dismissed' ? '' : ' icon-tile-warning') ?>" aria-hidden="true">
                                <i data-lucide="<?= e((string) $statusInfo['icon']) ?>"></i>
                            </span>
                            <div class="list-row-body">
                                <p class="list-row-title">
                                    <a href="<?= e(url('/laporan/' . (int) ($report['id'] ?? 0))) ?>">
                                        Laporan #<?= (int) ($report['id'] ?? 0) ?> - <?= e($typeInfo !== null ? (string) $typeInfo['label'] : $type) ?>
                                    </a>
                                </p>
                                <div class="list-row-meta">
                                    <span><i data-lucide="target" aria-hidden="true"></i> <?= e($targetName) ?></span>
                                    <span><i data-lucide="calendar" aria-hidden="true"></i> <?= e(tanggal_indonesia((string) ($report['created_at'] ?? ''), true)) ?></span>
                                    <?php if (!empty($report['resolved_at'])): ?>
                                        <span><i data-lucide="calendar-check" aria-hidden="true"></i> Ditutup <?= e(tanggal_indonesia((string) $report['resolved_at'], true)) ?></span>
                                    <?php endif; ?>
                                </div>
                                <p class="organizer-history-note"><?= nl2br(e((string) ($report['description'] ?? ''))) ?></p>
                                <?php if ($isResolved && trim((string) ($report['admin_note'] ?? '')) !== ''): ?>
                                    <p class="organizer-history-note"><strong>Catatan admin:</strong> <?= nl2br(e((string) $report['admin_note'])) ?></p>
                                <?php endif; ?>
                                <?php if (!empty($report['event_slug'])): ?>
                                    <p class="report-item-link">
                                        <a href="<?= e(url('/event/' . rawurlencode((string) $report['event_slug']))) ?>">
                                            <i data-lucide="calendar-days" aria-hidden="true"></i>
                                            Lihat event terkait
                                        </a>
                                    </p>
                                <?php endif; ?>
                            </div>
                            <div class="list-row-side">
                                <?= render_component('badge', [
                                    'label' => (string) $statusInfo['label'],
                                    'variant' => (string) $statusInfo['variant'],
                                    'icon' => (string) $statusInfo['icon'],
                                ]) ?>
                                <a href="<?= e(url('/laporan/' . (int) ($report['id'] ?? 0))) ?>" class="btn btn-secondary btn-sm">
                                    <i data-lucide="eye" aria-hidden="true"></i>
                                    <span>Detail Laporan</span>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>
