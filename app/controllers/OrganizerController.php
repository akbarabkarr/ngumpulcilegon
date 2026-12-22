<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\District;
use App\Services\OrganizerProfileService;

/**
 * Profil penyelenggara: pengelolaan profil, pengajuan verifikasi, dan halaman publik.
 *
 * Verifikasi bersifat opsional. Fitur ini tidak mengubah role database pengguna.
 */
final class OrganizerController extends UserController
{
    public function index(Request $request): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $userId = (int) $user['id'];
        $service = new OrganizerProfileService();
        $errors = flash('errors', []);
        $verificationErrors = flash('verification_errors', []);

        return $this->page('user.penyelenggara', 'profil', [
            'title' => 'Profil Penyelenggara - ' . config('app.name'),
            'profile' => $service->profileForUser($userId),
            'districts' => District::all('name ASC'),
            'organizationTypes' => OrganizerProfileService::ORGANIZATION_TYPES,
            'verificationMeta' => OrganizerProfileService::verificationMeta(),
            'submissionMeta' => OrganizerProfileService::verificationSubmissionMeta(),
            'errors' => is_array($errors) ? $errors : [],
            'verificationErrors' => is_array($verificationErrors) ? $verificationErrors : [],
        ]);
    }

    public function saveProfile(Request $request): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $result = (new OrganizerProfileService())->saveProfile((int) $user['id'], [
            'organization_name' => $request->input('organization_name', ''),
            'organization_type' => $request->input('organization_type', ''),
            'contact' => $request->input('contact', ''),
            'description' => $request->input('description', ''),
            'district_id' => $request->input('district_id', ''),
        ]);

        if (!$result['ok']) {
            Session::flashSet('errors', $result['errors']);
            Session::flashSet('_old', [
                'organization_name' => (string) $request->input('organization_name', ''),
                'organization_type' => (string) $request->input('organization_type', ''),
                'contact' => (string) $request->input('contact', ''),
                'description' => (string) $request->input('description', ''),
                'district_id' => (string) $request->input('district_id', ''),
            ]);
            Session::flashSet('toast', ['type' => 'error', 'message' => $result['message']]);

            return redirect('/penyelenggara', 302);
        }

        Session::flashSet('toast', ['type' => 'success', 'message' => $result['message']]);

        return redirect('/penyelenggara', 302);
    }

    public function submitVerification(Request $request): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $files = $request->files();
        $file = isset($files['evidence']) && is_array($files['evidence']) ? $files['evidence'] : null;

        $result = (new OrganizerProfileService())->submitVerification(
            (int) $user['id'],
            $file,
            ['confirm_truth' => (string) $request->input('confirm_truth', '')],
        );

        if (!$result['ok']) {
            Session::flashSet('verification_errors', $result['errors']);
            Session::flashSet('toast', ['type' => 'error', 'message' => $result['message']]);

            return redirect('/penyelenggara#verifikasi', 302);
        }

        Session::flashSet('toast', ['type' => 'success', 'message' => $result['message']]);

        return redirect('/penyelenggara', 302);
    }

    public function show(Request $request, string $id): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $profileId = ctype_digit($id) ? (int) $id : 0;
        $service = new OrganizerProfileService();
        $profile = $profileId > 0 ? $service->publicProfile($profileId) : null;

        if ($profile === null) {
            abort(404, 'Profil penyelenggara tidak ditemukan.');
        }

        return $this->page('user.penyelenggara-publik', 'jelajahi', [
            'title' => 'Penyelenggara: ' . (string) $profile['organization_name'] . ' - ' . config('app.name'),
            'profile' => $profile,
            'verificationMeta' => OrganizerProfileService::verificationMeta(),
            'violationTypes' => OrganizerProfileService::VIOLATION_TYPES,
            'isSelf' => (int) $profile['user_id'] === (int) $user['id'],
        ]);
    }
}
