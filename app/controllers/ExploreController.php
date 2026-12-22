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

        $explore = $service->explore([
            'q' => $request->query('q', ''),
            'category' => $request->query('category', ''),
            'district' => $request->query('district', ''),
            'village' => $request->query('village', ''),
            'sort' => $request->query('sort', 'soonest'),
            'page' => $request->query('page', '1'),
        ], 12, $user !== null ? (int) $user['id'] : null);

        return $this->page('user.jelajahi', 'jelajahi', [
            'title' => 'Jelajahi Event — ' . config('app.name'),
            'explore' => $explore,
        ]);
    }
}
