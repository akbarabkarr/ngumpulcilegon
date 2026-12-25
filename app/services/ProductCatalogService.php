<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\UmkmCategory;
use App\Models\UmkmProduct;

/**
 * Data dan presentasi Product Catalog (etalase produk UMKM Cilegon).
 */
final class ProductCatalogService
{
    public const SORTS = [
        'newest' => 'Terbaru',
        'price_asc' => 'Harga Terendah',
        'price_desc' => 'Harga Tertinggi',
        'name' => 'Nama Produk A-Z',
    ];

    public const AVAILABILITY_LABELS = [
        'available' => 'Tersedia',
        'unavailable' => 'Tidak Tersedia',
    ];

    /**
     * @return array{categories: array<int, array<string, mixed>>, umkms: array<int, array<string, mixed>>}
     */
    public function options(): array
    {
        return [
            'categories' => UmkmCategory::active(),
            'umkms' => UmkmProduct::umkmWithProducts(),
        ];
    }

    /**
     * @param array<string, mixed> $raw
     * @param array{categories?: array<int, array<string, mixed>>, umkms?: array<int, array<string, mixed>>}|null $options
     * @return array{q: string, category: string, umkm: string, availability: string, sort: string}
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

        $umkm = is_string($raw['umkm'] ?? null) ? trim($raw['umkm']) : '';
        $umkmSlugs = array_map(static fn (array $u): string => (string) ($u['slug'] ?? ''), $options['umkms'] ?? []);

        if ($umkm !== '' && !in_array($umkm, $umkmSlugs, true)) {
            $umkm = '';
        }

        $availability = is_string($raw['availability'] ?? null) ? trim($raw['availability']) : '';

        if (!in_array($availability, ['', 'available', 'unavailable'], true)) {
            $availability = '';
        }

        $sort = is_string($raw['sort'] ?? null) ? trim($raw['sort']) : 'newest';

        if (!array_key_exists($sort, self::SORTS)) {
            $sort = 'newest';
        }

        return [
            'q' => $q,
            'category' => $category,
            'umkm' => $umkm,
            'availability' => $availability,
            'sort' => $sort,
        ];
    }

    /**
     * Data halaman katalog /produk.
     *
     * @param array<string, mixed> $raw
     * @return array<string, mixed>
     */
    public function catalog(array $raw): array
    {
        $options = $this->options();
        $filters = $this->normalizeFilters($raw, $options);

        $total = UmkmProduct::countPublic($filters);
        $rows = UmkmProduct::publicList($filters, $filters['sort'], 200, 0);

        $hasActiveFilters = $filters['q'] !== ''
            || $filters['category'] !== ''
            || $filters['umkm'] !== ''
            || $filters['availability'] !== '';

        return [
            'items' => array_map(fn (array $row): array => $this->present($row), $rows),
            'total' => $total,
            'filters' => $filters,
            'hasActiveFilters' => $hasActiveFilters,
            'options' => $options,
            'sortOptions' => self::SORTS,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function forUmkm(int $umkmId): array
    {
        $rows = UmkmProduct::byUmkm($umkmId);

        return array_map(fn (array $row): array => $this->present($row), $rows);
    }

    /**
     * Bentuk data produk siap render.
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    public function present(array $row): array
    {
        $id = (int) ($row['id'] ?? 0);
        $photo = trim((string) ($row['photo'] ?? ''));
        $photoUrl = $photo !== '' ? url(ltrim($photo, '/')) : null;
        $description = trim((string) ($row['description'] ?? ''));
        $categoryIcon = preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($row['category_icon'] ?? ''))) ?: 'package';
        $price = (float) ($row['price'] ?? 0);
        $availability = (string) ($row['availability'] ?? 'available');
        $isAvailable = $availability === 'available';
        $umkmSlug = (string) ($row['umkm_slug'] ?? '');
        $umkmLogo = trim((string) ($row['umkm_logo'] ?? ''));
        $contact = trim((string) ($row['umkm_contact'] ?? ''));

        return [
            'id' => $id,
            'name' => (string) ($row['name'] ?? ''),
            'photo' => $photo,
            'photo_url' => $photoUrl,
            'description' => $description,
            'excerpt' => $this->excerpt($description),
            'price' => $price,
            'price_label' => $this->formatRupiah($price),
            'category' => [
                'id' => (int) ($row['category_id'] ?? 0),
                'name' => (string) ($row['category_name'] ?? 'Lainnya'),
                'slug' => (string) ($row['category_slug'] ?? ''),
                'icon' => $categoryIcon,
            ],
            'availability' => $availability,
            'is_available' => $isAvailable,
            'availability_label' => self::AVAILABILITY_LABELS[$availability] ?? 'Tersedia',
            'umkm' => [
                'id' => (int) ($row['umkm_id'] ?? 0),
                'name' => (string) ($row['umkm_name'] ?? ''),
                'slug' => $umkmSlug,
                'logo_url' => $umkmLogo !== '' ? url(ltrim($umkmLogo, '/')) : null,
                'detail_url' => $umkmSlug !== '' ? url('/umkm/' . rawurlencode($umkmSlug)) : '#',
                'contact' => $contact,
                'contact_url' => $this->contactUrl($contact),
                'is_active' => (string) ($row['umkm_status'] ?? 'active') === 'active',
            ],
            'owner_user_id' => (int) ($row['umkm_user_id'] ?? 0),
            'detail_url' => url('/produk/' . $id),
            'edit_url' => url('/produk/' . $id . '/edit'),
            'delete_url' => url('/produk/' . $id . '/hapus'),
            'created_at' => (string) ($row['created_at'] ?? ''),
            'created_label' => isset($row['created_at']) ? tanggal_indonesia((string) $row['created_at'], false) : '',
            'updated_label' => isset($row['updated_at']) ? tanggal_indonesia((string) $row['updated_at'], false) : '',
        ];
    }

    public function contactUrl(string $contact): string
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

    private function formatRupiah(float $price): string
    {
        $hasDecimals = abs($price - round($price)) > 0.0001;

        return 'Rp ' . number_format($price, $hasDecimals ? 2 : 0, ',', '.');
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
