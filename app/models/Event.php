<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Event warga Kota Cilegon.
 *
 * Query penemuan hanya mengambil event yang lolos moderasi otomatis,
 * belum dihapus, dan belum berakhir.
 */
final class Event extends Model
{
    protected static string $table = 'events';

    private const DETAIL_COLUMNS = "e.*,
        c.name AS category_name,
        c.slug AS category_slug,
        c.icon AS category_icon,
        d.name AS district_name,
        d.slug AS district_slug,
        e.village_id,
        v.name AS village_name,
        v.slug AS village_slug,
        u.name AS organizer_name,
        u.email AS organizer_email,
        u.avatar AS organizer_avatar,
        a.name AS approver_name,
        (SELECT op.id FROM organizer_profiles op WHERE op.user_id = u.id LIMIT 1) AS organizer_profile_id,
        (SELECT op.verification_status FROM organizer_profiles op WHERE op.user_id = u.id LIMIT 1) AS organizer_verification_status,
        (SELECT COUNT(*)
         FROM registrations r
         WHERE r.event_id = e.id
           AND r.status IN ('registered', 'checked_in')) AS participants_count";

    private const OWNER_COLUMNS = "e.id,
        e.user_id,
        e.title,
        e.slug,
        e.poster,
        e.event_status,
        e.registration_status,
        e.start_at,
        e.end_at,
        e.registration_deadline,
        e.location_name,
        e.district_id,
        e.village_id,
        e.quota,
        e.price_type,
        e.price,
        e.rejection_reason,
        e.revision_note,
        e.revision_requested_at,
        e.created_at,
        c.name AS category_name,
        c.icon AS category_icon,
        d.name AS district_name,
        d.slug AS district_slug,
        v.name AS village_name,
        v.slug AS village_slug,
        (SELECT COUNT(*)
         FROM registrations r
         WHERE r.event_id = e.id
           AND r.status IN ('registered', 'checked_in')) AS participants_count";

    private const DISCOVERY_COLUMNS = "e.id,
        e.user_id,
        e.title,
        e.slug,
        e.description,
        e.poster,
        e.location_name,
        e.address,
        e.latitude,
        e.longitude,
        e.start_at,
        e.end_at,
        e.price_type,
        e.price,
        e.quota,
        e.registration_status,
        e.event_status,
        e.registration_deadline,
        e.created_at,
        c.id AS category_id,
        c.name AS category_name,
        c.slug AS category_slug,
        c.icon AS category_icon,
        d.id AS district_id,
        d.name AS district_name,
        d.slug AS district_slug,
        e.village_id,
        v.name AS village_name,
        v.slug AS village_slug,
        u.name AS organizer_name,
        (SELECT op.id FROM organizer_profiles op WHERE op.user_id = u.id LIMIT 1) AS organizer_profile_id,
        (SELECT op.verification_status FROM organizer_profiles op WHERE op.user_id = u.id LIMIT 1) AS organizer_verification_status,
        (SELECT COUNT(*)
         FROM registrations r
         WHERE r.event_id = e.id
           AND r.status IN ('registered', 'checked_in')) AS participants_count";

    /**
     * @param array{q?: string, category?: string, district?: string, village?: string} $filters
     * @return array<int, array<string, mixed>>
     */
    public static function searchApproved(array $filters, string $sort = 'soonest', int $limit = 24, int $offset = 0): array
    {
        $params = [];
        $where = self::discoveryWhere($filters, $params);
        $orderBy = self::orderBy($sort);
        $limit = max(1, min(500, $limit));
        $offset = max(0, $offset);

        return Database::select(
            'SELECT ' . self::DISCOVERY_COLUMNS . '
             FROM events e
             INNER JOIN categories c ON c.id = e.category_id
             INNER JOIN districts d ON d.id = e.district_id
             LEFT JOIN villages v ON v.id = e.village_id
             INNER JOIN users u ON u.id = e.user_id
             WHERE ' . $where . '
             ORDER BY ' . $orderBy . '
             LIMIT ' . $limit . ' OFFSET ' . $offset,
            $params,
        );
    }

