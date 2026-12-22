<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Validasi dan normalisasi kontak penyelenggara multi-platform.
 *
 * Semua URL redirect dibangun di backend dari nilai yang sudah divalidasi,
 * bukan dari URL mentah kiriman pengguna.
 */
final class EventContactService
{
    public const MAX_CONTACTS = 10;

    /**
     * @return array<string, array{label: string, icon: string, action: string, placeholder: string}>
     */
    public static function types(): array
    {
        return [
            'email' => [
                'label' => 'Email',
                'icon' => 'mail',
                'action' => 'Kirim Email',
                'placeholder' => 'contoh@email.com',
            ],
            'whatsapp' => [
                'label' => 'WhatsApp',
                'icon' => 'message-circle',
                'action' => 'Hubungi',
                'placeholder' => '081234567890 atau +6281234567890',
            ],
            'phone' => [
                'label' => 'Nomor Telepon',
                'icon' => 'phone',
                'action' => 'Telepon',
                'placeholder' => '081234567890',
            ],
            'instagram' => [
                'label' => 'Instagram',
                'icon' => 'instagram',
                'action' => 'Buka Profil',
                'placeholder' => '@username atau URL profil Instagram',
            ],
            'tiktok' => [
                'label' => 'TikTok',
                'icon' => 'music-2',
                'action' => 'Buka Profil',
                'placeholder' => '@username atau URL profil TikTok',
            ],
            'facebook' => [
                'label' => 'Facebook',
                'icon' => 'facebook',
                'action' => 'Buka Profil',
                'placeholder' => 'username atau URL halaman Facebook',
            ],
            'x' => [
                'label' => 'X',
                'icon' => 'x',
                'action' => 'Buka Profil',
                'placeholder' => '@username atau URL profil X',
            ],
            'youtube' => [
                'label' => 'YouTube',
                'icon' => 'youtube',
                'action' => 'Buka Channel',
                'placeholder' => '@channel atau URL channel YouTube',
            ],
            'website' => [
                'label' => 'Website',
                'icon' => 'globe',
                'action' => 'Kunjungi',
                'placeholder' => 'https://contoh.com atau contoh.com',
            ],
        ];
    }

    /**
     * @return array<string, array{label: string, icon: string, action: string, placeholder: string}>
     */
    public static function typeMeta(): array
    {
        return self::types();
    }

    public static function typeLabel(string $type): string
    {
        $types = self::types();

        return isset($types[$type]) ? (string) $types[$type]['label'] : ucfirst($type);
    }

    /**
     * Validasi daftar kontak dari input form.
     *
     * @param mixed $rawRows Array baris dengan kunci type dan value.
     * @return array{valid: bool, contacts: array<int, array{contact_type: string, contact_value: string, contact_url: string, display_order: int}>, errors: array<string, string>}
     */
    public function validate(mixed $rawRows): array
    {
        $rows = is_array($rawRows) ? array_values($rawRows) : [];
        $contacts = [];
        $errors = [];
        $order = 0;

        foreach ($rows as $index => $row) {
            if (!is_array($row)) {
                continue;
            }

            $type = isset($row['type']) && is_scalar($row['type']) ? strtolower(trim((string) $row['type'])) : '';
            $value = isset($row['value']) && is_scalar($row['value']) ? trim((string) $row['value']) : '';
            $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

            if ($type === '' && $value === '') {
                continue;
            }

            if ($type === '') {
                $errors['contacts_' . $index . '_type'] = 'Pilih kategori kontak.';
                continue;
            }

            if (!array_key_exists($type, self::types())) {
                $errors['contacts_' . $index . '_type'] = 'Kategori kontak tidak valid.';
                continue;
            }

            if ($value === '') {
                $errors['contacts_' . $index . '_value'] = 'Nilai kontak wajib diisi.';
                continue;
            }

            if (preg_match('/[\x00-\x1F\x7F]/u', $value) === 1) {
                $errors['contacts_' . $index . '_value'] = 'Nilai kontak mengandung karakter yang tidak diizinkan.';
                continue;
            }

            if (mb_strlen($value) > 255) {
                $errors['contacts_' . $index . '_value'] = 'Nilai kontak maksimal 255 karakter.';
                continue;
            }

            $normalized = $this->normalize($type, $value);

            if ($normalized === null) {
                $errors['contacts_' . $index . '_value'] = $this->errorMessage($type);
                continue;
            }

            if (count($contacts) >= self::MAX_CONTACTS) {
                $errors['contacts'] = 'Maksimal ' . self::MAX_CONTACTS . ' kontak untuk satu event.';
                break;
            }

            $contacts[] = [
                'contact_type' => $type,
                'contact_value' => $normalized['value'],
                'contact_url' => $normalized['url'],
                'display_order' => $order++,
            ];
        }

        return [
            'valid' => $errors === [],
            'contacts' => $contacts,
            'errors' => $errors,
        ];
    }

