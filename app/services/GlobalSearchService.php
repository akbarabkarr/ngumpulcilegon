<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Category;
use App\Models\Community;
use App\Models\CommunityCategory;
use App\Models\District;
use App\Models\Place;
use App\Models\PlaceCategory;
use App\Models\SavedUmkm;
use App\Models\Umkm;
use App\Models\UmkmCategory;
use App\Models\UmkmProduct;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Pencarian terpadu (Global Search) lintas modul:
 * Event, Komunitas, Tempat, UMKM, dan Pengguna.
 *
 * Semua data berasal dari database aktual, termasuk UMKM Discovery.
 */
final class GlobalSearchService
{
    public const TYPES = ['semua', 'event', 'komunitas', 'tempat', 'umkm', 'produk', 'pengguna'];

    public const TYPE_LABELS = [
        'semua' => 'Semua',
        'event' => 'Event',
        'komunitas' => 'Komunitas',
        'tempat' => 'Tempat',
        'umkm' => 'UMKM',
        'produk' => 'Produk',
        'pengguna' => 'Pengguna',
    ];

    private EventService $events;

    private PlaceService $places;

    private UmkmService $umkm;

    private ProductCatalogService $products;

    private int $viewerId = 0;

    public function __construct(?EventService $events = null, ?PlaceService $places = null, ?UmkmService $umkm = null, ?ProductCatalogService $products = null)
    {
        $this->events = $events ?? new EventService();
        $this->places = $places ?? new PlaceService();
        $this->umkm = $umkm ?? new UmkmService();
        $this->products = $products ?? new ProductCatalogService();
    }

    public function withViewer(int $viewerId): self
    {
        $this->viewerId = max(0, $viewerId);

        return $this;
    }

    public static function umkmAvailable(): bool
    {
        return true;
    }

    /**
     * Opsi filter dari database aktual.
     *
     * @return array<string, mixed>
     */
    public function options(): array
    {
        return [
            'eventCategories' => Category::active(),
            'communityCategories' => CommunityCategory::active(),
            'placeCategories' => PlaceCategory::active(),
            'umkmCategories' => UmkmCategory::active(),
            'districts' => District::all('name ASC'),
        ];
    }

    /**
     * Normalisasi input pencarian dan filter.
     *
     * @param array<string, mixed> $raw
     * @return array{q: string, type: string, category: string, district: string, date: string}
     */
    public function normalize(array $raw, ?array $options = null): array
    {
        $options = $options ?? $this->options();

        $q = is_string($raw['q'] ?? null) ? $raw['q'] : '';
        $q = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $q) ?? '';
        $q = preg_replace('/\s+/u', ' ', $q) ?? '';
        $q = trim($q);

        if (mb_strlen($q) > 100) {
            $q = trim(mb_substr($q, 0, 100));
        }

        $type = is_string($raw['type'] ?? null) ? strtolower(trim($raw['type'])) : 'semua';

        if ($type === '' || $type === 'all') {
            $type = 'semua';
        }

        if (!in_array($type, self::TYPES, true)) {
            $type = 'semua';
        }

        $category = is_string($raw['category'] ?? null) ? trim($raw['category']) : '';
        $categoryPool = match ($type) {
            'event' => $options['eventCategories'] ?? [],
            'komunitas' => $options['communityCategories'] ?? [],
            'tempat' => $options['placeCategories'] ?? [],
            'umkm' => $options['umkmCategories'] ?? [],
            'produk' => $options['umkmCategories'] ?? [],
            default => [],
        };
        $categorySlugs = array_map(static fn (array $c): string => (string) ($c['slug'] ?? ''), $categoryPool);

        if ($category !== '' && !in_array($category, $categorySlugs, true)) {
            $category = '';
        }

        $district = is_string($raw['district'] ?? null) ? trim($raw['district']) : '';
        $districtSlugs = array_map(static fn (array $d): string => (string) ($d['slug'] ?? ''), $options['districts'] ?? []);

        if ($district !== '' && !in_array($district, $districtSlugs, true)) {
            $district = '';
        }

        $date = is_string($raw['date'] ?? null) ? trim($raw['date']) : '';

        if ($date !== '' && $this->dateBounds($date) === null) {
            $date = '';
        }

