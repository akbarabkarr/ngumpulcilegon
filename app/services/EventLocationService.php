<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Validasi input lokasi event di lapisan server.
 *
 * Seluruh alur pembuatan/pembaruan event wajib memanggil layanan ini
 * sebelum menyimpan latitude, longitude, district_id, dan village_id ke database.
 */
final class EventLocationService
{
    private CilegonGeoService $geo;

    public function __construct(?CilegonGeoService $geo = null)
    {
        $this->geo = $geo ?? new CilegonGeoService();
    }

    /**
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
    public function validate(mixed $latitudeInput, mixed $longitudeInput, mixed $districtIdInput, mixed $villageIdInput): array
    {
        $errors = [];

        if (!is_numeric($latitudeInput)) {
            $errors['latitude'] = 'Latitude wajib berupa angka.';
        }

        if (!is_numeric($longitudeInput)) {
            $errors['longitude'] = 'Longitude wajib berupa angka.';
        }

        $districtId = null;

        if (is_int($districtIdInput) || (is_string($districtIdInput) && ctype_digit($districtIdInput))) {
            $districtId = (int) $districtIdInput;
        } else {
            $errors['district_id'] = 'Kecamatan wajib dipilih.';
        }

        $villageId = null;
        $villageRequired = $this->geo->hasVillageData();

        if (is_int($villageIdInput) || (is_string($villageIdInput) && ctype_digit($villageIdInput))) {
            $villageId = (int) $villageIdInput;
        } elseif ($villageRequired || trim((string) $villageIdInput) !== '') {
            $errors['village_id'] = 'Kelurahan wajib dipilih.';
        }

        if ($errors !== []) {
            return [
                'valid' => false,
                'errors' => $errors,
                'district' => null,
                'village' => null,
                'detected' => null,
            ];
        }

        return $this->geo->validateEventLocation(
            (float) $latitudeInput,
            (float) $longitudeInput,
            (int) $districtId,
            (int) ($villageId ?? 0),
        );
    }
}
