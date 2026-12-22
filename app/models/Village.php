<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Kelurahan Kota Cilegon dan kecamatan induknya.
 */
final class Village extends Model
{
    protected static string $table = 'villages';

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function allWithDistrict(): array
    {
        return Database::select(
            'SELECT v.*, d.name AS district_name, d.slug AS district_slug
             FROM villages v
             INNER JOIN districts d ON d.id = v.district_id
             ORDER BY d.name ASC, v.name ASC',
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function forDistrict(int $districtId): array
    {
        return Database::select(
            'SELECT * FROM villages WHERE district_id = ? ORDER BY name ASC',
            [$districtId],
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findDetailed(int $id): ?array
    {
        return Database::selectOne(
            'SELECT v.*, d.name AS district_name, d.slug AS district_slug
             FROM villages v
             INNER JOIN districts d ON d.id = v.district_id
             WHERE v.id = ?
             LIMIT 1',
            [$id],
        );
    }
}
