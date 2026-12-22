<?php
/**
 * Halaman pengelolaan peserta event dan check-in (QR / manual).
 *
 * Variabel: $event, $method, $isQr, $stats, $participants, $logs, $search,
 * $statusFilter, $page, $pages, $total, $perPage, $failureLabels, $isAdminViewer.
 */
use App\Services\EventManagementService;
use App\Services\EventPassService;
use App\Services\RegistrationService;

$event = is_array($event ?? null) ? $event : [];
$stats = is_array($stats ?? null) ? $stats : [];
$participants = is_array($participants ?? null) ? $participants : [];
$logs = is_array($logs ?? null) ? $logs : [];
$failureLabels = is_array($failureLabels ?? null) ? $failureLabels : [];
$method = EventPassService::normalizeMethod($method ?? EventPassService::METHOD_QR);
$isQr = $method === EventPassService::METHOD_QR;
$search = (string) ($search ?? '');
$statusFilter = (string) ($statusFilter ?? '');
$page = max(1, (int) ($page ?? 1));
$pages = max(1, (int) ($pages ?? 1));
$total = (int) ($total ?? count($participants));
$isAdminViewer = !empty($isAdminViewer);

$slug = (string) ($event['slug'] ?? '');
$eventUrl = url('/event/' . rawurlencode($slug));
$participantsUrl = url('/event/' . rawurlencode($slug) . '/peserta');
$checkinQrUrl = url('/event/' . rawurlencode($slug) . '/checkin/qr');
$checkinManualUrl = url('/event/' . rawurlencode($slug) . '/checkin/manual');

$statusMap = RegistrationService::statusMeta();
$checkinSuccess = flash('checkin_success');
$checkinSuccess = is_array($checkinSuccess) ? $checkinSuccess : [];

$eventStatus = (string) ($event['event_status'] ?? 'approved');
$eventStatusMap = EventManagementService::eventStatusMeta();
$eventStatusMeta = $eventStatusMap[$eventStatus] ?? ['label' => 'Status', 'variant' => 'neutral', 'icon' => 'info'];
$checkinAllowed = in_array($eventStatus, ['approved', 'completed'], true);

$registeredCount = (int) ($stats['registered'] ?? 0);
$checkedInCount = (int) ($stats['checked_in'] ?? 0);
$notCheckedInCount = (int) ($stats['not_checked_in'] ?? 0);
$cancelledCount = (int) ($stats['cancelled'] ?? 0);

