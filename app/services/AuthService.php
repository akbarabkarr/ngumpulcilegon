<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;
use App\Core\Logger;
use App\Models\User;

/**
 * Penghubungan identitas Google terverifikasi dengan akun di database.
 *
 * Aturan:
 * - Identitas akun memakai google_id (klaim sub) yang stabil dan unik.
 * - Akun baru selalu mendapat role "user".
 * - Role "admin" hanya diberikan melalui:
 *   1. Konfigurasi server OAUTH_ADMIN_GOOGLE_IDS (daftar Google ID terverifikasi), atau
 *   2. Perubahan langsung di database oleh operator.
 * - Role admin tidak pernah diturunkan otomatis oleh aplikasi.
 * - Email dari browser tidak pernah dipakai untuk menentukan role.
 */
final class AuthService
{
    /**
     * @param array<int, string> $adminGoogleIds
     */
    public function __construct(private readonly array $adminGoogleIds = [])
    {
    }

    public static function fromConfig(): self
    {
        $ids = array_values(array_filter(array_map(
            static fn (mixed $id): string => trim((string) $id),
            (array) Config::get('oauth.google.admin_google_ids', [])
        ), static fn (string $id): bool => $id !== ''));

        return new self($ids);
    }

    /**
     * Cari atau buat akun berdasarkan klaim Google yang sudah diverifikasi server.
     *
     * @param array<string, mixed> $claims
     * @return array<string, mixed> Data pengguna dari database.
     */
    public function resolveUser(array $claims): array
    {
        $googleId = trim((string) ($claims['google_id'] ?? $claims['sub'] ?? ''));

        if ($googleId === '') {
            throw new AuthException('Identitas Google tidak valid.');
        }

        $email = trim((string) ($claims['email'] ?? ''));
        $name = trim((string) ($claims['name'] ?? ''));

        if ($name === '') {
            $atPosition = strpos($email, '@');
            $name = $atPosition === false ? 'Pengguna' : substr($email, 0, $atPosition);
        }

        // Foto profil Google hanya disimpan sebagai referensi tampilan (kolom avatar).
        // Foto profil internal NGUMPULCILEGON disimpan terpisah di kolom local_avatar.
        $googleAvatar = trim((string) ($claims['picture'] ?? ''));
        $isConfiguredAdmin = in_array($googleId, $this->adminGoogleIds, true);
        $now = gmdate('Y-m-d H:i:s');

        /** @var array<string, mixed> $user */
        $user = Database::transaction(static function () use (
            $googleId,
            $email,
            $name,
            $googleAvatar,
            $isConfiguredAdmin,
            $now,
        ): array {
            $user = User::findByGoogleId($googleId);

            if ($user === null) {
                if ($email !== '' && User::findByEmail($email) !== null) {
                    Logger::warning('Login Google ditolak: email sudah terhubung ke Google ID lain.', [
                        'google_id' => $googleId,
                    ]);

                    throw new AuthException('Email ini sudah terdaftar dengan akun Google lain. Hubungi admin platform.');
                }

                $role = $isConfiguredAdmin ? 'admin' : 'user';

                $id = User::create([
                    'google_id' => $googleId,
                    'name' => $name,
                    'email' => $email,
                    'avatar' => $googleAvatar !== '' ? $googleAvatar : null,
                    'local_avatar' => null,
                    'role' => $role,
                    'status' => 'active',
                    'last_login_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $created = User::find($id);

                if ($created === null) {
                    throw new AuthException('Akun tidak dapat dibuat. Silakan coba lagi.');
                }

                Logger::info('Akun baru dibuat dari Google OAuth.', [
                    'user_id' => $id,
                    'role' => $role,
                ]);

                return $created;
            }

            if (($user['deleted_at'] ?? null) !== null) {
                throw new AuthException('Akun Anda tidak aktif. Hubungi admin platform.');
            }

            if (($user['status'] ?? 'active') !== 'active') {
                throw new AuthException('Akun Anda sedang dibatasi. Hubungi admin platform.');
            }

            // Hanya referensi foto Google yang diperbarui dari klaim login.
            // Foto profil internal NGUMPULCILEGON (local_avatar) tidak disentuh.
            $updates = [
                'name' => $name,
                'avatar' => $googleAvatar !== '' ? $googleAvatar : ($user['avatar'] ?? null),
                'last_login_at' => $now,
                'updated_at' => $now,
            ];

            // Sinkronkan email hanya bila tidak bentrok dengan akun lain.
            if ($email !== '' && $email !== $user['email']) {
                $other = User::findByEmail($email);

                if ($other === null || (int) $other['id'] === (int) $user['id']) {
                    $updates['email'] = $email;
                }
            }

            // Promosi admin hanya dari konfigurasi server (Google ID terverifikasi).
            if ($isConfiguredAdmin && $user['role'] !== 'admin') {
                $updates['role'] = 'admin';

                Logger::info('Role admin diberikan melalui konfigurasi OAUTH_ADMIN_GOOGLE_IDS.', [
                    'user_id' => (int) $user['id'],
                ]);
            }

            User::update((int) $user['id'], $updates);

            $fresh = User::find((int) $user['id']);

            if ($fresh === null) {
                throw new AuthException('Akun tidak dapat dimuat. Silakan coba lagi.');
            }

            return $fresh;
        });

        return $user;
    }
}
