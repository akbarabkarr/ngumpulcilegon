<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Kategori direktori komunitas.
 */
final class CommunityCategory extends Model
{
    protected static string $table = 'community_categories';

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function active(): array
    {
        return Database::select(
            "SELECT id, name, slug, icon, description, status
             FROM community_categories
             WHERE status = 'active'
             ORDER BY name ASC",
        );
    }

    /**
     * Kategori aktif beserta jumlah komunitas aktif.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function activeWithCounts(): array
    {
        return Database::select(
            "SELECT cc.id, cc.name, cc.slug, cc.icon, cc.description, cc.status,
                    (SELECT COUNT(*)
                     FROM communities c
                     WHERE c.category_id = cc.id AND c.status = 'active') AS communities_count
             FROM community_categories cc
             WHERE cc.status = 'active'
             ORDER BY cc.name ASC",
        );
    }

    public static function isActiveId(int $id): bool
    {
        return Database::selectOne(
            "SELECT id FROM community_categories WHERE id = ? AND status = 'active' LIMIT 1",
            [$id],
        ) !== null;
    }
}
