<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Models\AdminActivityLog;
use App\Models\OrganizerVerification;
use App\Services\OrganizerProfileService;

/**
 * Peninjauan verifikasi penyelenggara oleh admin.
 */
final class AdminVerificationController extends AdminController
{
    public function index(Request $request): Response
    {
        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));

        if (!in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $status = '';
        }

        return $this->adminPage('admin.verifications.index', 'verifications', [
            'title' => 'Verifikasi Penyelenggara',
            'verifications' => OrganizerVerification::listForAdmin($status, $search, 200),
            'counts' => OrganizerVerification::statusCounts(),
            'statusFilter' => $status,
            'search' => $search,
            'submissionMeta' => OrganizerProfileService::verificationSubmissionMeta(),
            'verificationMeta' => OrganizerProfileService::verificationMeta(),
        ]);
    }

    public function show(Request $request, string $id): Response
    {
        $verification = $this->findVerification($id);

        if ($verification === null) {
            abort(404, 'Pengajuan verifikasi tidak ditemukan.');
        }

        $profileId = (int) $verification['organizer_profile_id'];
        $service = new OrganizerProfileService();
        $reputation = $service->reputationFor($profileId, (int) $verification['user_id']);
        $history = OrganizerVerification::forProfile($profileId, 20);
        $logs = AdminActivityLog::forTarget('organizer_verification', (int) $verification['id'], 20);

        return $this->adminPage('admin.verifications.show', 'verifications', [
            'title' => 'Tinjau Verifikasi #' . (int) $verification['id'],
            'verification' => $verification,
            'reputation' => $reputation,
            'reputationLabel' => $service->reputationLabel(
                ['verification_status' => (string) ($verification['profile_verification_status'] ?? 'unverified')],
                $reputation,
            ),
            'history' => $history,
            'logs' => $logs,
            'submissionMeta' => OrganizerProfileService::verificationSubmissionMeta(),
            'verificationMeta' => OrganizerProfileService::verificationMeta(),
        ]);
    }

    public function approve(Request $request, string $id): Response
    {
        $verification = $this->findVerification($id);

        if ($verification === null) {
            return $this->back('/admin/verifikasi', 'error', 'Pengajuan verifikasi tidak ditemukan.');
        }

        $note = trim((string) $request->input('review_note', ''));
        $result = (new OrganizerProfileService())->approveVerification((int) $verification['id'], (int) Auth::id(), $note);

        if (!$result['ok']) {
            return $this->back($this->returnPath($request, (int) $verification['id']), 'error', $result['message']);
        }

        $this->audit(
            $request,
            'verification.approve',
            'organizer_verification',
            (int) $verification['id'],
            'Menyetujui verifikasi penyelenggara "' . (string) $verification['organization_name'] . '" (pengguna #' . (int) $verification['user_id'] . ', pengajuan #' . (int) $verification['id'] . ').'
                . ($note !== '' ? ' Catatan: ' . $note : ''),
        );

        return $this->back($this->returnPath($request, (int) $verification['id']), 'success', $result['message']);
    }

    public function reject(Request $request, string $id): Response
    {
        $verification = $this->findVerification($id);

        if ($verification === null) {
            return $this->back('/admin/verifikasi', 'error', 'Pengajuan verifikasi tidak ditemukan.');
        }

        $note = trim((string) $request->input('review_note', ''));
        $result = (new OrganizerProfileService())->rejectVerification((int) $verification['id'], (int) Auth::id(), $note);

        if (!$result['ok']) {
            return $this->back($this->returnPath($request, (int) $verification['id']), 'error', $result['message']);
        }

        $this->audit(
            $request,
            'verification.reject',
            'organizer_verification',
            (int) $verification['id'],
            'Menolak verifikasi penyelenggara "' . (string) $verification['organization_name'] . '" (pengguna #' . (int) $verification['user_id'] . ', pengajuan #' . (int) $verification['id'] . '). Alasan: ' . $note,
        );

        return $this->back($this->returnPath($request, (int) $verification['id']), 'success', $result['message']);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findVerification(string $id): ?array
    {
        $verificationId = $this->idFromParam($id);

        return $verificationId > 0 ? OrganizerVerification::findDetailed($verificationId) : null;
    }

    private function returnPath(Request $request, int $verificationId): string
    {
        $requested = trim((string) $request->input('return_to', ''));
        $allowed = ['/admin/verifikasi', '/admin/verifikasi/' . $verificationId];

        return in_array($requested, $allowed, true) ? $requested : '/admin/verifikasi/' . $verificationId;
    }

    private function back(string $path, string $type, string $message): Response
    {
        $this->toast($type, $message);

        return redirect($path, 302);
    }
}