    /**
     * @param array{q?: string, category?: string, district?: string, village?: string} $filters
     */
    public static function countApproved(array $filters): int
    {
        $params = [];
        $where = self::discoveryWhere($filters, $params);

        $row = Database::selectOne(
            'SELECT COUNT(*) AS total
             FROM events e
             INNER JOIN categories c ON c.id = e.category_id
             INNER JOIN districts d ON d.id = e.district_id
             LEFT JOIN villages v ON v.id = e.village_id
             WHERE ' . $where,
            $params,
        );

        return (int) ($row['total'] ?? 0);
    }

    /**
     * @param array{q?: string, category?: string, district?: string, village?: string} $filters
     * @param array<int, mixed> $params
     */
    private static function discoveryWhere(array $filters, array &$params): string
    {
        $conditions = [
            "e.event_status = 'approved'",
            'e.deleted_at IS NULL',
            'e.end_at >= UTC_TIMESTAMP()',
        ];

        $q = trim((string) ($filters['q'] ?? ''));

        if ($q !== '') {
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
            $conditions[] = "(e.title LIKE ? ESCAPE '!'
                OR e.description LIKE ? ESCAPE '!'
                OR e.location_name LIKE ? ESCAPE '!'
                OR e.address LIKE ? ESCAPE '!'
                OR c.name LIKE ? ESCAPE '!'
                OR d.name LIKE ? ESCAPE '!'
                OR v.name LIKE ? ESCAPE '!')";

            for ($i = 0; $i < 7; $i++) {
                $params[] = $like;
            }
        }

        $category = trim((string) ($filters['category'] ?? ''));

        if ($category !== '') {
            $conditions[] = 'c.slug = ?';
            $params[] = $category;
        }

        $district = trim((string) ($filters['district'] ?? ''));

        if ($district !== '') {
            $conditions[] = 'd.slug = ?';
            $params[] = $district;
        }

        $village = trim((string) ($filters['village'] ?? ''));

        if ($village !== '') {
            $conditions[] = 'v.slug = ?';
            $params[] = $village;
        }