    /**
     * @return array{value: string, url: string}|null
     */
    private function normalize(string $type, string $raw): ?array
    {
        return match ($type) {
            'email' => $this->normalizeEmail($raw),
            'whatsapp' => $this->normalizeWhatsApp($raw),
            'phone' => $this->normalizePhone($raw),
            'instagram' => $this->normalizeInstagram($raw),
            'tiktok' => $this->normalizeTikTok($raw),
            'facebook' => $this->normalizeFacebook($raw),
            'x' => $this->normalizeX($raw),
            'youtube' => $this->normalizeYouTube($raw),
            'website' => $this->normalizeWebsite($raw),
            default => null,
        };
    }

    private function errorMessage(string $type): string
    {
        return match ($type) {
            'email' => 'Format email tidak valid.',
            'whatsapp' => 'Nomor WhatsApp tidak valid. Gunakan nomor 8–15 digit.',
            'phone' => 'Nomor telepon tidak valid. Gunakan 7–15 digit angka.',
            'instagram' => 'Username atau URL profil Instagram tidak valid.',
            'tiktok' => 'Username atau URL profil TikTok tidak valid.',
            'facebook' => 'Username atau URL halaman Facebook tidak valid.',
            'x' => 'Username atau URL profil X tidak valid.',
            'youtube' => 'URL channel atau handle YouTube tidak valid.',
            'website' => 'URL website tidak valid. Gunakan alamat http atau https.',
            default => 'Kontak tidak valid.',
        };
    }

    /**
     * @return array{value: string, url: string}|null
     */
    private function normalizeEmail(string $raw): ?array
    {
        $email = trim($raw);

        if (mb_strlen($email) > 190 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return null;
        }

        if (str_contains($email, "\r") || str_contains($email, "\n")) {
            return null;
        }

        return [
            'value' => $email,
            'url' => 'mailto:' . $email,
        ];
    }

    /**
     * @return array{value: string, url: string}|null
     */
    private function normalizeWhatsApp(string $raw): ?array
    {
        $cleaned = preg_replace('/[\s\-().]/', '', $raw) ?? '';

        if ($cleaned === '' || preg_match('/[^0-9+]/', $cleaned) === 1) {
            return null;
        }

        if (str_starts_with($cleaned, '00')) {
            $cleaned = '+' . substr($cleaned, 2);
        }

        $hasPlus = str_starts_with($cleaned, '+');
        $digits = ltrim($cleaned, '+');

        if ($digits === '' || !ctype_digit($digits)) {
            return null;
        }

        if (!$hasPlus) {
            if (str_starts_with($digits, '0')) {
                $digits = '62' . substr($digits, 1);
            } elseif (str_starts_with($digits, '8')) {
                $digits = '62' . $digits;
            }
        }

        if (strlen($digits) < 8 || strlen($digits) > 15 || str_starts_with($digits, '0')) {
            return null;
        }

        return [
            'value' => '+' . $digits,
            'url' => 'https://wa.me/' . $digits,
        ];
    }

    /**
     * @return array{value: string, url: string}|null
     */
    private function normalizePhone(string $raw): ?array
    {
        $cleaned = trim($raw);

        if (preg_match('/^\+?[0-9\-\s().]+$/', $cleaned) !== 1) {
            return null;
        }

        $hasPlus = str_starts_with($cleaned, '+');
        $digits = preg_replace('/\D/', '', $cleaned) ?? '';

        if (strlen($digits) < 7 || strlen($digits) > 15) {
            return null;
        }

        $normalizedDigits = $hasPlus ? '+' . $digits : $digits;

        return [
            'value' => $normalizedDigits,
            'url' => 'tel:' . $normalizedDigits,
        ];
    }

