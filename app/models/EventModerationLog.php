<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Riwayat pemeriksaan konten otomatis untuk event.
 */
final class EventModerationLog extends Model
{
    protected static string $table = 'event_moderation_logs';

    /**
     * @param array<string, mixed> $moderation Hasil dari ContentModerationService
     */
    public static function record(int $eventId, int $userId, array $moderation): void
    {
        $approved = !empty($moderation['approved']);
        $terms = json_encode(
            array_values(is_array($moderation['matched_terms'] ?? null) ? $moderation['matched_terms'] : []),
            JSON_UNESCAPED_UNICODE,
        );
        $fields = json_encode(
            is_array($moderation['matched_fields'] ?? null) ? $moderation['matched_fields'] : [],
            JSON_UNESCAPED_UNICODE,
        );

        self::create([
            'event_id' => $eventId,
            'user_id' => $userId,
            'result' => $approved ? 'approved' : 'rejected',
            'matched_terms' => $terms !== false ? $terms : '[]',
            'matched_fields' => $fields !== false ? $fields : '{}',
            'reason' => $approved ? null : (string) ($moderation['message'] ?? ''),
            'reason_type' => $approved ? null : ($moderation['reason_type'] ?? null),
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function forEvent(int $eventId, int $limit = 10): array
    {
        $limit = max(1, min(100, $limit));

        return Database::select(
            'SELECT l.*, u.name AS creator_name, u.email AS creator_email
             FROM event_moderation_logs l
             LEFT JOIN users u ON u.id = l.user_id
             WHERE l.event_id = ?
             ORDER BY l.created_at DESC, l.id DESC
             LIMIT ' . $limit,
            [$eventId],
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function latestForEvent(int $eventId, ?string $result = null): ?array
    {
        $params = [$eventId];
        $condition = '';

        if ($result !== null && in_array($result, ['approved', 'rejected'], true)) {
            $condition = ' AND l.result = ?';
            $params[] = $result;
        }

        return Database::selectOne(
            'SELECT l.*, u.name AS creator_name, u.email AS creator_email
             FROM event_moderation_logs l
             LEFT JOIN users u ON u.id = l.user_id
             WHERE l.event_id = ?' . $condition . '
             ORDER BY l.created_at DESC, l.id DESC
             LIMIT 1',
            $params,
        );
    }

    /**
     * Riwayat event yang ditolak otomatis.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function rejectedHistory(string $search = '', int $limit = 100): array
    {
        $limit = max(1, min(500, $limit));
        $params = [];
        $where = " WHERE l.result = 'rejected'";

        $search = trim($search);

        if ($search !== '') {
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search) . '%';
            $where .= " AND (e.title LIKE ? ESCAPE '!'
                OR u.name LIKE ? ESCAPE '!'
                OR u.email LIKE ? ESCAPE '!'
                OR l.matched_terms LIKE ? ESCAPE '!'
                OR l.reason LIKE ? ESCAPE '!'
                OR l.reason_type LIKE ? ESCAPE '!')";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        return Database::select(
            'SELECT l.*,
                    e.title AS event_title,
                    e.slug AS event_slug,
                    e.location_name AS event_location_name,
                    e.event_status AS event_status,
                    u.name AS creator_name,
                    u.email AS creator_email
             FROM event_moderation_logs l
             INNER JOIN events e ON e.id = l.event_id
             INNER JOIN users u ON u.id = l.user_id' . $where . '
             ORDER BY l.created_at DESC, l.id DESC
             LIMIT ' . $limit,
            $params,
        );
    }

    public static function countRejected(): int
    {
        $row = Database::selectOne(
            "SELECT COUNT(*) AS total FROM event_moderation_logs WHERE result = 'rejected'",
        );

        return (int) ($row['total'] ?? 0);
    }
}