        return implode(' AND ', $conditions);
    }

    private static function orderBy(string $sort): string
    {
        return match ($sort) {
            'newest' => 'e.created_at DESC, e.id DESC',
            'title' => 'e.title ASC, e.start_at ASC',
            'popular' => "(SELECT COUNT(*) FROM registrations r
                           WHERE r.event_id = e.id
                             AND r.status IN ('registered', 'checked_in')) DESC, e.start_at ASC, e.id ASC",
            default => 'e.start_at ASC, e.id ASC',
        };
    }

    public static function slugExists(string $slug, int $ignoreId = 0): bool
    {
        $row = Database::selectOne(
            'SELECT id FROM events WHERE slug = ? AND id <> ? LIMIT 1',
            [$slug, $ignoreId],
        );

        return $row !== null;
    }

    /**
     * Event lengkap (join kategori, kecamatan, penyelenggara, peserta).
     *
     * @return array<string, mixed>|null
     */
    public static function findDetailed(int $id): ?array
    {
        return Database::selectOne(
            'SELECT ' . self::DETAIL_COLUMNS . '
             FROM events e
             INNER JOIN categories c ON c.id = e.category_id
             INNER JOIN districts d ON d.id = e.district_id
             LEFT JOIN villages v ON v.id = e.village_id
             INNER JOIN users u ON u.id = e.user_id
             LEFT JOIN users a ON a.id = e.approved_by
             WHERE e.id = ? AND e.deleted_at IS NULL
             LIMIT 1',
            [$id],
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findBySlugDetailed(string $slug): ?array
    {
        return Database::selectOne(
            'SELECT ' . self::DETAIL_COLUMNS . '
             FROM events e
             INNER JOIN categories c ON c.id = e.category_id
             INNER JOIN districts d ON d.id = e.district_id
             LEFT JOIN villages v ON v.id = e.village_id
             INNER JOIN users u ON u.id = e.user_id
             LEFT JOIN users a ON a.id = e.approved_by
             WHERE e.slug = ? AND e.deleted_at IS NULL
             LIMIT 1',
            [$slug],
        );
    }

    /**
     * Event mentah (non-deleted) berdasarkan slug, dipakai untuk pengecekan hak akses.
     *
     * @return array<string, mixed>|null
     */
    public static function findRawBySlug(string $slug): ?array
    {
        return Database::selectOne(
            'SELECT * FROM events WHERE slug = ? AND deleted_at IS NULL LIMIT 1',
            [$slug],
        );
    }

    public static function participantsCount(int $eventId): int
    {
        $row = Database::selectOne(
            "SELECT COUNT(*) AS total
             FROM registrations
             WHERE event_id = ? AND status IN ('registered', 'checked_in')",
            [$eventId],
        );

        return (int) ($row['total'] ?? 0);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function listByOwner(int $userId, int $limit = 100): array
    {
        $limit = max(1, min(200, $limit));

        return Database::select(
            'SELECT ' . self::OWNER_COLUMNS . '
             FROM events e
             INNER JOIN categories c ON c.id = e.category_id
             INNER JOIN districts d ON d.id = e.district_id
             LEFT JOIN villages v ON v.id = e.village_id
             WHERE e.user_id = ? AND e.deleted_at IS NULL
             ORDER BY e.created_at DESC, e.id DESC
             LIMIT ' . $limit,
            [$userId],
        );
    }

    /**
     * Event mendatang yang disimpan pengguna.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function searchSavedByUser(int $userId, int $limit = 100): array
    {
        $limit = max(1, min(500, $limit));

        return Database::select(
            'SELECT ' . self::DISCOVERY_COLUMNS . ',
                    s.created_at AS saved_at
             FROM saved_events s
             INNER JOIN events e ON e.id = s.event_id
             INNER JOIN categories c ON c.id = e.category_id
             INNER JOIN districts d ON d.id = e.district_id
             LEFT JOIN villages v ON v.id = e.village_id
             INNER JOIN users u ON u.id = e.user_id
             WHERE s.user_id = ?
               AND e.event_status = \'approved\'
               AND e.deleted_at IS NULL
               AND e.end_at >= UTC_TIMESTAMP()
             ORDER BY s.created_at DESC, s.id DESC
             LIMIT ' . $limit,
            [$userId],
        );
    }

    /**
     * Daftar event untuk moderasi admin.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listForAdmin(?string $status = null, string $search = '', int $limit = 100): array
    {
        $limit = max(1, min(200, $limit));
        $conditions = ['e.deleted_at IS NULL'];
        $params = [];

        if ($status !== null && in_array($status, ['draft', 'pending', 'approved', 'rejected', 'cancelled', 'completed'], true)) {
            $conditions[] = 'e.event_status = ?';
            $params[] = $status;
        }

        $search = trim($search);

        if ($search !== '') {
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search) . '%';
            $conditions[] = "(e.title LIKE ? ESCAPE '!' OR u.name LIKE ? ESCAPE '!')";
            $params[] = $like;
            $params[] = $like;
        }

        return Database::select(
            'SELECT e.*,
                    c.name AS category_name,
                    c.icon AS category_icon,
                    d.name AS district_name,
                    v.name AS village_name,
                    u.name AS organizer_name,
                    u.email AS organizer_email,
                    (SELECT COUNT(*)
                     FROM registrations r
                     WHERE r.event_id = e.id
                       AND r.status IN (\'registered\', \'checked_in\')) AS participants_count
             FROM events e
             INNER JOIN categories c ON c.id = e.category_id
             INNER JOIN districts d ON d.id = e.district_id
             LEFT JOIN villages v ON v.id = e.village_id
             INNER JOIN users u ON u.id = e.user_id
             WHERE ' . implode(' AND ', $conditions) . '
             ORDER BY FIELD(e.event_status, \'pending\', \'draft\', \'approved\', \'rejected\', \'cancelled\', \'completed\'), e.created_at DESC, e.id DESC
             LIMIT ' . $limit,
            $params,
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function listByStatus(string $status, int $limit = 50): array
    {
        $limit = max(1, min(200, $limit));

        return Database::select(
            'SELECT e.*, u.name AS organizer_name, c.name AS category_name
             FROM events e
             INNER JOIN users u ON u.id = e.user_id
             INNER JOIN categories c ON c.id = e.category_id
             WHERE e.event_status = ? AND e.deleted_at IS NULL
             ORDER BY e.created_at DESC, e.id DESC
             LIMIT ' . $limit,
            [$status],
        );
    }

    /**
     * @return array<string, int>
     */
    public static function statusCounts(): array
    {
        $rows = Database::select(
            'SELECT event_status, COUNT(*) AS total
             FROM events
             WHERE deleted_at IS NULL
             GROUP BY event_status',
        );

        $counts = [];

        foreach ($rows as $row) {
            $counts[(string) $row['event_status']] = (int) $row['total'];
        }

        return $counts;
    }
}
