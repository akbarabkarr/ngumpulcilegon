<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Riwayat pengajuan dan moderasi UMKM.
 *
 * Setiap pengajuan atau perubahan data yang dikirim pemilik membuat satu baris
 * dengan snapshot data yang diajukan. Admin meninjau baris ini.
 */
final class UmkmVerification extends Model
{
    protected static string $table = 'umkm_verifications';

    private const DETAIL_COLUMNS = "v.*,
        u.name AS umkm_name,
        u.slug AS umkm_slug,
        u.user_id AS umkm_user_id,
        u.status AS umkm_status,
        u.verification_status AS umkm_verification_status,
        u.logo AS umkm_logo,
        u.gallery AS umkm_gallery,
        u.description AS umkm_description,
        u.address AS umkm_address,
        u.opening_hours AS umkm_opening_hours,
        u.contact AS umkm_contact,
        u.whatsapp AS umkm_whatsapp,
        u.owner_name AS umkm_owner_name,
        u.supporting_evidence AS umkm_supporting_evidence,
        u.category_id AS umkm_category_id,
        u.district_id AS umkm_district_id,
        u.village_id AS umkm_village_id,
        u.latitude AS umkm_latitude,
        u.longitude AS umkm_longitude,
        uc.name AS category_name,
        uc.slug AS category_slug,
        uc.icon AS category_icon,
        d.name AS district_name,
        vv.name AS village_name,
        owner.name AS owner_name_account,
        owner.email AS owner_email,
        reviewer.name AS reviewer_name";

    private const DETAIL_JOINS = "FROM umkm_verifications v
        INNER JOIN umkm_profiles u ON u.id = v.umkm_id
        LEFT JOIN umkm_categories uc ON uc.id = u.category_id
        LEFT JOIN districts d ON d.id = u.district_id
        LEFT JOIN villages vv ON vv.id = u.village_id
        INNER JOIN users owner ON owner.id = u.user_id
        LEFT JOIN users reviewer ON reviewer.id = v.reviewed_by";

    /**
     * @return array<string, mixed>|null
     */
    public static function findDetailed(int $id): ?array
    {
        return Database::selectOne(
            'SELECT ' . self::DETAIL_COLUMNS . ' ' . self::DETAIL_JOINS . '
             WHERE v.id = ?
             LIMIT 1',
            [$id],
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function latestForUmkm(int $umkmId): ?array
    {
        return Database::selectOne(
            'SELECT v.*, r.name AS reviewer_name
             FROM umkm_verifications v
             LEFT JOIN users r ON r.id = v.reviewed_by
             WHERE v.umkm_id = ?
             ORDER BY v.submitted_at DESC, v.id DESC
             LIMIT 1',
            [$umkmId],
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function historyForUmkm(int $umkmId, int $limit = 20): array
    {
        $limit = max(1, min(100, $limit));

        return Database::select(
            'SELECT v.*, r.name AS reviewer_name
             FROM umkm_verifications v
             LEFT JOIN users r ON r.id = v.reviewed_by
             WHERE v.umkm_id = ?
             ORDER BY v.submitted_at DESC, v.id DESC
             LIMIT ' . $limit,
            [$umkmId],
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function forUmkm(int $umkmId, int $limit = 20): array
    {
        return self::historyForUmkm($umkmId, $limit);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function listForAdmin(string $status = '', string $search = '', int $limit = 200): array
    {
        $limit = max(1, min(400, $limit));
        $conditions = ['1 = 1'];
        $params = [];

        if (in_array($status, ['pending', 'under_review', 'needs_revision', 'approved', 'rejected'], true)) {
            $conditions[] = 'v.status = ?';
            $params[] = $status;
        }

        $search = trim($search);

        if ($search !== '') {
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search) . '%';
            $conditions[] = "(u.name LIKE ? ESCAPE '!' OR owner.name LIKE ? ESCAPE '!' OR owner.email LIKE ? ESCAPE '!')";
            array_push($params, $like, $like, $like);
        }

        return Database::select(
            'SELECT v.*,
                    u.name AS umkm_name,
                    u.slug AS umkm_slug,
                    u.status AS umkm_status,
                    u.verification_status AS umkm_verification_status,
                    u.category_id AS umkm_category_id,
                    uc.name AS category_name,
                    d.name AS district_name,
                    owner.name AS owner_name_account,
                    owner.email AS owner_email,
                    reviewer.name AS reviewer_name
             FROM umkm_verifications v
             INNER JOIN umkm_profiles u ON u.id = v.umkm_id
             LEFT JOIN umkm_categories uc ON uc.id = u.category_id
             LEFT JOIN districts d ON d.id = u.district_id
             INNER JOIN users owner ON owner.id = v.submitted_by
             LEFT JOIN users reviewer ON reviewer.id = v.reviewed_by
             WHERE ' . implode(' AND ', $conditions) . "
             ORDER BY FIELD(v.status, 'pending', 'under_review', 'needs_revision', 'rejected', 'approved'),
                      v.submitted_at DESC, v.id DESC
             LIMIT " . $limit,
            $params,
        );
    }

    /**
     * @return array{pending: int, under_review: int, needs_revision: int, approved: int, rejected: int, total: int}
     */
    public static function statusCounts(): array
    {
        $rows = Database::select('SELECT status, COUNT(*) AS total FROM umkm_verifications GROUP BY status');
        $counts = [
            'pending' => 0,
            'under_review' => 0,
            'needs_revision' => 0,
            'approved' => 0,
            'rejected' => 0,
            'total' => 0,
        ];

        foreach ($rows as $row) {
            $key = (string) ($row['status'] ?? '');

            if (array_key_exists($key, $counts)) {
                $counts[$key] = (int) ($row['total'] ?? 0);
                $counts['total'] += (int) ($row['total'] ?? 0);
            }
        }

        return $counts;
    }

    public static function queueCount(): int
    {
        $row = Database::selectOne(
            "SELECT COUNT(*) AS total FROM umkm_verifications WHERE status IN ('pending', 'under_review')",
        );

        return (int) ($row['total'] ?? 0);
    }
}
