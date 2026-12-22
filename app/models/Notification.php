<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Notification extends Model
{
    protected static string $table = 'notifications';

    public static function unreadCountForUser(int $userId): int
    {
        $row = Database::selectOne(
            'SELECT COUNT(*) AS total FROM notifications WHERE user_id = ? AND is_read = 0',
            [$userId],
        );

        return (int) ($row['total'] ?? 0);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function forUser(int $userId, int $limit = 30): array
    {
        $limit = max(1, min(100, $limit));

        return Database::select(
            'SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT ' . $limit,
            [$userId],
        );
    }

    public static function markAllReadForUser(int $userId): int
    {
        return Database::execute(
            'UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0',
            [$userId],
        );
    }
}
