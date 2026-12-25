<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\District;
use App\Models\SavedUmkm;
use App\Models\Umkm;
use App\Models\UmkmCategory;

/**
 * Data dan presentasi UMKM Discovery (direktori usaha lokal Kota Cilegon).
 */
final class UmkmService
{
    public const SORTS = [
        'newest' => 'Terbaru',
        'name' => 'Nama Usaha A-Z',
    ];

    /**
     * @return array<string, array{label: string, variant: string, icon: string}>
     */
    public static function verificationMeta(): array
    {
        return [
            'draft' => ['label' => 'Draft', 'variant' => 'neutral', 'icon' => 'file-pen'],
            'unverified' => ['label' => 'Belum Terverifikasi', 'variant' => 'neutral', 'icon' => 'shield'],
            'pending' => ['label' => 'Menunggu Moderasi', 'variant' => 'warning', 'icon' => 'clock'],
            'under_review' => ['label' => 'Sedang Diperiksa', 'variant' => 'info', 'icon' => 'search'],
            'needs_revision' => ['label' => 'Membutuhkan Perbaikan', 'variant' => 'warning', 'icon' => 'triangle-alert'],
            'approved' => ['label' => 'Terverifikasi', 'variant' => 'success', 'icon' => 'shield-check'],
            'rejected' => ['label' => 'Verifikasi Ditolak', 'variant' => 'danger', 'icon' => 'shield-x'],
        ];
    }

    /**
     * @return array{categories: array<int, array<string, mixed>>, districts: array<int, array<string, mixed>>}
     */
    public function options(): array
    {
        return [
            'categories' => UmkmCategory::active(),
            'districts' => District::all('name ASC'),
        ];
    }

    /**
     * @param array<string, mixed> $raw
     * @param array{categories?: array<int, array<string, mixed>>, districts?: array<int, array<string, mixed>>}|null $options
     * @return array{q: string, category: string, district: string, verification: string, sort: string}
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

        $verification = is_string($raw['verification'] ?? null) ? trim($raw['verification']) : '';

        if (!in_array($verification, ['', 'verified', 'unverified'], true)) {
            $verification = '';
        }

        $sort = is_string($raw['sort'] ?? null) ? trim($raw['sort']) : 'newest';

        if (!array_key_exists($sort, self::SORTS)) {
            $sort = 'newest';
        }

        return [
            'q' => $q,
            'category' => $category,
            'district' => $district,
            'verification' => $verification,
            'sort' => $sort,
        ];
    }

    /**
     * Data halaman direktori /umkm.
     *
     * @param array<string, mixed> $raw
     * @return array<string, mixed>
     */
    public function directory(array $raw, int $viewerId = 0): array
    {
        $options = $this->options();
        $filters = $this->normalizeFilters($raw, $options);

        $total = Umkm::countPublic($filters);
        $rows = Umkm::publicList($filters, $filters['sort'], 200, 0);
        $picks = Umkm::featured(6);
        $newest = Umkm::newest(6);
        $verified = Umkm::verified(6);

        $savedIds = $this->savedMap($viewerId, array_merge(
            array_column($rows, 'id'),
            array_column($picks, 'id'),
            array_column($newest, 'id'),
            array_column($verified, 'id'),
        ));

        $presentAll = fn (array $list): array => array_map(
            fn (array $row): array => $this->present($row, isset($savedIds[(int) ($row['id'] ?? 0)])),
            $list,
        );

        $hasActiveFilters = $filters['q'] !== ''
            || $filters['category'] !== ''
            || $filters['district'] !== ''
            || $filters['verification'] !== '';

        return [
            'items' => $presentAll($rows),
            'total' => $total,
            'filters' => $filters,
            'hasActiveFilters' => $hasActiveFilters,
            'options' => $options,
            'categoryCounts' => UmkmCategory::activeUmkmCounts(),
            'recommendations' => [
                'picks' => $presentAll($picks),
                'newest' => $presentAll($newest),
                'verified' => $presentAll($verified),
            ],
            'sortOptions' => self::SORTS,
        ];
    }

