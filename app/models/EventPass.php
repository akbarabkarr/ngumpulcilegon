<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Event Pass peserta event.
 *
 * Token asli hanya disimpan dalam bentuk hash SHA-256 untuk verifikasi
 * dan salinan terenkripsi agar QR dapat ditampilkan kembali kepada pemilik.
 */
final class EventPass extends Model
{
    protected static string $table = 'event_passes';

    /**
     * @return array<string, mixed>|null
     */
    public static function findByRegistration(int $registrationId): ?array
    {
        return Database::selectOne(
            'SELECT id, registration_id, token_hash, token_encrypted, issued_at, revoked_at
             FROM event_passes
             WHERE registration_id = ?
             LIMIT 1',
            [$registrationId],
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function activeRowsForEvent(int $eventId, bool $lock = false): array
    {
        $sql = 'SELECT id, registration_id, token_hash, token_encrypted, issued_at, revoked_at
                FROM event_passes
                WHERE registration_id IN (
                    SELECT id FROM registrations WHERE event_id = ? AND status IN (\'registered\', \'checked_in\')
                )
                  AND revoked_at IS NULL';

        if ($lock) {
            $sql .= ' FOR UPDATE';
        }

        return Database::select($sql, [$eventId]);
    }
}
