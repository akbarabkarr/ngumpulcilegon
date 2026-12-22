<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Pelanggaran penyelenggara yang sudah dikonfirmasi admin.
 *
 * Tabel ini hanya diisi melalui tindakan admin; laporan pengguna tidak
 * otomatis tercatat sebagai pelanggaran.
 */
final class OrganizerViolation extends Model
{
    protected static string $table = 'organizer_violations';

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function forProfile(int $profileId, int $limit = 50): array
    {
        $limit = max(1, min(200, $limit));

        return Database::select(
            'SELECT v.*,
                    e.title AS event_title,
                    e.slug AS event_slug,
                    u.name AS confirmer_name
             FROM organizer_violations v
             LEFT JOIN events e ON e.id = v.event_id
             LEFT JOIN users u ON u.id = v.confirmed_by
             WHERE v.organizer_profile_id = ?
             ORDER BY v.created_at DESC, v.id DESC
             LIMIT ' . $limit,
            [$profileId],
        );
    }

    public static function countForProfile(int $profileId): int
    {
        $row = Database::selectOne(
            'SELECT COUNT(*) AS total FROM organizer_violations WHERE organizer_profile_id = ?',
            [$profileId],
        );

        return (int) ($row['total'] ?? 0);
    }

    public static function existsForReport(int $reportId, int $profileId, string $violationType): bool
    {
        $row = Database::selectOne(
            'SELECT id FROM organizer_violations
             WHERE report_id = ? AND organizer_profile_id = ? AND violation_type = ?
             LIMIT 1',
            [$reportId, $profileId, $violationType],
        );

        return $row !== null;
    }
}
