<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\EventManagementService;
use App\Services\RegistrationService;

/**
 * Pendaftaran event (Gue Ikut), detail pendaftaran, dan pembatalan.
 */
final class RegistrationController extends UserController
{
    /**
     * POST /event/{slug}/daftar — daftar event sebagai peserta.
     */
    public function store(Request $request, string $slug): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $service = new RegistrationService();
        $result = $service->register((int) $user['id'], $slug);

        if ($result['code'] === 'not_found') {
            abort(404);
        }

        if ($result['ok'] && !empty($result['registration_id'])) {
            Session::flashSet('toast', [
                'type' => 'success',
                'message' => $result['message'],
            ]);

            return redirect('/pendaftaran/' . (int) $result['registration_id'], 302);
        }

        if ($result['code'] === 'duplicate' && !empty($result['registration_id'])) {
            Session::flashSet('toast', [
                'type' => 'warning',
                'message' => $result['message'],
            ]);

            return redirect('/pendaftaran/' . (int) $result['registration_id'], 302);
        }

        Session::flashSet('toast', [
            'type' => $result['code'] === 'error' ? 'error' : 'warning',
            'message' => $result['message'],
        ]);

        return redirect('/event/' . rawurlencode($slug), 302);
    }

    /**
     * GET /pendaftaran/{id} — detail pendaftaran dan status kepesertaan.
     */
    public function show(Request $request, string $id): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        if (!ctype_digit($id)) {
            abort(404);
        }

        EventManagementService::syncLifecycle();

        $service = new RegistrationService();
        $detail = $service->detailForUser((int) $user['id'], (int) $id);

        if ($detail === null) {
            abort(404);
        }

        $eventTitle = (string) ($detail['registration']['title'] ?? 'Event');

        return $this->page('user.registration-detail', 'aktivitas', [
            'title' => 'Detail Pendaftaran: ' . $eventTitle . ' — ' . config('app.name'),
            'detail' => $detail,
            'includeQrScript' => (bool) $detail['pass_active'],
        ]);
    }

    /**
     * POST /pendaftaran/{id}/batal — batalkan pendaftaran milik pengguna.
     */
    public function cancel(Request $request, string $id): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        if (!ctype_digit($id)) {
            abort(404);
        }

        $service = new RegistrationService();
        $result = $service->cancel((int) $user['id'], (int) $id);

        if ($result['code'] === 'not_found') {
            abort(404);
        }

        Session::flashSet('toast', [
            'type' => $result['ok'] ? 'success' : ($result['code'] === 'error' ? 'error' : 'warning'),
            'message' => $result['message'],
        ]);

        return redirect('/pendaftaran/' . (int) $id, 302);
    }
}
