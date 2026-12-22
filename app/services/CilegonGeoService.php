<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\District;
use App\Models\Village;
use RuntimeException;

/**
 * Batas wilayah administratif Kota Cilegon dari GeoJSON lokal.
 *
 * Sumber data:
 * - Kecamatan: GADM 4.1 level 3, public/geojson/cilegon-kecamatan.geojson.
 * - Kelurahan: GADM 4.1 level 4, public/geojson/cilegon-kelurahan.geojson.
 *
 * Dipakai untuk validasi lokasi event di server dan metadata wilayah.
 */
final class CilegonGeoService
{
    /** @var array<string, array<string, mixed>> */
    private static array $collectionCache = [];

    /** @var array<string, array<string, mixed>> */
    private static array $villageCollectionCache = [];

    private string $path;

    private string $villagePath;

    public function __construct(?string $path = null, ?string $villagePath = null)
    {
        $this->path = $path ?? BASE_PATH . '/public/geojson/cilegon-kecamatan.geojson';
        $this->villagePath = $villagePath ?? BASE_PATH . '/public/geojson/cilegon-kelurahan.geojson';
    }

    /**
     * @return array<string, mixed>
     */
    public function collection(): array
    {
        if (isset(self::$collectionCache[$this->path])) {
            return self::$collectionCache[$this->path];
        }

        if (!is_file($this->path) || !is_readable($this->path)) {
            throw new RuntimeException('GeoJSON batas wilayah Kota Cilegon tidak ditemukan.');
        }

        $raw = file_get_contents($this->path);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;

        if (!is_array($decoded) || ($decoded['type'] ?? null) !== 'FeatureCollection' || !is_array($decoded['features'] ?? null)) {
            throw new RuntimeException('GeoJSON batas wilayah Kota Cilegon tidak valid.');
        }

        if (count($decoded['features']) !== 8) {
            throw new RuntimeException('GeoJSON harus memuat delapan kecamatan Kota Cilegon.');
        }

        self::$collectionCache[$this->path] = $decoded;

        return self::$collectionCache[$this->path];
    }

    /**
     * Ketersediaan batas kelurahan. Bila GeoJSON belum tersedia, sistem
     * memakai fallback kosong dan validasi jatuh ke tingkat kecamatan.
     */
    public function hasVillageData(): bool
    {
        return $this->villageCollection()['features'] !== [];
    }

    /**
     * @return array<string, mixed>
     */
    public function villageCollection(): array
    {
        if (isset(self::$villageCollectionCache[$this->villagePath])) {
            return self::$villageCollectionCache[$this->villagePath];
        }

        $empty = [
            'type' => 'FeatureCollection',
            'features' => [],
        ];

        if (!is_file($this->villagePath) || !is_readable($this->villagePath)) {
            self::$villageCollectionCache[$this->villagePath] = $empty;

            return self::$villageCollectionCache[$this->villagePath];
        }

        $raw = file_get_contents($this->villagePath);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;

        if (!is_array($decoded) || ($decoded['type'] ?? null) !== 'FeatureCollection' || !is_array($decoded['features'] ?? null)) {
            throw new RuntimeException('GeoJSON batas kelurahan Kota Cilegon tidak valid.');
        }

        if ($decoded['features'] === []) {
            self::$villageCollectionCache[$this->villagePath] = $empty;

            return self::$villageCollectionCache[$this->villagePath];
        }

        $districtSlugs = [];

        foreach ($this->districts() as $district) {
            if ($district['slug'] !== '') {
                $districtSlugs[$district['slug']] = true;
            }
        }

        $coveredDistricts = [];
        $seenSlugs = [];

        foreach ($decoded['features'] as $feature) {
            $properties = is_array($feature['properties'] ?? null) ? $feature['properties'] : [];
            $name = (string) ($properties['name'] ?? '');
            $slug = (string) ($properties['slug'] ?? '');
            $districtSlug = (string) ($properties['district_slug'] ?? '');
            $geometry = is_array($feature['geometry'] ?? null) ? $feature['geometry'] : [];

            if ($name === '' || $slug === '' || $districtSlug === '' || $geometry === []) {
                throw new RuntimeException('Setiap fitur kelurahan harus memiliki name, slug, district_slug, dan geometry.');
            }

            if (!isset($districtSlugs[$districtSlug])) {
                throw new RuntimeException('GeoJSON kelurahan memuat kecamatan yang tidak dikenal: ' . $districtSlug . '.');
            }

            if (isset($seenSlugs[$slug])) {
                throw new RuntimeException('Slug kelurahan duplikat di GeoJSON: ' . $slug . '.');
            }

            $seenSlugs[$slug] = true;
            $coveredDistricts[$districtSlug] = true;
        }

        if (count($coveredDistricts) !== count($districtSlugs)) {
            throw new RuntimeException('GeoJSON kelurahan harus mencakup delapan kecamatan Kota Cilegon.');
        }

        self::$villageCollectionCache[$this->villagePath] = $decoded;

        return self::$villageCollectionCache[$this->villagePath];
    }

