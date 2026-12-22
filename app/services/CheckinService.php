<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Models\EventCheckinLog;
use App\Models\Registration;
use RuntimeException;
use Throwable;

/**
 * Check-in peserta oleh penyelenggara event atau admin.
 *
 * - Event QR: validasi token Event Pass di server (hash SHA-256), QR sekali pakai.
 * - Event manual: check-in berdasarkan ID pendaftaran dari daftar peserta.
 * - Seluruh proses memakai transaksi database dan lock baris (FOR UPDATE)
 *   untuk mencegah check-in ganda saat dua permintaan masuk bersamaan.
 * - Setiap percobaan (sukses/gagal) dicatat ke event_checkin_logs.
 */
final class CheckinService
{
    public const METHOD_QR = EventPassService::METHOD_QR;

    public const METHOD_MANUAL = EventPassService::METHOD_MANUAL;

    /**
     * Label alasan kegagalan check-in untuk tampilan riwayat.
     *
     * @return array<string, string>
     */
    public static function failureLabels(): array
    {
        return [
            'invalid_token' => 'QR tidak valid',
            'wrong_method' => 'Metode tidak sesuai',
            'invalid_event_status' => 'Event belum dapat check-in',
            'not_found' => 'Peserta tidak ditemukan',
            'already_checked_in' => 'Check-in ganda',
            'already_used' => 'QR sudah digunakan',
            'cancelled' => 'Pendaftaran dibatalkan',
            'revoked_pass' => 'Event Pass nonaktif',
            'invalid_status' => 'Status tidak valid',
        ];
    }

    /**
     * Data halaman pengelolaan peserta: statistik, daftar, filter, dan riwayat.
     *
     * @return array{
     *     stats: array{registered: int, checked_in: int, not_checked_in: int, cancelled: int},
     *     participants: array<int, array<string, mixed>>,
     *     logs: array<int, array<string, mixed>>,
     *     search: string,
     *     status: string,
     *     total: int,
     *     page: int,
     *     pages: int,
     *     per_page: int
     * }
     */
    public function overview(int $eventId, string $search = '', string $status = '', int $page = 1, int $perPage = 20): array
    {
        $search = trim($search);

        if (mb_strlen($search) > 100) {
            $search = mb_substr($search, 0, 100);
        }

        if (!in_array($status, RegistrationService::STATUSES, true)) {
            $status = '';
        }

        $perPage = max(5, min(50, $perPage));
        $total = Registration::countForEventManagement($eventId, $search, $status);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($pages, $page));
        $offset = ($page - 1) * $perPage;

