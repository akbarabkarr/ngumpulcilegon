<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Services\CilegonGeoService;
use App\Services\EventService;

/**
 * Halaman utama pengguna: Peta Kegiatan Kota Cilegon.
 *
 * Peta interaktif Leaflet + OpenStreetMap, batas delapan kecamatan dan
 * kelurahan dari GeoJSON lokal, marker event dari database, filter, dan pencarian.
 */
final class MapController extends UserController
{
    public function index(Request $request): Response
    {
        \App\Services\EventManagementService::syncLifecycle();

        $eventService = new EventService();
        $options = $eventService->options();

        $filters = $eventService->normalizeFilters([
            'q' => $request->query('q', ''),
            'category' => $request->query('category', ''),
            'district' => $request->query('district', ''),
            'village' => $request->query('village', ''),
        ], $options);

        $geo = new CilegonGeoService();

        $mapConfig = [
            'eventsUrl' => url('/api/events'),
            'geojsonUrl' => url('geojson/cilegon-kecamatan.geojson'),
            'villageGeojsonUrl' => url('geojson/cilegon-kelurahan.geojson'),
            'bounds' => $geo->leafletBounds(),
            'filters' => $filters,
            'homeUrl' => url('/'),
        ];

        return $this->page('user.peta', 'peta', [
            'title' => 'Peta Kegiatan — ' . config('app.name'),
            'mainClass' => 'is-map',
            'useLeaflet' => true,
            'includeMapScript' => true,
            'categories' => $options['categories'],
            'districts' => $options['districts'],
            'villages' => $options['villages'],
            'filters' => $filters,
            'mapConfig' => $mapConfig,
        ]);
    }
}
