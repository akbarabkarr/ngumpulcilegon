<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Models\EventReport;
use App\Services\ProfileService;

/**
 * Halaman Aktivitas Saya: hanya event yang diikuti pengguna (akan datang,
 * berlangsung, riwayat, riwayat kehadiran) dan akses Event Pass.
 */
final class ActivityController extends UserController
{
    public function index(Request $request): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $userId = (int) $user['id'];
        $service = new ProfileService();

        return $this->page('user.aktivitas', 'aktivitas', [
            'title' => 'Aktivitas Saya - ' . config('app.name'),
            'summary' => $service->summary($userId),
            'activity' => $service->activity($userId),
            'reportOpenCount' => EventReport::countOpenForReporter($userId),
        ]);
    }
}
