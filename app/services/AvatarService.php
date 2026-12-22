<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Menentukan avatar pengguna dengan urutan prioritas:
 * 1. Foto profil internal NGUMPULCILEGON (local_avatar)
 * 2. Foto profil Google (avatar)
 * 3. Maskot Badi (default)
 *
 * Referensi foto internal dan foto Google disimpan terpisah agar fitur ganti/hapus
 * foto profil NGUMPULCILEGON tidak memengaruhi akun Google.
 */
final class AvatarService
{
    public static function localPath(array $user): string
    {
        $local = trim((string) ($user['local_avatar'] ?? ''));

        if (self::isLocalPath($local)) {
            return $local;
        }

        // Dukungan data lama: sebelum kolom local_avatar ada, unggahan internal
        // sempat disimpan di kolom avatar.
        $legacy = trim((string) ($user['avatar'] ?? ''));

        if (self::isLocalPath($legacy)) {
            return $legacy;
        }

        return '';
    }

    public static function googleUrl(array $user): string
    {
        $google = trim((string) ($user['avatar'] ?? ''));

        if ($google === '' || self::isLocalPath($google)) {
            return '';
        }

        if (preg_match('~^https?://~i', $google) === 1 || str_starts_with($google, '//')) {
            return $google;
        }

        return '';
    }

    /**
     * @return array{url: string, has_local: bool, source: string}
     */
    public static function hidesGoogle(array $user): bool
    {
        return !empty($user['hide_google_avatar']);
    }

    public static function canDelete(array $user): bool
    {
        if (self::localPath($user) !== '') {
            return true;
        }

        return !self::hidesGoogle($user) && self::googleUrl($user) !== '';
    }

    public static function resolve(array $user): array
    {
        $local = self::localPath($user);

        if ($local !== '') {
            return [
                'url' => url('/' . ltrim($local, '/')),
                'has_local' => true,
                'source' => 'local',
            ];
        }

        if (!self::hidesGoogle($user)) {
            $google = self::googleUrl($user);

            if ($google !== '') {
                return [
                    'url' => $google,
                    'has_local' => false,
                    'source' => 'google',
                ];
            }
        }

        return [
            'url' => '',
            'has_local' => false,
            'source' => 'badi',
        ];
    }

    private static function isLocalPath(string $path): bool
    {
        return $path !== ''
            && (str_starts_with($path, '/uploads/avatars/') || str_starts_with($path, 'uploads/avatars/'));
    }
}