        return [
            'q' => $q,
            'type' => $type,
            'category' => $category,
            'district' => $district,
            'date' => $date,
        ];
    }

    /**
     * Pencarian lengkap untuk halaman hasil.
     *
     * @param array<string, mixed> $raw
     * @return array<string, mixed>
     */
    public function search(array $raw, int $allLimit = 4, int $typeLimit = 24): array
    {
        $options = $this->options();
        $filters = $this->normalize($raw, $options);
        $q = $filters['q'];
        $type = $filters['type'];

        $counts = ['event' => 0, 'komunitas' => 0, 'tempat' => 0, 'umkm' => 0, 'produk' => 0, 'pengguna' => 0];
        $groups = ['event' => [], 'komunitas' => [], 'tempat' => [], 'umkm' => [], 'produk' => [], 'pengguna' => []];

        if ($q !== '') {
            $loadAll = $type === 'semua';
            $limitFor = static fn (string $key): int => $loadAll ? $allLimit : ($type === $key ? $typeLimit : 0);

            $events = $this->searchEvents($q, $filters, $limitFor('event'));
            $counts['event'] = $events['count'];
            $groups['event'] = $events['items'];

            $communities = $this->searchCommunities($q, $filters, $limitFor('komunitas'));
            $counts['komunitas'] = $communities['count'];
            $groups['komunitas'] = $communities['items'];

            $places = $this->searchPlaces($q, $filters, $limitFor('tempat'));
            $counts['tempat'] = $places['count'];
            $groups['tempat'] = $places['items'];

            $umkm = $this->searchUmkm($q, $filters, $limitFor('umkm'));
            $counts['umkm'] = $umkm['count'];
            $groups['umkm'] = $umkm['items'];

            $products = $this->searchProducts($q, $filters, $limitFor('produk'));
            $counts['produk'] = $products['count'];
            $groups['produk'] = $products['items'];

            $users = $this->searchUsers($q, $limitFor('pengguna'));
            $counts['pengguna'] = $users['count'];
            $groups['pengguna'] = $users['items'];
        }

        $total = array_sum($counts);

        return [
            'q' => $q,
            'type' => $type,
            'filters' => $filters,
            'counts' => $counts,
            'total' => $total,
            'groups' => $groups,
            'options' => $options,
            'umkmAvailable' => self::umkmAvailable(),
            'labels' => self::TYPE_LABELS,
        ];
    }

    /**
     * Rekomendasi autocomplete (maksimal 3 item per kategori).
     *
     * @return array<string, mixed>
     */
    public function suggest(string $rawQ): array
    {
        $filters = $this->normalize(['q' => $rawQ, 'type' => 'semua']);
        $q = $filters['q'];
        $counts = ['event' => 0, 'komunitas' => 0, 'tempat' => 0, 'umkm' => 0, 'produk' => 0, 'pengguna' => 0];
        $groups = ['event' => [], 'komunitas' => [], 'tempat' => [], 'umkm' => [], 'produk' => [], 'pengguna' => []];

        if ($q !== '') {
            $events = $this->searchEvents($q, $filters, 3);
            $counts['event'] = $events['count'];
            $groups['event'] = $events['items'];

            $communities = $this->searchCommunities($q, $filters, 3);
            $counts['komunitas'] = $communities['count'];
            $groups['komunitas'] = $communities['items'];

            $places = $this->searchPlaces($q, $filters, 3);
            $counts['tempat'] = $places['count'];
            $groups['tempat'] = $places['items'];

            $umkm = $this->searchUmkm($q, $filters, 3);
            $counts['umkm'] = $umkm['count'];
            $groups['umkm'] = $umkm['items'];

            $products = $this->searchProducts($q, $filters, 3);
            $counts['produk'] = $products['count'];
            $groups['produk'] = $products['items'];

            $users = $this->searchUsers($q, 3);
            $counts['pengguna'] = $users['count'];
            $groups['pengguna'] = $users['items'];
        }

        return [
            'q' => $q,
            'counts' => $counts,
            'total' => array_sum($counts),
            'groups' => $groups,
            'labels' => self::TYPE_LABELS,
        ];
    }

    /**
     * @param array{category: string, district: string, date: string} $filters
     * @return array{items: array<int, array<string, mixed>>, count: int}
     */
    private function searchEvents(string $q, array $filters, int $limit): array
    {
        $conditions = [
            "e.event_status IN ('approved', 'completed')",
            'e.deleted_at IS NULL',
        ];
        $params = [];

        if ($q !== '') {
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
            $conditions[] = "(e.title LIKE ? ESCAPE '!'
                OR e.description LIKE ? ESCAPE '!'
                OR e.location_name LIKE ? ESCAPE '!'
                OR e.address LIKE ? ESCAPE '!'
                OR c.name LIKE ? ESCAPE '!'
                OR d.name LIKE ? ESCAPE '!'
                OR v.name LIKE ? ESCAPE '!')";

            for ($i = 0; $i < 7; $i++) {
                $params[] = $like;
            }
        }

        if (($filters['category'] ?? '') !== '') {
            $conditions[] = 'c.slug = ?';
            $params[] = $filters['category'];
        }

        if (($filters['district'] ?? '') !== '') {
            $conditions[] = 'd.slug = ?';
            $params[] = $filters['district'];
        }

        $bounds = ($filters['date'] ?? '') !== '' ? $this->dateBounds($filters['date']) : null;

        if ($bounds !== null) {
            $conditions[] = 'e.start_at >= ? AND e.start_at < ?';
            $params[] = $bounds[0];
            $params[] = $bounds[1];
        }

        $where = implode(' AND ', $conditions);
        $baseFrom = ' FROM events e
            INNER JOIN categories c ON c.id = e.category_id
            INNER JOIN districts d ON d.id = e.district_id
            LEFT JOIN villages v ON v.id = e.village_id
            INNER JOIN users u ON u.id = e.user_id';

        $countRow = Database::selectOne('SELECT COUNT(*) AS total' . $baseFrom . ' WHERE ' . $where, $params);
        $count = (int) ($countRow['total'] ?? 0);
        $items = [];

        if ($count > 0 && $limit > 0) {
            $limit = max(1, min(50, $limit));
            $rows = Database::select(
                'SELECT e.id, e.user_id, e.title, e.slug, e.description, e.poster,
                        e.location_name, e.address, e.latitude, e.longitude,
                        e.start_at, e.end_at, e.price_type, e.price, e.quota,
                        e.registration_status, e.event_status, e.registration_deadline,
                        e.created_at,
                        c.id AS category_id, c.name AS category_name, c.slug AS category_slug, c.icon AS category_icon,
                        d.id AS district_id, d.name AS district_name, d.slug AS district_slug,
                        e.village_id, v.name AS village_name, v.slug AS village_slug,
                        u.name AS organizer_name,
                        (SELECT op.id FROM organizer_profiles op WHERE op.user_id = u.id LIMIT 1) AS organizer_profile_id,
                        (SELECT op.verification_status FROM organizer_profiles op WHERE op.user_id = u.id LIMIT 1) AS organizer_verification_status,
                        (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status IN (\'registered\', \'checked_in\')) AS participants_count'
                . $baseFrom .
                ' WHERE ' . $where . '
                 ORDER BY CASE WHEN e.end_at >= UTC_TIMESTAMP() AND e.event_status = \'approved\' THEN 0 ELSE 1 END,
                          CASE WHEN e.end_at >= UTC_TIMESTAMP() THEN e.start_at END ASC,
                          e.start_at DESC, e.id DESC
                 LIMIT ' . $limit,
                $params,
            );

            foreach ($rows as $row) {
                $items[] = $this->events->present($row);
            }
        }

        return ['items' => $items, 'count' => $count];
    }

    /**
     * @param array{category: string, district: string} $filters
     * @return array{items: array<int, array<string, mixed>>, count: int}
     */
    private function searchCommunities(string $q, array $filters, int $limit): array
    {
        $queryFilters = [
            'q' => $q,
            'category' => (string) ($filters['category'] ?? ''),
            'district' => (string) ($filters['district'] ?? ''),
            'verification' => '',
        ];

        $count = Community::countActive($queryFilters);
        $items = [];

        if ($count > 0 && $limit > 0) {
            $rows = Community::searchActive($queryFilters, max(1, min(50, $limit)), 0);

            foreach ($rows as $row) {
                $logo = trim((string) ($row['logo'] ?? ''));
                $row['logo_url'] = $logo !== '' ? url(ltrim($logo, '/')) : '';
                $row['detail_url'] = url('/komunitas/' . rawurlencode((string) ($row['slug'] ?? '')));
                $items[] = $row;
            }
        }

        return ['items' => $items, 'count' => $count];
    }

    /**
     * @param array{category: string, district: string} $filters
     * @return array{items: array<int, array<string, mixed>>, count: int}
     */
    private function searchPlaces(string $q, array $filters, int $limit): array
    {
        $queryFilters = [
            'q' => $q,
            'category' => (string) ($filters['category'] ?? ''),
            'district' => (string) ($filters['district'] ?? ''),
        ];

        $count = Place::countPublic($queryFilters);
        $items = [];

        if ($count > 0 && $limit > 0) {
            $rows = Place::publicList($queryFilters, max(1, min(50, $limit)));

            foreach ($rows as $row) {
                $items[] = $this->places->present($row);
            }
        }

        return ['items' => $items, 'count' => $count];
    }

    /**
     * @param array{category: string, district: string} $filters
     * @return array{items: array<int, array<string, mixed>>, count: int}
     */
    private function searchUmkm(string $q, array $filters, int $limit): array
    {
        $queryFilters = [
            'q' => $q,
            'category' => (string) ($filters['category'] ?? ''),
            'district' => (string) ($filters['district'] ?? ''),
            'verification' => '',
        ];

        $count = Umkm::countPublic($queryFilters);
        $items = [];

        if ($count > 0 && $limit > 0) {
            $rows = Umkm::publicList($queryFilters, 'newest', max(1, min(50, $limit)), 0);
            $savedIds = $this->viewerId > 0
                ? SavedUmkm::savedUmkmIds($this->viewerId, array_column($rows, 'id'))
                : [];

            foreach ($rows as $row) {
                $items[] = $this->umkm->present($row, isset($savedIds[(int) ($row['id'] ?? 0)]));
            }
        }

        return ['items' => $items, 'count' => $count];
    }

    /**
     * @param array{category: string, district: string} $filters
     * @return array{items: array<int, array<string, mixed>>, count: int}
     */
    private function searchProducts(string $q, array $filters, int $limit): array
    {
        $queryFilters = [
            'q' => $q,
            'category' => (string) ($filters['category'] ?? ''),
            'district' => (string) ($filters['district'] ?? ''),
            'availability' => '',
        ];

        $count = UmkmProduct::countPublic($queryFilters);
        $items = [];

        if ($count > 0 && $limit > 0) {
            $rows = UmkmProduct::publicList($queryFilters, 'newest', max(1, min(50, $limit)), 0);

            foreach ($rows as $row) {
                $items[] = $this->products->present($row);
            }
        }

        return ['items' => $items, 'count' => $count];
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, count: int}
     */
    private function searchUsers(string $q, int $limit): array
    {
        $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
        $where = "u.deleted_at IS NULL AND u.status = 'active' AND u.name LIKE ? ESCAPE '!'";
        $params = [$like];

        $countRow = Database::selectOne('SELECT COUNT(*) AS total FROM users u WHERE ' . $where, $params);
        $count = (int) ($countRow['total'] ?? 0);
        $items = [];

        if ($count > 0 && $limit > 0) {
            $limit = max(1, min(50, $limit));
            $rows = Database::select(
                'SELECT u.id, u.name, u.avatar, u.local_avatar, u.hide_google_avatar, u.bio, u.role, u.created_at,
                        d.name AS district_name,
                        (SELECT op.id FROM organizer_profiles op WHERE op.user_id = u.id LIMIT 1) AS organizer_profile_id,
                        (SELECT op.verification_status FROM organizer_profiles op WHERE op.user_id = u.id LIMIT 1) AS organizer_verification_status
                 FROM users u
                 LEFT JOIN districts d ON d.id = u.district_id
                 WHERE ' . $where . '
                 ORDER BY u.name ASC, u.id ASC
                 LIMIT ' . $limit,
                $params,
            );

            foreach ($rows as $row) {
                $items[] = $this->presentUser($row);
            }
        }

        return ['items' => $items, 'count' => $count];
    }

    /**
     * Bentuk data pengguna untuk hasil pencarian dan profil publik.
     * Hanya informasi publik: nama, avatar, bio, kecamatan, peran penyelenggara.
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    public function presentUser(array $row): array
    {
        $avatar = AvatarService::resolve($row);
        $name = trim((string) ($row['name'] ?? 'Pengguna'));
        $bio = trim((string) ($row['bio'] ?? ''));
        $organizerProfileId = (int) ($row['organizer_profile_id'] ?? 0);
        $verification = (string) ($row['organizer_verification_status'] ?? '');

        return [
            'id' => (int) ($row['id'] ?? 0),
            'name' => $name !== '' ? $name : 'Pengguna',
            'avatar_url' => $avatar['url'],
            'avatar_source' => $avatar['source'],
            'initial' => mb_strtoupper(mb_substr($name !== '' ? $name : 'P', 0, 1)),
            'bio' => $bio,
            'bio_excerpt' => $bio !== '' ? mb_strimwidth($bio, 0, 120, '...', 'UTF-8') : '',
            'district_name' => (string) ($row['district_name'] ?? ''),
            'role' => (string) ($row['role'] ?? 'user'),
            'joined_at' => (string) ($row['created_at'] ?? ''),
            'joined_label' => tanggal_indonesia((string) ($row['created_at'] ?? ''), false),
            'organizer_profile_id' => $organizerProfileId,
            'organizer_url' => $organizerProfileId > 0 ? url('/penyelenggara/' . $organizerProfileId) : '',
            'organizer_verification' => $verification,
            'organizer_verified' => $verification === 'approved',
            'profile_url' => url('/pengguna/' . (int) ($row['id'] ?? 0)),
        ];
    }

    /**
     * Batas waktu UTC untuk satu tanggal kalender WIB (Asia/Jakarta).
     *
     * @return array{0: string, 1: string}|null
     */
    private function dateBounds(string $date): ?array
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            return null;
        }

        $tz = new DateTimeZone('Asia/Jakarta');
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date, $tz);

        if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            return null;
        }

        $utc = new DateTimeZone('UTC');
        $start = $parsed->setTime(0, 0, 0)->setTimezone($utc)->format('Y-m-d H:i:s');
        $end = $parsed->setTime(0, 0, 0)->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s');

        return [$start, $end];
    }
}
