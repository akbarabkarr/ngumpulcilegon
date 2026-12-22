<?php
/**
 * Detail event untuk admin.
 *
 * Variabel: $event, $presented, $logs, $moderationLogs, $latestModeration, $statusMeta, $registrationMeta.
 */
use App\Services\ContentModerationService;

$event = is_array($event ?? null) ? $event : [];
$presented = is_array($presented ?? null) ? $presented : [];
$logs = is_array($logs ?? null) ? $logs : [];
$moderationLogs = is_array($moderationLogs ?? null) ? $moderationLogs : [];
$latestModeration = is_array($latestModeration ?? null) ? $latestModeration : null;
$statusMeta = is_array($statusMeta ?? null) ? $statusMeta : [];
$registrationMeta = is_array($registrationMeta ?? null) ? $registrationMeta : [];

$eventId = (int) ($event['id'] ?? 0);
$status = (string) ($event['event_status'] ?? 'draft');
$meta = $statusMeta[$status] ?? ['label' => ucfirst($status), 'variant' => 'neutral', 'icon' => 'circle'];
$regStatus = (string) ($event['registration_status'] ?? 'closed');
$regMeta = $registrationMeta[$regStatus] ?? ['label' => ucfirst($regStatus), 'variant' => 'neutral', 'icon' => 'circle'];
$posterUrl = !empty($presented['poster_url']) ? (string) $presented['poster_url'] : '';
$revisionNote = trim((string) ($event['revision_note'] ?? ''));
$rejectionReason = trim((string) ($event['rejection_reason'] ?? ''));
$latitude = (string) ($event['latitude'] ?? '');
$longitude = (string) ($event['longitude'] ?? '');
$quota = isset($event['quota']) && $event['quota'] !== null && $event['quota'] !== '' ? (int) $event['quota'] : null;
$participants = (int) ($event['participants_count'] ?? 0);
$fieldLabels = ContentModerationService::fieldLabels();

$decodeModerationLog = static function (array $log) use ($fieldLabels): array {
    $terms = json_decode((string) ($log['matched_terms'] ?? ''), true);
    $fields = json_decode((string) ($log['matched_fields'] ?? ''), true);
    $termList = [];
    $fieldMap = [];
    $fieldNames = [];

    if (is_array($terms)) {
        foreach ($terms as $term) {
            $term = trim((string) $term);

            if ($term !== '') {
                $termList[] = $term;
            }
        }
    }

    if (is_array($fields)) {
        foreach ($fields as $fieldKey => $fieldTerms) {
            $key = (string) $fieldKey;
            $fieldNames[] = $fieldLabels[$key] ?? $key;
            $fieldMap[$key] = is_array($fieldTerms) ? array_values(array_map('strval', $fieldTerms)) : [];
        }
    }

    return [
        'terms' => array_values(array_unique($termList)),
        'fields' => $fieldMap,
        'field_names' => array_values(array_unique($fieldNames)),
    ];
};

$latestData = $latestModeration !== null ? $decodeModerationLog($latestModeration) : ['terms' => [], 'fields' => [], 'field_names' => []];
$isApproved = $status === 'approved';
$isRejected = $status === 'rejected';
$isLegacyPending = $status === 'pending';
?>

<div class="admin-page-head">
    <div>
        <h1>Detail &amp; Moderasi Event</h1>
        <p>Periksa seluruh informasi event, status publikasi otomatis, dan riwayat pemeriksaan konten.</p>
    </div>
    <div class="admin-head-actions">
        <a class="btn btn-secondary btn-md" href="<?= e(url('/admin/event')) ?>">
            <i data-lucide="calendar-days" aria-hidden="true"></i>
            <span class="btn-label">Semua Event</span>
        </a>
        <?php if ($isApproved): ?>
            <a class="btn btn-primary btn-md" href="<?= e(url('/event/' . rawurlencode((string) ($event['slug'] ?? '')))) ?>" target="_blank" rel="noopener">
                <i data-lucide="external-link" aria-hidden="true"></i>
                <span class="btn-label">Lihat Halaman Publik</span>
            </a>
        <?php endif; ?>
    </div>
</div>

<?php if ($revisionNote !== ''): ?>
    <div class="admin-alert is-warning">
        <i data-lucide="message-square-warning" aria-hidden="true"></i>
        <div>
            <strong>Catatan moderasi lama:</strong> <?= e($revisionNote) ?>
            <br><small>Dikirim <?= e(tanggal_indonesia((string) ($event['revision_requested_at'] ?? ''), true)) ?>.</small>
        </div>
    </div>
<?php endif; ?>