    /**
     * @return array{value: string, url: string}|null
     */
    private function normalizeInstagram(string $raw): ?array
    {
        $handle = $this->extractHandle($raw, ['instagram.com', 'www.instagram.com', 'instagr.am'], ['[A-Za-z0-9._]', 30]);

        if ($handle === null) {
            return null;
        }

        return [
            'value' => '@' . $handle,
            'url' => 'https://www.instagram.com/' . $handle,
        ];
    }

    /**
     * @return array{value: string, url: string}|null
     */
    private function normalizeTikTok(string $raw): ?array
    {
        $handle = $this->extractHandle($raw, ['tiktok.com', 'www.tiktok.com', 'm.tiktok.com'], ['[A-Za-z0-9._]', 24]);

        if ($handle === null) {
            return null;
        }

        return [
            'value' => '@' . $handle,
            'url' => 'https://www.tiktok.com/@' . $handle,
        ];
    }

    /**
     * @return array{value: string, url: string}|null
     */
    private function normalizeFacebook(string $raw): ?array
    {
        $raw = trim($raw);

        if ($raw === '') {
            return null;
        }

        $path = '';

        if ($this->looksLikeUrl($raw)) {
            $parts = $this->parseHttpUrl($raw);
            $host = strtolower((string) ($parts['host'] ?? ''));

            if ($parts === null || !in_array($host, ['facebook.com', 'www.facebook.com', 'm.facebook.com', 'fb.com', 'www.fb.com'], true)) {
                return null;
            }

            $path = trim((string) ($parts['path'] ?? ''), '/');
            $query = (string) ($parts['query'] ?? '');

            if (preg_match('/^id=(\d+)$/', $query, $queryMatch) === 1) {
                return [
                    'value' => 'facebook.com/profile.php?id=' . $queryMatch[1],
                    'url' => 'https://www.facebook.com/profile.php?id=' . $queryMatch[1],
                ];
            }
        } else {
            $path = ltrim($raw, '@/');
        }

        if ($path === '' || !preg_match('~^[A-Za-z0-9._-]{1,100}(?:/[A-Za-z0-9._-]{1,100})?$~', $path)) {
            return null;
        }

        return [
            'value' => '@' . (string) strtok($path, '/'),
            'url' => 'https://www.facebook.com/' . $path,
        ];
    }

    /**
     * @return array{value: string, url: string}|null
     */
    private function normalizeX(string $raw): ?array
    {
        $handle = $this->extractHandle($raw, ['x.com', 'www.x.com', 'twitter.com', 'www.twitter.com'], ['[A-Za-z0-9_]', 15]);

        if ($handle === null) {
            return null;
        }

        return [
            'value' => '@' . $handle,
            'url' => 'https://x.com/' . $handle,
        ];
    }

    /**
     * @return array{value: string, url: string}|null
     */
    private function normalizeYouTube(string $raw): ?array
    {
        $raw = trim($raw);

        if ($raw === '') {
            return null;
        }

        $path = '';

        if (str_starts_with($raw, '@') && !$this->looksLikeUrl($raw)) {
            $handle = ltrim($raw, '@');

            if (!preg_match('/^[A-Za-z0-9._-]{1,100}$/', $handle)) {
                return null;
            }

            return [
                'value' => '@' . $handle,
                'url' => 'https://www.youtube.com/@' . $handle,
            ];
        }

        if (!$this->looksLikeUrl($raw)) {
            return null;
        }

        $parts = $this->parseHttpUrl($raw);
        $host = strtolower((string) ($parts['host'] ?? ''));

        if ($parts === null || !in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com'], true)) {
            return null;
        }

        $path = trim((string) ($parts['path'] ?? ''), '/');

        if (preg_match('~^@([A-Za-z0-9._-]{1,100})$~', $path, $matches) === 1) {
            return [
                'value' => '@' . $matches[1],
                'url' => 'https://www.youtube.com/@' . $matches[1],
            ];
        }

        if (preg_match('~^channel/([A-Za-z0-9_-]{1,100})$~', $path, $matches) === 1) {
            return [
                'value' => 'youtube.com/channel/' . $matches[1],
                'url' => 'https://www.youtube.com/channel/' . $matches[1],
            ];
        }

        if (preg_match('~^(c|user)/([A-Za-z0-9._-]{1,100})$~', $path, $matches) === 1) {
            return [
                'value' => 'youtube.com/' . $matches[1] . '/' . $matches[2],
                'url' => 'https://www.youtube.com/' . $matches[1] . '/' . $matches[2],
            ];
        }

        return null;
    }

