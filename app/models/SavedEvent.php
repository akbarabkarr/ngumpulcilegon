<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Event yang disimpan pengguna (bookmark).
 */
final class SavedEvent extends Model
{
    protected static string $table = 'saved_events';

    /**
     * Toggle status simpan. Mengembalikan true bila event sekarang tersimpan.
     */
    public static function toggle(int $userId, int $eventId): bool
    {
        $deleted = Database::execute(
            'DELETE FROM saved_events WHERE user_id = ? AND event_id = ?',
            [$userId, $eventId],
        );

        if ($deleted > 0) {
            return false;
        }

        Database::execute(
            'INSERT IGNORE INTO saved_events (user_id, event_id) VALUES (?, ?)',
            [$userId, $eventId],
        );

        return true;
    }

    public static function isSaved(int $userId, int $eventId): bool
    {
        return Database::selectOne(
            'SELECT id FROM saved_events WHERE user_id = ? AND event_id = ? LIMIT 1',
            [$userId, $eventId],
        ) !== null;
    }

    /**
     * Peta event_id => true untuk event yang sudah disimpan pengguna.
     *
     * @param array<int, int|string> $eventIds
     * @return array<int, bool>
     */
    public static function savedEventIds(int $userId, array $eventIds): array
    {
        $ids = [];

        foreach ($eventIds as $eventId) {
            $id = (int) $eventId;

            if ($id > 0) {
                $ids[$id] = true;
            }
        }

        if ($ids === []) {
            return [];
        }

        $ids = array_keys($ids);
        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $rows = Database::select(
            'SELECT event_id FROM saved_events WHERE user_id = ? AND event_id IN (' . $placeholders . ')',
            array_merge([$userId], $ids),
        );

        $saved = [];

        foreach ($rows as $row) {
            $saved[(int) $row['event_id']] = true;
        }

        return $saved;
    }
}
