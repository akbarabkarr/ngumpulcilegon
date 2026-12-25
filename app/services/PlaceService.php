<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\District;
use App\Models\Place;
use App\Models\PlaceCategory;

/**
 * Data dan presentasi Cilegon Places untuk halaman direktori, detail, dan peta.
 */
final class PlaceService
{
    private const MAP_EVENT_LIMIT = 3;

    /**
     * @return array{
     *     categories: array<int, array<string, mixed>>,
     *     districts: array<int, array<string, mixed>>
     * }
     */
    public function options(): array
    {
        return [
            'categories' => PlaceCategory::active(),
            'districts' => District::all('name ASC'),
        ];
    }

    /**
     * @param array<string, mixed> $raw
     * @param array{categories?: array<int, array<string, mixed>>, districts?: array<int, array<string, mixed>>}|null $options
     * @return array{q: string, category: string, district: string}
     */
    public function normalizeFilters(array $raw, ?array $options = null): array
    {
        $options = $options ?? $this->options();

        $q = is_string($raw['q'] ?? null) ? $raw['q'] : '';
        $q = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $q) ?? '';
        $q = preg_replace('/\s+/u', ' ', $q) ?? '';
        $q = trim($q);

        if (mb_strlen($q) > 100) {
            $q = trim(mb_substr($q, 0, 100));
        }

        $category = is_string($raw['category'] ?? null) ? trim($raw['category']) : '';
        $categorySlugs = array_map(static fn (array $c): string => (string) ($c['slug'] ?? ''), $options['categories'] ?? []);

        if ($category !== '' && !in_array($category, $categorySlugs, true)) {
            $category = '';
        }

        $district = is_string($raw['district'] ?? null) ? trim($raw['district']) : '';
        $districtSlugs = array_map(static fn (array $d): string => (string) ($d['slug'] ?? ''), $options['districts'] ?? []);

        if ($district !== '' && !in_array($district, $districtSlugs, true)) {
            $district = '';
        }