    /**
     * @return array<int, array{name: string, slug: string, gid: string, bounds: array{south: float, west: float, north: float, east: float}}>
     */
    public function districts(): array
    {
        $districts = [];

        foreach ($this->collection()['features'] as $feature) {
            $properties = is_array($feature['properties'] ?? null) ? $feature['properties'] : [];
            $geometry = is_array($feature['geometry'] ?? null) ? $feature['geometry'] : [];
            $bounds = $this->geometryBounds($geometry);

            if ($bounds === null) {
                continue;
            }

            $districts[] = [
                'name' => (string) ($properties['name'] ?? ''),
                'slug' => (string) ($properties['slug'] ?? ''),
                'gid' => (string) ($properties['gid'] ?? ''),
                'bounds' => $bounds,
            ];
        }

        return $districts;
    }

    /**
     * @return array<int, array{name: string, slug: string, gid: string, district: string, district_slug: string, bounds: array{south: float, west: float, north: float, east: float}}>
     */
    public function villages(): array
    {
        $villages = [];

        foreach ($this->villageCollection()['features'] as $feature) {
            $properties = is_array($feature['properties'] ?? null) ? $feature['properties'] : [];
            $geometry = is_array($feature['geometry'] ?? null) ? $feature['geometry'] : [];
            $bounds = $this->geometryBounds($geometry);

            if ($bounds === null) {
                continue;
            }

            $villages[] = [
                'name' => (string) ($properties['name'] ?? ''),
                'slug' => (string) ($properties['slug'] ?? ''),
                'gid' => (string) ($properties['gid'] ?? ''),
                'district' => (string) ($properties['district'] ?? ''),
                'district_slug' => (string) ($properties['district_slug'] ?? ''),
                'bounds' => $bounds,
            ];
        }

        return $villages;
    }

    /**
     * Batas keseluruhan wilayah dalam format [[south, west], [north, east]].
     *
     * @return array{0: array{0: float, 1: float}, 1: array{0: float, 1: float}}
     */
    public function leafletBounds(): array
    {
        $collectionBounds = $this->collectionBounds();

        return [
            [$collectionBounds['south'], $collectionBounds['west']],
            [$collectionBounds['north'], $collectionBounds['east']],
        ];
    }

    /**
     * Kecamatan yang memuat titik koordinat (latitude, longitude).
     *
     * @return array{name: string, slug: string, gid: string}|null
     */
    public function districtForPoint(float $latitude, float $longitude): ?array
    {
        if (!$this->isValidCoordinate($latitude, $longitude)) {
            return null;
        }

        foreach ($this->collection()['features'] as $feature) {
            $properties = is_array($feature['properties'] ?? null) ? $feature['properties'] : [];
            $geometry = is_array($feature['geometry'] ?? null) ? $feature['geometry'] : [];

            if ($this->containsPoint($geometry, $latitude, $longitude)) {
                return [
                    'name' => (string) ($properties['name'] ?? ''),
                    'slug' => (string) ($properties['slug'] ?? ''),
                    'gid' => (string) ($properties['gid'] ?? ''),
                ];
            }
        }

        return null;
    }

    /**
     * Kelurahan yang memuat titik koordinat (latitude, longitude).
     *
     * @return array{name: string, slug: string, gid: string, district_name: string, district_slug: string}|null
     */
    public function villageForPoint(float $latitude, float $longitude): ?array
    {
        if (!$this->isValidCoordinate($latitude, $longitude)) {
            return null;
        }

        foreach ($this->villageCollection()['features'] as $feature) {
            $properties = is_array($feature['properties'] ?? null) ? $feature['properties'] : [];
            $geometry = is_array($feature['geometry'] ?? null) ? $feature['geometry'] : [];

            if ($this->containsPoint($geometry, $latitude, $longitude)) {
                return [
                    'name' => (string) ($properties['name'] ?? ''),
                    'slug' => (string) ($properties['slug'] ?? ''),
                    'gid' => (string) ($properties['gid'] ?? ''),
                    'district_name' => (string) ($properties['district'] ?? ''),
                    'district_slug' => (string) ($properties['district_slug'] ?? ''),
                ];
            }
        }

        return null;
    }

