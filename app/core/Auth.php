<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\User;

/**
 * Status autentikasi berbasis session.
 *
 * - Session hanya menyimpan ID pengguna; data dan role selalu dibaca dari database.
 * - Role tidak pernah dipercaya dari input browser.
 * - Pengguna dengan status non-aktif atau terhapus otomatis kehilangan session.
 */
final class Auth
{
    /** @var array<string, mixed>|null */
    private static ?array $user = null;

    private const SESSION_KEY = 'auth_user_id';

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        $id = Session::get(self::SESSION_KEY);

        return is_numeric($id) ? (int) $id : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function user(): ?array
    {
        if (self::$user !== null) {
            return self::$user;
        }

        $id = self::id();

        if ($id === null) {
            return null;
        }

        $user = User::find($id);

        if (
            $user === null
            || ($user['status'] ?? 'active') !== 'active'
            || ($user['deleted_at'] ?? null) !== null
        ) {
            Session::forget(self::SESSION_KEY);
            Session::forget('auth_role');

            return null;
        }

        self::$user = $user;

        return self::$user;
    }

    public static function isAdmin(): bool
    {
        $user = self::user();

        return $user !== null && self::userIsAdmin($user);
    }

    /**
     * Admin efektif = role database "admin" DAN Google ID terdaftar di konfigurasi server
     * OAUTH_ADMIN_GOOGLE_IDS. Role dari session/browser tidak pernah dipercaya.
     *
     * @param array<string, mixed> $user
     */
    public static function userIsAdmin(array $user): bool
    {
        return ($user['role'] ?? null) === 'admin'
            && self::isDesignatedAdminGoogleId(isset($user['google_id']) ? (string) $user['google_id'] : null);
    }

    public static function isDesignatedAdminGoogleId(?string $googleId): bool
    {
        $googleId = trim((string) $googleId);

        if ($googleId === '') {
            return false;
        }

        $allowed = array_values(array_filter(array_map(
            static fn (mixed $id): string => trim((string) $id),
            (array) Config::get('oauth.google.admin_google_ids', [])
        ), static fn (string $id): bool => $id !== ''));

        return in_array($googleId, $allowed, true);
    }

    /**
     * @param array<string, mixed> $user
     */
    public static function login(array $user): void
    {
        Session::regenerate();

        Session::forget('oauth.pending');
        Session::forget('url.intended');

        Session::put(self::SESSION_KEY, (int) $user['id']);
        Session::put('_created_at', time());
        Session::put('_last_activity', time());

        // Tandai login baru agar halaman berikutnya menampilkan modal sambutan Badi (sekali saja).
        Session::flashSet('welcome_modal', true);

        Csrf::rotate();

        self::$user = $user;
    }

    public static function logout(): void
    {
        Session::destroy();
        self::$user = null;
    }

    /**
     * Halaman awal setelah login: halaman utama pengguna (peta) untuk semua role.
     *
     * Admin juga masuk lewat halaman utama pengguna lebih dulu, lalu dapat membuka
     * panel admin secara manual melalui menu "Dashboard Admin".
     *
     * @param array<string, mixed> $user
     */
    public static function homePath(array $user): string
    {
        return '/peta';
    }

    /**
     * Ambil URL tujuan internal yang tersimpan sebelum login (one-time).
     */
    public static function pullIntended(): ?string
    {
        $intended = Session::pull('url.intended');

        if (!is_string($intended) || $intended === '') {
            return null;
        }

        // Hanya izinkan path internal relatif tanpa karakter kontrol atau backslash.
        if (
            !str_starts_with($intended, '/')
            || str_starts_with($intended, '//')
            || str_contains($intended, '\\')
            || preg_match('/[\x00-\x1F\x7F]/', $intended) === 1
        ) {
            return null;
        }

        if (str_starts_with($intended, '/auth/') || $intended === '/logout') {
            return null;
        }

        return $intended;
    }
}
