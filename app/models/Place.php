<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Tempat terdaftar Cilegon Places.
 *
 * Tabel `places` dipakai bersama dengan modul event (events.place_id),
 * sehingga data lama tetap berfungsi.
 */
final class Place extends Model
{
    protected static string $table = 'places';

    private const LIST_COLUMNS = "p.*,
        pc.name AS category_name,
        pc.slug AS category_slug,
        pc.icon AS category_icon,
        d.name AS district_name,
        d.slug AS district_slug,
        v.name AS village_name,
        v.slug AS village_slug";

    private const LIST_JOINS = "FROM places p
        INNER JOIN districts d ON d.id = p.district_id
        LEFT JOIN villages v ON v.id = p.village_id
        LEFT JOIN place_categories pc ON pc.id = p.category_id";

    /**
     * Daftar tempat untuk admin.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listWithDistrict(?string $search = null, ?string $status = null, int $limit = 200, ?int $categoryId = null): array
    {
        $limit = max(1, min(500, $limit));
        $conditions = [];
        $params = [];

        $search = trim((string) $search);

        if ($search !== '') {
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search) . '%';
            $conditions[] = "(p.name LIKE ? ESCAPE '!' OR p.address LIKE ? ESCAPE '!' OR d.name LIKE ? ESCAPE '!' OR v.name LIKE ? ESCAPE '!' OR pc.name LIKE ? ESCAPE '!')";
            for ($i = 0; $i < 5; $i++) {
                $params[] = $like;
            }
        }

        if ($status === 'active' || $status === 'inactive') {
            $conditions[] = 'p.status = ?';
            $params[] = $status;
        }

        if ($categoryId !== null && $categoryId > 0) {
            $conditions[] = 'p.category_id = ?';
            $params[] = $categoryId;
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        return Database::select(
            'SELECT ' . self::LIST_COLUMNS . ' ' . self::LIST_JOINS . $where . '
             ORDER BY p.name ASC
             LIMIT ' . $limit,
            $params,
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findWithDistrict(int $id): ?array
    {
        return Database::selectOne(
            'SELECT ' . self::LIST_COLUMNS . ' ' . self::LIST_JOINS . '
             WHERE p.id = ?
             LIMIT 1',
            [$id],
        );
    }

    /**
     * Jumlah tempat aktif sesuai filter direktori/pencarian.
     *
     * @param array{q?: string, category?: string, district?: string} $filters
     */
    public static function countPublic(array $filters): int
    {
        $conditions = ["p.status = 'active'"];
        $params = [];
        $q = trim((string) ($filters['q'] ?? ''));

        if ($q !== '') {
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
            $conditions[] = "(p.name LIKE ? ESCAPE '!' OR p.address LIKE ? ESCAPE '!' OR p.description LIKE ? ESCAPE '!'
                OR p.facilities LIKE ? ESCAPE '!' OR pc.name LIKE ? ESCAPE '!' OR d.name LIKE ? ESCAPE '!' OR v.name LIKE ? ESCAPE '!')";
            for ($i = 0; $i < 7; $i++) {
                $params[] = $like;
            }
        }

        $category = trim((string) ($filters['category'] ?? ''));

        if ($category !== '') {
            $conditions[] = 'pc.slug = ?';
            $params[] = $category;
        }

        $district = trim((string) ($filters['district'] ?? ''));

        if ($district !== '') {
            $conditions[] = 'd.slug = ?';
            $params[] = $district;
        }

        $row = Database::selectOne(
            'SELECT COUNT(*) AS total
             FROM places p
             LEFT JOIN place_categories pc ON pc.id = p.category_id
             INNER JOIN districts d ON d.id = p.district_id
             LEFT JOIN villages v ON v.id = p.village_id
             WHERE ' . implode(' AND ', $conditions),
            $params,
        );

