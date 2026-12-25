<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Models\District;
use App\Models\ForbiddenWord;
use App\Models\Notification;
use App\Models\Umkm;
use App\Models\UmkmCategory;
use App\Models\UmkmVerification;
use App\Models\Village;
use Throwable;

/**
 * Pendaftaran UMKM mandiri, validasi otomatis, dan alur moderasi admin.
 *
 * Prinsip:
 * - Semua pengajuan baru berstatus draft/pending dan tidak tampil publik
 *   sebelum admin menyetujui.
 * - Perubahan pada profil yang sudah approved disimpan sebagai snapshot
 *   revisi pada umkm_verifications dan baru diterapkan setelah disetujui.
 * - Sistem tidak pernah menyetujui pengajuan secara otomatis.
 */
final class UmkmRegistrationService
{
    public const STATUS_META = [
        'draft' => ['label' => 'Draft', 'variant' => 'neutral', 'icon' => 'file-pen', 'hint' => 'Masih dalam pengisian dan belum dikirim.'],
        'pending' => ['label' => 'Menunggu Moderasi', 'variant' => 'warning', 'icon' => 'clock', 'hint' => 'Pengajuan berada di antrean moderasi admin.'],
        'under_review' => ['label' => 'Sedang Diperiksa', 'variant' => 'info', 'icon' => 'search', 'hint' => 'Admin sedang memeriksa pengajuan Anda.'],
        'needs_revision' => ['label' => 'Membutuhkan Perbaikan', 'variant' => 'warning', 'icon' => 'triangle-alert', 'hint' => 'Perbaiki data sesuai catatan admin lalu kirim ulang.'],
        'approved' => ['label' => 'Disetujui', 'variant' => 'success', 'icon' => 'badge-check', 'hint' => 'UMKM telah disetujui dan tampil di direktori publik.'],
        'rejected' => ['label' => 'Ditolak', 'variant' => 'danger', 'icon' => 'x-circle', 'hint' => 'Pengajuan ditolak. Periksa catatan admin.'],
        'unverified' => ['label' => 'Belum Diajukan', 'variant' => 'neutral', 'icon' => 'store', 'hint' => 'Profil UMKM belum diajukan untuk moderasi.'],
    ];

    private UmkmImageUploadService $images;

    private EvidenceUploadService $evidence;

    private CilegonGeoService $geo;

    public function __construct(
        ?UmkmImageUploadService $images = null,
        ?EvidenceUploadService $evidence = null,
        ?CilegonGeoService $geo = null,
    ) {
        $this->images = $images ?? new UmkmImageUploadService();
        $this->evidence = $evidence ?? new EvidenceUploadService();
        $this->geo = $geo ?? new CilegonGeoService();
    }

    public static function statusMeta(): array
    {
        return self::STATUS_META;
    }

    public static function statusLabel(string $status): string
    {
        return (string) (self::STATUS_META[$status]['label'] ?? ucfirst($status));
    }

    /**
     * @return array{categories: array<int, array<string, mixed>>, districts: array<int, array<string, mixed>>}
     */
    public function formOptions(): array
    {
        return [
            'categories' => UmkmCategory::active(),
            'districts' => District::all('name ASC'),
        ];
    }

    /**
     * Data efektif profil untuk form/detail: snapshot revisi dipakai bila ada.
     *
     * @param array<string, mixed> $profile
     * @param array<string, mixed>|null $latestVerification
     * @return array<string, mixed>
     */
    public function effectiveData(array $profile, ?array $latestVerification = null): array
    {
        $galleryRaw = $profile['gallery'] ?? null;
        $gallery = $this->decodeGallery($galleryRaw);

        $data = [
            'name' => (string) ($profile['name'] ?? ''),
            'category_id' => (int) ($profile['category_id'] ?? 0),
            'description' => (string) ($profile['description'] ?? ''),
            'address' => (string) ($profile['address'] ?? ''),
            'district_id' => (int) ($profile['district_id'] ?? 0),
            'village_id' => (int) ($profile['village_id'] ?? 0),
            'latitude' => $profile['latitude'] !== null ? (string) $profile['latitude'] : '',
            'longitude' => $profile['longitude'] !== null ? (string) $profile['longitude'] : '',
            'logo' => trim((string) ($profile['logo'] ?? '')),
            'gallery' => $gallery,
            'opening_hours' => (string) ($profile['opening_hours'] ?? ''),
            'contact' => (string) ($profile['contact'] ?? ''),
            'whatsapp' => (string) ($profile['whatsapp'] ?? ''),
            'owner_name' => (string) ($profile['owner_name'] ?? ''),
            'supporting_evidence' => trim((string) ($profile['supporting_evidence'] ?? '')),
        ];

        $profileApproved = (string) ($profile['verification_status'] ?? '') === 'approved';

        if ($latestVerification !== null && $profileApproved) {
            $status = (string) ($latestVerification['status'] ?? '');
            $snapshot = $this->decodeSnapshot($latestVerification['submitted_data'] ?? null);

            if ($snapshot !== [] && in_array($status, ['pending', 'under_review', 'needs_revision', 'rejected'], true)) {
                foreach (['name', 'description', 'address', 'opening_hours', 'contact', 'whatsapp', 'owner_name', 'logo', 'supporting_evidence'] as $key) {
                    if (array_key_exists($key, $snapshot)) {
                        $data[$key] = (string) ($snapshot[$key] ?? '');
                    }
                }

                foreach (['category_id', 'district_id', 'village_id'] as $key) {
                    if (array_key_exists($key, $snapshot)) {
                        $data[$key] = (int) ($snapshot[$key] ?? 0);
                    }
                }

                foreach (['latitude', 'longitude'] as $key) {
                    if (array_key_exists($key, $snapshot)) {
                        $data[$key] = $snapshot[$key] !== null ? (string) $snapshot[$key] : '';
                    }
                }

                if (array_key_exists('gallery', $snapshot)) {
                    $data['gallery'] = is_array($snapshot['gallery']) ? array_values(array_filter($snapshot['gallery'], 'is_string')) : [];
                }
            }
        }

        return $data;
    }

