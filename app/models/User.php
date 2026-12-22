<?php

declare(strict_types=1);

namespace App\Models;

final class User extends Model
{
    protected static string $table = 'users';

    /**
     * @return array<string, mixed>|null
     */
    public static function findByGoogleId(string $googleId): ?array
    {
        return self::findBy('google_id', $googleId);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findByEmail(string $email): ?array
    {
        return self::findBy('email', $email);
    }

    /**
     * Statistik pengguna untuk dashboard admin.
     *
     * @return array{total: int, active: int, suspended: int, disabled: int, admins: int, new_this_month: int}
     */
    public static function stats(): array
    {
        $monthStart = gmdate('Y-m-01 00:00:00');
        $row = \App\Core\Database::selectOne(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(status = 'active'), 0) AS active,
                    COALESCE(SUM(status = 'suspended'), 0) AS suspended,
                    COALESCE(SUM(status = 'disabled'), 0) AS disabled,
                    COALESCE(SUM(role = 'admin'), 0) AS admins,
                    COALESCE(SUM(created_at >= ?), 0) AS new_this_month
             FROM users
             WHERE deleted_at IS NULL",
            [$monthStart],
        );

        return [
            'total' => (int) ($row['total'] ?? 0),
            'active' => (int) ($row['active'] ?? 0),
            'suspended' => (int) ($row['suspended'] ?? 0),
            'disabled' => (int) ($row['disabled'] ?? 0),
            'admins' => (int) ($row['admins'] ?? 0),
            'new_this_month' => (int) ($row['new_this_month'] ?? 0),
        ];
    }

    public static function activeAdminCount(int $excludeId = 0): int
    {
        $row = \App\Core\Database::selectOne(
            "SELECT COUNT(*) AS total
             FROM users
             WHERE role = 'admin' AND status = 'active' AND deleted_at IS NULL AND id <> ?",
            [$excludeId],
        );

        return (int) ($row['total'] ?? 0);
    }

    /**
     * Daftar pengguna untuk manajemen admin.
     *
     * @param array{q?: string, role?: string, status?: string} $filters
     * @return array<int, array<string, mixed>>
     */
    public static function listForAdmin(array $filters = [], int $limit = 150): array
    {
        $limit = max(1, min(500, $limit));
        $conditions = ['u.deleted_at IS NULL'];
        $params = [];

        $q = trim((string) ($filters['q'] ?? ''));

        if ($q !== '') {
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
            $conditions[] = "(u.name LIKE ? ESCAPE '!' OR u.email LIKE ? ESCAPE '!' OR u.google_id LIKE ? ESCAPE '!')";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $role = trim((string) ($filters['role'] ?? ''));

        if (in_array($role, ['user', 'admin'], true)) {
            $conditions[] = 'u.role = ?';
            $params[] = $role;
        }

        $status = trim((string) ($filters['status'] ?? ''));

        if (in_array($status, ['active', 'suspended', 'disabled'], true)) {
            $conditions[] = 'u.status = ?';
            $params[] = $status;
        }

        return \App\Core\Database::select(
            'SELECT u.id, u.google_id, u.name, u.email, u.avatar, u.local_avatar, u.hide_google_avatar, u.role, u.status, u.created_at, u.last_login_at,
                    d.name AS district_name,
                    (SELECT COUNT(*) FROM events e WHERE e.user_id = u.id AND e.deleted_at IS NULL) AS events_count,
                    (SELECT COUNT(*) FROM registrations r WHERE r.user_id = u.id) AS registrations_count
             FROM users u
             LEFT JOIN districts d ON d.id = u.district_id
             WHERE ' . implode(' AND ', $conditions) . '
             ORDER BY u.created_at DESC, u.id DESC
             LIMIT ' . $limit,
            $params,
        );
    }
}