    /**
     * Deteksi gabungan kecamatan dan kelurahan dari titik koordinat.
     *
     * @return array{
     *     district: array{name: string, slug: string},
     *     village: array{name: string, slug: string}
     * }|null
     */
    public function locationForPoint(float $latitude, float $longitude): ?array
    {
        $village = $this->villageForPoint($latitude, $longitude);

        if ($village === null) {
            return null;
        }

        return [
            'district' => [
                'name' => $village['district_name'],
                'slug' => $village['district_slug'],
            ],
            'village' => [
                'name' => $village['name'],
                'slug' => $village['slug'],
            ],
        ];
    }

    public function contains(float $latitude, float $longitude): bool
    {
        return $this->villageForPoint($latitude, $longitude) !== null
            || $this->districtForPoint($latitude, $longitude) !== null;
    }

    /**
     * Validasi lokasi event terhadap batas kota, kecamatan, dan kelurahan.
     *
     * @return array{
     *     valid: bool,
     *     errors: array<string, string>,
     *     district: array{id: int, name: string, slug: string}|null,
     *     village: array{id: int, name: string, slug: string, district_id: int}|null,
     *     detected: array{
     *         district: array{name: string, slug: string},
     *         village: array{name: string, slug: string}
     *     }|null
     * }
     */
    public function validateEventLocation(float $latitude, float $longitude, int $districtId, int $villageId): array
    {
        $errors = [];

        if (!is_finite($latitude) || $latitude < -90.0 || $latitude > 90.0) {
            $errors['latitude'] = 'Latitude harus berada pada rentang -90 sampai 90.';
        }

        if (!is_finite($longitude) || $longitude < -180.0 || $longitude > 180.0) {
            $errors['longitude'] = 'Longitude harus berada pada rentang -180 sampai 180.';
        }

        $districtRow = $districtId > 0 ? District::find($districtId) : null;
        $villageRow = $villageId > 0 ? Village::find($villageId) : null;
        $villageDataAvailable = $this->hasVillageData();

        if ($districtRow === null) {
            $errors['district_id'] = 'Kecamatan yang dipilih tidak ditemukan.';
        }

        if ($villageDataAvailable && $villageRow === null) {
            $errors['village_id'] = 'Kelurahan yang dipilih tidak ditemukan.';
        }

        $selectedDistrict = $districtRow !== null ? [
            'id' => (int) $districtRow['id'],
            'name' => (string) $districtRow['name'],
            'slug' => (string) $districtRow['slug'],
        ] : null;

        $selectedVillage = $villageRow !== null ? [
            'id' => (int) $villageRow['id'],
            'name' => (string) $villageRow['name'],
            'slug' => (string) $villageRow['slug'],
            'district_id' => (int) $villageRow['district_id'],
        ] : null;

        if ($selectedDistrict !== null && $selectedVillage !== null && $selectedVillage['district_id'] !== $selectedDistrict['id']) {
            $errors['village_id'] = 'Kelurahan yang dipilih tidak berada di kecamatan yang dipilih.';
        }

        if ($errors !== []) {
            return [
                'valid' => false,
                'errors' => $errors,
                'district' => $selectedDistrict,
                'village' => $selectedVillage,
                'detected' => null,
            ];
        }

        /** @var array{id: int, name: string, slug: string} $selectedDistrict */
        $selectedVillage = $selectedVillage !== null
            ? [
                'id' => $selectedVillage['id'],
                'name' => $selectedVillage['name'],
                'slug' => $selectedVillage['slug'],
                'district_id' => $selectedVillage['district_id'],
            ]
            : null;

        if (!$villageDataAvailable) {
            $detectedDistrict = $this->districtForPoint($latitude, $longitude);

            if ($detectedDistrict === null) {
                return [
                    'valid' => false,
                    'errors' => ['location' => 'Lokasi event harus berada di dalam wilayah Kota Cilegon.'],
                    'district' => $selectedDistrict,
                    'village' => $selectedVillage,
                    'detected' => null,
                ];
            }

            if ($detectedDistrict['slug'] !== $selectedDistrict['slug']) {
                return [
                    'valid' => false,
                    'errors' => [
                        'district_id' => 'Titik lokasi berada di Kecamatan ' . $detectedDistrict['name']
                            . ', tidak sesuai dengan kecamatan yang dipilih (' . $selectedDistrict['name'] . ').',
                    ],
                    'district' => $selectedDistrict,
                    'village' => $selectedVillage,
                    'detected' => [
                        'district' => [
                            'name' => $detectedDistrict['name'],
                            'slug' => $detectedDistrict['slug'],
                        ],
                        'village' => null,
                    ],
                ];
            }

            return [
                'valid' => true,
                'errors' => [],
                'district' => $selectedDistrict,
                'village' => $selectedVillage,
                'detected' => [
                    'district' => [
                        'name' => $detectedDistrict['name'],
                        'slug' => $detectedDistrict['slug'],
                    ],
                    'village' => null,
                ],
            ];
        }

        if ($selectedVillage === null) {
            return [
                'valid' => false,
                'errors' => ['village_id' => 'Kelurahan wajib dipilih.'],
                'district' => $selectedDistrict,
                'village' => null,
                'detected' => null,
            ];
        }

        $detectedVillage = $this->villageForPoint($latitude, $longitude);

        if ($detectedVillage === null) {
            $insideDistrict = $this->districtForPoint($latitude, $longitude) !== null;

            return [
                'valid' => false,
                'errors' => [
                    'location' => $insideDistrict
                        ? 'Lokasi event tidak berada di dalam batas kelurahan yang tersedia.'
                        : 'Lokasi event harus berada di dalam wilayah Kota Cilegon.',
                ],
                'district' => $selectedDistrict,
                'village' => $selectedVillage,
                'detected' => null,
            ];
        }

        $detected = [
            'district' => [
                'name' => $detectedVillage['district_name'],
                'slug' => $detectedVillage['district_slug'],
            ],
            'village' => [
                'name' => $detectedVillage['name'],
                'slug' => $detectedVillage['slug'],
            ],
        ];

        if ($detectedVillage['district_slug'] !== $selectedDistrict['slug']) {
            return [
                'valid' => false,
                'errors' => [
                    'district_id' => 'Titik lokasi berada di Kecamatan ' . $detectedVillage['district_name']
                        . ', tidak sesuai dengan kecamatan yang dipilih (' . $selectedDistrict['name'] . ').',
                ],
                'district' => $selectedDistrict,
                'village' => $selectedVillage,
                'detected' => $detected,
            ];
        }

        if ($detectedVillage['slug'] !== $selectedVillage['slug']) {
            return [
                'valid' => false,
                'errors' => [
                    'village_id' => 'Titik lokasi berada di Kelurahan ' . $detectedVillage['name']
                        . ', Kecamatan ' . $detectedVillage['district_name']
                        . ', tidak sesuai dengan kelurahan yang dipilih (' . $selectedVillage['name'] . ').',
                ],
                'district' => $selectedDistrict,
                'village' => $selectedVillage,
                'detected' => $detected,
            ];
        }

        return [
            'valid' => true,
            'errors' => [],
            'district' => $selectedDistrict,
            'village' => $selectedVillage,
            'detected' => $detected,
        ];
    }

