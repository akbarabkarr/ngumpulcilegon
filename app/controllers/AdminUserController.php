<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Models\User;

/**
 * Manajemen pengguna oleh admin: daftar, filter, detail, dan ubah status pengguna.
 *
 * Role admin tidak dapat diubah dari panel pengguna. Role admin hanya
 * ditentukan melalui konfigurasi server/database (OAUTH_ADMIN_GOOGLE_IDS).
 */
final class AdminUserController extends AdminController
{
    private const STATUSES = ['active', 'suspended', 'disabled'];

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('status', ''));

        if (!in_array($status, self::STATUSES, true)) {
            $status = '';
        }

        return $this->adminPage('admin.users', 'users', [
            'title' => 'Manajemen Pengguna',
            'users' => User::listForAdmin(['q' => $search, 'status' => $status], 200),
            'stats' => User::stats(),
            'search' => $search,
            'statusFilter' => $status,
        ]);
    }

    public function show(Request $request, string $id): Response
    {
        $userId = $this->idFromParam($id);
        $target = $userId > 0 ? User::find($userId) : null;

        if ($target === null || !empty($target['deleted_at'])) {
            $this->toast('error', 'Pengguna tidak ditemukan.');

            return redirect('/admin/pengguna', 302);
        }

        $isSelf = $userId === (int) Auth::id();
        $isMainAdmin = $this->isDesignatedAdmin($target);

        return $this->adminPage('admin.user-detail', 'users', [
            'title' => 'Detail Pengguna',
            'target' => $target,
            'targetId' => $userId,
            'isSelf' => $isSelf,
            'isMainAdmin' => $isMainAdmin,
            'canChangeStatus' => !$isSelf && !$isMainAdmin,
        ]);
    }

    public function update(Request $request, string $id): Response
    {
        $userId = $this->idFromParam($id);
        $target = $userId > 0 ? User::find($userId) : null;

        if ($target === null || !empty($target['deleted_at'])) {
            $this->toast('error', 'Pengguna tidak ditemukan.');

            return redirect('/admin/pengguna', 302);
        }

        $detailUrl = '/admin/pengguna/' . $userId;

        // Role tidak pernah dibaca dari input panel. Role admin hanya berasal dari backend/database.
        $status = trim((string) $request->input('status', (string) $target['status']));

        if (!in_array($status, self::STATUSES, true)) {
            $this->toast('error', 'Status pengguna tidak valid.');

            return redirect($detailUrl, 302);
        }

        $oldRole = (string) $target['role'];
        $oldStatus = (string) $target['status'];

        if ($status === $oldStatus) {
            $this->toast('info', 'Tidak ada perubahan pada pengguna.');

            return redirect($detailUrl, 302);
        }

        $adminId = (int) Auth::id();

        if ($userId === $adminId) {
            $this->toast('error', 'Anda tidak dapat mengubah status akun sendiri.');

            return redirect($detailUrl, 302);
        }

        if ($this->isDesignatedAdmin($target)) {
            $this->toast('error', 'Akun administrator utama tidak dapat diubah statusnya dari panel pengguna.');

            return redirect($detailUrl, 302);
        }

        $targetIsActiveAdmin = $oldRole === 'admin' && $oldStatus === 'active';
        $newIsActiveAdmin = $oldRole === 'admin' && $status === 'active';

        if ($targetIsActiveAdmin && !$newIsActiveAdmin && User::activeAdminCount($userId) === 0) {
            $this->toast('error', 'Tidak dapat menonaktifkan admin aktif terakhir.');

            return redirect($detailUrl, 302);
        }

        User::update($userId, [
            'status' => $status,
        ]);

        $this->audit(
            $request,
            'user.update',
            'user',
            $userId,
            'Memperbarui status pengguna "' . (string) $target['name'] . '" (ID ' . $userId . '): ' . $oldStatus . ' menjadi ' . $status . '.',
        );
        $this->toast('success', 'Status pengguna "' . (string) $target['name'] . '" berhasil diperbarui.');

        return redirect($detailUrl, 302);
    }

    /**
     * Administrator utama = role admin dengan Google ID yang terdaftar di konfigurasi server.
     *
     * @param array<string, mixed> $target
     */
    private function isDesignatedAdmin(array $target): bool
    {
        return ($target['role'] ?? '') === 'admin'
            && Auth::isDesignatedAdminGoogleId(isset($target['google_id']) ? (string) $target['google_id'] : null);
    }
}
