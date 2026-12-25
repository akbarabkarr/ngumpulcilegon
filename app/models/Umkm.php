<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Profil UMKM Kota Cilegon (UMKM Discovery).
 *
 * Data publik hanya berasal dari tabel umkm_profiles yang aktif.
 */
final class Umkm extends Model
{
    protected static string $table = 'umkm_profiles';

    private const LIST_COLUMNS = "u.*,
        uc.name AS category_name,
        uc.slug AS category_slug,
        uc.icon AS category_icon,
        d.name AS district_name,
        d.slug AS district_slug,
        v.name AS village_name,
        v.slug AS village_slug";

    private const LIST_JOINS = "FROM umkm_profiles u
        INNER JOIN districts d ON d.id = u.district_id
        LEFT JOIN villages v ON v.id = u.village_id
        LEFT JOIN umkm_categories uc ON uc.id = u.category_id";

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function listForAdmin(string $search = '', string $status = '', ?int $categoryId = null, string $verification = '', int $limit = 300): array
    {
        $limit = max(1, min(500, $limit));
        $conditions = [];
        $params = [];
        $search = trim($search);

        if ($search !== '') {
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search) . '%';
            $conditions[] = "(u.name LIKE ? ESCAPE '!' OR u.address LIKE ? ESCAPE '!' OR u.description LIKE ? ESCAPE '!' OR uc.name LIKE ? ESCAPE '!' OR d.name LIKE ? ESCAPE '!')";
            for ($i = 0; $i < 5; $i++) {
                $params[] = $like;
            }
        }

        if (in_array($status, ['active', 'inactive'], true)) {
            $conditions[] = 'u.status = ?';
            $params[] = $status;
        }

        if ($categoryId !== null && $categoryId > 0) {
            $conditions[] = 'u.category_id = ?';
            $params[] = $categoryId;
        }

