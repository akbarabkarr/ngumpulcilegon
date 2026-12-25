<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Keanggotaan komunitas.
 *
 * Status: pending, approved, rejected, cancelled.
 * Peran tingkat komunitas: manager, member (bukan role database pengguna).
 */
final class CommunityMember extends Model
{
    protected static string $table = 'community_members';

    public const STATUSES = ['pending', 'approved', 'rejected', 'cancelled'];

    /**
     * @return array<string, mixed>|null
     */
    public static function findForUserCommunity(int $userId, int $communityId): ?array
    {
        return Database::selectOne(
            'SELECT * FROM community_members WHERE user_id = ? AND community_id = ? LIMIT 1',
            [$userId, $communityId],
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function approvedMembers(int $communityId, int $limit = 200): array
    {
        $limit = max(1, min(500, $limit));

        return Database::select(
            'SELECT cm.id AS membership_id, cm.role, cm.joined_at, cm.created_at,
                    u.id, u.name, u.avatar, u.local_avatar, u.hide_google_avatar
             FROM community_members cm
             INNER JOIN users u ON u.id = cm.user_id
             WHERE cm.community_id = ?
               AND cm.status = \'approved\'
               AND u.deleted_at IS NULL
             ORDER BY (cm.role = \'manager\') DESC, cm.joined_at ASC, cm.id ASC
             LIMIT ' . $limit,
            [$communityId],
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function pendingMembers(int $communityId): array
    {
        return Database::select(
            'SELECT cm.*, u.name, u.email, u.avatar, u.local_avatar, u.hide_google_avatar
             FROM community_members cm
             INNER JOIN users u ON u.id = cm.user_id
             WHERE cm.community_id = ?
               AND cm.status = \'pending\'
               AND u.deleted_at IS NULL
             ORDER BY cm.created_at ASC, cm.id ASC',
            [$communityId],
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function allForCommunity(int $communityId, int $limit = 300): array
    {
        $limit = max(1, min(600, $limit));

        return Database::select(
            'SELECT cm.*, u.name, u.email, u.avatar, u.local_avatar, u.hide_google_avatar,
                    r.name AS reviewer_name
             FROM community_members cm
             INNER JOIN users u ON u.id = cm.user_id
             LEFT JOIN users r ON r.id = cm.reviewed_by
             WHERE cm.community_id = ?
               AND u.deleted_at IS NULL
             ORDER BY FIELD(cm.status, \'pending\', \'approved\', \'rejected\', \'cancelled\'), cm.created_at DESC, cm.id DESC
             LIMIT ' . $limit,
            [$communityId],
        );
    }

    /**
     * Komunitas yang sudah diikuti (status approved) untuk profil pengguna.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function approvedForUser(int $userId, int $limit = 50): array
    {
        $limit = max(1, min(100, $limit));

        return Database::select(
            'SELECT c.id, c.name, c.slug, c.short_description, c.logo, c.verification_status,
                    cc.name AS category_name, cc.icon AS category_icon,
                    d.name AS district_name,
                    cm.role, cm.joined_at
             FROM community_members cm
             INNER JOIN communities c ON c.id = cm.community_id
             INNER JOIN community_categories cc ON cc.id = c.category_id
             INNER JOIN districts d ON d.id = c.district_id
             WHERE cm.user_id = ?
               AND cm.status = \'approved\'
               AND c.status = \'active\'
             ORDER BY cm.joined_at DESC, cm.id DESC
             LIMIT ' . $limit,
            [$userId],
        );
    }

    /**
     * Komunitas dengan permintaan bergabung yang masih menunggu persetujuan.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function pendingForUser(int $userId, int $limit = 20): array
    {
        $limit = max(1, min(100, $limit));

        return Database::select(
            'SELECT c.id, c.name, c.slug, c.logo, c.verification_status,
                    cc.name AS category_name, cc.icon AS category_icon,
                    d.name AS district_name,
                    cm.created_at AS requested_at
             FROM community_members cm
             INNER JOIN communities c ON c.id = cm.community_id
             INNER JOIN community_categories cc ON cc.id = c.category_id
             INNER JOIN districts d ON d.id = c.district_id
             WHERE cm.user_id = ?
               AND cm.status = \'pending\'
               AND c.status = \'active\'
             ORDER BY cm.created_at DESC, cm.id DESC
             LIMIT ' . $limit,
            [$userId],
        );
    }

    /**
     * ID pengguna yang berhak mengelola komunitas.
     *
     * @return array<int, int>
     */
    public static function managerIds(int $communityId, int $primaryManagerId): array
    {
        $ids = [$primaryManagerId => $primaryManagerId];
        $rows = Database::select(
            "SELECT user_id FROM community_members
             WHERE community_id = ? AND role = 'manager' AND status = 'approved'",
            [$communityId],
        );

        foreach ($rows as $row) {
            $id = (int) ($row['user_id'] ?? 0);

            if ($id > 0) {
                $ids[$id] = $id;
            }
        }

        return array_values($ids);
    }

    /**
     * @param array<int, int> $userIds
     */
    public static function notifyUsers(array $userIds, string $type, string $title, string $message, int $relatedId, int $exceptUserId = 0): void
    {
        $seen = [];

        foreach ($userIds as $userId) {
            $userId = (int) $userId;

            if ($userId <= 0 || $userId === $exceptUserId || isset($seen[$userId])) {
                continue;
            }

            $seen[$userId] = true;
            Notification::create([
                'user_id' => $userId,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'related_id' => $relatedId,
            ]);
        }
    }
}
