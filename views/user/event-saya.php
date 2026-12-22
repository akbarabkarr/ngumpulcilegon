<?php
/**
 * Halaman Event Saya (pengelolaan event milik pengguna).
 * Menampilkan seluruh event yang dibuat pengguna, termasuk yang ditolak
 * moderasi otomatis agar dapat diperbaiki dan dikirim ulang.
 *
 * Variabel: $events, $statusCounts, $statusFilter
 */
use App\Services\EventManagementService;

$events = is_array($events ?? null) ? $events : [];
$statusCounts = is_array($statusCounts ?? null) ? $statusCounts : ['total' => count($events)];
$statusFilter = (string) ($statusFilter ?? '');
$eventStatusMap = EventManagementService::eventStatusMeta();
$registrationStatusMap = EventManagementService::registrationStatusMeta();
$totalEvents = (int) ($statusCounts['total'] ?? 0);
$statCards = [
    ['label' => 'Total Event', 'value' => $totalEvents, 'icon' => 'calendar-days', 'tone' => 'primary'],
    ['label' => 'Event Terbit', 'value' => (int) ($statusCounts['approved'] ?? 0), 'icon' => 'check-circle-2', 'tone' => 'success'],
    ['label' => 'Draf', 'value' => (int) ($statusCounts['draft'] ?? 0), 'icon' => 'file-pen', 'tone' => 'info'],
    ['label' => 'Event Selesai', 'value' => (int) ($statusCounts['completed'] ?? 0), 'icon' => 'flag', 'tone' => 'neutral'],
];
?>
<div class="page-shell is-narrow">
    <div class="page-heading">
        <div class="page-heading-copy">
            <h1>Event Saya</h1>
        </div>
        <div class="page-heading-actions">
            <?= render_component('button', [
                'label' => 'Buat Event',
                'href' => url('/event/buat'),
                'variant' => 'primary',
                'icon' => 'circle-plus',
            ]) ?>
        </div>
    </div>

    <div class="event-stats-grid" aria-label="Ringkasan event yang dikelola">
        <?php foreach ($statCards as $stat): ?>
            <article class="event-stat-card is-<?= e((string) $stat['tone']) ?>">
                <span class="event-stat-icon" aria-hidden="true">
                    <i data-lucide="<?= e((string) $stat['icon']) ?>"></i>
                </span>
                <span class="event-stat-value"><?= number_format((int) $stat['value'], 0, ',', '.') ?></span>
                <span class="event-stat-label"><?= e((string) $stat['label']) ?></span>
            </article>
        <?php endforeach; ?>
    </div>

    <?php if ($totalEvents === 0): ?>
        <section class="surface-panel">
            <?= render_component('empty-state', [
                'variant' => 'empty',
                'eyebrow' => 'Belum ada event',
                'title' => 'Belum membuat event',
            ]) ?>
        </section>
    <?php else: ?>
        <form class="event-filter-bar" method="GET" action="<?= e(url('/event/saya')) ?>">
            <div class="event-filter-field">
                <label class="event-filter-label" for="event-status-filter">Status Publikasi</label>
                <select id="event-status-filter" name="status" class="form-control" data-auto-submit>
                    <option value="">Semua Status</option>
                    <?php foreach ($eventStatusMap as $statusKey => $statusMeta): ?>
                        <option value="<?= e((string) $statusKey) ?>" <?= $statusFilter === (string) $statusKey ? 'selected' : '' ?>>
                            <?= e((string) $statusMeta['label']) ?> (<?= (int) ($statusCounts[$statusKey] ?? 0) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="event-filter-actions">
                <button type="submit" class="btn btn-primary btn-md">
                    <i data-lucide="filter" aria-hidden="true"></i>
                    <span class="btn-label">Terapkan</span>
                </button>
                <?php if ($statusFilter !== ''): ?>
                    <a href="<?= e(url('/event/saya')) ?>" class="btn btn-secondary btn-md">
                        <i data-lucide="rotate-ccw" aria-hidden="true"></i>
                        <span class="btn-label">Reset</span>
                    </a>
                <?php endif; ?>
            </div>
        </form>

        <?php if ($events === []): ?>
            <section class="surface-panel">
                <?= render_component('empty-state', [
                    'variant' => 'empty',
                    'eyebrow' => 'Tidak ada event',
                    'title' => 'Tidak ada event dengan status ini',
                    'actionHref' => url('/event/saya'),
                    'actionLabel' => 'Reset Filter',
                    'actionIcon' => 'rotate-ccw',
                ]) ?>
            </section>
        <?php else: ?>
            <div class="event-manage-list">
                <?php foreach ($events as $item): ?>
                    <?php
                    $itemStatus = (string) ($item['event_status'] ?? 'draft');
                    $itemRegistration = (string) ($item['registration_status'] ?? 'closed');
                    $regBadge = $registrationStatusMap[$itemRegistration] ?? ['label' => 'Pendaftaran', 'variant' => 'neutral', 'icon' => 'lock'];
                    $moderationBadge = match (true) {
                        in_array($itemStatus, ['approved', 'completed'], true) => ['label' => 'Lolos Moderasi', 'variant' => 'success', 'icon' => 'shield-check'],
                        $itemStatus === 'rejected' => ['label' => 'Ditolak Moderasi', 'variant' => 'danger', 'icon' => 'shield-x'],
                        $itemStatus === 'pending' => ['label' => 'Menunggu Moderasi', 'variant' => 'warning', 'icon' => 'clock'],
                        $itemStatus === 'draft' => ['label' => 'Belum Dimoderasi', 'variant' => 'neutral', 'icon' => 'file-pen'],
                        default => ['label' => 'Tidak Diterbitkan', 'variant' => 'neutral', 'icon' => 'ban'],
                    };
                    $slug = (string) ($item['slug'] ?? '');
                    $detailUrl = url('/event/' . rawurlencode($slug));
                    $posterUrl = !empty($item['poster']) ? url(ltrim((string) $item['poster'], '/')) : '';
                    $categoryIcon = preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($item['category_icon'] ?? ''))) ?: 'shapes';
                    $quota = isset($item['quota']) && $item['quota'] !== null ? (int) $item['quota'] : null;
                    $participants = (int) ($item['participants_count'] ?? 0);
                    ?>
                    <article class="card profile-card event-manage-card is-clickable"
                             data-card-link="<?= e($detailUrl) ?>"
                             tabindex="0"
                             role="link"
                             aria-label="Buka detail event <?= e((string) ($item['title'] ?? 'Event')) ?>">
                        <div class="event-manage-body">
                            <div class="event-manage-media<?= $posterUrl === '' ? ' is-placeholder' : '' ?>">
                                <?php if ($posterUrl !== ''): ?>
                                    <img src="<?= e($posterUrl) ?>" alt="Poster <?= e((string) ($item['title'] ?? 'event')) ?>" loading="lazy">
                                <?php else: ?>
                                    <i data-lucide="<?= e($categoryIcon) ?>" aria-hidden="true"></i>
                                <?php endif; ?>
                            </div>

                            <div class="event-manage-content">
                                <div class="event-manage-head">
                                    <h2 class="event-manage-title">
                                        <a href="<?= e($detailUrl) ?>"><?= e((string) ($item['title'] ?? 'Event')) ?></a>
                                    </h2>
                                </div>

                                <div class="event-card-meta">
                                    <span>
                                        <i data-lucide="calendar-days" aria-hidden="true"></i>
                                        <span><?= e(tanggal_indonesia($item['start_at'] ?? null, true)) ?></span>
                                    </span>
                                    <span>
                                        <i data-lucide="map-pin" aria-hidden="true"></i>
                                        <span>
                                            <?= e((string) ($item['location_name'] ?? '-')) ?><?php if (!empty($item['village_name'])): ?>, Kel. <?= e((string) $item['village_name']) ?><?php endif; ?><?php if (!empty($item['district_name'])): ?>, Kec. <?= e((string) $item['district_name']) ?><?php endif; ?>
                                        </span>
                                    </span>
                                    <span>
                                        <i data-lucide="users" aria-hidden="true"></i>
                                        <span><?= e((string) $participants) ?><?= $quota !== null ? ' / ' . e((string) $quota) : '' ?> peserta</span>
                                    </span>
                                </div>

                                <?php
                                $showModerationBadge = (string) $moderationBadge['label'] !== 'Lolos Moderasi';
                                $showRegBadge = (string) $regBadge['label'] !== 'Pendaftaran Dibuka';
                                ?>
                                <?php if ($showModerationBadge || $showRegBadge): ?>
                                    <div class="event-card-badges">
                                        <?php if ($showModerationBadge): ?>
                                            <?= render_component('badge', [
                                                'label' => (string) $moderationBadge['label'],
                                                'variant' => (string) $moderationBadge['variant'],
                                                'icon' => (string) $moderationBadge['icon'],
                                            ]) ?>
                                        <?php endif; ?>
                                        <?php if ($showRegBadge): ?>
                                            <?= render_component('badge', [
                                                'label' => (string) $regBadge['label'],
                                                'variant' => (string) $regBadge['variant'],
                                                'icon' => (string) $regBadge['icon'],
                                            ]) ?>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>

                                <?php if ($itemStatus === 'rejected'): ?>
                                    <div class="alert alert-warning alert-with-badi event-manage-reason" role="status">
                                        <span class="alert-badi" aria-hidden="true">
                                            <?= render_component('badi', ['variant' => 'warning', 'decorative' => true]) ?>
                                        </span>
                                        <div>
                                            <p class="alert-title">Ditolak otomatis oleh moderasi</p>
                                            <p><?= e((string) (!empty($item['rejection_reason']) ? $item['rejection_reason'] : 'Event belum dapat diterbitkan karena terdapat konten yang tidak sesuai dengan kebijakan NGUMPULCILEGON.')) ?></p>
                                            <p>Perbaiki konten event lalu kirim ulang agar diperiksa kembali secara otomatis.</p>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <?php if ($itemStatus === 'pending' && !empty($item['revision_note'])): ?>
                                    <p class="form-error event-manage-reason">Perbaikan diminta: <?= e((string) $item['revision_note']) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
