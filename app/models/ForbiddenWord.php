<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Daftar kata atau frasa terlarang untuk moderasi konten event.
 */
final class ForbiddenWord extends Model
{
    protected static string $table = 'moderation_forbidden_words';

    public const CATEGORIES = [
        'kasar' => 'Kasar',
        'vulgar' => 'Vulgar',
        'penghinaan' => 'Penghinaan',
        'umum' => 'Umum',
    ];

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function listAll(string $search = '', int $limit = 500): array
    {
        $limit = max(1, min(1000, $limit));
        $params = [];
        $where = '';

        $search = trim($search);

        if ($search !== '') {
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search) . '%';
            $where = " WHERE (phrase LIKE ? ESCAPE '!' OR normalized LIKE ? ESCAPE '!')";
            $params[] = $like;
            $params[] = $like;
        }

        return Database::select(
            'SELECT id, phrase, normalized, category, created_at, updated_at
             FROM moderation_forbidden_words' . $where . '
             ORDER BY phrase ASC, id ASC
             LIMIT ' . $limit,
            $params,
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function allForMatching(): array
    {
        return Database::select(
            'SELECT id, phrase, normalized, category
             FROM moderation_forbidden_words
             ORDER BY id ASC',
        );
    }

    public static function countAll(): int
    {
        $row = Database::selectOne('SELECT COUNT(*) AS total FROM moderation_forbidden_words');

        return (int) ($row['total'] ?? 0);
    }

    public static function normalizedExists(string $normalized, int $ignoreId = 0): bool
    {
        $row = Database::selectOne(
            'SELECT id FROM moderation_forbidden_words WHERE normalized = ? AND id <> ? LIMIT 1',
            [$normalized, $ignoreId],
        );

        return $row !== null;
    }
}