        return (int) ($row['total'] ?? 0);
    }

    /**
     * Daftar tempat aktif untuk direktori publik.
     *
     * @param array{q: string, category: string, district: string} $filters
     * @return array<int, array<string, mixed>>
     */
    public static function publicList(array $filters, int $limit = 200): array
    {
        $limit = max(1, min(500, $limit));
        $conditions = ["p.status = 'active'"];
        $params = [];

        $q = trim((string) ($filters['q'] ?? ''));

        if ($q !== '') {
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
            $conditions[] = "(p.name LIKE ? ESCAPE '!' OR p.address LIKE ? ESCAPE '!' OR p.description LIKE ? ESCAPE '!'
                OR p.facilities LIKE ? ESCAPE '!' OR pc.name LIKE ? ESCAPE '!' OR d.name LIKE ? ESCAPE '!' OR v.name LIKE ? ESCAPE '!')";
            for ($i = 0; $i < 7; $i++) {
                $params[] = $like;
            }
        }

        $category = trim((string) ($filters['category'] ?? ''));

        if ($category !== '') {
            $conditions[] = 'pc.slug = ?';
            $params[] = $category;
        }

        $district = trim((string) ($filters['district'] ?? ''));

        if ($district !== '') {
            $conditions[] = 'd.slug = ?';
            $params[] = $district;
        }

        return Database::select(
            'SELECT ' . self::LIST_COLUMNS . ' ' . self::LIST_JOINS . '
             WHERE ' . implode(' AND ', $conditions) . '
             ORDER BY p.is_featured DESC, p.is_verified DESC, p.name ASC
             LIMIT ' . $limit,
            $params,
        );
    }

    /**
     * Tempat rekomendasi (diutamakan unggulan dan terverifikasi).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function recommended(int $limit = 6): array
    {
        $limit = max(1, min(24, $limit));

        return Database::select(
            'SELECT ' . self::LIST_COLUMNS . ' ' . self::LIST_JOINS . "
             WHERE p.status = 'active'
             ORDER BY p.is_featured DESC, p.is_verified DESC, p.updated_at DESC, p.id DESC
             LIMIT " . $limit,
        );
    }

    /**
     * Semua tempat aktif untuk marker peta.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function activeForMap(): array
    {
        return Database::select(
            'SELECT ' . self::LIST_COLUMNS . ' ' . self::LIST_JOINS . "
             WHERE p.status = 'active'
             ORDER BY p.is_featured DESC, p.name ASC
             LIMIT 500",
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findActiveBySlug(string $slug): ?array
    {
        return Database::selectOne(
            'SELECT ' . self::LIST_COLUMNS . ' ' . self::LIST_JOINS . "
             WHERE p.slug = ? AND p.status = 'active'
             LIMIT 1",
            [$slug],
        );
    }

    public static function slugExists(string $slug, int $ignoreId = 0): bool
    {
        $row = Database::selectOne(
            'SELECT id FROM places WHERE slug = ? AND id <> ? LIMIT 1',
            [$slug, $ignoreId],
        );

        return $row !== null;
    }

    /**
     * Event approved mendatang yang berlangsung di tempat tertentu.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function upcomingEventsAtPlace(int $placeId, int $limit = 50): array
    {
        $limit = max(1, min(100, $limit));

        return Database::select(
            "SELECT e.id, e.title, e.slug, e.description, e.poster, e.location_name, e.address,
                    e.latitude, e.longitude, e.start_at, e.end_at, e.price_type, e.price, e.quota,
                    e.registration_status, e.event_status, e.registration_deadline,
                    c.id AS category_id, c.name AS category_name, c.slug AS category_slug, c.icon AS category_icon,
                    d.id AS district_id, d.name AS district_name, d.slug AS district_slug,
                    e.village_id, v.name AS village_name, v.slug AS village_slug,
                    u.name AS organizer_name,
                    (SELECT op.id FROM organizer_profiles op WHERE op.user_id = u.id LIMIT 1) AS organizer_profile_id,
                    (SELECT op.verification_status FROM organizer_profiles op WHERE op.user_id = u.id LIMIT 1) AS organizer_verification_status,
                    (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status IN ('registered', 'checked_in')) AS participants_count
             FROM events e
             INNER JOIN categories c ON c.id = e.category_id
             INNER JOIN districts d ON d.id = e.district_id
             LEFT JOIN villages v ON v.id = e.village_id
             INNER JOIN users u ON u.id = e.user_id
             WHERE e.place_id = ?
               AND e.event_status = 'approved'
               AND e.deleted_at IS NULL
               AND e.end_at >= UTC_TIMESTAMP()
             ORDER BY e.start_at ASC, e.id ASC
             LIMIT " . $limit,
            [$placeId],
        );
    }

    /**
     * Event mendatang per tempat untuk data peta (satu query).
     *
     * @param array<int, int> $placeIds
     * @return array<int, array<int, array<string, mixed>>> place_id => daftar event ringkas
     */
    public static function upcomingEventsByPlaceIds(array $placeIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $placeIds), static fn (int $id): bool => $id > 0)));

        if ($ids === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($ids), '?'));

        $rows = Database::select(
            "SELECT e.place_id, e.title, e.slug, e.start_at
             FROM events e
             WHERE e.place_id IN (" . $placeholders . ")
               AND e.event_status = 'approved'
               AND e.deleted_at IS NULL
               AND e.end_at >= UTC_TIMESTAMP()
             ORDER BY e.start_at ASC",
            $ids,
        );

        $grouped = [];

        foreach ($rows as $row) {
            $placeId = (int) $row['place_id'];
            $grouped[$placeId][] = [
                'title' => (string) $row['title'],
                'slug' => (string) $row['slug'],
                'detail_url' => url('/event/' . rawurlencode((string) $row['slug'])),
                'date_label' => tanggal_indonesia((string) $row['start_at'], false),
            ];
        }

        return $grouped;
    }
}
