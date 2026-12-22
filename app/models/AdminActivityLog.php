<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Catatan aktivitas administratif (audit trail admin).
 */
final class AdminActivityLog extends Model
{
    protected static string $table = 'admin_activity_logs';

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function recent(int $limit = 10, int $offset = 0): array
    {
        $limit = max(1, min(200, $limit));
        $offset = max(0, $offset);

        return Database::select(
            'SELECT l.*, u.name AS admin_name, u.email AS admin_email
             FROM admin_activity_logs l
             LEFT JOIN users u ON u.id = l.admin_id
             ORDER BY l.created_at DESC, l.id DESC
             LIMIT ' . $limit . ' OFFSET ' . $offset,
        );
    }

    /**
     * @param array{q?: string, action?: string, admin_id?: int|string} $filters
     * @return array<int, array<string, mixed>>
     */
    public static function filtered(array $filters = [], int $limit = 200): array
    {
        $limit = max(1, min(500, $limit));
        $conditions = [];
        $params = [];

        $q = trim((string) ($filters['q'] ?? ''));

        if ($q !== '') {
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
            $conditions[] = "(l.action LIKE ? ESCAPE '!' OR l.description LIKE ? ESCAPE '!' OR l.target_type LIKE ? ESCAPE '!')";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $action = trim((string) ($filters['action'] ?? ''));

        if ($action !== '') {
            $conditions[] = 'l.action = ?';
            $params[] = $action;
        }

        $adminId = $filters['admin_id'] ?? '';

        if (is_int($adminId) && $adminId > 0 || (is_string($adminId) && ctype_digit($adminId) && (int) $adminId > 0)) {
            $conditions[] = 'l.admin_id = ?';
            $params[] = (int) $adminId;
        }

        $where = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        return Database::select(
            'SELECT l.*, u.name AS admin_name, u.email AS admin_email
             FROM admin_activity_logs l
             LEFT JOIN users u ON u.id = l.admin_id' . $where . '
             ORDER BY l.created_at DESC, l.id DESC
             LIMIT ' . $limit,
            $params,
        );
    }

    /**
     * @return array<int, string>
     */
    public static function actions(): array
    {
        $rows = Database::select('SELECT DISTINCT action FROM admin_activity_logs ORDER BY action ASC');

        return array_values(array_filter(array_map(
            static fn (array $row): string => (string) ($row['action'] ?? ''),
            $rows,
        )));
    }

    /**
     * Catatan untuk satu target (mis. event id tertentu).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function forTarget(string $targetType, int $targetId, int $limit = 10): array
    {
        $limit = max(1, min(100, $limit));

        return Database::select(
            'SELECT l.*, u.name AS admin_name
             FROM admin_activity_logs l
             LEFT JOIN users u ON u.id = l.admin_id
             WHERE l.target_type = ? AND l.target_id = ?
             ORDER BY l.created_at DESC, l.id DESC
             LIMIT ' . $limit,
            [$targetType, $targetId],
        );
    }
}
