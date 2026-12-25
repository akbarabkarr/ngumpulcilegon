<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Models\Category;
use App\Models\Event;
use App\Models\EventContact;
use App\Models\EventModerationLog;
use App\Models\OrganizerProfile;
use App\Models\User;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

/**
 * Pengelolaan event oleh penyelenggara dan admin:
 * validasi server-side, transisi status, poster, dan sinkronisasi status.
 *
 * Status event: draft, pending, approved, rejected, cancelled, completed.
 * Status pendaftaran: open, full, closed.
 */
final class EventManagementService
{
    public const EVENT_STATUSES = ['draft', 'pending', 'approved', 'rejected', 'cancelled', 'completed'];

    public const REGISTRATION_STATUSES = ['open', 'full', 'closed'];

    private EventLocationService $location;

    private PosterUploadService $posters;

    private ContentModerationService $moderation;

    public function __construct(
        ?EventLocationService $location = null,
        ?PosterUploadService $posters = null,
        ?ContentModerationService $moderation = null,
    ) {
        $this->location = $location ?? new EventLocationService();
        $this->posters = $posters ?? new PosterUploadService();
        $this->moderation = $moderation ?? new ContentModerationService();
    }

    /**
     * @return array<string, array{label: string, variant: string, icon: string}>
     */
    public static function eventStatusMeta(): array
    {
        return [
            'draft' => ['label' => 'Draf', 'variant' => 'neutral', 'icon' => 'file-pen'],
            'pending' => ['label' => 'Menunggu Moderasi', 'variant' => 'warning', 'icon' => 'clock'],
            'approved' => ['label' => 'Terbit', 'variant' => 'success', 'icon' => 'check-circle-2'],
            'rejected' => ['label' => 'Ditolak', 'variant' => 'danger', 'icon' => 'x-circle'],
            'cancelled' => ['label' => 'Dibatalkan', 'variant' => 'danger', 'icon' => 'ban'],
            'completed' => ['label' => 'Selesai', 'variant' => 'info', 'icon' => 'flag'],
        ];
    }

    /**
     * @return array<string, array{label: string, variant: string, icon: string}>
     */
    public static function registrationStatusMeta(): array
    {
        return [
            'open' => ['label' => 'Pendaftaran Dibuka', 'variant' => 'success', 'icon' => 'door-open'],
            'full' => ['label' => 'Kuota Penuh', 'variant' => 'warning', 'icon' => 'users'],
            'closed' => ['label' => 'Pendaftaran Ditutup', 'variant' => 'neutral', 'icon' => 'lock'],
        ];
    }

    /**
     * Hitung status pendaftaran berdasarkan status event, kuota, batas waktu, dan jumlah peserta.
     */
    public static function computeRegistrationStatus(string $eventStatus, ?int $quota, ?string $deadlineUtc, int $participants): string
    {
        if ($eventStatus !== 'approved') {
            return 'closed';
        }

        $now = gmdate('Y-m-d H:i:s');

        if ($deadlineUtc !== null && $deadlineUtc !== '' && $deadlineUtc <= $now) {
            return 'closed';
        }

        if ($quota !== null && $participants >= $quota) {
            return 'full';
        }

        return 'open';
    }

