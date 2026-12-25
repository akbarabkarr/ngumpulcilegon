<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Komunitas warga Kota Cilegon.
 */
final class Community extends Model
{
    protected static string $table = 'communities';

    private const LIST_COLUMNS = "c.*,
        cc.name AS category_name,
        cc.slug AS category_slug,
        cc.icon AS category_icon,
        d.name AS district_name,
        d.slug AS district_slug,
        u.name AS manager_name,
        (SELECT COUNT(*)
         FROM community_members cm
         WHERE cm.community_id = c.id AND cm.status = 'approved') AS members_count,
        (SELECT COUNT(*)
         FROM events e
         WHERE e.community_id = c.id
           AND e.deleted_at IS NULL
           AND e.event_status IN ('approved', 'completed')) AS events_count";

    /**
     * @param array{q?: string, category?: string, district?: string, verification?: string} $filters
     * @return array<int, array<string, mixed>>
     */
    public static function searchActive(array $filters, int $limit = 9, int $offset = 0): array
    {
        $params = [];
        $where = self::filterWhere($filters, $params);
        $limit = max(1, min(60, $limit));
        $offset = max(0, $offset);

        return Database::select(
            'SELECT ' . self::LIST_COLUMNS . ',
                    (SELECT COUNT(*)
                     FROM community_announcements ca
                     WHERE ca.community_id = c.id) AS announcements_count
             FROM communities c
             INNER JOIN community_categories cc ON cc.id = c.category_id
             INNER JOIN districts d ON d.id = c.district_id
             INNER JOIN users u ON u.id = c.manager_id
             WHERE ' . $where . '
             ORDER BY c.is_featured DESC,
                      (SELECT COUNT(*) FROM community_members cm2 WHERE cm2.community_id = c.id AND cm2.status = \'approved\') DESC,
                      c.created_at DESC, c.id DESC
             LIMIT ' . $limit . ' OFFSET ' . $offset,
            $params,
        );
    }

    /**
     * @param array{q?: string, category?: string, district?: string, verification?: string} $filters
     */
    public static function countActive(array $filters): int
    {
        $params = [];
        $where = self::filterWhere($filters, $params);
        $row = Database::selectOne(
            'SELECT COUNT(*) AS total
             FROM communities c
             INNER JOIN community_categories cc ON cc.id = c.category_id
             INNER JOIN districts d ON d.id = c.district_id
             INNER JOIN users u ON u.id = c.manager_id
             WHERE ' . $where,
            $params,
        );

        return (int) ($row['total'] ?? 0);
    }

    /**
     * Komunitas unggulan untuk bagian atas direktori.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function featured(int $limit = 3): array
    {
        $limit = max(1, min(12, $limit));

        return Database::select(
            'SELECT ' . self::LIST_COLUMNS . '
             FROM communities c
             INNER JOIN community_categories cc ON cc.id = c.category_id
             INNER JOIN districts d ON d.id = c.district_id
             INNER JOIN users u ON u.id = c.manager_id
             WHERE c.status = \'active\'
             ORDER BY c.is_featured DESC,
                      (SELECT COUNT(*) FROM community_members cm2 WHERE cm2.community_id = c.id AND cm2.status = \'approved\') DESC,
                      (c.verification_status = \'approved\') DESC,
                      c.created_at DESC, c.id DESC
             LIMIT ' . $limit,
        );
    }

    /**
     * @param array{q?: string, category?: string, district?: string, verification?: string} $filters
     * @param array<int, mixed> $params
     */
    private static function filterWhere(array $filters, array &$params): string
    {
        $conditions = ["c.status = 'active'"];

        $q = trim((string) ($filters['q'] ?? ''));

        if ($q !== '') {
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
            $conditions[] = "(c.name LIKE ? ESCAPE '!'
                OR c.short_description LIKE ? ESCAPE '!'
                OR c.description LIKE ? ESCAPE '!'
                OR c.activity_location LIKE ? ESCAPE '!'
                OR cc.name LIKE ? ESCAPE '!'
                OR d.name LIKE ? ESCAPE '!')";

            for ($i = 0; $i < 6; $i++) {
                $params[] = $like;
            }
        }

        $category = trim((string) ($filters['category'] ?? ''));

        if ($category !== '') {
            $conditions[] = 'cc.slug = ?';
            $params[] = $category;
        }

        $district = trim((string) ($filters['district'] ?? ''));

        if ($district !== '') {
            $conditions[] = 'd.slug = ?';
            $params[] = $district;
        }

        $verification = trim((string) ($filters['verification'] ?? ''));

        if ($verification === 'verified') {
            $conditions[] = "c.verification_status = 'approved'";
        } elseif ($verification === 'unverified') {
            $conditions[] = "c.verification_status <> 'approved'";
        }

        return implode(' AND ', $conditions);
    }