        return [
            'q' => $q,
            'category' => $category,
            'district' => $district,
        ];
    }

    /**
     * Data halaman direktori /tempat.
     *
     * @param array<string, mixed> $raw
     * @return array<string, mixed>
     */
    public function directory(array $raw): array
    {
        $options = $this->options();
        $filters = $this->normalizeFilters($raw, $options);
        $rows = Place::publicList($filters, 200);
        $items = array_map(fn (array $row): array => $this->present($row), $rows);
        $recommended = array_map(
            fn (array $row): array => $this->present($row),
            Place::recommended(6),
        );
        $counts = PlaceCategory::activePlaceCounts();
        $hasActiveFilters = $filters['q'] !== '' || $filters['category'] !== '' || $filters['district'] !== '';

        return [
            'items' => $items,
            'recommended' => $recommended,
            'total' => count($items),
            'filters' => $filters,
            'hasActiveFilters' => $hasActiveFilters,
            'options' => $options,
            'categoryCounts' => $counts,
        ];
    }

    /**
     * Data marker peta untuk endpoint /api/places.
     *
     * @param array<string, mixed> $raw
     * @return array{data: array<int, array<string, mixed>>, meta: array<string, mixed>}
     */
    public function mapData(array $raw): array
    {
        $options = $this->options();
        $filters = $this->normalizeFilters($raw, $options);
        $rows = Place::publicList($filters, 500);
        $placeIds = array_map(static fn (array $row): int => (int) $row['id'], $rows);
        $eventsByPlace = Place::upcomingEventsByPlaceIds($placeIds);
        $items = [];

        foreach ($rows as $row) {
            $presented = $this->present($row);
            $events = $eventsByPlace[$presented['id']] ?? [];
            $presented['events'] = $events;
            $presented['events_count'] = count($events);
            $presented['event_preview'] = array_slice($events, 0, self::MAP_EVENT_LIMIT);
            $items[] = $presented;
        }

        return [
            'data' => $items,
            'meta' => [
                'total' => count($items),
                'count' => count($items),
                'filters' => $filters,
            ],
        ];
    }

    /**
     * Detail tempat berdasarkan slug (hanya tempat aktif) beserta event-nya.
     *
     * @return array{place: array<string, mixed>, events: array<int, array<string, mixed>>}|null
     */
    public function detailBySlug(string $slug): ?array
    {
        $row = Place::findActiveBySlug($slug);

        if ($row === null) {
            return null;
        }

        $place = $this->present($row);
        $eventService = new EventService();
        $eventRows = Place::upcomingEventsAtPlace((int) $row['id']);
        $events = array_map(
            static fn (array $eventRow): array => $eventService->present($eventRow),
            $eventRows,
        );

        return [
            'place' => $place,
            'events' => $events,
        ];
    }

    /**
     * Bentuk data tempat yang siap dirender view maupun JSON.
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    public function present(array $row): array
    {
        $latitude = (float) ($row['latitude'] ?? 0.0);
        $longitude = (float) ($row['longitude'] ?? 0.0);
        $photo = trim((string) ($row['photo'] ?? ''));
        $gallery = $this->decodeGallery($row['gallery'] ?? null);
        $photoUrl = $photo !== '' ? url(ltrim($photo, '/')) : null;
        $galleryUrls = [];

        foreach ($gallery as $item) {
            $galleryUrls[] = url(ltrim($item, '/'));
        }

        if ($photoUrl !== null && !in_array($photoUrl, $galleryUrls, true)) {
            array_unshift($galleryUrls, $photoUrl);
        }

        $description = trim((string) ($row['description'] ?? ''));
        $icon = preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($row['category_icon'] ?? ''))) ?: 'map-pin';
        $facilities = $this->parseFacilities((string) ($row['facilities'] ?? ''));
        $slug = (string) ($row['slug'] ?? '');

        return [
            'id' => (int) ($row['id'] ?? 0),
            'slug' => $slug,
            'detail_url' => url('/tempat/' . rawurlencode($slug)),
            'name' => (string) ($row['name'] ?? ''),
            'address' => (string) ($row['address'] ?? ''),
            'description' => $description,
            'excerpt' => $this->excerpt($description),
            'category' => [
                'id' => (int) ($row['category_id'] ?? 0),
                'name' => (string) ($row['category_name'] ?? 'Lainnya'),
                'slug' => (string) ($row['category_slug'] ?? ''),
                'icon' => $icon,
            ],
            'district' => [
                'id' => (int) ($row['district_id'] ?? 0),
                'name' => (string) ($row['district_name'] ?? ''),
                'slug' => (string) ($row['district_slug'] ?? ''),
            ],
            'village' => [
                'id' => (int) ($row['village_id'] ?? 0),
                'name' => (string) ($row['village_name'] ?? ''),
                'slug' => (string) ($row['village_slug'] ?? ''),
            ],
            'latitude' => $latitude,
            'longitude' => $longitude,
            'latitude_label' => number_format($latitude, 7, '.', ''),
            'longitude_label' => number_format($longitude, 7, '.', ''),
            'photo' => $photo,
            'photo_url' => $photoUrl,
            'gallery' => $galleryUrls,
            'facilities' => $facilities,
            'opening_hours' => trim((string) ($row['opening_hours'] ?? '')),
            'contact' => trim((string) ($row['contact'] ?? '')),
            'latitude_dms' => null,
            'is_featured' => (int) ($row['is_featured'] ?? 0) === 1,
            'is_verified' => (int) ($row['is_verified'] ?? 0) === 1,
            'status' => (string) ($row['status'] ?? 'active'),
            'maps_url' => $this->directionsUrl($latitude, $longitude),
        ];
    }

    /**
     * @return array<int, string>
     */
    public function decodeGallery(mixed $raw): array
    {
        if (!is_string($raw) || trim($raw) === '') {
            return [];
        }

        $decoded = json_decode($raw, true);

        if (!is_array($decoded)) {
            return [];
        }

        $items = [];

        foreach ($decoded as $item) {
            if (is_string($item) && trim($item) !== '') {
                $items[] = trim($item);
            }
        }

        return array_values(array_unique($items));
    }

    /**
     * @return array<int, string>
     */
    public function parseFacilities(string $raw): array
    {
        $parts = preg_split('/[,;\r\n]+/', $raw) ?: [];
        $items = [];

        foreach ($parts as $part) {
            $part = trim($part);

            if ($part !== '' && !in_array($part, $items, true)) {
                $items[] = $part;
            }
        }

        return array_slice($items, 0, 20);
    }

    private function directionsUrl(float $latitude, float $longitude): string
    {
        return 'https://www.google.com/maps/dir/?api=1&destination='
            . rawurlencode(number_format($latitude, 7, '.', '') . ',' . number_format($longitude, 7, '.', ''));
    }

    private function excerpt(string $description): string
    {
        $text = preg_replace('/\s+/u', ' ', trim($description)) ?? trim($description);

        if ($text === '') {
            return '';
        }

        if (mb_strlen($text) <= 130) {
            return $text;
        }

        return mb_strimwidth($text, 0, 130, '…', 'UTF-8');
    }
}
