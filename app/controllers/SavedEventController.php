<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\Event;
use App\Models\SavedEvent;
use App\Services\EventManagementService;
use App\Services\EventService;

/**
 * Event tersimpan pengguna: halaman daftar dan toggle simpan/hapus.
 */
final class SavedEventController extends UserController
{
    public function index(Request $request): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        EventManagementService::syncLifecycle();

        $savedEvents = (new EventService())->savedForUser((int) $user['id']);

        return $this->page('user.event-tersimpan', 'tersimpan', [
            'title' => 'Event Tersimpan — ' . config('app.name'),
            'savedEvents' => $savedEvents,
        ]);
    }

    public function toggle(Request $request, string $slug): Response
    {
        $user = Auth::user();

        if ($user === null) {
            if ($request->wantsJson()) {
                return Response::json([
                    'ok' => false,
                    'error' => [
                        'status' => 401,
                        'message' => 'Silakan masuk untuk menyimpan event.',
                    ],
                ], 401)->withHeader('Cache-Control', 'no-store');
            }

            return redirect('/', 302);
        }

        $event = Event::findRawBySlug($slug);

        if ($event === null || (string) ($event['event_status'] ?? '') !== 'approved') {
            if ($request->wantsJson()) {
                return Response::json([
                    'ok' => false,
                    'error' => [
                        'status' => 404,
                        'message' => 'Event tidak ditemukan.',
                    ],
                ], 404)->withHeader('Cache-Control', 'no-store');
            }

            abort(404);
        }

        $saved = SavedEvent::toggle((int) $user['id'], (int) $event['id']);
        $message = $saved
            ? 'Event disimpan. Lihat di halaman Event Tersimpan.'
            : 'Event dihapus dari simpanan.';

        if ($request->wantsJson()) {
            return Response::json([
                'ok' => true,
                'saved' => $saved,
                'message' => $message,
            ])->withHeader('Cache-Control', 'no-store');
        }

        Session::flashSet('toast', [
            'type' => 'success',
            'message' => $message,
        ]);

        $redirectTo = '/event/' . rawurlencode($slug);
        $referer = trim((string) ($request->header('referer') ?? ''));
        $appUrl = rtrim((string) config('app.url', ''), '/');

        $refererIsSafe = $referer !== ''
            && !str_contains($referer, '\\')
            && preg_match('/[\x00-\x1F\x7F]/', $referer) !== 1;

        if ($refererIsSafe && str_starts_with($referer, '/') && !str_starts_with($referer, '//')) {
            $redirectTo = $referer;
        } elseif ($refererIsSafe && $appUrl !== '' && str_starts_with($referer, $appUrl . '/')) {
            $redirectTo = $referer;
        }

        return redirect($redirectTo, 302);
    }
}
