<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Pengumuman dan kabar aktivitas dari pengelola komunitas.
 */
final class CommunityAnnouncement extends Model
{
    protected static string $table = 'community_announcements';

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function forCommunity(int $communityId, int $limit = 20): array
    {
        $limit = max(1, min(100, $limit));

        return Database::select(
            'SELECT a.*, u.name AS author_name
             FROM community_announcements a
             INNER JOIN users u ON u.id = a.author_id
             WHERE a.community_id = ?
             ORDER BY a.is_pinned DESC, a.created_at DESC, a.id DESC
             LIMIT ' . $limit,
            [$communityId],
        );
    }
}
