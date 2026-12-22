<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Models\AdminActivityLog;
use App\Models\Event;
use App\Models\EventModerationLog;
use App\Services\EventManagementService;
use App\Services\EventService;

/**
 * Detail event admin: daftar event, riwayat moderasi otomatis, dan pembatalan.
 */
final class AdminEventController extends AdminController
{
    public function index(Request $request): Response
    {
        EventManagementService::syncLifecycle();

        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));

        if (!in_array($status, EventManagementService::EVENT_STATUSES, true)) {
            $status = '';
        }

        return $this->adminPage('admin.events.index', 'events', [
            'title' => 'Daftar Event',
            'statusMeta' => EventManagementService::eventStatusMeta(),
            'registrationMeta' => EventManagementService::registrationStatusMeta(),
            'events' => Event::listForAdmin($status !== '' ? $status : null, $search, 200),
            'statusFilter' => $status,
            'search' => $search,
            'counts' => Event::statusCounts(),
        ]);
    }

    public function pending(Request $request): Response
    {
        $this->toast('info', 'Antrean persetujuan manual sudah diganti dengan moderasi konten otomatis.');

        return redirect('/admin/moderasi', 302);
    }

    public function show(Request $request, string $id): Response
    {
        EventManagementService::syncLifecycle();

        $event = $this->findEvent($id);

        if ($event === null) {
            abort(404, 'Event tidak ditemukan.');
        }

        $presented = (new EventService())->present($event);
        $logs = AdminActivityLog::forTarget('event', (int) $event['id'], 12);
        $moderationLogs = EventModerationLog::forEvent((int) $event['id'], 12);
        $latestModeration = EventModerationLog::latestForEvent((int) $event['id']);

        return $this->adminPage('admin.events.show', 'events', [
            'title' => 'Detail Event: ' . (string) $event['title'],
            'event' => $event,
            'presented' => $presented,
            'logs' => $logs,
            'moderationLogs' => $moderationLogs,
            'latestModeration' => $latestModeration,
            'statusMeta' => EventManagementService::eventStatusMeta(),
            'registrationMeta' => EventManagementService::registrationStatusMeta(),
            'useLeaflet' => true,
            'includeEventFormScript' => true,
        ]);
    }

    public function cancel(Request $request, string $id): Response
    {
        $event = $this->findEvent($id);

        if ($event === null) {
            return $this->back('/admin/event', 'error', 'Event tidak ditemukan.');
        }

        $result = (new EventManagementService())->cancel($event);

        if (!$result['ok']) {
            return $this->back($this->returnPath($request, (int) $event['id']), 'error', $result['message']);
        }

        $this->audit(
            $request,
            'event.cancel',
            'event',
            (int) $event['id'],
            'Membatalkan event "' . (string) $event['title'] . '" (ID ' . (int) $event['id'] . ').',
        );

        return $this->back($this->returnPath($request, (int) $event['id']), 'success', $result['message']);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findEvent(string $id): ?array
    {
        $eventId = $this->idFromParam($id);

        return $eventId > 0 ? Event::findDetailed($eventId) : null;
    }

    /**
     * Hanya izinkan redirect balik ke halaman admin event yang dikenal.
     */
    private function returnPath(Request $request, int $eventId): string
    {
        $requested = trim((string) $request->input('return_to', ''));
        $allowed = ['/admin/event', '/admin/event/' . $eventId];

        return in_array($requested, $allowed, true) ? $requested : '/admin/event/' . $eventId;
    }

    private function back(string $path, string $type, string $message): Response
    {
        $this->toast($type, $message);

        return redirect($path, 302);
    }
}
