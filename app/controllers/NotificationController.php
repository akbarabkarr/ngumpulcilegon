<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\Notification;

/**
 * Halaman Notifikasi pengguna.
 */
final class NotificationController extends UserController
{
    public function index(Request $request): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $userId = (int) $user['id'];

        return $this->page('user.notifikasi', 'notifikasi', [
            'title' => 'Notifikasi — ' . config('app.name'),
            'notifications' => Notification::forUser($userId),
            'unreadCount' => Notification::unreadCountForUser($userId),
        ]);
    }

    /**
     * GET /api/notifications/unread — jumlah notifikasi belum dibaca (JSON).
     */
    public function unreadCount(Request $request): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return Response::json(['unread' => 0], 401)->withHeader('Cache-Control', 'no-store');
        }

        $unread = Notification::unreadCountForUser((int) $user['id']);

        return Response::json([
            'unread' => $unread,
            'label' => $unread > 99 ? '99+' : (string) $unread,
        ])->withHeader('Cache-Control', 'no-store');
    }

    public function markAllRead(Request $request): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $updated = Notification::markAllReadForUser((int) $user['id']);

        Session::flashSet('toast', $updated > 0
            ? [
                'type' => 'success',
                'message' => 'Semua notifikasi telah ditandai sudah dibaca.',
            ]
            : [
                'type' => 'info',
                'message' => 'Tidak ada notifikasi baru yang perlu ditandai.',
            ]);

        return redirect('/notifikasi', 302);
    }
}
