<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * UMKM yang disimpan pengguna (bookmark).
 */
final class SavedUmkm extends Model
{
    protected static string $table = 'saved_umkm';

    /**
     * Toggle status simpan. Mengembalikan true bila UMKM sekarang tersimpan.
     */
    public static function toggle(int $userId, int $umkmId): bool
    {
        $deleted = Database::execute(
            'DELETE FROM saved_umkm WHERE user_id = ? AND umkm_id = ?',
            [$userId, $umkmId],
        );

        if ($deleted > 0) {
            return false;
        }

        Database::execute(
            'INSERT IGNORE INTO saved_umkm (user_id, umkm_id) VALUES (?, ?)',
            [$userId, $umkmId],
        );

        return true;
    }

    public static function isSaved(int $userId, int $umkmId): bool
    {
        return Database::selectOne(
            'SELECT id FROM saved_umkm WHERE user_id = ? AND umkm_id = ? LIMIT 1',
            [$userId, $umkmId],
        ) !== null;
    }

    /**
     * @param array<int, int|string> $umkmIds
     * @return array<int, bool>
     */
    public static function savedUmkmIds(int $userId, array $umkmIds): array
    {
        $ids = [];

        foreach ($umkmIds as $umkmId) {
            $id = (int) $umkmId;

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
            'SELECT umkm_id FROM saved_umkm WHERE user_id = ? AND umkm_id IN (' . $placeholders . ')',
            array_merge([$userId], $ids),
        );

        $saved = [];

        foreach ($rows as $row) {
            $saved[(int) $row['umkm_id']] = true;
        }

        return $saved;
    }
}
