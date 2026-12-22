<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Laporan pengguna terhadap event atau penyelenggara.
 *
 * Status: pending -> reviewing -> resolved | dismissed.
 * Laporan tidak otomatis membuktikan pelanggaran; admin yang meninjau,
 * mencatat tindakan, dan menyelesaikan laporan.
 */
final class EventReport extends Model
{
    protected static string $table = 'event_reports';

    public const STATUSES = ['pending', 'reviewing', 'resolved', 'dismissed'];

    /**
     * @return array<string, mixed>|null
     */
    public static function findDetailed(int $id): ?array
    {
        return Database::selectOne(
            'SELECT rp.*,
                    reporter.name AS reporter_name,
                    reporter.email AS reporter_email,
                    reporter.avatar AS reporter_avatar,
                    reported.name AS reported_name,
                    reported.email AS reported_email,
                    reported.avatar AS reported_avatar,
                    reported.status AS reported_status,
                    e.title AS event_title,
                    e.slug AS event_slug,
                    e.event_status AS event_status,
                    e.user_id AS event_owner_id,
                    e.start_at AS event_start_at,
                    e.end_at AS event_end_at,
                    reviewer.name AS reviewer_name
             FROM event_reports rp
             INNER JOIN users reporter ON reporter.id = rp.reporter_id
             LEFT JOIN users reported ON reported.id = rp.reported_user_id
             LEFT JOIN events e ON e.id = rp.event_id
             LEFT JOIN users reviewer ON reviewer.id = rp.reviewed_by
             WHERE rp.id = ?
             LIMIT 1',
            [$id],
        );
    }

    /**
     * @param array{status?: string, report_type?: string, q?: string} $filters
     * @return array<int, array<string, mixed>>
     */
    public static function listForAdmin(array $filters = [], int $limit = 200): array
    {
        $limit = max(1, min(500, $limit));
        $conditions = ['1 = 1'];
        $params = [];

        $status = trim((string) ($filters['status'] ?? ''));

        if (in_array($status, self::STATUSES, true)) {
            $conditions[] = 'rp.status = ?';
            $params[] = $status;
        }

        $type = trim((string) ($filters['report_type'] ?? ''));

        if ($type !== '') {
            $conditions[] = 'rp.report_type = ?';
            $params[] = $type;
        }

        $q = trim((string) ($filters['q'] ?? ''));

        if ($q !== '') {
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
            $conditions[] = "(rp.description LIKE ? ESCAPE '!'
                OR rp.report_type LIKE ? ESCAPE '!'
                OR reporter.name LIKE ? ESCAPE '!'
                OR reported.name LIKE ? ESCAPE '!'
                OR e.title LIKE ? ESCAPE '!')";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        return Database::select(
            'SELECT rp.*,
                    reporter.name AS reporter_name,
                    reported.name AS reported_name,
                    e.title AS event_title,
                    e.slug AS event_slug,
                    reviewer.name AS reviewer_name
             FROM event_reports rp
             INNER JOIN users reporter ON reporter.id = rp.reporter_id
             LEFT JOIN users reported ON reported.id = rp.reported_user_id
             LEFT JOIN events e ON e.id = rp.event_id
             LEFT JOIN users reviewer ON reviewer.id = rp.reviewed_by
             WHERE ' . implode(' AND ', $conditions) . "
             ORDER BY FIELD(rp.status, 'pending', 'reviewing', 'resolved', 'dismissed'), rp.created_at DESC, rp.id DESC
             LIMIT " . $limit,
            $params,
        );
    }

    /**
     * @return array{pending: int, reviewing: int, resolved: int, dismissed: int, total: int}
     */
    public static function statusCounts(): array
    {
        $rows = Database::select('SELECT status, COUNT(*) AS total FROM event_reports GROUP BY status');
        $counts = ['pending' => 0, 'reviewing' => 0, 'resolved' => 0, 'dismissed' => 0, 'total' => 0];

        foreach ($rows as $row) {
            $key = (string) ($row['status'] ?? '');

            if (array_key_exists($key, $counts)) {
                $counts[$key] = (int) ($row['total'] ?? 0);
                $counts['total'] += (int) ($row['total'] ?? 0);
            }
        }

        return $counts;
    }

    public static function openCount(): int
    {
        $row = Database::selectOne(
            "SELECT COUNT(*) AS total FROM event_reports WHERE status IN ('pending', 'reviewing')",
        );

        return (int) ($row['total'] ?? 0);
    }

    /**
     * Laporan yang pernah dikirim pengguna.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function forReporter(int $userId, int $limit = 50): array
    {
        $limit = max(1, min(100, $limit));

        return Database::select(
            'SELECT rp.*,
                    e.title AS event_title,
                    e.slug AS event_slug,
                    reported.name AS reported_name
             FROM event_reports rp
             LEFT JOIN events e ON e.id = rp.event_id
             LEFT JOIN users reported ON reported.id = rp.reported_user_id
             WHERE rp.reporter_id = ?
             ORDER BY rp.created_at DESC, rp.id DESC
             LIMIT ' . $limit,
            [$userId],
        );
    }

    public static function countOpenForReporter(int $userId): int
    {
        $row = Database::selectOne(
            "SELECT COUNT(*) AS total FROM event_reports
             WHERE reporter_id = ? AND status IN ('pending', 'reviewing')",
            [$userId],
        );

        return (int) ($row['total'] ?? 0);
    }

    public static function hasOpenForEvent(int $reporterId, int $eventId): bool
    {
        $row = Database::selectOne(
            "SELECT id FROM event_reports
             WHERE reporter_id = ? AND event_id = ? AND reported_user_id IS NULL
               AND status IN ('pending', 'reviewing')
             LIMIT 1",
            [$reporterId, $eventId],
        );

        return $row !== null;
    }

    public static function hasOpenForOrganizer(int $reporterId, int $reportedUserId): bool
    {
        $row = Database::selectOne(
            "SELECT id FROM event_reports
             WHERE reporter_id = ? AND reported_user_id = ?
               AND status IN ('pending', 'reviewing')
             LIMIT 1",
            [$reporterId, $reportedUserId],
        );

        return $row !== null;
    }
}
