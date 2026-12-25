<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Category;
use App\Models\District;
use App\Models\Event;
use App\Models\SavedEvent;
use App\Models\Village;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

/**
 * Penemuan event: normalisasi filter, query, dan presentasi data event.
 *
 * Sumber data tunggal untuk halaman /peta, /jelajahi, dan endpoint /api/events.
 */
final class EventService
{
    public const SORT_OPTIONS = [
        'soonest' => 'Segera Dimulai',
        'newest' => 'Baru Ditambahkan',
        'title' => 'Nama A–Z',
    ];

    private const MAP_LIMIT = 500;

    /** Batas waktu event dianggap "Segera Dimulai" (24 jam). */
    public const STARTING_SOON_WINDOW = 86400;

    /**
     * @return array{
     *     categories: array<int, array<string, mixed>>,
     *     districts: array<int, array<string, mixed>>,
     *     villages: array<int, array<string, mixed>>
     * }
     */
    public function options(): array
    {
        return [
            'categories' => Category::active(),
            'districts' => District::all('name ASC'),
            'villages' => Village::allWithDistrict(),
        ];
    }

    /**
     * @param array<string, mixed> $raw
     * @param array{
     *     categories?: array<int, array<string, mixed>>,
     *     districts?: array<int, array<string, mixed>>,
     *     villages?: array<int, array<string, mixed>>
     * }|null $options
     * @return array{q: string, category: string, district: string, village: string}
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

        if ($category !== '' && !in_array($category, $this->slugs($options['categories'] ?? []), true)) {
            $category = '';
        }

        $district = is_string($raw['district'] ?? null) ? trim($raw['district']) : '';

        if ($district !== '' && !in_array($district, $this->slugs($options['districts'] ?? []), true)) {
            $district = '';
        }

        $village = is_string($raw['village'] ?? null) ? trim($raw['village']) : '';
        $villageRow = null;

        foreach ($options['villages'] ?? [] as $candidate) {
            if ((string) ($candidate['slug'] ?? '') === $village) {
                $villageRow = $candidate;
                break;
            }
        }

        if ($villageRow === null) {
            $village = '';
        } elseif ($district !== '' && (string) ($villageRow['district_slug'] ?? '') !== $district) {
            $village = '';
        }

        return [
            'q' => $q,
            'category' => $category,
            'district' => $district,
            'village' => $village,
        ];
    }

    public function normalizeSort(mixed $raw): string
    {
        $sort = is_string($raw) ? strtolower(trim($raw)) : '';

        return array_key_exists($sort, self::SORT_OPTIONS) ? $sort : 'soonest';
    }

    /**
     * Data halaman /jelajahi dengan pagination.
     *
     * @param array<string, mixed> $raw
     * @param int|null $userId bila diisi, status simpan tiap event ikut dimuat
     * @return array{
     *     items: array<int, array<string, mixed>>,
     *     total: int,
     *     page: int,
     *     pages: int,
     *     perPage: int,
     *     filters: array{q: string, category: string, district: string, village: string},
     *     sort: string,
     *     sortLabel: string,
     *     hasActiveFilters: bool,
     *     options: array{
     *         categories: array<int, array<string, mixed>>,
     *         districts: array<int, array<string, mixed>>,
     *         villages: array<int, array<string, mixed>>
     *     }
     * }
     */
    public function explore(array $raw, int $perPage = 12, ?int $userId = null): array
    {
        $options = $this->options();
        $filters = $this->normalizeFilters($raw, $options);
        $sort = $this->normalizeSort($raw['sort'] ?? 'soonest');
        $perPage = max(1, min(48, $perPage));

        $total = Event::countApproved($filters);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = is_int($raw['page'] ?? null)
            ? $raw['page']
            : (is_string($raw['page'] ?? null) && ctype_digit($raw['page']) ? (int) $raw['page'] : 1);
        $page = max(1, $page);

        if ($page > $pages) {
            $page = $pages;
        }

        $offset = ($page - 1) * $perPage;
        $rows = $total > 0 ? Event::searchApproved($filters, $sort, $perPage, $offset) : [];
        $savedIds = $userId !== null ? SavedEvent::savedEventIds($userId, array_column($rows, 'id')) : [];
        $items = array_map(
            fn (array $row): array => $this->present($row, isset($savedIds[(int) ($row['id'] ?? 0)])),
            $rows,
        );

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'perPage' => $perPage,
            'filters' => $filters,
            'sort' => $sort,
            'sortLabel' => self::SORT_OPTIONS[$sort],
            'hasActiveFilters' => $filters['q'] !== ''
                || $filters['category'] !== ''
                || $filters['district'] !== ''
                || $filters['village'] !== '',
            'options' => $options,
        ];
    }

    /**
     * Data bagian CILEGON LIVE: Live Now, Hari Ini, Segera Dimulai, Mendatang, dan Populer.
     *
     * Semua bagian memakai data event yang sama dengan halaman Jelajahi. Tidak ada
     * angka popularitas buatan: Event Populer diurutkan dari jumlah peserta terdaftar.
     *
     * @return array{
     *     now_ms: int,
     *     today_label: string,
     *     today_iso: string,
     *     live_now: array<int, array<string, mixed>>,
     *     today: array<int, array<string, mixed>>,
     *     starting_soon: array<int, array<string, mixed>>,
     *     upcoming: array<int, array<string, mixed>>,
     *     popular: array<int, array<string, mixed>>,
     *     counts: array{live: int, today: int, soon: int, upcoming: int, total: int}
     * }
     */
    public function highlights(?int $userId = null): array
    {
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $nowTs = $now->getTimestamp();
        $timezone = new DateTimeZone((string) config('app.display_timezone', 'Asia/Jakarta'));
        $localNow = $now->setTimezone($timezone);
        $todayStart = $localNow->setTime(0, 0, 0);
        $todayEnd = $todayStart->modify('+1 day');
        $todayStartTs = $todayStart->getTimestamp();
        $todayEndTs = $todayEnd->getTimestamp();

        $rows = Event::searchApproved([], 'soonest', self::MAP_LIMIT, 0);
        $popularRows = Event::searchApproved([], 'popular', 24, 0);

        $eventIds = array_values(array_unique(array_map(
            'intval',
            array_merge(array_column($rows, 'id'), array_column($popularRows, 'id')),
        )));
        $savedIds = $userId !== null && $eventIds !== []
            ? SavedEvent::savedEventIds($userId, $eventIds)
            : [];
        $present = fn (array $row): array => $this->present(
            $row,
            isset($savedIds[(int) ($row['id'] ?? 0)]),
        );

        $items = array_map($present, $rows);
        $liveNow = [];
        $today = [];
        $startingSoon = [];
        $upcoming = [];

        foreach ($items as $item) {
            $startTs = intdiv((int) $item['start_ts'], 1000);
            $endTs = intdiv((int) $item['end_ts'], 1000);

            if ($startTs > 0 && $endTs > 0 && $startTs <= $nowTs && $endTs >= $nowTs) {
                $liveNow[] = $item;
            }

            if ($startTs > 0 && $endTs > 0 && $startTs < $todayEndTs && $endTs >= $todayStartTs) {
                $today[] = $item;
            }

            if ($startTs > $nowTs && ($startTs - $nowTs) <= self::STARTING_SOON_WINDOW) {
                $startingSoon[] = $item;
            }

            if ($startTs >= $todayEndTs) {
                $upcoming[] = $item;
            }
        }

        $popular = array_values(array_filter(
            array_map($present, $popularRows),
            static fn (array $item): bool => (int) ($item['participants_count'] ?? 0) > 0,
        ));

        $dayNames = [
            'Sunday' => 'Minggu',
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
        ];
        $todayLabel = ($dayNames[$localNow->format('l')] ?? $localNow->format('l'))
            . ', ' . $localNow->format('j')
            . ' ' . bulan_indonesia((int) $localNow->format('n'))
            . ' ' . $localNow->format('Y');

        return [
            'now_ms' => $nowTs * 1000,
            'today_label' => $todayLabel,
            'today_iso' => $localNow->format('Y-m-d'),
            'live_now' => array_slice($liveNow, 0, 4),
            'today' => array_slice($today, 0, 6),
            'starting_soon' => array_slice($startingSoon, 0, 6),
            'upcoming' => array_slice($upcoming, 0, 6),
            'popular' => array_slice($popular, 0, 4),
            'counts' => [
                'live' => count($liveNow),
                'today' => count($today),
                'soon' => count($startingSoon),
                'upcoming' => count($upcoming),
                'total' => Event::countApproved([]),
            ],
        ];
    }

    /**
     * Data marker peta untuk endpoint /api/events.
     *
     * @param array<string, mixed> $raw
     * @return array{
     *     data: array<int, array<string, mixed>>,
     *     meta: array{total: int, count: int, filters: array{q: string, category: string, district: string, village: string}}
     * }
     */
    public function mapData(array $raw, ?int $userId = null): array
    {
        $options = $this->options();
        $filters = $this->normalizeFilters($raw, $options);
        $total = Event::countApproved($filters);
        $rows = $total > 0 ? Event::searchApproved($filters, 'soonest', self::MAP_LIMIT, 0) : [];
        $savedIds = $userId !== null ? SavedEvent::savedEventIds($userId, array_column($rows, 'id')) : [];
        $items = array_map(
            fn (array $row): array => $this->present($row, isset($savedIds[(int) ($row['id'] ?? 0)])),
            $rows,
        );

        return [
            'data' => $items,
            'meta' => [
                'total' => $total,
                'count' => count($items),
                'filters' => $filters,
            ],
        ];
    }

    /**
     * Bentuk data event yang siap dirender view maupun JSON.
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    public function present(array $row, bool $isSaved = false): array
    {
        $startAt = (string) ($row['start_at'] ?? '');
        $endAt = (string) ($row['end_at'] ?? '');
        $latitude = (float) ($row['latitude'] ?? 0.0);
        $longitude = (float) ($row['longitude'] ?? 0.0);
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $nowTs = $now->getTimestamp();
        $start = $this->parseUtc($startAt);
        $end = $this->parseUtc($endAt);
        $startTs = $start?->getTimestamp();
        $endTs = $end?->getTimestamp();
        $isOngoing = $startTs !== null && $endTs !== null && $startTs <= $nowTs && $endTs >= $nowTs;
        $eventStatus = (string) ($row['event_status'] ?? 'approved');
        $lifecycle = $this->lifecycleMeta($eventStatus, $nowTs, $startTs, $endTs);

        $registrationStatus = (string) ($row['registration_status'] ?? 'closed');
        $registrationBadge = match ($registrationStatus) {
            'open' => ['label' => 'Pendaftaran Dibuka', 'variant' => 'success', 'icon' => 'door-open'],
            'full' => ['label' => 'Kuota Penuh', 'variant' => 'warning', 'icon' => 'users'],
            default => ['label' => 'Pendaftaran Ditutup', 'variant' => 'neutral', 'icon' => 'lock'],
        };

        $statusBadge = $isOngoing
            ? ['label' => 'Sedang Berlangsung', 'variant' => 'primary', 'icon' => 'radio']
            : $registrationBadge;

        $quota = $row['quota'] !== null && $row['quota'] !== '' ? (int) $row['quota'] : null;
        $participants = (int) ($row['participants_count'] ?? 0);
        $quotaSummary = $quota !== null
            ? $participants . ' / ' . $quota . ' peserta'
            : $participants . ' peserta terdaftar';

        $priceType = (string) ($row['price_type'] ?? 'free');
        $price = (float) ($row['price'] ?? 0);
        $priceLabel = $priceType === 'paid'
            ? 'Rp ' . number_format($price, 0, ',', '.')
            : 'Gratis';

        $poster = trim((string) ($row['poster'] ?? ''));
        $description = (string) ($row['description'] ?? '');
        $categoryIcon = strtolower((string) ($row['category_icon'] ?? ''));
        $categoryIcon = preg_replace('/[^a-z0-9-]/', '', $categoryIcon) ?: 'shapes';

        return [
            'id' => (int) ($row['id'] ?? 0),
            'slug' => (string) ($row['slug'] ?? ''),
            'detail_url' => url('/event/' . rawurlencode((string) ($row['slug'] ?? ''))),
            'title' => (string) ($row['title'] ?? ''),
            'excerpt' => $this->excerpt($description),
            'poster_url' => $poster !== '' ? url(ltrim($poster, '/')) : null,
            'category' => [
                'id' => (int) ($row['category_id'] ?? 0),
                'name' => (string) ($row['category_name'] ?? ''),
                'slug' => (string) ($row['category_slug'] ?? ''),
                'icon' => $categoryIcon,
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
            'location_name' => (string) ($row['location_name'] ?? ''),
            'address' => (string) ($row['address'] ?? ''),
            'latitude' => $latitude,
            'longitude' => $longitude,
            'start_at' => $startAt,
            'end_at' => $endAt,
            'date_label' => tanggal_indonesia($startAt, false),
            'time_label' => $this->timeRangeLabel($startAt, $endAt),
            'start_label' => tanggal_indonesia($startAt, true),
            'end_label' => tanggal_indonesia($endAt, true),
            'price_type' => $priceType,
            'price' => $price,
            'price_label' => $priceLabel,
            'quota' => $quota,
            'participants_count' => $participants,
            'quota_summary' => $quotaSummary,
            'registration_deadline' => $row['registration_deadline'] ?? null,
            'registration_deadline_label' => !empty($row['registration_deadline'])
                ? tanggal_indonesia((string) $row['registration_deadline'], true)
                : null,
            'registration_status' => $registrationStatus,
            'registration_badge' => $registrationBadge,
            'is_ongoing' => $isOngoing,
            'status_badge' => $statusBadge,
            'event_status' => $eventStatus,
            'lifecycle_status' => $lifecycle['status'],
            'lifecycle_badge' => [
                'label' => $lifecycle['label'],
                'variant' => $lifecycle['variant'],
                'icon' => $lifecycle['icon'],
                'class' => $lifecycle['class'],
            ],
            'start_ts' => $startTs !== null ? $startTs * 1000 : 0,
            'end_ts' => $endTs !== null ? $endTs * 1000 : 0,
            'start_iso' => $start?->format('Y-m-d\TH:i:s\Z'),
            'end_iso' => $end?->format('Y-m-d\TH:i:s\Z'),
            'organizer_name' => (string) ($row['organizer_name'] ?? 'Penyelenggara'),
            'organizer_verified' => (string) ($row['organizer_verification_status'] ?? '') === 'approved',
            'organizer_profile_id' => isset($row['organizer_profile_id']) ? (int) $row['organizer_profile_id'] : 0,
            'maps_url' => $this->mapsDirectionsUrl($latitude, $longitude),
            'maps_search_url' => $this->mapsSearchUrl($row, $latitude, $longitude),
            'save_url' => url('/event/' . rawurlencode((string) ($row['slug'] ?? '')) . '/simpan'),
            'is_saved' => $isSaved,
        ];
    }

    /**
     * Badge status siklus event yang mengikuti data backend.
     *
     * @return array{status: string, label: string, variant: string, icon: string, class: string}
     */
    private function lifecycleMeta(string $eventStatus, int $nowTs, ?int $startTs, ?int $endTs): array
    {
        $nonPublic = EventManagementService::eventStatusMeta();

        if (in_array($eventStatus, ['draft', 'pending', 'rejected'], true)) {
            $meta = $nonPublic[$eventStatus] ?? ['label' => 'Event', 'variant' => 'neutral', 'icon' => 'calendar'];

            return [
                'status' => $eventStatus,
                'label' => (string) $meta['label'],
                'variant' => (string) $meta['variant'],
                'icon' => (string) $meta['icon'],
                'class' => '',
            ];
        }

        if ($eventStatus === 'cancelled') {
            return ['status' => 'cancelled', 'label' => 'Dibatalkan', 'variant' => 'danger', 'icon' => 'ban', 'class' => ''];
        }

        if ($eventStatus === 'completed' || ($endTs !== null && $endTs < $nowTs)) {
            return ['status' => 'ended', 'label' => 'Selesai', 'variant' => 'neutral', 'icon' => 'flag', 'class' => ''];
        }

        if ($startTs !== null && $endTs !== null && $startTs <= $nowTs && $endTs >= $nowTs) {
            return ['status' => 'live', 'label' => 'Sedang Berlangsung', 'variant' => 'primary', 'icon' => 'radio', 'class' => 'badge-live'];
        }

        if ($startTs !== null && $startTs > $nowTs && ($startTs - $nowTs) <= self::STARTING_SOON_WINDOW) {
            return ['status' => 'soon', 'label' => 'Segera Dimulai', 'variant' => 'warning', 'icon' => 'timer', 'class' => ''];
        }

        return ['status' => 'upcoming', 'label' => 'Akan Datang', 'variant' => 'info', 'icon' => 'calendar-clock', 'class' => ''];
    }

    /**
     * Event mendatang yang disimpan pengguna.
     *
     * @return array<int, array<string, mixed>>
     */
    public function savedForUser(int $userId, int $limit = 100): array
    {
        $rows = Event::searchSavedByUser($userId, $limit);

        return array_map(fn (array $row): array => $this->present($row, true), $rows);
    }

    /**
     * Tautan Petunjuk Arah Google Maps ke titik koordinat event.
     */
    private function mapsDirectionsUrl(float $latitude, float $longitude): string
    {
        return 'https://www.google.com/maps/dir/?api=1&destination='
            . rawurlencode(number_format($latitude, 7, '.', '') . ',' . number_format($longitude, 7, '.', ''));
    }

    /**
     * Tautan pencarian tempat di Google Maps.
     *
     * Google Maps mencari nama tempat, alamat, kelurahan, dan kecamatan.
     * Koordinat hanya dipakai bila nama tempat dan alamat tidak tersedia.
     *
     * @param array<string, mixed> $row
     */
    private function mapsSearchUrl(array $row, float $latitude, float $longitude): string
    {
        $locationName = trim((string) ($row['location_name'] ?? ''));
        $address = trim((string) ($row['address'] ?? ''));
        $villageName = trim((string) ($row['village_name'] ?? ''));
        $districtName = trim((string) ($row['district_name'] ?? ''));

        if ($locationName === '' && $address === '') {
            $query = number_format($latitude, 7, '.', '') . ',' . number_format($longitude, 7, '.', '');
        } else {
            $parts = [];

            if ($locationName !== '') {
                $parts[] = $locationName;
            }

            if ($address !== '') {
                $parts[] = $address;
            }

            if ($villageName !== '') {
                $parts[] = 'Kelurahan ' . $villageName;
            }

            if ($districtName !== '') {
                $parts[] = 'Kecamatan ' . $districtName;
            }

            $parts[] = 'Kota Cilegon';
            $query = implode(', ', $parts);
        }

        return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($query);
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, string>
     */
    private function slugs(array $rows): array
    {
        $slugs = [];

        foreach ($rows as $row) {
            $slug = (string) ($row['slug'] ?? '');

            if ($slug !== '') {
                $slugs[] = $slug;
            }
        }

        return $slugs;
    }

    private function excerpt(string $description): string
    {
        $text = preg_replace('/\s+/u', ' ', trim($description)) ?? trim($description);

        if ($text === '') {
            return '';
        }

        return mb_strimwidth($text, 0, 170, '…', 'UTF-8');
    }

    private function parseUtc(string $value): ?DateTimeImmutable
    {
        if ($value === '') {
            return null;
        }

        try {
            return new DateTimeImmutable($value, new DateTimeZone('UTC'));
        } catch (Throwable) {
            return null;
        }
    }

    private function timeRangeLabel(string $startAt, string $endAt): string
    {
        $start = $this->parseUtc($startAt);
        $end = $this->parseUtc($endAt);

        if ($start === null || $end === null) {
            return '-';
        }

        $timezone = new DateTimeZone((string) config('app.display_timezone', 'Asia/Jakarta'));
        $startLocal = $start->setTimezone($timezone);
        $endLocal = $end->setTimezone($timezone);

        if ($startLocal->format('Y-m-d') === $endLocal->format('Y-m-d')) {
            return $startLocal->format('H.i') . '–' . $endLocal->format('H.i') . ' WIB';
        }

        return $startLocal->format('H.i') . ' WIB – ' . tanggal_indonesia($endAt, true);
    }
}
