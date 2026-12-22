<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Kategori event. Hanya kategori aktif yang ditampilkan di filter publik.
 */
final class Category extends Model
{
    protected static string $table = 'categories';

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function active(): array
    {
        return Database::select(
            "SELECT id, name, slug, icon, status
             FROM categories
             WHERE status = 'active'
             ORDER BY name ASC",
        );
    }

    public static function isActiveId(int $id): bool
    {
        $row = Database::selectOne(
            "SELECT id FROM categories WHERE id = ? AND status = 'active' LIMIT 1",
            [$id],
        );

        return $row !== null;
    }

    public static function nameExists(string $name, int $ignoreId = 0): bool
    {
        $row = Database::selectOne(
            'SELECT id FROM categories WHERE name = ? AND id <> ? LIMIT 1',
            [$name, $ignoreId],
        );

        return $row !== null;
    }

    public static function eventCount(int $categoryId): int
    {
        $row = Database::selectOne(
            'SELECT COUNT(*) AS total FROM events WHERE category_id = ? AND deleted_at IS NULL',
            [$categoryId],
        );

        return (int) ($row['total'] ?? 0);
    }

    public static function slugExists(string $slug, int $ignoreId = 0): bool
    {
        $row = Database::selectOne(
            'SELECT id FROM categories WHERE slug = ? AND id <> ? LIMIT 1',
            [$slug, $ignoreId],
        );

        return $row !== null;
    }

    /**
     * Semua kategori beserta jumlah event (tanpa event terhapus).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function allWithCounts(): array
    {
        return Database::select(
            'SELECT c.id, c.name, c.slug, c.icon, c.status, c.created_at,
                    (SELECT COUNT(*) FROM events e WHERE e.category_id = c.id AND e.deleted_at IS NULL) AS events_count
             FROM categories c
             ORDER BY c.name ASC',
        );
    }
}
