<?php
/**
 * Halaman detail event.
 *
 * Variabel: $event, $presented, $isOwner, $isAdmin, $isSaved, $canSave, $canEdit, $canCancel, $canDelete, $moderationLog
 */
use App\Services\ContentModerationService;
use App\Services\EventContactService;
use App\Services\EventManagementService;
use App\Services\EventPassService;
use App\Services\RegistrationService;

$event = is_array($event ?? null) ? $event : [];
$presented = is_array($presented ?? null) ? $presented : [];
$eventContacts = is_array($eventContacts ?? null) ? $eventContacts : [];
$contactTypes = EventContactService::types();
$myRegistration = is_array($myRegistration ?? null) ? $myRegistration : null;
$moderationLog = is_array($moderationLog ?? null) ? $moderationLog : null;
$isOwner = !empty($isOwner);
$isAdmin = !empty($isAdmin);
$isSaved = !empty($isSaved);
$canSave = !empty($canSave);
$canEdit = !empty($canEdit);
$canCancel = !empty($canCancel);
$canDelete = !empty($canDelete);

$status = (string) ($event['event_status'] ?? 'draft');
$registrationStatus = (string) ($event['registration_status'] ?? 'closed');
$eventStatusMap = EventManagementService::eventStatusMeta();
$registrationStatusMap = EventManagementService::registrationStatusMeta();
$statusBadge = $eventStatusMap[$status] ?? ['label' => 'Status', 'variant' => 'neutral', 'icon' => 'info'];
$registrationBadge = $registrationStatusMap[$registrationStatus] ?? ['label' => 'Pendaftaran', 'variant' => 'neutral', 'icon' => 'lock'];

$categoryIcon = preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($event['category_icon'] ?? ''))) ?: 'shapes';
$posterUrl = !empty($event['poster']) ? url(ltrim((string) $event['poster'], '/')) : '';
$latitude = (string) ($event['latitude'] ?? '');
$longitude = (string) ($event['longitude'] ?? '');
$organizerName = (string) ($event['organizer_name'] ?? 'Penyelenggara');
$organizerVerified = ($event['organizer_verification_status'] ?? '') === 'approved';
$organizerProfileId = (int) ($event['organizer_profile_id'] ?? 0);
$canReportEvent = !$isOwner && in_array($status, ['approved', 'completed', 'cancelled'], true);
$organizerInitial = mb_strtoupper(mb_substr($organizerName !== '' ? $organizerName : 'P', 0, 1));
$participants = (int) ($event['participants_count'] ?? 0);
$quota = isset($event['quota']) && $event['quota'] !== null ? (int) $event['quota'] : null;
$isPublic = $status === 'approved';
$checkinMethod = EventPassService::normalizeMethod($event['checkin_method'] ?? EventPassService::METHOD_QR);
$checkinMethodMeta = EventPassService::methodMeta();
$checkinInfo = $checkinMethodMeta[$checkinMethod] ?? $checkinMethodMeta[EventPassService::METHOD_QR];
$registrationStatusMeta = RegistrationService::statusMeta();
$myRegistrationStatus = (string) ($myRegistration['status'] ?? '');
$myRegistrationId = isset($myRegistration['id']) ? (int) $myRegistration['id'] : 0;
$hasActiveRegistration = $myRegistrationId > 0 && in_array($myRegistrationStatus, ['registered', 'checked_in'], true);
$wasCancelled = $myRegistrationStatus === 'cancelled';
$myRegistrationBadge = $registrationStatusMeta[$myRegistrationStatus] ?? null;
$backUrl = $isOwner ? url('/event/saya') : url('/jelajahi');
$backLabel = $isOwner ? 'Event Saya' : 'Jelajahi Event';
$currentUserName = trim((string) ($user['name'] ?? ''));
$currentUserName = $currentUserName !== '' ? $currentUserName : 'Pengguna';
$eventTitle = trim((string) ($event['title'] ?? 'Event'));
$eventTitle = $eventTitle !== '' ? $eventTitle : 'Event';
$eventUrl = url('/event/' . rawurlencode((string) ($event['slug'] ?? '')));