<?php if ($isRejected): ?>
    <div class="admin-alert is-danger">
        <i data-lucide="x-circle" aria-hidden="true"></i>
        <div>
            <strong>Event ditolak otomatis oleh sistem.</strong>
            <?php if ($rejectionReason !== ''): ?>
                <br><?= e($rejectionReason) ?>
            <?php endif; ?>
            <?php if ($latestData['field_names'] !== []): ?>
                <br><small>Bagian terdeteksi: <?= e(implode(', ', $latestData['field_names'])) ?></small>
            <?php endif; ?>
            <?php if ($latestData['terms'] !== []): ?>
                <br><small>Kata/frasa terdeteksi: <?= e(implode(', ', $latestData['terms'])) ?></small>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<div class="admin-moderation-grid" style="margin-top:0.85rem">
    <div>
        <section class="admin-panel">
            <div class="admin-panel-body">
                <?php if ($posterUrl !== ''): ?>
                    <img class="admin-moderation-poster" src="<?= e($posterUrl) ?>" alt="Poster <?= e((string) ($event['title'] ?? 'event')) ?>">
                <?php endif; ?>

                <h2 class="admin-moderation-title"><?= e((string) ($event['title'] ?? '-')) ?></h2>

                <div class="admin-moderation-badges">
                    <span class="admin-badge is-<?= e((string) $meta['variant']) ?>">
                        <i data-lucide="<?= e((string) $meta['icon']) ?>" aria-hidden="true"></i>
                        <?= e((string) $meta['label']) ?>
                    </span>
                    <span class="admin-badge is-<?= e((string) $regMeta['variant']) ?>">
                        <i data-lucide="<?= e((string) $regMeta['icon']) ?>" aria-hidden="true"></i>
                        <?= e((string) $regMeta['label']) ?>
                    </span>
                    <?php if ($isRejected): ?>
                        <span class="admin-badge is-danger">Ditolak otomatis</span>
                    <?php endif; ?>
                    <span class="admin-badge is-neutral">#<?= $eventId ?></span>
                </div>

                <dl class="admin-dl">
                    <div>
                        <dt>Penyelenggara</dt>
                        <dd>
                            <?= e((string) ($event['organizer_name'] ?? '-')) ?>
                            <small><?= e((string) ($event['organizer_email'] ?? '-')) ?></small>
                        </dd>
                    </div>
                    <div>
                        <dt>Kategori</dt>
                        <dd><?= e((string) ($event['category_name'] ?? '-')) ?></dd>
                    </div>
                    <div>
                        <dt>Mulai</dt>
                        <dd><?= e(tanggal_indonesia((string) ($event['start_at'] ?? ''), true)) ?></dd>
                    </div>
                    <div>
                        <dt>Selesai</dt>
                        <dd><?= e(tanggal_indonesia((string) ($event['end_at'] ?? ''), true)) ?></dd>
                    </div>
                    <div>
                        <dt>Batas Pendaftaran</dt>
                        <dd>
                            <?= !empty($event['registration_deadline']) ? e(tanggal_indonesia((string) $event['registration_deadline'], true)) : 'Tanpa batas waktu' ?>
                        </dd>
                    </div>
                    <div>
                        <dt>Harga</dt>
                        <dd><?= e((string) ($presented['price_label'] ?? '-')) ?></dd>
                    </div>
                    <div>
                        <dt>Metode Check-in</dt>
                        <dd>
                            <?= e(\App\Services\EventPassService::methodLabel($event['checkin_method'] ?? null)) ?>
                            <small>
                                <?= ($event['checkin_method'] ?? 'qr') === \App\Services\EventPassService::METHOD_MANUAL
                                    ? 'Verifikasi manual oleh penyelenggara'
                                    : 'Event Pass dengan QR Code unik' ?>
                            </small>
                        </dd>
                    </div>
                    <div>
                        <dt>Kuota &amp; Peserta</dt>
                        <dd>
                            <?= $quota === null ? 'Tanpa batas kuota' : 'Kuota ' . $quota . ' peserta' ?>
                            <small><?= $participants ?> peserta terdaftar aktif</small>
                        </dd>
                    </div>
                    <div>
                        <dt>Kontak Penyelenggara</dt>
                        <dd><?= e((string) ($event['contact'] ?? '') !== '' ? (string) $event['contact'] : '-') ?></dd>
                    </div>
                </dl>

                <div class="admin-moderation-section">
                    <h3>Deskripsi Event</h3>
                    <p><?= e((string) ($event['description'] ?? '-')) ?></p>
                </div>

                <?php if (trim((string) ($event['participant_terms'] ?? '')) !== ''): ?>
                    <div class="admin-moderation-section">
                        <h3>Syarat &amp; Ketentuan Peserta</h3>
                        <p><?= e((string) $event['participant_terms']) ?></p>
                    </div>
                <?php endif; ?>

                <?php if (trim((string) ($event['additional_info'] ?? '')) !== ''): ?>
                    <div class="admin-moderation-section">
                        <h3>Informasi Tambahan</h3>
                        <p><?= e((string) $event['additional_info']) ?></p>
                    </div>
                <?php endif; ?>

                <div class="admin-moderation-section">
                    <h3>Lokasi</h3>
                    <p>
                        <?= e((string) ($event['location_name'] ?? '-')) ?><br>
                        <?= e((string) ($event['address'] ?? '')) ?><?php if (!empty($event['village_name'])): ?>, Kel. <?= e((string) $event['village_name']) ?><?php endif; ?><?php if (!empty($event['district_name'])): ?>, Kec. <?= e((string) $event['district_name']) ?><?php endif; ?><br>
                        <small>Koordinat: <?= e($latitude) ?>, <?= e($longitude) ?></small>
                    </p>
                    <div class="event-view-map"
                         data-event-view-map
                         data-latitude="<?= e($latitude) ?>"
                         data-longitude="<?= e($longitude) ?>"
                         data-title="<?= e((string) ($event['location_name'] ?? 'Lokasi event')) ?>"
                         style="margin-top:0.65rem;border-radius:14px;overflow:hidden"></div>
                    <?php if (!empty($presented['maps_url']) || !empty($presented['maps_search_url'])): ?>
                        <div style="margin-top:0.6rem;display:flex;flex-wrap:wrap;gap:0.5rem">
                            <?php if (!empty($presented['maps_url'])): ?>
                                <a class="btn btn-secondary btn-sm" href="<?= e((string) $presented['maps_url']) ?>" target="_blank" rel="noopener noreferrer">
                                    <i data-lucide="navigation" aria-hidden="true"></i>
                                    <span>Petunjuk Arah</span>
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($presented['maps_search_url'])): ?>
                                <a class="btn btn-secondary btn-sm" href="<?= e((string) $presented['maps_search_url']) ?>" target="_blank" rel="noopener noreferrer">
                                    <i data-lucide="search" aria-hidden="true"></i>
                                    <span>Cari Tempat di Google Maps</span>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    </div>

    <aside>
        <section class="admin-action-card">
            <h3>Peserta &amp; Check-in</h3>
            <p class="admin-field-hint" style="margin:0 0 0.75rem">Kelola daftar peserta dan catat kehadiran peserta event ini.</p>
            <a href="<?= e(url('/event/' . rawurlencode((string) $event['slug']) . '/peserta')) ?>" class="btn btn-secondary btn-md btn-block">
                <i data-lucide="users-round" aria-hidden="true"></i>
                <span class="btn-label">Kelola Peserta</span>
            </a>
        </section>

        <section class="admin-action-card">
            <h3>Status Publikasi</h3>

            <?php if ($isApproved): ?>
                <div class="admin-action-stack">
                    <div class="admin-alert is-success">
                        <i data-lucide="check-circle-2" aria-hidden="true"></i>
                        <div>Event lolos moderasi konten otomatis dan tampil di publik.</div>
                    </div>
                    <form method="POST" action="<?= e(url('/admin/event/' . $eventId . '/batalkan')) ?>" data-confirm="Batalkan event yang sudah terbit ini?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="return_to" value="/admin/event/<?= $eventId ?>">
                        <button type="submit" class="btn btn-danger btn-md btn-block">
                            <i data-lucide="ban" aria-hidden="true"></i>
                            <span class="btn-label">Batalkan Event</span>
                        </button>
                    </form>
                </div>
            <?php elseif ($isRejected): ?>
                <div class="admin-alert is-danger">
                    <i data-lucide="x-circle" aria-hidden="true"></i>
                    <div>Event ditolak otomatis dan tidak tampil di publik. Penyelenggara dapat memperbaiki konten lalu mengirim ulang.</div>
                </div>
            <?php elseif ($isLegacyPending): ?>
                <div class="admin-alert is-warning">
                    <i data-lucide="triangle-alert" aria-hidden="true"></i>
                    <div>Event ini memakai status lama menunggu review. Tidak ada persetujuan manual; penyelenggara perlu memperbaiki atau mengirim ulang event agar diperiksa otomatis.</div>
                </div>
            <?php else: ?>
                <p class="admin-field-hint" style="margin:0">
                    Event berstatus <strong><?= e((string) $meta['label']) ?></strong>. Moderasi konten berjalan otomatis saat event dikirim atau diubah.
                </p>
            <?php endif; ?>
        </section>

        <section class="admin-action-card">
            <h3>Riwayat Moderasi Otomatis</h3>
            <?php if (empty($moderationLogs)): ?>
                <p class="admin-field-hint" style="margin:0">Belum ada pemeriksaan konten otomatis untuk event ini.</p>
            <?php else: ?>
                <div class="admin-log-list">
                    <?php foreach ($moderationLogs as $moderationLog): ?>
                        <?php
                        $logData = $decodeModerationLog($moderationLog);
                        $logApproved = (string) ($moderationLog['result'] ?? '') === 'approved';
                        $reasonLabels = ContentModerationService::reasonLabels();
                        $reasonType = (string) ($moderationLog['reason_type'] ?? '');

                        if (!isset($reasonLabels[$reasonType])) {
                            $reasonType = ContentModerationService::REASON_FORBIDDEN;
                        }

                        $reasonBadgeClass = $reasonType === ContentModerationService::REASON_NONSENSE
                            ? 'warning'
                            : ($reasonType === ContentModerationService::REASON_MINIMUM ? 'info' : 'danger');
                        ?>
                        <div class="admin-log-item" style="padding:0.6rem 0">
                            <div class="admin-log-body">
                                <p class="admin-log-text">
                                    <span class="admin-badge is-<?= $logApproved ? 'success' : 'danger' ?>"><?= $logApproved ? 'Lolos' : 'Ditolak' ?></span>
                                    <?php if (!$logApproved): ?>
                                        <span class="admin-badge is-<?= e($reasonBadgeClass) ?>" style="margin-left:0.25rem"><?= e($reasonLabels[$reasonType] ?? $reasonType) ?></span>
                                        <br>Kata/frasa/pola: <?= e($logData['terms'] !== [] ? implode(', ', $logData['terms']) : '-') ?>
                                        <br>Bagian: <?= e($logData['field_names'] !== [] ? implode(', ', $logData['field_names']) : '-') ?>
                                    <?php endif; ?>
                                </p>
                                <?php if (!$logApproved && trim((string) ($moderationLog['reason'] ?? '')) !== ''): ?>
                                    <p class="admin-field-hint" style="margin:0.25rem 0 0"><?= e((string) $moderationLog['reason']) ?></p>
                                <?php endif; ?>
                                <p class="admin-log-meta">
                                    <span><?= e(tanggal_indonesia((string) ($moderationLog['created_at'] ?? ''), true)) ?></span>
                                    <span>Sistem otomatis</span>
                                </p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="admin-action-card">
            <h3>Riwayat Aktivitas Admin</h3>
            <?php if (empty($logs)): ?>
                <p class="admin-field-hint" style="margin:0">Belum ada aktivitas admin untuk event ini.</p>
            <?php else: ?>
                <div class="admin-log-list">
                    <?php foreach ($logs as $log): ?>
                        <div class="admin-log-item" style="padding:0.6rem 0">
                            <div class="admin-log-body">
                                <p class="admin-log-text"><?= e((string) ($log['description'] ?? '')) ?></p>
                                <p class="admin-log-meta">
                                    <span><?= e((string) ($log['admin_name'] ?? 'Admin')) ?></span>
                                    <span><?= e(tanggal_indonesia((string) ($log['created_at'] ?? ''), true)) ?></span>
                                </p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="admin-action-card">
            <h3>Info Tambahan</h3>
            <dl class="admin-dl" style="grid-template-columns:minmax(0,1fr)">
                <div>
                    <dt>Dibuat</dt>
                    <dd><?= e(tanggal_indonesia((string) ($event['created_at'] ?? ''), true)) ?></dd>
                </div>
                <div>
                    <dt>Terakhir Diperbarui</dt>
                    <dd><?= e(tanggal_indonesia((string) ($event['updated_at'] ?? ''), true)) ?></dd>
                </div>
                <?php if (!empty($event['approved_at'])): ?>
                    <div>
                        <dt>Dipublikasikan</dt>
                        <dd>
                            <?= e(tanggal_indonesia((string) $event['approved_at'], true)) ?>
                            <?php if (!empty($event['approver_name'])): ?>
                                <small>Oleh <?= e((string) $event['approver_name']) ?></small>
                            <?php else: ?>
                                <small>Moderasi konten otomatis</small>
                            <?php endif; ?>
                        </dd>
                    </div>
                <?php endif; ?>
            </dl>
        </section>
    </aside>
</div>
