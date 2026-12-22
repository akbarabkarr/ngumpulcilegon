<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Data ringkasan profil dan aktivitas pengguna.
 */
final class ProfileService
{
    /**
     * @return array{
     *     joined_at: ?string,
     *     stats: array{events_created: int, events_joined: int, attendances: int, saved_events: int},
     *     organizer: ?array<string, mixed>
     * }
     */
    public function summary(int $userId): array
    {
        $userRow = Database::selectOne(
            'SELECT created_at FROM users WHERE id = ? LIMIT 1',
            [$userId],
        );

        $eventsCreated = Database::selectOne(
            'SELECT COUNT(*) AS total FROM events WHERE user_id = ? AND deleted_at IS NULL',
            [$userId],
        );

        $eventsJoined = Database::selectOne(
            "SELECT COUNT(*) AS total
             FROM registrations r
             INNER JOIN events e ON e.id = r.event_id
             WHERE r.user_id = ?
               AND r.status IN ('registered', 'checked_in')
               AND e.deleted_at IS NULL",
            [$userId],
        );

        $attendances = Database::selectOne(
            "SELECT COUNT(*) AS total
             FROM registrations
             WHERE user_id = ? AND status = 'checked_in'",
            [$userId],
        );

        $savedEvents = Database::selectOne(
            'SELECT COUNT(*) AS total
             FROM saved_events s
             INNER JOIN events e ON e.id = s.event_id
             WHERE s.user_id = ? AND e.deleted_at IS NULL',
            [$userId],
        );

        $organizerRow = Database::selectOne(
            'SELECT p.id, p.organization_name, p.organization_type, p.description, p.contact,
                    p.district_id, p.verification_status, p.reputation_status,
                    d.name AS district_name
             FROM organizer_profiles p
             LEFT JOIN districts d ON d.id = p.district_id
             WHERE p.user_id = ?
             LIMIT 1',
            [$userId],
        );

        $organizer = null;

        if ($organizerRow !== null) {
            $latestVerification = Database::selectOne(
                'SELECT id, status, review_note, submitted_at, reviewed_at
                 FROM organizer_verifications
                 WHERE organizer_profile_id = ?
                 ORDER BY submitted_at DESC, id DESC
                 LIMIT 1',
                [(int) $organizerRow['id']],
            );

            $organizer = array_merge($organizerRow, [
                'latest_verification' => $latestVerification,
            ]);
        }

        return [
            'joined_at' => isset($userRow['created_at']) ? (string) $userRow['created_at'] : null,
            'stats' => [
                'events_created' => (int) ($eventsCreated['total'] ?? 0),
                'events_joined' => (int) ($eventsJoined['total'] ?? 0),
                'attendances' => (int) ($attendances['total'] ?? 0),
                'saved_events' => (int) ($savedEvents['total'] ?? 0),
            ],
            'organizer' => $organizer,
        ];
    }

