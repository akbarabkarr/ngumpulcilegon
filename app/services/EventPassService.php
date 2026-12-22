<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use RuntimeException;
use Throwable;

/**
 * Penerbitan dan pencabutan Event Pass.
 *
 * - Acara dengan check-in QR: setiap pendaftaran aktif mendapat token acak 256-bit.
 * - Token diverifikasi lewat hash SHA-256; salinan terenkripsi dipakai untuk menampilkan QR.
 * - Acara tanpa QR: pass tidak dibuat dan tidak ada QR yang ditampilkan.
 */
final class EventPassService
{
    public const METHOD_QR = 'qr';

    public const METHOD_MANUAL = 'manual';

    public const METHODS = [self::METHOD_QR, self::METHOD_MANUAL];

    /**
     * @return array<string, array{label: string, short: string, description: string, icon: string}>
     */
    public static function methodMeta(): array
    {
        return [
            self::METHOD_QR => [
                'label' => 'QR Code (Event Pass)',
                'short' => 'QR Code',
                'description' => 'Setiap peserta yang berhasil mendaftar mendapat Event Pass berisi QR Code unik.',
                'icon' => 'qr-code',
            ],
            self::METHOD_MANUAL => [
                'label' => 'Tanpa QR Code (Verifikasi Manual)',
                'short' => 'Tanpa QR Code',
                'description' => 'Peserta menunjukkan identitas atau bukti pendaftaran untuk diverifikasi manual oleh penyelenggara.',
                'icon' => 'id-card',
            ],
        ];
    }

    public static function normalizeMethod(mixed $value): string
    {
        $method = is_string($value) ? trim($value) : '';

        return in_array($method, self::METHODS, true) ? $method : self::METHOD_QR;
    }

    public static function methodLabel(?string $method): string
    {
        $meta = self::methodMeta();
        $key = self::normalizeMethod($method);

        return (string) ($meta[$key]['short'] ?? 'QR Code');
    }

    public static function methodIcon(?string $method): string
    {
        $meta = self::methodMeta();
        $key = self::normalizeMethod($method);

        return (string) ($meta[$key]['icon'] ?? 'qr-code');
    }

    /**
     * Buat atau aktifkan kembali Event Pass untuk pendaftaran aktif.
     *
     * Harus dipanggil di dalam transaksi pendaftaran agar atomik dengan kuota.
     */
    public function issueForRegistration(int $registrationId): string
    {
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        $encrypted = $this->encryptToken($token);
        $now = gmdate('Y-m-d H:i:s');

        Database::execute(
            'INSERT INTO event_passes (registration_id, token_hash, token_encrypted, issued_at, revoked_at)
             VALUES (?, ?, ?, ?, NULL)
             ON DUPLICATE KEY UPDATE
                token_hash = VALUES(token_hash),
                token_encrypted = VALUES(token_encrypted),
                issued_at = VALUES(issued_at),
                revoked_at = NULL',
            [$registrationId, $hash, $encrypted, $now],
        );

        return $token;
    }

    /**
     * Nonaktifkan Event Pass milik sebuah pendaftaran.
     */
    public function revokeForRegistration(int $registrationId): int
    {
        return Database::execute(
            'UPDATE event_passes
             SET revoked_at = ?
             WHERE registration_id = ? AND revoked_at IS NULL',
            [gmdate('Y-m-d H:i:s'), $registrationId],
        );
    }

    /**
     * Nonaktifkan seluruh Event Pass aktif milik sebuah event.
     */
    public function revokeForEvent(int $eventId): int
    {
        try {
            return Database::execute(
                'UPDATE event_passes p
                 INNER JOIN registrations r ON r.id = p.registration_id
                 SET p.revoked_at = ?
                 WHERE r.event_id = ? AND p.revoked_at IS NULL',
                [gmdate('Y-m-d H:i:s'), $eventId],
            );
        } catch (Throwable $exception) {
            Logger::warning('Gagal menonaktifkan Event Pass event.', [
                'event_id' => $eventId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return 0;
        }
    }

    /**
     * Sesuaikan Event Pass saat metode check-in event diubah.
     *
     * - QR -> manual: seluruh pass aktif dinonaktifkan.
     * - manual -> QR: peserta aktif yang belum punya pass aktif dibuatkan pass.
     * - Hanya event yang bersangkutan yang disentuh.
     */
    public function syncForEvent(int $eventId, string $method): void
    {
        $method = self::normalizeMethod($method);

        if ($method === self::METHOD_MANUAL) {
            $this->revokeForEvent($eventId);

            return;
        }

        try {
            $rows = Database::select(
                "SELECT r.id
                 FROM registrations r
                 LEFT JOIN event_passes p ON p.registration_id = r.id AND p.revoked_at IS NULL
                 WHERE r.event_id = ?
                   AND r.status = 'registered'
                   AND p.id IS NULL",
                [$eventId],
            );

            foreach ($rows as $row) {
                try {
                    $this->issueForRegistration((int) $row['id']);
                } catch (Throwable $exception) {
                    Logger::warning('Gagal menerbitkan Event Pass peserta.', [
                        'event_id' => $eventId,
                        'registration_id' => (int) $row['id'],
                        'exception' => $exception::class,
                        'message' => $exception->getMessage(),
                    ]);
                }
            }
        } catch (Throwable $exception) {
            Logger::warning('Gagal sinkronisasi Event Pass event.', [
                'event_id' => $eventId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * Ambil token asli dari salinan terenkripsi (untuk pemilik pendaftaran).
     */
    public function decryptToken(?string $encrypted): ?string
    {
        if (!is_string($encrypted) || $encrypted === '') {
            return null;
        }

        $raw = base64_decode($encrypted, true);

        if ($raw === false || strlen($raw) < 29) {
            return null;
        }

        $iv = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $cipher = substr($raw, 28);

        $plain = openssl_decrypt($cipher, 'aes-256-gcm', $this->key(), OPENSSL_RAW_DATA, $iv, $tag);

        return is_string($plain) && $plain !== '' ? $plain : null;
    }

    private function encryptToken(string $token): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($token, 'aes-256-gcm', $this->key(), OPENSSL_RAW_DATA, $iv, $tag);

        if (!is_string($cipher)) {
            throw new RuntimeException('Event Pass gagal dienkripsi.');
        }

        return base64_encode($iv . $tag . $cipher);
    }

    private function key(): string
    {
        $secret = (string) config('app.pass_key', '');

        if ($secret === '') {
            $secret = (string) config('oauth.google.client_secret', 'ngumpulcilegon-event-pass');
        }

        return hash('sha256', $secret, true);
    }
}
