<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Logger;
use RuntimeException;

/**
 * Verifikasi ID Token Google (OpenID Connect) di server.
 *
 * Pemeriksaan:
 * - Algoritma RS256 dan keberadaan kid.
 * - Tanda tangan memakai kunci publik dari JWKS resmi Google (dengan cache).
 * - Issuer (iss).
 * - Audience (aud) dan authorized party (azp).
 * - Waktu kedaluwarsa (exp), terbit (iat), dan not-before (nbf).
 * - Nonce yang terikat pada sesi login.
 * - Google ID (sub) dan status verifikasi email.
 */
final class GoogleIdTokenVerifier
{
    private const ALLOWED_ISSUERS = [
        'https://accounts.google.com',
        'accounts.google.com',
    ];

    private const DEFAULT_JWKS_URL = 'https://www.googleapis.com/oauth2/v3/certs';

    /** @param array<string, mixed> $config */
    public function __construct(private readonly array $config = [])
    {
    }

    /**
     * @return array<string, mixed> Klaim token yang sudah terverifikasi.
     */
    public function verify(string $idToken, string $expectedNonce): array
    {
        $parts = explode('.', $idToken);

        if (count($parts) !== 3) {
            $this->fail('Format ID token tidak valid.');
        }

        [$encodedHeader, $encodedPayload, $encodedSignature] = $parts;

        $header = $this->decodeJsonSegment($encodedHeader, 'header');
        $payload = $this->decodeJsonSegment($encodedPayload, 'payload');
        $signature = self::base64UrlDecode($encodedSignature);

        $algorithm = strtoupper((string) ($header['alg'] ?? ''));
        $keyId = (string) ($header['kid'] ?? '');

        if ($algorithm !== 'RS256') {
            $this->fail('Algoritma token tidak didukung: ' . $algorithm);
        }

        if ($keyId === '' || $signature === '') {
            $this->fail('Header atau tanda tangan token tidak lengkap.');
        }

        $jwk = $this->findKey($keyId);

        if ($jwk === null) {
            // Kunci mungkin baru dirotasi Google: paksa ambil ulang JWKS sekali.
            $jwk = $this->findKey($keyId, true);
        }

        if ($jwk === null) {
            $this->fail('Kunci publik Google untuk kid tersebut tidak ditemukan.');
        }

        $publicKey = $this->jwkToPem($jwk);
        $verified = openssl_verify(
            $encodedHeader . '.' . $encodedPayload,
            $signature,
            $publicKey,
            OPENSSL_ALGO_SHA256,
        );

        if ($verified !== 1) {
            $this->fail('Tanda tangan ID token tidak valid.');
        }

        $this->validateClaims($payload, $expectedNonce);

        return $payload;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function validateClaims(array $payload, string $expectedNonce): void
    {
        $now = time();
        $leeway = max(0, (int) ($this->config['leeway'] ?? 60));
        $clientId = (string) ($this->config['client_id'] ?? '');

        $issuer = (string) ($payload['iss'] ?? '');

        if (!in_array($issuer, self::ALLOWED_ISSUERS, true)) {
            $this->fail('Issuer token tidak valid: ' . $issuer);
        }

        if ($clientId === '') {
            $this->fail('Client ID Google belum dikonfigurasi.');
        }

        $audience = $payload['aud'] ?? null;

        $audienceValid = is_string($audience)
            ? hash_equals($clientId, $audience)
            : (is_array($audience) && in_array($clientId, $audience, true));

        if (!$audienceValid) {
            $this->fail('Audience token tidak sesuai dengan client ID.');
        }

        if (isset($payload['azp']) && $payload['azp'] !== $clientId) {
            $this->fail('Authorized party token tidak sesuai.');
        }

        $expiresAt = $payload['exp'] ?? null;

        if (!is_int($expiresAt) && !is_float($expiresAt)) {
            $this->fail('Klaim exp tidak tersedia.');
        }

        if ($now - $leeway > (int) $expiresAt) {
            $this->fail('ID token sudah kedaluwarsa.');
        }

        $issuedAt = $payload['iat'] ?? null;

        if ($issuedAt !== null && (!is_int($issuedAt) && !is_float($issuedAt))) {
            $this->fail('Klaim iat tidak valid.');
        }

        if (is_numeric($issuedAt) && (int) $issuedAt > $now + $leeway) {
            $this->fail('Klaim iat berada di masa depan.');
        }

        if (isset($payload['nbf']) && is_numeric($payload['nbf']) && (int) $payload['nbf'] > $now + $leeway) {
            $this->fail('ID token belum berlaku.');
        }

        $nonce = $payload['nonce'] ?? null;

        if (!is_string($nonce) || $nonce === '' || !hash_equals($expectedNonce, $nonce)) {
            $this->fail('Nonce ID token tidak sesuai dengan sesi login.');
        }

        $subject = $payload['sub'] ?? null;

        if (!is_string($subject) || $subject === '') {
            $this->fail('Klaim sub (Google ID) tidak tersedia.');
        }

        $email = $payload['email'] ?? null;

        if (!is_string($email) || $email === '') {
            $this->fail('Klaim email tidak tersedia.');
        }

        if (($payload['email_verified'] ?? false) !== true) {
            $this->fail('Email Google belum terverifikasi.');
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findKey(string $keyId, bool $forceRefresh = false): ?array
    {
        foreach ($this->getJwks($forceRefresh) as $key) {
            if (is_array($key) && ($key['kid'] ?? null) === $keyId) {
                return $key;
            }
        }

        return null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getJwks(bool $forceRefresh): array
    {
        $cacheFile = BASE_PATH . '/storage/cache/google_jwks.json';
        $now = time();
        $configuredTtl = max(60, (int) ($this->config['jwks_ttl'] ?? 3600));

        $cached = null;

        if (is_file($cacheFile)) {
            $decoded = json_decode((string) @file_get_contents($cacheFile), true);

            if (is_array($decoded) && isset($decoded['keys']) && is_array($decoded['keys'])) {
                $cached = $decoded;
            }
        }

        if (!$forceRefresh && $cached !== null && (int) ($cached['expires_at'] ?? 0) > $now) {
            return $cached['keys'];
        }

        $url = (string) ($this->config['endpoints']['jwks'] ?? self::DEFAULT_JWKS_URL);

        try {
            $response = HttpClient::get($url, (int) ($this->config['http_timeout'] ?? 10), ['Accept: application/json']);

            $data = json_decode($response['body'], true);

            if (
                $response['status'] !== 200
                || !is_array($data)
                || !isset($data['keys'])
                || !is_array($data['keys'])
                || $data['keys'] === []
            ) {
                throw new RuntimeException('Respons JWKS tidak valid (status ' . $response['status'] . ').');
            }

            $ttl = $configuredTtl;

            if (is_string($response['cache_control']) && preg_match('/max-age=(\d+)/i', $response['cache_control'], $match) === 1) {
                $ttl = max(60, min($configuredTtl, (int) $match[1]));
            }

            $cache = [
                'expires_at' => $now + $ttl,
                'keys' => $data['keys'],
            ];

            $directory = dirname($cacheFile);

            if (!is_dir($directory)) {
                @mkdir($directory, 0775, true);
            }

            @file_put_contents($cacheFile, json_encode($cache), LOCK_EX);

            return $data['keys'];
        } catch (\Throwable $exception) {
            if ($cached !== null) {
                Logger::warning('Gagal memperbarui JWKS Google, memakai cache lama.', [
                    'error' => $exception->getMessage(),
                ]);

                return $cached['keys'];
            }

            Logger::warning('Gagal mengambil JWKS Google.', ['error' => $exception->getMessage()]);

            throw new OAuthException('Tidak dapat memverifikasi identitas Google saat ini. Silakan coba lagi.');
        }
    }

    /**
     * Konversi JWK RSA (n, e) menjadi public key PEM (SubjectPublicKeyInfo).
     *
     * @param array<string, mixed> $jwk
     */
    private function jwkToPem(array $jwk): string
    {
        if (($jwk['kty'] ?? null) !== 'RSA' || empty($jwk['n']) || empty($jwk['e'])) {
            $this->fail('Format kunci publik Google tidak didukung.');
        }

        $modulus = self::base64UrlDecode((string) $jwk['n']);
        $exponent = self::base64UrlDecode((string) $jwk['e']);

        if ($modulus === '' || $exponent === '') {
            $this->fail('Kunci publik Google tidak dapat dibaca.');
        }

        $rsaPublicKey = $this->derSequence(
            $this->derInteger($modulus) . $this->derInteger($exponent)
        );

        // AlgorithmIdentifier: rsaEncryption (1.2.840.113549.1.1.1) + NULL
        $algorithmIdentifier = $this->derSequence(
            "\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01" . "\x05\x00"
        );

        $bitString = "\x03" . $this->derLength(strlen($rsaPublicKey) + 1) . "\x00" . $rsaPublicKey;

        $subjectPublicKeyInfo = $this->derSequence($algorithmIdentifier . $bitString);

        return "-----BEGIN PUBLIC KEY-----\n"
            . chunk_split(base64_encode($subjectPublicKeyInfo), 64, "\n")
            . "-----END PUBLIC KEY-----\n";
    }

    private function derSequence(string $content): string
    {
        return "\x30" . $this->derLength(strlen($content)) . $content;
    }

    private function derInteger(string $bytes): string
    {
        if ($bytes === '') {
            return "\x02\x01\x00";
        }

        if (ord($bytes[0]) > 0x7F) {
            $bytes = "\x00" . $bytes;
        }

        return "\x02" . $this->derLength(strlen($bytes)) . $bytes;
    }

    private function derLength(int $length): string
    {
        if ($length < 0x80) {
            return chr($length);
        }

        $encoded = '';

        while ($length > 0) {
            $encoded = chr($length & 0xFF) . $encoded;
            $length >>= 8;
        }

        return chr(0x80 | strlen($encoded)) . $encoded;
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeJsonSegment(string $segment, string $label): array
    {
        $decoded = json_decode(self::base64UrlDecode($segment), true);

        if (!is_array($decoded)) {
            $this->fail('Segmen ' . $label . ' pada ID token tidak dapat dibaca.');
        }

        return $decoded;
    }

    private function fail(string $reason): never
    {
        Logger::warning('Verifikasi ID token Google gagal: ' . $reason);

        throw new OAuthException('Identitas Google tidak dapat diverifikasi. Silakan coba lagi.');
    }

    public static function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;

        if ($remainder !== 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode(strtr($data, '-_', '+/'), true);

        return $decoded === false ? '' : $decoded;
    }
}