$pageUrl = static function (int $target) use ($participantsUrl, $search, $statusFilter): string {
    $params = [];

    if ($search !== '') {
        $params['q'] = $search;
    }

    if ($statusFilter !== '') {
        $params['status'] = $statusFilter;
    }

    if ($target > 1) {
        $params['page'] = $target;
    }

    return $participantsUrl . ($params !== [] ? '?' . http_build_query($params) : '');
};
?>
<div class="page-shell checkin-shell">
    <div class="page-heading">
        <div class="page-heading-copy">
            <h1>Peserta Event</h1>
        </div>

        <div class="page-heading-actions">
            <?= render_component('button', [
                'label' => 'Lihat Event',
                'href' => $eventUrl,
                'variant' => 'secondary',
                'icon' => 'calendar-days',
            ]) ?>
            <?php if (!empty($checkinAllowed) && $registeredCount > 0): ?>
                <span class="badge badge-<?= e((string) $eventStatusMeta['variant']) ?>">
                    <i data-lucide="<?= e((string) $eventStatusMeta['icon']) ?>" aria-hidden="true"></i>
                    <?= e((string) $eventStatusMeta['label']) ?>
                </span>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($isAdminViewer): ?>
        <div class="alert alert-info event-detail-notice" role="status">
            <i data-lucide="shield" aria-hidden="true"></i>
            <div>
                <p class="alert-title">Akses Admin</p>
                <p>Anda membuka halaman pengelolaan peserta sebagai admin. Semua check-in tetap tercatat atas nama akun Anda.</p>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!$checkinAllowed): ?>
        <div class="alert alert-warning event-detail-notice" role="status">
            <i data-lucide="<?= e((string) $eventStatusMeta['icon']) ?>" aria-hidden="true"></i>
            <div>
                <p class="alert-title">Check-in belum tersedia</p>
                <p>
                    <?php if ($eventStatus === 'cancelled'): ?>
                        Event ini telah dibatalkan sehingga daftar peserta hanya dapat dilihat.
                    <?php elseif (in_array($eventStatus, ['draft', 'pending', 'rejected'], true)): ?>
                        Event berstatus <?= e((string) $eventStatusMeta['label']) ?>. Check-in dapat dilakukan setelah event terbit.
                    <?php else: ?>
                        Status event saat ini tidak memungkinkan check-in.
                    <?php endif; ?>
                </p>
            </div>
        </div>
    <?php endif; ?>

    <div class="stat-grid checkin-stats" aria-label="Statistik peserta">
        <div data-checkin-stat="registered">
            <?= render_component('stat-card', [
                'icon' => 'users-round',
                'label' => 'Terdaftar',
                'value' => $registeredCount,
                'tone' => 'primary',
            ]) ?>
        </div>
        <div data-checkin-stat="checked_in">
            <?= render_component('stat-card', [
                'icon' => 'user-check',
                'label' => 'Sudah Hadir',
                'value' => $checkedInCount,
                'tone' => 'success',
            ]) ?>
        </div>
        <div data-checkin-stat="not_checked_in">
            <?= render_component('stat-card', [
                'icon' => 'clock',
                'label' => 'Belum Hadir',
                'value' => $notCheckedInCount,
                'tone' => 'info',
            ]) ?>
        </div>
        <div data-checkin-stat="cancelled">
            <?= render_component('stat-card', [
                'icon' => 'user-x',
                'label' => 'Dibatalkan',
                'value' => $cancelledCount,
                'tone' => 'neutral',
            ]) ?>
        </div>
    </div>

    <section class="card checkin-list-card" aria-labelledby="checkin-list-title">
        <div class="card-header">
            <div>
                <h2 id="checkin-list-title" class="card-title">Daftar Peserta</h2>
                <p class="card-subtitle">
                    <?= e((string) $total) ?> peserta ditemukan
                    <span aria-hidden="true">·</span>
                    <?= $isQr ? 'check-in melalui pemindaian QR' : 'check-in manual dari daftar ini' ?>
                </p>
            </div>
        </div>

        <div class="card-body checkin-list-body">
            <form method="GET" action="<?= e($participantsUrl) ?>" class="checkin-filters" role="search">
                <div class="checkin-search-wrap">
                    <i data-lucide="search" aria-hidden="true"></i>
                    <label for="checkin-search" class="sr-only">Cari peserta</label>
                    <input type="search"
                           id="checkin-search"
                           name="q"
                           value="<?= e($search) ?>"
                           class="form-control checkin-search-input"
                           placeholder="Cari nama, email, atau ID pendaftaran..."
                           maxlength="100"
                           autocomplete="off">
                </div>

                <div>
                    <label for="checkin-status" class="sr-only">Filter status kehadiran</label>
                    <select id="checkin-status" name="status" class="form-control checkin-status-select">
                        <option value="">Semua status</option>
                        <option value="registered"<?= $statusFilter === 'registered' ? ' selected' : '' ?>>Belum Hadir (Terdaftar)</option>
                        <option value="checked_in"<?= $statusFilter === 'checked_in' ? ' selected' : '' ?>>Sudah Check-in</option>
                        <option value="cancelled"<?= $statusFilter === 'cancelled' ? ' selected' : '' ?>>Dibatalkan</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary btn-md">
                    <i data-lucide="filter" aria-hidden="true"></i>
                    <span class="btn-label">Terapkan</span>
                </button>

                <?php if ($search !== '' || $statusFilter !== ''): ?>
                    <a href="<?= e($participantsUrl) ?>" class="btn btn-secondary btn-md">
                        <i data-lucide="rotate-ccw" aria-hidden="true"></i>
                        <span class="btn-label">Reset</span>
                    </a>
                <?php endif; ?>
            </form>

            <?php if ($participants === []): ?>
                <div class="checkin-empty">
                    <?php if ($search !== '' || $statusFilter !== ''): ?>
                        <?= render_component('empty-state', [
                            'compact' => true,
                            'variant' => 'empty',
                            'title' => 'Peserta tidak ditemukan',
                            'description' => 'Tidak ada peserta yang cocok dengan pencarian atau filter status. Coba kata kunci lain atau reset filter.',
                            'actionHref' => $participantsUrl,
                            'actionLabel' => 'Reset Filter',
                            'actionIcon' => 'rotate-ccw',
                        ]) ?>
                    <?php else: ?>
                        <?= render_component('empty-state', [
                            'compact' => true,
                            'variant' => 'empty',
                            'title' => 'Belum ada peserta terdaftar',
                            'description' => 'Peserta yang mendaftar ke event ini akan tampil di halaman ini beserta status kehadirannya.',
                        ]) ?>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="checkin-table-wrap">
                    <table class="checkin-table">
                        <thead>
                            <tr>
                                <th scope="col">Peserta</th>
                                <th scope="col">ID Pendaftaran</th>
                                <th scope="col">Terdaftar</th>
                                <th scope="col">Status Kehadiran</th>
                                <th scope="col">Waktu Check-in</th>
                                <th scope="col" class="checkin-col-action">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($participants as $participant): ?>
                                <?php
                                $registrationId = (int) ($participant['id'] ?? 0);
                                $participantName = (string) ($participant['name'] ?? 'Peserta');
                                $participantEmail = (string) ($participant['email'] ?? '');
                                $participantStatus = (string) ($participant['status'] ?? 'registered');
                                $badgeMeta = $statusMap[$participantStatus] ?? ['label' => 'Status', 'variant' => 'neutral', 'icon' => 'info'];
                                $checkedInAtLabel = !empty($participant['checked_in_at'])
                                    ? tanggal_indonesia((string) $participant['checked_in_at'], true)
                                    : '-';
                                ?>
                                <tr data-participant-row
                                    data-registration-id="<?= e((string) $registrationId) ?>"
                                    data-status="<?= e($participantStatus) ?>">
                                    <td data-label="Peserta">
                                        <div class="checkin-person">
                                            <?= render_component('avatar', [
                                                'user' => [
                                                    'name' => $participantName,
                                                    'avatar' => (string) ($participant['avatar'] ?? ''),
                                                    'local_avatar' => (string) ($participant['local_avatar'] ?? ''),
                                                    'hide_google_avatar' => (int) ($participant['hide_google_avatar'] ?? 0),
                                                ],
                                                'size' => 'sm',
                                            ]) ?>
                                            <div class="checkin-person-copy">
                                                <span class="checkin-person-name"><?= e($participantName) ?></span>
                                                <span class="checkin-person-email"><?= e($participantEmail) ?></span>
                                                <?php if (!empty($participant['district_name'])): ?>
                                                    <span class="checkin-person-meta">Kec. <?= e((string) $participant['district_name']) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td data-label="ID Pendaftaran">
                                        <span class="checkin-id">#<?= e((string) $registrationId) ?></span>
                                    </td>
                                    <td data-label="Terdaftar">
                                        <span class="checkin-time"><?= e(tanggal_indonesia(isset($participant['registered_at']) ? (string) $participant['registered_at'] : null, true)) ?></span>
                                    </td>
                                    <td data-label="Status Kehadiran" data-participant-status>
                                        <?= render_component('badge', [
                                            'label' => (string) $badgeMeta['label'],
                                            'variant' => (string) $badgeMeta['variant'],
                                            'icon' => (string) $badgeMeta['icon'],
                                        ]) ?>
                                    </td>
                                    <td data-label="Waktu Check-in">
                                        <span class="checkin-time" data-participant-checkin-time><?= e($checkedInAtLabel) ?></span>
                                    </td>
                                    <td data-label="Aksi" class="checkin-col-action" data-participant-action>
                                        <?php if ($isQr): ?>
                                            <?php if ($participantStatus === 'registered'): ?>
                                                <button type="button"
                                                        class="btn btn-secondary btn-sm checkin-ticket-btn"
                                                        data-ticket-download
                                                        data-ticket-url="<?= e(url('/event/' . rawurlencode($slug) . '/peserta/' . $registrationId . '/tiket')) ?>"
                                                        aria-label="Unduh tiket QR <?= e($participantName) ?>">
                                                    <span class="btn-spinner" aria-hidden="true"></span>
                                                    <i data-lucide="download" aria-hidden="true"></i>
                                                    <span class="btn-label">Unduh Tiket</span>
                                                </button>
                                            <?php elseif ($participantStatus === 'checked_in'): ?>
                                                <span class="checkin-done">
                                                    <i data-lucide="check-circle-2" aria-hidden="true"></i>
                                                    Sudah hadir
                                                </span>
                                            <?php else: ?>
                                                <span class="checkin-muted" aria-label="Tidak ada aksi">&mdash;</span>
                                            <?php endif; ?>
                                        <?php elseif ($participantStatus === 'registered' && $checkinAllowed): ?>
                                            <form method="POST"
                                                  action="<?= e($checkinManualUrl) ?>"
                                                  class="checkin-action-form"
                                                  data-confirm="Check-in manual untuk <?= e($participantName) ?> (#<?= e((string) $registrationId) ?>)? Pastikan identitas peserta sudah diverifikasi.">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="registration_id" value="<?= e((string) $registrationId) ?>">
                                                <button type="submit" class="btn btn-primary btn-sm">
                                                    <i data-lucide="user-check" aria-hidden="true"></i>
                                                    <span class="btn-label">Check-in</span>
                                                </button>
                                            </form>
                                        <?php elseif ($participantStatus === 'checked_in'): ?>
                                            <span class="checkin-done">
                                                <i data-lucide="check-circle-2" aria-hidden="true"></i>
                                                Sudah hadir
                                            </span>
                                        <?php elseif ($participantStatus === 'registered'): ?>
                                            <span class="checkin-muted">Belum tersedia</span>
                                        <?php else: ?>
                                            <span class="checkin-muted" aria-label="Tidak ada aksi">&mdash;</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($pages > 1): ?>
                    <nav class="checkin-pagination" aria-label="Navigasi halaman peserta">
                        <p class="checkin-pagination-info">
                            Halaman <?= e((string) $page) ?> dari <?= e((string) $pages) ?>
                            <span aria-hidden="true">·</span>
                            <?= e((string) $total) ?> peserta
                        </p>
                        <div class="checkin-pagination-links">
                            <?php if ($page > 1): ?>
                                <a href="<?= e($pageUrl($page - 1)) ?>" class="btn btn-secondary btn-sm">
                                    <i data-lucide="chevron-left" aria-hidden="true"></i>
                                    <span class="btn-label">Sebelumnya</span>
                                </a>
                            <?php endif; ?>
                            <?php if ($page < $pages): ?>
                                <a href="<?= e($pageUrl($page + 1)) ?>" class="btn btn-secondary btn-sm">
                                    <span class="btn-label">Berikutnya</span>
                                    <i data-lucide="chevron-right" aria-hidden="true"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>

    <?php if ($isQr): ?>
        <section class="card checkin-scanner-card"
                 aria-labelledby="checkin-scanner-title"
                 data-checkin-scanner
                 data-checkin-url="<?= e($checkinQrUrl) ?>">
            <div class="card-header">
                <div>
                    <h2 id="checkin-scanner-title" class="card-title">Pemindai QR Event Pass</h2>
                    <p class="card-subtitle">Arahkan kamera ke QR Code peserta, atau masukkan Kode Pass sebagai cadangan.</p>
                </div>
                <span class="badge badge-primary">
                    <i data-lucide="qr-code" aria-hidden="true"></i>
                    QR Code
                </span>
            </div>

            <div class="card-body">
                <div class="checkin-scanner-grid">
                    <div class="checkin-camera">
                        <div class="checkin-camera-stage">
                            <video data-scanner-video playsinline muted aria-label="Pratinjau kamera pemindai QR"></video>
                            <canvas data-scanner-canvas hidden></canvas>
                            <div class="checkin-camera-placeholder" data-scanner-placeholder>
                                <i data-lucide="camera" aria-hidden="true"></i>
                                <p>Kamera belum aktif</p>
                                <span>Tekan "Mulai Pindai" untuk mengaktifkan kamera dan memindai QR peserta.</span>
                            </div>
                            <div class="checkin-scan-frame" aria-hidden="true"></div>
                        </div>

                        <div class="checkin-scanner-controls">
                            <button type="button" class="btn btn-primary btn-md" data-scanner-start>
                                <i data-lucide="scan-qr-code" aria-hidden="true"></i>
                                <span class="btn-label">Mulai Pindai</span>
                            </button>
                            <button type="button" class="btn btn-secondary btn-md" data-scanner-stop hidden>
                                <i data-lucide="square" aria-hidden="true"></i>
                                <span class="btn-label">Hentikan Kamera</span>
                            </button>
                        </div>

                    </div>

                    <div class="checkin-scanner-side">
                        <div class="checkin-result" data-checkin-result role="status" aria-live="polite" hidden></div>

                        <form class="checkin-code-form" data-checkin-code-form novalidate>
                            <label for="checkin-pass-token" class="form-label">Input Kode Pass (cadangan)</label>
                            <p class="form-hint">Jika kamera tidak tersedia, tempel Kode Pass 64 karakter dari halaman Event Pass peserta.</p>
                            <div class="checkin-code-row">
                                <input type="text"
                                       id="checkin-pass-token"
                                       name="token"
                                       class="form-control"
                                       autocomplete="off"
                                       autocapitalize="off"
                                       spellcheck="false"
                                       maxlength="64"
                                       placeholder="Tempel Kode Pass di sini"
                                       data-checkin-token-input>
                                <button type="submit" class="btn btn-primary btn-md" data-checkin-token-submit>
                                    <i data-lucide="send" aria-hidden="true"></i>
                                    <span class="btn-label">Validasi</span>
                                </button>
                            </div>
                        </form>

                    </div>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <section class="card checkin-log-card" aria-labelledby="checkin-log-title">
        <div class="card-header">
            <div>
                <h2 id="checkin-log-title" class="card-title">Riwayat Check-in Terbaru</h2>
                <p class="card-subtitle">Setiap percobaan check-in, berhasil maupun gagal, tercatat di database.</p>
            </div>
            <span class="badge badge-neutral"><?= e((string) count($logs)) ?> terbaru</span>
        </div>

        <div class="card-body">
            <?php if ($logs === []): ?>
                <p class="checkin-log-empty">Belum ada aktivitas check-in untuk event ini.</p>
            <?php else: ?>
                <ul class="checkin-log-list">
                    <?php foreach ($logs as $log): ?>
                        <?php
                        $logResult = (string) ($log['result'] ?? 'failed');
                        $logSuccess = $logResult === 'success';
                        $logParticipant = trim((string) ($log['participant_name'] ?? ''));
                        $logReasonKey = (string) ($log['failure_reason'] ?? '');
                        $logReason = $failureLabels[$logReasonKey] ?? 'Check-in gagal';
                        $logPerformer = trim((string) ($log['performer_name'] ?? ''));
                        $logMethod = EventPassService::methodLabel(isset($log['method']) ? (string) $log['method'] : null);
                        $logTitle = $logSuccess
                            ? ($logParticipant !== '' ? $logParticipant : 'Peserta') . ' berhasil check-in'
                            : ($logParticipant !== '' ? $logParticipant : 'Token QR tidak dikenali') . ' — ' . $logReason;
                        ?>
                        <li class="checkin-log-row">
                            <span class="checkin-log-icon<?= $logSuccess ? '' : ' is-failed' ?>" aria-hidden="true">
                                <i data-lucide="<?= $logSuccess ? 'check-circle-2' : 'x-circle' ?>"></i>
                            </span>
                            <div class="checkin-log-copy">
                                <p class="checkin-log-title"><?= e($logTitle) ?></p>
                                <p class="checkin-log-meta">
                                    <?= e(tanggal_indonesia(isset($log['created_at']) ? (string) $log['created_at'] : null, true)) ?>
                                    <span aria-hidden="true">·</span>
                                    Metode <?= e($logMethod) ?>
                                    <span aria-hidden="true">·</span>
                                    Oleh <?= e($logPerformer !== '' ? $logPerformer : 'Pengguna') ?>
                                </p>
                            </div>
                            <span class="checkin-log-side">
                                <?= render_component('badge', [
                                    'label' => $logSuccess ? 'Berhasil' : 'Gagal',
                                    'variant' => $logSuccess ? 'success' : 'danger',
                                    'icon' => $logSuccess ? 'check' : 'x',
                                ]) ?>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </section>
</div>

<?= render_component('checkin-success-modal', [
    'eventTitle' => (string) ($event['title'] ?? ''),
    'participantName' => (string) ($checkinSuccess['participant_name'] ?? ''),
    'autoOpen' => $checkinSuccess !== [],
]) ?>
