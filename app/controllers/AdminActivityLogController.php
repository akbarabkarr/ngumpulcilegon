<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Models\AdminActivityLog;
use App\Models\User;

/**
 * Daftar log aktivitas administratif.
 */
final class AdminActivityLogController extends AdminController
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));
        $action = trim((string) $request->query('action', ''));
        $adminId = trim((string) $request->query('admin_id', ''));

        $logs = AdminActivityLog::filtered([
            'q' => $search,
            'action' => $action,
            'admin_id' => ctype_digit($adminId) ? (int) $adminId : '',
        ], 300);

        $admins = User::listForAdmin(['role' => 'admin'], 100);

        return $this->adminPage('admin.activity-log', 'logs', [
            'title' => 'Log Aktivitas Admin',
            'logs' => $logs,
            'actions' => AdminActivityLog::actions(),
            'admins' => $admins,
            'search' => $search,
            'actionFilter' => $action,
            'adminFilter' => $adminId,
        ]);
    }
}