    /**
     * Sinkronkan status siklus event: selesai bila waktu habis, dan status pendaftaran.
     */
    public static function syncLifecycle(): void
    {
        try {
            $rows = Database::select(
                "SELECT e.id,
                        e.quota,
                        e.registration_deadline,
                        e.end_at,
                        e.event_status,
                        e.registration_status,
                        (SELECT COUNT(*)
                         FROM registrations r
                         WHERE r.event_id = e.id
                           AND r.status IN ('registered', 'checked_in')) AS participants
                 FROM events e
                 WHERE e.deleted_at IS NULL
                   AND e.event_status IN ('approved', 'completed')",
            );
        } catch (Throwable $exception) {
            Logger::warning('Sinkronisasi status event gagal.', [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return;
        }

        $now = gmdate('Y-m-d H:i:s');

        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            $eventStatus = (string) ($row['event_status'] ?? 'approved');
            $registrationStatus = (string) ($row['registration_status'] ?? 'closed');

            if ($eventStatus === 'approved' && (string) ($row['end_at'] ?? '') !== '' && (string) $row['end_at'] <= $now) {
                $eventStatus = 'completed';
            }

            $quota = $row['quota'] !== null && $row['quota'] !== '' ? (int) $row['quota'] : null;
            $deadline = isset($row['registration_deadline']) && $row['registration_deadline'] !== ''
                ? (string) $row['registration_deadline']
                : null;
            $targetRegistration = self::computeRegistrationStatus(
                $eventStatus,
                $quota,
                $deadline,
                (int) ($row['participants'] ?? 0),
            );

            if ($eventStatus !== (string) $row['event_status'] || $targetRegistration !== $registrationStatus) {
                Database::execute(
                    'UPDATE events SET event_status = ?, registration_status = ? WHERE id = ?',
                    [$eventStatus, $targetRegistration, $id],
                );
            }
        }
    }

    /**
     * Nilai input dari form (semua field string) sebelum disimpan.
     *
     * @param array<string, mixed> $input
     * @param array<string, mixed>|null $existing Event lama saat update
     * @return array{data: array<string, mixed>, contacts: array<int, array{contact_type: string, contact_value: string, contact_url: string, display_order: int}>, errors: array<string, string>}
     */
    public function validate(array $input, ?array $existing, bool $submit): array
    {
        $errors = [];

        $title = $this->text($input['title'] ?? '');
        if ($title === '') {
            $errors['title'] = 'Nama event wajib diisi.';
        } elseif (preg_match('/[\x00-\x1F\x7F]/u', $title) === 1) {
            $errors['title'] = 'Nama event mengandung karakter yang tidak diizinkan.';
        } elseif (mb_strlen($title) > 180) {
            $errors['title'] = 'Nama event maksimal 180 karakter.';
        }

        $categoryRaw = trim((string) ($input['category_id'] ?? ''));
        $categoryId = ctype_digit($categoryRaw) ? (int) $categoryRaw : 0;

        if ($categoryId < 1 || !Category::isActiveId($categoryId)) {
            $errors['category_id'] = 'Pilih kategori event yang valid.';
        }

        $description = trim((string) ($input['description'] ?? ''));
        if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', $description) === 1) {
            $errors['description'] = 'Deskripsi mengandung karakter yang tidak diizinkan.';
        } elseif ($description === '') {
            $errors['description'] = 'Deskripsi event wajib diisi.';
        } elseif (mb_strlen($description) > 5000) {
            $errors['description'] = 'Deskripsi event maksimal 5000 karakter.';
        }

        $locationName = $this->text($input['location_name'] ?? '');
        if ($locationName === '') {
            $errors['location_name'] = 'Nama lokasi wajib diisi.';
        } elseif (mb_strlen($locationName) > 150) {
            $errors['location_name'] = 'Nama lokasi maksimal 150 karakter.';
        }

        $address = $this->text($input['address'] ?? '');
        if ($address === '') {
            $errors['address'] = 'Alamat lokasi wajib diisi.';
        } elseif (mb_strlen($address) > 255) {
            $errors['address'] = 'Alamat maksimal 255 karakter.';
        }

        $latitudeRaw = $input['latitude'] ?? '';
        $longitudeRaw = $input['longitude'] ?? '';
        $districtRaw = $input['district_id'] ?? '';
        $villageRaw = $input['village_id'] ?? '';

        $locationResult = $this->location->validate($latitudeRaw, $longitudeRaw, $districtRaw, $villageRaw);

        if (!$locationResult['valid']) {
            foreach ($locationResult['errors'] as $key => $message) {
                $errors[$key === 'location' ? 'location' : $key] = $message;
            }
        }

        $latitude = is_numeric($latitudeRaw) ? round((float) $latitudeRaw, 7) : null;
        $longitude = is_numeric($longitudeRaw) ? round((float) $longitudeRaw, 7) : null;
        $districtId = ctype_digit(trim((string) $districtRaw)) ? (int) $districtRaw : null;
        $villageId = ctype_digit(trim((string) $villageRaw)) ? (int) $villageRaw : null;

        $startUtc = $this->localToUtc($input['start_at'] ?? '', $errors, 'start_at', 'Waktu mulai');
        $endUtc = $this->localToUtc($input['end_at'] ?? '', $errors, 'end_at', 'Waktu selesai');
        $deadlineUtc = $this->localToUtc($input['registration_deadline'] ?? '', $errors, 'registration_deadline', 'Batas waktu pendaftaran');

        $nowUtc = gmdate('Y-m-d H:i:s');

        if ($startUtc !== null && $endUtc !== null && $endUtc <= $startUtc) {
            $errors['end_at'] = 'Waktu selesai harus setelah waktu mulai.';
        }

        if ($endUtc !== null && $endUtc <= $nowUtc) {
            $errors['end_at'] = 'Waktu selesai event harus di masa depan.';
        }

        if ($deadlineUtc !== null && $startUtc !== null && $deadlineUtc > $startUtc) {
            $errors['registration_deadline'] = 'Batas waktu pendaftaran tidak boleh melewati waktu mulai event.';
        }

        if ($deadlineUtc !== null && $submit) {
            $oldDeadline = $existing !== null && isset($existing['registration_deadline']) && $existing['registration_deadline'] !== null
                ? (string) $existing['registration_deadline']
                : null;

            if ($deadlineUtc <= $nowUtc && $deadlineUtc !== $oldDeadline) {
                $errors['registration_deadline'] = 'Batas waktu pendaftaran harus di masa depan.';
            }
        }

        $priceType = trim((string) ($input['price_type'] ?? 'free'));
        if (!in_array($priceType, ['free', 'paid'], true)) {
            $errors['price_type'] = 'Jenis harga tidak valid.';
            $priceType = 'free';
        }

        $price = 0.0;
        if ($priceType === 'paid') {
            $priceRaw = $this->normalizePriceInput((string) ($input['price'] ?? ''));

            if ($priceRaw === null) {
                $errors['price'] = 'Harga tiket wajib berupa angka.';
            } elseif ((float) $priceRaw <= 0) {
                $errors['price'] = 'Harga tiket harus lebih dari 0 untuk event berbayar.';
            } elseif ((float) $priceRaw > 999999999) {
                $errors['price'] = 'Harga tiket terlalu besar.';
            } else {
                $price = round((float) $priceRaw, 2);
            }
        }

        $quotaRaw = trim((string) ($input['quota'] ?? ''));
        $quota = null;
        if ($quotaRaw !== '') {
            if (!ctype_digit($quotaRaw) || (int) $quotaRaw < 1) {
                $errors['quota'] = 'Kuota harus berupa bilangan bulat minimal 1, atau kosongkan untuk tanpa batas.';
            } elseif ((int) $quotaRaw > 100000) {
                $errors['quota'] = 'Kuota maksimal 100000 peserta.';
            } else {
                $quota = (int) $quotaRaw;
            }
        }

        if ($quota !== null && $existing !== null) {
            $participants = Event::participantsCount((int) ($existing['id'] ?? 0));
            if ($quota < $participants) {
                $errors['quota'] = 'Kuota tidak boleh kurang dari jumlah peserta terdaftar (' . $participants . ').';
            }
        }

        $contactResult = (new EventContactService())->validate($input['contacts'] ?? []);

        foreach ($contactResult['errors'] as $contactErrorKey => $contactErrorMessage) {
            $errors[$contactErrorKey] = $contactErrorMessage;
        }

        $checkinMethodRaw = trim((string) ($input['checkin_method'] ?? EventPassService::METHOD_QR));
        if ($checkinMethodRaw === '') {
            $checkinMethodRaw = EventPassService::METHOD_QR;
        }

        if (!in_array($checkinMethodRaw, EventPassService::METHODS, true)) {
            $errors['checkin_method'] = 'Metode check-in tidak valid.';
            $checkinMethodRaw = EventPassService::METHOD_QR;
        }

        $participantTerms = trim((string) ($input['participant_terms'] ?? ''));
        if (mb_strlen($participantTerms) > 2000) {
            $errors['participant_terms'] = 'Syarat peserta maksimal 2000 karakter.';
        }

        $additionalInfo = trim((string) ($input['additional_info'] ?? ''));
        if (mb_strlen($additionalInfo) > 2000) {
            $errors['additional_info'] = 'Informasi tambahan maksimal 2000 karakter.';
        }

        return [
            'data' => [
                'title' => $title,
                'category_id' => $categoryId,
                'description' => $description,
                'location_name' => $locationName,
                'address' => $address,
                'district_id' => $districtId,
                'village_id' => $villageId,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'start_at' => $startUtc,
                'end_at' => $endUtc,
                'registration_deadline' => $deadlineUtc,
                'price_type' => $priceType,
                'price' => $price,
                'quota' => $quota,
                'checkin_method' => $checkinMethodRaw,
                'participant_terms' => $participantTerms !== '' ? $participantTerms : null,
                'additional_info' => $additionalInfo !== '' ? $additionalInfo : null,
            ],
            'contacts' => $contactResult['contacts'],
            'errors' => $errors,
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, mixed>|null $posterFile
     * @return array{ok: bool, errors: array<string, string>, id: ?int, slug: ?string, status: ?string}
     */
    public function create(int $userId, array $input, ?array $posterFile, bool $submit, ?int $communityId = null): array
    {
        $validated = $this->validate($input, null, $submit);

        if ($validated['errors'] !== []) {
            return ['ok' => false, 'errors' => $validated['errors'], 'id' => null, 'slug' => null, 'status' => null];
        }

        $data = $validated['data'];
        $contacts = $validated['contacts'];
        $posterPath = null;

        if ($posterFile !== null) {
            $upload = $this->posters->store($posterFile);

            if (!$upload['ok']) {
                return ['ok' => false, 'errors' => ['poster' => (string) $upload['error']], 'id' => null, 'slug' => null, 'status' => null];
            }

            $posterPath = $upload['path'];
        }

        $status = 'draft';
        $registrationStatus = 'closed';
        $rejectionReason = null;
        $approvedAt = null;
        $moderation = null;

        if ($submit) {
            try {
                $moderation = $this->moderation->moderateFields($this->moderationFields($userId, $data, $contacts));
            } catch (Throwable $exception) {
                if ($posterPath !== null) {
                    $this->posters->delete($posterPath);
                }

                Logger::error('Pemeriksaan konten event gagal.', [
                    'user_id' => $userId,
                    'exception' => $exception::class,
                    'message' => $exception->getMessage(),
                ]);

                return [
                    'ok' => false,
                    'errors' => ['general' => 'Pemeriksaan konten sedang tidak tersedia. Silakan coba lagi beberapa saat lagi.'],
                    'id' => null,
                    'slug' => null,
                    'status' => null,
                ];
            }

            if ($moderation['approved']) {
                $status = 'approved';
                $registrationStatus = self::computeRegistrationStatus(
                    'approved',
                    $data['quota'],
                    $data['registration_deadline'],
                    0,
                );
                $approvedAt = gmdate('Y-m-d H:i:s');
            } else {
                $status = 'rejected';
                $rejectionReason = (string) $moderation['message'];
            }
        }

        $data['user_id'] = $userId;

        if ($communityId !== null && $communityId > 0) {
            $data['community_id'] = $communityId;
        }

        $data['slug'] = $this->uniqueSlug((string) $data['title']);
        $data['poster'] = $posterPath;
        $data['event_status'] = $status;
        $data['registration_status'] = $registrationStatus;
        $data['rejection_reason'] = $rejectionReason;
        $data['approved_by'] = null;
        $data['approved_at'] = $approvedAt;

        try {
            $id = Database::transaction(static function () use ($data, $contacts): int {
                $createdId = Event::create($data);
                EventContact::replaceForEvent($createdId, $contacts);

                return $createdId;
            });
        } catch (Throwable $exception) {
            if ($posterPath !== null) {
                $this->posters->delete($posterPath);
            }

            Logger::error('Gagal membuat event.', [
                'user_id' => $userId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return [
                'ok' => false,
                'errors' => ['general' => 'Event gagal disimpan. Silakan coba lagi beberapa saat lagi.'],
                'id' => null,
                'slug' => null,
                'status' => null,
            ];
        }

        if ($moderation !== null) {
            $this->recordModeration($id, $userId, $moderation);
            $eventForNotification = $data;
            $eventForNotification['id'] = $id;

            if ($status === 'approved') {
                $this->notifyOwner(
                    $eventForNotification,
                    'event_approved',
                    'Event Diterbitkan',
                    'Event "' . $this->eventTitle($eventForNotification) . '" lolos pemeriksaan konten otomatis dan telah diterbitkan.',
                );
            } else {
                $this->notifyOwner(
                    $eventForNotification,
                    'event_rejected',
                    'Event Ditolak Otomatis',
                    $this->moderationNotificationMessage($moderation),
                );
            }
        }

        if ($status === 'rejected' && $moderation !== null) {
            return [
                'ok' => false,
                'errors' => $this->moderationErrors($moderation),
                'id' => $id,
                'slug' => (string) $data['slug'],
                'status' => $status,
            ];
        }

        return ['ok' => true, 'errors' => [], 'id' => $id, 'slug' => (string) $data['slug'], 'status' => $status];
    }

    /**
     * @param array<string, mixed> $event Event lama (pemilik sudah diverifikasi controller)
     * @param array<string, mixed> $input
     * @param array<string, mixed>|null $posterFile
     * @return array{ok: bool, errors: array<string, string>, slug: ?string, status: ?string}
     */
    public function update(array $event, array $input, ?array $posterFile, bool $removePoster, bool $submit): array
    {
        $currentStatus = (string) ($event['event_status'] ?? 'draft');

        if (in_array($currentStatus, ['cancelled', 'completed'], true)) {
            return [
                'ok' => false,
                'errors' => ['general' => 'Event yang sudah dibatalkan atau selesai tidak dapat diubah.'],
                'slug' => null,
                'status' => null,
            ];
        }

        $validated = $this->validate($input, $event, $submit);

        if ($validated['errors'] !== []) {
            return ['ok' => false, 'errors' => $validated['errors'], 'slug' => null, 'status' => null];
        }

        $data = $validated['data'];
        $contacts = $validated['contacts'];
        $oldPoster = isset($event['poster']) ? (string) $event['poster'] : '';
        $newPoster = null;

        if ($posterFile !== null) {
            $upload = $this->posters->store($posterFile);

            if (!$upload['ok']) {
                return ['ok' => false, 'errors' => ['poster' => (string) $upload['error']], 'slug' => null, 'status' => null];
            }

            $newPoster = (string) $upload['path'];
            $data['poster'] = $newPoster;
        } elseif ($removePoster) {
            $data['poster'] = null;
        }

        $ownerId = (int) ($event['user_id'] ?? 0);
        $needsModeration = $submit || in_array($currentStatus, ['approved', 'pending'], true);
        $nextStatus = 'draft';
        $registrationStatus = 'closed';
        $rejectionReason = null;
        $approvedAt = null;
        $moderation = null;

        if ($needsModeration) {
            try {
                $moderation = $this->moderation->moderateFields($this->moderationFields($ownerId, $data, $contacts));
            } catch (Throwable $exception) {
                if ($newPoster !== null) {
                    $this->posters->delete($newPoster);
                }

                Logger::error('Pemeriksaan konten perubahan event gagal.', [
                    'event_id' => (int) ($event['id'] ?? 0),
                    'exception' => $exception::class,
                    'message' => $exception->getMessage(),
                ]);

                return [
                    'ok' => false,
                    'errors' => ['general' => 'Pemeriksaan konten sedang tidak tersedia. Silakan coba lagi beberapa saat lagi.'],
                    'slug' => null,
                    'status' => null,
                ];
            }

            if ($moderation['approved']) {
                $nextStatus = 'approved';
                $participants = Event::participantsCount((int) $event['id']);
                $registrationStatus = self::computeRegistrationStatus(
                    'approved',
                    $data['quota'],
                    $data['registration_deadline'],
                    $participants,
                );
                $approvedAt = gmdate('Y-m-d H:i:s');
            } else {
                $nextStatus = 'rejected';
                $rejectionReason = (string) $moderation['message'];
            }
        }

        $data['event_status'] = $nextStatus;
        $data['registration_status'] = $registrationStatus;
        $data['rejection_reason'] = $rejectionReason;
        $data['approved_by'] = null;
        $data['approved_at'] = $approvedAt;
        $data['revision_note'] = null;
        $data['revision_requested_at'] = null;
        $data['revision_requested_by'] = null;

        try {
            Database::transaction(static function () use ($event, $data, $contacts): void {
                Event::update((int) $event['id'], $data);
                EventContact::replaceForEvent((int) $event['id'], $contacts);
            });
        } catch (Throwable $exception) {
            if ($newPoster !== null) {
                $this->posters->delete($newPoster);
            }

            Logger::error('Gagal memperbarui event.', [
                'event_id' => (int) ($event['id'] ?? 0),
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return [
                'ok' => false,
                'errors' => ['general' => 'Perubahan event gagal disimpan. Silakan coba lagi beberapa saat lagi.'],
                'slug' => null,
                'status' => null,
            ];
        }

        if (($newPoster !== null || $removePoster) && $oldPoster !== '') {
            $this->posters->delete($oldPoster);
        }

        $oldMethod = EventPassService::normalizeMethod($event['checkin_method'] ?? EventPassService::METHOD_QR);
        $newMethod = EventPassService::normalizeMethod($data['checkin_method'] ?? EventPassService::METHOD_QR);

        if ($oldMethod !== $newMethod) {
            (new EventPassService())->syncForEvent((int) $event['id'], $newMethod);
        }

        if ($moderation !== null) {
            $this->recordModeration((int) $event['id'], $ownerId, $moderation);
            $eventForNotification = $event;
            $eventForNotification['title'] = (string) ($data['title'] ?? ($event['title'] ?? 'Event'));

            if ($nextStatus === 'approved') {
                $this->notifyOwner(
                    $eventForNotification,
                    'event_approved',
                    'Event Diterbitkan',
                    $currentStatus === 'approved'
                        ? 'Perubahan event "' . $this->eventTitle($eventForNotification) . '" lolos pemeriksaan konten otomatis dan telah diterbitkan.'
                        : 'Event "' . $this->eventTitle($eventForNotification) . '" lolos pemeriksaan konten otomatis dan telah diterbitkan.',
                );
            } else {
                $this->notifyOwner(
                    $eventForNotification,
                    'event_rejected',
                    'Event Ditolak Otomatis',
                    $this->moderationNotificationMessage($moderation),
                );
            }
        }

        if ($nextStatus === 'rejected' && $moderation !== null) {
            return [
                'ok' => false,
                'errors' => $this->moderationErrors($moderation),
                'slug' => (string) $event['slug'],
                'status' => $nextStatus,
            ];
        }

        return ['ok' => true, 'errors' => [], 'slug' => (string) $event['slug'], 'status' => $nextStatus];
    }

    /**
     * Batalkan event (pemilik atau admin). Status menjadi cancelled, pendaftaran ditutup.
     *
     * @param array<string, mixed> $event
     * @return array{ok: bool, message: string}
     */
    public function cancel(array $event): array
    {
        $status = (string) ($event['event_status'] ?? 'draft');

        if (!in_array($status, ['pending', 'approved'], true)) {
            return ['ok' => false, 'message' => 'Hanya event yang sudah terbit atau masih dalam proses moderasi yang dapat dibatalkan.'];
        }

        Event::update((int) $event['id'], [
            'event_status' => 'cancelled',
            'registration_status' => 'closed',
        ]);

        (new EventPassService())->revokeForEvent((int) $event['id']);

        $this->notifyOwner($event, 'event_cancelled', 'Event Dibatalkan', 'Event "' . $this->eventTitle($event) . '" telah dibatalkan dan tidak lagi tampil di pencarian publik.');

        return ['ok' => true, 'message' => 'Event berhasil dibatalkan.'];
    }

    /**
     * Hapus event (soft delete) untuk draf, ditolak, dibatalkan, atau selesai.
     *
     * @param array<string, mixed> $event
     * @return array{ok: bool, message: string}
     */
    public function delete(array $event): array
    {
        $status = (string) ($event['event_status'] ?? 'draft');

        if (in_array($status, ['pending', 'approved'], true)) {
            return ['ok' => false, 'message' => 'Batalkan event terlebih dahulu sebelum menghapusnya.'];
        }

        if (!in_array($status, ['draft', 'rejected', 'cancelled', 'completed'], true)) {
            return ['ok' => false, 'message' => 'Event tidak dapat dihapus pada status saat ini.'];
        }

        Event::update((int) $event['id'], [
            'deleted_at' => gmdate('Y-m-d H:i:s'),
            'registration_status' => 'closed',
        ]);

        $this->posters->delete(isset($event['poster']) ? (string) $event['poster'] : null);

        return ['ok' => true, 'message' => 'Event berhasil dihapus.'];
    }

    /**
     * Ubah waktu UTC database menjadi nilai input datetime-local (WIB).
     */
    public static function toLocalInput(mixed $utcValue): string
    {
        if (!is_string($utcValue) || trim($utcValue) === '') {
            return '';
        }

        try {
            $date = new DateTimeImmutable($utcValue, new DateTimeZone('UTC'));
        } catch (Throwable) {
            return '';
        }

        return $date
            ->setTimezone(new DateTimeZone((string) config('app.display_timezone', 'Asia/Jakarta')))
            ->format('Y-m-d\TH:i');
    }

    /**
     * Normalisasi nominal: terima format ribuan Indonesia (25.000), desimal
     * dengan koma (25.000,50), atau desimal dengan titik (25000.50).
     */
    private function normalizePriceInput(string $raw): ?string
    {
        $raw = preg_replace('/\s+/', '', $raw) ?? '';

        if ($raw === '' || preg_match('/^[0-9.,]+$/', $raw) !== 1) {
            return null;
        }

        if (str_contains($raw, ',')) {
            if (substr_count($raw, ',') > 1) {
                return null;
            }

            [$whole, $fraction] = explode(',', $raw, 2);
            $whole = str_replace('.', '', $whole);

            if ($whole === '' || !ctype_digit($whole) || ($fraction !== '' && !ctype_digit($fraction))) {
                return null;
            }

            return $whole . '.' . ($fraction === '' ? '0' : $fraction);
        }

        if (str_contains($raw, '.')) {
            $parts = explode('.', $raw);

            if (count($parts) > 2) {
                if (preg_match('/^\d{1,3}(\.\d{3})+$/', $raw) !== 1) {
                    return null;
                }

                return str_replace('.', '', $raw);
            }

            [$whole, $fraction] = $parts;

            if ($whole === '' || !ctype_digit($whole) || $fraction === '' || !ctype_digit($fraction)) {
                return null;
            }

            if (strlen($fraction) === 3 && strlen($whole) <= 3) {
                return $whole . $fraction;
            }

            return $whole . '.' . $fraction;
        }

        return ctype_digit($raw) ? $raw : null;
    }

    private function localToUtc(mixed $rawInput, array &$errors, string $field, string $label): ?string
    {
        $value = trim((string) $rawInput);

        if ($value === '') {
            $errors[$field] = $label . ' wajib diisi.';

            return null;
        }

        $value = str_replace('T', ' ', $value);
        $value = preg_replace('/\s+/', ' ', $value) ?? $value;
        $timezone = new DateTimeZone((string) config('app.display_timezone', 'Asia/Jakarta'));
        $parsed = null;

        foreach (['Y-m-d H:i', 'Y-m-d H:i:s'] as $format) {
            $candidate = DateTimeImmutable::createFromFormat('!' . $format, $value, $timezone);
            $lastErrors = DateTimeImmutable::getLastErrors();

            if ($candidate !== false && ($lastErrors === false || ($lastErrors['warning_count'] === 0 && $lastErrors['error_count'] === 0))) {
                $parsed = $candidate;
                break;
            }
        }

        if ($parsed === null) {
            $errors[$field] = $label . ' tidak valid.';

            return null;
        }

        return $parsed->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    private function text(mixed $value): string
    {
        if (!is_string($value) && !is_numeric($value)) {
            return '';
        }

        $text = preg_replace('/\s+/u', ' ', trim((string) $value)) ?? trim((string) $value);

        return $text;
    }

    private function uniqueSlug(string $title, int $ignoreId = 0): string
    {
        $base = strtolower($title);
        $base = preg_replace('/[^a-z0-9]+/', '-', $base) ?? '';
        $base = trim($base, '-');
        $base = $base !== '' ? $base : 'event';
        $base = substr($base, 0, 150);
        $slug = $base;
        $counter = 2;

        while (Event::slugExists($slug, $ignoreId)) {
            $slug = $base . '-' . $counter;
            $counter++;

            if ($counter > 100) {
                $slug = $base . '-' . substr(bin2hex(random_bytes(4)), 0, 8);
                break;
            }
        }

        return $slug;
    }

    /**
     * Kumpulkan seluruh teks yang dibuat pengguna untuk diperiksa moderasi.
     *
     * @param array<string, mixed> $data
     * @param array<int, array<string, mixed>> $contacts
     * @return array<string, string>
     */
    private function moderationFields(int $ownerId, array $data, array $contacts = []): array
    {
        $owner = $ownerId > 0 ? User::find($ownerId) : null;
        $profile = $ownerId > 0 ? OrganizerProfile::findByUserId($ownerId) : null;
        $contactText = implode(' ', array_map(
            static fn (array $contact): string => (string) ($contact['contact_value'] ?? ''),
            $contacts,
        ));

        return [
            'title' => (string) ($data['title'] ?? ''),
            'description' => (string) ($data['description'] ?? ''),
            'organizer_name' => (string) ($owner['name'] ?? ''),
            'organization_name' => (string) ($profile['organization_name'] ?? ''),
            'location_name' => (string) ($data['location_name'] ?? ''),
            'address' => (string) ($data['address'] ?? ''),
            'contact' => $contactText,
            'participant_terms' => (string) ($data['participant_terms'] ?? ''),
            'additional_info' => (string) ($data['additional_info'] ?? ''),
        ];
    }

    /**
     * @param array<string, mixed> $moderation
     * @return array<string, string>
     */
    private function moderationErrors(array $moderation): array
    {
        $errors = [
            'moderation' => (string) ($moderation['message'] ?? ContentModerationService::REJECTION_MESSAGE),
        ];

        foreach (is_array($moderation['field_errors'] ?? null) ? $moderation['field_errors'] : [] as $field => $message) {
            $errors[(string) $field] = (string) $message;
        }

        return $errors;
    }

    /**
     * @param array<string, mixed> $moderation
     */
    private function moderationNotificationMessage(array $moderation): string
    {
        $message = (string) ($moderation['message'] ?? ContentModerationService::REJECTION_MESSAGE);
        $fields = is_array($moderation['matched_fields'] ?? null) ? array_keys($moderation['matched_fields']) : [];
        $labels = ContentModerationService::fieldLabels();
        $fieldLabels = [];

        foreach ($fields as $field) {
            $fieldLabels[] = $labels[(string) $field] ?? (string) $field;
        }

        if ($fieldLabels !== []) {
            $message .= ' Bagian yang perlu diperiksa: ' . implode(', ', $fieldLabels) . '.';
        }

        return $message;
    }

    /**
     * @param array<string, mixed> $moderation
     */
    private function recordModeration(int $eventId, int $userId, array $moderation): void
    {
        try {
            EventModerationLog::record($eventId, $userId, $moderation);
        } catch (Throwable $exception) {
            Logger::error('Gagal mencatat riwayat moderasi event.', [
                'event_id' => $eventId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * @param array<string, mixed> $event
     */
    private function eventTitle(array $event): string
    {
        return (string) ($event['title'] ?? 'Event');
    }

    /**
     * @param array<string, mixed> $event
     */
    private function notifyOwner(array $event, string $type, string $title, string $message): void
    {
        $ownerId = (int) ($event['user_id'] ?? 0);

        if ($ownerId < 1) {
            return;
        }

        try {
            \App\Models\Notification::create([
                'user_id' => $ownerId,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'related_id' => (int) ($event['id'] ?? 0),
            ]);
        } catch (Throwable $exception) {
            Logger::warning('Notifikasi event gagal dibuat.', [
                'event_id' => (int) ($event['id'] ?? 0),
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);
        }
    }
}