        return [
            'stats' => Registration::statsForEvent($eventId),
            'participants' => Registration::forEventManagement($eventId, $search, $status, $perPage, $offset),
            'logs' => EventCheckinLog::recentForEvent($eventId, 8),
            'search' => $search,
            'status' => $status,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'per_page' => $perPage,
        ];
    }

    /**
     * Check-in manual untuk event tanpa QR.
     *
     * @return array{ok: bool, code: string, message: string, participant: ?array<string, mixed>, stats: ?array<string, int>}
     */
    public function checkInManual(int $eventId, int $registrationId, int $actorId, string $ip = ''): array
    {
        EventManagementService::syncLifecycle();

        try {
            return Database::transaction(function () use ($eventId, $registrationId, $actorId, $ip): array {
                $event = $this->lockEvent($eventId);

                if ($event === null) {
                    return $this->errorResult('not_found', 'Event tidak ditemukan.');
                }

                $method = EventPassService::normalizeMethod($event['checkin_method'] ?? self::METHOD_QR);

                if ($method !== self::METHOD_MANUAL) {
                    return $this->failure(
                        'wrong_method',
                        'Event ini memakai check-in QR Code. Gunakan pemindai QR untuk mencatat kehadiran peserta.',
                        $eventId,
                        null,
                        $actorId,
                        self::METHOD_MANUAL,
                        $ip,
                    );
                }

                $block = $this->eventBlockReason($event);

                if ($block !== null) {
                    return $this->failure('invalid_event_status', $block, $eventId, null, $actorId, self::METHOD_MANUAL, $ip);
                }

                $registration = Database::selectOne(
                    'SELECT id, event_id, status, checked_in_at
                     FROM registrations
                     WHERE id = ? AND event_id = ?
                     LIMIT 1 FOR UPDATE',
                    [$registrationId, $eventId],
                );

                if ($registration === null) {
                    return $this->failure('not_found', 'Peserta tidak ditemukan pada event ini.', $eventId, null, $actorId, self::METHOD_MANUAL, $ip);
                }

                $regId = (int) $registration['id'];
                $status = (string) $registration['status'];

                if ($status === 'checked_in') {
                    $checkedAt = !empty($registration['checked_in_at'])
                        ? ' pada ' . tanggal_indonesia((string) $registration['checked_in_at'], true)
                        : '';

                    return $this->failure(
                        'already_checked_in',
                        'Peserta ini sudah check-in' . $checkedAt . '. Check-in ganda tidak diizinkan.',
                        $eventId,
                        $regId,
                        $actorId,
                        self::METHOD_MANUAL,
                        $ip,
                    );
                }

                if ($status === 'cancelled') {
                    return $this->failure(
                        'cancelled',
                        'Pendaftaran peserta ini sudah dibatalkan sehingga tidak dapat check-in.',
                        $eventId,
                        $regId,
                        $actorId,
                        self::METHOD_MANUAL,
                        $ip,
                    );
                }

                if ($status !== 'registered') {
                    return $this->failure('invalid_status', 'Status pendaftaran peserta tidak dapat di-check-in.', $eventId, $regId, $actorId, self::METHOD_MANUAL, $ip);
                }

                $now = gmdate('Y-m-d H:i:s');
                $updated = Database::execute(
                    "UPDATE registrations
                     SET status = 'checked_in', checked_in_at = ?
                     WHERE id = ? AND event_id = ? AND status = 'registered'",
                    [$now, $regId, $eventId],
                );

                if ($updated !== 1) {
                    throw new RuntimeException('Status check-in peserta gagal diperbarui.');
                }

                // Pastikan Event Pass lama (bila ada) tidak dapat dipakai lagi.
                (new EventPassService())->revokeForRegistration($regId);

                $this->logSuccess($eventId, $regId, $actorId, self::METHOD_MANUAL, $ip);

                return $this->success($eventId, $regId);
            });
        } catch (Throwable $exception) {
            Logger::error('Check-in manual gagal diproses.', [
                'event_id' => $eventId,
                'registration_id' => $registrationId,
                'actor_id' => $actorId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return $this->errorResult('error', 'Check-in gagal diproses. Silakan coba lagi beberapa saat lagi.');
        }
    }

    /**
     * Check-in dengan token QR Event Pass untuk event ber-QR.
     *
     * Token diterima dari pemindai lalu di-hash SHA-256 dan dicocokkan
     * dengan event_passes milik event yang bersangkutan.
     *
     * @return array{ok: bool, code: string, message: string, participant: ?array<string, mixed>, stats: ?array<string, int>}
     */
    public function checkInQr(int $eventId, string $rawToken, int $actorId, string $ip = ''): array
    {
        EventManagementService::syncLifecycle();
        $token = strtolower(trim($rawToken));

        try {
            return Database::transaction(function () use ($eventId, $token, $actorId, $ip): array {
                $event = $this->lockEvent($eventId);

                if ($event === null) {
                    return $this->errorResult('not_found', 'Event tidak ditemukan.');
                }

                $method = EventPassService::normalizeMethod($event['checkin_method'] ?? self::METHOD_QR);

                if ($method !== self::METHOD_QR) {
                    return $this->failure(
                        'wrong_method',
                        'Event ini memakai check-in manual tanpa QR Code. Gunakan daftar peserta untuk check-in.',
                        $eventId,
                        null,
                        $actorId,
                        self::METHOD_QR,
                        $ip,
                    );
                }

                $block = $this->eventBlockReason($event);

                if ($block !== null) {
                    return $this->failure('invalid_event_status', $block, $eventId, null, $actorId, self::METHOD_QR, $ip);
                }

                if ($token === '') {
                    return $this->failure('invalid_token', 'Token QR Code kosong. Pindai ulang QR Event Pass peserta.', $eventId, null, $actorId, self::METHOD_QR, $ip);
                }

                if (preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
                    return $this->failure(
                        'invalid_token',
                        'QR Code tidak valid. Pastikan Anda memindai QR Event Pass NGUMPULCILEGON.',
                        $eventId,
                        null,
                        $actorId,
                        self::METHOD_QR,
                        $ip,
                    );
                }

                $hash = hash('sha256', $token);
                $pass = Database::selectOne(
                    'SELECT p.id AS pass_id,
                            p.registration_id,
                            p.revoked_at,
                            r.status AS registration_status,
                            r.checked_in_at
                     FROM event_passes p
                     INNER JOIN registrations r ON r.id = p.registration_id
                     WHERE p.token_hash = ? AND r.event_id = ?
                     LIMIT 1 FOR UPDATE',
                    [$hash, $eventId],
                );

                if ($pass === null) {
                    return $this->failure(
                        'invalid_token',
                        'QR Code tidak dikenali atau bukan milik event ini.',
                        $eventId,
                        null,
                        $actorId,
                        self::METHOD_QR,
                        $ip,
                    );
                }

                $regId = (int) $pass['registration_id'];
                $status = (string) $pass['registration_status'];

                if ($status === 'checked_in') {
                    return $this->failure(
                        'already_used',
                        'QR Code ini sudah digunakan untuk check-in. Setiap QR Code hanya berlaku sekali.',
                        $eventId,
                        $regId,
                        $actorId,
                        self::METHOD_QR,
                        $ip,
                    );
                }

                if ($status === 'cancelled') {
                    return $this->failure(
                        'cancelled',
                        'Pendaftaran peserta sudah dibatalkan sehingga QR Code tidak dapat digunakan.',
                        $eventId,
                        $regId,
                        $actorId,
                        self::METHOD_QR,
                        $ip,
                    );
                }

                if ($pass['revoked_at'] !== null) {
                    return $this->failure(
                        'revoked_pass',
                        'Event Pass peserta sudah tidak aktif. Minta peserta menghubungi penyelenggara.',
                        $eventId,
                        $regId,
                        $actorId,
                        self::METHOD_QR,
                        $ip,
                    );
                }

                if ($status !== 'registered') {
                    return $this->failure('invalid_status', 'Status pendaftaran peserta tidak dapat di-check-in.', $eventId, $regId, $actorId, self::METHOD_QR, $ip);
                }

                $now = gmdate('Y-m-d H:i:s');
                $updated = Database::execute(
                    "UPDATE registrations
                     SET status = 'checked_in', checked_in_at = ?
                     WHERE id = ? AND event_id = ? AND status = 'registered'",
                    [$now, $regId, $eventId],
                );

                if ($updated !== 1) {
                    throw new RuntimeException('Status check-in peserta gagal diperbarui.');
                }

                Database::execute(
                    'UPDATE event_passes
                     SET revoked_at = ?
                     WHERE id = ? AND revoked_at IS NULL',
                    [$now, (int) $pass['pass_id']],
                );

                $this->logSuccess($eventId, $regId, $actorId, self::METHOD_QR, $ip);

                return $this->success($eventId, $regId);
            });
        } catch (Throwable $exception) {
            Logger::error('Check-in QR gagal diproses.', [
                'event_id' => $eventId,
                'actor_id' => $actorId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return $this->errorResult('error', 'Check-in gagal diproses. Silakan coba lagi beberapa saat lagi.');
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function lockEvent(int $eventId): ?array
    {
        return Database::selectOne(
            'SELECT id, user_id, title, slug, event_status, checkin_method, start_at, end_at
             FROM events
             WHERE id = ? AND deleted_at IS NULL
             LIMIT 1 FOR UPDATE',
            [$eventId],
        );
    }

    /**
     * @param array<string, mixed> $event
     */
    private function eventBlockReason(array $event): ?string
    {
        $status = (string) ($event['event_status'] ?? 'draft');

        if (in_array($status, ['approved', 'completed'], true)) {
            return null;
        }

        return match ($status) {
            'draft', 'pending', 'rejected' => 'Event belum terbit sehingga check-in belum dapat dilakukan.',
            'cancelled' => 'Event ini telah dibatalkan sehingga check-in tidak dapat dilakukan.',
            default => 'Status event tidak memungkinkan check-in.',
        };
    }

    private function logSuccess(int $eventId, int $registrationId, int $actorId, string $method, string $ip): void
    {
        EventCheckinLog::record(
            $eventId,
            $registrationId,
            $actorId,
            $method,
            'success',
            null,
            $ip,
        );
    }

    /**
     * Catat percobaan check-in yang gagal lalu kembalikan hasil gagal.
     *
     * @return array{ok: bool, code: string, message: string, participant: null, stats: null}
     */
    private function failure(
        string $code,
        string $message,
        int $eventId,
        ?int $registrationId,
        ?int $actorId,
        string $method,
        string $ip,
    ): array {
        EventCheckinLog::record(
            $eventId,
            $registrationId,
            $actorId,
            $method,
            'failed',
            $code,
            $ip,
        );

        return $this->errorResult($code, $message);
    }

    /**
     * @return array{ok: bool, code: string, message: string, participant: null, stats: null}
     */
    private function errorResult(string $code, string $message): array
    {
        return [
            'ok' => false,
            'code' => $code,
            'message' => $message,
            'participant' => null,
            'stats' => null,
        ];
    }

    /**
     * @return array{ok: bool, code: string, message: string, participant: ?array<string, mixed>, stats: array<string, int>}
     */
    private function success(int $eventId, int $registrationId): array
    {
        $row = Registration::findParticipant($eventId, $registrationId);
        $participant = $row !== null ? $this->participantPayload($row) : null;
        $stats = Registration::statsForEvent($eventId);

        $message = $participant !== null
            ? 'Check-in berhasil untuk ' . (string) $participant['name'] . '.'
            : 'Check-in berhasil.';

        return [
            'ok' => true,
            'code' => 'ok',
            'message' => $message,
            'participant' => $participant,
            'stats' => $stats,
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function participantPayload(array $row): array
    {
        $checkedInAt = !empty($row['checked_in_at']) ? (string) $row['checked_in_at'] : null;

        return [
            'registration_id' => (int) ($row['id'] ?? 0),
            'name' => (string) ($row['name'] ?? ''),
            'email' => (string) ($row['email'] ?? ''),
            'status' => (string) ($row['status'] ?? 'checked_in'),
            'status_label' => 'Sudah Check-in',
            'checked_in_at' => $checkedInAt,
            'checked_in_at_label' => $checkedInAt !== null ? tanggal_indonesia($checkedInAt, true) : null,
        ];
    }
}
