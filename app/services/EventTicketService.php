<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Data tiket QR peserta event.
 *
 * Token QR diambil dari Event Pass yang masih aktif milik pendaftaran.
 * Tiket tidak pernah membuat token baru sehingga QR tetap terhubung dengan
 * mekanisme validasi check-in yang sudah berjalan.
 */
final class EventTicketService
{
    /**
     * Bangun data tiket untuk satu pendaftaran pada event tertentu.
     *
     * @return array{ok: bool, code?: string, message?: string, ticket?: array<string, mixed>}
     */
    public function build(int $eventId, int $registrationId): array
    {
        if ($eventId <= 0 || $registrationId <= 0) {
            return $this->error('not_found', 'Pendaftaran peserta tidak ditemukan.');
        }

        $row = Database::selectOne(
            "SELECT r.id AS registration_id,
                    r.status AS registration_status,
                    r.registered_at,
                    e.id AS event_id,
                    e.slug,
                    e.title AS event_title,
                    e.start_at,
                    e.end_at,
                    e.location_name,
                    e.address,
                    e.checkin_method,
                    e.event_status,
                    v.name AS village_name,
                    d.name AS district_name,
                    u.name AS participant_name,
                    p.id AS pass_id,
                    p.token_encrypted,
                    p.revoked_at AS pass_revoked_at
             FROM registrations r
             INNER JOIN events e ON e.id = r.event_id AND e.deleted_at IS NULL
             INNER JOIN users u ON u.id = r.user_id
             LEFT JOIN districts d ON d.id = e.district_id
             LEFT JOIN villages v ON v.id = e.village_id
             LEFT JOIN event_passes p ON p.registration_id = r.id
             WHERE r.id = ? AND r.event_id = ?
             LIMIT 1",
            [$registrationId, $eventId],
        );

        if ($row === null) {
            return $this->error('not_found', 'Pendaftaran peserta tidak ditemukan pada event ini.');
        }

        $method = EventPassService::normalizeMethod($row['checkin_method'] ?? EventPassService::METHOD_QR);

        if ($method !== EventPassService::METHOD_QR) {
            return $this->error('invalid_method', 'Event ini tidak memakai QR Code sehingga tidak memiliki tiket QR.');
        }

        $status = (string) ($row['registration_status'] ?? 'cancelled');

        if ($status === 'cancelled') {
            return $this->error('cancelled', 'Pendaftaran peserta sudah dibatalkan sehingga tiket QR tidak aktif.');
        }

        if ($status === 'checked_in') {
            return $this->error('already_checked_in', 'Peserta sudah check-in sehingga QR tiket sudah tidak berlaku.');
        }

        if ($status !== 'registered') {
            return $this->error('invalid_status', 'Status pendaftaran peserta tidak dapat dibuatkan tiket QR.');
        }

        if (empty($row['pass_id']) || $row['pass_revoked_at'] !== null) {
            return $this->error('pass_inactive', 'Event Pass peserta sudah tidak aktif.');
        }

        $token = (new EventPassService())->decryptToken(
            isset($row['token_encrypted']) ? (string) $row['token_encrypted'] : null,
        );

        if (!is_string($token) || preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
            return $this->error('pass_inactive', 'Token QR peserta tidak dapat dibaca. Minta peserta menghubungi penyelenggara.');
        }

        $address = trim((string) ($row['address'] ?? ''));
        $village = trim((string) ($row['village_name'] ?? ''));
        $district = trim((string) ($row['district_name'] ?? ''));
        $locationParts = [];

        if ($address !== '') {
            $locationParts[] = $address;
        }

        if ($village !== '') {
            $locationParts[] = 'Kel. ' . $village;
        }

        if ($district !== '') {
            $locationParts[] = 'Kec. ' . $district;
        }

        $slug = strtolower((string) ($row['slug'] ?? 'event'));
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', $slug), '-');

        if ($slug === '') {
            $slug = 'event';
        }

        $ticketCode = 'REG-' . str_pad((string) $registrationId, 6, '0', STR_PAD_LEFT);

        return [
            'ok' => true,
            'ticket' => [
                'token' => $token,
                'event_title' => (string) ($row['event_title'] ?? 'Event'),
                'event_start_label' => tanggal_indonesia(isset($row['start_at']) ? (string) $row['start_at'] : null, true),
                'event_end_label' => tanggal_indonesia(isset($row['end_at']) ? (string) $row['end_at'] : null, true),
                'location_name' => (string) ($row['location_name'] ?? '-'),
                'location_detail' => implode(', ', $locationParts),
                'participant_name' => (string) ($row['participant_name'] ?? 'Peserta'),
                'registration_id' => $registrationId,
                'ticket_code' => $ticketCode,
                'filename' => 'tiket-' . $slug . '-' . $registrationId . '.png',
            ],
        ];
    }

    /**
     * @return array{ok: false, code: string, message: string}
     */
    private function error(string $code, string $message): array
    {
        return [
            'ok' => false,
            'code' => $code,
            'message' => $message,
        ];
    }
}