    /**
     * Simpan draft, kirim pengajuan baru, atau ajukan perubahan profil approved.
     *
     * @param array<string, mixed> $input
     * @param array{logo?: ?array, photo?: ?array, evidence?: ?array} $files
     * @param array<string, mixed>|null $existing Profile UMKM yang sedang diedit
     * @return array{ok: bool, message: string, errors: array<string, string>, umkm_id: int}
     */
    public function save(int $userId, array $input, array $files, string $action, ?array $existing = null): array
    {
        $action = $action === 'submit' ? 'submit' : 'draft';
        $isApprovedProfile = $existing !== null && (string) ($existing['verification_status'] ?? '') === 'approved';

        if ($isApprovedProfile) {
            $action = 'submit';
            $latest = UmkmVerification::latestForUmkm((int) $existing['id']);

            if ($latest !== null && in_array((string) ($latest['status'] ?? ''), ['pending', 'under_review'], true)) {
                return [
                    'ok' => false,
                    'message' => 'Perubahan Anda masih menunggu moderasi admin.',
                    'errors' => ['general' => 'Perubahan sebelumnya masih dalam antrean moderasi.'],
                    'umkm_id' => (int) $existing['id'],
                ];
            }
        }

        $base = $existing !== null ? $this->effectiveData($existing, $isApprovedProfile ? UmkmVerification::latestForUmkm((int) $existing['id']) : null) : [
            'name' => '', 'category_id' => 0, 'description' => '', 'address' => '', 'district_id' => 0,
            'village_id' => 0, 'latitude' => '', 'longitude' => '', 'logo' => '', 'gallery' => [],
            'opening_hours' => '', 'contact' => '', 'whatsapp' => '', 'owner_name' => '',
            'supporting_evidence' => '',
        ];

        $clean = static function (mixed $value): string {
            if (!is_scalar($value)) {
                return '';
            }

            $text = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string) $value) ?? '';

