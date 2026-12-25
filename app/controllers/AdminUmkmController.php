<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Models\District;
use App\Models\Umkm;
use App\Models\UmkmCategory;
use App\Models\Village;
use App\Services\EventLocationService;
use App\Services\UmkmImageUploadService;
use App\Services\UmkmService;
use Throwable;

/**
 * Manajemen UMKM Discovery oleh admin: data usaha, foto, verifikasi, unggulan.
 */
final class AdminUmkmController extends AdminController
{
    private const MAX_GALLERY = 6;

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('status', ''));
        $verification = trim((string) $request->query('verification', ''));
        $categoryRaw = trim((string) $request->query('category', ''));

        if (!in_array($status, ['active', 'inactive'], true)) {
            $status = '';
        }

        if (!in_array($verification, ['verified', 'unverified'], true)) {
            $verification = '';
        }

        $categoryId = ctype_digit($categoryRaw) && (int) $categoryRaw > 0 ? (int) $categoryRaw : null;

        return $this->adminPage('admin.umkm', 'umkm', [
            'title' => 'Manajemen UMKM',
            'umkmList' => Umkm::listForAdmin($search, $status, $categoryId, $verification, 300),
            'categories' => UmkmCategory::allWithCounts(),
            'search' => $search,
            'statusFilter' => $status,
            'verificationFilter' => $verification,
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
        $imageService = new UmkmImageUploadService();
        $photoPath = null;
        $galleryPaths = [];

        if (!isset($data['errors'])) {
            $photoFile = $this->uploadedFile($request, 'photo');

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
            if ($photoPath !== null) {
                $imageService->delete($photoPath);
            }

            $this->setErrors($data['errors']);
            $this->setOld($this->oldInput($request));
            $this->toast('error', (string) $data['message']);

            return redirect('/admin/umkm/buat', 302);
        }

        $user = Auth::user();
        $slug = $this->uniqueSlug($data['name']);

        try {
            $umkmId = Umkm::create([
                'user_id' => $data['user_id'],
                'category_id' => $data['category_id'],
                'name' => $data['name'],
                'slug' => $slug,
                'description' => $data['description'],
                'address' => $data['address'],
                'district_id' => $data['district_id'],
                'village_id' => $data['village_id'],
                'latitude' => $data['latitude'],
                'longitude' => $data['longitude'],
                'logo' => $photoPath,
                'gallery' => $galleryPaths !== [] ? json_encode($galleryPaths, JSON_UNESCAPED_SLASHES) : null,
                'opening_hours' => $data['opening_hours'] !== '' ? $data['opening_hours'] : null,
                'contact' => $data['contact'] !== '' ? $data['contact'] : null,
                'status' => $data['status'],
                'verification_status' => $data['is_verified'] === 1 ? 'approved' : 'unverified',
                'verified_at' => $data['is_verified'] === 1 ? gmdate('Y-m-d H:i:s') : null,
                'verified_by' => $data['is_verified'] === 1 && $user !== null ? (int) $user['id'] : null,
                'is_featured' => $data['is_featured'],
                'created_by' => $user !== null ? (int) $user['id'] : null,
            ]);
        } catch (Throwable) {
            $imageService->delete($photoPath);

            foreach ($galleryPaths as $path) {
                $imageService->delete($path);
            }

            $this->setErrors(['general' => 'UMKM gagal disimpan. Coba lagi.']);
            $this->setOld($this->oldInput($request));
            $this->toast('error', 'UMKM gagal disimpan.');

            return redirect('/admin/umkm/buat', 302);
        }

        $this->audit($request, 'umkm.create', 'umkm', $umkmId, 'Menambah UMKM "' . $data['name'] . '" di kecamatan #' . $data['district_id'] . '.');
        $this->toast('success', 'UMKM "' . $data['name'] . '" berhasil ditambahkan.');

        return redirect('/admin/umkm', 302);
    }

    public function edit(Request $request, string $id): Response
    {
        $umkmId = $this->idFromParam($id);
        $umkm = $umkmId > 0 ? Umkm::findDetailed($umkmId) : null;

        if ($umkm === null) {
            $this->toast('error', 'UMKM tidak ditemukan.');

            return redirect('/admin/umkm', 302);
        }

        return $this->renderForm($umkm);
    }

    public function update(Request $request, string $id): Response
    {
        $umkmId = $this->idFromParam($id);
        $umkm = $umkmId > 0 ? Umkm::findDetailed($umkmId) : null;

        if ($umkm === null) {
            $this->toast('error', 'UMKM tidak ditemukan.');

            return redirect('/admin/umkm', 302);
        }

        $data = $this->validated($request);
        $imageService = new UmkmImageUploadService();
        $service = new UmkmService();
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
                    $oldPhoto = trim((string) ($umkm['logo'] ?? ''));

                    if ($oldPhoto !== '') {
                        $removedPaths[] = $oldPhoto;
                    }
                }
            } elseif ((string) $request->input('remove_photo', '') === '1') {
                $oldPhoto = trim((string) ($umkm['logo'] ?? ''));

                if ($oldPhoto !== '') {
                    $removedPaths[] = $oldPhoto;
                }

                $newPhoto = '';
            }
        }

        $currentGallery = $service->decodeGallery($umkm['gallery'] ?? null);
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

            foreach ($newGallery ?? [] as $path) {
                $imageService->delete($path);
            }

            $this->setErrors($data['errors']);
            $this->setOld($this->oldInput($request));
            $this->toast('error', (string) $data['message']);

            return redirect('/admin/umkm/' . $umkmId . '/edit', 302);
        }

        $finalGallery = array_values(array_merge($keptGallery, $newGallery ?? []));

        if ($newPhoto === null) {
            $photoValue = (string) ($umkm['logo'] ?? '');
        } else {
            $photoValue = $newPhoto === '' ? null : $newPhoto;
        }

        $user = Auth::user();
        $wasVerified = (string) ($umkm['verification_status'] ?? '') === 'approved';
        $isVerified = $data['is_verified'];

        try {
            Umkm::update($umkmId, [
                'user_id' => $data['user_id'],
                'category_id' => $data['category_id'],
                'name' => $data['name'],
                'description' => $data['description'],
                'address' => $data['address'],
                'district_id' => $data['district_id'],
                'village_id' => $data['village_id'],
                'latitude' => $data['latitude'],
                'longitude' => $data['longitude'],
                'logo' => $photoValue,
                'gallery' => $finalGallery !== [] ? json_encode($finalGallery, JSON_UNESCAPED_SLASHES) : null,
                'opening_hours' => $data['opening_hours'] !== '' ? $data['opening_hours'] : null,
                'contact' => $data['contact'] !== '' ? $data['contact'] : null,
                'status' => $data['status'],
                'verification_status' => $isVerified === 1 ? 'approved' : 'unverified',
                'verified_at' => $isVerified === 1 ? ($wasVerified ? ($umkm['verified_at'] ?? gmdate('Y-m-d H:i:s')) : gmdate('Y-m-d H:i:s')) : null,
                'verified_by' => $isVerified === 1 ? ($wasVerified ? ($umkm['verified_by'] ?? ($user['id'] ?? null)) : ($user['id'] ?? null)) : null,
                'is_featured' => $data['is_featured'],
            ]);
        } catch (Throwable) {
            if ($newPhoto !== null && $newPhoto !== '') {
                $imageService->delete($newPhoto);
            }

            foreach ($newGallery ?? [] as $path) {
                $imageService->delete($path);
            }

            $this->setErrors(['general' => 'Perubahan UMKM gagal disimpan. Coba lagi.']);
            $this->setOld($this->oldInput($request));
            $this->toast('error', 'Perubahan UMKM gagal disimpan.');

            return redirect('/admin/umkm/' . $umkmId . '/edit', 302);
        }

        foreach ($removedPaths as $path) {
            $imageService->delete($path);
        }

        $this->audit($request, 'umkm.update', 'umkm', $umkmId, 'Memperbarui UMKM "' . (string) $umkm['name'] . '" menjadi "' . $data['name'] . '".');
        $this->toast('success', 'UMKM berhasil diperbarui.');

        return redirect('/admin/umkm', 302);
    }

    public function verify(Request $request, string $id): Response
    {
        $umkmId = $this->idFromParam($id);
        $umkm = $umkmId > 0 ? Umkm::find($umkmId) : null;

        if ($umkm === null) {
            $this->toast('error', 'UMKM tidak ditemukan.');

            return redirect('/admin/umkm', 302);
        }

        $user = Auth::user();
        $verified = (string) ($umkm['verification_status'] ?? '') !== 'approved';

        Umkm::update($umkmId, [
            'verification_status' => $verified ? 'approved' : 'unverified',
            'verified_at' => $verified ? gmdate('Y-m-d H:i:s') : null,
            'verified_by' => $verified && $user !== null ? (int) $user['id'] : null,
        ]);

        $this->audit(
            $request,
            $verified ? 'umkm.verify' : 'umkm.unverify',
            'umkm',
            $umkmId,
            ($verified ? 'Memverifikasi' : 'Membatalkan verifikasi') . ' UMKM "' . (string) $umkm['name'] . '".',
        );
        $this->toast('success', $verified ? 'UMKM ditandai terverifikasi.' : 'Verifikasi UMKM dibatalkan.');

        return redirect('/admin/umkm', 302);
    }

    public function destroy(Request $request, string $id): Response
    {
        $umkmId = $this->idFromParam($id);
        $umkm = $umkmId > 0 ? Umkm::find($umkmId) : null;

        if ($umkm === null) {
            $this->toast('error', 'UMKM tidak ditemukan.');

            return redirect('/admin/umkm', 302);
        }

        try {
            Umkm::delete($umkmId);
        } catch (Throwable) {
            $this->toast('error', 'UMKM tidak dapat dihapus karena masih dipakai data lain.');

            return redirect('/admin/umkm', 302);
        }

        $imageService = new UmkmImageUploadService();
        $imageService->delete((string) ($umkm['logo'] ?? ''));

        foreach ((new UmkmService())->decodeGallery($umkm['gallery'] ?? null) as $path) {
            $imageService->delete($path);
        }

        $this->audit($request, 'umkm.delete', 'umkm', $umkmId, 'Menghapus UMKM "' . (string) $umkm['name'] . '".');
        $this->toast('success', 'UMKM berhasil dihapus.');

        return redirect('/admin/umkm', 302);
    }

    /**
     * @param array<string, mixed>|null $umkm
     */
    private function renderForm(?array $umkm): Response
    {
        $old = flash('_old', []);
        $errors = flash('errors', []);
        $old = is_array($old) ? $old : [];
        $errors = is_array($errors) ? $errors : [];
        $service = new UmkmService();

        $values = [
            'name' => (string) ($old['name'] ?? ($umkm['name'] ?? '')),
            'category_id' => (string) ($old['category_id'] ?? ($umkm['category_id'] ?? '')),
            'user_id' => (string) ($old['user_id'] ?? ($umkm['user_id'] ?? '')),
            'description' => (string) ($old['description'] ?? ($umkm['description'] ?? '')),
            'address' => (string) ($old['address'] ?? ($umkm['address'] ?? '')),
            'district_id' => (string) ($old['district_id'] ?? ($umkm['district_id'] ?? '')),
            'village_id' => (string) ($old['village_id'] ?? ($umkm['village_id'] ?? '')),
            'latitude' => (string) ($old['latitude'] ?? ($umkm['latitude'] ?? '')),
            'longitude' => (string) ($old['longitude'] ?? ($umkm['longitude'] ?? '')),
            'opening_hours' => (string) ($old['opening_hours'] ?? ($umkm['opening_hours'] ?? '')),
            'contact' => (string) ($old['contact'] ?? ($umkm['contact'] ?? '')),
            'status' => (string) ($old['status'] ?? ($umkm['status'] ?? 'active')),
            'is_featured' => (string) ($old['is_featured'] ?? ($umkm !== null && (int) ($umkm['is_featured'] ?? 0) === 1 ? '1' : '0')),
            'is_verified' => (string) ($old['is_verified'] ?? ($umkm !== null && (string) ($umkm['verification_status'] ?? '') === 'approved' ? '1' : '0')),
        ];

        return $this->adminPage('admin.umkm-form', 'umkm', [
            'title' => $umkm === null ? 'Tambah UMKM' : 'Edit UMKM',
            'umkm' => $umkm,
            'values' => $values,
            'errors' => $errors,
            'districts' => District::all('name ASC'),
            'villages' => Village::allWithDistrict(),
            'categories' => UmkmCategory::all('sort_order ASC, name ASC'),
            'owners' => Database::select("SELECT id, name, email FROM users WHERE deleted_at IS NULL AND status = 'active' ORDER BY name ASC"),
            'gallery' => $umkm !== null ? $service->decodeGallery($umkm['gallery'] ?? null) : [],
        ]);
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
            'user_id' => (string) $request->input('user_id', ''),
            'description' => (string) $request->input('description', ''),
            'address' => (string) $request->input('address', ''),
            'district_id' => (string) $request->input('district_id', ''),
            'village_id' => (string) $request->input('village_id', ''),
            'latitude' => (string) $request->input('latitude', ''),
            'longitude' => (string) $request->input('longitude', ''),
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
        $base = $base !== '' ? $base : 'umkm';
        $base = substr($base, 0, 150);
        $slug = $base;
        $suffix = 2;

        while (Umkm::slugExists($slug)) {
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
        $ownerRaw = trim((string) $request->input('user_id', ''));
        $description = trim((string) $request->input('description', ''));
        $address = trim(preg_replace('/\s+/', ' ', (string) $request->input('address', '')) ?? '');
        $districtRaw = trim((string) $request->input('district_id', ''));
        $villageRaw = trim((string) $request->input('village_id', ''));
        $latitudeRaw = trim((string) $request->input('latitude', ''));
        $longitudeRaw = trim((string) $request->input('longitude', ''));
        $openingHours = trim(preg_replace('/\s+/', ' ', (string) $request->input('opening_hours', '')) ?? '');
        $contact = trim(preg_replace('/\s+/', ' ', (string) $request->input('contact', '')) ?? '');
        $status = trim((string) $request->input('status', 'active'));
        $isFeatured = (string) $request->input('is_featured', '0') === '1' ? 1 : 0;
        $isVerified = (string) $request->input('is_verified', '0') === '1' ? 1 : 0;
        $errors = [];

        if ($name === '') {
            $errors['name'] = 'Nama UMKM wajib diisi.';
        } elseif (mb_strlen($name) < 3 || mb_strlen($name) > 150) {
            $errors['name'] = 'Nama UMKM harus 3 sampai 150 karakter.';
        }

        $categoryId = ctype_digit($categoryRaw) ? (int) $categoryRaw : 0;

        if ($categoryId < 1 || UmkmCategory::find($categoryId) === null) {
            $errors['category_id'] = 'Pilih kategori UMKM yang valid.';
        }

        $ownerId = ctype_digit($ownerRaw) ? (int) $ownerRaw : 0;

        if ($ownerId > 0) {
            $ownerRow = Database::selectOne(
                "SELECT id FROM users WHERE id = ? AND deleted_at IS NULL AND status = 'active' LIMIT 1",
                [$ownerId],
            );

            if ($ownerRow === null) {
                $errors['user_id'] = 'Pemilik UMKM yang dipilih tidak ditemukan.';
                $ownerId = 0;
            }
        }

        if ($description === '') {
            $errors['description'] = 'Deskripsi UMKM wajib diisi.';
        } elseif (mb_strlen($description) < 10 || mb_strlen($description) > 2000) {
            $errors['description'] = 'Deskripsi UMKM harus 10 sampai 2000 karakter.';
        }

        if ($address === '') {
            $errors['address'] = 'Alamat UMKM wajib diisi.';
        } elseif (mb_strlen($address) < 5 || mb_strlen($address) > 255) {
            $errors['address'] = 'Alamat UMKM harus 5 sampai 255 karakter.';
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

        if (mb_strlen($openingHours) > 120) {
            $errors['opening_hours'] = 'Jam operasional maksimal 120 karakter.';
        }

        if (mb_strlen($contact) > 150) {
            $errors['contact'] = 'Kontak maksimal 150 karakter.';
        }

        if (!in_array($status, ['active', 'inactive'], true)) {
            $errors['status'] = 'Status UMKM tidak valid.';
        }

        $hasLat = $latitudeRaw !== '';
        $hasLng = $longitudeRaw !== '';

        if ($hasLat !== $hasLng) {
            $errors['location'] = 'Isi latitude dan longitude bersamaan, atau kosongkan keduanya.';
        } elseif ($hasLat && $hasLng) {
            $location = (new EventLocationService())->validate($latitudeRaw, $longitudeRaw, $districtId, $villageRaw);

            if (!$location['valid']) {
                foreach ($location['errors'] as $key => $message) {
                    if ($key === 'village_id' && isset($errors['village_id'])) {
                        continue;
                    }

                    $errors[$key === 'location' ? 'location' : $key] = str_replace('Lokasi event', 'Lokasi UMKM', $message);
                }
            }
        }

        if ($errors !== []) {
            return ['errors' => $errors, 'message' => (string) reset($errors)];
        }

        return [
            'name' => $name,
            'user_id' => $ownerId > 0 ? $ownerId : null,
            'category_id' => $categoryId,
            'description' => $description,
            'address' => $address,
            'district_id' => $districtId,
            'village_id' => $villageId > 0 ? $villageId : null,
            'latitude' => $hasLat ? number_format((float) $latitudeRaw, 7, '.', '') : null,
            'longitude' => $hasLng ? number_format((float) $longitudeRaw, 7, '.', '') : null,
            'opening_hours' => $openingHours,
            'contact' => $contact,
            'status' => $status,
            'is_featured' => $isFeatured,
            'is_verified' => $isVerified,
        ];
    }
}
