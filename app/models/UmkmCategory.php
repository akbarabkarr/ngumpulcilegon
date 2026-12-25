<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Kategori UMKM Cilegon. Dikelola admin melalui panel admin.
 */
final class UmkmCategory extends Model
{
    protected static string $table = 'umkm_categories';

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function active(): array
    {
        return Database::select(
            "SELECT id, name, slug, icon, description, sort_order
             FROM umkm_categories
             WHERE status = 'active'
             ORDER BY sort_order ASC, name ASC",
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function allWithCounts(): array
    {
        return Database::select(
            "SELECT uc.id, uc.name, uc.slug, uc.icon, uc.description, uc.sort_order, uc.status, uc.created_at,
                    (SELECT COUNT(*) FROM umkm_profiles u WHERE u.category_id = uc.id) AS umkm_count
             FROM umkm_categories uc
             ORDER BY uc.sort_order ASC, uc.name ASC",
        );
    }

    public static function isActiveId(int $id): bool
    {
        $row = Database::selectOne(
            "SELECT id FROM umkm_categories WHERE id = ? AND status = 'active' LIMIT 1",
            [$id],
        );

        return $row !== null;
    }

    public static function nameExists(string $name, int $ignoreId = 0): bool
    {
        $row = Database::selectOne(
            'SELECT id FROM umkm_categories WHERE name = ? AND id <> ? LIMIT 1',
            [$name, $ignoreId],
        );

        return $row !== null;
    }

    public static function slugExists(string $slug, int $ignoreId = 0): bool
    {
        $row = Database::selectOne(
            'SELECT id FROM umkm_categories WHERE slug = ? AND id <> ? LIMIT 1',
            [$slug, $ignoreId],
        );

        return $row !== null;
    }

    public static function umkmCount(int $categoryId): int
    {
        $row = Database::selectOne(
            'SELECT COUNT(*) AS total FROM umkm_profiles WHERE category_id = ?',
            [$categoryId],
        );

        return (int) ($row['total'] ?? 0);
    }

    /**
     * Jumlah UMKM aktif per kategori.
     *
     * @return array<int, int> category_id => total
     */
    public static function activeUmkmCounts(): array
    {
        $rows = Database::select(
            "SELECT category_id, COUNT(*) AS total
             FROM umkm_profiles
             WHERE status = 'active' AND verification_status = 'approved' AND category_id IS NOT NULL
             GROUP BY category_id",
        );

        $counts = [];

        foreach ($rows as $row) {
            $counts[(int) $row['category_id']] = (int) $row['total'];
        }

        return $counts;
    }
}
