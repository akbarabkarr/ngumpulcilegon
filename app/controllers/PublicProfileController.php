<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Services\GlobalSearchService;

/**
 * Profil publik pengguna: hanya informasi publik yang aman ditampilkan
 * (nama, avatar, bio, kecamatan, peran penyelenggara, tanggal bergabung).
 * Email, Google ID, dan status akun tidak pernah ditampilkan.
 */
final class PublicProfileController extends UserController
{
    public function show(Request $request, string $id): Response
    {
        $viewer = Auth::user();

        if ($viewer === null) {
            return redirect('/', 302);
        }

        $userId = ctype_digit($id) ? (int) $id : 0;
        $row = $userId > 0
            ? Database::selectOne(
                'SELECT u.id, u.name, u.avatar, u.local_avatar, u.hide_google_avatar, u.bio, u.role, u.created_at,
                        d.name AS district_name,
                        (SELECT op.id FROM organizer_profiles op WHERE op.user_id = u.id LIMIT 1) AS organizer_profile_id,
                        (SELECT op.verification_status FROM organizer_profiles op WHERE op.user_id = u.id LIMIT 1) AS organizer_verification_status,
                        (SELECT op.organization_name FROM organizer_profiles op WHERE op.user_id = u.id LIMIT 1) AS organization_name
                 FROM users u
                 LEFT JOIN districts d ON d.id = u.district_id
                 WHERE u.id = ? AND u.deleted_at IS NULL AND u.status = \'active\'
                 LIMIT 1',
                [$userId],
            )
            : null;

        if ($row === null) {
            abort(404, 'Profil pengguna tidak ditemukan.');
        }

        $profile = (new GlobalSearchService())->presentUser($row);
        $profile['organization_name'] = (string) ($row['organization_name'] ?? '');
        $eventStats = Database::selectOne(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(e.end_at >= UTC_TIMESTAMP() AND e.event_status = 'approved'), 0) AS upcoming
             FROM events e
             WHERE e.user_id = ? AND e.deleted_at IS NULL AND e.event_status IN ('approved', 'completed')",
            [$userId],
        );

        return $this->page('user.pengguna-publik', 'cari', [
            'title' => $profile['name'] . ' — Profil Pengguna — ' . config('app.name'),
            'profile' => $profile,
            'eventStats' => [
                'total' => (int) ($eventStats['total'] ?? 0),
                'upcoming' => (int) ($eventStats['upcoming'] ?? 0),
            ],
            'isSelf' => (int) $viewer['id'] === $userId,
        ]);
    }
}
