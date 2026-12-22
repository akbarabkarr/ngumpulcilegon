<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Models\Registration;
use Throwable;

/**
 * Pendaftaran peserta event (Gue Ikut) dan pembatalan pendaftaran.
 *
 * Seluruh validasi dilakukan di server. Proses daftar, pembuatan Event Pass,
 * pembaruan kuota, dan pembatalan dibungkus transaksi database.
 */
final class RegistrationService
{
    public const STATUSES = ['registered', 'checked_in', 'cancelled'];

    /**
     * @return array<string, array{label: string, variant: string, icon: string}>
     */
    public static function statusMeta(): array
    {
        return [
            'registered' => ['label' => 'Terdaftar', 'variant' => 'primary', 'icon' => 'ticket'],
            'checked_in' => ['label' => 'Sudah Check-in', 'variant' => 'success', 'icon' => 'check-circle-2'],
            'cancelled' => ['label' => 'Dibatalkan', 'variant' => 'danger', 'icon' => 'x-circle'],
        ];
    }

    /**
     * Daftarkan pengguna ke event berdasarkan slug.
     *
     * @return array{ok: bool, code: string, message: string, registration_id: ?int}
     */
    public function register(int $userId, string $slug): array
    {
        EventManagementService::syncLifecycle();

        try {
            return Database::transaction(function () use ($userId, $slug): array {
                $event = Database::selectOne(
                    'SELECT *
                     FROM events
                     WHERE slug = ? AND deleted_at IS NULL
                     FOR UPDATE',
                    [$slug],
                );

                if ($event === null) {
                    return ['ok' => false, 'code' => 'not_found', 'message' => 'Event tidak ditemukan.', 'registration_id' => null];
                }

                $eventId = (int) $event['id'];
                $eventStatus = (string) ($event['event_status'] ?? 'draft');

                if ($eventStatus !== 'approved') {
                    $message = match ($eventStatus) {
                        'pending', 'draft', 'rejected' => 'Event belum terbit sehingga pendaftaran belum dibuka.',
                        'cancelled' => 'Event ini telah dibatalkan.',
                        'completed' => 'Event ini telah selesai.',
                        default => 'Event belum dipublikasikan.',
                    };

                    return ['ok' => false, 'code' => 'invalid_status', 'message' => $message, 'registration_id' => null];
                }

                $now = gmdate('Y-m-d H:i:s');

                if ((string) ($event['end_at'] ?? '') !== '' && (string) $event['end_at'] <= $now) {
                    return ['ok' => false, 'code' => 'invalid_status', 'message' => 'Event sudah berakhir.', 'registration_id' => null];
                }

                $deadline = isset($event['registration_deadline']) && $event['registration_deadline'] !== null && $event['registration_deadline'] !== ''
                    ? (string) $event['registration_deadline']
                    : null;

                if ($deadline !== null && $deadline <= $now) {
                    return ['ok' => false, 'code' => 'closed', 'message' => 'Batas waktu pendaftaran telah berakhir.', 'registration_id' => null];
                }

                $registrationStatus = (string) ($event['registration_status'] ?? 'closed');

                if ($registrationStatus === 'full') {
                    return ['ok' => false, 'code' => 'full', 'message' => 'Kuota peserta sudah penuh.', 'registration_id' => null];
                }

                if ($registrationStatus !== 'open') {
                    return ['ok' => false, 'code' => 'closed', 'message' => 'Pendaftaran event sedang ditutup.', 'registration_id' => null];
                }

                // Serialisasi pendaftaran per pengguna untuk cek benturan jadwal.
                $user = Database::selectOne(
                    'SELECT id, status FROM users WHERE id = ? AND deleted_at IS NULL LIMIT 1 FOR UPDATE',
                    [$userId],
                );

                if ($user === null || (string) ($user['status'] ?? '') !== 'active') {
                    return ['ok' => false, 'code' => 'invalid_user', 'message' => 'Akun Anda tidak dapat mendaftar event saat ini.', 'registration_id' => null];
                }

                $existing = Database::selectOne(
                    'SELECT *
                     FROM registrations
                     WHERE event_id = ? AND user_id = ?
                     LIMIT 1 FOR UPDATE',
                    [$eventId, $userId],
                );

                if ($existing !== null && in_array((string) $existing['status'], ['registered', 'checked_in'], true)) {
                    return [
                        'ok' => false,
                        'code' => 'duplicate',
                        'message' => 'Anda sudah terdaftar pada event ini.',
                        'registration_id' => (int) $existing['id'],
                    ];
                }

                $activeRows = Registration::activeRowsForEvent($eventId, true);
                $activeCount = count($activeRows);
                $quota = isset($event['quota']) && $event['quota'] !== null && $event['quota'] !== ''
                    ? (int) $event['quota']
                    : null;

                if ($quota !== null && $activeCount >= $quota) {
                    Database::execute(
                        'UPDATE events SET registration_status = ? WHERE id = ?',
                        ['full', $eventId],
                    );

                    return ['ok' => false, 'code' => 'full', 'message' => 'Kuota peserta sudah penuh.', 'registration_id' => null];
                }

                $conflict = Database::selectOne(
                    "SELECT e.title, e.start_at, e.end_at
                     FROM registrations r
                     INNER JOIN events e ON e.id = r.event_id
                     WHERE r.user_id = ?
                       AND r.event_id <> ?
                       AND r.status IN ('registered', 'checked_in')
                       AND e.deleted_at IS NULL
                       AND e.event_status IN ('approved', 'completed')
                       AND e.start_at < ?
                       AND e.end_at > ?
                     ORDER BY e.start_at ASC
                     LIMIT 1",
                    [$userId, $eventId, (string) $event['end_at'], (string) $event['start_at']],
                );

                if ($conflict !== null) {
                    $message = 'Jadwal bentrok dengan event "' . (string) ($conflict['title'] ?? 'lain')
                        . '" pada ' . tanggal_indonesia(isset($conflict['start_at']) ? (string) $conflict['start_at'] : null, true) . '.';

                    return ['ok' => false, 'code' => 'schedule_conflict', 'message' => $message, 'registration_id' => null];
                }

                if ($existing !== null) {
                    Database::execute(
                        "UPDATE registrations
                         SET status = 'registered',
                             registered_at = ?,
                             cancelled_at = NULL,
                             checked_in_at = NULL
                         WHERE id = ? AND user_id = ?",
                        [$now, (int) $existing['id'], $userId],
                    );
                    $registrationId = (int) $existing['id'];
                } else {
                    $registrationId = Registration::create([
                        'event_id' => $eventId,
                        'user_id' => $userId,
                        'status' => 'registered',
                        'registered_at' => $now,
                    ]);
                }

                $method = EventPassService::normalizeMethod($event['checkin_method'] ?? EventPassService::METHOD_QR);
                $passService = new EventPassService();

                if ($method === EventPassService::METHOD_QR) {
                    $passService->issueForRegistration($registrationId);
                } else {
                    $passService->revokeForRegistration($registrationId);
                }

                $nextStatus = EventManagementService::computeRegistrationStatus(
                    'approved',
                    $quota,
                    $deadline,
                    $activeCount + 1,
                );

                Database::execute(
                    'UPDATE events SET registration_status = ? WHERE id = ?',
                    [$nextStatus, $eventId],
                );

                $successMessage = $method === EventPassService::METHOD_QR
                    ? 'Pendaftaran berhasil. Event Pass berisi QR Code Anda sudah tersedia.'
                    : 'Pendaftaran berhasil. Tunjukkan bukti pendaftaran ini kepada penyelenggara saat check-in.';

                return [
                    'ok' => true,
                    'code' => 'ok',
                    'message' => $successMessage,
                    'registration_id' => $registrationId,
                ];
            });
        } catch (Throwable $exception) {
            Logger::error('Pendaftaran event gagal diproses.', [
                'user_id' => $userId,
                'slug' => $slug,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return [
                'ok' => false,
                'code' => 'error',
                'message' => 'Pendaftaran gagal diproses. Silakan coba lagi beberapa saat lagi.',
                'registration_id' => null,
            ];
        }
    }

    /**
     * Batalkan pendaftaran milik pengguna.
     *
     * Hanya pendaftaran berstatus registered sebelum event dimulai.
     * Pembatalan memperbarui kuota dan menonaktifkan Event Pass.
     *
     * @return array{ok: bool, code: string, message: string}
     */
    public function cancel(int $userId, int $registrationId): array
    {
        EventManagementService::syncLifecycle();

        try {
            return Database::transaction(function () use ($userId, $registrationId): array {
                $pre = Database::selectOne(
                    'SELECT id, event_id, user_id
                     FROM registrations
                     WHERE id = ? AND user_id = ?
                     LIMIT 1',
                    [$registrationId, $userId],
                );

                if ($pre === null) {
                    return ['ok' => false, 'code' => 'not_found', 'message' => 'Pendaftaran tidak ditemukan.'];
                }

                $event = Database::selectOne(
                    'SELECT *
                     FROM events
                     WHERE id = ?
                     FOR UPDATE',
                    [(int) $pre['event_id']],
                );

                $registration = Database::selectOne(
                    'SELECT *
                     FROM registrations
                     WHERE id = ?
                     FOR UPDATE',
                    [$registrationId],
                );

                if ($registration === null || (int) $registration['user_id'] !== $userId) {
                    return ['ok' => false, 'code' => 'not_found', 'message' => 'Pendaftaran tidak ditemukan.'];
                }

                if ($event === null) {
                    return ['ok' => false, 'code' => 'invalid', 'message' => 'Event untuk pendaftaran ini tidak ditemukan.'];
                }

                $status = (string) ($registration['status'] ?? 'cancelled');

                if ($status === 'cancelled') {
                    return ['ok' => false, 'code' => 'invalid', 'message' => 'Pendaftaran ini sudah dibatalkan.'];
                }

                if ($status === 'checked_in') {
                    return ['ok' => false, 'code' => 'invalid', 'message' => 'Peserta sudah check-in sehingga pendaftaran tidak dapat dibatalkan.'];
                }

                if ($status !== 'registered') {
                    return ['ok' => false, 'code' => 'invalid', 'message' => 'Status pendaftaran tidak dapat dibatalkan.'];
                }

                if ((string) ($event['event_status'] ?? '') === 'cancelled') {
                    return ['ok' => false, 'code' => 'invalid', 'message' => 'Event sudah dibatalkan sehingga pendaftaran tidak dapat diubah.'];
                }

                $now = gmdate('Y-m-d H:i:s');

                if ((string) ($event['start_at'] ?? '') !== '' && (string) $event['start_at'] <= $now) {
                    return ['ok' => false, 'code' => 'invalid', 'message' => 'Pendaftaran tidak dapat dibatalkan karena event sudah dimulai atau selesai.'];
                }

                Database::execute(
                    "UPDATE registrations
                     SET status = 'cancelled', cancelled_at = ?
                     WHERE id = ?",
                    [$now, $registrationId],
                );

                (new EventPassService())->revokeForRegistration($registrationId);

                $activeRemaining = count(Registration::activeRowsForEvent((int) $event['id'], true));
                $quota = isset($event['quota']) && $event['quota'] !== null && $event['quota'] !== ''
                    ? (int) $event['quota']
                    : null;
                $deadline = isset($event['registration_deadline']) && $event['registration_deadline'] !== null && $event['registration_deadline'] !== ''
                    ? (string) $event['registration_deadline']
                    : null;

                $nextStatus = EventManagementService::computeRegistrationStatus(
                    (string) ($event['event_status'] ?? 'draft'),
                    $quota,
                    $deadline,
                    $activeRemaining,
                );

                Database::execute(
                    'UPDATE events SET registration_status = ? WHERE id = ?',
                    [$nextStatus, (int) $event['id']],
                );

                $method = EventPassService::normalizeMethod($event['checkin_method'] ?? EventPassService::METHOD_QR);
                $message = $method === EventPassService::METHOD_QR
                    ? 'Pendaftaran berhasil dibatalkan. Kuota peserta telah diperbarui dan Event Pass dinonaktifkan.'
                    : 'Pendaftaran berhasil dibatalkan. Kuota peserta telah diperbarui.';

                return ['ok' => true, 'code' => 'ok', 'message' => $message];
            });
        } catch (Throwable $exception) {
            Logger::error('Pembatalan pendaftaran gagal diproses.', [
                'user_id' => $userId,
                'registration_id' => $registrationId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return [
                'ok' => false,
                'code' => 'error',
                'message' => 'Pembatalan pendaftaran gagal diproses. Silakan coba lagi beberapa saat lagi.',
            ];
        }
    }

    /**
     * Data halaman detail pendaftaran untuk pemiliknya.
     *
     * @return array{
     *     registration: array<string, mixed>,
     *     status_meta: array{label: string, variant: string, icon: string},
     *     method: string,
     *     method_meta: array{label: string, short: string, description: string, icon: string},
     *     pass_active: bool,
     *     pass_token: ?string,
     *     can_cancel: bool
     * }|null
     */
    public function detailForUser(int $userId, int $registrationId): ?array
    {
        $registration = Registration::findDetailedForUser($registrationId, $userId);

        if ($registration === null) {
            return null;
        }

        $status = (string) ($registration['status'] ?? 'cancelled');
        $method = EventPassService::normalizeMethod($registration['checkin_method'] ?? EventPassService::METHOD_QR);
        $statusMap = self::statusMeta();
        $methodMap = EventPassService::methodMeta();
        $statusMeta = $statusMap[$status] ?? ['label' => 'Status', 'variant' => 'neutral', 'icon' => 'info'];
        $methodMeta = $methodMap[$method] ?? $methodMap[EventPassService::METHOD_QR];

        $activeStatus = in_array($status, ['registered', 'checked_in'], true);
        $passActive = $method === EventPassService::METHOD_QR
            && $activeStatus
            && !empty($registration['pass_id'])
            && empty($registration['pass_revoked_at']);

        $token = null;

        if ($passActive) {
            $token = (new EventPassService())->decryptToken(
                isset($registration['pass_token_encrypted']) ? (string) $registration['pass_token_encrypted'] : null,
            );
            $passActive = is_string($token) && $token !== '';
        }

        $now = gmdate('Y-m-d H:i:s');
        $canCancel = $status === 'registered'
            && (string) ($registration['event_status'] ?? '') !== 'cancelled'
            && (string) ($registration['start_at'] ?? '') !== ''
            && (string) $registration['start_at'] > $now;

        return [
            'registration' => $registration,
            'status_meta' => $statusMeta,
            'method' => $method,
            'method_meta' => $methodMeta,
            'pass_active' => $passActive,
            'pass_token' => $passActive ? $token : null,
            'can_cancel' => $canCancel,
        ];
    }
}
