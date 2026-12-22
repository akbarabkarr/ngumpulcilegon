<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Profil penyelenggara (bukan role database).
 *
 * Keberadaan profil dan status verifikasi bersifat opsional: pengguna tetap
 * dapat membuat event tanpa memiliki profil atau verifikasi.
 */
final class OrganizerProfile extends Model
{
    protected static string $table = 'organizer_profiles';

    /**
     * @return array<string, mixed>|null
     */
    public static function findByUserId(int $userId): ?array
    {
        return Database::selectOne(
            'SELECT p.*, d.name AS district_name
             FROM organizer_profiles p
             LEFT JOIN districts d ON d.id = p.district_id
             WHERE p.user_id = ?
             LIMIT 1',
            [$userId],
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findDetailed(int $id): ?array
    {
        return Database::selectOne(
            'SELECT p.*,
                    d.name AS district_name,
                    u.name AS owner_name,
                    u.email AS owner_email,
                    u.avatar AS owner_avatar,
                    u.status AS owner_status
             FROM organizer_profiles p
             INNER JOIN users u ON u.id = p.user_id
             LEFT JOIN districts d ON d.id = p.district_id
             WHERE p.id = ?
             LIMIT 1',
            [$id],
        );
    }

    public static function updateVerificationStatus(int $profileId, string $status): bool
    {
        return Database::execute(
            'UPDATE organizer_profiles SET verification_status = ? WHERE id = ?',
            [$status, $profileId],
        ) > 0;
    }

    public static function pendingCount(): int
    {
        $row = Database::selectOne(
            "SELECT COUNT(*) AS total FROM organizer_profiles WHERE verification_status = 'pending'",
        );

        return (int) ($row['total'] ?? 0);
    }

    /**
     * Profil penyelenggara untuk halaman publik (berisi data yang memang publik).
     *
     * @return array<string, mixed>|null
     */
    public static function findPublicDetailed(int $id): ?array
    {
        return Database::selectOne(
            'SELECT p.id,
                    p.user_id,
                    p.organization_name,
                    p.organization_type,
                    p.description,
                    p.contact,
                    p.district_id,
                    p.verification_status,
                    p.reputation_status,
                    p.created_at,
                    d.name AS district_name,
                    u.name AS owner_name,
                    u.avatar AS owner_avatar,
                    u.status AS owner_status
             FROM organizer_profiles p
             INNER JOIN users u ON u.id = p.user_id
             LEFT JOIN districts d ON d.id = p.district_id
             WHERE p.id = ? AND u.deleted_at IS NULL
             LIMIT 1',
            [$id],
        );
    }

    /**
     * Event yang pernah diterbitkan penyelenggara (publik, tidak dihapus).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function publicEvents(int $userId, int $limit = 12): array
    {
        $limit = max(1, min(50, $limit));

        return Database::select(
            "SELECT e.id,
                    e.title,
                    e.slug,
                    e.poster,
                    e.start_at,
                    e.end_at,
                    e.location_name,
                    e.event_status,
                    c.name AS category_name,
                    c.icon AS category_icon,
                    d.name AS district_name
             FROM events e
             LEFT JOIN categories c ON c.id = e.category_id
             LEFT JOIN districts d ON d.id = e.district_id
             WHERE e.user_id = ?
               AND e.deleted_at IS NULL
               AND e.event_status IN ('approved', 'completed')
             ORDER BY e.start_at DESC, e.id DESC
             LIMIT " . $limit,
            [$userId],
        );
    }

    /**
     * Profil penyelenggara untuk dropdown target laporan admin (bila diperlukan).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listVerified(int $limit = 100): array
    {
        $limit = max(1, min(500, $limit));

        return Database::select(
            "SELECT p.id, p.user_id, p.organization_name, u.name AS owner_name
             FROM organizer_profiles p
             INNER JOIN users u ON u.id = p.user_id
             WHERE p.verification_status = 'approved' AND u.deleted_at IS NULL
             ORDER BY p.organization_name ASC
             LIMIT " . $limit,
        );
    }
}
