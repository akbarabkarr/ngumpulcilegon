<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Services\EventService;

/**
 * Halaman Jelajahi Event.
 *
 * Pencarian, filter kategori, filter kecamatan, filter kelurahan, sorting, dan pagination
 * dijalankan di server berdasarkan query string.
 */
final class ExploreController extends UserController
{
    public function index(Request $request): Response
    {
        \App\Services\EventManagementService::syncLifecycle();

        $service = new EventService();
        $user = Auth::user();
        $userId = $user !== null ? (int) $user['id'] : null;

        $explore = $service->explore([
            'q' => $request->query('q', ''),
            'category' => $request->query('category', ''),
            'district' => $request->query('district', ''),
            'village' => $request->query('village', ''),
            'sort' => $request->query('sort', 'soonest'),
            'page' => $request->query('page', '1'),
        ], 12, $userId);

        $highlights = $service->highlights($userId);

        return $this->page('user.jelajahi', 'jelajahi', [
            'title' => 'CILEGON LIVE — Jelajahi Event — ' . config('app.name'),
            'metaDescription' => 'CILEGON LIVE — Temukan kegiatan, acara, dan aktivitas menarik di sekitar Kota Cilegon hari ini.',
            'explore' => $explore,
            'highlights' => $highlights,
            'includeCilegonLiveScript' => true,
        ]);
    }
}
