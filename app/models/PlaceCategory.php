<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Kategori tempat Cilegon Places. Dikelola admin.
 */
final class PlaceCategory extends Model
{
    protected static string $table = 'place_categories';

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function active(): array
    {
        return Database::select(
            "SELECT id, name, slug, icon, description, sort_order
             FROM place_categories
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
            "SELECT pc.id, pc.name, pc.slug, pc.icon, pc.description, pc.sort_order, pc.status, pc.created_at,
                    (SELECT COUNT(*) FROM places p WHERE p.category_id = pc.id) AS places_count
             FROM place_categories pc
             ORDER BY pc.sort_order ASC, pc.name ASC",
        );
    }

    public static function isActiveId(int $id): bool
    {
        $row = Database::selectOne(
            "SELECT id FROM place_categories WHERE id = ? AND status = 'active' LIMIT 1",
            [$id],
        );

        return $row !== null;
    }

    public static function nameExists(string $name, int $ignoreId = 0): bool
    {
        $row = Database::selectOne(
            'SELECT id FROM place_categories WHERE name = ? AND id <> ? LIMIT 1',
            [$name, $ignoreId],
        );

        return $row !== null;
    }

    public static function slugExists(string $slug, int $ignoreId = 0): bool
    {
        $row = Database::selectOne(
            'SELECT id FROM place_categories WHERE slug = ? AND id <> ? LIMIT 1',
            [$slug, $ignoreId],
        );

        return $row !== null;
    }

    public static function placeCount(int $categoryId): int
    {
        $row = Database::selectOne(
            'SELECT COUNT(*) AS total FROM places WHERE category_id = ?',
            [$categoryId],
        );

        return (int) ($row['total'] ?? 0);
    }

    /**
     * Jumlah tempat aktif per kategori.
     *
     * @return array<int, int> category_id => total
     */
    public static function activePlaceCounts(): array
    {
        $rows = Database::select(
            "SELECT category_id, COUNT(*) AS total
             FROM places
             WHERE status = 'active' AND category_id IS NOT NULL
             GROUP BY category_id",
        );

        $counts = [];

        foreach ($rows as $row) {
            $counts[(int) $row['category_id']] = (int) $row['total'];
        }

        return $counts;
    }
}