$locationArea = [];
if (!empty($event['village_name'])) {
    $locationArea[] = 'Kel. ' . (string) $event['village_name'];
}
if (!empty($event['district_name'])) {
    $locationArea[] = 'Kec. ' . (string) $event['district_name'];
}

$addressParts = [];
if (!empty($event['address'])) {
    $addressParts[] = (string) $event['address'];
}
$addressParts = array_merge($addressParts, $locationArea);

$deadlineLabel = !empty($event['registration_deadline'])
    ? tanggal_indonesia((string) $event['registration_deadline'], true)
    : '-';
$deadlineParts = explode(', ', $deadlineLabel, 2);
$rejectedFieldLabels = [];

if ($status === 'rejected' && $moderationLog !== null) {
    $decodedFields = json_decode((string) ($moderationLog['matched_fields'] ?? ''), true);
    $labels = ContentModerationService::fieldLabels();

    if (is_array($decodedFields)) {
        foreach (array_keys($decodedFields) as $fieldKey) {
            if (isset($labels[(string) $fieldKey])) {
                $rejectedFieldLabels[] = $labels[(string) $fieldKey];
            }
        }
    }
}
?>
<div class="page-shell event-detail-shell">
    <div class="event-detail-topbar">
        <a href="<?= e($backUrl) ?>" class="event-detail-back">
            <i data-lucide="arrow-left" aria-hidden="true"></i>
            <span><?= e($backLabel) ?></span>
        </a>

        <div class="event-detail-topbar-actions">
            <?php if ($isPublic): ?>
                <?= render_component('button', [
                    'label' => 'Bagikan',
                    'variant' => 'secondary',
                    'size' => 'sm',
                    'icon' => 'share-2',
                    'attrs' => 'data-modal-open="share-event-modal"',
                ]) ?>
            <?php endif; ?>
            <?php if ($canSave): ?>
                <?= render_component('save-button', [
                    'slug' => (string) ($event['slug'] ?? ''),
                    'saved' => $isSaved,
                    'labelOff' => 'Simpan Event',
                    'labelOn' => 'Tersimpan',
                ]) ?>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!$isPublic): ?>
        <div class="alert <?= in_array($status, ['rejected', 'cancelled'], true) ? 'alert-danger' : (!in_array($status, ['approved'], true) ? 'alert-warning' : 'alert-info') ?> event-detail-notice<?= $status === 'rejected' ? ' alert-with-badi' : '' ?>" role="status">
            <?php if ($status === 'rejected'): ?>
                <span class="alert-badi" aria-hidden="true">
                    <?= render_component('badi', ['variant' => 'warning', 'decorative' => true]) ?>
                </span>
            <?php else: ?>
                <i data-lucide="<?= e((string) $statusBadge['icon']) ?>" aria-hidden="true"></i>
            <?php endif; ?>
            <div>
                <p class="alert-title">Status event: <?= e((string) $statusBadge['label']) ?></p>
                <?php if ($status === 'draft'): ?>
                    <p>Event ini masih berupa draf dan belum dikirim untuk diterbitkan. Event belum tampil di pencarian publik.</p>
                <?php elseif ($status === 'pending'): ?>
                    <p>Event ini masih menunggu pemeriksaan konten otomatis. Event belum tampil di pencarian publik.</p>
                    <?php if (!empty($event['revision_note'])): ?>
                        <p>Admin meminta perbaikan: <?= e((string) $event['revision_note']) ?>. Silakan edit event untuk memperbaiki.</p>
                    <?php endif; ?>
                <?php elseif ($status === 'rejected'): ?>
                    <p>Event ini ditolak oleh sistem karena mengandung konten yang tidak sesuai dengan kebijakan NGUMPULCILEGON dan tidak tampil di pencarian publik.</p>
                    <p><?= e((string) (!empty($event['rejection_reason']) ? $event['rejection_reason'] : ContentModerationService::REJECTION_MESSAGE)) ?></p>
                    <?php if ($rejectedFieldLabels !== []): ?>
                        <p>Bagian yang perlu diperbaiki: <?= e(implode(', ', $rejectedFieldLabels)) ?>.</p>
                    <?php endif; ?>
                    <p>Perbaiki konten event melalui menu Edit Event, lalu kirim ulang.</p>
                <?php elseif ($status === 'cancelled'): ?>
                    <p>Event ini telah dibatalkan dan tidak tampil di pencarian publik.</p>
                <?php elseif ($status === 'completed'): ?>
                    <p>Event ini telah selesai.</p>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <section class="event-detail-hero">
        <?php if ($isOwner || $isAdmin): ?>
            <div class="dropdown event-detail-menu" data-dropdown>
                <button type="button"
                        class="event-detail-menu-btn"
                        data-dropdown-toggle
                        aria-haspopup="menu"
                        aria-expanded="false"
                        aria-controls="event-detail-menu"
                        aria-label="Aksi event">
                    <i data-lucide="more-vertical" aria-hidden="true"></i>
                </button>

                <div id="event-detail-menu" class="dropdown-menu event-detail-menu-list" data-dropdown-menu role="menu" aria-label="Aksi event">
                    <a href="<?= e(url('/event/' . rawurlencode((string) $event['slug']) . '/peserta')) ?>" class="dropdown-item" role="menuitem">
                        <i data-lucide="users-round" aria-hidden="true"></i>
                        <span>Kelola Peserta</span>
                    </a>

                    <?php if ($canEdit): ?>
                        <a href="<?= e(url('/event/' . rawurlencode((string) $event['slug']) . '/edit')) ?>" class="dropdown-item" role="menuitem">
                            <i data-lucide="pencil" aria-hidden="true"></i>
                            <span>Edit Event</span>
                        </a>
                    <?php endif; ?>

                    <?php if ($canCancel): ?>
                        <form method="POST"
                              action="<?= e(url('/event/' . rawurlencode((string) $event['slug']) . '/batal')) ?>"
                              data-confirm="Event yang dibatalkan tidak tampil di pencarian publik."
                              data-confirm-title="Batalkan event ini?"
                              data-confirm-label="Ya, Batalkan">
                            <?= csrf_field() ?>
                            <button type="submit" class="dropdown-item dropdown-item-danger" role="menuitem">
                                <i data-lucide="ban" aria-hidden="true"></i>
                                <span>Batalkan Event</span>
                            </button>
                        </form>
                    <?php endif; ?>

                    <?php if ($canDelete): ?>
                        <form method="POST"
                              action="<?= e(url('/event/' . rawurlencode((string) $event['slug']))) ?>"
                              data-confirm="Tindakan ini tidak dapat dibatalkan."
                              data-confirm-title="Hapus event ini?"
                              data-confirm-label="Ya, Hapus">
                            <?= csrf_field() ?>
                            <?= method_field('DELETE') ?>
                            <button type="submit" class="dropdown-item dropdown-item-danger" role="menuitem">
                                <i data-lucide="trash-2" aria-hidden="true"></i>
                                <span>Hapus Event</span>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="event-detail-media<?= $posterUrl === '' ? ' is-placeholder' : '' ?>">
            <?php if ($posterUrl !== ''): ?>
                <img src="<?= e($posterUrl) ?>" alt="Poster <?= e((string) ($event['title'] ?? 'event')) ?>">
            <?php else: ?>
                <div class="event-card-placeholder" aria-hidden="true">
                    <span class="event-card-placeholder-icon">
                        <i data-lucide="<?= e($categoryIcon) ?>"></i>
                    </span>
                    <span><?= e((string) ($event['category_name'] ?? 'Event')) ?></span>
                </div>
            <?php endif; ?>
        </div>

        <div class="event-detail-main">
            <h1 class="event-detail-title"><?= e((string) ($event['title'] ?? 'Event')) ?></h1>

            <ul class="event-detail-meta">
                <li>
                    <span class="icon-tile icon-tile-sm" aria-hidden="true"><i data-lucide="calendar-days"></i></span>
                    <div>
                        <span class="event-detail-meta-label">Tanggal</span>
                        <span class="event-detail-meta-value">
                            <?= e((string) ($presented['date_label'] ?? tanggal_indonesia($event['start_at'] ?? null))) ?>
                            <span class="event-detail-meta-sub"><?= e((string) ($presented['time_label'] ?? '-')) ?></span>
                        </span>
                    </div>
                </li>
                <li>
                    <span class="icon-tile icon-tile-sm" aria-hidden="true"><i data-lucide="map-pin"></i></span>
                    <div>
                        <span class="event-detail-meta-label">Lokasi</span>
                        <span class="event-detail-meta-value">
                            <?= e((string) ($event['location_name'] ?? '-')) ?>
                            <?php if ($locationArea !== []): ?>
                                <span class="event-detail-meta-sub"><?= e(implode(' · ', $locationArea)) ?></span>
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
                                <span class="badge badge-success badge-dot event-detail-verified">Terverifikasi</span>
                            <?php endif; ?>
                        </span>
                    </div>
                </li>
                <li>
                    <span class="icon-tile icon-tile-sm" aria-hidden="true"><i data-lucide="wallet"></i></span>
                    <div>
                        <span class="event-detail-meta-label">Harga</span>
                        <span class="event-detail-meta-value"><?= e((string) ($presented['price_label'] ?? 'Gratis')) ?></span>
                    </div>
                </li>
            </ul>
        </div>
    </section>

    <div class="event-detail-grid">
        <div class="event-detail-content">
            <section class="card event-detail-card">
                <div class="profile-card-head">
                    <span class="profile-card-icon" aria-hidden="true"><i data-lucide="align-left"></i></span>
                    <div>
                        <h2 class="profile-card-title">Deskripsi Event</h2>
                        <p class="profile-card-subtitle">Informasi lengkap kegiatan.</p>
                    </div>
                </div>
                <div class="profile-card-body">
                    <p class="event-detail-description"><?= nl2br(e((string) ($event['description'] ?? ''))) ?></p>
                </div>
            </section>

            <?php if (!empty($event['participant_terms'])): ?>
                <section class="card event-detail-card">
                    <div class="profile-card-head">
                        <span class="profile-card-icon" aria-hidden="true"><i data-lucide="clipboard-list"></i></span>
                        <div>
                            <h2 class="profile-card-title">Syarat Peserta</h2>
                            <p class="profile-card-subtitle">Harap dipatuhi oleh peserta event.</p>
                        </div>
                    </div>
                    <div class="profile-card-body">
                        <p class="event-detail-description"><?= nl2br(e((string) $event['participant_terms'])) ?></p>
                    </div>
                </section>
            <?php endif; ?>

            <?php if (!empty($event['additional_info'])): ?>
                <section class="card event-detail-card">
                    <div class="profile-card-head">
                        <span class="profile-card-icon" aria-hidden="true"><i data-lucide="info"></i></span>
                        <div>
                            <h2 class="profile-card-title">Informasi Tambahan</h2>
                            <p class="profile-card-subtitle">Catatan dari penyelenggara.</p>
                        </div>
                    </div>
                    <div class="profile-card-body">
                        <p class="event-detail-description"><?= nl2br(e((string) $event['additional_info'])) ?></p>
                    </div>
                </section>
            <?php endif; ?>

            <section class="card event-detail-card">
                <div class="profile-card-head">
                    <span class="profile-card-icon" aria-hidden="true"><i data-lucide="map-pin"></i></span>
                    <div>
                        <h2 class="profile-card-title">Lokasi</h2>
                        <p class="profile-card-subtitle">Titik lokasi event di wilayah Kota Cilegon.</p>
                    </div>
                </div>
                <div class="profile-card-body">
                    <p class="event-detail-location-name"><?= e((string) ($event['location_name'] ?? '-')) ?></p>
                    <?php if ($addressParts !== []): ?>
                        <p class="event-detail-address"><?= e(implode(', ', $addressParts)) ?></p>
                    <?php endif; ?>

                    <div class="event-view-map"
                         data-event-view-map
                         data-latitude="<?= e($latitude) ?>"
                         data-longitude="<?= e($longitude) ?>"
                         data-title="<?= e((string) ($event['location_name'] ?? 'Lokasi event')) ?>"></div>

                    <div class="event-detail-map-actions">
                        <a href="<?= e((string) ($presented['maps_url'] ?? '#')) ?>"
                           class="btn btn-secondary btn-sm"
                           target="_blank"
                           rel="noopener noreferrer">
                            <i data-lucide="navigation" aria-hidden="true"></i>
                            <span>Petunjuk Arah</span>
                        </a>
                        <?php if (!empty($presented['maps_search_url'])): ?>
                            <a href="<?= e((string) $presented['maps_search_url']) ?>"
                               class="btn btn-secondary btn-sm"
                               target="_blank"
                               rel="noopener noreferrer">
                                <i data-lucide="search" aria-hidden="true"></i>
                                <span>Cari Tempat di Google Maps</span>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </section>
        </div>

        <aside class="event-detail-side">
            <section class="card event-detail-card">
                <div class="profile-card-head">
                    <span class="profile-card-icon" aria-hidden="true"><i data-lucide="ticket"></i></span>
                    <div>
                        <h2 class="profile-card-title">Info Pendaftaran</h2>
                        <p class="profile-card-subtitle">Harga, kuota, dan batas waktu.</p>
                    </div>
                </div>
                <div class="profile-card-body">
                    <div class="info-list">
                        <div class="info-row">
                            <span class="info-label">Harga</span>
                            <span class="info-value"><?= e((string) ($presented['price_label'] ?? 'Gratis')) ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Kuota</span>
                            <span class="info-value"><?= $quota !== null ? e((string) $quota) . ' peserta' : 'Tanpa batas' ?></span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Peserta Terdaftar</span>
                            <span class="info-value"><?= e((string) $participants) ?> peserta</span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Batas Pendaftaran</span>
                            <span class="info-value">
                                <?= e((string) $deadlineParts[0]) ?>
                                <?php if (isset($deadlineParts[1])): ?>
                                    <span class="info-value-sub"><?= e((string) $deadlineParts[1]) ?></span>
                                <?php endif; ?>
                            </span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Status Pendaftaran</span>
                            <span class="info-value">
                                <?= render_component('badge', [
                                    'label' => (string) $registrationBadge['label'],
                                    'variant' => (string) $registrationBadge['variant'],
                                    'icon' => (string) $registrationBadge['icon'],
                                ]) ?>
                            </span>
                        </div>
                        <div class="info-row">
                            <span class="info-label">Metode Check-in</span>
                            <span class="info-value"><?= e((string) ($checkinInfo['short'] ?? 'QR Code')) ?></span>
                        </div>
                    </div>

                    <div class="event-registration-cta">
                        <?php if ($isOwner || $isAdmin): ?>
                            <a href="<?= e(url('/event/' . rawurlencode((string) $event['slug']) . '/peserta')) ?>" class="btn btn-primary btn-md btn-block">
                                <i data-lucide="users-round" aria-hidden="true"></i>
                                <span class="btn-label">Peserta</span>
                            </a>
                        <?php endif; ?>
                        <?php if (!$isPublic): ?>
                            <p class="event-registration-note">
                                <i data-lucide="lock" aria-hidden="true"></i>
                                <span>Pendaftaran peserta dibuka setelah event lolos moderasi dan terbit.</span>
                            </p>
                        <?php elseif ($hasActiveRegistration && $myRegistrationBadge !== null): ?>
                            <div class="alert alert-success event-registration-alert" role="status">
                                <i data-lucide="check-circle-2" aria-hidden="true"></i>
                                <div>
                                    <p class="alert-title">Anda sudah terdaftar</p>
                                    <p>Status kepesertaan: <?= e((string) $myRegistrationBadge['label']) ?>.</p>
                                </div>
                            </div>
                            <?= render_component('button', [
                                'label' => 'Lihat Detail Pendaftaran',
                                'href' => url('/pendaftaran/' . $myRegistrationId),
                                'variant' => 'primary',
                                'icon' => 'ticket',
                                'block' => true,
                            ]) ?>
                        <?php elseif ($registrationStatus === 'open'): ?>
                            <?php if ($wasCancelled): ?>
                                <p class="event-registration-note">
                                    <i data-lucide="info" aria-hidden="true"></i>
                                    <span>Pendaftaran sebelumnya sudah dibatalkan. Anda dapat mendaftar lagi selama kuota tersedia.</span>
                                </p>
                            <?php endif; ?>
                            <form method="POST"
                                  action="<?= e(url('/event/' . rawurlencode((string) $event['slug']) . '/daftar')) ?>"
                                  data-loading-form>
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-primary btn-md btn-block">
                                    <span class="btn-spinner" aria-hidden="true"></span>
                                    <i data-lucide="ticket" class="btn-icon-left" aria-hidden="true"></i>
                                    <span class="btn-label">Ikut</span>
                                </button>
                            </form>
                            <p class="event-registration-note">
                                <i data-lucide="<?= e((string) ($checkinInfo['icon'] ?? 'qr-code')) ?>" aria-hidden="true"></i>
                                <span><?= e((string) ($checkinInfo['description'] ?? '')) ?></span>
                            </p>
                        <?php else: ?>
                            <button type="button" class="btn btn-secondary btn-md btn-block" disabled>
                                <i data-lucide="<?= $registrationStatus === 'full' ? 'users' : 'lock' ?>" aria-hidden="true"></i>
                                <span class="btn-label"><?= $registrationStatus === 'full' ? 'Kuota Penuh' : 'Pendaftaran Ditutup' ?></span>
                            </button>
                            <p class="event-registration-note">
                                <i data-lucide="info" aria-hidden="true"></i>
                                <span><?= $registrationStatus === 'full'
                                    ? 'Kuota peserta sudah terpenuhi. Pendaftaran dapat dibuka kembali bila ada peserta yang membatalkan.'
                                    : 'Pendaftaran untuk event ini sudah ditutup.' ?></span>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            <?php if ($eventContacts !== []): ?>
                <section class="card event-detail-card event-contact-card" aria-labelledby="event-contacts-title">
                    <div class="profile-card-head">
                        <span class="profile-card-icon" aria-hidden="true"><i data-lucide="contact"></i></span>
                        <div>
                            <h2 id="event-contacts-title" class="profile-card-title">Hubungi Penyelenggara</h2>
                            <p class="profile-card-subtitle">Pilih kontak yang tersedia untuk menghubungi panitia.</p>
                        </div>
                    </div>
                    <div class="profile-card-body">
                        <div class="event-contact-list">
                            <?php foreach ($eventContacts as $contact): ?>
                                <?php
                                $contactType = (string) ($contact['contact_type'] ?? '');
                                $contactMeta = $contactTypes[$contactType] ?? ['label' => ucfirst($contactType), 'icon' => 'link', 'action' => 'Buka'];
                                $contactUrl = (string) ($contact['contact_url'] ?? '');

                                if ($contactUrl === '') {
                                    continue;
                                }

                                $contactExternal = preg_match('~^https?://~i', $contactUrl) === 1;
                                $contactMessage = 'Halo, saya ' . $currentUserName . '. Saya ingin bertanya mengenai event ' . $eventTitle . ' yang diselenggarakan. Apakah saya bisa mendapatkan informasi lebih lanjut? Terima kasih.';
                                $contactHref = $contactUrl;

                                if ($contactType === 'whatsapp' && str_starts_with($contactUrl, 'https://wa.me/')) {
                                    $contactHref = $contactUrl . '?text=' . rawurlencode($contactMessage);
                                } elseif ($contactType === 'email' && str_starts_with($contactUrl, 'mailto:')) {
                                    $contactHref = $contactUrl . '?subject=' . rawurlencode('Pertanyaan event ' . $eventTitle) . '&body=' . rawurlencode($contactMessage);
                                }
                                ?>
                                <a href="<?= e($contactHref) ?>"
                                   data-contact-type="<?= e($contactType) ?>"
                                   class="event-contact-item"
                                   <?= $contactExternal ? 'target="_blank" rel="noopener noreferrer"' : '' ?>>
                                    <span class="event-contact-icon" aria-hidden="true">
                                        <i data-lucide="<?= e((string) ($contactMeta['icon'] ?? 'link')) ?>"></i>
                                    </span>
                                    <span class="event-contact-info">
                                        <span class="event-contact-platform"><?= e((string) ($contactMeta['label'] ?? ucfirst($contactType))) ?></span>
                                        <span class="event-contact-value"><?= e((string) ($contact['contact_value'] ?? '')) ?></span>
                                    </span>
                                    <span class="event-contact-action">
                                        <span><?= e((string) ($contactMeta['action'] ?? 'Buka')) ?></span>
                                        <i data-lucide="<?= $contactExternal ? 'arrow-up-right' : 'arrow-right' ?>" aria-hidden="true"></i>
                                    </span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </section>
            <?php endif; ?>

            <section class="card event-detail-card">
                <div class="profile-card-head">
                    <span class="profile-card-icon" aria-hidden="true"><i data-lucide="user-round"></i></span>
                    <div>
                        <h2 class="profile-card-title">Penyelenggara</h2>
                        <p class="profile-card-subtitle">Informasi penyelenggara kegiatan.</p>
                    </div>
                </div>
                <div class="profile-card-body">
                    <div class="event-organizer">
                        <span class="event-organizer-avatar" aria-hidden="true"><?= e($organizerInitial) ?></span>
                        <div>
                            <p class="event-organizer-name">
                                <?php if ($organizerProfileId > 0): ?>
                                    <a href="<?= e(url('/penyelenggara/' . $organizerProfileId)) ?>"><?= e($organizerName) ?></a>
                                <?php else: ?>
                                    <?= e($organizerName) ?>
                                <?php endif; ?>
                            </p>
                            <?php if ($organizerVerified): ?>
                                <p style="margin-top:0.35rem">
                                    <?= render_component('badge', [
                                        'label' => 'Penyelenggara Terverifikasi',
                                        'variant' => 'success',
                                        'icon' => 'shield-check',
                                    ]) ?>
                                </p>
                            <?php endif; ?>
                            <?php if (!empty($event['contact'])): ?>
                                <p class="event-organizer-contact">
                                    <i data-lucide="phone" aria-hidden="true"></i>
                                    <?= e((string) $event['contact']) ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if ($organizerProfileId > 0): ?>
                        <div class="event-organizer-actions">
                            <a href="<?= e(url('/penyelenggara/' . $organizerProfileId)) ?>" class="btn btn-secondary btn-sm btn-block">
                                <i data-lucide="building-2" aria-hidden="true"></i>
                                <span class="btn-label">Lihat Profil Penyelenggara</span>
                            </a>
                        </div>
                    <?php endif; ?>
                    <?php if ($canReportEvent): ?>
                        <p class="event-report-note">
                            <a href="<?= e(url('/lapor/event/' . rawurlencode((string) $event['slug']))) ?>">
                                <i data-lucide="flag" aria-hidden="true"></i>
                                Laporkan event ini
                            </a>
                        </p>
                    <?php endif; ?>
                </div>
            </section>
        </aside>
    </div>
</div>

<?php if ($isPublic): ?>
    <?= render_component('share-event-modal', [
        'eventTitle' => $eventTitle,
        'eventUrl' => $eventUrl,
    ]) ?>
<?php endif; ?>
