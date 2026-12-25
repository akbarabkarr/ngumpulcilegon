<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Models\AdminActivityLog;
use App\Models\Community;
use App\Models\CommunityVerification;
use App\Services\CommunityService;

/**
 * Manajemen komunitas dan peninjauan verifikasi komunitas oleh admin.
 */
final class AdminCommunityController extends AdminController
{
    public function index(Request $request): Response
    {
        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));

        if (!in_array($status, ['active', 'inactive'], true)) {
            $status = '';
        }

        $counts = CommunityVerification::statusCounts();
        $stats = Community::directoryStats();

        return $this->adminPage('admin.communities.index', 'communities', [
            'title' => 'Manajemen Komunitas',
            'communities' => Community::listForAdmin($search, $status, 200),
            'verificationCounts' => $counts,
            'stats' => $stats,
            'statusFilter' => $status,
            'search' => $search,
            'verificationMeta' => CommunityService::verificationMeta(),
        ]);
    }

    public function toggleFeatured(Request $request, string $id): Response
    {
        $community = $this->findCommunity($id);

        if ($community === null) {
            $this->toast('error', 'Komunitas tidak ditemukan.');

            return redirect('/admin/komunitas', 302);
        }

        $communityId = (int) $community['id'];
        $featured = (int) ($community['is_featured'] ?? 0) !== 1;
        Community::update($communityId, ['is_featured' => $featured ? 1 : 0]);

        $this->audit(
            $request,
            'community.featured',
            'community',
            $communityId,
            ($featured ? 'Menandai' : 'Melepas') . ' komunitas "' . (string) $community['name'] . '" sebagai komunitas unggulan.',
        );
        $this->toast('success', $featured
            ? 'Komunitas ditandai sebagai unggulan.'
            : 'Komunitas tidak lagi ditandai unggulan.');

        return redirect($this->returnPath($request, '/admin/komunitas'), 302);
    }

    public function toggleStatus(Request $request, string $id): Response
    {
        $community = $this->findCommunity($id);

        if ($community === null) {
            $this->toast('error', 'Komunitas tidak ditemukan.');

            return redirect('/admin/komunitas', 302);
        }

        $communityId = (int) $community['id'];
        $nextStatus = (string) $community['status'] === 'active' ? 'inactive' : 'active';
        Community::update($communityId, ['status' => $nextStatus]);

        $this->audit(
            $request,
            'community.status',
            'community',
            $communityId,
            'Mengubah status komunitas "' . (string) $community['name'] . '" menjadi ' . $nextStatus . '.',
        );
        $this->toast('success', $nextStatus === 'active'
            ? 'Komunitas berhasil diaktifkan.'
            : 'Komunitas berhasil dinonaktifkan.');

        return redirect($this->returnPath($request, '/admin/komunitas'), 302);
    }

    public function verifications(Request $request): Response
    {
        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));

        if (!in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $status = '';
        }

        return $this->adminPage('admin.communities.verifications-index', 'community_verifications', [
            'title' => 'Verifikasi Komunitas',
            'verifications' => CommunityVerification::listForAdmin($status, $search, 200),
            'counts' => CommunityVerification::statusCounts(),
            'statusFilter' => $status,
            'search' => $search,
            'submissionMeta' => CommunityService::submissionMeta(),
            'verificationMeta' => CommunityService::verificationMeta(),
        ]);
    }

    public function showVerification(Request $request, string $id): Response
    {
        $verification = $this->findVerification($id);

        if ($verification === null) {
            abort(404, 'Pengajuan verifikasi komunitas tidak ditemukan.');
        }

        $verificationId = (int) $verification['id'];
        $communityId = (int) $verification['community_id'];

        return $this->adminPage('admin.communities.verification-show', 'community_verifications', [
            'title' => 'Tinjau Verifikasi Komunitas #' . $verificationId,
            'verification' => $verification,
            'history' => CommunityVerification::forCommunity($communityId, 20),
            'logs' => AdminActivityLog::forTarget('community_verification', $verificationId, 20),
            'submissionMeta' => CommunityService::submissionMeta(),
            'verificationMeta' => CommunityService::verificationMeta(),
        ]);
    }

    public function approveVerification(Request $request, string $id): Response
    {
        $verification = $this->findVerification($id);

        if ($verification === null) {
            return $this->back('/admin/komunitas/verifikasi', 'error', 'Pengajuan verifikasi komunitas tidak ditemukan.');
        }

        $verificationId = (int) $verification['id'];
        $note = $request->input('review_note', '');
        $result = (new CommunityService())->approveVerification(
            $verificationId,
            (int) Auth::id(),
            is_scalar($note) ? (string) $note : '',
        );

        if (!$result['ok']) {
            return $this->back($this->returnPath($request, '/admin/komunitas/verifikasi/' . $verificationId), 'error', $result['message']);
        }

        $cleanNote = is_scalar($note) ? trim((string) $note) : '';
        $this->audit(
            $request,
            'community_verification.approve',
            'community_verification',
            $verificationId,
            'Menyetujui verifikasi komunitas "' . (string) $verification['community_name'] . '" (komunitas #' . (int) $verification['community_id'] . ', pengajuan #' . $verificationId . ').'
                . ($cleanNote !== '' ? ' Catatan: ' . $cleanNote : ''),
        );

        return $this->back($this->returnPath($request, '/admin/komunitas/verifikasi/' . $verificationId), 'success', $result['message']);
    }

    public function rejectVerification(Request $request, string $id): Response
    {
        $verification = $this->findVerification($id);

        if ($verification === null) {
            return $this->back('/admin/komunitas/verifikasi', 'error', 'Pengajuan verifikasi komunitas tidak ditemukan.');
        }

        $verificationId = (int) $verification['id'];
        $note = $request->input('review_note', '');
        $result = (new CommunityService())->rejectVerification(
            $verificationId,
            (int) Auth::id(),
            is_scalar($note) ? (string) $note : '',
        );

        if (!$result['ok']) {
            return $this->back($this->returnPath($request, '/admin/komunitas/verifikasi/' . $verificationId), 'error', $result['message']);
        }

        $cleanNote = is_scalar($note) ? trim((string) $note) : '';
        $this->audit(
            $request,
            'community_verification.reject',
            'community_verification',
            $verificationId,
            'Menolak verifikasi komunitas "' . (string) $verification['community_name'] . '" (komunitas #' . (int) $verification['community_id'] . ', pengajuan #' . $verificationId . '). Alasan: ' . $cleanNote,
        );

        return $this->back($this->returnPath($request, '/admin/komunitas/verifikasi/' . $verificationId), 'success', $result['message']);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findCommunity(string $id): ?array
    {
        $communityId = $this->idFromParam($id);

        return $communityId > 0 ? Community::findDetailedById($communityId) : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findVerification(string $id): ?array
    {
        $verificationId = $this->idFromParam($id);

        return $verificationId > 0 ? CommunityVerification::findDetailed($verificationId) : null;
    }

    private function returnPath(Request $request, string $default): string
    {
        $requested = trim((string) $request->input('return_to', ''));
        $allowed = ['/admin/komunitas', '/admin/komunitas/verifikasi', $default];

        return in_array($requested, $allowed, true) ? $requested : $default;
    }

    private function back(string $path, string $type, string $message): Response
    {
        $this->toast($type, $message);

        return redirect($path, 302);
    }
}
