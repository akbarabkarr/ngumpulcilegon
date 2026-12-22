<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Kontak penyelenggara untuk sebuah event.
 */
final class EventContact extends Model
{
    protected static string $table = 'event_contacts';

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function forEvent(int $eventId): array
    {
        return Database::select(
            'SELECT id, event_id, contact_type, contact_value, contact_url, display_order, created_at, updated_at
             FROM event_contacts
             WHERE event_id = ?
             ORDER BY display_order ASC, id ASC',
            [$eventId],
        );
    }

    /**
     * Ganti seluruh kontak event dengan daftar baru.
     *
     * Pemanggil bertanggung jawab membungkus operasi ini dalam transaksi
     * bersama perubahan data event.
     *
     * @param array<int, array{contact_type: string, contact_value: string, contact_url: string, display_order: int}> $contacts
     */
    public static function replaceForEvent(int $eventId, array $contacts): void
    {
        Database::execute('DELETE FROM event_contacts WHERE event_id = ?', [$eventId]);

        foreach ($contacts as $contact) {
            Database::execute(
                'INSERT INTO event_contacts (event_id, contact_type, contact_value, contact_url, display_order)
                 VALUES (?, ?, ?, ?, ?)',
                [
                    $eventId,
                    (string) $contact['contact_type'],
                    (string) $contact['contact_value'],
                    (string) $contact['contact_url'],
                    (int) $contact['display_order'],
                ],
            );
        }
    }

    public static function deleteForEvent(int $eventId): void
    {
        Database::execute('DELETE FROM event_contacts WHERE event_id = ?', [$eventId]);
    }
}
