<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\Umkm;
use App\Models\UmkmVerification;
use App\Services\CilegonGeoService;
use App\Services\UmkmRegistrationService;

/**
 * Pendaftaran UMKM mandiri dan halaman "UMKM Saya".
 *
 * Pengguna hanya dapat mengelola profil UMKM yang terhubung ke akunnya.
 */
final class UmkmRegistrationController extends UserController
{
    public function createForm(Request $request): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $service = new UmkmRegistrationService();
        $options = $service->formOptions();
        $old = flash('_old', []);
        $old = is_array($old) ? $old : [];
        $errors = flash('errors', []);
        $errors = is_array($errors) ? $errors : [];

        $values = [
            'name' => (string) ($old['name'] ?? ''),
            'category_id' => (string) ($old['category_id'] ?? ''),
            'description' => (string) ($old['description'] ?? ''),
            'address' => (string) ($old['address'] ?? ''),
            'district_id' => (string) ($old['district_id'] ?? ''),
            'latitude' => (string) ($old['latitude'] ?? ''),
            'longitude' => (string) ($old['longitude'] ?? ''),
            'opening_hours' => (string) ($old['opening_hours'] ?? ''),
            'contact' => (string) ($old['contact'] ?? ''),
            'whatsapp' => (string) ($old['whatsapp'] ?? ''),
            'owner_name' => (string) ($old['owner_name'] ?? (string) ($user['name'] ?? '')),
            'agreement' => (string) ($old['agreement'] ?? ''),
        ];

