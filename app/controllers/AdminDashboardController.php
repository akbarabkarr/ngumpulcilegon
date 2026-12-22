<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\AdminStatsService;
use App\Services\EventManagementService;

/**
 * Overview dashboard admin.
 */
final class AdminDashboardController extends AdminController
{
    public function index(Request $request): Response
    {
        EventManagementService::syncLifecycle();

        $stats = (new AdminStatsService())->overview();

        return $this->adminPage('admin.dashboard', 'dashboard', array_merge($stats, [
            'title' => 'Overview Dashboard',
            'statusMeta' => EventManagementService::eventStatusMeta(),
            'registrationMeta' => EventManagementService::registrationStatusMeta(),
        ]));
    }

    public function apiOverview(Request $request): Response
    {
        EventManagementService::syncLifecycle();

        return $this->json(['data' => (new AdminStatsService())->overview()]);
    }
}
