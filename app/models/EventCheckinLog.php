<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Riwayat percobaan check-in peserta (audit kehadiran).
 *
 * Mencatat hasil sukses maupun gagal: QR tidak valid, QR sudah dipakai,
 * pendaftaran dibatalkan, check-in ganda, dan metode yang tidak sesuai.
 */
final class EventCheckinLog extends Model
{
    protected static string $table = 'event_checkin_logs';

    public static function record(
        int $eventId,
        ?int $registrationId,
        ?int $performedBy,
        string $method,
        string $result,
        ?string $failureReason = null,
        ?string $ipAddress = null,
    ): int {
        return self::create([
            'event_id' => $eventId,
            'registration_id' => $registrationId,
            'performed_by' => $performedBy,
            'method' => $method,
            'result' => $result,
            'failure_reason' => $failureReason !== null && $failureReason !== ''
                ? mb_substr($failureReason, 0, 60)
                : null,
            'ip_address' => $ipAddress !== null && $ipAddress !== ''
                ? mb_substr($ipAddress, 0, 45)
                : null,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Riwayat check-in terbaru untuk sebuah event.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function recentForEvent(int $eventId, int $limit = 10): array
    {
        $limit = max(1, min(50, $limit));

        return Database::select(
            'SELECT l.id,
                    l.event_id,
                    l.registration_id,
                    l.performed_by,
                    l.method,
                    l.result,
                    l.failure_reason,
                    l.created_at,
                    u.name AS participant_name,
                    p.name AS performer_name
             FROM event_checkin_logs l
             LEFT JOIN registrations r ON r.id = l.registration_id
             LEFT JOIN users u ON u.id = r.user_id
             LEFT JOIN users p ON p.id = l.performed_by
             WHERE l.event_id = ?
             ORDER BY l.id DESC
             LIMIT ' . $limit,
            [$eventId],
        );
    }
}
