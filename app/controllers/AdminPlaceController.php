<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Models\District;
use App\Models\Place;
use App\Models\PlaceCategory;
use App\Models\Village;
use App\Services\EventLocationService;
use App\Services\PlaceImageUploadService;
use App\Services\PlaceService;
use Throwable;

/**
 * Manajemen Cilegon Places oleh admin: tempat, foto, verifikasi, dan kategori.
 */
final class AdminPlaceController extends AdminController
{
    private const MAX_GALLERY = 6;

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('status', ''));
        $categoryRaw = trim((string) $request->query('category', ''));

        if (!in_array($status, ['active', 'inactive'], true)) {
            $status = '';
        }

        $categoryId = ctype_digit($categoryRaw) && (int) $categoryRaw > 0 ? (int) $categoryRaw : null;

        return $this->adminPage('admin.places', 'places', [
            'title' => 'Manajemen Tempat',
            'places' => Place::listWithDistrict($search, $status, 300, $categoryId),
            'categories' => PlaceCategory::allWithCounts(),
            'search' => $search,
            'statusFilter' => $status,
            'categoryFilter' => $categoryId,
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->renderForm(null);
    }

    public function store(Request $request): Response
    {
        $data = $this->validated($request);
        $files = $request->files();
        $imageService = new PlaceImageUploadService();

        if (!isset($data['errors'])) {
            $photoFile = $this->uploadedFile($request, 'photo');
            $photoPath = null;

            if ($photoFile !== null) {
                $upload = $imageService->store($photoFile);

                if (!$upload['ok']) {
                    $data = ['errors' => ['photo' => (string) $upload['error']], 'message' => (string) $upload['error']];
                } elseif ($upload['path'] !== null) {
                    $photoPath = $upload['path'];
                }
            }
        }

        if (!isset($data['errors'])) {
            $galleryPaths = [];
            $galleryEntry = $files['gallery'] ?? null;

            if (is_array($galleryEntry)) {
                $upload = $imageService->storeMany($galleryEntry, 4);

                if ($upload['error'] !== null) {
                    $data = ['errors' => ['gallery' => (string) $upload['error']], 'message' => (string) $upload['error']];
                } else {
                    $galleryPaths = $upload['paths'];
                }
            }
        }

        if (isset($data['errors'])) {
            if (isset($photoPath) && $photoPath !== null) {
                $imageService->delete($photoPath);
            }

            $this->setErrors($data['errors']);
            $this->setOld($this->oldInput($request));
            $this->toast('error', (string) $data['message']);

            return redirect('/admin/tempat/buat', 302);
        }

        $user = Auth::user();
        $slug = $this->uniqueSlug($data['name']);

        try {
            $placeId = Place::create([
                'name' => $data['name'],
                'slug' => $slug,
                'category_id' => $data['category_id'],
                'description' => $data['description'],
                'address' => $data['address'],
                'district_id' => $data['district_id'],
                'village_id' => $data['village_id'],
                'latitude' => $data['latitude'],
                'longitude' => $data['longitude'],
                'photo' => $photoPath,
                'gallery' => $galleryPaths !== [] ? json_encode($galleryPaths, JSON_UNESCAPED_SLASHES) : null,
                'facilities' => $data['facilities'] !== '' ? $data['facilities'] : null,
                'opening_hours' => $data['opening_hours'] !== '' ? $data['opening_hours'] : null,
                'contact' => $data['contact'] !== '' ? $data['contact'] : null,
                'status' => $data['status'],
                'is_featured' => $data['is_featured'],
                'is_verified' => $data['is_verified'],
                'verified_at' => $data['is_verified'] === 1 ? gmdate('Y-m-d H:i:s') : null,
                'verified_by' => $data['is_verified'] === 1 && $user !== null ? (int) $user['id'] : null,
                'created_by' => $user !== null ? (int) $user['id'] : null,
            ]);
        } catch (Throwable) {
            $imageService->delete($photoPath);

            foreach ($galleryPaths as $path) {
                $imageService->delete($path);
            }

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
        $place = $placeId > 0 ? Place::findWithDistrict($placeId) : null;

        if ($place === null) {
            $this->toast('error', 'Tempat tidak ditemukan.');

            return redirect('/admin/tempat', 302);
        }

        $data = $this->validated($request);
        $imageService = new PlaceImageUploadService();
        $service = new PlaceService();
        $newPhoto = null;
        $removedPaths = [];

        if (!isset($data['errors'])) {
            $photoFile = $this->uploadedFile($request, 'photo');

            if ($photoFile !== null) {
                $upload = $imageService->store($photoFile);

                if (!$upload['ok']) {
                    $data = ['errors' => ['photo' => (string) $upload['error']], 'message' => (string) $upload['error']];
                } elseif ($upload['path'] !== null) {
                    $newPhoto = $upload['path'];
                    $oldPhoto = trim((string) ($place['photo'] ?? ''));

                    if ($oldPhoto !== '') {
                        $removedPaths[] = $oldPhoto;
                    }
                }
            } elseif ((string) $request->input('remove_photo', '') === '1') {
                $oldPhoto = trim((string) ($place['photo'] ?? ''));

                if ($oldPhoto !== '') {
                    $removedPaths[] = $oldPhoto;
                }

                $newPhoto = '';
            }
        }

        $currentGallery = $service->decodeGallery($place['gallery'] ?? null);
        $removedGallery = array_values(array_map(
            static fn (mixed $path): string => (string) $path,
            (array) $request->input('remove_gallery', []),
        ));
        $keptGallery = array_values(array_filter(
            $currentGallery,
            static fn (string $path): bool => !in_array($path, $removedGallery, true),
        ));

        if (!isset($data['errors'])) {
            foreach ($currentGallery as $path) {
                if (in_array($path, $removedGallery, true)) {
                    $removedPaths[] = $path;
                }
            }

            $galleryEntry = $request->files()['gallery'] ?? null;
            $newGallery = [];

            if (is_array($galleryEntry)) {
                $upload = $imageService->storeMany($galleryEntry, max(0, self::MAX_GALLERY - count($keptGallery)));

                if ($upload['error'] !== null) {
                    $data = ['errors' => ['gallery' => (string) $upload['error']], 'message' => (string) $upload['error']];
                } else {
                    $newGallery = $upload['paths'];
                }
            }
        }

        if (isset($data['errors'])) {
            if ($newPhoto !== null && $newPhoto !== '') {
                $imageService->delete($newPhoto);
            }

            foreach ($newGallery as $path) {
                $imageService->delete($path);
            }

            $this->setErrors($data['errors']);
            $this->setOld($this->oldInput($request));
            $this->toast('error', (string) $data['message']);

            return redirect('/admin/tempat/' . $placeId . '/edit', 302);
        }

        $finalGallery = array_values(array_merge($keptGallery, $newGallery));

        if ($newPhoto === null) {
            $photoValue = (string) ($place['photo'] ?? '');
        } else {
            $photoValue = $newPhoto === '' ? null : $newPhoto;
        }

        $user = Auth::user();
        $wasVerified = (int) ($place['is_verified'] ?? 0) === 1;
        $isVerified = $data['is_verified'];

        try {
            Place::update($placeId, [
                'name' => $data['name'],
                'category_id' => $data['category_id'],
                'description' => $data['description'],
                'address' => $data['address'],
                'district_id' => $data['district_id'],
                'village_id' => $data['village_id'],
                'latitude' => $data['latitude'],
                'longitude' => $data['longitude'],
                'photo' => $photoValue,
                'gallery' => $finalGallery !== [] ? json_encode($finalGallery, JSON_UNESCAPED_SLASHES) : null,
                'facilities' => $data['facilities'] !== '' ? $data['facilities'] : null,
                'opening_hours' => $data['opening_hours'] !== '' ? $data['opening_hours'] : null,
                'contact' => $data['contact'] !== '' ? $data['contact'] : null,
                'status' => $data['status'],
                'is_featured' => $data['is_featured'],
                'is_verified' => $isVerified,
                'verified_at' => $isVerified === 1 ? ($wasVerified ? ($place['verified_at'] ?? gmdate('Y-m-d H:i:s')) : gmdate('Y-m-d H:i:s')) : null,
                'verified_by' => $isVerified === 1 ? ($wasVerified ? ($place['verified_by'] ?? ($user['id'] ?? null)) : ($user['id'] ?? null)) : null,
            ]);
        } catch (Throwable) {
            if ($newPhoto !== null && $newPhoto !== '') {
                $imageService->delete($newPhoto);
            }

            foreach ($newGallery as $path) {
                $imageService->delete($path);
            }

            $this->setErrors(['general' => 'Perubahan tempat gagal disimpan. Coba lagi.']);
            $this->setOld($this->oldInput($request));
            $this->toast('error', 'Perubahan tempat gagal disimpan.');

            return redirect('/admin/tempat/' . $placeId . '/edit', 302);
        }

        foreach ($removedPaths as $path) {
            $imageService->delete($path);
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

    public function verify(Request $request, string $id): Response
    {
        $placeId = $this->idFromParam($id);
        $place = $placeId > 0 ? Place::find($placeId) : null;

        if ($place === null) {
            $this->toast('error', 'Tempat tidak ditemukan.');

            return redirect('/admin/tempat', 302);
        }

        $user = Auth::user();
        $verified = (int) ($place['is_verified'] ?? 0) !== 1;

        Place::update($placeId, [
            'is_verified' => $verified ? 1 : 0,
            'verified_at' => $verified ? gmdate('Y-m-d H:i:s') : null,
            'verified_by' => $verified && $user !== null ? (int) $user['id'] : null,
        ]);

        $this->audit(
            $request,
            $verified ? 'place.verify' : 'place.unverify',
            'place',
            $placeId,
            ($verified ? 'Memverifikasi' : 'Membatalkan verifikasi') . ' informasi tempat "' . (string) $place['name'] . '".',
        );
        $this->toast('success', $verified ? 'Tempat ditandai terverifikasi.' : 'Verifikasi tempat dibatalkan.');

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

        $imageService = new PlaceImageUploadService();
        $imageService->delete((string) ($place['photo'] ?? ''));

        foreach ((new PlaceService())->decodeGallery($place['gallery'] ?? null) as $path) {
            $imageService->delete($path);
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
        $service = new PlaceService();

        $values = [
            'name' => (string) ($old['name'] ?? ($place['name'] ?? '')),
            'category_id' => (string) ($old['category_id'] ?? ($place['category_id'] ?? '')),
            'description' => (string) ($old['description'] ?? ($place['description'] ?? '')),
            'address' => (string) ($old['address'] ?? ($place['address'] ?? '')),
            'district_id' => (string) ($old['district_id'] ?? ($place['district_id'] ?? '')),
            'village_id' => (string) ($old['village_id'] ?? ($place['village_id'] ?? '')),
            'latitude' => (string) ($old['latitude'] ?? ($place['latitude'] ?? '')),
            'longitude' => (string) ($old['longitude'] ?? ($place['longitude'] ?? '')),
            'facilities' => (string) ($old['facilities'] ?? ($place['facilities'] ?? '')),
            'opening_hours' => (string) ($old['opening_hours'] ?? ($place['opening_hours'] ?? '')),
            'contact' => (string) ($old['contact'] ?? ($place['contact'] ?? '')),
            'status' => (string) ($old['status'] ?? ($place['status'] ?? 'active')),
            'is_featured' => (string) ($old['is_featured'] ?? ($place !== null && (int) ($place['is_featured'] ?? 0) === 1 ? '1' : '0')),
            'is_verified' => (string) ($old['is_verified'] ?? ($place !== null && (int) ($place['is_verified'] ?? 0) === 1 ? '1' : '0')),
        ];

        return $this->adminPage('admin.place-form', 'places', [
            'title' => $place === null ? 'Tambah Tempat' : 'Edit Tempat',
            'place' => $place,
            'values' => $values,
            'errors' => $errors,
            'districts' => District::all('name ASC'),
            'villages' => Village::allWithDistrict(),
            'categories' => PlaceCategory::all('sort_order ASC, name ASC'),
            'gallery' => $place !== null ? $service->decodeGallery($place['gallery'] ?? null) : [],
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
     * @return array<string, mixed>|null
     */
    private function uploadedFile(Request $request, string $key): ?array
    {
        $files = $request->files();
        $file = $files[$key] ?? null;

        if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        return $file;
    }

    /**
     * @return array<string, string>
     */
    private function oldInput(Request $request): array
    {
        return [
            'name' => (string) $request->input('name', ''),
            'category_id' => (string) $request->input('category_id', ''),
            'description' => (string) $request->input('description', ''),
            'address' => (string) $request->input('address', ''),
            'district_id' => (string) $request->input('district_id', ''),
            'village_id' => (string) $request->input('village_id', ''),
            'latitude' => (string) $request->input('latitude', ''),
            'longitude' => (string) $request->input('longitude', ''),
            'facilities' => (string) $request->input('facilities', ''),
            'opening_hours' => (string) $request->input('opening_hours', ''),
            'contact' => (string) $request->input('contact', ''),
            'status' => (string) $request->input('status', 'active'),
            'is_featured' => (string) $request->input('is_featured', '0'),
            'is_verified' => (string) $request->input('is_verified', '0'),
        ];
    }

    private function uniqueSlug(string $name): string
    {
        $base = strtolower($name);
        $base = preg_replace('/[^a-z0-9]+/', '-', $base) ?? '';
        $base = trim($base, '-');
        $base = $base !== '' ? $base : 'tempat';
        $base = substr($base, 0, 150);
        $slug = $base;
        $suffix = 2;

        while (Place::slugExists($slug)) {
            $slug = substr($base, 0, 145) . '-' . $suffix;
            $suffix++;
        }

        return $slug;
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $name = trim(preg_replace('/\s+/', ' ', (string) $request->input('name', '')) ?? '');
        $categoryRaw = trim((string) $request->input('category_id', ''));
        $description = trim((string) $request->input('description', ''));
        $address = trim(preg_replace('/\s+/', ' ', (string) $request->input('address', '')) ?? '');
        $districtRaw = trim((string) $request->input('district_id', ''));
        $villageRaw = trim((string) $request->input('village_id', ''));
        $latitudeRaw = trim((string) $request->input('latitude', ''));
        $longitudeRaw = trim((string) $request->input('longitude', ''));
        $facilities = trim(preg_replace('/\s+/', ' ', (string) $request->input('facilities', '')) ?? '');
        $openingHours = trim(preg_replace('/\s+/', ' ', (string) $request->input('opening_hours', '')) ?? '');
        $contact = trim(preg_replace('/\s+/', ' ', (string) $request->input('contact', '')) ?? '');
        $status = trim((string) $request->input('status', 'active'));
        $isFeatured = (string) $request->input('is_featured', '0') === '1' ? 1 : 0;
        $isVerified = (string) $request->input('is_verified', '0') === '1' ? 1 : 0;
        $errors = [];

        if ($name === '') {
            $errors['name'] = 'Nama tempat wajib diisi.';
        } elseif (mb_strlen($name) < 3 || mb_strlen($name) > 150) {
            $errors['name'] = 'Nama tempat harus 3 sampai 150 karakter.';
        }

        $categoryId = ctype_digit($categoryRaw) ? (int) $categoryRaw : 0;

        if ($categoryId < 1 || PlaceCategory::find($categoryId) === null) {
            $errors['category_id'] = 'Pilih kategori tempat yang valid.';
        }

        if ($description === '') {
            $errors['description'] = 'Deskripsi tempat wajib diisi.';
        } elseif (mb_strlen($description) < 10 || mb_strlen($description) > 2000) {
            $errors['description'] = 'Deskripsi tempat harus 10 sampai 2000 karakter.';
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

        if (mb_strlen($facilities) > 500) {
            $errors['facilities'] = 'Fasilitas maksimal 500 karakter.';
        }

        if (mb_strlen($openingHours) > 120) {
            $errors['opening_hours'] = 'Jam operasional maksimal 120 karakter.';
        }

        if (mb_strlen($contact) > 150) {
            $errors['contact'] = 'Kontak maksimal 150 karakter.';
        }

        if (!in_array($status, ['active', 'inactive'], true)) {
            $errors['status'] = 'Status tempat tidak valid.';
        }

        $location = (new EventLocationService())->validate($latitudeRaw, $longitudeRaw, $districtId, $villageRaw);

        if (!$location['valid']) {
            foreach ($location['errors'] as $key => $message) {
                if ($key === 'village_id' && isset($errors['village_id'])) {
                    continue;
                }

                $errors[$key === 'location' ? 'location' : $key] = $message;
            }
        }

        if ($errors !== []) {
            return ['errors' => $errors, 'message' => (string) reset($errors)];
        }

        return [
            'name' => $name,
            'category_id' => $categoryId,
            'description' => $description,
            'address' => $address,
            'district_id' => $districtId,
            'village_id' => $villageId > 0 ? $villageId : null,
            'latitude' => number_format((float) $latitudeRaw, 7, '.', ''),
            'longitude' => number_format((float) $longitudeRaw, 7, '.', ''),
            'facilities' => $facilities,
            'opening_hours' => $openingHours,
            'contact' => $contact,
            'status' => $status,
            'is_featured' => $isFeatured,
            'is_verified' => $isVerified,
        ];
    }
}
