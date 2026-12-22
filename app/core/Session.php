<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Manajemen session yang aman:
 * - HttpOnly, SameSite, Secure cookie.
 * - Regenerasi ID saat login.
 * - Idle timeout dan batas umur absolut.
 * - Validasi fingerprint user agent.
 */
final class Session
{
    private static bool $started = false;

    public static function start(): void
    {
        if (self::$started || session_status() === PHP_SESSION_ACTIVE) {
            self::$started = true;

            return;
        }

        /** @var array<string, mixed> $config */
        $config = (array) Config::get('app.session', []);

        $lifetime = max(1, (int) ($config['lifetime'] ?? 120)) * 60;
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $secure = (bool) ($config['secure'] ?? false) || $isHttps;
        $sameSite = (string) ($config['same_site'] ?? 'Lax');

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.gc_maxlifetime', (string) $lifetime);
        ini_set('session.cookie_samesite', $sameSite);

        session_name((string) ($config['name'] ?? 'ngumpulcilegon_session'));

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => (string) ($config['path'] ?? '/'),
            'domain' => (string) ($config['domain'] ?? ''),
            'secure' => $secure,
            'httponly' => true,
            'samesite' => $sameSite,
        ]);

        session_start();

        self::$started = true;

        self::rotateFlash();
        self::enforceIntegrity($config);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function put(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function has(string $key): bool
    {
        return array_key_exists($key, $_SESSION);
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function pull(string $key, mixed $default = null): mixed
    {
        $value = self::get($key, $default);
        self::forget($key);

        return $value;
    }

    /**
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        return $_SESSION;
    }

    public static function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public static function destroy(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                time() - 42000,
                (string) $params['path'],
                (string) $params['domain'],
                (bool) $params['secure'],
                (bool) $params['httponly'],
            );
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }

        self::$started = false;
    }

    public static function flashSet(string $key, mixed $value): void
    {
        $flash = $_SESSION['_flash_new'] ?? [];
        $flash[$key] = $value;
        $_SESSION['_flash_new'] = $flash;
    }

    public static function flashGet(string $key, mixed $default = null): mixed
    {
        return $_SESSION['_flash_old'][$key] ?? $default;
    }

    private static function rotateFlash(): void
    {
        $_SESSION['_flash_old'] = $_SESSION['_flash_new'] ?? [];
        $_SESSION['_flash_new'] = [];
    }

    /**
     * @param array<string, mixed> $config
     */
    private static function enforceIntegrity(array $config): void
    {
        $now = time();

        $fingerprint = hash(
            'sha256',
            ($_SERVER['HTTP_USER_AGENT'] ?? '') . '|' . (string) Config::get('app.name', 'NGUMPULCILEGON')
        );

        if (!isset($_SESSION['_fingerprint'])) {
            $_SESSION['_fingerprint'] = $fingerprint;
            $_SESSION['_created_at'] = $now;
            $_SESSION['_last_activity'] = $now;

            return;
        }

        $idleTimeout = (int) ($config['idle_timeout'] ?? 30) * 60;
        $maxLifetime = max(1, (int) ($config['lifetime'] ?? 120)) * 60;

        $idleExpired = $idleTimeout > 0 && $now - (int) ($_SESSION['_last_activity'] ?? $now) > $idleTimeout;
        $lifetimeExpired = $now - (int) ($_SESSION['_created_at'] ?? $now) > $maxLifetime;

        $fingerprintChanged = !hash_equals((string) $_SESSION['_fingerprint'], $fingerprint);

        if ($idleExpired || $lifetimeExpired || $fingerprintChanged) {
            $_SESSION = [];
            session_regenerate_id(true);

            $_SESSION['_fingerprint'] = $fingerprint;
            $_SESSION['_created_at'] = $now;
        }

        $_SESSION['_last_activity'] = $now;
    }
}
