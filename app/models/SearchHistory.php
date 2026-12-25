<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Riwayat pencarian pengguna untuk Global Search.
 * Setiap pengguna memiliki riwayat sendiri (unik per user_id + keyword).
 */
final class SearchHistory extends Model
{
    protected static string $table = 'search_histories';

    public static function normalize(string $keyword): string
    {
        $keyword = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $keyword) ?? '';
        $keyword = preg_replace('/\s+/u', ' ', $keyword) ?? '';
        $keyword = trim($keyword);

        if (mb_strlen($keyword) > 100) {
            $keyword = trim(mb_substr($keyword, 0, 100));
        }

        return $keyword;
    }

    public static function add(int $userId, string $keyword): void
    {
        $keyword = self::normalize($keyword);

        if ($userId < 1 || $keyword === '') {
            return;
        }

        Database::execute(
            'INSERT INTO search_histories (user_id, keyword, created_at, updated_at)
             VALUES (?, ?, UTC_TIMESTAMP(), UTC_TIMESTAMP())
             ON DUPLICATE KEY UPDATE updated_at = UTC_TIMESTAMP()',
            [$userId, $keyword],
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function recent(int $userId, int $limit = 8): array
    {
        $limit = max(1, min(20, $limit));

        return Database::select(
            'SELECT id, keyword, updated_at, created_at
             FROM search_histories
             WHERE user_id = ?
             ORDER BY updated_at DESC, id DESC
             LIMIT ' . $limit,
            [$userId],
        );
    }

    public static function remove(int $userId, string $keyword): bool
    {
        $keyword = self::normalize($keyword);

        if ($userId < 1 || $keyword === '') {
            return false;
        }

        return Database::execute(
            'DELETE FROM search_histories WHERE user_id = ? AND keyword = ?',
            [$userId, $keyword],
        ) > 0;
    }

    public static function clear(int $userId): int
    {
        if ($userId < 1) {
            return 0;
        }

        return Database::execute(
            'DELETE FROM search_histories WHERE user_id = ?',
            [$userId],
        );
    }
}