    /**
     * @return array{value: string, url: string}|null
     */
    private function normalizeWebsite(string $raw): ?array
    {
        $raw = trim($raw);

        if ($raw === '' || preg_match('/\s/u', $raw) === 1 || str_starts_with($raw, '//')) {
            return null;
        }

        if (preg_match('~^[a-z][a-z0-9+.-]*:~i', $raw) === 1 && preg_match('~^https?://~i', $raw) !== 1) {
            return null;
        }

        $candidate = preg_match('~^https?://~i', $raw) === 1 ? $raw : 'https://' . $raw;
        $parts = $this->parseHttpUrl($candidate);

        if ($parts === null) {
            return null;
        }

        $scheme = strtolower((string) $parts['scheme']);
        $host = strtolower((string) $parts['host']);

        if (!in_array($scheme, ['http', 'https'], true) || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        if (filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false && filter_var($host, FILTER_VALIDATE_IP) === false) {
            return null;
        }

        if (!str_contains($host, '.') && filter_var($host, FILTER_VALIDATE_IP) === false) {
            return null;
        }

        $url = $scheme . '://' . $host;

        if (isset($parts['port'])) {
            $url .= ':' . (int) $parts['port'];
        }

        $path = (string) ($parts['path'] ?? '');

        if ($path !== '') {
            $url .= $path;
        }

        if (isset($parts['query']) && $parts['query'] !== '') {
            $url .= '?' . $parts['query'];
        }

        if (isset($parts['fragment']) && $parts['fragment'] !== '') {
            $url .= '#' . $parts['fragment'];
        }

        $display = preg_replace('~^https?://~i', '', $url) ?? $url;

        return [
            'value' => rtrim($display, '/'),
            'url' => $url,
        ];
    }

    /**
     * @param array<int, string> $allowedHosts
     * @param array{0: string, 1: int} $pattern
     */
    private function extractHandle(string $raw, array $allowedHosts, array $pattern): ?string
    {
        $raw = trim($raw);

        if ($raw === '') {
            return null;
        }

        $handle = '';

        if ($this->looksLikeUrl($raw)) {
            $parts = $this->parseHttpUrl($raw);
            $host = strtolower((string) ($parts['host'] ?? ''));

            if ($parts === null || !in_array($host, $allowedHosts, true)) {
                return null;
            }

            $path = trim((string) ($parts['path'] ?? ''), '/');
            $segments = explode('/', $path);
            $handle = ltrim((string) ($segments[0] ?? ''), '@');
        } else {
            $handle = ltrim($raw, '@');

            if (str_contains($handle, '/') || str_contains($handle, '?') || str_contains($handle, '#')) {
                return null;
            }
        }

        $regex = '/^' . $pattern[0] . '{1,' . $pattern[1] . '}$/';

        return preg_match($regex, $handle) === 1 ? $handle : null;
    }

    private function looksLikeUrl(string $raw): bool
    {
        return preg_match('~^https?://~i', $raw) === 1
            || str_starts_with($raw, '//')
            || preg_match('~^(www\.)?[a-z0-9-]+(\.[a-z0-9-]+)+([/?#].*)?$~i', $raw) === 1;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function parseHttpUrl(string $raw): ?array
    {
        $candidate = str_starts_with($raw, '//') ? 'https:' . $raw : $raw;

        if (preg_match('~^https?://~i', $candidate) !== 1) {
            return null;
        }

        $parts = parse_url($candidate);

        if (!is_array($parts)) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));

        if (!in_array($scheme, ['http', 'https'], true) || empty($parts['host'])) {
            return null;
        }

        return $parts;
    }
}
