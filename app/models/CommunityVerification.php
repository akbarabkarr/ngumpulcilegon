<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Pengajuan verifikasi komunitas untuk ditinjau admin.
 */
final class CommunityVerification extends Model
{
    protected static string $table = 'community_verifications';

    /**
     * @return array<string, mixed>|null
     */
    public static function pendingForCommunity(int $communityId): ?array
    {
        return Database::selectOne(
            "SELECT * FROM community_verifications
             WHERE community_id = ? AND status = 'pending'
             ORDER BY submitted_at DESC, id DESC
             LIMIT 1",
            [$communityId],
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function latestForCommunity(int $communityId): ?array
    {
        return Database::selectOne(
            'SELECT v.*, r.name AS reviewer_name
             FROM community_verifications v
             LEFT JOIN users r ON r.id = v.reviewed_by
             WHERE v.community_id = ?
             ORDER BY v.submitted_at DESC, v.id DESC
             LIMIT 1',
            [$communityId],
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function forCommunity(int $communityId, int $limit = 20): array
    {
        $limit = max(1, min(100, $limit));

        return Database::select(
            'SELECT v.*, r.name AS reviewer_name
             FROM community_verifications v
             LEFT JOIN users r ON r.id = v.reviewed_by
             WHERE v.community_id = ?
             ORDER BY v.submitted_at DESC, v.id DESC
             LIMIT ' . $limit,
            [$communityId],
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findDetailed(int $id): ?array
    {
        return Database::selectOne(
            'SELECT v.*,
                    c.name AS community_name,
                    c.slug AS community_slug,
                    c.verification_status AS community_verification_status,
                    c.short_description AS community_short_description,
                    c.description AS community_description,
                    c.category_id,
                    c.district_id,
                    cc.name AS category_name,
                    d.name AS district_name,
                    u.name AS submitter_name,
                    u.email AS submitter_email,
                    r.name AS reviewer_name
             FROM community_verifications v
             INNER JOIN communities c ON c.id = v.community_id
             INNER JOIN community_categories cc ON cc.id = c.category_id
             INNER JOIN districts d ON d.id = c.district_id
             INNER JOIN users u ON u.id = v.submitted_by
             LEFT JOIN users r ON r.id = v.reviewed_by
             WHERE v.id = ?
             LIMIT 1',
            [$id],
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function listForAdmin(string $status = '', string $search = '', int $limit = 200): array
    {
        $limit = max(1, min(400, $limit));
        $conditions = ['1 = 1'];
        $params = [];

        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $conditions[] = 'v.status = ?';
            $params[] = $status;
        }

        $search = trim($search);

        if ($search !== '') {
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search) . '%';
            $conditions[] = "(c.name LIKE ? ESCAPE '!' OR u.name LIKE ? ESCAPE '!' OR u.email LIKE ? ESCAPE '!')";
            array_push($params, $like, $like, $like);
        }

        return Database::select(
            'SELECT v.*,
                    c.name AS community_name,
                    c.slug AS community_slug,
                    c.verification_status AS community_verification_status,
                    cc.name AS category_name,
                    d.name AS district_name,
                    u.name AS submitter_name,
                    u.email AS submitter_email,
                    r.name AS reviewer_name
             FROM community_verifications v
             INNER JOIN communities c ON c.id = v.community_id
             INNER JOIN community_categories cc ON cc.id = c.category_id
             INNER JOIN districts d ON d.id = c.district_id
             INNER JOIN users u ON u.id = v.submitted_by
             LEFT JOIN users r ON r.id = v.reviewed_by
             WHERE ' . implode(' AND ', $conditions) . "
             ORDER BY FIELD(v.status, 'pending', 'rejected', 'approved'), v.submitted_at DESC, v.id DESC
             LIMIT " . $limit,
            $params,
        );
    }

    /**
     * @return array{pending: int, approved: int, rejected: int, total: int}
     */
    public static function statusCounts(): array
    {
        $rows = Database::select('SELECT status, COUNT(*) AS total FROM community_verifications GROUP BY status');
        $counts = ['pending' => 0, 'approved' => 0, 'rejected' => 0, 'total' => 0];

        foreach ($rows as $row) {
            $key = (string) ($row['status'] ?? '');

            if (array_key_exists($key, $counts)) {
                $counts[$key] = (int) ($row['total'] ?? 0);
                $counts['total'] += (int) ($row['total'] ?? 0);
            }
        }

        return $counts;
    }
}