    /**
     * Aktivitas peserta yang dikelompokkan:
     * - akan_datang: pendaftaran aktif untuk event yang belum mulai
     * - berlangsung: pendaftaran aktif untuk event yang sedang berlangsung
     * - riwayat: event selesai/batal atau pendaftaran dibatalkan
     * - kehadiran: pendaftaran dengan status checked_in
     *
     * @return array{
     *     akan_datang: array<int, array<string, mixed>>,
     *     berlangsung: array<int, array<string, mixed>>,
     *     riwayat: array<int, array<string, mixed>>,
     *     kehadiran: array<int, array<string, mixed>>,
     *     counts: array{akan_datang: int, berlangsung: int, riwayat: int, kehadiran: int}
     * }
     */
    public function activity(int $userId, int $limit = 100): array
    {
        $limit = max(1, min(150, $limit));

        $rows = Database::select(
            "SELECT r.id,
                    r.status AS registration_status,
                    r.registered_at,
                    r.checked_in_at,
                    r.cancelled_at,
                    e.id AS event_id,
                    e.title,
                    e.slug,
                    e.poster,
                    e.start_at,
                    e.end_at,
                    e.event_status,
                    e.checkin_method,
                    e.location_name,
                    d.name AS district_name
             FROM registrations r
             INNER JOIN events e ON e.id = r.event_id
             LEFT JOIN districts d ON d.id = e.district_id
             WHERE r.user_id = ?
               AND e.deleted_at IS NULL
             ORDER BY e.start_at DESC, r.id DESC
             LIMIT " . $limit,
            [$userId],
        );

        $now = gmdate('Y-m-d H:i:s');
        $groups = [
            'akan_datang' => [],
            'berlangsung' => [],
            'riwayat' => [],
            'kehadiran' => [],
        ];

        foreach ($rows as $row) {
            $registrationStatus = (string) ($row['registration_status'] ?? '');
            $eventStatus = (string) ($row['event_status'] ?? '');
            $startAt = (string) ($row['start_at'] ?? '');
            $endAt = (string) ($row['end_at'] ?? '');

            if ($registrationStatus === 'checked_in') {
                $groups['kehadiran'][] = $row;
            }

            if ($registrationStatus === 'cancelled') {
                $groups['riwayat'][] = $row;

                continue;
            }

            if (in_array($eventStatus, ['cancelled', 'completed', 'rejected', 'draft'], true) || ($endAt !== '' && $endAt <= $now)) {
                $groups['riwayat'][] = $row;

                continue;
            }

            if ($startAt !== '' && $startAt > $now) {
                $groups['akan_datang'][] = $row;

                continue;
            }

            if ($startAt !== '' && $startAt <= $now && ($endAt === '' || $endAt >= $now) && $eventStatus === 'approved') {
                $groups['berlangsung'][] = $row;

                continue;
            }

            $groups['riwayat'][] = $row;
        }

        usort($groups['kehadiran'], static function (array $a, array $b): int {
            return strcmp((string) ($b['checked_in_at'] ?? ''), (string) ($a['checked_in_at'] ?? ''));
        });

        // Riwayat diurutkan dari kegiatan terbaru.
        usort($groups['riwayat'], static function (array $a, array $b): int {
            return strcmp((string) ($b['start_at'] ?? ''), (string) ($a['start_at'] ?? ''));
        });

        // Akan datang diurutkan dari kegiatan terdekat.
        usort($groups['akan_datang'], static function (array $a, array $b): int {
            return strcmp((string) ($a['start_at'] ?? ''), (string) ($b['start_at'] ?? ''));
        });

        return [
            'akan_datang' => $groups['akan_datang'],
            'berlangsung' => $groups['berlangsung'],
            'riwayat' => $groups['riwayat'],
            'kehadiran' => $groups['kehadiran'],
            'counts' => [
                'akan_datang' => count($groups['akan_datang']),
                'berlangsung' => count($groups['berlangsung']),
                'riwayat' => count($groups['riwayat']),
                'kehadiran' => count($groups['kehadiran']),
            ],
        ];
    }

    /**
     * Event yang diikuti pengguna (pendaftaran aktif atau sudah hadir).
     *
     * @return array<int, array<string, mixed>>
     */
    public function registrations(int $userId, int $limit = 20): array
    {
        $limit = max(1, min(50, $limit));

        return Database::select(
            "SELECT r.id,
                    r.status AS registration_status,
                    r.registered_at,
                    r.checked_in_at,
                    r.cancelled_at,
                    e.title,
                    e.slug,
                    e.poster,
                    e.start_at,
                    e.end_at,
                    e.event_status,
                    e.checkin_method,
                    e.location_name,
                    d.name AS district_name
             FROM registrations r
             INNER JOIN events e ON e.id = r.event_id
             LEFT JOIN districts d ON d.id = e.district_id
             WHERE r.user_id = ?
               AND e.deleted_at IS NULL
             ORDER BY e.start_at DESC
             LIMIT " . $limit,
            [$userId],
        );
    }

    /**
     * Event yang dibuat pengguna.
     *
     * @return array<int, array<string, mixed>>
     */
    public function createdEvents(int $userId, int $limit = 20): array
    {
        $limit = max(1, min(50, $limit));

        return Database::select(
            'SELECT e.id,
                    e.title,
                    e.slug,
                    e.event_status,
                    e.start_at,
                    e.location_name,
                    d.name AS district_name
             FROM events e
             LEFT JOIN districts d ON d.id = e.district_id
             WHERE e.user_id = ? AND e.deleted_at IS NULL
             ORDER BY e.created_at DESC
             LIMIT ' . $limit,
            [$userId],
        );
    }

    /**
     * Event yang disimpan pengguna.
     *
     * @return array<int, array<string, mixed>>
     */
    public function savedEvents(int $userId, int $limit = 20): array
    {
        $limit = max(1, min(50, $limit));

        return Database::select(
            'SELECT e.id,
                    e.title,
                    e.event_status,
                    e.start_at,
                    e.location_name,
                    d.name AS district_name,
                    s.created_at AS saved_at
             FROM saved_events s
             INNER JOIN events e ON e.id = s.event_id
             LEFT JOIN districts d ON d.id = e.district_id
             WHERE s.user_id = ? AND e.deleted_at IS NULL
             ORDER BY s.created_at DESC
             LIMIT ' . $limit,
            [$userId],
        );
    }
}
