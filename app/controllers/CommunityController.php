<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\Community;
use App\Models\CommunityCategory;
use App\Models\CommunityMember;
use App\Models\District;
use App\Services\CommunityService;

/**
 * Direktori komunitas: daftar, detail, pembuatan, pengelolaan,
 * keanggotaan, pengumuman, dan pengajuan verifikasi.
 */
final class CommunityController extends UserController
{
    public function index(Request $request): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $service = new CommunityService();
        $directory = $service->directory([
            'q' => $request->query('q', ''),
            'category' => $request->query('category', ''),
            'district' => $request->query('district', ''),
            'verification' => $request->query('verification', ''),
            'page' => $request->query('page', 1),
        ]);

        return $this->page('user.komunitas', 'komunitas', [
            'title' => 'Direktori Komunitas - ' . config('app.name'),
            'metaDescription' => 'Temukan komunitas warga Kota Cilegon berdasarkan kategori, kecamatan, dan status verifikasi.',
            'directory' => $directory,
            'verificationMeta' => CommunityService::verificationMeta(),
            'managedCommunities' => Community::managedBy((int) $user['id']),
        ]);
    }

    public function createForm(Request $request): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $errors = flash('errors', []);
        $errors = is_array($errors) ? $errors : [];

        return $this->page('user.komunitas-form', 'komunitas', [
            'title' => 'Buat Komunitas - ' . config('app.name'),
            'categories' => CommunityCategory::active(),
            'districts' => District::all('name ASC'),
            'socialPlatforms' => CommunityService::SOCIAL_PLATFORMS,
            'errors' => $errors,
        ]);
    }

    public function store(Request $request): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $input = $this->communityInput($request);
        $service = new CommunityService();
        $result = $service->createCommunity(
            (int) $user['id'],
            $input,
            $this->uploadedFile($request, 'logo'),
            $this->uploadedFile($request, 'cover'),
        );

        if (!$result['ok']) {
            Session::flashSet('errors', $result['errors']);
            Session::flashSet('_old', $input);
            Session::flashSet('toast', ['type' => 'error', 'message' => $result['message']]);

            return redirect('/komunitas/buat', 302);
        }

        Session::flashSet('toast', ['type' => 'success', 'message' => $result['message']]);

        return redirect('/komunitas/' . rawurlencode((string) $result['slug']) . '/kelola', 302);
    }

    public function show(Request $request, string $slug): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $community = Community::findBySlugDetailed($slug);

        if ($community === null) {
            abort(404, 'Komunitas tidak ditemukan.');
        }

        $viewerId = (int) $user['id'];
        $isManager = Community::isManager((int) $community['id'], $viewerId);

        if ((string) $community['status'] !== 'active' && !$isManager && !Auth::isAdmin()) {
            abort(404, 'Komunitas tidak ditemukan.');
        }

        $service = new CommunityService();
        $detail = $service->detailData($community, $viewerId);
        $isManager = (bool) $detail['isManager'];

        return $this->page('user.komunitas-detail', 'komunitas', [
            'title' => (string) $community['name'] . ' - ' . config('app.name'),
            'metaDescription' => mb_strimwidth((string) $community['short_description'], 0, 160, '...', 'UTF-8'),
            'community' => $community,
            'detail' => $detail,
            'verificationMeta' => CommunityService::verificationMeta(),
            'memberStatusMeta' => CommunityService::memberStatusMeta(),
            'socialPlatforms' => CommunityService::SOCIAL_PLATFORMS,
            'socialLinks' => CommunityService::parseSocial(isset($community['social_media']) ? (string) $community['social_media'] : null),
            'isManager' => $isManager,
        ]);
    }

    public function manage(Request $request, string $slug): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $community = Community::findBySlugDetailed($slug);

        if ($community === null) {
            abort(404, 'Komunitas tidak ditemukan.');
        }

        $viewerId = (int) $user['id'];

        if (!Community::isManager((int) $community['id'], $viewerId)) {
            abort(403, 'Halaman ini hanya untuk pengelola komunitas.');
        }

        $service = new CommunityService();
        $detail = $service->detailData($community, $viewerId);
        $errors = flash('errors', []);
        $verificationErrors = flash('verification_errors', []);
        $announcementErrors = flash('announcement_errors', []);
        $verificationOld = flash('_old_verification', []);
        $announcementOld = flash('_old_announcement', []);

        return $this->page('user.komunitas-kelola', 'komunitas', [
            'title' => 'Kelola ' . (string) $community['name'] . ' - ' . config('app.name'),
            'community' => $community,
            'detail' => $detail,
            'members' => CommunityMember::allForCommunity((int) $community['id'], 300),
            'categories' => CommunityCategory::active(),
            'districts' => District::all('name ASC'),
            'socialPlatforms' => CommunityService::SOCIAL_PLATFORMS,
            'verificationMeta' => CommunityService::verificationMeta(),
            'submissionMeta' => CommunityService::submissionMeta(),
            'memberStatusMeta' => CommunityService::memberStatusMeta(),
            'errors' => is_array($errors) ? $errors : [],
            'verificationErrors' => is_array($verificationErrors) ? $verificationErrors : [],
            'announcementErrors' => is_array($announcementErrors) ? $announcementErrors : [],
            'verificationOld' => is_array($verificationOld) ? $verificationOld : [],
            'announcementOld' => is_array($announcementOld) ? $announcementOld : [],
        ]);
    }

    public function update(Request $request, string $slug): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $community = Community::findBySlugDetailed($slug);

        if ($community === null) {
            abort(404, 'Komunitas tidak ditemukan.');
        }

        if (!Community::isManager((int) $community['id'], (int) $user['id'])) {
            abort(403, 'Halaman ini hanya untuk pengelola komunitas.');
        }

        $input = $this->communityInput($request);
        $result = (new CommunityService())->updateCommunity(
            $community,
            $input,
            $this->uploadedFile($request, 'logo'),
            $this->uploadedFile($request, 'cover'),
            (string) $request->input('remove_logo', '') === '1',
            (string) $request->input('remove_cover', '') === '1',
        );

        if (!$result['ok']) {
            Session::flashSet('errors', $result['errors']);
            Session::flashSet('_old', $input);
            Session::flashSet('toast', ['type' => 'error', 'message' => $result['message']]);

            return redirect('/komunitas/' . rawurlencode($slug) . '/kelola#edit', 302);
        }

        Session::flashSet('toast', ['type' => 'success', 'message' => $result['message']]);

        return redirect('/komunitas/' . rawurlencode($slug) . '/kelola#edit', 302);
    }

    public function join(Request $request, string $slug): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $community = $this->findCommunity($slug);
        $message = $request->input('message', '');
        $result = (new CommunityService())->requestJoin($community, $user, is_scalar($message) ? (string) $message : '');

        Session::flashSet('toast', ['type' => $result['ok'] ? 'success' : 'warning', 'message' => $result['message']]);

        return redirect('/komunitas/' . rawurlencode($slug), 302);
    }

    public function cancelRequest(Request $request, string $slug): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $community = $this->findCommunity($slug);
        $result = (new CommunityService())->cancelRequest((int) $community['id'], (int) $user['id']);

        Session::flashSet('toast', ['type' => $result['ok'] ? 'success' : 'warning', 'message' => $result['message']]);

        return redirect('/komunitas/' . rawurlencode($slug), 302);
    }

    public function leave(Request $request, string $slug): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $community = $this->findCommunity($slug);
        $result = (new CommunityService())->leaveCommunity($community, (int) $user['id']);

        Session::flashSet('toast', ['type' => $result['ok'] ? 'success' : 'warning', 'message' => $result['message']]);

        return redirect('/komunitas/' . rawurlencode($slug), 302);
    }

    public function approveMember(Request $request, string $slug, string $id): Response
    {
        [$user, $community, $membershipId] = $this->managerContext($slug, $id);

        if ($user === null) {
            return redirect('/', 302);
        }

        $note = $request->input('review_note', '');
        $result = (new CommunityService())->approveMember(
            $community,
            $membershipId,
            (int) $user['id'],
            is_scalar($note) ? (string) $note : '',
        );

        Session::flashSet('toast', ['type' => $result['ok'] ? 'success' : 'error', 'message' => $result['message']]);

        return redirect('/komunitas/' . rawurlencode($slug) . '/kelola#anggota', 302);
    }

    public function rejectMember(Request $request, string $slug, string $id): Response
    {
        [$user, $community, $membershipId] = $this->managerContext($slug, $id);

        if ($user === null) {
            return redirect('/', 302);
        }

        $note = $request->input('review_note', '');
        $result = (new CommunityService())->rejectMember(
            $community,
            $membershipId,
            (int) $user['id'],
            is_scalar($note) ? (string) $note : '',
        );

        Session::flashSet('toast', ['type' => $result['ok'] ? 'success' : 'error', 'message' => $result['message']]);

        return redirect('/komunitas/' . rawurlencode($slug) . '/kelola#anggota', 302);
    }

    public function storeAnnouncement(Request $request, string $slug): Response
    {
        [$user, $community] = $this->managerCommunity($slug);

        if ($user === null) {
            return redirect('/', 302);
        }

        $input = [
            'title' => $request->input('title', ''),
            'body' => $request->input('body', ''),
            'is_pinned' => (string) $request->input('is_pinned', '') === '1',
        ];
        $result = (new CommunityService())->sendAnnouncement($community, (int) $user['id'], $input);

        if (!$result['ok']) {
            Session::flashSet('announcement_errors', $result['errors']);
            Session::flashSet('_old_announcement', $input);
            Session::flashSet('toast', ['type' => 'error', 'message' => $result['message']]);
        } else {
            Session::flashSet('toast', ['type' => 'success', 'message' => $result['message']]);
        }

        return redirect('/komunitas/' . rawurlencode($slug) . '/kelola#pengumuman', 302);
    }

    public function deleteAnnouncement(Request $request, string $slug, string $id): Response
    {
        [$user, $community] = $this->managerCommunity($slug);

        if ($user === null) {
            return redirect('/', 302);
        }

        $announcementId = ctype_digit($id) ? (int) $id : 0;
        $deleted = $announcementId > 0 && (new CommunityService())->deleteAnnouncement((int) $community['id'], $announcementId);

        Session::flashSet('toast', [
            'type' => $deleted ? 'success' : 'warning',
            'message' => $deleted ? 'Pengumuman berhasil dihapus.' : 'Pengumuman tidak ditemukan.',
        ]);

        return redirect('/komunitas/' . rawurlencode($slug) . '/kelola#pengumuman', 302);
    }

    public function submitVerification(Request $request, string $slug): Response
    {
        [$user, $community] = $this->managerCommunity($slug);

        if ($user === null) {
            return redirect('/', 302);
        }

        $input = [
            'applicant_name' => $request->input('applicant_name', ''),
            'identity_number' => $request->input('identity_number', ''),
            'contact' => $request->input('contact', ''),
            'management_info' => $request->input('management_info', ''),
            'activity_summary' => $request->input('activity_summary', ''),
        ];
        $result = (new CommunityService())->submitVerification(
            $community,
            (int) $user['id'],
            $input,
            $this->uploadedFile($request, 'evidence'),
            $this->uploadedFile($request, 'document'),
        );

        if (!$result['ok']) {
            Session::flashSet('verification_errors', $result['errors']);
            Session::flashSet('_old_verification', $input);
            Session::flashSet('toast', ['type' => 'error', 'message' => $result['message']]);
        } else {
            Session::flashSet('toast', ['type' => 'success', 'message' => $result['message']]);
        }

        return redirect('/komunitas/' . rawurlencode($slug) . '/kelola#verifikasi', 302);
    }

    /**
     * @return array<string, mixed>
     */
    private function findCommunity(string $slug): array
    {
        $community = Community::findBySlugDetailed($slug);

        if ($community === null) {
            abort(404, 'Komunitas tidak ditemukan.');
        }

        return $community;
    }

    /**
     * @return array{0: ?array<string, mixed>, 1: array<string, mixed>}
     */
    private function managerCommunity(string $slug): array
    {
        $user = Auth::user();

        if ($user === null) {
            return [null, []];
        }

        $community = $this->findCommunity($slug);

        if (!Community::isManager((int) $community['id'], (int) $user['id'])) {
            abort(403, 'Halaman ini hanya untuk pengelola komunitas.');
        }

        return [$user, $community];
    }

    /**
     * @return array{0: ?array<string, mixed>, 1: array<string, mixed>, 2: int}
     */
    private function managerContext(string $slug, string $id): array
    {
        [$user, $community] = $this->managerCommunity($slug);

        if ($user === null) {
            return [null, [], 0];
        }

        $membershipId = ctype_digit($id) ? (int) $id : 0;

        if ($membershipId < 1) {
            abort(404, 'Permintaan bergabung tidak ditemukan.');
        }

        return [$user, $community, $membershipId];
    }

    /**
     * @return array<string, mixed>
     */
    private function communityInput(Request $request): array
    {
        $fields = [
            'name',
            'category_id',
            'district_id',
            'short_description',
            'description',
            'founded_year',
            'activity_location',
            'contact',
            'membership_info',
        ];
        $input = [];

        foreach ($fields as $field) {
            $value = $request->input($field, '');
            $input[$field] = is_scalar($value) ? trim((string) $value) : '';
        }

        $rawSocial = $request->input('social', []);
        $social = [];

        if (is_array($rawSocial)) {
            foreach (array_keys(CommunityService::SOCIAL_PLATFORMS) as $platform) {
                $value = $rawSocial[$platform] ?? '';
                $social[$platform] = is_scalar($value) ? trim((string) $value) : '';
            }
        }

        $input['social'] = $social;

        return $input;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function uploadedFile(Request $request, string $key): ?array
    {
        $files = $request->files();
        $file = $files[$key] ?? null;

        if (!is_array($file)) {
            return null;
        }

        if ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        return $file;
    }
}
