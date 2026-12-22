<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\Event;
use App\Models\EventReport;
use App\Models\OrganizerProfile;
use App\Services\ReportService;

/**
 * Pelaporan oleh pengguna: laporan event, laporan penyelenggara, dan daftar
 * laporan milik sendiri.
 */
final class ReportController extends UserController
{
    public function index(Request $request): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $userId = (int) $user['id'];

        return $this->page('user.laporan-saya', 'laporan', [
            'title' => 'Laporan Saya - ' . config('app.name'),
            'reports' => EventReport::forReporter($userId, 50),
            'openCount' => EventReport::countOpenForReporter($userId),
            'statusMeta' => ReportService::statusMeta(),
            'categoryMeta' => ReportService::categoryMeta(),
        ]);
    }

    public function show(Request $request, string $id): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $reportId = ctype_digit($id) ? (int) $id : 0;
        $report = $reportId > 0 ? EventReport::findDetailed($reportId) : null;

        if ($report === null || (int) ($report['reporter_id'] ?? 0) !== (int) $user['id']) {
            abort(404, 'Laporan tidak ditemukan.');
        }

        return $this->page('user.laporan-detail', 'laporan', [
            'title' => 'Detail Laporan #' . $reportId . ' - ' . config('app.name'),
            'report' => $report,
            'statusMeta' => ReportService::statusMeta(),
            'categoryMeta' => ReportService::categoryMeta(),
        ]);
    }

    public function eventForm(Request $request, string $slug): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $event = Event::findRawBySlug($slug);

        if ($event === null) {
            abort(404, 'Event tidak ditemukan.');
        }

        $userId = (int) $user['id'];

        if ((int) $event['user_id'] === $userId) {
            Session::flashSet('toast', ['type' => 'warning', 'message' => 'Anda tidak dapat melaporkan event milik sendiri.']);

            return redirect('/event/' . rawurlencode($slug), 302);
        }

        if (!in_array((string) $event['event_status'], ['approved', 'completed', 'cancelled'], true)) {
            abort(404, 'Event tidak ditemukan.');
        }

        $alreadyOpen = EventReport::hasOpenForEvent($userId, (int) $event['id']);
        $errors = flash('errors', []);

        return $this->page('user.lapor-form', 'jelajahi', [
            'title' => 'Laporkan Event - ' . config('app.name'),
            'reportTarget' => 'event',
            'target' => $event,
            'targetLabel' => (string) ($event['title'] ?? 'Event'),
            'targetMeta' => 'Event ID #' . (int) $event['id'],
            'actionUrl' => url('/lapor/event/' . rawurlencode($slug)),
            'backUrl' => url('/event/' . rawurlencode($slug)),
            'categories' => ReportService::categoriesFor('event'),
            'errors' => is_array($errors) ? $errors : [],
            'alreadyOpen' => $alreadyOpen,
        ]);
    }

    public function storeEvent(Request $request, string $slug): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $files = $request->files();
        $file = isset($files['evidence']) && is_array($files['evidence']) ? $files['evidence'] : null;
        $input = [
            'report_type' => (string) $request->input('report_type', ''),
            'description' => (string) $request->input('description', ''),
        ];

        $service = new ReportService();
        $result = $service->submitEvent((int) $user['id'], $slug, $input, $file);

        if ($result['ok']) {
            Session::flashSet('toast', ['type' => 'success', 'message' => $result['message']]);

            return redirect('/laporan', 302);
        }

        if ($result['code'] === 'not_found') {
            abort(404, 'Event tidak ditemukan.');
        }

        Session::flashSet('_old', $input);
        Session::flashSet('errors', $result['errors']);
        Session::flashSet('toast', [
            'type' => in_array($result['code'], ['validation', 'error'], true) ? 'error' : 'warning',
            'message' => $result['message'],
        ]);

        return redirect('/lapor/event/' . rawurlencode($slug), 302);
    }

    public function organizerForm(Request $request, string $id): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $profileId = ctype_digit($id) ? (int) $id : 0;
        $profile = $profileId > 0 ? OrganizerProfile::findPublicDetailed($profileId) : null;

        if ($profile === null) {
            abort(404, 'Profil penyelenggara tidak ditemukan.');
        }

        $userId = (int) $user['id'];

        if ((int) $profile['user_id'] === $userId) {
            Session::flashSet('toast', ['type' => 'warning', 'message' => 'Anda tidak dapat melaporkan profil penyelenggara milik sendiri.']);

            return redirect('/penyelenggara/' . $profileId, 302);
        }

        $alreadyOpen = EventReport::hasOpenForOrganizer($userId, (int) $profile['user_id']);
        $errors = flash('errors', []);

        return $this->page('user.lapor-form', 'jelajahi', [
            'title' => 'Laporkan Penyelenggara - ' . config('app.name'),
            'reportTarget' => 'organizer',
            'target' => $profile,
            'targetLabel' => (string) ($profile['organization_name'] ?? 'Penyelenggara'),
            'targetMeta' => 'Penyelenggara: ' . (string) ($profile['owner_name'] ?? '-'),
            'actionUrl' => url('/lapor/penyelenggara/' . $profileId),
            'backUrl' => url('/penyelenggara/' . $profileId),
            'categories' => ReportService::categoriesFor('organizer'),
            'errors' => is_array($errors) ? $errors : [],
            'alreadyOpen' => $alreadyOpen,
        ]);
    }

    public function storeOrganizer(Request $request, string $id): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $profileId = ctype_digit($id) ? (int) $id : 0;

        if ($profileId < 1) {
            abort(404, 'Profil penyelenggara tidak ditemukan.');
        }

        $files = $request->files();
        $file = isset($files['evidence']) && is_array($files['evidence']) ? $files['evidence'] : null;
        $input = [
            'report_type' => (string) $request->input('report_type', ''),
            'description' => (string) $request->input('description', ''),
        ];

        $result = (new ReportService())->submitOrganizer((int) $user['id'], $profileId, $input, $file);

        if ($result['ok']) {
            Session::flashSet('toast', ['type' => 'success', 'message' => $result['message']]);

            return redirect('/laporan', 302);
        }

        if ($result['code'] === 'not_found') {
            abort(404, 'Profil penyelenggara tidak ditemukan.');
        }

        Session::flashSet('_old', $input);
        Session::flashSet('errors', $result['errors']);
        Session::flashSet('toast', [
            'type' => in_array($result['code'], ['validation', 'error'], true) ? 'error' : 'warning',
            'message' => $result['message'],
        ]);

        return redirect('/lapor/penyelenggara/' . $profileId, 302);
    }
}