        return $this->renderForm(null, $values, $errors, $options, []);
    }

    public function store(Request $request): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $action = (string) $request->input('action', 'submit') === 'draft' ? 'draft' : 'submit';
        $input = $this->inputFromRequest($request);
        $files = [
            'logo' => $this->uploadedFile($request, 'logo'),
            'photo' => $this->uploadedFile($request, 'photo'),
            'evidence' => $this->uploadedFile($request, 'evidence'),
        ];
        $result = (new UmkmRegistrationService())->save((int) $user['id'], $input, $files, $action, null);

        if (!$result['ok']) {
            Session::flashSet('errors', $result['errors']);
            Session::flashSet('_old', $input);
            Session::flashSet('toast', ['type' => 'error', 'message' => $result['message']]);

            return redirect('/umkm/daftar', 302);
        }

        Session::flashSet('toast', ['type' => 'success', 'message' => $result['message']]);

        return redirect('/umkm/saya/' . $result['umkm_id'], 302);
    }

    public function mine(Request $request): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $rows = Umkm::ownedByUserId((int) $user['id']);
        $items = [];

        foreach ($rows as $row) {
            $latest = UmkmVerification::latestForUmkm((int) $row['id']);
            $status = (string) ($row['verification_status'] ?? 'draft');
            $items[] = [
                'profile' => $row,
                'latest' => $latest,
                'status' => $status,
                'status_meta' => UmkmRegistrationService::STATUS_META[$status] ?? UmkmRegistrationService::STATUS_META['draft'],
                'history_count' => $latest !== null ? 1 : 0,
            ];
        }

        return $this->page('user.umkm-saya', 'umkm', [
            'title' => 'UMKM Saya — ' . config('app.name'),
            'metaDescription' => 'Kelola pendaftaran dan profil UMKM milik Anda di direktori UMKM Cilegon.',
            'items' => $items,
            'statusMeta' => UmkmRegistrationService::statusMeta(),
        ]);
    }

    public function show(Request $request, string $id): Response
    {
        $profile = $this->ownedProfile($id);
        $service = new UmkmRegistrationService();
        $latest = UmkmVerification::latestForUmkm((int) $profile['id']);
        $history = UmkmVerification::historyForUmkm((int) $profile['id'], 30);
        $status = (string) ($profile['verification_status'] ?? 'draft');
        $effective = $service->effectiveData($profile, $latest);

        $activeRevision = null;

        if ($status === 'approved' && $latest !== null
            && in_array((string) ($latest['status'] ?? ''), ['pending', 'under_review', 'needs_revision', 'rejected'], true)) {
            $activeRevision = $latest;
        }

        $hasPendingRevision = $activeRevision !== null
            && in_array((string) ($activeRevision['status'] ?? ''), ['pending', 'under_review'], true);

        return $this->page('user.umkm-saya-detail', 'umkm', [
            'title' => (string) $profile['name'] . ' — UMKM Saya — ' . config('app.name'),
            'profile' => $profile,
            'latest' => $latest,
            'history' => $history,
            'effective' => $effective,
            'status' => $status,
            'statusMeta' => UmkmRegistrationService::statusMeta(),
            'activeRevision' => $activeRevision,
            'canEdit' => in_array($status, ['draft', 'needs_revision', 'rejected', 'unverified'], true)
                || ($status === 'approved' && !$hasPendingRevision),
        ]);
    }

    public function editForm(Request $request, string $id): Response
    {
        $profile = $this->ownedProfile($id);
        $service = new UmkmRegistrationService();
        $latest = UmkmVerification::latestForUmkm((int) $profile['id']);
        $status = (string) ($profile['verification_status'] ?? 'draft');

        if (in_array($status, ['pending', 'under_review'], true)) {
            Session::flashSet('toast', ['type' => 'warning', 'message' => 'Pengajuan sedang dimoderasi dan belum dapat diubah.']);

            return redirect('/umkm/saya/' . (int) $profile['id'], 302);
        }

        if ($status === 'approved' && $latest !== null
            && in_array((string) ($latest['status'] ?? ''), ['pending', 'under_review'], true)) {
            Session::flashSet('toast', ['type' => 'warning', 'message' => 'Perubahan Anda masih menunggu moderasi admin.']);

            return redirect('/umkm/saya/' . (int) $profile['id'], 302);
        }

        $options = $service->formOptions();
        $effective = $service->effectiveData($profile, $latest);
        $old = flash('_old', []);
        $old = is_array($old) ? $old : [];
        $errors = flash('errors', []);
        $errors = is_array($errors) ? $errors : [];

        $values = [
            'name' => (string) ($old['name'] ?? $effective['name']),
            'category_id' => (string) ($old['category_id'] ?? $effective['category_id']),
            'description' => (string) ($old['description'] ?? $effective['description']),
            'address' => (string) ($old['address'] ?? $effective['address']),
            'district_id' => (string) ($old['district_id'] ?? $effective['district_id']),
            'latitude' => (string) ($old['latitude'] ?? $effective['latitude']),
            'longitude' => (string) ($old['longitude'] ?? $effective['longitude']),
            'opening_hours' => (string) ($old['opening_hours'] ?? $effective['opening_hours']),
            'contact' => (string) ($old['contact'] ?? $effective['contact']),
            'whatsapp' => (string) ($old['whatsapp'] ?? $effective['whatsapp']),
            'owner_name' => (string) ($old['owner_name'] ?? $effective['owner_name']),
            'agreement' => (string) ($old['agreement'] ?? '1'),
        ];

        return $this->renderForm($profile, $values, $errors, $options, $effective, $latest);
    }

    public function update(Request $request, string $id): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $profile = $this->ownedProfile($id);
        $action = (string) $request->input('action', 'submit') === 'draft' ? 'draft' : 'submit';
        $input = $this->inputFromRequest($request);
        $files = [
            'logo' => $this->uploadedFile($request, 'logo'),
            'photo' => $this->uploadedFile($request, 'photo'),
            'evidence' => $this->uploadedFile($request, 'evidence'),
        ];
        $result = (new UmkmRegistrationService())->save((int) $user['id'], $input, $files, $action, $profile);

        if (!$result['ok']) {
            Session::flashSet('errors', $result['errors']);
            Session::flashSet('_old', $input);
            Session::flashSet('toast', ['type' => 'error', 'message' => $result['message']]);

            return redirect('/umkm/saya/' . (int) $profile['id'] . '/edit', 302);
        }

        Session::flashSet('toast', ['type' => 'success', 'message' => $result['message']]);

        return redirect('/umkm/saya/' . (int) $profile['id'], 302);
    }

    public function resubmit(Request $request, string $id): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $profile = $this->ownedProfile($id);
        $service = new UmkmRegistrationService();
        $latest = UmkmVerification::latestForUmkm((int) $profile['id']);
        $status = (string) ($profile['verification_status'] ?? 'draft');

        $allowed = in_array($status, ['draft', 'needs_revision', 'rejected', 'unverified'], true)
            || ($status === 'approved' && $latest !== null
                && in_array((string) ($latest['status'] ?? ''), ['needs_revision', 'rejected'], true));

        if (!$allowed) {
            Session::flashSet('toast', ['type' => 'warning', 'message' => 'Pengajuan ini belum dapat dikirim ulang.']);

            return redirect('/umkm/saya/' . (int) $profile['id'], 302);
        }

        $source = $status === 'approved'
            ? $service->effectiveData($profile, $latest)
            : $service->effectiveData($profile, null);

        $input = [
            'name' => (string) $source['name'],
            'category_id' => (string) $source['category_id'],
            'description' => (string) $source['description'],
            'address' => (string) $source['address'],
            'district_id' => (string) $source['district_id'],
            'latitude' => (string) $source['latitude'],
            'longitude' => (string) $source['longitude'],
            'opening_hours' => (string) $source['opening_hours'],
            'contact' => (string) $source['contact'],
            'whatsapp' => (string) $source['whatsapp'],
            'owner_name' => (string) $source['owner_name'],
            'agreement' => '1',
        ];

        $result = $service->save((int) $user['id'], $input, [], 'submit', $profile);

        if (!$result['ok']) {
            Session::flashSet('errors', $result['errors']);
            Session::flashSet('_old', $input);
            Session::flashSet('toast', ['type' => 'error', 'message' => $result['message']]);

            return redirect('/umkm/saya/' . (int) $profile['id'] . '/edit', 302);
        }

        Session::flashSet('toast', ['type' => 'success', 'message' => $result['message']]);

        return redirect('/umkm/saya/' . (int) $profile['id'], 302);
    }

    /**
     * @param array<string, mixed>|null $profile
     * @param array<string, string> $values
     * @param array<string, string> $errors
     * @param array<string, mixed> $options
     * @param array<string, mixed> $effective
     * @param array<string, mixed>|null $latest
     */
    private function renderForm(?array $profile, array $values, array $errors, array $options, array $effective, ?array $latest = null): Response
    {
        $isEdit = $profile !== null;
        $status = $isEdit ? (string) ($profile['verification_status'] ?? 'draft') : 'draft';
        $isApprovedProfile = $isEdit && $status === 'approved';
        $hasPendingRevision = $isApprovedProfile && $latest !== null
            && in_array((string) ($latest['status'] ?? ''), ['pending', 'under_review'], true);
        $geo = new CilegonGeoService();

        $mapConfig = [
            'bounds' => $geo->leafletBounds(),
            'geojsonUrl' => url('geojson/cilegon-kecamatan.geojson'),
            'initial' => [
                'latitude' => (string) ($values['latitude'] ?? ''),
                'longitude' => (string) ($values['longitude'] ?? ''),
            ],
        ];

        return $this->page('user.umkm-registration-form', 'umkm', [
            'title' => ($isEdit ? 'Edit UMKM' : 'Daftarkan UMKM') . ' — ' . config('app.name'),
            'metaDescription' => 'Daftarkan usaha Anda ke direktori UMKM Kota Cilegon.',
            'profile' => $profile,
            'isEdit' => $isEdit,
            'status' => $status,
            'statusMeta' => UmkmRegistrationService::statusMeta(),
            'isApprovedProfile' => $isApprovedProfile,
            'hasPendingRevision' => $hasPendingRevision,
            'values' => $values,
            'errors' => $errors,
            'categories' => $options['categories'] ?? [],
            'districts' => $options['districts'] ?? [],
            'currentLogo' => (string) ($effective['logo'] ?? ''),
            'currentPhoto' => (string) (($effective['gallery'][0] ?? '')),
            'currentEvidence' => (string) ($effective['supporting_evidence'] ?? ''),
            'mapConfig' => $mapConfig,
            'useLeaflet' => true,
            'includeUmkmRegistrationScript' => true,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function ownedProfile(string $id): array
    {
        $user = Auth::user();

        if ($user === null) {
            abort(403, 'Silakan masuk terlebih dahulu.');
        }

        $profileId = ctype_digit($id) ? (int) $id : 0;
        $profile = $profileId > 0 ? Umkm::find($profileId) : null;

        if ($profile === null) {
            abort(404, 'UMKM tidak ditemukan.');
        }

        if ((int) ($profile['user_id'] ?? 0) !== (int) $user['id']) {
            abort(403, 'Anda tidak berhak mengakses UMKM ini.');
        }

        return $profile;
    }

    /**
     * @return array<string, string>
     */
    private function inputFromRequest(Request $request): array
    {
        return [
            'name' => (string) $request->input('name', ''),
            'category_id' => (string) $request->input('category_id', ''),
            'description' => (string) $request->input('description', ''),
            'address' => (string) $request->input('address', ''),
            'district_id' => (string) $request->input('district_id', ''),
            'latitude' => (string) $request->input('latitude', ''),
            'longitude' => (string) $request->input('longitude', ''),
            'opening_hours' => (string) $request->input('opening_hours', ''),
            'contact' => (string) $request->input('contact', ''),
            'whatsapp' => (string) $request->input('whatsapp', ''),
            'owner_name' => (string) $request->input('owner_name', ''),
            'agreement' => (string) $request->input('agreement', ''),
            'remove_logo' => (string) $request->input('remove_logo', ''),
            'remove_photo' => (string) $request->input('remove_photo', ''),
            'action' => (string) $request->input('action', 'submit'),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function uploadedFile(Request $request, string $key): ?array
    {
        $files = $request->files();
        $file = $files[$key] ?? null;

        if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        return $file;
    }
}
