<?php
/**
 * Halaman detail pendaftaran peserta dan Event Pass.
 *
 * Variabel: $detail, $user
 */
use App\Services\EventPassService;

$detail = is_array($detail ?? null) ? $detail : [];
$registration = is_array($detail['registration'] ?? null) ? $detail['registration'] : [];
$statusMeta = is_array($detail['status_meta'] ?? null) ? $detail['status_meta'] : ['label' => 'Status', 'variant' => 'neutral', 'icon' => 'info'];
$method = (string) ($detail['method'] ?? EventPassService::METHOD_QR);
$methodMeta = is_array($detail['method_meta'] ?? null) ? $detail['method_meta'] : [];
$passActive = !empty($detail['pass_active']);
$passToken = is_string($detail['pass_token'] ?? null) ? $detail['pass_token'] : '';
$canCancel = !empty($detail['can_cancel']);
$user = is_array($user ?? null) ? $user : [];

$registrationId = (int) ($registration['id'] ?? 0);
$status = (string) ($registration['status'] ?? 'cancelled');
$slug = (string) ($registration['slug'] ?? '');
$eventTitle = (string) ($registration['title'] ?? 'Event');
$eventUrl = $slug !== '' ? url('/event/' . rawurlencode($slug)) : url('/peta');
$categoryIcon = preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($registration['category_icon'] ?? ''))) ?: 'shapes';
$posterUrl = !empty($registration['poster']) ? url(ltrim((string) $registration['poster'], '/')) : '';
$organizerName = (string) ($registration['organizer_name'] ?? 'Penyelenggara');
$organizerContact = (string) ($registration['organizer_contact'] ?? '');
$organizerProfileId = (int) ($registration['organizer_profile_id'] ?? 0);
$organizerVerified = ($registration['organizer_verification_status'] ?? '') === 'approved';
$priceType = (string) ($registration['price_type'] ?? 'free');
$price = (float) ($registration['price'] ?? 0);
$priceLabel = $priceType === 'paid' ? 'Rp ' . number_format($price, 0, ',', '.') : 'Gratis';
$isCancelled = $status === 'cancelled';
$isCheckedIn = $status === 'checked_in';
$eventStatus = (string) ($registration['event_status'] ?? 'approved');
$isEventCancelled = $eventStatus === 'cancelled';
$isManual = $method === EventPassService::METHOD_MANUAL;
$eventStartLabel = tanggal_indonesia(isset($registration['start_at']) ? (string) $registration['start_at'] : null, true);
$eventEndLabel = tanggal_indonesia(isset($registration['end_at']) ? (string) $registration['end_at'] : null, true);
$eventLocationLabel = trim((string) ($registration['location_name'] ?? ''));
$districtLabel = trim((string) ($registration['district_name'] ?? ''));

if ($districtLabel !== '') {
    $eventLocationLabel .= ($eventLocationLabel !== '' ? ', Kec. ' : 'Kec. ') . $districtLabel;
}

if ($eventLocationLabel === '') {
    $eventLocationLabel = '-';
}

$participantName = (string) ($user['name'] ?? '-');
$statusLabel = (string) ($statusMeta['label'] ?? 'Terdaftar');

$formatEventTime = static function (?string $utcDateTime): string {
    if ($utcDateTime === null || $utcDateTime === '') {
        return '-';
    }

    try {
        $date = new DateTimeImmutable($utcDateTime, new DateTimeZone('UTC'));
    } catch (Exception) {
        return '-';
    }

    $date = $date->setTimezone(new DateTimeZone((string) config('app.display_timezone', 'Asia/Jakarta')));

    return $date->format('H.i') . ' WIB';
};