        if ($verification === 'verified') {
            $conditions[] = "u.verification_status = 'approved'";
        } elseif ($verification === 'unverified') {
            $conditions[] = "u.verification_status <> 'approved'";
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        return Database::select(
            'SELECT ' . self::LIST_COLUMNS . ' ' . self::LIST_JOINS . $where . '
             ORDER BY u.created_at DESC, u.id DESC
             LIMIT ' . $limit,
            $params,
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findDetailed(int $id): ?array
    {
        return Database::selectOne(
            'SELECT ' . self::LIST_COLUMNS . ' ' . self::LIST_JOINS . '
             WHERE u.id = ?
             LIMIT 1',
            [$id],
        );
    }

    /**
     * @param array{q?: string, category?: string, district?: string, verification?: string} $filters
     * @param array<int, mixed> $params
     */
    private static function publicWhere(array $filters, array &$params): string
    {
        $conditions = ["u.status = 'active'", "u.verification_status = 'approved'"];
        $q = trim((string) ($filters['q'] ?? ''));

        if ($q !== '') {
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
            $conditions[] = "(u.name LIKE ? ESCAPE '!' OR u.description LIKE ? ESCAPE '!'
                OR u.address LIKE ? ESCAPE '!' OR uc.name LIKE ? ESCAPE '!'
                OR d.name LIKE ? ESCAPE '!' OR v.name LIKE ? ESCAPE '!')";
            for ($i = 0; $i < 6; $i++) {
                $params[] = $like;
            }
        }

        $category = trim((string) ($filters['category'] ?? ''));

        if ($category !== '') {
            $conditions[] = 'uc.slug = ?';
            $params[] = $category;
        }

        $district = trim((string) ($filters['district'] ?? ''));

        if ($district !== '') {
            $conditions[] = 'd.slug = ?';
            $params[] = $district;
        }

        $verification = trim((string) ($filters['verification'] ?? ''));

        if ($verification === 'verified') {
            $conditions[] = "u.verification_status = 'approved'";
        } elseif ($verification === 'unverified') {
            $conditions[] = "u.verification_status <> 'approved'";
        }

        return implode(' AND ', $conditions);
    }

    /**
     * @param array{q?: string, category?: string, district?: string, verification?: string} $filters
     */
    public static function countPublic(array $filters): int
    {
        $params = [];
        $where = self::publicWhere($filters, $params);
        $row = Database::selectOne(
            'SELECT COUNT(*) AS total ' . self::LIST_JOINS . ' WHERE ' . $where,
            $params,
        );

        return (int) ($row['total'] ?? 0);
    }

    /**
     * @param array{q?: string, category?: string, district?: string, verification?: string} $filters
     * @return array<int, array<string, mixed>>
     */
    public static function publicList(array $filters, string $sort = 'newest', int $limit = 200, int $offset = 0): array
    {
        $limit = max(1, min(500, $limit));
        $offset = max(0, $offset);
        $params = [];
        $where = self::publicWhere($filters, $params);
        $orderBy = $sort === 'name'
            ? 'u.name ASC, u.id ASC'
            : 'u.created_at DESC, u.id DESC';

        return Database::select(
            'SELECT ' . self::LIST_COLUMNS . ' ' . self::LIST_JOINS . '
             WHERE ' . $where . '
             ORDER BY ' . $orderBy . '
             LIMIT ' . $limit . ' OFFSET ' . $offset,
            $params,
        );
    }

    /**
     * UMKM pilihan (ditandai unggulan admin).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function featured(int $limit = 6): array
    {
        $limit = max(1, min(24, $limit));

        return Database::select(
            'SELECT ' . self::LIST_COLUMNS . ' ' . self::LIST_JOINS . "
             WHERE u.status = 'active' AND u.verification_status = 'approved' AND u.is_featured = 1
             ORDER BY u.updated_at DESC, u.id DESC
             LIMIT " . $limit,
        );
    }

    /**
     * UMKM terbaru.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function newest(int $limit = 6): array
    {
        $limit = max(1, min(24, $limit));

        return Database::select(
            'SELECT ' . self::LIST_COLUMNS . ' ' . self::LIST_JOINS . "
             WHERE u.status = 'active' AND u.verification_status = 'approved'
             ORDER BY u.created_at DESC, u.id DESC
             LIMIT " . $limit,
        );
    }

    /**
     * UMKM terverifikasi admin.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function verified(int $limit = 6): array
    {
        $limit = max(1, min(24, $limit));

        return Database::select(
            'SELECT ' . self::LIST_COLUMNS . ' ' . self::LIST_JOINS . "
             WHERE u.status = 'active' AND u.verification_status = 'approved'
             ORDER BY u.verified_at DESC, u.created_at DESC, u.id DESC
             LIMIT " . $limit,
        );
    }

    /**
     * UMKM aktif yang memiliki koordinat untuk peta.
     *
     * @param array{q?: string, category?: string, district?: string, verification?: string} $filters
     * @return array<int, array<string, mixed>>
     */
    public static function activeForMap(array $filters = [], int $limit = 500): array
    {
        $params = [];
        $where = self::publicWhere($filters, $params) . ' AND u.latitude IS NOT NULL AND u.longitude IS NOT NULL';

        return Database::select(
            'SELECT ' . self::LIST_COLUMNS . ' ' . self::LIST_JOINS . '
             WHERE ' . $where . '
             ORDER BY u.is_featured DESC, u.name ASC
             LIMIT ' . max(1, min(500, $limit)),
            $params,
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findActiveBySlug(string $slug): ?array
    {
        return Database::selectOne(
            'SELECT ' . self::LIST_COLUMNS . ' ' . self::LIST_JOINS . "
             WHERE u.slug = ? AND u.status = 'active' AND u.verification_status = 'approved'
             LIMIT 1",
            [$slug],
        );
    }

    /**
     * Semua profil UMKM milik satu akun pengguna (UMKM Saya).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function ownedByUserId(int $userId): array
    {
        if ($userId < 1) {
            return [];
        }

        return Database::select(
            'SELECT ' . self::LIST_COLUMNS . ' ' . self::LIST_JOINS . '
             WHERE u.user_id = ?
             ORDER BY u.created_at DESC, u.id DESC',
            [$userId],
        );
    }

    /**
     * Profil UMKM milik akun pengguna (pemilik produk).
     *
     * @return array<string, mixed>|null
     */
    public static function findByOwnerUserId(int $userId): ?array
    {
        if ($userId < 1) {
            return null;
        }

        return Database::selectOne(
            'SELECT * FROM umkm_profiles WHERE user_id = ? ORDER BY id ASC LIMIT 1',
            [$userId],
        );
    }

    public static function slugExists(string $slug, int $ignoreId = 0): bool
    {
        return Database::selectOne(
            'SELECT id FROM umkm_profiles WHERE slug = ? AND id <> ? LIMIT 1',
            [$slug, $ignoreId],
        ) !== null;
    }
}
