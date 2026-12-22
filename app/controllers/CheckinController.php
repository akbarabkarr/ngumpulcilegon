<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\Event;
use App\Services\CheckinService;
use App\Services\EventManagementService;
use App\Services\EventPassService;
use App\Services\EventTicketService;

/**
 * Pengelolaan peserta event dan check-in oleh penyelenggara pemilik event
 * atau admin.
 */
final class CheckinController extends UserController
{
    /**
     * GET /event/{slug}/peserta - halaman peserta, statistik, dan check-in.
     */
    public function participants(Request $request, string $slug): Response
    {
        $user = $this->actor();

        if ($user === null) {
            return redirect('/', 302);
        }

        EventManagementService::syncLifecycle();

        $event = $this->resolveEvent($slug);
        $this->authorize($event, $user);

        $detailed = Event::findBySlugDetailed($slug);
        $eventData = $detailed !== null ? $detailed : $event;
        $eventId = (int) $event['id'];

        $search = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('status', ''));
        $page = (int) $request->query('page', 1);

        $overview = (new CheckinService())->overview($eventId, $search, $status, $page, 20);
        $method = EventPassService::normalizeMethod($event['checkin_method'] ?? EventPassService::METHOD_QR);
        $isQr = $method === EventPassService::METHOD_QR;

