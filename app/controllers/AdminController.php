<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\Event;
use App\Models\PlatformSetting;
use App\Services\AdminActivityLogger;

/**
 * Dasar controller area admin: layout admin terpisah, toast, dan audit log.
 */
abstract class AdminController extends Controller
{
    /**
     * @param array<string, mixed> $data
     */
    protected function adminPage(string $view, string $active, array $data = [], int $status = 200): Response
    {
        $user = Auth::user();

        if ($user === null || !Auth::isAdmin()) {
            abort(403, 'Halaman ini hanya untuk admin.');
        }

        $counts = Event::statusCounts();
        $pageTitle = (string) ($data['title'] ?? 'Dashboard Admin') . ' — ' . config('app.name');

        return $this->view($view, array_merge([
            'title' => $pageTitle,
            'user' => $user,
            'adminActive' => $active,
            'adminPendingCount' => (int) ($counts['pending'] ?? 0),
            'adminRejectedCount' => (int) ($counts['rejected'] ?? 0),
            'adminVerificationPendingCount' => (int) (\App\Models\OrganizerVerification::statusCounts()['pending'] ?? 0),
            'adminCommunityVerificationPendingCount' => (int) (\App\Models\CommunityVerification::statusCounts()['pending'] ?? 0),
            'adminUmkmPendingCount' => \App\Models\UmkmVerification::queueCount(),
            'adminOpenReportCount' => \App\Models\EventReport::openCount(),
            'siteSettings' => PlatformSetting::values(),
        ], $data, ['title' => $pageTitle]), 'layouts/admin', $status);
    }

    protected function toast(string $type, string $message): void
    {
        Session::flashSet('toast', ['type' => $type, 'message' => $message]);
    }

    protected function audit(Request $request, string $action, ?string $targetType, ?int $targetId, string $description): void
    {
        AdminActivityLogger::log($action, $targetType, $targetId, $description, $request);
    }

    protected function idFromParam(string $id): int
    {
        return ctype_digit($id) && (int) $id > 0 ? (int) $id : 0;
    }

    protected function setOld(array $old): void
    {
        Session::flashSet('_old', $old);
    }

    /**
     * @param array<string, string> $errors
     */
    protected function setErrors(array $errors): void
    {
        Session::flashSet('errors', $errors);
    }
}
