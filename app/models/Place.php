<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Tempat terdaftar yang dapat dipilih untuk event.
 */
final class Place extends Model
{
    protected static string $table = 'places';

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function listWithDistrict(?string $search = null, ?string $status = null, int $limit = 200): array
    {
        $limit = max(1, min(500, $limit));
        $conditions = [];
        $params = [];

        $search = trim((string) $search);

        if ($search !== '') {
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search) . '%';
            $conditions[] = "(p.name LIKE ? ESCAPE '!' OR p.address LIKE ? ESCAPE '!' OR d.name LIKE ? ESCAPE '!' OR v.name LIKE ? ESCAPE '!')";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        if ($status === 'active' || $status === 'inactive') {
            $conditions[] = 'p.status = ?';
            $params[] = $status;
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        return Database::select(
            'SELECT p.*, d.name AS district_name, d.slug AS district_slug,
                    v.name AS village_name, v.slug AS village_slug
             FROM places p
             INNER JOIN districts d ON d.id = p.district_id
             LEFT JOIN villages v ON v.id = p.village_id' . $where . '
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
            'SELECT p.*, d.name AS district_name, d.slug AS district_slug,
                    v.name AS village_name, v.slug AS village_slug
             FROM places p
             INNER JOIN districts d ON d.id = p.district_id
             LEFT JOIN villages v ON v.id = p.village_id
             WHERE p.id = ?
             LIMIT 1',
            [$id],
        );
    }
}
