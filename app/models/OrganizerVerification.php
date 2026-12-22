<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Pengajuan verifikasi penyelenggara (riwayat pengajuan dan peninjauan admin).
 */
final class OrganizerVerification extends Model
{
    protected static string $table = 'organizer_verifications';

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function forProfile(int $profileId, int $limit = 20): array
    {
        $limit = max(1, min(100, $limit));

        return Database::select(
            'SELECT v.*, r.name AS reviewer_name
             FROM organizer_verifications v
             LEFT JOIN users r ON r.id = v.reviewed_by
             WHERE v.organizer_profile_id = ?
             ORDER BY v.submitted_at DESC, v.id DESC
             LIMIT ' . $limit,
            [$profileId],
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function pendingForProfile(int $profileId): ?array
    {
        return Database::selectOne(
            "SELECT * FROM organizer_verifications
             WHERE organizer_profile_id = ? AND status = 'pending'
             ORDER BY submitted_at DESC, id DESC
             LIMIT 1",
            [$profileId],
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function latestForProfile(int $profileId): ?array
    {
        return Database::selectOne(
            'SELECT v.*, r.name AS reviewer_name
             FROM organizer_verifications v
             LEFT JOIN users r ON r.id = v.reviewed_by
             WHERE v.organizer_profile_id = ?
             ORDER BY v.submitted_at DESC, v.id DESC
             LIMIT 1',
            [$profileId],
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findDetailed(int $id): ?array
    {
        return Database::selectOne(
            'SELECT v.*,
                    p.user_id,
                    p.organization_name,
                    p.organization_type,
                    p.description AS organization_description,
                    p.contact AS organization_contact,
                    p.district_id,
                    p.verification_status AS profile_verification_status,
                    p.reputation_status,
                    d.name AS district_name,
                    u.name AS owner_name,
                    u.email AS owner_email,
                    u.avatar AS owner_avatar,
                    u.status AS owner_status,
                    u.created_at AS owner_created_at,
                    r.name AS reviewer_name
             FROM organizer_verifications v
             INNER JOIN organizer_profiles p ON p.id = v.organizer_profile_id
             INNER JOIN users u ON u.id = p.user_id
             LEFT JOIN districts d ON d.id = p.district_id
             LEFT JOIN users r ON r.id = v.reviewed_by
             WHERE v.id = ?
             LIMIT 1',
            [$id],
        );
    }

    /**
     * Daftar pengajuan untuk admin dengan filter status dan pencarian.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listForAdmin(string $status = '', string $search = '', int $limit = 150): array
    {
        $limit = max(1, min(300, $limit));
        $conditions = ['1 = 1'];
        $params = [];

        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $conditions[] = 'v.status = ?';
            $params[] = $status;
        }

        $search = trim($search);

        if ($search !== '') {
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search) . '%';
            $conditions[] = "(p.organization_name LIKE ? ESCAPE '!' OR u.name LIKE ? ESCAPE '!' OR u.email LIKE ? ESCAPE '!')";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        return Database::select(
            'SELECT v.*,
                    p.user_id,
                    p.organization_name,
                    p.organization_type,
                    p.verification_status AS profile_verification_status,
                    u.name AS owner_name,
                    u.email AS owner_email,
                    u.avatar AS owner_avatar,
                    d.name AS district_name,
                    r.name AS reviewer_name
             FROM organizer_verifications v
             INNER JOIN organizer_profiles p ON p.id = v.organizer_profile_id
             INNER JOIN users u ON u.id = p.user_id
             LEFT JOIN districts d ON d.id = p.district_id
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
        $rows = Database::select('SELECT status, COUNT(*) AS total FROM organizer_verifications GROUP BY status');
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