$eventStartRaw = isset($registration['start_at']) ? (string) $registration['start_at'] : null;
$eventEndRaw = isset($registration['end_at']) ? (string) $registration['end_at'] : null;
$eventStartDateLabel = tanggal_indonesia($eventStartRaw, false);
$eventStartTimeLabel = $formatEventTime($eventStartRaw);
$eventEndDateLabel = tanggal_indonesia($eventEndRaw, false);
$eventEndTimeLabel = $formatEventTime($eventEndRaw);
$eventLocationName = trim((string) ($registration['location_name'] ?? ''));
$eventLocationName = $eventLocationName !== '' ? $eventLocationName : '-';
$eventDistrictLine = $districtLabel !== '' ? 'Kec. ' . $districtLabel : '';
$filenameParticipant = trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', $participantName), '-');
$filenameParticipant = $filenameParticipant !== '' ? $filenameParticipant : 'Peserta';
$passFilename = 'Event-Pass-' . $filenameParticipant . '.png';
?>
<div class="page-shell is-narrow registration-shell">
    <div class="event-detail-topbar">
        <a href="<?= e(url('/aktivitas')) ?>" class="event-detail-back">
            <i data-lucide="arrow-left" aria-hidden="true"></i>
            <span>Aktivitas Saya</span>
        </a>
    </div>

    <div class="page-heading">
        <div class="page-heading-copy">
            <h1>Detail Pendaftaran</h1>
        </div>
        <div class="page-heading-actions">
            <?php if ($slug !== '' && in_array($eventStatus, ['approved', 'completed', 'cancelled'], true)): ?>
                <?= render_component('button', [
                    'label' => 'Lapor',
                    'href' => url('/lapor/event/' . rawurlencode($slug)),
                    'variant' => 'ghost',
                    'icon' => 'flag',
                    'class' => 'registration-report-btn',
                ]) ?>
            <?php endif; ?>
            <?= render_component('button', [
                'label' => 'Lihat Event',
                'href' => $eventUrl,
                'variant' => 'secondary',
                'icon' => 'calendar-days',
            ]) ?>
        </div>
    </div>

    <?php if ($isEventCancelled): ?>
        <div class="alert alert-danger event-detail-notice" role="status">
            <i data-lucide="ban" aria-hidden="true"></i>
            <div>
                <p class="alert-title">Event Dibatalkan</p>
                <p>Event ini telah dibatalkan oleh penyelenggara atau admin. Event Pass dinonaktifkan dan pendaftaran tidak dapat digunakan.</p>
            </div>
        </div>
    <?php elseif ($isCancelled): ?>
        <div class="alert alert-danger event-detail-notice" role="status">
            <i data-lucide="x-circle" aria-hidden="true"></i>
            <div>
                <p class="alert-title">Pendaftaran Dibatalkan</p>
                <p>Pendaftaran ini sudah dibatalkan. Kuota peserta telah diperbarui dan Event Pass dinonaktifkan.</p>
            </div>
        </div>
    <?php elseif ($isCheckedIn): ?>
        <div class="alert alert-success event-detail-notice" role="status">
            <i data-lucide="check-circle-2" aria-hidden="true"></i>
            <div>
                <p class="alert-title">Sudah Check-in</p>
                <p>Kehadiran Anda telah tercatat oleh penyelenggara event.</p>
            </div>
        </div>
    <?php else: ?>
        <div class="alert alert-info event-detail-notice" role="status">
            <i data-lucide="ticket" aria-hidden="true"></i>
            <div>
                <p class="alert-title">Pendaftaran Aktif</p>
                <p>Tunjukkan Event Pass atau bukti pendaftaran kepada penyelenggara saat check-in.</p>
            </div>
        </div>
    <?php endif; ?>

    <div class="registration-grid">
        <section class="card event-detail-card" aria-labelledby="registration-event-title">
            <div class="profile-card-head">
                <span class="profile-card-icon" aria-hidden="true"><i data-lucide="<?= e($categoryIcon) ?>"></i></span>
                <div>
                    <h2 id="registration-event-title" class="profile-card-title">Informasi Event</h2>
                    <p class="profile-card-subtitle"><?= e((string) ($registration['category_name'] ?? 'Event')) ?></p>
                </div>
            </div>
            <div class="profile-card-body">
                <div class="registration-event-head">
                        <?php if ($posterUrl !== ''): ?>
                            <div class="registration-event-poster">
                                <img src="<?= e($posterUrl) ?>" alt="Poster <?= e($eventTitle) ?>">
                            </div>
                        <?php endif; ?>
                        <div>
                            <h3 class="registration-event-title">
                                <a href="<?= e($eventUrl) ?>"><?= e($eventTitle) ?></a>
                            </h3>
                            <div class="event-detail-badges">
                                <?= render_component('badge', [
                                    'label' => (string) ($statusMeta['label'] ?? 'Status'),
                                    'variant' => (string) ($statusMeta['variant'] ?? 'neutral'),
                                    'icon' => (string) ($statusMeta['icon'] ?? 'info'),
                                ]) ?>
                                <?= render_component('badge', [
                                    'label' => (string) ($methodMeta['short'] ?? 'QR Code'),
                                    'variant' => $isManual ? 'neutral' : 'primary',
                                    'icon' => (string) ($methodMeta['icon'] ?? 'qr-code'),
                                ]) ?>
                            </div>
                        </div>
                    </div>

                    <ul class="event-detail-meta registration-meta">
                        <li>
                            <span class="icon-tile icon-tile-sm" aria-hidden="true"><i data-lucide="calendar-clock"></i></span>
                            <div>
                                <span class="event-detail-meta-label">Jadwal</span>
                                <span class="event-detail-meta-value">
                                    <?= e(tanggal_indonesia(isset($registration['start_at']) ? (string) $registration['start_at'] : null, true)) ?>
                                    <br>
                                    hingga <?= e(tanggal_indonesia(isset($registration['end_at']) ? (string) $registration['end_at'] : null, true)) ?>
                                </span>
                            </div>
                        </li>
                        <li>
                            <span class="icon-tile icon-tile-sm" aria-hidden="true"><i data-lucide="map-pin"></i></span>
                            <div>
                                <span class="event-detail-meta-label">Lokasi</span>
                                <span class="event-detail-meta-value">
                                    <?= e((string) ($registration['location_name'] ?? '-')) ?>
                                    <?php if (!empty($registration['district_name'])): ?>
                                        <br>Kec. <?= e((string) $registration['district_name']) ?>
                                    <?php endif; ?>
                                </span>
                            </div>
                        </li>
                        <li>
                            <span class="icon-tile icon-tile-sm" aria-hidden="true"><i data-lucide="user-round"></i></span>
                            <div>
                                <span class="event-detail-meta-label">Penyelenggara</span>
                                <span class="event-detail-meta-value">
                                    <?php if ($organizerProfileId > 0): ?>
                                        <a href="<?= e(url('/penyelenggara/' . $organizerProfileId)) ?>"><?= e($organizerName) ?></a>
                                    <?php else: ?>
                                        <?= e($organizerName) ?>
                                    <?php endif; ?>
                                    <?php if ($organizerVerified): ?>
                                        <span class="badge badge-success badge-dot" style="margin-left:0.35rem">Terverifikasi</span>
                                    <?php endif; ?>
                                    <?php if ($organizerContact !== ''): ?>
                                        <br><?= e($organizerContact) ?>
                                    <?php endif; ?>
                                </span>
                            </div>
                        </li>
                        <li>
                            <span class="icon-tile icon-tile-sm" aria-hidden="true"><i data-lucide="wallet"></i></span>
                            <div>
                                <span class="event-detail-meta-label">Harga</span>
                                <span class="event-detail-meta-value"><?= e($priceLabel) ?></span>
                            </div>
                        </li>
                </ul>
            </div>
        </section>

        <aside class="event-detail-side">
            <section class="card event-detail-card" aria-labelledby="registration-status-title">
                <div class="profile-card-head">
                    <span class="profile-card-icon" aria-hidden="true"><i data-lucide="badge-check"></i></span>
                    <div>
                        <h2 id="registration-status-title" class="profile-card-title">Status Kepesertaan</h2>
                        <p class="profile-card-subtitle">Pantau status pendaftaran Anda.</p>
                    </div>
                </div>
                <div class="profile-card-body">
                    <div class="registration-status-banner">
                        <span class="event-pass-status-icon" aria-hidden="true"><i data-lucide="<?= e((string) ($statusMeta['icon'] ?? 'info')) ?>"></i></span>
                        <div>
                            <span class="info-label">Status Pendaftaran</span>
                            <span class="registration-status-value"><?= e($statusLabel) ?></span>
                        </div>
                    </div>

                    <div class="info-list">
                        <div class="info-row">
                            <span class="info-label">ID Pendaftaran</span>
                            <span class="info-value">#<?= e((string) $registrationId) ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Tanggal Daftar</span>
                            <span class="info-value"><?= e(tanggal_indonesia(isset($registration['registered_at']) ? (string) $registration['registered_at'] : null, true)) ?></span>
                        </div>
                        <?php if (!empty($registration['checked_in_at'])): ?>
                            <div class="info-row">
                                <span class="info-label">Waktu Check-in</span>
                                <span class="info-value"><?= e(tanggal_indonesia((string) $registration['checked_in_at'], true)) ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($registration['cancelled_at'])): ?>
                            <div class="info-row">
                                <span class="info-label">Waktu Pembatalan</span>
                                <span class="info-value"><?= e(tanggal_indonesia((string) $registration['cancelled_at'], true)) ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="info-row">
                            <span class="info-label">Metode Check-in</span>
                            <span class="info-value"><?= e((string) ($methodMeta['short'] ?? 'QR Code')) ?></span>
                        </div>
                    </div>

                    <?php if ($canCancel): ?>
                        <form method="POST"
                              action="<?= e(url('/pendaftaran/' . $registrationId . '/batal')) ?>"
                              class="registration-cancel-form"
                              data-confirm="Kuota peserta akan diperbarui dan Event Pass dinonaktifkan."
                              data-confirm-title="Batalkan pendaftaran ini?"
                              data-confirm-label="Ya, Batalkan"
                              data-loading-form>
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-danger btn-md btn-block">
                                <span class="btn-spinner" aria-hidden="true"></span>
                                <i data-lucide="x-circle" class="btn-icon-left" aria-hidden="true"></i>
                                <span class="btn-label">Batalkan Pendaftaran</span>
                            </button>
                        </form>
                        <p class="event-registration-note">
                            <i data-lucide="info" aria-hidden="true"></i>
                            <span>Pembatalan hanya dapat dilakukan sebelum event dimulai.</span>
                        </p>
                    <?php elseif ($status === 'registered'): ?>
                        <p class="event-registration-note">
                            <i data-lucide="lock" aria-hidden="true"></i>
                            <span>Pendaftaran tidak dapat dibatalkan karena event sudah dimulai atau selesai.</span>
                        </p>
                    <?php endif; ?>

                    <?php if ($organizerProfileId > 0): ?>
                        <p class="event-report-note" style="margin-top:0.4rem">
                            <a href="<?= e(url('/lapor/penyelenggara/' . $organizerProfileId)) ?>">
                                <i data-lucide="flag" aria-hidden="true"></i>
                                Laporkan penyelenggara
                            </a>
                        </p>
                    <?php endif; ?>
                </div>
            </section>
        </aside>

        <section class="card event-detail-card registration-pass-card" aria-labelledby="registration-pass-title">
                <div class="profile-card-head">
                    <span class="profile-card-icon" aria-hidden="true"><i data-lucide="<?= e((string) ($methodMeta['icon'] ?? 'ticket')) ?>"></i></span>
                    <div>
                        <h2 id="registration-pass-title" class="profile-card-title">Event Pass</h2>
                        <p class="profile-card-subtitle">Bukti kepesertaan Anda.</p>
                    </div>
                </div>
            <div class="profile-card-body">
                <?php if ($isCancelled): ?>
                        <div class="event-pass-status is-disabled">
                            <span class="event-pass-status-icon" aria-hidden="true"><i data-lucide="ban"></i></span>
                            <div>
                                <h3>Event Pass Nonaktif</h3>
                                <p>Pendaftaran sudah dibatalkan sehingga Event Pass tidak dapat digunakan lagi.</p>
                            </div>
                        </div>
                    <?php elseif ($isEventCancelled): ?>
                        <div class="event-pass-status is-disabled">
                            <span class="event-pass-status-icon" aria-hidden="true"><i data-lucide="ban"></i></span>
                            <div>
                                <h3>Event Pass Nonaktif</h3>
                                <p>Event telah dibatalkan sehingga Event Pass tidak dapat digunakan lagi.</p>
                            </div>
                        </div>
                    <?php elseif ($isCheckedIn): ?>
                        <div class="event-pass-status is-disabled">
                            <span class="event-pass-status-icon" aria-hidden="true"><i data-lucide="check-circle-2"></i></span>
                            <div>
                                <h3>Check-in Selesai</h3>
                                <p>Kehadiran Anda sudah tercatat oleh penyelenggara. <?= $isManual ? 'Proses check-in manual telah selesai.' : 'Event Pass sudah digunakan untuk check-in dan tidak berlaku lagi.' ?></p>
                            </div>
                        </div>
                    <?php elseif ($isManual): ?>
                        <div class="event-pass-manual">
                            <span class="event-pass-status-icon" aria-hidden="true"><i data-lucide="id-card"></i></span>
                            <div>
                                <h3>Verifikasi Manual (Tanpa QR Code)</h3>
                                <p>Event ini tidak menggunakan QR Code. Tunjukkan identitas atau bukti pendaftaran ini kepada penyelenggara saat check-in.</p>
                                <div class="event-pass-identity">
                                    <div>
                                        <span class="event-pass-identity-label">Nama Peserta</span>
                                        <span class="event-pass-identity-value"><?= e((string) ($user['name'] ?? '-')) ?></span>
                                    </div>
                                    <div>
                                        <span class="event-pass-identity-label">Email</span>
                                        <span class="event-pass-identity-value"><?= e((string) ($user['email'] ?? '-')) ?></span>
                                    </div>
                                    <div>
                                        <span class="event-pass-identity-label">ID Pendaftaran</span>
                                        <span class="event-pass-identity-value">#<?= e((string) $registrationId) ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php elseif ($passActive && $passToken !== ''): ?>
                        <div class="event-pass-ticket">
                            <div class="event-pass-qr"
                                 data-event-pass-qr
                                 data-token="<?= e($passToken) ?>"
                                 role="img"
                                 aria-label="QR Code Event Pass <?= e($eventTitle) ?>"></div>
                                                        <div class="event-pass-info">
                                <div class="event-pass-head">
                                    <h3>Event Pass — QR Code</h3>
                                    <p>Tunjukkan QR Code ini kepada penyelenggara saat check-in. Jangan bagikan kode ini kepada orang lain.</p>
                                </div>
                                <div class="event-pass-token-wrap">
                                    <span class="event-pass-identity-label">Kode Pass</span>
                                    <div class="event-pass-token-row">
                                        <code class="event-pass-token"><?= e($passToken) ?></code>
                                        <button type="button"
                                                class="event-pass-copy-btn"
                                                data-copy-value="<?= e($passToken) ?>"
                                                data-copy-label="Kode Pass"
                                                aria-label="Salin Kode Pass">
                                            <i data-lucide="copy" aria-hidden="true"></i>
                                            <span class="event-pass-copy-label">Salin</span>
                                        </button>
                                    </div>
                                </div>
                                <div class="event-pass-details">
                                    <div class="event-pass-actions">
                                    <button type="button"
                                            class="btn btn-primary btn-md event-pass-download"
                                            data-event-pass-download
                                            data-template-url="<?= e(asset('images/event-pass.png')) ?>"
                                            data-event-title="<?= e($eventTitle) ?>"
                                            data-event-start="<?= e($eventStartLabel) ?>"
                                            data-event-end="<?= e($eventEndLabel) ?>"
                                            data-event-start-date="<?= e($eventStartDateLabel) ?>"
                                            data-event-start-time="<?= e($eventStartTimeLabel) ?>"
                                            data-event-end-date="<?= e($eventEndDateLabel) ?>"
                                            data-event-end-time="<?= e($eventEndTimeLabel) ?>"
                                            data-event-location="<?= e($eventLocationLabel) ?>"
                                            data-event-location-name="<?= e($eventLocationName) ?>"
                                            data-event-district="<?= e($eventDistrictLine) ?>"
                                            data-participant-name="<?= e($participantName) ?>"
                                            data-registration-id="<?= e((string) $registrationId) ?>"
                                            data-status-label="<?= e($statusLabel) ?>"
                                            data-method-label="<?= e((string) ($methodMeta['short'] ?? 'QR Code')) ?>"
                                            data-filename="<?= e($passFilename) ?>">
                                        <span class="btn-spinner" aria-hidden="true"></span>
                                        <i data-lucide="download" class="btn-icon-left" aria-hidden="true"></i>
                                        <span class="btn-label">Download</span>
                                    </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="event-pass-status is-disabled">
                            <span class="event-pass-status-icon" aria-hidden="true"><i data-lucide="ticket-x"></i></span>
                            <div>
                                <h3>Event Pass Belum Tersedia</h3>
                                <p>Event Pass tidak dapat ditampilkan atau sudah tidak aktif. Hubungi penyelenggara bila Anda membutuhkan bantuan.</p>
                            </div>
                        </div>
                    <?php endif; ?>
            </div>
        </section>

            <?php if (!empty($registration['participant_terms']) || !empty($registration['additional_info'])): ?>
                <section class="card event-detail-card registration-notes-card" aria-labelledby="registration-notes-title">
                    <div class="profile-card-head">
                        <span class="profile-card-icon" aria-hidden="true"><i data-lucide="clipboard-list"></i></span>
                        <div>
                            <h2 id="registration-notes-title" class="profile-card-title">Catatan Penyelenggara</h2>
                            <p class="profile-card-subtitle">Syarat peserta dan informasi tambahan.</p>
                        </div>
                    </div>
                    <div class="profile-card-body registration-notes">
                        <?php if (!empty($registration['participant_terms'])): ?>
                            <div>
                                <h3>Syarat Peserta</h3>
                                <p><?= nl2br(e((string) $registration['participant_terms'])) ?></p>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($registration['additional_info'])): ?>
                            <div>
                                <h3>Informasi Tambahan</h3>
                                <p><?= nl2br(e((string) $registration['additional_info'])) ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>
            <?php endif; ?>

    </div>
</div>