            return trim($text);
        };

        $name = trim(preg_replace('/\s+/u', ' ', $clean($input['name'] ?? '')) ?? '');
        $description = trim($clean($input['description'] ?? ''));
        $address = trim(preg_replace('/\s+/u', ' ', $clean($input['address'] ?? '')) ?? '');
        $openingHours = trim(preg_replace('/\s+/u', ' ', $clean($input['opening_hours'] ?? '')) ?? '');
        $contactRaw = trim($clean($input['contact'] ?? ''));
        $whatsappRaw = trim($clean($input['whatsapp'] ?? ''));
        $ownerName = trim(preg_replace('/\s+/u', ' ', $clean($input['owner_name'] ?? '')) ?? '');
        $categoryRaw = trim((string) ($input['category_id'] ?? ''));
        $districtRaw = trim((string) ($input['district_id'] ?? ''));
        $latRaw = trim((string) ($input['latitude'] ?? ''));
        $lngRaw = trim((string) ($input['longitude'] ?? ''));
        $agreement = (string) ($input['agreement'] ?? '') === '1';
        $removeLogo = (string) ($input['remove_logo'] ?? '') === '1';
        $removePhoto = (string) ($input['remove_photo'] ?? '') === '1';

        $errors = [];
        $isSubmit = $action === 'submit';

        // Data dasar.
        if ($name === '') {
            $errors['name'] = 'Nama usaha wajib diisi.';
        } elseif (mb_strlen($name) < 3 || mb_strlen($name) > 150) {
            $errors['name'] = 'Nama usaha harus 3 sampai 150 karakter.';
        }

        $categoryId = ctype_digit($categoryRaw) ? (int) $categoryRaw : 0;

        if ($categoryId > 0) {
            if (!UmkmCategory::isActiveId($categoryId)) {
                $errors['category_id'] = 'Kategori UMKM yang dipilih tidak tersedia.';
                $categoryId = 0;
            }
        } elseif ($isSubmit) {
            $errors['category_id'] = 'Kategori UMKM wajib dipilih.';
        }

        if ($description === '' && $isSubmit) {
            $errors['description'] = 'Deskripsi usaha wajib diisi.';
        } elseif ($description !== '' && mb_strlen($description) < 10) {
            $errors['description'] = 'Deskripsi usaha minimal 10 karakter.';
        } elseif (mb_strlen($description) > 2000) {
            $errors['description'] = 'Deskripsi usaha maksimal 2000 karakter.';
        }

        if ($address === '' && $isSubmit) {
            $errors['address'] = 'Alamat lengkap wajib diisi.';
        } elseif ($address !== '' && mb_strlen($address) < 5) {
            $errors['address'] = 'Alamat usaha minimal 5 karakter.';
        } elseif (mb_strlen($address) > 255) {
            $errors['address'] = 'Alamat usaha maksimal 255 karakter.';
        }

        $districtId = ctype_digit($districtRaw) ? (int) $districtRaw : 0;

        if ($districtId < 1 || District::find($districtId) === null) {
            $errors['district_id'] = 'Kecamatan wajib dipilih dan valid.';
        }

        if ($openingHours === '' && $isSubmit) {
            $errors['opening_hours'] = 'Jam operasional wajib diisi.';
        } elseif (mb_strlen($openingHours) > 120) {
            $errors['opening_hours'] = 'Jam operasional maksimal 120 karakter.';
        }

        $contact = $this->normalizePhone($contactRaw);
        $whatsapp = $this->normalizePhone($whatsappRaw);

        if ($contactRaw === '' && $isSubmit) {
            $errors['contact'] = 'Nomor kontak wajib diisi.';
        } elseif ($contactRaw !== '' && $contact === null) {
            $errors['contact'] = 'Format nomor kontak tidak valid. Gunakan angka, contoh 081234567890.';
        }

        if ($whatsappRaw === '' && $isSubmit) {
            $errors['whatsapp'] = 'Nomor WhatsApp wajib diisi.';
        } elseif ($whatsappRaw !== '' && $whatsapp === null) {
            $errors['whatsapp'] = 'Format nomor WhatsApp tidak valid. Gunakan angka, contoh 081234567890.';
        }

        if ($ownerName === '' && $isSubmit) {
            $errors['owner_name'] = 'Nama pemilik atau penanggung jawab wajib diisi.';
        } elseif ($ownerName !== '' && (mb_strlen($ownerName) < 3 || mb_strlen($ownerName) > 150)) {
            $errors['owner_name'] = 'Nama pemilik harus 3 sampai 150 karakter.';
        }

        // Logo dan foto.
        $logoPath = $removeLogo ? '' : (string) $base['logo'];
        $galleryPaths = $removePhoto ? [] : (array) $base['gallery'];
        $newPaths = [];

        $logoFile = $files['logo'] ?? null;

        if (is_array($logoFile) && (int) ($logoFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $upload = $this->images->store($logoFile);

            if (!$upload['ok']) {
                $errors['logo'] = (string) $upload['error'];
            } elseif ($upload['path'] !== null) {
                $logoPath = (string) $upload['path'];
                $newPaths[] = $logoPath;
            }
        }

        $photoFile = $files['photo'] ?? null;

        if (is_array($photoFile) && (int) ($photoFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $upload = $this->images->store($photoFile);

            if (!$upload['ok']) {
                $errors['photo'] = (string) $upload['error'];
            } elseif ($upload['path'] !== null) {
                $galleryPaths = [(string) $upload['path']];
                $newPaths[] = (string) $upload['path'];
            }
        }

        if ($isSubmit && $logoPath === '') {
            $errors['logo'] = 'Logo usaha wajib diunggah (JPG, PNG, atau WEBP).';
        }

        // Bukti pendukung.
        $evidencePath = (string) $base['supporting_evidence'];
        $evidenceFile = $files['evidence'] ?? null;

        if (is_array($evidenceFile) && (int) ($evidenceFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $upload = $this->evidence->store($evidenceFile, 'umkm_verification', false);

            if (!$upload['ok']) {
                $errors['evidence'] = (string) ($upload['error'] ?? 'Bukti pendukung tidak valid.');
            } elseif ($upload['path'] !== null) {
                $evidencePath = (string) $upload['path'];
            }
        }

        // Koordinat & wilayah (wajib saat kirim, opsional saat draft).
        $latitude = null;
        $longitude = null;
        $villageId = 0;
        $hasLat = $latRaw !== '';
        $hasLng = $lngRaw !== '';

        if ($isSubmit && (!$hasLat || !$hasLng)) {
            if (!$hasLat) {
                $errors['latitude'] = 'Latitude wajib diisi. Pilih lokasi usaha di peta.';
            }
            if (!$hasLng) {
                $errors['longitude'] = 'Longitude wajib diisi. Pilih lokasi usaha di peta.';
            }
        } elseif ($hasLat !== $hasLng) {
            $errors['location'] = 'Isi latitude dan longitude bersamaan, atau kosongkan keduanya.';
        } elseif ($hasLat && $hasLng) {
            if (!is_numeric($latRaw) || !is_numeric($lngRaw)) {
                $errors['location'] = 'Latitude dan longitude harus berupa angka yang valid.';
            } else {
                $latitude = (float) $latRaw;
                $longitude = (float) $lngRaw;

                if (!is_finite($latitude) || $latitude < -90.0 || $latitude > 90.0) {
                    $errors['latitude'] = 'Latitude harus berada pada rentang -90 sampai 90.';
                }

                if (!is_finite($longitude) || $longitude < -180.0 || $longitude > 180.0) {
                    $errors['longitude'] = 'Longitude harus berada pada rentang -180 sampai 180.';
                }

                if (!isset($errors['latitude']) && !isset($errors['longitude'])) {
                    $districtRow = $districtId > 0 ? District::find($districtId) : null;
                    $detected = $this->geo->districtForPoint($latitude, $longitude);

                    if ($detected === null) {
                        $errors['location'] = 'Lokasi usaha harus berada di dalam wilayah Kota Cilegon sesuai batas wilayah resmi.';
                    } elseif ($districtRow !== null && $detected['slug'] !== (string) $districtRow['slug']) {
                        $errors['district_id'] = 'Titik lokasi berada di Kecamatan ' . $detected['name']
                            . ', tidak sesuai dengan kecamatan yang dipilih (' . (string) $districtRow['name'] . ').';
                    } else {
                        $village = $this->geo->villageForPoint($latitude, $longitude);

                        if ($village !== null) {
                            $villageRow = Village::findBy('slug', (string) $village['slug']);

                            if ($villageRow !== null && (int) $villageRow['district_id'] === $districtId) {
                                $villageId = (int) $villageRow['id'];
                            }
                        }
                    }
                }
            }
        }

        if ($isSubmit && !$agreement) {
            $errors['agreement'] = 'Anda harus menyetujui ketentuan pendaftaran UMKM.';
        }

        // Validasi konten dan duplikasi hanya saat pengajuan dikirim.
        if ($isSubmit) {
            if ($this->containsForbiddenWord($name)) {
                $errors['name'] = 'Nama usaha mengandung kata yang tidak sesuai ketentuan platform.';
            }

            if ($description !== '' && $this->containsForbiddenWord($description)) {
                $errors['description'] = 'Deskripsi usaha mengandung kata yang tidak sesuai ketentuan platform.';
            }

            $ignoreId = $existing !== null ? (int) $existing['id'] : 0;

            if (!isset($errors['name']) && $name !== '' && $this->duplicateNameExists($name, $ignoreId)) {
                $errors['name'] = 'Nama usaha sudah terdaftar di direktori UMKM.';
            }

            if (!isset($errors['address']) && $address !== '' && $this->duplicateAddressExists($address, $ignoreId)) {
                $errors['address'] = 'Alamat usaha sudah digunakan oleh UMKM lain di direktori.';
            }
        }

        if ($errors !== []) {
            foreach ($newPaths as $path) {
                $this->images->delete($path);
            }

            $message = (string) reset($errors);

            return ['ok' => false, 'message' => $message, 'errors' => $errors, 'umkm_id' => $existing !== null ? (int) $existing['id'] : 0];
        }

        $now = gmdate('Y-m-d H:i:s');
        $proposed = [
            'name' => $name,
            'category_id' => $categoryId > 0 ? $categoryId : null,
            'description' => $description !== '' ? $description : null,
            'address' => $address !== '' ? $address : '',
            'district_id' => $districtId,
            'village_id' => $villageId > 0 ? $villageId : null,
            'latitude' => $latitude !== null ? number_format($latitude, 7, '.', '') : null,
            'longitude' => $longitude !== null ? number_format($longitude, 7, '.', '') : null,
            'logo' => $logoPath !== '' ? $logoPath : null,
            'gallery' => $galleryPaths,
            'opening_hours' => $openingHours !== '' ? $openingHours : null,
            'contact' => ($contact ?? '') !== '' ? $contact : null,
            'whatsapp' => ($whatsapp ?? '') !== '' ? $whatsapp : null,
            'owner_name' => $ownerName !== '' ? $ownerName : null,
            'supporting_evidence' => $evidencePath !== '' ? $evidencePath : null,
        ];

        try {
            if ($existing === null) {
                $slug = $this->uniqueSlug($name);
                $status = $isSubmit ? 'pending' : 'draft';
                $umkmId = Umkm::create([
                    'user_id' => $userId,
                    'category_id' => $proposed['category_id'],
                    'name' => $name,
                    'slug' => $slug,
                    'description' => $proposed['description'],
                    'address' => $proposed['address'],
                    'district_id' => $districtId,
                    'village_id' => $proposed['village_id'],
                    'latitude' => $proposed['latitude'],
                    'longitude' => $proposed['longitude'],
                    'logo' => $proposed['logo'],
                    'gallery' => $galleryPaths !== [] ? json_encode($galleryPaths, JSON_UNESCAPED_SLASHES) : null,
                    'opening_hours' => $proposed['opening_hours'],
                    'contact' => $proposed['contact'],
                    'whatsapp' => $proposed['whatsapp'],
                    'owner_name' => $proposed['owner_name'],
                    'supporting_evidence' => $proposed['supporting_evidence'],
                    'status' => 'inactive',
                    'verification_status' => $status,
                    'submitted_at' => $isSubmit ? $now : null,
                    'created_by' => $userId,
                ]);
            } else {
                $umkmId = (int) $existing['id'];

                if ($isApprovedProfile) {
                    // Jangan ubah data publik; simpan sebagai pengajuan revisi.
                    $snapshot = $this->buildSnapshot($proposed, $umkmId);
                    $this->insertVerification($umkmId, $userId, $snapshot, $now);
                    $this->notify(
                        $userId,
                        'umkm_submitted',
                        'Perubahan UMKM Dikirim',
                        'Perubahan data UMKM "' . $name . '" berhasil dikirim dan menunggu moderasi admin. Data publik belum berubah sampai disetujui.',
                        $umkmId,
                    );

                    return [
                        'ok' => true,
                        'message' => 'Perubahan data UMKM berhasil dikirim dan menunggu moderasi admin.',
                        'errors' => [],
                        'umkm_id' => $umkmId,
                    ];
                }

                $currentStatus = (string) ($existing['verification_status'] ?? 'draft');
                $newStatus = $isSubmit ? 'pending' : (in_array($currentStatus, ['draft', 'needs_revision', 'rejected'], true) ? $currentStatus : 'draft');
                $oldLogo = trim((string) ($existing['logo'] ?? ''));
                $oldGallery = $this->decodeGallery($existing['gallery'] ?? null);
                $oldEvidence = trim((string) ($existing['supporting_evidence'] ?? ''));

                Umkm::update($umkmId, [
                    'category_id' => $proposed['category_id'],
                    'name' => $name,
                    'description' => $proposed['description'],
                    'address' => $proposed['address'],
                    'district_id' => $districtId,
                    'village_id' => $proposed['village_id'],
                    'latitude' => $proposed['latitude'],
                    'longitude' => $proposed['longitude'],
                    'logo' => $proposed['logo'],
                    'gallery' => $galleryPaths !== [] ? json_encode($galleryPaths, JSON_UNESCAPED_SLASHES) : null,
                    'opening_hours' => $proposed['opening_hours'],
                    'contact' => $proposed['contact'],
                    'whatsapp' => $proposed['whatsapp'],
                    'owner_name' => $proposed['owner_name'],
                    'supporting_evidence' => $proposed['supporting_evidence'],
                    'status' => 'inactive',
                    'verification_status' => $newStatus,
                    'submitted_at' => $isSubmit ? $now : ($existing['submitted_at'] ?? null),
                ]);

                if ($isSubmit) {
                    $snapshot = $this->buildSnapshot($proposed, $umkmId);
                    $this->insertVerification($umkmId, $userId, $snapshot, $now);
                    $this->notify(
                        $userId,
                        'umkm_submitted',
                        'Pengajuan UMKM Dikirim',
                        'Pengajuan UMKM "' . $name . '" berhasil dikirim dan menunggu moderasi admin.',
                        $umkmId,
                    );
                }

                if ($oldLogo !== '' && $oldLogo !== (string) ($proposed['logo'] ?? '')) {
                    $this->images->delete($oldLogo);
                }

                foreach ($oldGallery as $path) {
                    if (!in_array($path, $galleryPaths, true)) {
                        $this->images->delete($path);
                    }
                }

                if ($oldEvidence !== '' && $oldEvidence !== $evidencePath) {
                    $this->evidence->delete($oldEvidence, 'umkm_verification');
                }
            }
        } catch (Throwable $exception) {
            foreach ($newPaths as $path) {
                $this->images->delete($path);
            }

            Logger::error('Gagal menyimpan pengajuan UMKM.', [
                'user_id' => $userId,
                'umkm_id' => $existing !== null ? (int) $existing['id'] : 0,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return ['ok' => false, 'message' => 'Pengajuan UMKM gagal disimpan. Silakan coba lagi.', 'errors' => [], 'umkm_id' => 0];
        }

        $message = $isSubmit
            ? 'Pengajuan UMKM berhasil dikirim dan menunggu moderasi admin.'
            : 'Draft UMKM berhasil disimpan.';

        return ['ok' => true, 'message' => $message, 'errors' => [], 'umkm_id' => $umkmId];
    }

    /**
     * Admin menandai pengajuan sedang diperiksa.
     *
     * @return array{ok: bool, message: string}
     */
    public function markUnderReview(int $verificationId, int $adminId): array
    {
        $verification = UmkmVerification::findDetailed($verificationId);

        if ($verification === null) {
            return ['ok' => false, 'message' => 'Pengajuan UMKM tidak ditemukan.'];
        }

        if ((string) $verification['status'] !== 'pending') {
            return ['ok' => false, 'message' => 'Pengajuan ini tidak berada pada status menunggu moderasi.'];
        }

        $now = gmdate('Y-m-d H:i:s');
        $umkmId = (int) $verification['umkm_id'];

        try {
            Database::transaction(static function () use ($verificationId, $adminId, $now, $umkmId, $verification): void {
                Database::execute(
                    "UPDATE umkm_verifications SET status = 'under_review', reviewed_by = ?, reviewed_at = ? WHERE id = ? AND status = 'pending'",
                    [$adminId, $now, $verificationId],
                );

                if ((string) ($verification['umkm_verification_status'] ?? '') !== 'approved') {
                    Umkm::update($umkmId, ['verification_status' => 'under_review', 'reviewed_at' => $now]);
                }
            });

            $this->notify(
                (int) $verification['umkm_user_id'],
                'umkm_under_review',
                'Pengajuan UMKM Sedang Diperiksa',
                'Pengajuan UMKM "' . (string) $verification['umkm_name'] . '" sedang diperiksa oleh admin.',
                $umkmId,
            );

            return ['ok' => true, 'message' => 'Pengajuan ditandai sedang diperiksa.'];
        } catch (Throwable $exception) {
            Logger::error('Gagal menandai pengajuan UMKM sedang diperiksa.', [
                'verification_id' => $verificationId,
                'message' => $exception->getMessage(),
            ]);

            return ['ok' => false, 'message' => 'Status pengajuan gagal diperbarui.'];
        }
    }

    /**
     * Admin menyetujui pengajuan / revisi dan menerapkan snapshot ke profil.
     *
     * @return array{ok: bool, message: string}
     */
    public function approve(int $verificationId, int $adminId, string $note = ''): array
    {
        $verification = UmkmVerification::findDetailed($verificationId);

        if ($verification === null) {
            return ['ok' => false, 'message' => 'Pengajuan UMKM tidak ditemukan.'];
        }

        if (!in_array((string) $verification['status'], ['pending', 'under_review'], true)) {
            return ['ok' => false, 'message' => 'Pengajuan ini sudah ditinjau sebelumnya.'];
        }

        $note = trim($note);

        if (mb_strlen($note) > 1000) {
            return ['ok' => false, 'message' => 'Catatan admin maksimal 1000 karakter.'];
        }

        $snapshot = $this->decodeSnapshot($verification['submitted_data'] ?? null);

        if ($snapshot === []) {
            return ['ok' => false, 'message' => 'Data pengajuan tidak dapat dibaca.'];
        }

        $umkmId = (int) $verification['umkm_id'];
        $profile = Umkm::find($umkmId);

        if ($profile === null) {
            return ['ok' => false, 'message' => 'Profil UMKM tidak ditemukan.'];
        }

        $now = gmdate('Y-m-d H:i:s');
        $oldLogo = trim((string) ($profile['logo'] ?? ''));
        $oldGallery = $this->decodeGallery($profile['gallery'] ?? null);
        $oldEvidence = trim((string) ($profile['supporting_evidence'] ?? ''));

        $newLogo = array_key_exists('logo', $snapshot) ? trim((string) ($snapshot['logo'] ?? '')) : $oldLogo;
        $gallery = array_key_exists('gallery', $snapshot) && is_array($snapshot['gallery'])
            ? array_values(array_filter($snapshot['gallery'], 'is_string'))
            : $oldGallery;
        $newEvidence = array_key_exists('supporting_evidence', $snapshot)
            ? trim((string) ($snapshot['supporting_evidence'] ?? ''))
            : $oldEvidence;

        $categoryId = (int) ($snapshot['category_id'] ?? $profile['category_id'] ?? 0);
        $districtId = (int) ($snapshot['district_id'] ?? $profile['district_id'] ?? 0);
        $villageId = (int) ($snapshot['village_id'] ?? $profile['village_id'] ?? 0);

        $update = [
            'category_id' => $categoryId > 0 ? $categoryId : null,
            'name' => (string) ($snapshot['name'] ?? $profile['name'] ?? ''),
            'description' => ($snapshot['description'] ?? '') !== '' ? (string) $snapshot['description'] : null,
            'address' => (string) ($snapshot['address'] ?? $profile['address'] ?? ''),
            'district_id' => $districtId > 0 ? $districtId : (int) $profile['district_id'],
            'village_id' => $villageId > 0 ? $villageId : null,
            'latitude' => ($snapshot['latitude'] ?? null) !== null && $snapshot['latitude'] !== '' ? (string) $snapshot['latitude'] : null,
            'longitude' => ($snapshot['longitude'] ?? null) !== null && $snapshot['longitude'] !== '' ? (string) $snapshot['longitude'] : null,
            'logo' => $newLogo !== '' ? $newLogo : null,
            'gallery' => $gallery !== [] ? json_encode($gallery, JSON_UNESCAPED_SLASHES) : null,
            'opening_hours' => ($snapshot['opening_hours'] ?? '') !== '' ? (string) $snapshot['opening_hours'] : null,
            'contact' => ($snapshot['contact'] ?? '') !== '' ? (string) $snapshot['contact'] : null,
            'whatsapp' => ($snapshot['whatsapp'] ?? '') !== '' ? (string) $snapshot['whatsapp'] : null,
            'owner_name' => ($snapshot['owner_name'] ?? '') !== '' ? (string) $snapshot['owner_name'] : null,
            'supporting_evidence' => $newEvidence !== '' ? $newEvidence : null,
            'status' => 'active',
            'verification_status' => 'approved',
            'verified_at' => $now,
            'verified_by' => $adminId,
            'reviewed_at' => $now,
        ];

        try {
            Database::transaction(static function () use ($verificationId, $adminId, $note, $now, $umkmId, $update): void {
                $updated = Database::execute(
                    "UPDATE umkm_verifications
                     SET status = 'approved', reviewed_by = ?, review_note = ?, reviewed_at = ?
                     WHERE id = ? AND status IN ('pending', 'under_review')",
                    [$adminId, $note !== '' ? $note : null, $now, $verificationId],
                );

                if ($updated < 1) {
                    throw new \RuntimeException('Status pengajuan sudah berubah.');
                }

                Umkm::update($umkmId, $update);
            });

            if ($oldLogo !== '' && $oldLogo !== $newLogo) {
                $this->images->delete($oldLogo);
            }

            foreach ($oldGallery as $path) {
                if (!in_array($path, $gallery, true)) {
                    $this->images->delete($path);
                }
            }

            if ($oldEvidence !== '' && $oldEvidence !== $newEvidence) {
                $this->evidence->delete($oldEvidence, 'umkm_verification');
            }

            $this->notify(
                (int) $verification['umkm_user_id'],
                'umkm_approved',
                'Pengajuan UMKM Disetujui',
                'UMKM "' . (string) $update['name'] . '" telah disetujui dan sekarang tampil di direktori UMKM Cilegon.'
                    . ($note !== '' ? ' Catatan admin: ' . $note : ''),
                $umkmId,
            );

            return ['ok' => true, 'message' => 'Pengajuan UMKM disetujui.'];
        } catch (Throwable $exception) {
            Logger::error('Gagal menyetujui pengajuan UMKM.', [
                'verification_id' => $verificationId,
                'message' => $exception->getMessage(),
            ]);

            return ['ok' => false, 'message' => 'Pengajuan gagal disetujui. Silakan coba lagi.'];
        }
    }

    /**
     * Admin meminta perbaikan data dengan catatan wajib.
     *
     * @return array{ok: bool, message: string}
     */
    public function requestRevision(int $verificationId, int $adminId, string $note): array
    {
        $verification = UmkmVerification::findDetailed($verificationId);

        if ($verification === null) {
            return ['ok' => false, 'message' => 'Pengajuan UMKM tidak ditemukan.'];
        }

        if (!in_array((string) $verification['status'], ['pending', 'under_review'], true)) {
            return ['ok' => false, 'message' => 'Pengajuan ini sudah ditinjau sebelumnya.'];
        }

        $note = trim($note);

        if (mb_strlen($note) < 5) {
            return ['ok' => false, 'message' => 'Catatan perbaikan minimal 5 karakter.'];
        }

        if (mb_strlen($note) > 1000) {
            return ['ok' => false, 'message' => 'Catatan perbaikan maksimal 1000 karakter.'];
        }

        $now = gmdate('Y-m-d H:i:s');
        $umkmId = (int) $verification['umkm_id'];

        try {
            Database::transaction(static function () use ($verificationId, $adminId, $note, $now, $umkmId, $verification): void {
                $updated = Database::execute(
                    "UPDATE umkm_verifications
                     SET status = 'needs_revision', reviewed_by = ?, review_note = ?, reviewed_at = ?
                     WHERE id = ? AND status IN ('pending', 'under_review')",
                    [$adminId, $note, $now, $verificationId],
                );

                if ($updated < 1) {
                    throw new \RuntimeException('Status pengajuan sudah berubah.');
                }

                if ((string) ($verification['umkm_verification_status'] ?? '') !== 'approved') {
                    Umkm::update($umkmId, ['verification_status' => 'needs_revision', 'reviewed_at' => $now]);
                }
            });

            $this->notify(
                (int) $verification['umkm_user_id'],
                'umkm_needs_revision',
                'Pengajuan UMKM Membutuhkan Perbaikan',
                'Pengajuan UMKM "' . (string) $verification['umkm_name'] . '" membutuhkan perbaikan. Catatan admin: ' . $note,
                $umkmId,
            );

            return ['ok' => true, 'message' => 'Permintaan perbaikan dikirim ke pengguna.'];
        } catch (Throwable $exception) {
            Logger::error('Gagal meminta perbaikan pengajuan UMKM.', [
                'verification_id' => $verificationId,
                'message' => $exception->getMessage(),
            ]);

            return ['ok' => false, 'message' => 'Permintaan perbaikan gagal dikirim.'];
        }
    }

    /**
     * Admin menolak pengajuan dengan alasan wajib.
     *
     * @return array{ok: bool, message: string}
     */
    public function reject(int $verificationId, int $adminId, string $note): array
    {
        $verification = UmkmVerification::findDetailed($verificationId);

        if ($verification === null) {
            return ['ok' => false, 'message' => 'Pengajuan UMKM tidak ditemukan.'];
        }

        if (!in_array((string) $verification['status'], ['pending', 'under_review'], true)) {
            return ['ok' => false, 'message' => 'Pengajuan ini sudah ditinjau sebelumnya.'];
        }

        $note = trim($note);

        if (mb_strlen($note) < 5) {
            return ['ok' => false, 'message' => 'Alasan penolakan minimal 5 karakter.'];
        }

        if (mb_strlen($note) > 1000) {
            return ['ok' => false, 'message' => 'Alasan penolakan maksimal 1000 karakter.'];
        }

        $now = gmdate('Y-m-d H:i:s');
        $umkmId = (int) $verification['umkm_id'];

        try {
            Database::transaction(static function () use ($verificationId, $adminId, $note, $now, $umkmId, $verification): void {
                $updated = Database::execute(
                    "UPDATE umkm_verifications
                     SET status = 'rejected', reviewed_by = ?, review_note = ?, reviewed_at = ?
                     WHERE id = ? AND status IN ('pending', 'under_review')",
                    [$adminId, $note, $now, $verificationId],
                );

                if ($updated < 1) {
                    throw new \RuntimeException('Status pengajuan sudah berubah.');
                }

                if ((string) ($verification['umkm_verification_status'] ?? '') !== 'approved') {
                    Umkm::update($umkmId, ['verification_status' => 'rejected', 'status' => 'inactive', 'reviewed_at' => $now]);
                }
            });

            $this->notify(
                (int) $verification['umkm_user_id'],
                'umkm_rejected',
                'Pengajuan UMKM Ditolak',
                'Pengajuan UMKM "' . (string) $verification['umkm_name'] . '" ditolak. Alasan: ' . $note,
                $umkmId,
            );

            return ['ok' => true, 'message' => 'Pengajuan UMKM ditolak.'];
        } catch (Throwable $exception) {
            Logger::error('Gagal menolak pengajuan UMKM.', [
                'verification_id' => $verificationId,
                'message' => $exception->getMessage(),
            ]);

            return ['ok' => false, 'message' => 'Pengajuan gagal ditolak.'];
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function decodeSnapshot(mixed $raw): array
    {
        if (!is_string($raw) || trim($raw) === '') {
            return [];
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @return array<int, string>
     */
    public function decodeGallery(mixed $raw): array
    {
        if (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);

            if (is_array($decoded)) {
                return array_values(array_filter($decoded, static fn (mixed $item): bool => is_string($item) && trim($item) !== ''));
            }
        }

        if (is_array($raw)) {
            return array_values(array_filter($raw, static fn (mixed $item): bool => is_string($item) && trim($item) !== ''));
        }

        return [];
    }

    /**
     * @param array<string, mixed> $proposed
     * @return array<string, mixed>
     */
    private function buildSnapshot(array $proposed, int $umkmId): array
    {
        $category = (int) ($proposed['category_id'] ?? 0) > 0 ? UmkmCategory::find((int) $proposed['category_id']) : null;
        $district = (int) ($proposed['district_id'] ?? 0) > 0 ? District::find((int) $proposed['district_id']) : null;
        $village = (int) ($proposed['village_id'] ?? 0) > 0 ? Village::find((int) $proposed['village_id']) : null;

        return [
            'umkm_id' => $umkmId,
            'name' => (string) ($proposed['name'] ?? ''),
            'category_id' => $proposed['category_id'] ?? null,
            'category_name' => (string) ($category['name'] ?? ''),
            'description' => (string) ($proposed['description'] ?? ''),
            'address' => (string) ($proposed['address'] ?? ''),
            'district_id' => $proposed['district_id'] ?? null,
            'district_name' => (string) ($district['name'] ?? ''),
            'village_id' => $proposed['village_id'] ?? null,
            'village_name' => (string) ($village['name'] ?? ''),
            'latitude' => $proposed['latitude'] ?? null,
            'longitude' => $proposed['longitude'] ?? null,
            'logo' => $proposed['logo'] ?? null,
            'gallery' => $proposed['gallery'] ?? [],
            'opening_hours' => (string) ($proposed['opening_hours'] ?? ''),
            'contact' => (string) ($proposed['contact'] ?? ''),
            'whatsapp' => (string) ($proposed['whatsapp'] ?? ''),
            'owner_name' => (string) ($proposed['owner_name'] ?? ''),
            'supporting_evidence' => (string) ($proposed['supporting_evidence'] ?? ''),
        ];
    }

    /**
     * @param array<string, mixed> $snapshot
     */
    private function insertVerification(int $umkmId, int $userId, array $snapshot, string $now): void
    {
        UmkmVerification::create([
            'umkm_id' => $umkmId,
            'submitted_by' => $userId,
            'status' => 'pending',
            'submitted_data' => json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'submitted_at' => $now,
        ]);
    }

    private function normalizePhone(string $raw): ?string
    {
        if ($raw === '') {
            return null;
        }

        if (preg_match('/^\+?[0-9][0-9\-\s()]{7,18}$/', $raw) !== 1) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $raw) ?? '';

        if (strlen($digits) < 9 || strlen($digits) > 15) {
            return null;
        }

        return $digits;
    }

    private function duplicateNameExists(string $name, int $ignoreId): bool
    {
        $row = Database::selectOne(
            "SELECT id FROM umkm_profiles
             WHERE id <> ? AND LOWER(TRIM(name)) = LOWER(?)
               AND verification_status NOT IN ('draft', 'rejected')
             LIMIT 1",
            [$ignoreId, $name],
        );

        return $row !== null;
    }

    private function duplicateAddressExists(string $address, int $ignoreId): bool
    {
        $row = Database::selectOne(
            "SELECT id FROM umkm_profiles
             WHERE id <> ? AND LOWER(TRIM(address)) = LOWER(?)
               AND verification_status NOT IN ('draft', 'rejected')
             LIMIT 1",
            [$ignoreId, $address],
        );

        return $row !== null;
    }

    private function containsForbiddenWord(string $text): bool
    {
        if ($text === '') {
            return false;
        }

        $normalized = ' ' . trim((string) preg_replace('/[^a-z0-9]+/', ' ', strtolower($text))) . ' ';

        foreach (ForbiddenWord::allForMatching() as $word) {
            $phrase = trim((string) ($word['normalized'] ?? ''));

            if ($phrase === '') {
                $phrase = ContentModerationService::normalizePhrase((string) ($word['phrase'] ?? ''));
            }

            if ($phrase !== '' && str_contains($normalized, ' ' . $phrase . ' ')) {
                return true;
            }
        }

        return false;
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

    private function notify(int $userId, string $type, string $title, string $message, int $umkmId): void
    {
        try {
            Notification::create([
                'user_id' => $userId,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'related_id' => $umkmId,
            ]);
        } catch (Throwable $exception) {
            Logger::error('Gagal membuat notifikasi pengajuan UMKM.', [
                'user_id' => $userId,
                'type' => $type,
                'message' => $exception->getMessage(),
            ]);
        }
    }
}