        return $this->page('user.event-participants', 'jelajahi', [
            'title' => 'Peserta ' . (string) $event['title'] . ' - ' . config('app.name'),
            'event' => $eventData,
            'method' => $method,
            'isQr' => $isQr,
            'stats' => $overview['stats'],
            'participants' => $overview['participants'],
            'logs' => $overview['logs'],
            'search' => $overview['search'],
            'statusFilter' => $overview['status'],
            'page' => $overview['page'],
            'pages' => $overview['pages'],
            'total' => $overview['total'],
            'perPage' => $overview['per_page'],
            'failureLabels' => CheckinService::failureLabels(),
            'isAdminViewer' => Auth::userIsAdmin($user) && (int) $event['user_id'] !== (int) $user['id'],
            'includeQrScript' => $isQr,
            'includeCheckinScript' => $isQr,
        ]);
    }

    /**
     * GET /event/{slug}/peserta/{id}/tiket - data tiket QR untuk diunduh pengelola.
     */
    public function ticket(Request $request, string $slug, string $id): Response
    {
        $user = $this->actor();

        if ($user === null) {
            return $this->json([
                'ok' => false,
                'message' => 'Anda harus masuk terlebih dahulu.',
            ], 401)->withHeader('Cache-Control', 'no-store');
        }

        $event = Event::findRawBySlug($slug);

        if ($event === null) {
            return $this->json([
                'ok' => false,
                'message' => 'Event tidak ditemukan.',
            ], 404)->withHeader('Cache-Control', 'no-store');
        }

        if (!$this->canManage($event, $user)) {
            return $this->json([
                'ok' => false,
                'message' => 'Hanya penyelenggara event atau admin yang dapat mengunduh tiket peserta.',
            ], 403)->withHeader('Cache-Control', 'no-store');
        }

        $registrationId = ctype_digit($id) ? (int) $id : 0;

        if ($registrationId <= 0) {
            return $this->json([
                'ok' => false,
                'message' => 'Pendaftaran peserta tidak ditemukan.',
            ], 404)->withHeader('Cache-Control', 'no-store');
        }

        $result = (new EventTicketService())->build((int) $event['id'], $registrationId);

        if (empty($result['ok'])) {
            $status = match ((string) ($result['code'] ?? 'error')) {
                'not_found' => 404,
                'invalid_method', 'cancelled', 'already_checked_in', 'pass_inactive', 'invalid_status' => 409,
                default => 500,
            };

            return $this->json($result, $status)->withHeader('Cache-Control', 'no-store');
        }

        return $this->json($result, 200)->withHeader('Cache-Control', 'no-store');
    }

    /**
     * POST /event/{slug}/checkin/qr - validasi token Event Pass dan check-in.
     */
    public function checkInQr(Request $request, string $slug): Response
    {
        return $this->handleCheckin($request, $slug, EventPassService::METHOD_QR);
    }

    /**
     * POST /event/{slug}/checkin/manual - check-in manual dari daftar peserta.
     */
    public function checkInManual(Request $request, string $slug): Response
    {
        return $this->handleCheckin($request, $slug, EventPassService::METHOD_MANUAL);
    }

    private function handleCheckin(Request $request, string $slug, string $type): Response
    {
        $user = $this->actor();

        if ($user === null) {
            if ($request->wantsJson()) {
                return $this->json([
                    'ok' => false,
                    'code' => 'unauthenticated',
                    'message' => 'Anda harus masuk terlebih dahulu.',
                ], 401);
            }

            return redirect('/', 302);
        }

        $event = Event::findRawBySlug($slug);

        if ($event === null) {
            if ($request->wantsJson()) {
                return $this->json([
                    'ok' => false,
                    'code' => 'not_found',
                    'message' => 'Event tidak ditemukan.',
                ], 404);
            }

            abort(404);
        }

        if (!$this->canManage($event, $user)) {
            if ($request->wantsJson()) {
                return $this->json([
                    'ok' => false,
                    'code' => 'forbidden',
                    'message' => 'Hanya penyelenggara event atau admin yang dapat mengelola check-in.',
                ], 403);
            }

            abort(403, 'Hanya penyelenggara event atau admin yang dapat mengelola check-in.');
        }

        $eventId = (int) $event['id'];
        $actorId = (int) $user['id'];
        $service = new CheckinService();

        if ($type === EventPassService::METHOD_QR) {
            $token = $request->input('token', '');
            $result = $service->checkInQr($eventId, is_scalar($token) ? (string) $token : '', $actorId, $request->ip);
        } else {
            $rawId = $request->input('registration_id', '');
            $rawId = is_scalar($rawId) ? trim((string) $rawId) : '';
            $registrationId = $rawId !== '' && ctype_digit($rawId) ? (int) $rawId : 0;
            $result = $service->checkInManual($eventId, $registrationId, $actorId, $request->ip);
        }

        if ($this->expectsJson($request)) {
            return $this->json($result, $this->httpStatus($result))
                ->withHeader('Cache-Control', 'no-store');
        }

        $toastType = 'info';

        if (!empty($result['ok'])) {
            $toastType = 'success';

            $participant = is_array($result['participant'] ?? null) ? $result['participant'] : [];

            Session::flashSet('checkin_success', [
                'participant_name' => (string) ($participant['name'] ?? ''),
                'event_title' => (string) ($event['title'] ?? ''),
            ]);
        } elseif (($result['code'] ?? '') === 'error') {
            $toastType = 'error';
        } else {
            $toastType = 'warning';
        }

        Session::flashSet('toast', [
            'type' => $toastType,
            'message' => (string) ($result['message'] ?? 'Permintaan check-in selesai.'),
        ]);

        return redirect('/event/' . rawurlencode($slug) . '/peserta', 302);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function actor(): ?array
    {
        return Auth::user();
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveEvent(string $slug): array
    {
        $event = Event::findRawBySlug($slug);

        if ($event === null) {
            abort(404, 'Event tidak ditemukan.');
        }

        return $event;
    }

    /**
     * @param array<string, mixed> $event
     * @param array<string, mixed> $user
     */
    private function authorize(array $event, array $user): void
    {
        if (!$this->canManage($event, $user)) {
            abort(403, 'Hanya penyelenggara event atau admin yang dapat mengelola peserta event ini.');
        }
    }

    /**
     * @param array<string, mixed> $event
     * @param array<string, mixed> $user
     */
    private function canManage(array $event, array $user): bool
    {
        if (Auth::userIsAdmin($user)) {
            return true;
        }

        return (int) ($event['user_id'] ?? 0) === (int) ($user['id'] ?? 0);
    }

    private function expectsJson(Request $request): bool
    {
        return $request->wantsJson() || $request->isJson();
    }

    /**
     * @param array<string, mixed> $result
     */
    private function httpStatus(array $result): int
    {
        if (!empty($result['ok'])) {
            return 200;
        }

        return match ((string) ($result['code'] ?? 'error')) {
            'not_found' => 404,
            'forbidden' => 403,
            'already_used', 'already_checked_in', 'cancelled', 'wrong_method', 'invalid_event_status', 'revoked_pass' => 409,
            'invalid_token', 'invalid_status' => 422,
            default => 500,
        };
    }
}
