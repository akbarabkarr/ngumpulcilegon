<?php
/**
 * Halaman Aktivitas Saya.
 * Menampilkan hanya event yang diikuti pengguna, dikelompokkan menjadi
 * Akan Datang, Berlangsung, Riwayat, dan Riwayat Kehadiran, lengkap dengan
 * akses detail event dan Event Pass.
 *
 * Variabel: $user, $summary, $activity
 */
use App\Services\RegistrationService;

$stats = is_array($summary['stats'] ?? null) ? $summary['stats'] : [];
$activity = is_array($activity ?? null) ? $activity : [];
$upcoming = is_array($activity['akan_datang'] ?? null) ? $activity['akan_datang'] : [];
$ongoing = is_array($activity['berlangsung'] ?? null) ? $activity['berlangsung'] : [];
$history = is_array($activity['riwayat'] ?? null) ? $activity['riwayat'] : [];
$attendance = is_array($activity['kehadiran'] ?? null) ? $activity['kehadiran'] : [];
$totalActivity = count($upcoming) + count($ongoing) + count($history);

$registrationStatuses = RegistrationService::statusMeta();

$statusBadge = static function (array $map, ?string $status): string {
    $key = (string) ($status ?? '');
    $config = $map[$key] ?? ['label' => 'Status', 'variant' => 'neutral', 'icon' => 'info'];

    return render_component('badge', [
        'label' => (string) $config['label'],
        'variant' => (string) $config['variant'],
        'icon' => (string) $config['icon'],
    ]);
};

