<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Models\AdminActivityLog;
use App\Models\EventReport;
use App\Models\OrganizerViolation;
use App\Services\OrganizerProfileService;
use App\Services\ReportService;

/**
 * Daftar laporan, investigasi, dan tindakan admin atas laporan pengguna.
 */
final class AdminReportController extends AdminController
{
    public function index(Request $request): Response
    {
        $status = trim((string) $request->query('status', ''));
        $type = trim((string) $request->query('type', ''));
        $search = trim((string) $request->query('q', ''));

        if (!in_array($status, EventReport::STATUSES, true)) {
            $status = '';
        }

        $categoryMeta = ReportService::categoryMeta();

        if ($type !== '' && !array_key_exists($type, $categoryMeta)) {
            $type = '';
        }

        return $this->adminPage('admin.reports.index', 'reports', [
            'title' => 'Laporan Pengguna',
            'reports' => EventReport::listForAdmin([
                'status' => $status,
                'report_type' => $type,
                'q' => $search,
            ], 200),
            'counts' => EventReport::statusCounts(),
            'statusFilter' => $status,
            'typeFilter' => $type,
            'search' => $search,
            'statusMeta' => ReportService::statusMeta(),
            'categoryMeta' => $categoryMeta,
        ]);
    }

    public function show(Request $request, string $id): Response
    {
        $report = $this->findReport($id);

        if ($report === null) {
            abort(404, 'Laporan tidak ditemukan.');
        }

        $service = new ReportService();
        $targetProfile = $service->targetProfile($report);
        $violations = $targetProfile !== null
            ? OrganizerViolation::forProfile((int) $targetProfile['id'], 20)
            : [];
        $logs = AdminActivityLog::forTarget('event_report', (int) $report['id'], 30);
        $reputation = null;

        if ($targetProfile !== null) {
            $reputation = (new OrganizerProfileService())->reputationFor((int) $targetProfile['id'], (int) $targetProfile['user_id']);
        }

        return $this->adminPage('admin.reports.show', 'reports', [
            'title' => 'Investigasi Laporan #' . (int) $report['id'],
            'report' => $report,
            'targetProfile' => $targetProfile,
            'reputation' => $reputation,
            'violations' => $violations,
            'logs' => $logs,
            'statusMeta' => ReportService::statusMeta(),
            'categoryMeta' => ReportService::categoryMeta(),
            'violationTypes' => OrganizerProfileService::VIOLATION_TYPES,
            'adminActions' => ReportService::ADMIN_ACTIONS,
        ]);
    }

    public function startReview(Request $request, string $id): Response
    {
        $report = $this->findReport($id);

        if ($report === null) {
            return $this->back('/admin/laporan', 'error', 'Laporan tidak ditemukan.');
        }

        $note = trim((string) $request->input('admin_note', ''));
        $result = (new ReportService())->startReview((int) $report['id'], (int) Auth::id(), $note);

        if (!$result['ok']) {
            return $this->back('/admin/laporan/' . (int) $report['id'], 'error', $result['message']);
        }

        $this->audit(
            $request,
            'report.start_review',
            'event_report',
            (int) $report['id'],
            'Mulai menginvestigasi laporan #' . (int) $report['id'] . ' (' . ReportService::typeLabel((string) $report['report_type']) . ').'
                . ($note !== '' ? ' Catatan: ' . $note : ''),
        );

        return $this->back('/admin/laporan/' . (int) $report['id'], 'success', $result['message']);
    }

    public function addAction(Request $request, string $id): Response
    {
        $report = $this->findReport($id);

        if ($report === null) {
            return $this->back('/admin/laporan', 'error', 'Laporan tidak ditemukan.');
        }

        $input = $this->actionInput($request);
        $result = (new ReportService())->addAction((int) $report['id'], (int) Auth::id(), $input);

        if (!$result['ok']) {
            return $this->back('/admin/laporan/' . (int) $report['id'], 'error', $result['message']);
        }

        $this->audit(
            $request,
            'report.action',
            'event_report',
            (int) $report['id'],
            'Mencatat tindakan pada laporan #' . (int) $report['id'] . ': ' . $input['admin_note']
                . $this->violationAuditSuffix($input),
        );

        return $this->back('/admin/laporan/' . (int) $report['id'], 'success', $result['message']);
    }

    public function resolve(Request $request, string $id): Response
    {
        $report = $this->findReport($id);

        if ($report === null) {
            return $this->back('/admin/laporan', 'error', 'Laporan tidak ditemukan.');
        }

        $input = $this->actionInput($request);
        $result = (new ReportService())->resolve((int) $report['id'], (int) Auth::id(), $input);

        if (!$result['ok']) {
            return $this->back('/admin/laporan/' . (int) $report['id'], 'error', $result['message']);
        }

        $this->audit(
            $request,
            'report.resolve',
            'event_report',
            (int) $report['id'],
            'Menyelesaikan laporan #' . (int) $report['id'] . '. Catatan: ' . $input['admin_note']
                . $this->violationAuditSuffix($input),
        );

        return $this->back('/admin/laporan/' . (int) $report['id'], 'success', $result['message']);
    }

    public function dismiss(Request $request, string $id): Response
    {
        $report = $this->findReport($id);

        if ($report === null) {
            return $this->back('/admin/laporan', 'error', 'Laporan tidak ditemukan.');
        }

        $note = trim((string) $request->input('admin_note', ''));
        $result = (new ReportService())->dismiss((int) $report['id'], (int) Auth::id(), $note);

        if (!$result['ok']) {
            return $this->back('/admin/laporan/' . (int) $report['id'], 'error', $result['message']);
        }

        $this->audit(
            $request,
            'report.dismiss',
            'event_report',
            (int) $report['id'],
            'Menutup laporan #' . (int) $report['id'] . ' tanpa tindakan. Alasan: ' . $note,
        );

        return $this->back('/admin/laporan/' . (int) $report['id'], 'success', $result['message']);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findReport(string $id): ?array
    {
        $reportId = $this->idFromParam($id);

        return $reportId > 0 ? EventReport::findDetailed($reportId) : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function actionInput(Request $request): array
    {
        return [
            'admin_note' => trim((string) $request->input('admin_note', '')),
            'confirm_violation' => (string) $request->input('confirm_violation', ''),
            'violation_type' => trim((string) $request->input('violation_type', '')),
            'violation_description' => trim((string) $request->input('violation_description', '')),
            'action_taken' => trim((string) $request->input('action_taken', 'teguran')),
        ];
    }

    /**
     * @param array<string, mixed> $input
     */
    private function violationAuditSuffix(array $input): string
    {
        if ((string) ($input['confirm_violation'] ?? '') !== '1') {
            return '';
        }

        $type = (string) ($input['violation_type'] ?? '');
        $action = (string) ($input['action_taken'] ?? '');

        return ' [Pelanggaran dikonfirmasi: ' . (OrganizerProfileService::VIOLATION_TYPES[$type] ?? $type)
            . '; Tindakan: ' . (ReportService::ADMIN_ACTIONS[$action] ?? $action) . ']';
    }

    private function back(string $path, string $type, string $message): Response
    {
        $this->toast($type, $message);

        return redirect($path, 302);
    }
}