    /**
     * @return array{total: int, verified: int, members: int, events: int}
     */
    public static function directoryStats(): array
    {
        $row = Database::selectOne(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(verification_status = 'approved'), 0) AS verified
             FROM communities
             WHERE status = 'active'",
        );

        $members = Database::selectOne(
            "SELECT COUNT(*) AS total
             FROM community_members cm
             INNER JOIN communities c ON c.id = cm.community_id
             WHERE cm.status = 'approved' AND c.status = 'active'",
        );

        $events = Database::selectOne(
            "SELECT COUNT(*) AS total
             FROM events e
             INNER JOIN communities c ON c.id = e.community_id
             WHERE e.deleted_at IS NULL
               AND e.event_status IN ('approved', 'completed')
               AND c.status = 'active'",
        );

        return [
            'total' => (int) ($row['total'] ?? 0),
            'verified' => (int) ($row['verified'] ?? 0),
            'members' => (int) ($members['total'] ?? 0),
            'events' => (int) ($events['total'] ?? 0),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findBySlugDetailed(string $slug): ?array
    {
        return Database::selectOne(
            'SELECT ' . self::LIST_COLUMNS . ',
                    u.email AS manager_email
             FROM communities c
             INNER JOIN community_categories cc ON cc.id = c.category_id
             INNER JOIN districts d ON d.id = c.district_id
             INNER JOIN users u ON u.id = c.manager_id
             WHERE c.slug = ?
             LIMIT 1',
            [$slug],
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findDetailedById(int $id): ?array
    {
        return Database::selectOne(
            'SELECT ' . self::LIST_COLUMNS . ',
                    u.email AS manager_email
             FROM communities c
             INNER JOIN community_categories cc ON cc.id = c.category_id
             INNER JOIN districts d ON d.id = c.district_id
             INNER JOIN users u ON u.id = c.manager_id
             WHERE c.id = ?
             LIMIT 1',
            [$id],
        );
    }

    /**
     * Komunitas yang dikelola pengguna (pengelola utama atau anggota dengan peran manager).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function managedBy(int $userId): array
    {
        return Database::select(
            'SELECT ' . self::LIST_COLUMNS . '
             FROM communities c
             INNER JOIN community_categories cc ON cc.id = c.category_id
             INNER JOIN districts d ON d.id = c.district_id
             INNER JOIN users u ON u.id = c.manager_id
             WHERE c.manager_id = ?
                OR EXISTS (
                    SELECT 1 FROM community_members cmx
                    WHERE cmx.community_id = c.id
                      AND cmx.user_id = ?
                      AND cmx.role = \'manager\'
                      AND cmx.status = \'approved\'
                )
             ORDER BY c.created_at DESC, c.id DESC',
            [$userId, $userId],
        );
    }

    /**
     * Event komunitas (memakai tabel events yang sama dengan event platform).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function eventsForCommunity(int $communityId, int $limit = 18): array
    {
        $limit = max(1, min(60, $limit));

        return Database::select(
            "SELECT e.id, e.user_id, e.title, e.slug, e.description, e.poster,
                    e.location_name, e.address, e.latitude, e.longitude,
                    e.start_at, e.end_at, e.price_type, e.price, e.quota,
                    e.registration_status, e.event_status, e.registration_deadline,
                    e.created_at,
                    c.id AS category_id, c.name AS category_name, c.slug AS category_slug, c.icon AS category_icon,
                    d.id AS district_id, d.name AS district_name, d.slug AS district_slug,
                    e.village_id, v.name AS village_name, v.slug AS village_slug,
                    u.name AS organizer_name,
                    (SELECT op.id FROM organizer_profiles op WHERE op.user_id = u.id LIMIT 1) AS organizer_profile_id,
                    (SELECT op.verification_status FROM organizer_profiles op WHERE op.user_id = u.id LIMIT 1) AS organizer_verification_status,
                    (SELECT COUNT(*)
                     FROM registrations r
                     WHERE r.event_id = e.id
                       AND r.status IN ('registered', 'checked_in')) AS participants_count
             FROM events e
             INNER JOIN categories c ON c.id = e.category_id
             INNER JOIN districts d ON d.id = e.district_id
             LEFT JOIN villages v ON v.id = e.village_id
             INNER JOIN users u ON u.id = e.user_id
             WHERE e.community_id = ?
               AND e.deleted_at IS NULL
               AND e.event_status IN ('approved', 'completed')
             ORDER BY CASE WHEN e.event_status = 'approved' AND e.end_at >= UTC_TIMESTAMP() THEN 0 ELSE 1 END,
                      CASE WHEN e.end_at >= UTC_TIMESTAMP() THEN e.start_at END ASC,
                      e.start_at DESC, e.id DESC
             LIMIT " . $limit,
            [$communityId],
        );
    }

    /**
     * Daftar komunitas untuk admin.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listForAdmin(string $search = '', string $status = '', int $limit = 200): array
    {
        $limit = max(1, min(500, $limit));
        $conditions = ['1 = 1'];
        $params = [];
        $search = trim($search);

        if ($search !== '') {
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search) . '%';
            $conditions[] = "(c.name LIKE ? ESCAPE '!' OR c.slug LIKE ? ESCAPE '!' OR u.name LIKE ? ESCAPE '!' OR d.name LIKE ? ESCAPE '!')";
            array_push($params, $like, $like, $like, $like);
        }

        if (in_array($status, ['active', 'inactive'], true)) {
            $conditions[] = 'c.status = ?';
            $params[] = $status;
        }

        return Database::select(
            'SELECT ' . self::LIST_COLUMNS . ',
                    (SELECT COUNT(*) FROM community_members cmp WHERE cmp.community_id = c.id AND cmp.status = \'pending\') AS pending_members_count,
                    (SELECT COUNT(*) FROM community_announcements ca WHERE ca.community_id = c.id) AS announcements_count
             FROM communities c
             INNER JOIN community_categories cc ON cc.id = c.category_id
             INNER JOIN districts d ON d.id = c.district_id
             INNER JOIN users u ON u.id = c.manager_id
             WHERE ' . implode(' AND ', $conditions) . '
             ORDER BY c.created_at DESC, c.id DESC
             LIMIT ' . $limit,
            $params,
        );
    }

    public static function slugExists(string $slug, int $ignoreId = 0): bool
    {
        return Database::selectOne(
            'SELECT id FROM communities WHERE slug = ? AND id <> ? LIMIT 1',
            [$slug, $ignoreId],
        ) !== null;
    }

    public static function isManager(int $communityId, int $userId): bool
    {
        $row = Database::selectOne(
            'SELECT id FROM communities
             WHERE id = ? AND (manager_id = ? OR EXISTS (
                 SELECT 1 FROM community_members cm
                 WHERE cm.community_id = communities.id
                   AND cm.user_id = ?
                   AND cm.role = \'manager\'
                   AND cm.status = \'approved\'
             ))
             LIMIT 1',
            [$communityId, $userId, $userId],
        );

        return $row !== null;
    }

    public static function setVerificationStatus(int $communityId, string $status, ?string $verifiedAt = null): void
    {
        $data = ['verification_status' => $status];

        if ($status === 'approved') {
            $data['verified_at'] = $verifiedAt ?? gmdate('Y-m-d H:i:s');
        } elseif ($status === 'unverified') {
            $data['verified_at'] = null;
        }

        self::update($communityId, $data);
    }
}
