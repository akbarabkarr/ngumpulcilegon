<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Logger;
use App\Core\Session;
use RuntimeException;

/**
 * Alur Google OAuth 2.0 (Authorization Code + PKCE + Nonce).
 *
 * - State, nonce, dan code_verifier disimpan di session server-side.
 * - State bersifat one-time dan memiliki masa berlaku.
 * - Identitas hanya dipercaya setelah ID token diverifikasi di server.
 */
final class GoogleOAuthService
{
    private const SESSION_KEY = 'oauth.pending';

    /** @var array<string, mixed> */
    private array $config;

    private GoogleIdTokenVerifier $verifier;

    /**
     * @param array<string, mixed>|null $config
     */
    public function __construct(?array $config = null)
    {
        $this->config = $config ?? (array) Config::get('oauth.google', []);
        $this->verifier = new GoogleIdTokenVerifier($this->config);
    }

    public function isConfigured(): bool
    {
        return $this->value('client_id') !== ''
            && $this->value('client_secret') !== ''
            && $this->value('redirect_uri') !== '';
    }

    /**
     * Bangun URL otorisasi Google dan simpan parameter keamanan di session.
     */
    public function authorizationUrl(): string
    {
        $this->ensureConfigured();

        $state = bin2hex(random_bytes(32));
        $nonce = bin2hex(random_bytes(32));
        $codeVerifier = self::base64UrlEncode(random_bytes(64));
        $codeChallenge = self::base64UrlEncode(hash('sha256', $codeVerifier, true));
        $ttl = max(60, (int) ($this->config['state_ttl'] ?? 600));

        Session::put(self::SESSION_KEY, [
            'state' => $state,
            'nonce' => $nonce,
            'code_verifier' => $codeVerifier,
            'expires_at' => time() + $ttl,
        ]);

        $scopes = (array) ($this->config['scopes'] ?? ['openid', 'email', 'profile']);

        $query = http_build_query([
            'client_id' => $this->value('client_id'),
            'redirect_uri' => $this->value('redirect_uri'),
            'response_type' => 'code',
            'scope' => implode(' ', $scopes),
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
            'access_type' => 'online',
            'prompt' => 'select_account',
            'include_granted_scopes' => 'true',
        ], '', '&', PHP_QUERY_RFC3986);

        return $this->endpoint('authorization') . '?' . $query;
    }

    /**
     * Selesaikan alur OAuth: validasi state, tukar code, verifikasi ID token.
     *
     * @return array<string, mixed> Klaim identitas Google yang sudah terverifikasi.
     */
    public function authenticate(string $code, string $state): array
    {
        $this->ensureConfigured();

        $pending = $this->consumePendingState($state);
        $tokens = $this->exchangeCode($code, $pending['code_verifier']);
        $claims = $this->verifier->verify($tokens['id_token'], $pending['nonce']);

        $this->assertAllowedDomain($claims);

        return $claims;
    }

    public function forgetPending(): void
    {
        Session::forget(self::SESSION_KEY);
    }

    /**
     * @return array{state: string, nonce: string, code_verifier: string, expires_at: int}
     */
    private function consumePendingState(string $state): array
    {
        $pending = Session::pull(self::SESSION_KEY);

        if (
            !is_array($pending)
            || !isset($pending['state'], $pending['nonce'], $pending['code_verifier'], $pending['expires_at'])
        ) {
            throw new OAuthException('Sesi login sudah berakhir. Silakan ulangi login dengan Google.');
        }

        if (time() > (int) $pending['expires_at']) {
            throw new OAuthException('Sesi login sudah kedaluwarsa. Silakan ulangi login dengan Google.');
        }

        if (!hash_equals((string) $pending['state'], $state)) {
            throw new OAuthException('Permintaan login tidak valid. Silakan ulangi login dengan Google.');
        }

        return $pending;
    }

    /**
     * @return array{id_token: string}
     */
    private function exchangeCode(string $code, string $codeVerifier): array
    {
        try {
            $response = HttpClient::postForm(
                $this->endpoint('token'),
                [
                    'code' => $code,
                    'client_id' => $this->value('client_id'),
                    'client_secret' => $this->value('client_secret'),
                    'redirect_uri' => $this->value('redirect_uri'),
                    'grant_type' => 'authorization_code',
                    'code_verifier' => $codeVerifier,
                ],
                (int) ($this->config['http_timeout'] ?? 10),
            );
        } catch (RuntimeException $exception) {
            Logger::warning('Permintaan token Google gagal.', ['error' => $exception->getMessage()]);

            throw new OAuthException('Tidak dapat terhubung ke layanan Google. Silakan coba lagi.');
        }

        $data = json_decode($response['body'], true);

        if (
            $response['status'] !== 200
            || !is_array($data)
            || !isset($data['id_token'])
            || !is_string($data['id_token'])
            || $data['id_token'] === ''
        ) {
            Logger::warning('Penukaran kode OAuth Google ditolak.', [
                'status' => $response['status'],
                'error' => is_array($data) ? ($data['error'] ?? null) : null,
            ]);

            throw new OAuthException('Login dengan Google gagal. Silakan coba lagi.');
        }

        return ['id_token' => $data['id_token']];
    }

    /**
     * @param array<string, mixed> $claims
     */
    private function assertAllowedDomain(array $claims): void
    {
        $allowedDomains = array_values(array_filter(array_map(
            static fn (mixed $domain): string => strtolower(trim((string) $domain)),
            (array) ($this->config['allowed_domains'] ?? [])
        )));

        if ($allowedDomains === []) {
            return;
        }

        $email = (string) ($claims['email'] ?? '');
        $atPosition = strrpos($email, '@');
        $domain = $atPosition === false ? '' : strtolower(substr($email, $atPosition + 1));

        if ($domain === '' || !in_array($domain, $allowedDomains, true)) {
            throw new OAuthException('Domain email Anda tidak diizinkan untuk masuk ke platform ini.');
        }
    }

    private function ensureConfigured(): void
    {
        if (!$this->isConfigured()) {
            throw new OAuthException('Login dengan Google belum dikonfigurasi.');
        }
    }

    private function value(string $key): string
    {
        return trim((string) ($this->config[$key] ?? ''));
    }

    private function endpoint(string $name): string
    {
        $endpoint = $this->config['endpoints'][$name] ?? null;

        if (!is_string($endpoint) || $endpoint === '') {
            throw new OAuthException('Login dengan Google belum dikonfigurasi dengan lengkap.');
        }

        return $endpoint;
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
