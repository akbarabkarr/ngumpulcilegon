<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Produk milik UMKM (Product Catalog).
 *
 * Setiap produk selalu terhubung ke satu profil UMKM melalui umkm_id.
 */
final class UmkmProduct extends Model
{
    protected static string $table = 'umkm_products';

    private const LIST_COLUMNS = "p.*,
        u.name AS umkm_name,
        u.slug AS umkm_slug,
        u.logo AS umkm_logo,
        u.contact AS umkm_contact,
        u.user_id AS umkm_user_id,
        u.status AS umkm_status,
        u.verification_status AS umkm_verification_status,
        u.category_id AS umkm_category_id,
        d.name AS district_name,
        d.slug AS district_slug,
        c.name AS category_name,
        c.slug AS category_slug,
        c.icon AS category_icon";

    private const LIST_JOINS = "FROM umkm_products p
        INNER JOIN umkm_profiles u ON u.id = p.umkm_id
        LEFT JOIN districts d ON d.id = u.district_id
        LEFT JOIN umkm_categories c ON c.id = p.category_id";

    /**
     * @return array<string, mixed>|null
     */
    public static function findDetailed(int $id): ?array
    {
        return Database::selectOne(
            'SELECT ' . self::LIST_COLUMNS . ' ' . self::LIST_JOINS . '
             WHERE p.id = ?
             LIMIT 1',
            [$id],
        );
    }

    /**
     * @param array{q?: string, category?: string, umkm?: string, district?: string, availability?: string} $filters
     * @param array<int, mixed> $params
     */
    private static function publicWhere(array $filters, array &$params): string
    {
        $conditions = ["u.status = 'active'", "u.verification_status = 'approved'"];
        $q = trim((string) ($filters['q'] ?? ''));

        if ($q !== '') {
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
            $conditions[] = "(p.name LIKE ? ESCAPE '!' OR p.description LIKE ? ESCAPE '!'
                OR u.name LIKE ? ESCAPE '!' OR c.name LIKE ? ESCAPE '!')";

            for ($i = 0; $i < 4; $i++) {
                $params[] = $like;
            }
        }

        $category = trim((string) ($filters['category'] ?? ''));

        if ($category !== '') {
            $conditions[] = 'c.slug = ?';
            $params[] = $category;
        }

        $umkm = trim((string) ($filters['umkm'] ?? ''));

        if ($umkm !== '') {
            $conditions[] = 'u.slug = ?';
            $params[] = $umkm;
        }

        $district = trim((string) ($filters['district'] ?? ''));

        if ($district !== '') {
            $conditions[] = 'd.slug = ?';
            $params[] = $district;
        }

        $availability = trim((string) ($filters['availability'] ?? ''));

        if (in_array($availability, ['available', 'unavailable'], true)) {
            $conditions[] = 'p.availability = ?';
            $params[] = $availability;
        }

        return implode(' AND ', $conditions);
    }

    /**
     * @param array{q?: string, category?: string, umkm?: string, district?: string, availability?: string} $filters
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
     * @param array{q?: string, category?: string, umkm?: string, district?: string, availability?: string} $filters
     * @return array<int, array<string, mixed>>
     */
    public static function publicList(array $filters, string $sort = 'newest', int $limit = 200, int $offset = 0): array
    {
        $limit = max(1, min(500, $limit));
        $offset = max(0, $offset);
        $params = [];
        $where = self::publicWhere($filters, $params);
        $orderBy = match ($sort) {
            'price_asc' => 'p.price ASC, p.id DESC',
            'price_desc' => 'p.price DESC, p.id DESC',
            'name' => 'p.name ASC, p.id ASC',
            default => 'p.created_at DESC, p.id DESC',
        };

        return Database::select(
            'SELECT ' . self::LIST_COLUMNS . ' ' . self::LIST_JOINS . '
             WHERE ' . $where . '
             ORDER BY ' . $orderBy . '
             LIMIT ' . $limit . ' OFFSET ' . $offset,
            $params,
        );
    }

    /**
     * Semua produk milik satu UMKM untuk halaman profil.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function byUmkm(int $umkmId, bool $availableOnly = false): array
    {
        $conditions = 'p.umkm_id = ?';
        $params = [$umkmId];

        if ($availableOnly) {
            $conditions .= " AND p.availability = 'available'";
        }

        return Database::select(
            'SELECT ' . self::LIST_COLUMNS . ' ' . self::LIST_JOINS . '
             WHERE ' . $conditions . '
             ORDER BY p.created_at DESC, p.id DESC',
            $params,
        );
    }

    public static function countByUmkm(int $umkmId): int
    {
        $row = Database::selectOne(
            'SELECT COUNT(*) AS total FROM umkm_products WHERE umkm_id = ?',
            [$umkmId],
        );

        return (int) ($row['total'] ?? 0);
    }

    /**
     * UMKM aktif yang memiliki minimal satu produk (opsi filter katalog).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function umkmWithProducts(): array
    {
        return Database::select(
            "SELECT u.id, u.name, u.slug
             FROM umkm_profiles u
             WHERE u.status = 'active'
               AND EXISTS (SELECT 1 FROM umkm_products p WHERE p.umkm_id = u.id)
             ORDER BY u.name ASC, u.id ASC",
        );
    }
}
