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
        $placeOptions = (new \App\Services\PlaceService())->options();
        $umkmOptions = (new \App\Services\UmkmService())->options();
        $rawMode = (string) $request->query('mode', '');
        $mode = in_array($rawMode, ['tempat', 'umkm'], true) ? $rawMode : 'event';

        $mapConfig = [
            'eventsUrl' => url('/api/events'),
            'placesUrl' => url('/api/places'),
            'umkmUrl' => url('/api/umkm'),
            'geojsonUrl' => url('geojson/cilegon-kecamatan.geojson'),
            'villageGeojsonUrl' => url('geojson/cilegon-kelurahan.geojson'),
            'bounds' => $geo->leafletBounds(),
            'filters' => $filters,
            'homeUrl' => url('/'),
            'initialMode' => $mode,
            'placeCategories' => array_map(static fn (array $c): array => [
                'slug' => (string) ($c['slug'] ?? ''),
                'name' => (string) ($c['name'] ?? ''),
                'icon' => (string) ($c['icon'] ?? 'map-pin'),
            ], $placeOptions['categories']),
            'umkmCategories' => array_map(static fn (array $c): array => [
                'slug' => (string) ($c['slug'] ?? ''),
                'name' => (string) ($c['name'] ?? ''),
                'icon' => (string) ($c['icon'] ?? 'store'),
            ], $umkmOptions['categories']),
        ];

        return $this->page('user.peta', 'peta', [
            'title' => 'Peta Kegiatan — ' . config('app.name'),
            'mainClass' => 'is-map',
            'useLeaflet' => true,
            'includeMapScript' => true,
            'categories' => $options['categories'],
            'placeCategories' => $placeOptions['categories'],
            'umkmCategories' => $umkmOptions['categories'],
            'districts' => $options['districts'],
            'villages' => $options['villages'],
            'filters' => $filters,
            'mapMode' => $mode,
            'mapConfig' => $mapConfig,
        ]);
    }
}
