<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\CommunityMember;
use App\Models\User;
use App\Services\AvatarService;
use App\Services\AvatarUploadService;
use App\Services\ProfileService;
use Throwable;

/**
 * Halaman Profil pengguna.
 *
 * Pengguna hanya dapat mengubah nama, bio, dan foto profilnya sendiri.
 * Email, Google ID, role, dan status akun tidak dapat diubah dari formulir ini.
 */
final class ProfileController extends UserController
{
    public function show(Request $request): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $userId = (int) $user['id'];
        $service = new ProfileService();
        $errors = flash('errors', []);

        return $this->page('user.profil', 'profil', [
            'title' => 'Profil Saya — ' . config('app.name'),
            'summary' => $service->summary($userId),
            'joinedCommunities' => CommunityMember::approvedForUser($userId, 50),
            'pendingCommunities' => CommunityMember::pendingForUser($userId, 20),
            'errors' => is_array($errors) ? $errors : [],
        ]);
    }

    public function update(Request $request): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $userId = (int) $user['id'];

        $nameInput = $request->input('name', '');
        $bioInput = $request->input('bio', '');

        $name = is_string($nameInput) ? trim((string) preg_replace('/\s+/u', ' ', $nameInput)) : '';
        $bio = is_string($bioInput) ? trim($bioInput) : '';

        $errors = [];

        if ($name === '') {
            $errors['name'] = 'Nama lengkap wajib diisi.';
        } elseif (preg_match('/[\x00-\x1F\x7F]/u', $name) === 1) {
            $errors['name'] = 'Nama lengkap mengandung karakter yang tidak diizinkan.';
        } elseif (mb_strlen($name) < 2) {
            $errors['name'] = 'Nama lengkap minimal 2 karakter.';
        } elseif (mb_strlen($name) > 120) {
            $errors['name'] = 'Nama lengkap maksimal 120 karakter.';
        }

        if (mb_strlen($bio) > 500) {
            $errors['bio'] = 'Bio maksimal 500 karakter.';
        }

        if ($errors !== []) {
            Session::flashSet('errors', $errors);
            Session::flashSet('_old', [
                'name' => $name,
                'bio' => $bio,
            ]);

            return redirect('/profil', 302);
        }

        try {
            User::update($userId, [
                'name' => $name,
                'bio' => $bio !== '' ? $bio : null,
            ]);

            Session::flashSet('toast', [
                'type' => 'success',
                'message' => 'Profil berhasil diperbarui.',
            ]);
        } catch (Throwable $exception) {
            Logger::error('Gagal memperbarui profil pengguna.', [
                'user_id' => $userId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            Session::flashSet('toast', [
                'type' => 'error',
                'message' => 'Profil gagal disimpan. Silakan coba lagi beberapa saat lagi.',
            ]);
        }

        return redirect('/profil', 302);
    }

    /**
     * Unggah atau ganti foto profil milik pengguna yang sedang masuk.
     */
    public function uploadAvatar(Request $request): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $wantsJson = $request->wantsJson();
        $userId = (int) $user['id'];
        $files = $request->files();
        $file = $files['avatar'] ?? null;

        if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return $this->avatarError('Pilih foto profil terlebih dahulu.', $wantsJson);
        }

        $service = new AvatarUploadService();
        $result = $service->store($file);

        if (empty($result['ok']) || empty($result['path'])) {
            return $this->avatarError(
                (string) ($result['error'] ?? 'Foto profil gagal diunggah. Silakan coba lagi.'),
                $wantsJson,
            );
        }

        $oldAvatar = AvatarService::localPath($user);

        try {
            // Hanya kolom internal yang diubah; foto profil Google tidak disentuh.
            User::update($userId, [
                'local_avatar' => (string) $result['path'],
            ]);
            $service->delete($oldAvatar);

            $resolved = AvatarService::resolve(array_merge($user, [
                'local_avatar' => (string) $result['path'],
            ]));
            $message = 'Foto profil berhasil diperbarui.';

            if ($wantsJson) {
                return Response::json([
                    'ok' => true,
                    'message' => $message,
                    'avatar_url' => (string) $resolved['url'],
                    'avatar_source' => (string) $resolved['source'],
                    'can_delete_avatar' => true,
                ]);
            }

            Session::flashSet('toast', [
                'type' => 'success',
                'message' => $message,
            ]);
        } catch (Throwable $exception) {
            $service->delete((string) $result['path']);

            Logger::error('Gagal menyimpan foto profil pengguna.', [
                'user_id' => $userId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return $this->avatarError('Foto profil gagal disimpan. Silakan coba lagi beberapa saat lagi.', $wantsJson);
        }

        return redirect('/profil', 302);
    }

    /**
     * Hapus foto profil internal milik pengguna sendiri.
     * Avatar otomatis kembali ke foto profil Google bila ada, atau maskot Badi bila tidak ada.
     */
    public function removeAvatar(Request $request): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $wantsJson = $request->wantsJson();
        $userId = (int) $user['id'];
        $oldAvatar = AvatarService::localPath($user);

        try {
            // Hapus foto internal dan simpan preferensi agar foto Google tidak tampil lagi.
            // Data dan foto profil akun Google tidak diubah.
            User::update($userId, [
                'local_avatar' => null,
                'hide_google_avatar' => 1,
            ]);
            (new AvatarUploadService())->delete($oldAvatar);

            $resolved = AvatarService::resolve(array_merge($user, [
                'local_avatar' => null,
                'hide_google_avatar' => 1,
            ]));
            $message = 'Foto profil berhasil dihapus. Avatar kembali memakai maskot Badi.';

            if ($wantsJson) {
                return Response::json([
                    'ok' => true,
                    'message' => $message,
                    'avatar_url' => (string) $resolved['url'],
                    'avatar_source' => (string) $resolved['source'],
                    'can_delete_avatar' => false,
                ]);
            }

            Session::flashSet('toast', [
                'type' => 'success',
                'message' => $message,
            ]);
        } catch (Throwable $exception) {
            Logger::error('Gagal menghapus foto profil pengguna.', [
                'user_id' => $userId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return $this->avatarError('Foto profil gagal dihapus. Silakan coba lagi beberapa saat lagi.', $wantsJson);
        }

        return redirect('/profil', 302);
    }

    private function avatarError(string $message, bool $wantsJson): Response
    {
        if ($wantsJson) {
            return Response::json([
                'ok' => false,
                'error' => $message,
            ], 422);
        }

        Session::flashSet('toast', [
            'type' => 'error',
            'message' => $message,
        ]);

        return redirect('/profil', 302);
    }
}
