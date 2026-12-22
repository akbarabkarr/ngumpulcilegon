<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Pendaftaran peserta event (Gue Ikut / Event Pass).
 *
 * Status: registered, checked_in, cancelled.
 */
final class Registration extends Model
{
    protected static string $table = 'registrations';

    /**
     * @return array<string, mixed>|null
     */
    public static function findForUserEvent(int $eventId, int $userId): ?array
    {
        return Database::selectOne(
            'SELECT id, event_id, user_id, status, registered_at, cancelled_at, checked_in_at
             FROM registrations
             WHERE event_id = ? AND user_id = ?
             LIMIT 1',
            [$eventId, $userId],
        );
    }

    /**
     * Detail pendaftaran milik pengguna beserta data event dan Event Pass.
     *
     * @return array<string, mixed>|null
     */
    public static function findDetailedForUser(int $registrationId, int $userId): ?array
    {
        return Database::selectOne(
            'SELECT r.id,
                    r.event_id,
                    r.user_id,
                    r.status,
                    r.registered_at,
                    r.cancelled_at,
                    r.checked_in_at,
                    e.slug,
                    e.title,
                    e.poster,
                    e.event_status,
                    e.registration_status,
                    e.start_at,
                    e.end_at,
                    e.registration_deadline,
                    e.location_name,
                    e.address,
                    e.district_id,
                    e.checkin_method,
                    e.price_type,
                    e.price,
                    e.quota,
                    e.participant_terms,
                    e.additional_info,
                    e.contact AS organizer_contact,
                    c.name AS category_name,
                    c.icon AS category_icon,
                    d.name AS district_name,
                    u.name AS organizer_name,
                    u.email AS organizer_email,
                    (SELECT op.id FROM organizer_profiles op WHERE op.user_id = e.user_id LIMIT 1) AS organizer_profile_id,
                    (SELECT op.verification_status FROM organizer_profiles op WHERE op.user_id = e.user_id LIMIT 1) AS organizer_verification_status,
                    p.id AS pass_id,
                    p.token_hash AS pass_token_hash,
                    p.token_encrypted AS pass_token_encrypted,
                    p.issued_at AS pass_issued_at,
                    p.revoked_at AS pass_revoked_at
             FROM registrations r
             INNER JOIN events e ON e.id = r.event_id
             LEFT JOIN categories c ON c.id = e.category_id
             LEFT JOIN districts d ON d.id = e.district_id
             LEFT JOIN users u ON u.id = e.user_id
             LEFT JOIN event_passes p ON p.registration_id = r.id
             WHERE r.id = ? AND r.user_id = ?
             LIMIT 1',
            [$registrationId, $userId],
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function activeRowsForEvent(int $eventId, bool $lock = false): array
    {
        $sql = "SELECT id
                FROM registrations
                WHERE event_id = ? AND status IN ('registered', 'checked_in')";

        if ($lock) {
            $sql .= ' FOR UPDATE';
        }

        return Database::select($sql, [$eventId]);
    }

    /**
     * Statistik kehadiran peserta sebuah event.
     *
     * registered = peserta aktif (belum hadir + sudah hadir).
     *
     * @return array{registered: int, checked_in: int, not_checked_in: int, cancelled: int}
     */
    public static function statsForEvent(int $eventId): array
    {
        $row = Database::selectOne(
            "SELECT COALESCE(SUM(status IN ('registered', 'checked_in')), 0) AS registered,
                    COALESCE(SUM(status = 'checked_in'), 0) AS checked_in,
                    COALESCE(SUM(status = 'registered'), 0) AS not_checked_in,
                    COALESCE(SUM(status = 'cancelled'), 0) AS cancelled
             FROM registrations
             WHERE event_id = ?",
            [$eventId],
        );

        return [
            'registered' => (int) ($row['registered'] ?? 0),
            'checked_in' => (int) ($row['checked_in'] ?? 0),
            'not_checked_in' => (int) ($row['not_checked_in'] ?? 0),
            'cancelled' => (int) ($row['cancelled'] ?? 0),
        ];
    }

    /**
     * Peserta event untuk halaman pengelolaan penyelenggara/admin.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function forEventManagement(
        int $eventId,
        string $search = '',
        string $status = '',
        int $limit = 20,
        int $offset = 0,
    ): array {
        $params = [];
        $where = self::managementWhere($eventId, $search, $status, $params);
        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);

        return Database::select(
            "SELECT r.id,
                    r.event_id,
                    r.user_id,
                    r.status,
                    r.registered_at,
                    r.cancelled_at,
                    r.checked_in_at,
                    u.name,
                    u.email,
                    u.avatar,
                    u.local_avatar,
                    u.hide_google_avatar,
                    d.name AS district_name
             FROM registrations r
             INNER JOIN users u ON u.id = r.user_id
             LEFT JOIN districts d ON d.id = u.district_id
             WHERE " . $where . "
             ORDER BY CASE r.status
                          WHEN 'registered' THEN 0
                          WHEN 'checked_in' THEN 1
                          ELSE 2
                      END ASC,
                      r.registered_at DESC,
                      r.id DESC
             LIMIT " . $limit . ' OFFSET ' . $offset,
            $params,
        );
    }

    /**
     * Jumlah peserta event yang sesuai filter pengelolaan.
     */
    public static function countForEventManagement(int $eventId, string $search = '', string $status = ''): int
    {
        $params = [];
        $where = self::managementWhere($eventId, $search, $status, $params);

        $row = Database::selectOne(
            'SELECT COUNT(*) AS total
             FROM registrations r
             INNER JOIN users u ON u.id = r.user_id
             WHERE ' . $where,
            $params,
        );

        return (int) ($row['total'] ?? 0);
    }

    /**
     * Detail satu peserta dalam konteks event tertentu.
     *
     * @return array<string, mixed>|null
     */
    public static function findParticipant(int $eventId, int $registrationId): ?array
    {
        return Database::selectOne(
            'SELECT r.id,
                    r.event_id,
                    r.user_id,
                    r.status,
                    r.registered_at,
                    r.cancelled_at,
                    r.checked_in_at,
                    u.name,
                    u.email,
                    u.avatar,
                    u.local_avatar,
                    u.hide_google_avatar,
                    d.name AS district_name
             FROM registrations r
             INNER JOIN users u ON u.id = r.user_id
             LEFT JOIN districts d ON d.id = u.district_id
             WHERE r.event_id = ? AND r.id = ?
             LIMIT 1',
            [$eventId, $registrationId],
        );
    }

    /**
     * @param array<int, mixed> $params
     */
    private static function managementWhere(int $eventId, string $search, string $status, array &$params): string
    {
        $conditions = ['r.event_id = ?'];
        $params[] = $eventId;

        if (in_array($status, ['registered', 'checked_in', 'cancelled'], true)) {
            $conditions[] = 'r.status = ?';
            $params[] = $status;
        }

        $search = trim($search);

        if ($search !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
            $conditions[] = "(u.name LIKE ? ESCAPE '\\\\' OR u.email LIKE ? ESCAPE '\\\\' OR CAST(r.id AS CHAR) = ?)";
            $params[] = $like;
            $params[] = $like;
            $params[] = ltrim($search, '#');
        }

        return implode(' AND ', $conditions);
    }
}
