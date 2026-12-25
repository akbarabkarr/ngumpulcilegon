<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\CilegonGeoService;
use App\Services\PlaceService;

/**
 * Cilegon Places — direktori tempat dan aktivitas di Kota Cilegon.
 */
final class PlaceController extends UserController
{
    public function index(Request $request): Response
    {
        $service = new PlaceService();
        $directory = $service->directory([
            'q' => $request->query('q', ''),
            'category' => $request->query('category', ''),
            'district' => $request->query('district', ''),
        ]);
        $view = (string) $request->query('view', 'daftar') === 'peta' ? 'peta' : 'daftar';
        $geo = new CilegonGeoService();
        $filters = $directory['filters'];

        $mapConfig = [
            'placesUrl' => url('/api/places'),
            'geojsonUrl' => url('geojson/cilegon-kecamatan.geojson'),
            'bounds' => $geo->leafletBounds(),
            'filters' => $filters,
            'view' => $view,
        ];

        return $this->page('user.tempat', 'tempat', [
            'title' => 'Cilegon Places — Tempat Menarik di Cilegon — ' . config('app.name'),
            'metaDescription' => 'Temukan taman, gedung serbaguna, lapangan, tempat ibadah, pusat kuliner, dan tempat aktivitas lain di Kota Cilegon.',
            'directory' => $directory,
            'view' => $view,
            'filters' => $filters,
            'useLeaflet' => true,
            'includePlacesScript' => true,
            'mapConfig' => $mapConfig,
        ]);
    }

    public function show(Request $request, string $slug): Response
    {
        $detail = (new PlaceService())->detailBySlug($slug);

        if ($detail === null) {
            abort(404);
        }

        $place = $detail['place'];

        return $this->page('user.tempat-detail', 'tempat', [
            'title' => (string) $place['name'] . ' — Cilegon Places — ' . config('app.name'),
            'metaDescription' => mb_strimwidth((string) $place['description'], 0, 155, '…', 'UTF-8'),
            'place' => $place,
            'events' => $detail['events'],
            'useLeaflet' => true,
            'includePlacesScript' => true,
        ]);
    }

    /**
     * GET /api/places — data marker tempat untuk peta (JSON).
     */
    public function discover(Request $request): Response
    {
        $service = new PlaceService();

        return Response::json($service->mapData([
            'q' => $request->query('q', ''),
            'category' => $request->query('category', ''),
            'district' => $request->query('district', ''),
        ]))->withHeader('Cache-Control', 'no-store');
    }
}