    /**
     * Data marker UMKM untuk peta (hanya yang memiliki koordinat).
     *
     * @param array<string, mixed> $raw
     * @return array{data: array<int, array<string, mixed>>, meta: array<string, mixed>}
     */
    public function mapData(array $raw, int $viewerId = 0): array
    {
        $options = $this->options();
        $filters = $this->normalizeFilters($raw, $options);
        $rows = Umkm::activeForMap($filters, 500);
        $savedIds = $this->savedMap($viewerId, array_column($rows, 'id'));
        $items = [];

        foreach ($rows as $row) {
            $items[] = $this->present($row, isset($savedIds[(int) ($row['id'] ?? 0)]));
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
     * @return array<string, mixed>|null
     */
    public function detailBySlug(string $slug, int $viewerId = 0): ?array
    {
        $row = Umkm::findActiveBySlug($slug);

        if ($row === null) {
            return null;
        }

        return $this->present($row, SavedUmkm::isSaved($viewerId, (int) $row['id']));
    }

    /**
     * Bentuk data UMKM siap render.
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    public function present(array $row, bool $isSaved = false): array
    {
        $logo = trim((string) ($row['logo'] ?? ''));
        $logoUrl = $logo !== '' ? url(ltrim($logo, '/')) : null;
        $gallery = $this->decodeGallery($row['gallery'] ?? null);
        $galleryUrls = [];

        foreach ($gallery as $item) {
            $galleryUrls[] = url(ltrim($item, '/'));
        }

        if ($logoUrl !== null && !in_array($logoUrl, $galleryUrls, true)) {
            array_unshift($galleryUrls, $logoUrl);
        }

        $description = trim((string) ($row['description'] ?? ''));
        $icon = preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($row['category_icon'] ?? ''))) ?: 'store';
        $slug = (string) ($row['slug'] ?? '');
        $latRaw = $row['latitude'] ?? null;
        $lngRaw = $row['longitude'] ?? null;
        $hasLocation = $latRaw !== null && $lngRaw !== null && $latRaw !== '' && $lngRaw !== '';
        $latitude = $hasLocation ? (float) $latRaw : 0.0;
        $longitude = $hasLocation ? (float) $lngRaw : 0.0;
        $verificationStatus = (string) ($row['verification_status'] ?? 'unverified');
        $contact = trim((string) ($row['contact'] ?? ''));
        $whatsapp = trim((string) ($row['whatsapp'] ?? ''));
        $contactUrl = $this->contactUrl($whatsapp);

        if ($contactUrl === '') {
            $contactUrl = $this->contactUrl($contact);
        }

        return [
            'id' => (int) ($row['id'] ?? 0),
            'slug' => $slug,
            'detail_url' => url('/umkm/' . rawurlencode($slug)),
            'save_url' => url('/umkm/' . rawurlencode($slug) . '/simpan'),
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
            'has_location' => $hasLocation,
            'latitude_label' => $hasLocation ? number_format($latitude, 7, '.', '') : '',
            'longitude_label' => $hasLocation ? number_format($longitude, 7, '.', '') : '',
            'logo' => $logo,
            'logo_url' => $logoUrl,
            'photo_url' => $logoUrl,
            'gallery' => $galleryUrls,
            'opening_hours' => trim((string) ($row['opening_hours'] ?? '')),
            'contact' => $contact,
            'whatsapp' => $whatsapp,
            'owner_name' => trim((string) ($row['owner_name'] ?? '')),
            'contact_url' => $contactUrl,
            'verification_status' => $verificationStatus,
            'is_verified' => $verificationStatus === 'approved',
            'is_featured' => (int) ($row['is_featured'] ?? 0) === 1,
            'status' => (string) ($row['status'] ?? 'active'),
            'maps_url' => $hasLocation ? $this->directionsUrl($latitude, $longitude) : '',
            'is_saved' => $isSaved,
            'created_at' => (string) ($row['created_at'] ?? ''),
            'created_label' => isset($row['created_at']) ? tanggal_indonesia((string) $row['created_at'], false) : '',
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
     * @param array<int, mixed> $ids
     * @return array<int, bool>
     */
    private function savedMap(int $viewerId, array $ids): array
    {
        return $viewerId > 0 ? SavedUmkm::savedUmkmIds($viewerId, $ids) : [];
    }

    private function contactUrl(string $contact): string
    {
        if ($contact === '') {
            return '';
        }

        if (preg_match('~^https?://~i', $contact) === 1) {
            return filter_var($contact, FILTER_VALIDATE_URL) !== false ? $contact : '';
        }

        $digits = preg_replace('/\D+/', '', $contact) ?? '';

        if (strlen($digits) >= 9 && strlen($digits) <= 15 && preg_match('/^[0-9+\-\s()]+$/', $contact) === 1) {
            if (str_starts_with($digits, '0')) {
                $digits = '62' . substr($digits, 1);
            }

            return 'https://wa.me/' . $digits;
        }

        return '';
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
