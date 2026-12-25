<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Models\AdminActivityLog;
use App\Models\UmkmVerification;
use App\Services\UmkmRegistrationService;

/**
 * Moderasi pengajuan UMKM oleh admin.
 *
 * Admin dapat melihat antrean pengajuan, memeriksa detail usaha,
 * menandai sedang diperiksa, menyetujui, meminta perbaikan, atau menolak.
 */
final class AdminUmkmModerationController extends AdminController
{
    public function index(Request $request): Response
    {
        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));

        if (!in_array($status, ['pending', 'under_review', 'needs_revision', 'approved', 'rejected'], true)) {
            $status = '';
        }

        return $this->adminPage('admin.umkm-moderation.index', 'umkm_moderation', [
            'title' => 'Moderasi UMKM',
            'verifications' => UmkmVerification::listForAdmin($status, $search, 200),
            'counts' => UmkmVerification::statusCounts(),
            'statusFilter' => $status,
            'search' => $search,
            'statusMeta' => UmkmRegistrationService::statusMeta(),
        ]);
    }

    public function show(Request $request, string $id): Response
    {
        $verification = $this->findVerification($id);

        if ($verification === null) {
            abort(404, 'Pengajuan UMKM tidak ditemukan.');
        }

        $service = new UmkmRegistrationService();
        $snapshot = $service->decodeSnapshot($verification['submitted_data'] ?? null);
        $history = UmkmVerification::historyForUmkm((int) $verification['umkm_id'], 20);
        $logs = AdminActivityLog::forTarget('umkm_verification', (int) $verification['id'], 20);
        $isRevision = (string) ($verification['umkm_verification_status'] ?? '') === 'approved';
        $status = (string) ($verification['status'] ?? 'pending');
        $canModerate = in_array($status, ['pending', 'under_review'], true);

        return $this->adminPage('admin.umkm-moderation.show', 'umkm_moderation', [
            'title' => 'Tinjau Pengajuan UMKM #' . (int) $verification['id'],
            'verification' => $verification,
            'snapshot' => $snapshot,
            'history' => $history,
            'logs' => $logs,
            'isRevision' => $isRevision,
            'canModerate' => $canModerate,
            'statusMeta' => UmkmRegistrationService::statusMeta(),
            'useLeaflet' => true,
        ]);
    }

    public function underReview(Request $request, string $id): Response
    {
        $verification = $this->findVerification($id);

        if ($verification === null) {
            return $this->back('/admin/umkm/pengajuan', 'error', 'Pengajuan UMKM tidak ditemukan.');
        }

        $result = (new UmkmRegistrationService())->markUnderReview((int) $verification['id'], (int) Auth::id());

        if (!$result['ok']) {
            return $this->back('/admin/umkm/pengajuan/' . (int) $verification['id'], 'error', $result['message']);
        }

        $this->audit(
            $request,
            'umkm_moderation.review',
            'umkm_verification',
            (int) $verification['id'],
            'Menandai pengajuan UMKM "' . (string) $verification['umkm_name'] . '" sedang diperiksa.',
        );

        return $this->back('/admin/umkm/pengajuan/' . (int) $verification['id'], 'success', $result['message']);
    }

    public function approve(Request $request, string $id): Response
    {
        $verification = $this->findVerification($id);

        if ($verification === null) {
            return $this->back('/admin/umkm/pengajuan', 'error', 'Pengajuan UMKM tidak ditemukan.');
        }

        $note = trim((string) $request->input('review_note', ''));
        $result = (new UmkmRegistrationService())->approve((int) $verification['id'], (int) Auth::id(), $note);

        if (!$result['ok']) {
            return $this->back('/admin/umkm/pengajuan/' . (int) $verification['id'], 'error', $result['message']);
        }

        $this->audit(
            $request,
            'umkm_moderation.approve',
            'umkm_verification',
            (int) $verification['id'],
            'Menyetujui pengajuan UMKM "' . (string) $verification['umkm_name'] . '" (UMKM #' . (int) $verification['umkm_id'] . ').'
                . ($note !== '' ? ' Catatan: ' . $note : ''),
        );

        return $this->back('/admin/umkm/pengajuan/' . (int) $verification['id'], 'success', $result['message']);
    }

    public function requestRevision(Request $request, string $id): Response
    {
        $verification = $this->findVerification($id);

        if ($verification === null) {
            return $this->back('/admin/umkm/pengajuan', 'error', 'Pengajuan UMKM tidak ditemukan.');
        }

        $note = trim((string) $request->input('review_note', ''));
        $result = (new UmkmRegistrationService())->requestRevision((int) $verification['id'], (int) Auth::id(), $note);

        if (!$result['ok']) {
            return $this->back('/admin/umkm/pengajuan/' . (int) $verification['id'], 'error', $result['message']);
        }

        $this->audit(
            $request,
            'umkm_moderation.revision',
            'umkm_verification',
            (int) $verification['id'],
            'Meminta perbaikan pengajuan UMKM "' . (string) $verification['umkm_name'] . '". Catatan: ' . $note,
        );

        return $this->back('/admin/umkm/pengajuan/' . (int) $verification['id'], 'success', $result['message']);
    }

    public function reject(Request $request, string $id): Response
    {
        $verification = $this->findVerification($id);

        if ($verification === null) {
            return $this->back('/admin/umkm/pengajuan', 'error', 'Pengajuan UMKM tidak ditemukan.');
        }

        $note = trim((string) $request->input('review_note', ''));
        $result = (new UmkmRegistrationService())->reject((int) $verification['id'], (int) Auth::id(), $note);

        if (!$result['ok']) {
            return $this->back('/admin/umkm/pengajuan/' . (int) $verification['id'], 'error', $result['message']);
        }

        $this->audit(
            $request,
            'umkm_moderation.reject',
            'umkm_verification',
            (int) $verification['id'],
            'Menolak pengajuan UMKM "' . (string) $verification['umkm_name'] . '". Alasan: ' . $note,
        );

        return $this->back('/admin/umkm/pengajuan/' . (int) $verification['id'], 'success', $result['message']);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findVerification(string $id): ?array
    {
        $verificationId = $this->idFromParam($id);

        return $verificationId > 0 ? UmkmVerification::findDetailed($verificationId) : null;
    }

    private function back(string $path, string $type, string $message): Response
    {
        $this->toast($type, $message);

        return redirect($path, 302);
    }
}