$renderRows = static function (array $rows, string $emptyTitle, string $emptyDescription, bool $showCheckin = false) use ($registrationStatuses, $statusBadge): void {
    if ($rows === []) {
        echo render_component('empty-state', [
            'compact' => true,
            'variant' => 'empty',
            'title' => $emptyTitle,
            'description' => $emptyDescription,
            'actionHref' => url('/jelajahi'),
            'actionLabel' => 'Jelajahi Event',
            'actionIcon' => 'compass',
        ]);

        return;
    }

    echo '<div class="activity-card-grid">';

    foreach ($rows as $registration) {
        $registrationId = (int) ($registration['id'] ?? 0);
        $registrationStatus = (string) ($registration['registration_status'] ?? '');
        $eventStatus = (string) ($registration['event_status'] ?? '');
        $posterUrl = !empty($registration['poster']) ? url(ltrim((string) $registration['poster'], '/')) : '';
        $isCancelled = $registrationStatus === 'cancelled';
        $isEventCancelled = $eventStatus === 'cancelled';
        $detailUrl = $registrationId > 0 ? url('/pendaftaran/' . $registrationId) : '';
        $eventTitle = (string) ($registration['title'] ?? '-');
        $locationText = trim((string) ($registration['location_name'] ?? ''));
        $districtName = trim((string) ($registration['district_name'] ?? ''));

        if ($districtName !== '') {
            $locationText .= ($locationText !== '' ? ', Kec. ' : 'Kec. ') . $districtName;
        }

        $cardClass = 'activity-card' . ($isCancelled || $isEventCancelled ? ' is-muted' : '') . ($showCheckin ? ' is-attended' : '');
        ?>
        <a class="<?= e($cardClass) ?>"
           href="<?= e($detailUrl) ?>"
           aria-label="Buka detail pendaftaran event <?= e($eventTitle) ?>">
            <span class="activity-card-media<?= $showCheckin ? ' is-success' : '' ?>" aria-hidden="true">
                <?php if ($posterUrl !== ''): ?>
                    <img src="<?= e($posterUrl) ?>" alt="" loading="lazy">
                <?php else: ?>
                    <i data-lucide="<?= $showCheckin ? 'badge-check' : ($isCancelled ? 'x-circle' : 'calendar-days') ?>"></i>
                <?php endif; ?>
            </span>
            <span class="activity-card-body">
                <span class="activity-card-head">
                    <?= $statusBadge($registrationStatuses, $registrationStatus) ?>
                </span>
                <span class="activity-card-title"><?= e($eventTitle) ?></span>
                <span class="activity-card-meta">
                    <span>
                        <i data-lucide="calendar" aria-hidden="true"></i>
                        <span><?= e(tanggal_indonesia($registration['start_at'] ?? null, true)) ?></span>
                    </span>
                    <?php if ($locationText !== ''): ?>
                        <span>
                            <i data-lucide="map-pin" aria-hidden="true"></i>
                            <span><?= e($locationText) ?></span>
                        </span>
                    <?php endif; ?>
                    <?php if (!empty($registration['checked_in_at'])): ?>
                        <span>
                            <i data-lucide="user-check" aria-hidden="true"></i>
                            <span>Hadir <?= e(tanggal_indonesia((string) $registration['checked_in_at'], true)) ?></span>
                        </span>
                    <?php endif; ?>
                </span>
            </span>
            <span class="activity-card-arrow" aria-hidden="true"><i data-lucide="chevron-right"></i></span>
        </a>
        <?php
    }

    echo '</div>';
};
?>
<style>[x-cloak]{display:none!important}</style>
<div class="page-shell" x-data="{ tab: 'akan_datang' }">
    <div class="page-heading">
        <div class="page-heading-copy">
            <h1>Aktivitas Saya</h1>
        </div>
    </div>

    <div class="stat-grid activity-stats mb-5">
        <?= render_component('stat-card', [
            'icon' => 'ticket',
            'label' => 'Event Diikuti',
            'value' => (int) ($stats['events_joined'] ?? 0),
            'tone' => 'primary',
        ]) ?>
        <?= render_component('stat-card', [
            'icon' => 'calendar-clock',
            'label' => 'Akan Datang',
            'value' => count($upcoming),
            'tone' => 'info',
        ]) ?>
        <?= render_component('stat-card', [
            'icon' => 'badge-check',
            'label' => 'Riwayat Kehadiran',
            'value' => count($attendance),
            'tone' => 'success',
        ]) ?>
    </div>

    <?php if ($totalActivity === 0): ?>
        <section class="surface-panel">
            <?= render_component('empty-state', [
                'variant' => 'empty',
                'eyebrow' => 'Belum ada kegiatan',
                'title' => 'Belum ada event yang diikuti',
                'actionHref' => url('/jelajahi'),
                'actionLabel' => 'Jelajahi Event',
                'actionIcon' => 'compass',
            ]) ?>
        </section>
    <?php else: ?>
        <section class="card activity-tabs-card" aria-labelledby="activity-registrations-title">
            <div class="card-header">
                <div>
                    <h2 id="activity-registrations-title" class="card-title">Event yang Saya Ikuti</h2>
                    <p class="card-subtitle">Akses Event Pass dan pantau status pendaftaran Anda.</p>
                </div>
                <span class="badge badge-neutral"><?= $totalActivity ?></span>
            </div>

            <div class="card-body">
                <div class="activity-tabs" role="tablist" aria-label="Kelompok aktivitas pendaftaran">
                    <button type="button" role="tab" class="activity-tab" :class="{ 'is-active': tab === 'akan_datang' }" :aria-selected="tab === 'akan_datang'" @click="tab = 'akan_datang'">
                        <i data-lucide="calendar-clock" aria-hidden="true"></i>
                        <span>Akan Datang</span>
                        <span class="activity-tab-count"><?= count($upcoming) ?></span>
                    </button>
                    <button type="button" role="tab" class="activity-tab" :class="{ 'is-active': tab === 'berlangsung' }" :aria-selected="tab === 'berlangsung'" @click="tab = 'berlangsung'">
                        <i data-lucide="radio" aria-hidden="true"></i>
                        <span>Berlangsung</span>
                        <span class="activity-tab-count"><?= count($ongoing) ?></span>
                    </button>
                    <button type="button" role="tab" class="activity-tab" :class="{ 'is-active': tab === 'riwayat' }" :aria-selected="tab === 'riwayat'" @click="tab = 'riwayat'">
                        <i data-lucide="history" aria-hidden="true"></i>
                        <span>Riwayat</span>
                        <span class="activity-tab-count"><?= count($history) ?></span>
                    </button>
                    <button type="button" role="tab" class="activity-tab" :class="{ 'is-active': tab === 'kehadiran' }" :aria-selected="tab === 'kehadiran'" @click="tab = 'kehadiran'">
                        <i data-lucide="badge-check" aria-hidden="true"></i>
                        <span>Riwayat Kehadiran</span>
                        <span class="activity-tab-count"><?= count($attendance) ?></span>
                    </button>
                </div>

                <div class="activity-panel" x-show="tab === 'akan_datang'" role="tabpanel">
                    <?php $renderRows($upcoming, 'Tidak ada event akan datang', 'Event yang Anda daftar dan belum dimulai akan tampil di sini.'); ?>
                </div>

                <div class="activity-panel" x-show="tab === 'berlangsung'" x-cloak role="tabpanel">
                    <?php $renderRows($ongoing, 'Tidak ada event berlangsung', 'Event yang sedang berlangsung akan tampil di sini saat waktunya tiba.'); ?>
                </div>

                <div class="activity-panel" x-show="tab === 'riwayat'" x-cloak role="tabpanel">
                    <?php $renderRows($history, 'Belum ada riwayat kegiatan', 'Event yang sudah selesai, dibatalkan, atau pendaftaran yang dibatalkan tampil di sini.'); ?>
                </div>

                <div class="activity-panel" x-show="tab === 'kehadiran'" x-cloak role="tabpanel">
                    <?php $renderRows($attendance, 'Belum ada riwayat kehadiran', 'Kehadiran yang sudah dicatat penyelenggara akan muncul di sini.', true); ?>
                </div>
            </div>
        </section>
    <?php endif; ?>
</div>
