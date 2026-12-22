<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Models\District;
use App\Models\Place;
use App\Models\Village;
use App\Services\EventLocationService;
use Throwable;

/**
 * Manajemen tempat terdaftar oleh admin.
 */
final class AdminPlaceController extends AdminController
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('status', ''));

        if (!in_array($status, ['active', 'inactive'], true)) {
            $status = '';
        }

        return $this->adminPage('admin.places', 'places', [
            'title' => 'Manajemen Tempat',
            'places' => Place::listWithDistrict($search, $status, 300),
            'search' => $search,
            'statusFilter' => $status,
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->renderForm(null);
    }

    public function store(Request $request): Response
    {
        $data = $this->validated($request);

        if (isset($data['errors'])) {
            $this->setErrors($data['errors']);
            $this->setOld($this->oldInput($request));
            $this->toast('error', (string) $data['message']);

            return redirect('/admin/tempat/buat', 302);
        }

        try {
            $placeId = Place::create([
                'name' => $data['name'],
                'address' => $data['address'],
                'district_id' => $data['district_id'],
                'village_id' => $data['village_id'],
                'latitude' => $data['latitude'],
                'longitude' => $data['longitude'],
                'status' => $data['status'],
            ]);
        } catch (Throwable) {
            $this->setErrors(['general' => 'Tempat gagal disimpan. Coba lagi.']);
            $this->setOld($this->oldInput($request));
            $this->toast('error', 'Tempat gagal disimpan.');

            return redirect('/admin/tempat/buat', 302);
        }

        $this->audit(
            $request,
            'place.create',
            'place',
            $placeId,
            'Menambah tempat "' . $data['name'] . '" di kecamatan #' . $data['district_id'] . ' (' . $data['latitude'] . ', ' . $data['longitude'] . ').',
        );
        $this->toast('success', 'Tempat "' . $data['name'] . '" berhasil ditambahkan.');

        return redirect('/admin/tempat', 302);
    }

    public function edit(Request $request, string $id): Response
    {
        $place = $this->findPlace($id);

        if ($place === null) {
            $this->toast('error', 'Tempat tidak ditemukan.');

            return redirect('/admin/tempat', 302);
        }

        return $this->renderForm($place);
    }

    public function update(Request $request, string $id): Response
    {
        $placeId = $this->idFromParam($id);
        $place = $placeId > 0 ? Place::find($placeId) : null;

        if ($place === null) {
            $this->toast('error', 'Tempat tidak ditemukan.');

            return redirect('/admin/tempat', 302);
        }

        $data = $this->validated($request);

        if (isset($data['errors'])) {
            $this->setErrors($data['errors']);
            $this->setOld($this->oldInput($request));
            $this->toast('error', (string) $data['message']);

            return redirect('/admin/tempat/' . $placeId . '/edit', 302);
        }

        try {
            Place::update($placeId, [
                'name' => $data['name'],
                'address' => $data['address'],
                'district_id' => $data['district_id'],
                'village_id' => $data['village_id'],
                'latitude' => $data['latitude'],
                'longitude' => $data['longitude'],
                'status' => $data['status'],
            ]);
        } catch (Throwable) {
            $this->setErrors(['general' => 'Perubahan tempat gagal disimpan. Coba lagi.']);
            $this->setOld($this->oldInput($request));
            $this->toast('error', 'Perubahan tempat gagal disimpan.');

            return redirect('/admin/tempat/' . $placeId . '/edit', 302);
        }

        $this->audit(
            $request,
            'place.update',
            'place',
            $placeId,
            'Memperbarui tempat "' . (string) $place['name'] . '" menjadi "' . $data['name'] . '" (status ' . $data['status'] . ').',
        );
        $this->toast('success', 'Tempat berhasil diperbarui.');

        return redirect('/admin/tempat', 302);
    }

    public function destroy(Request $request, string $id): Response
    {
        $placeId = $this->idFromParam($id);
        $place = $placeId > 0 ? Place::find($placeId) : null;

        if ($place === null) {
            $this->toast('error', 'Tempat tidak ditemukan.');

            return redirect('/admin/tempat', 302);
        }

        try {
            Place::delete($placeId);
        } catch (Throwable) {
            $this->toast('error', 'Tempat tidak dapat dihapus karena masih dipakai data lain.');

            return redirect('/admin/tempat', 302);
        }

        $this->audit($request, 'place.delete', 'place', $placeId, 'Menghapus tempat "' . (string) $place['name'] . '".');
        $this->toast('success', 'Tempat berhasil dihapus.');

        return redirect('/admin/tempat', 302);
    }

    /**
     * @param array<string, mixed>|null $place
     */
    private function renderForm(?array $place): Response
    {
        $old = flash('_old', []);
        $errors = flash('errors', []);
        $old = is_array($old) ? $old : [];
        $errors = is_array($errors) ? $errors : [];

        $values = [
            'name' => (string) ($old['name'] ?? ($place['name'] ?? '')),
            'address' => (string) ($old['address'] ?? ($place['address'] ?? '')),
            'district_id' => (string) ($old['district_id'] ?? ($place['district_id'] ?? '')),
            'village_id' => (string) ($old['village_id'] ?? ($place['village_id'] ?? '')),
            'latitude' => (string) ($old['latitude'] ?? ($place['latitude'] ?? '')),
            'longitude' => (string) ($old['longitude'] ?? ($place['longitude'] ?? '')),
            'status' => (string) ($old['status'] ?? ($place['status'] ?? 'active')),
        ];

        return $this->adminPage('admin.place-form', 'places', [
            'title' => $place === null ? 'Tambah Tempat' : 'Edit Tempat',
            'place' => $place,
            'values' => $values,
            'errors' => $errors,
            'districts' => District::all('name ASC'),
            'villages' => Village::allWithDistrict(),
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findPlace(string $id): ?array
    {
        $placeId = $this->idFromParam($id);

        return $placeId > 0 ? Place::findWithDistrict($placeId) : null;
    }

    /**
     * @return array<string, string>
     */
    private function oldInput(Request $request): array
    {
        return [
            'name' => (string) $request->input('name', ''),
            'address' => (string) $request->input('address', ''),
            'district_id' => (string) $request->input('district_id', ''),
            'village_id' => (string) $request->input('village_id', ''),
            'latitude' => (string) $request->input('latitude', ''),
            'longitude' => (string) $request->input('longitude', ''),
            'status' => (string) $request->input('status', 'active'),
        ];
    }

    /**
     * @return array{name?: string, address?: string, district_id?: int, village_id?: ?int, latitude?: string, longitude?: string, status?: string, errors?: array<string, string>, message?: string}
     */
    private function validated(Request $request): array
    {
        $name = trim(preg_replace('/\s+/', ' ', (string) $request->input('name', '')) ?? '');
        $address = trim(preg_replace('/\s+/', ' ', (string) $request->input('address', '')) ?? '');
        $districtRaw = trim((string) $request->input('district_id', ''));
        $villageRaw = trim((string) $request->input('village_id', ''));
        $latitudeRaw = trim((string) $request->input('latitude', ''));
        $longitudeRaw = trim((string) $request->input('longitude', ''));
        $status = trim((string) $request->input('status', 'active'));
        $errors = [];

        if ($name === '') {
            $errors['name'] = 'Nama tempat wajib diisi.';
        } elseif (mb_strlen($name) < 3 || mb_strlen($name) > 150) {
            $errors['name'] = 'Nama tempat harus 3 sampai 150 karakter.';
        }

        if ($address === '') {
            $errors['address'] = 'Alamat tempat wajib diisi.';
        } elseif (mb_strlen($address) < 5 || mb_strlen($address) > 255) {
            $errors['address'] = 'Alamat tempat harus 5 sampai 255 karakter.';
        }

        $districtId = ctype_digit($districtRaw) ? (int) $districtRaw : 0;

        if ($districtId < 1 || District::find($districtId) === null) {
            $errors['district_id'] = 'Pilih kecamatan yang valid.';
        }

        $villageId = ctype_digit($villageRaw) ? (int) $villageRaw : 0;

        if ($villageId > 0) {
            $village = Village::find($villageId);

            if ($village === null) {
                $errors['village_id'] = 'Kelurahan yang dipilih tidak ditemukan.';
                $villageId = 0;
            } elseif ($districtId > 0 && (int) $village['district_id'] !== $districtId) {
                $errors['village_id'] = 'Kelurahan yang dipilih tidak berada di kecamatan yang dipilih.';
                $villageId = 0;
            }
        }

        if (!in_array($status, ['active', 'inactive'], true)) {
            $errors['status'] = 'Status tempat tidak valid.';
        }

        $location = (new EventLocationService())->validate($latitudeRaw, $longitudeRaw, $districtId, $villageRaw);

        if (!$location['valid']) {
            foreach ($location['errors'] as $key => $message) {
                if ($key === 'village_id' && !isset($errors['village_id'])) {
                    $errors[$key] = $message;
                } elseif ($key !== 'village_id') {
                    $errors[$key] = $message;
                }
            }
        }

        if ($errors !== []) {
            return ['errors' => $errors, 'message' => (string) reset($errors)];
        }

        return [
            'name' => $name,
            'address' => $address,
            'district_id' => $districtId,
            'village_id' => $villageId > 0 ? $villageId : null,
            'latitude' => number_format((float) $latitudeRaw, 7, '.', ''),
            'longitude' => number_format((float) $longitudeRaw, 7, '.', ''),
            'status' => $status,
        ];
    }
}
