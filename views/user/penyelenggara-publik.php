<?php
/**
 * Halaman publik profil penyelenggara.
 * Menampilkan identitas organisasi, badge verifikasi, reputasi faktual,
 * event yang pernah diselenggarakan, dan riwayat pelanggaran terkonfirmasi.
 *
 * Variabel: $profile, $verificationMeta, $violationTypes, $isSelf
 */
use App\Services\EventManagementService;

$profile = is_array($profile ?? null) ? $profile : [];
$verificationMeta = is_array($verificationMeta ?? null) ? $verificationMeta : [];
$violationTypes = is_array($violationTypes ?? null) ? $violationTypes : [];
$isSelf = !empty($isSelf);

$profileId = (int) ($profile['id'] ?? 0);
$orgName = (string) ($profile['organization_name'] ?? 'Penyelenggara');
$initial = mb_strtoupper(mb_substr($orgName !== '' ? $orgName : 'P', 0, 1));
$status = (string) ($profile['verification_status'] ?? 'unverified');
$statusInfo = $verificationMeta[$status] ?? ['label' => 'Belum Terverifikasi', 'variant' => 'neutral', 'icon' => 'shield', 'hint' => ''];
$verified = $status === 'approved';
$reputation = is_array($profile['reputation'] ?? null) ? $profile['reputation'] : [
    'events_organized' => 0,
    'total_participants' => 0,
    'total_checkins' => 0,
    'cancellations' => 0,
    'confirmed_violations' => 0,
];
$reputationLabel = (string) ($profile['reputation_label'] ?? 'new');
$events = is_array($profile['events'] ?? null) ? $profile['events'] : [];
$violations = is_array($profile['violations'] ?? null) ? $profile['violations'] : [];
$eventStatusMap = EventManagementService::eventStatusMeta();
?>

<style>[x-cloak]{display:none!important}</style>