    private function isValidCoordinate(float $latitude, float $longitude): bool
    {
        return is_finite($latitude)
            && is_finite($longitude)
            && $latitude >= -90.0
            && $latitude <= 90.0
            && $longitude >= -180.0
            && $longitude <= 180.0;
    }

    /**
     * @param array<string, mixed> $geometry
     */
    private function containsPoint(array $geometry, float $latitude, float $longitude): bool
    {
        $type = (string) ($geometry['type'] ?? '');
        $coordinates = $geometry['coordinates'] ?? null;

        if (!is_array($coordinates)) {
            return false;
        }

        if ($type === 'Polygon') {
            return $this->pointInPolygon($latitude, $longitude, $coordinates);
        }

        if ($type === 'MultiPolygon') {
            foreach ($coordinates as $polygon) {
                if (is_array($polygon) && $this->pointInPolygon($latitude, $longitude, $polygon)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param array<int, mixed> $polygon Daftar ring; ring pertama adalah batas luar, sisanya lubang.
     */
    private function pointInPolygon(float $latitude, float $longitude, array $polygon): bool
    {
        if ($polygon === [] || !is_array($polygon[0] ?? null)) {
            return false;
        }

        $outer = $polygon[0];

        if (!is_array($outer) || !$this->pointInRing($latitude, $longitude, $outer)) {
            return false;
        }

        foreach (array_slice($polygon, 1) as $hole) {
            if (is_array($hole) && $this->pointInRing($latitude, $longitude, $hole)) {
                if (!$this->pointOnRing($latitude, $longitude, $hole)) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * @param array<int, mixed> $ring
     */
    private function pointInRing(float $latitude, float $longitude, array $ring): bool
    {
        $count = count($ring);

        if ($count < 3) {
            return false;
        }

        if ($this->pointOnRing($latitude, $longitude, $ring)) {
            return true;
        }

        $inside = false;

        for ($i = 0, $j = $count - 1; $i < $count; $j = $i++) {
            $xi = (float) ($ring[$i][0] ?? 0.0);
            $yi = (float) ($ring[$i][1] ?? 0.0);
            $xj = (float) ($ring[$j][0] ?? 0.0);
            $yj = (float) ($ring[$j][1] ?? 0.0);

            $intersects = (($yi > $latitude) !== ($yj > $latitude))
                && ($longitude < ($xj - $xi) * ($latitude - $yi) / ($yj - $yi) + $xi);

            if ($intersects) {
                $inside = !$inside;
            }
        }

        return $inside;
    }

    /**
     * Titik tepat di atas garis batas dianggap berada di dalam wilayah.
     *
     * @param array<int, mixed> $ring
     */
    private function pointOnRing(float $latitude, float $longitude, array $ring): bool
    {
        $count = count($ring);

        for ($i = 0, $j = $count - 1; $i < $count; $j = $i++) {
            $x1 = (float) ($ring[$j][0] ?? 0.0);
            $y1 = (float) ($ring[$j][1] ?? 0.0);
            $x2 = (float) ($ring[$i][0] ?? 0.0);
            $y2 = (float) ($ring[$i][1] ?? 0.0);

            $cross = ($longitude - $x1) * ($y2 - $y1) - ($latitude - $y1) * ($x2 - $x1);

            if (abs($cross) > 1.0E-12) {
                continue;
            }

            if (
                $longitude >= min($x1, $x2) - 1.0E-12
                && $longitude <= max($x1, $x2) + 1.0E-12
                && $latitude >= min($y1, $y2) - 1.0E-12
                && $latitude <= max($y1, $y2) + 1.0E-12
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, mixed> $geometry
     * @return array{south: float, west: float, north: float, east: float}|null
     */
    private function geometryBounds(array $geometry): ?array
    {
        $bounds = $this->collectBounds($geometry['coordinates'] ?? null);

        return $bounds === null ? null : [
            'south' => $bounds[1],
            'west' => $bounds[0],
            'north' => $bounds[3],
            'east' => $bounds[2],
        ];
    }

    /**
     * @return array{south: float, west: float, north: float, east: float}
     */
    private function collectionBounds(): array
    {
        $south = 90.0;
        $west = 180.0;
        $north = -90.0;
        $east = -180.0;

        foreach ($this->collection()['features'] as $feature) {
            $geometry = is_array($feature['geometry'] ?? null) ? $feature['geometry'] : [];
            $bounds = $this->collectBounds($geometry['coordinates'] ?? null);

            if ($bounds === null) {
                continue;
            }

            $west = min($west, $bounds[0]);
            $south = min($south, $bounds[1]);
            $east = max($east, $bounds[2]);
            $north = max($north, $bounds[3]);
        }

        return [
            'south' => $south,
            'west' => $west,
            'north' => $north,
            'east' => $east,
        ];
    }

    /**
     * @return array{0: float, 1: float, 2: float, 3: float}|null [west, south, east, north]
     */
    private function collectBounds(mixed $coordinates): ?array
    {
        if (!is_array($coordinates)) {
            return null;
        }

        if (isset($coordinates[0], $coordinates[1]) && is_numeric($coordinates[0]) && is_numeric($coordinates[1])) {
            $longitude = (float) $coordinates[0];
            $latitude = (float) $coordinates[1];

            return [$longitude, $latitude, $longitude, $latitude];
        }

        $bounds = null;

        foreach ($coordinates as $child) {
            $childBounds = $this->collectBounds($child);

            if ($childBounds === null) {
                continue;
            }

            if ($bounds === null) {
                $bounds = $childBounds;
                continue;
            }

            $bounds = [
                min($bounds[0], $childBounds[0]),
                min($bounds[1], $childBounds[1]),
                max($bounds[2], $childBounds[2]),
                max($bounds[3], $childBounds[3]),
            ];
        }

        return $bounds;
    }
}