<div class="page-shell is-narrow">
    <div class="event-detail-topbar">
        <a href="<?= e(url('/jelajahi')) ?>" class="event-detail-back">
            <i data-lucide="arrow-left" aria-hidden="true"></i>
            <span>Jelajahi Event</span>
        </a>
    </div>

    <section class="profile-hero public-organizer-hero" aria-labelledby="organizer-public-name">
        <div class="profile-cover" aria-hidden="true"></div>
        <div class="profile-hero-body">
            <div class="profile-avatar public-organizer-avatar" aria-hidden="true"><?= e($initial) ?></div>

            <div class="profile-identity">
                <div class="profile-name-row">
                    <h1 id="organizer-public-name" class="profile-name"><?= e($orgName) ?></h1>
                </div>

                <div class="profile-meta">
                    <?= render_component('badge', [
                        'label' => (string) $statusInfo['label'],
                        'variant' => (string) $statusInfo['variant'],
                        'icon' => (string) $statusInfo['icon'],
                    ]) ?>
                    <span class="badge <?= $reputationLabel === 'good' ? 'badge-success' : 'badge-neutral' ?> badge-dot">
                        Reputasi <?= $reputationLabel === 'good' ? 'Baik' : 'Baru' ?>
                    </span>
                    <span class="meta-chip">
                        <i data-lucide="building-2" aria-hidden="true"></i>
                        <span><?= e((string) ($profile['organization_type'] ?? '-')) ?></span>
                    </span>
                    <?php if (!empty($profile['district_name'])): ?>
                        <span class="meta-chip">
                            <i data-lucide="map-pin" aria-hidden="true"></i>
                            <span><?= e((string) $profile['district_name']) ?></span>
                        </span>
                    <?php endif; ?>
                </div>

                <?php if (trim((string) ($profile['description'] ?? '')) !== ''): ?>
                    <p class="profile-bio"><?= nl2br(e((string) $profile['description'])) ?></p>
                <?php endif; ?>
            </div>

            <div class="profile-actions">
                <?php if ($isSelf): ?>
                    <?= render_component('button', [
                        'label' => 'Kelola Profil',
                        'href' => url('/penyelenggara'),
                        'variant' => 'primary',
                        'icon' => 'settings',
                    ]) ?>
                <?php else: ?>
                    <?= render_component('button', [
                        'label' => 'Laporkan Penyelenggara',
                        'href' => url('/lapor/penyelenggara/' . $profileId),
                        'variant' => 'secondary',
                        'icon' => 'flag',
                    ]) ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <div class="profile-grid">
        <section class="card profile-card" aria-labelledby="organizer-public-contact-title">
            <div class="profile-card-head">
                <span class="profile-card-icon" aria-hidden="true"><i data-lucide="contact"></i></span>
                <div>
                    <h2 id="organizer-public-contact-title" class="profile-card-title">Kontak Resmi</h2>
                    <p class="profile-card-subtitle">Informasi kontak yang dibagikan penyelenggara.</p>
                </div>
            </div>
            <div class="profile-card-body">
                <div class="info-list">
                    <div class="info-row">
                        <span class="info-label">Kontak</span>
                        <span class="info-value"><?= e((string) ($profile['contact'] ?? '-') ?: '-') ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Pemilik Akun</span>
                        <span class="info-value"><?= e((string) ($profile['owner_name'] ?? '-')) ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Profil Dibuat</span>
                        <span class="info-value"><?= e(tanggal_indonesia((string) ($profile['created_at'] ?? ''), false)) ?></span>
                    </div>
                </div>
            </div>
        </section>

        <section class="card profile-card organizer-reputation-card" aria-labelledby="organizer-public-reputation-title">
            <div class="profile-card-head">
                <span class="profile-card-icon" aria-hidden="true"><i data-lucide="shield-check"></i></span>
                <div>
                    <h2 id="organizer-public-reputation-title" class="profile-card-title">Reputasi Penyelenggara</h2>
                    <p class="profile-card-subtitle">Data faktual tanpa skor otomatis.</p>
                </div>
            </div>
            <div class="profile-card-body">
                <div class="reputation-grid">
                    <div class="reputation-item">
                        <span class="reputation-icon" aria-hidden="true"><i data-lucide="calendar-check"></i></span>
                        <span class="reputation-value"><?= (int) $reputation['events_organized'] ?></span>
                        <span class="reputation-label">Event Terselenggara</span>
                    </div>
                    <div class="reputation-item">
                        <span class="reputation-icon" aria-hidden="true"><i data-lucide="users"></i></span>
                        <span class="reputation-value"><?= (int) $reputation['total_participants'] ?></span>
                        <span class="reputation-label">Total Peserta</span>
                    </div>
                    <div class="reputation-item">
                        <span class="reputation-icon" aria-hidden="true"><i data-lucide="user-check"></i></span>
                        <span class="reputation-value"><?= (int) $reputation['total_checkins'] ?></span>
                        <span class="reputation-label">Total Check-in</span>
                    </div>
                    <div class="reputation-item">
                        <span class="reputation-icon" aria-hidden="true"><i data-lucide="ban"></i></span>
                        <span class="reputation-value"><?= (int) $reputation['cancellations'] ?></span>
                        <span class="reputation-label">Event Dibatalkan</span>
                    </div>
                    <div class="reputation-item<?= (int) $reputation['confirmed_violations'] > 0 ? ' is-danger' : '' ?>">
                        <span class="reputation-icon" aria-hidden="true"><i data-lucide="shield-alert"></i></span>
                        <span class="reputation-value"><?= (int) $reputation['confirmed_violations'] ?></span>
                        <span class="reputation-label">Pelanggaran Terkonfirmasi</span>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <?php if ($violations !== []): ?>
        <section class="card organizer-violations-card" aria-labelledby="organizer-violations-title">
            <div class="card-header">
                <div>
                    <h2 id="organizer-violations-title" class="card-title">Pelanggaran Terkonfirmasi</h2>
                    <p class="card-subtitle">Hanya pelanggaran yang sudah dikonfirmasi admin melalui investigasi laporan.</p>
                </div>
                <span class="badge badge-danger"><?= count($violations) ?></span>
            </div>
            <div class="card-body">
                <div class="list-plain">
                    <?php foreach ($violations as $violation): ?>
                        <?php
                        $vType = (string) ($violation['violation_type'] ?? '');
                        $vLabel = (string) ($violationTypes[$vType] ?? ucfirst(str_replace('_', ' ', $vType)));
                        ?>
                        <div class="list-row">
                            <span class="icon-tile icon-tile-sm icon-tile-danger" aria-hidden="true"><i data-lucide="shield-alert"></i></span>
                            <div class="list-row-body">
                                <p class="list-row-title"><?= e($vLabel) ?></p>
                                <div class="list-row-meta">
                                    <span><i data-lucide="calendar" aria-hidden="true"></i> <?= e(tanggal_indonesia((string) ($violation['created_at'] ?? ''), false)) ?></span>
                                    <?php if (!empty($violation['action_taken'])): ?>
                                        <span><i data-lucide="gavel" aria-hidden="true"></i> Tindakan: <?= e((string) $violation['action_taken']) ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($violation['event_title'])): ?>
                                        <span><i data-lucide="calendar-days" aria-hidden="true"></i> <?= e((string) $violation['event_title']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php if (trim((string) ($violation['description'] ?? '')) !== ''): ?>
                                    <p class="organizer-history-note"><?= e((string) $violation['description']) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <section class="card organizer-events-card" aria-labelledby="organizer-events-title">
        <div class="card-header">
            <div>
                <h2 id="organizer-events-title" class="card-title">Event Penyelenggara</h2>
                <p class="card-subtitle">Event yang sudah terbit atau selesai diselenggarakan.</p>
            </div>
            <span class="badge badge-neutral"><?= count($events) ?></span>
        </div>
        <div class="card-body">
            <?php if ($events === []): ?>
                <?= render_component('empty-state', [
                    'compact' => true,
                    'variant' => 'empty',
                    'title' => 'Belum ada event publik',
                    'description' => 'Event yang lolos moderasi dan terbit akan tampil di halaman profil penyelenggara ini.',
                ]) ?>
            <?php else: ?>
                <div class="org-event-grid">
                    <?php foreach ($events as $eventItem): ?>
                        <?php
                        $evStatus = (string) ($eventItem['event_status'] ?? 'approved');
                        $evMeta = $eventStatusMap[$evStatus] ?? ['label' => ucfirst($evStatus), 'variant' => 'neutral', 'icon' => 'calendar'];
                        $evSlug = (string) ($eventItem['slug'] ?? '');
                        $evPoster = !empty($eventItem['poster']) ? url(ltrim((string) $eventItem['poster'], '/')) : '';
                        ?>
                        <article class="org-event-card">
                            <a class="org-event-poster" href="<?= e(url('/event/' . rawurlencode($evSlug))) ?>">
                                <?php if ($evPoster !== ''): ?>
                                    <img src="<?= e($evPoster) ?>" alt="Poster <?= e((string) ($eventItem['title'] ?? 'event')) ?>" loading="lazy">
                                <?php else: ?>
                                    <span class="event-card-placeholder" aria-hidden="true">
                                        <i data-lucide="<?= e(preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($eventItem['category_icon'] ?? 'shapes'))) ?: 'shapes') ?>"></i>
                                    </span>
                                <?php endif; ?>
                            </a>
                            <div class="org-event-body">
                                <span class="badge badge-<?= e((string) $evMeta['variant']) ?>"><?= e((string) $evMeta['label']) ?></span>
                                <h3 class="org-event-title">
                                    <a href="<?= e(url('/event/' . rawurlencode($evSlug))) ?>"><?= e((string) ($eventItem['title'] ?? 'Event')) ?></a>
                                </h3>
                                <p class="org-event-meta">
                                    <i data-lucide="calendar" aria-hidden="true"></i>
                                    <?= e(tanggal_indonesia((string) ($eventItem['start_at'] ?? ''), true)) ?>
                                </p>
                                <?php if (!empty($eventItem['location_name'])): ?>
                                    <p class="org-event-meta">
                                        <i data-lucide="map-pin" aria-hidden="true"></i>
                                        <?= e((string) $eventItem['location_name']) ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>
