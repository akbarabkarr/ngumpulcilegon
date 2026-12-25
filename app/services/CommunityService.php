<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Models\Community;
use App\Models\CommunityAnnouncement;
use App\Models\CommunityCategory;
use App\Models\CommunityMember;
use App\Models\CommunityVerification;
use App\Models\District;
use App\Models\Notification;
use Throwable;

/**
 * Direktori komunitas: direktori publik, pengelolaan, keanggotaan,
 * pengumuman, dan verifikasi admin.
 */
final class CommunityService
{
    public const PER_PAGE = 9;

    public const SOCIAL_PLATFORMS = [
        'instagram' => ['label' => 'Instagram', 'icon' => 'instagram', 'placeholder' => '@namakomunitas'],
        'facebook' => ['label' => 'Facebook', 'icon' => 'facebook', 'placeholder' => 'namahalaman atau URL'],
        'tiktok' => ['label' => 'TikTok', 'icon' => 'music-2', 'placeholder' => '@namakomunitas'],
        'youtube' => ['label' => 'YouTube', 'icon' => 'youtube', 'placeholder' => '@channel atau URL'],
        'x' => ['label' => 'X', 'icon' => 'at-sign', 'placeholder' => '@namakomunitas'],
        'website' => ['label' => 'Website', 'icon' => 'globe', 'placeholder' => 'https://contoh.com'],
    ];

    private CommunityUploadService $uploads;

    private EvidenceUploadService $evidence;

    public function __construct(?CommunityUploadService $uploads = null, ?EvidenceUploadService $evidence = null)
    {
        $this->uploads = $uploads ?? new CommunityUploadService();
        $this->evidence = $evidence ?? new EvidenceUploadService();
    }

    /**
     * @return array<string, array{label: string, variant: string, icon: string, hint: string}>
     */
    public static function verificationMeta(): array
    {
        return [
            'unverified' => [
                'label' => 'Belum Terverifikasi',
                'variant' => 'neutral',
                'icon' => 'shield',
                'hint' => 'Ajukan verifikasi agar badge terverifikasi tampil di direktori.',
            ],
            'pending' => [
                'label' => 'Menunggu Verifikasi',
                'variant' => 'warning',
                'icon' => 'clock',
                'hint' => 'Pengajuan verifikasi sedang ditinjau admin.',
            ],
            'approved' => [
                'label' => 'Terverifikasi',
                'variant' => 'success',
                'icon' => 'shield-check',
                'hint' => 'Komunitas telah diverifikasi oleh admin.',
            ],
            'rejected' => [
                'label' => 'Ditolak',
                'variant' => 'danger',
                'icon' => 'shield-x',
                'hint' => 'Pengajuan ditolak. Periksa catatan admin lalu ajukan ulang.',
            ],
        ];
    }

    /**
     * @return array<string, array{label: string, variant: string, icon: string}>
     */
    public static function submissionMeta(): array
    {
        return [
            'pending' => ['label' => 'Menunggu Tinjauan', 'variant' => 'warning', 'icon' => 'clock'],
            'approved' => ['label' => 'Disetujui', 'variant' => 'success', 'icon' => 'shield-check'],
            'rejected' => ['label' => 'Ditolak', 'variant' => 'danger', 'icon' => 'shield-x'],
        ];
    }

    /**
     * @return array<string, array{label: string, variant: string, icon: string}>
     */
    public static function memberStatusMeta(): array
    {
        return [
            'pending' => ['label' => 'Menunggu Persetujuan', 'variant' => 'warning', 'icon' => 'clock'],
            'approved' => ['label' => 'Anggota Aktif', 'variant' => 'success', 'icon' => 'check-circle-2'],
            'rejected' => ['label' => 'Ditolak', 'variant' => 'danger', 'icon' => 'x-circle'],
            'cancelled' => ['label' => 'Dibatalkan', 'variant' => 'neutral', 'icon' => 'ban'],
        ];
    }

    /**
     * @param array<string, mixed> $query
     * @return array<string, mixed>
     */
    public function directory(array $query): array
    {
        $filters = [
            'q' => trim((string) ($query['q'] ?? '')),
            'category' => trim((string) ($query['category'] ?? '')),
            'district' => trim((string) ($query['district'] ?? '')),
            'verification' => trim((string) ($query['verification'] ?? '')),
        ];

        if (mb_strlen($filters['q']) > 100) {
            $filters['q'] = mb_substr($filters['q'], 0, 100);
        }

        if (!in_array($filters['verification'], ['', 'verified', 'unverified'], true)) {
            $filters['verification'] = '';
        }

        $page = max(1, (int) ($query['page'] ?? 1));
        $total = Community::countActive($filters);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));

        if ($page > $pages) {
            $page = $pages;
        }

        $items = $total > 0
            ? Community::searchActive($filters, self::PER_PAGE, ($page - 1) * self::PER_PAGE)
            : [];

        $categories = CommunityCategory::activeWithCounts();
        $districts = Database::select(
            "SELECT d.id, d.name, d.slug,
                    (SELECT COUNT(*) FROM communities c WHERE c.district_id = d.id AND c.status = 'active') AS communities_count
             FROM districts d
             ORDER BY d.name ASC",
        );

        return [
            'filters' => $filters,
            'items' => $items,
            'featured' => Community::featured(3),
            'options' => [
                'categories' => $categories,
                'districts' => $districts,
            ],
            'stats' => Community::directoryStats(),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'perPage' => self::PER_PAGE,
            'hasActiveFilters' => $filters['q'] !== '' || $filters['category'] !== '' || $filters['district'] !== '' || $filters['verification'] !== '',
        ];
    }

    /**
     * Data lengkap halaman detail komunitas untuk pengguna yang sedang masuk.
     *
     * @return array<string, mixed>
     */
    public function detailData(array $community, int $viewerId): array
    {
        $communityId = (int) $community['id'];
        $isManager = Community::isManager($communityId, $viewerId);

        EventManagementService::syncLifecycle();
        $events = array_map(
            static fn (array $row): array => (new EventService())->present($row),
            Community::eventsForCommunity($communityId, 18),
        );

        $data = [
            'membership' => CommunityMember::findForUserCommunity($viewerId, $communityId),
            'members' => CommunityMember::approvedMembers($communityId, 200),
            'events' => $events,
            'announcements' => CommunityAnnouncement::forCommunity($communityId, 20),
            'isManager' => $isManager,
            'isPrimaryManager' => (int) $community['manager_id'] === $viewerId,
            'pendingMembersCount' => 0,
            'pendingMembers' => [],
            'verificationHistory' => [],
            'latestVerification' => null,
        ];

        if ($isManager) {
            $pending = CommunityMember::pendingMembers($communityId);
            $data['pendingMembers'] = $pending;
            $data['pendingMembersCount'] = count($pending);
            $data['verificationHistory'] = CommunityVerification::forCommunity($communityId, 10);
            $data['latestVerification'] = CommunityVerification::latestForCommunity($communityId);
        }

        return $data;
    }

    /**
     * @param array<string, mixed> $input
     * @return array{ok: bool, message: string, errors: array<string, string>, id: ?int, slug: ?string}
     */
    public function createCommunity(int $userId, array $input, ?array $logoFile, ?array $coverFile): array
    {
        $validated = $this->validateCommunity($input, null);

        if ($validated['errors'] !== []) {
            return ['ok' => false, 'message' => 'Periksa kembali data komunitas.', 'errors' => $validated['errors'], 'id' => null, 'slug' => null];
        }

        $logo = $this->uploads->store($logoFile, 'logo', 'Logo komunitas');
        $cover = $this->uploads->store($coverFile, 'cover', 'Gambar sampul');

        $errors = [];

        if (!$logo['ok']) {
            $errors['logo'] = (string) $logo['error'];
        }

        if (!$cover['ok']) {
            $errors['cover'] = (string) $cover['error'];
        }

        if ($errors !== []) {
            if (!empty($logo['path'])) {
                $this->uploads->delete((string) $logo['path'], 'logo');
            }

            if (!empty($cover['path'])) {
                $this->uploads->delete((string) $cover['path'], 'cover');
            }

            return ['ok' => false, 'message' => (string) reset($errors), 'errors' => $errors, 'id' => null, 'slug' => null];
        }

        $data = $validated['data'];
        $data['manager_id'] = $userId;
        $data['slug'] = $this->uniqueSlug((string) $data['name']);
        $data['logo'] = $logo['path'];
        $data['cover'] = $cover['path'];
        $data['verification_status'] = 'unverified';
        $data['status'] = 'active';
        $now = gmdate('Y-m-d H:i:s');

        try {
            $id = Database::transaction(static function () use ($data, $userId, $now): int {
                $communityId = Community::create($data);

                CommunityMember::create([
                    'community_id' => $communityId,
                    'user_id' => $userId,
                    'role' => 'manager',
                    'status' => 'approved',
                    'reviewed_by' => $userId,
                    'reviewed_at' => $now,
                    'joined_at' => $now,
                ]);

                // Siapkan kanal diskusi umum untuk tahap chat berikutnya.
                Database::execute(
                    'INSERT INTO community_discussion_channels (community_id, name, slug, description, status)
                     VALUES (?, ?, ?, ?, ?)',
                    [$communityId, 'Umum', 'umum', 'Ruang diskusi umum komunitas.', 'active'],
                );

                return $communityId;
            });
        } catch (Throwable $exception) {
            if ($logo['path'] !== null) {
                $this->uploads->delete((string) $logo['path'], 'logo');
            }

            if ($cover['path'] !== null) {
                $this->uploads->delete((string) $cover['path'], 'cover');
            }

            Logger::error('Gagal membuat komunitas.', [
                'user_id' => $userId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return ['ok' => false, 'message' => 'Komunitas gagal dibuat. Silakan coba lagi.', 'errors' => [], 'id' => null, 'slug' => null];
        }

        return [
            'ok' => true,
            'message' => 'Komunitas berhasil dibuat. Anda ditetapkan sebagai pengelola utama.',
            'errors' => [],
            'id' => $id,
            'slug' => (string) $data['slug'],
        ];
    }

    /**
     * @param array<string, mixed> $community
     * @param array<string, mixed> $input
     * @return array{ok: bool, message: string, errors: array<string, string>}
     */
    public function updateCommunity(array $community, array $input, ?array $logoFile, ?array $coverFile, bool $removeLogo, bool $removeCover): array
    {
        $communityId = (int) $community['id'];
        $validated = $this->validateCommunity($input, $communityId);

        if ($validated['errors'] !== []) {
            return ['ok' => false, 'message' => 'Periksa kembali data komunitas.', 'errors' => $validated['errors']];
        }

        $logo = $this->uploads->store($logoFile, 'logo', 'Logo komunitas');
        $cover = $this->uploads->store($coverFile, 'cover', 'Gambar sampul');
        $errors = [];

        if (!$logo['ok']) {
            $errors['logo'] = (string) $logo['error'];
        }

        if (!$cover['ok']) {
            $errors['cover'] = (string) $cover['error'];
        }

        if ($errors !== []) {
            if ($logo['path'] !== null) {
                $this->uploads->delete((string) $logo['path'], 'logo');
            }

            if ($cover['path'] !== null) {
                $this->uploads->delete((string) $cover['path'], 'cover');
            }

            return ['ok' => false, 'message' => (string) reset($errors), 'errors' => $errors];
        }

        $data = $validated['data'];
        $oldLogo = (string) ($community['logo'] ?? '');
        $oldCover = (string) ($community['cover'] ?? '');

        if ($logo['path'] !== null) {
            $data['logo'] = $logo['path'];
        } elseif ($removeLogo) {
            $data['logo'] = null;
        }

        if ($cover['path'] !== null) {
            $data['cover'] = $cover['path'];
        } elseif ($removeCover) {
            $data['cover'] = null;
        }

        try {
            Community::update($communityId, $data);
        } catch (Throwable $exception) {
            if ($logo['path'] !== null) {
                $this->uploads->delete((string) $logo['path'], 'logo');
            }

            if ($cover['path'] !== null) {
                $this->uploads->delete((string) $cover['path'], 'cover');
            }

            Logger::error('Gagal memperbarui komunitas.', [
                'community_id' => $communityId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return ['ok' => false, 'message' => 'Perubahan komunitas gagal disimpan. Silakan coba lagi.', 'errors' => []];
        }

        if ($logo['path'] !== null || $removeLogo) {
            $this->uploads->delete($oldLogo, 'logo');
        }

        if ($cover['path'] !== null || $removeCover) {
            $this->uploads->delete($oldCover, 'cover');
        }

        return ['ok' => true, 'message' => 'Informasi komunitas berhasil diperbarui.', 'errors' => []];
    }

    /**
     * @param array<string, mixed> $input
     * @return array{data: array<string, mixed>, errors: array<string, string>}
     */
    private function validateCommunity(array $input, ?int $ignoreId): array
    {
        $text = static function (mixed $value): string {
            if (!is_scalar($value)) {
                return '';
            }

            return trim(preg_replace('/\s+/u', ' ', (string) $value) ?? '');
        };

        $errors = [];
        $name = $text($input['name'] ?? '');
        $shortDescription = $text($input['short_description'] ?? '');
        $description = trim((string) ($input['description'] ?? ''));
        $activityLocation = $text($input['activity_location'] ?? '');
        $contact = $text($input['contact'] ?? '');
        $membershipInfo = trim((string) ($input['membership_info'] ?? ''));
        $categoryRaw = trim((string) ($input['category_id'] ?? ''));
        $districtRaw = trim((string) ($input['district_id'] ?? ''));
        $foundedRaw = trim((string) ($input['founded_year'] ?? ''));
        $maxYear = (int) gmdate('Y') + 1;

        if ($name === '') {
            $errors['name'] = 'Nama komunitas wajib diisi.';
        } elseif (preg_match('/[\x00-\x1F\x7F]/u', $name) === 1) {
            $errors['name'] = 'Nama komunitas mengandung karakter yang tidak diizinkan.';
        } elseif (mb_strlen($name) < 3 || mb_strlen($name) > 150) {
            $errors['name'] = 'Nama komunitas harus 3 sampai 150 karakter.';
        } else {
            $duplicate = Database::selectOne(
                'SELECT id FROM communities WHERE LOWER(name) = LOWER(?) AND id <> ? LIMIT 1',
                [$name, $ignoreId ?? 0],
            );

            if ($duplicate !== null) {
                $errors['name'] = 'Nama komunitas sudah digunakan.';
            }
        }

        $categoryId = ctype_digit($categoryRaw) ? (int) $categoryRaw : 0;

        if ($categoryId < 1 || !CommunityCategory::isActiveId($categoryId)) {
            $errors['category_id'] = 'Pilih kategori komunitas yang valid.';
        }

        $districtId = ctype_digit($districtRaw) ? (int) $districtRaw : 0;

        if ($districtId < 1 || District::find($districtId) === null) {
            $errors['district_id'] = 'Pilih kecamatan yang valid di Kota Cilegon.';
        }

        if ($shortDescription === '') {
            $errors['short_description'] = 'Deskripsi singkat wajib diisi.';
        } elseif (preg_match('/[\x00-\x1F\x7F]/u', $shortDescription) === 1) {
            $errors['short_description'] = 'Deskripsi singkat mengandung karakter yang tidak diizinkan.';
        } elseif (mb_strlen($shortDescription) < 10 || mb_strlen($shortDescription) > 255) {
            $errors['short_description'] = 'Deskripsi singkat harus 10 sampai 255 karakter.';
        }

        if ($description === '') {
            $errors['description'] = 'Deskripsi komunitas wajib diisi.';
        } elseif (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', $description) === 1) {
            $errors['description'] = 'Deskripsi mengandung karakter yang tidak diizinkan.';
        } elseif (mb_strlen($description) < 20 || mb_strlen($description) > 5000) {
            $errors['description'] = 'Deskripsi komunitas harus 20 sampai 5000 karakter.';
        }

        $foundedYear = null;

        if ($foundedRaw !== '') {
            if (!ctype_digit($foundedRaw) || (int) $foundedRaw < 1900 || (int) $foundedRaw > $maxYear) {
                $errors['founded_year'] = 'Tahun berdiri harus antara 1900 dan ' . $maxYear . '.';
            } else {
                $foundedYear = (int) $foundedRaw;
            }
        }

        if (mb_strlen($activityLocation) > 255) {
            $errors['activity_location'] = 'Lokasi kegiatan maksimal 255 karakter.';
        }

        if ($contact === '') {
            $errors['contact'] = 'Kontak komunitas wajib diisi.';
        } elseif (preg_match('/[\x00-\x1F\x7F]/u', $contact) === 1) {
            $errors['contact'] = 'Kontak mengandung karakter yang tidak diizinkan.';
        } elseif (mb_strlen($contact) < 5 || mb_strlen($contact) > 150) {
            $errors['contact'] = 'Kontak harus 5 sampai 150 karakter.';
        }

        if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', $membershipInfo) === 1) {
            $errors['membership_info'] = 'Informasi keanggotaan mengandung karakter yang tidak diizinkan.';
        } elseif (mb_strlen($membershipInfo) > 2000) {
            $errors['membership_info'] = 'Informasi keanggotaan maksimal 2000 karakter.';
        }

        $rawSocial = is_array($input['social'] ?? null) ? $input['social'] : [];
        $social = [];

        foreach (self::SOCIAL_PLATFORMS as $platform => $meta) {
            $raw = isset($rawSocial[$platform]) && is_scalar($rawSocial[$platform]) ? trim((string) $rawSocial[$platform]) : '';

            if ($raw === '') {
                continue;
            }

            if (preg_match('/[\x00-\x1F\x7F]/u', $raw) === 1 || mb_strlen($raw) > 255) {
                $errors['social_' . $platform] = $meta['label'] . ' tidak valid (maksimal 255 karakter).';
                continue;
            }

            $normalized = $this->normalizeSocial($platform, $raw);

            if ($normalized === null) {
                $errors['social_' . $platform] = 'Format ' . $meta['label'] . ' tidak valid.';
                continue;
            }

            $social[$platform] = $normalized;
        }

        return [
            'data' => [
                'name' => $name,
                'category_id' => $categoryId,
                'district_id' => $districtId,
                'short_description' => $shortDescription,
                'description' => $description,
                'founded_year' => $foundedYear,
                'activity_location' => $activityLocation !== '' ? $activityLocation : null,
                'contact' => $contact,
                'social_media' => $social !== [] ? json_encode($social, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                'membership_info' => $membershipInfo !== '' ? $membershipInfo : null,
            ],
            'errors' => $errors,
        ];
    }

    private function normalizeSocial(string $platform, string $raw): ?string
    {
        if (preg_match('~^https?://~i', $raw) === 1) {
            $url = filter_var($raw, FILTER_VALIDATE_URL);

            if ($url === false) {
                return null;
            }

            $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
            $host = (string) parse_url($url, PHP_URL_HOST);

            return in_array($scheme, ['http', 'https'], true) && str_contains($host, '.') ? $url : null;
        }

        if ($platform === 'website') {
            $url = 'https://' . ltrim($raw, '/');

            if (filter_var($url, FILTER_VALIDATE_URL) === false || !str_contains((string) parse_url($url, PHP_URL_HOST), '.')) {
                return null;
            }

            return $url;
        }

        $handle = ltrim($raw, '@');

        if (preg_match('/^[A-Za-z0-9._-]{1,60}$/', $handle) !== 1) {
            return null;
        }

        return match ($platform) {
            'instagram' => 'https://instagram.com/' . $handle,
            'facebook' => 'https://facebook.com/' . $handle,
            'tiktok' => 'https://tiktok.com/@' . $handle,
            'youtube' => 'https://youtube.com/@' . $handle,
            'x' => 'https://x.com/' . $handle,
            default => null,
        };
    }

    private function uniqueSlug(string $name): string
    {
        $base = strtolower($name);
        $base = preg_replace('/[^a-z0-9]+/', '-', $base) ?? '';
        $base = trim($base, '-');
        $base = $base !== '' ? $base : 'komunitas';
        $base = substr($base, 0, 150);
        $slug = $base;
        $suffix = 2;

        while (Community::slugExists($slug)) {
            $slug = substr($base, 0, 140) . '-' . $suffix;
            $suffix++;
        }

        return $slug;
    }

    /**
     * @return array<string, mixed>
     */
    public static function parseSocial(?string $json): array
    {
        if ($json === null || trim($json) === '') {
            return [];
        }

        $decoded = json_decode($json, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param array<string, mixed> $community
     */
    private function notifyManagers(array $community, string $type, string $title, string $message, int $exceptUserId = 0): void
    {
        $managerIds = CommunityMember::managerIds((int) $community['id'], (int) $community['manager_id']);
        CommunityMember::notifyUsers($managerIds, $type, $title, $message, (int) $community['id'], $exceptUserId);
    }

    // ------------------------------------------------------------------
    // Keanggotaan
    // ------------------------------------------------------------------

    /**
     * @return array{ok: bool, message: string}
     */
    public function requestJoin(array $community, array $user, string $message = ''): array
    {
        if ((string) ($community['status'] ?? '') !== 'active') {
            return ['ok' => false, 'message' => 'Komunitas ini sedang tidak aktif.'];
        }

        $communityId = (int) $community['id'];
        $userId = (int) $user['id'];
        $message = trim(preg_replace('/\s+/u', ' ', $message) ?? '');

        if (mb_strlen($message) > 300) {
            return ['ok' => false, 'message' => 'Pesan permintaan maksimal 300 karakter.'];
        }

        if (Community::isManager($communityId, $userId)) {
            return ['ok' => false, 'message' => 'Anda sudah terdaftar sebagai pengelola komunitas ini.'];
        }

        $existing = CommunityMember::findForUserCommunity($userId, $communityId);

        if ($existing !== null && (string) $existing['status'] === 'pending') {
            return ['ok' => false, 'message' => 'Permintaan bergabung Anda masih menunggu persetujuan pengelola.'];
        }

        if ($existing !== null && (string) $existing['status'] === 'approved') {
            return ['ok' => false, 'message' => 'Anda sudah menjadi anggota komunitas ini.'];
        }

        try {
            $now = gmdate('Y-m-d H:i:s');

            if ($existing === null) {
                CommunityMember::create([
                    'community_id' => $communityId,
                    'user_id' => $userId,
                    'role' => 'member',
                    'status' => 'pending',
                    'message' => $message !== '' ? $message : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                CommunityMember::update((int) $existing['id'], [
                    'role' => 'member',
                    'status' => 'pending',
                    'message' => $message !== '' ? $message : null,
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                    'review_note' => null,
                    'joined_at' => null,
                ]);
            }

            $this->notifyManagers(
                $community,
                'community_join_request',
                'Permintaan Bergabung Baru',
                '"' . (string) ($user['name'] ?? 'Pengguna') . '" ingin bergabung dengan komunitas "' . (string) $community['name'] . '". Tinjau permintaan di halaman kelola komunitas.',
                $userId,
            );

            return ['ok' => true, 'message' => 'Permintaan bergabung berhasil dikirim dan menunggu persetujuan pengelola.'];
        } catch (Throwable $exception) {
            Logger::error('Gagal mengirim permintaan bergabung komunitas.', [
                'community_id' => $communityId,
                'user_id' => $userId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return ['ok' => false, 'message' => 'Permintaan bergabung gagal dikirim. Silakan coba lagi.'];
        }
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function cancelRequest(int $communityId, int $userId): array
    {
        $existing = CommunityMember::findForUserCommunity($userId, $communityId);

        if ($existing === null || (string) $existing['status'] !== 'pending') {
            return ['ok' => false, 'message' => 'Tidak ada permintaan bergabung yang bisa dibatalkan.'];
        }

        Database::execute(
            "UPDATE community_members
             SET status = 'cancelled', reviewed_by = NULL, reviewed_at = NULL, review_note = NULL
             WHERE id = ? AND status = 'pending'",
            [(int) $existing['id']],
        );

        return ['ok' => true, 'message' => 'Permintaan bergabung berhasil dibatalkan.'];
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function leaveCommunity(array $community, int $userId): array
    {
        if ((int) $community['manager_id'] === $userId) {
            return ['ok' => false, 'message' => 'Pengelola utama tidak dapat keluar dari komunitas.'];
        }

        $existing = CommunityMember::findForUserCommunity($userId, (int) $community['id']);

        if ($existing === null || (string) $existing['status'] !== 'approved') {
            return ['ok' => false, 'message' => 'Anda bukan anggota aktif komunitas ini.'];
        }

        if ((string) $existing['role'] === 'manager') {
            return ['ok' => false, 'message' => 'Pengelola komunitas tidak dapat keluar sebelum peran pengelola dialihkan.'];
        }

        Database::execute(
            "UPDATE community_members
             SET status = 'cancelled', joined_at = NULL, reviewed_by = NULL, reviewed_at = NULL, review_note = NULL
             WHERE id = ? AND status = 'approved' AND role = 'member'",
            [(int) $existing['id']],
        );

        $this->notifyManagers(
            $community,
            'community_member_left',
            'Anggota Keluar dari Komunitas',
            'Seorang anggota telah keluar dari komunitas "' . (string) $community['name'] . '".',
            $userId,
        );

        return ['ok' => true, 'message' => 'Anda telah keluar dari komunitas.'];
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function approveMember(array $community, int $membershipId, int $actorId, string $note = ''): array
    {
        $membership = Database::selectOne(
            'SELECT cm.*, u.name AS user_name
             FROM community_members cm
             INNER JOIN users u ON u.id = cm.user_id
             WHERE cm.id = ? AND cm.community_id = ?
             LIMIT 1',
            [$membershipId, (int) $community['id']],
        );

        if ($membership === null) {
            return ['ok' => false, 'message' => 'Permintaan bergabung tidak ditemukan.'];
        }

        if ((string) $membership['status'] !== 'pending') {
            return ['ok' => false, 'message' => 'Permintaan ini sudah diproses sebelumnya.'];
        }

        $note = trim($note);

        if (mb_strlen($note) > 500) {
            return ['ok' => false, 'message' => 'Catatan maksimal 500 karakter.'];
        }

        $now = gmdate('Y-m-d H:i:s');

        try {
            Database::execute(
                "UPDATE community_members
                 SET status = 'approved', role = 'member', reviewed_by = ?, reviewed_at = ?, review_note = ?, joined_at = ?
                 WHERE id = ? AND status = 'pending'",
                [$actorId, $now, $note !== '' ? $note : null, $now, $membershipId],
            );

            Notification::create([
                'user_id' => (int) $membership['user_id'],
                'type' => 'community_member_approved',
                'title' => 'Keanggotaan Komunitas Disetujui',
                'message' => 'Permintaan bergabung Anda di komunitas "' . (string) $community['name'] . '" telah disetujui.'
                    . ($note !== '' ? ' Catatan pengelola: ' . $note : ''),
                'related_id' => (int) $community['id'],
            ]);
        } catch (Throwable $exception) {
            Logger::error('Gagal menyetujui anggota komunitas.', [
                'community_id' => (int) $community['id'],
                'membership_id' => $membershipId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return ['ok' => false, 'message' => 'Permintaan gagal disetujui. Silakan coba lagi.'];
        }

        return ['ok' => true, 'message' => '"' . (string) $membership['user_name'] . '" sekarang menjadi anggota komunitas.'];
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function rejectMember(array $community, int $membershipId, int $actorId, string $note): array
    {
        $membership = Database::selectOne(
            'SELECT cm.*, u.name AS user_name
             FROM community_members cm
             INNER JOIN users u ON u.id = cm.user_id
             WHERE cm.id = ? AND cm.community_id = ?
             LIMIT 1',
            [$membershipId, (int) $community['id']],
        );

        if ($membership === null) {
            return ['ok' => false, 'message' => 'Permintaan bergabung tidak ditemukan.'];
        }

        if ((string) $membership['status'] !== 'pending') {
            return ['ok' => false, 'message' => 'Permintaan ini sudah diproses sebelumnya.'];
        }

        $note = trim($note);

        if (mb_strlen($note) < 3 || mb_strlen($note) > 500) {
            return ['ok' => false, 'message' => 'Alasan penolakan harus 3 sampai 500 karakter.'];
        }

        $now = gmdate('Y-m-d H:i:s');

        try {
            Database::execute(
                "UPDATE community_members
                 SET status = 'rejected', reviewed_by = ?, reviewed_at = ?, review_note = ?, joined_at = NULL
                 WHERE id = ? AND status = 'pending'",
                [$actorId, $now, $note, $membershipId],
            );

            Notification::create([
                'user_id' => (int) $membership['user_id'],
                'type' => 'community_member_rejected',
                'title' => 'Permintaan Bergabung Ditolak',
                'message' => 'Permintaan bergabung Anda di komunitas "' . (string) $community['name'] . '" ditolak. Alasan: ' . $note,
                'related_id' => (int) $community['id'],
            ]);
        } catch (Throwable $exception) {
            Logger::error('Gagal menolak anggota komunitas.', [
                'community_id' => (int) $community['id'],
                'membership_id' => $membershipId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return ['ok' => false, 'message' => 'Permintaan gagal ditolak. Silakan coba lagi.'];
        }

        return ['ok' => true, 'message' => 'Permintaan bergabung "' . (string) $membership['user_name'] . '" ditolak.'];
    }

    // ------------------------------------------------------------------
    // Pengumuman
    // ------------------------------------------------------------------

    /**
     * @param array<string, mixed> $input
     * @return array{ok: bool, message: string, errors: array<string, string>}
     */
    public function sendAnnouncement(array $community, int $actorId, array $input): array
    {
        $title = trim(preg_replace('/\s+/u', ' ', (string) ($input['title'] ?? '')) ?? '');
        $body = trim((string) ($input['body'] ?? ''));
        $pinned = !empty($input['is_pinned']);
        $errors = [];

        if ($title === '') {
            $errors['title'] = 'Judul pengumuman wajib diisi.';
        } elseif (preg_match('/[\x00-\x1F\x7F]/u', $title) === 1) {
            $errors['title'] = 'Judul mengandung karakter yang tidak diizinkan.';
        } elseif (mb_strlen($title) < 3 || mb_strlen($title) > 150) {
            $errors['title'] = 'Judul harus 3 sampai 150 karakter.';
        }

        if ($body === '') {
            $errors['body'] = 'Isi pengumuman wajib diisi.';
        } elseif (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', $body) === 1) {
            $errors['body'] = 'Isi pengumuman mengandung karakter yang tidak diizinkan.';
        } elseif (mb_strlen($body) < 5 || mb_strlen($body) > 2000) {
            $errors['body'] = 'Isi pengumuman harus 5 sampai 2000 karakter.';
        }

        if ($errors !== []) {
            return ['ok' => false, 'message' => 'Periksa kembali pengumuman.', 'errors' => $errors];
        }

        try {
            CommunityAnnouncement::create([
                'community_id' => (int) $community['id'],
                'author_id' => $actorId,
                'title' => $title,
                'body' => $body,
                'is_pinned' => $pinned ? 1 : 0,
            ]);

            $members = CommunityMember::approvedMembers((int) $community['id'], 500);
            $userIds = array_map(static fn (array $member): int => (int) $member['id'], $members);

            CommunityMember::notifyUsers(
                $userIds,
                'community_announcement',
                'Pengumuman Komunitas: ' . (string) $community['name'],
                $title . ' — ' . mb_strimwidth(preg_replace('/\s+/u', ' ', $body) ?? $body, 0, 160, '...', 'UTF-8'),
                (int) $community['id'],
                $actorId,
            );
        } catch (Throwable $exception) {
            Logger::error('Gagal mengirim pengumuman komunitas.', [
                'community_id' => (int) $community['id'],
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return ['ok' => false, 'message' => 'Pengumuman gagal dikirim. Silakan coba lagi.', 'errors' => []];
        }

        return ['ok' => true, 'message' => 'Pengumuman berhasil dikirim ke anggota komunitas.', 'errors' => []];
    }

    public function deleteAnnouncement(int $communityId, int $announcementId): bool
    {
        return Database::execute(
            'DELETE FROM community_announcements WHERE id = ? AND community_id = ?',
            [$announcementId, $communityId],
        ) > 0;
    }

    // ------------------------------------------------------------------
    // Verifikasi komunitas
    // ------------------------------------------------------------------

    /**
     * @param array<string, mixed> $input
     * @param array<string, mixed>|null $evidenceFile
     * @param array<string, mixed>|null $documentFile
     * @return array{ok: bool, message: string, errors: array<string, string>}
     */
    public function submitVerification(array $community, int $userId, array $input, ?array $evidenceFile, ?array $documentFile): array
    {
        $communityId = (int) $community['id'];
        $status = (string) ($community['verification_status'] ?? 'unverified');

        if ($status === 'approved') {
            return ['ok' => false, 'message' => 'Komunitas ini sudah terverifikasi.', 'errors' => []];
        }

        if ($status === 'pending' || CommunityVerification::pendingForCommunity($communityId) !== null) {
            return ['ok' => false, 'message' => 'Pengajuan verifikasi masih menunggu peninjauan admin.', 'errors' => []];
        }

        $text = static function (mixed $value): string {
            return is_scalar($value) ? trim(preg_replace('/\s+/u', ' ', (string) $value) ?? '') : '';
        };

        $errors = [];
        $applicantName = $text($input['applicant_name'] ?? '');
        $identityNumber = $text($input['identity_number'] ?? '');
        $contact = $text($input['contact'] ?? '');
        $managementInfo = trim((string) ($input['management_info'] ?? ''));
        $activitySummary = trim((string) ($input['activity_summary'] ?? ''));

        if ($applicantName === '' || mb_strlen($applicantName) < 3 || mb_strlen($applicantName) > 150) {
            $errors['applicant_name'] = 'Nama penanggung jawab harus 3 sampai 150 karakter.';
        }

        if ($identityNumber === '' || preg_match('/^[0-9A-Za-z.\-\s]{6,30}$/', $identityNumber) !== 1) {
            $errors['identity_number'] = 'Nomor identitas harus 6 sampai 30 karakter angka/huruf.';
        }

        if ($contact === '' || mb_strlen($contact) < 5 || mb_strlen($contact) > 150) {
            $errors['contact'] = 'Kontak harus 5 sampai 150 karakter.';
        }

        if (mb_strlen($managementInfo) < 20 || mb_strlen($managementInfo) > 2000) {
            $errors['management_info'] = 'Susunan pengelola harus 20 sampai 2000 karakter.';
        }

        if (mb_strlen($activitySummary) < 20 || mb_strlen($activitySummary) > 2000) {
            $errors['activity_summary'] = 'Uraian bukti kegiatan harus 20 sampai 2000 karakter.';
        }

        $evidence = $this->evidence->store($evidenceFile, 'community_verification', true);

        if (!$evidence['ok']) {
            $errors['evidence'] = (string) ($evidence['error'] ?? 'Bukti kegiatan tidak valid.');
        }

        $document = ['ok' => true, 'path' => null, 'error' => null];

        if ($documentFile !== null && (int) ($documentFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $document = $this->evidence->store($documentFile, 'community_verification', false);

            if (!$document['ok']) {
                $errors['document'] = (string) ($document['error'] ?? 'Dokumen tambahan tidak valid.');
            }
        }

        if ($errors !== []) {
            if (!empty($evidence['path'])) {
                $this->evidence->delete((string) $evidence['path'], 'community_verification');
            }

            if (!empty($document['path'])) {
                $this->evidence->delete((string) $document['path'], 'community_verification');
            }

            return ['ok' => false, 'message' => 'Pengajuan verifikasi belum dapat dikirim.', 'errors' => $errors];
        }

        $evidencePath = (string) $evidence['path'];
        $documentPath = $document['path'] !== null ? (string) $document['path'] : null;
        $snapshot = [
            'community_name' => (string) $community['name'],
            'community_slug' => (string) $community['slug'],
            'applicant_name' => $applicantName,
            'contact' => $contact,
            'submitted_by' => $userId,
        ];
        $now = gmdate('Y-m-d H:i:s');

        try {
            Database::transaction(static function () use ($communityId, $userId, $applicantName, $identityNumber, $contact, $managementInfo, $activitySummary, $evidencePath, $documentPath, $snapshot, $now): void {
                CommunityVerification::create([
                    'community_id' => $communityId,
                    'submitted_by' => $userId,
                    'applicant_name' => $applicantName,
                    'identity_number' => $identityNumber,
                    'contact' => $contact,
                    'management_info' => $managementInfo,
                    'activity_summary' => $activitySummary,
                    'evidence_path' => $evidencePath,
                    'document_path' => $documentPath,
                    'submitted_data' => json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'status' => 'pending',
                    'submitted_at' => $now,
                ]);

                Community::setVerificationStatus($communityId, 'pending');
            });
        } catch (Throwable $exception) {
            $this->evidence->delete($evidencePath, 'community_verification');

            if ($documentPath !== null) {
                $this->evidence->delete($documentPath, 'community_verification');
            }

            Logger::error('Gagal mengirim verifikasi komunitas.', [
                'community_id' => $communityId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return ['ok' => false, 'message' => 'Pengajuan verifikasi gagal dikirim. Silakan coba lagi.', 'errors' => []];
        }

        return ['ok' => true, 'message' => 'Pengajuan verifikasi komunitas berhasil dikirim dan menunggu peninjauan admin.', 'errors' => []];
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function approveVerification(int $verificationId, int $adminId, string $note = ''): array
    {
        $verification = CommunityVerification::findDetailed($verificationId);

        if ($verification === null) {
            return ['ok' => false, 'message' => 'Pengajuan verifikasi tidak ditemukan.'];
        }

        if ((string) $verification['status'] !== 'pending') {
            return ['ok' => false, 'message' => 'Pengajuan ini sudah ditinjau sebelumnya.'];
        }

        $note = trim($note);

        if (mb_strlen($note) > 1000) {
            return ['ok' => false, 'message' => 'Catatan admin maksimal 1000 karakter.'];
        }

        $now = gmdate('Y-m-d H:i:s');
        $communityId = (int) $verification['community_id'];

        try {
            Database::transaction(static function () use ($verificationId, $adminId, $note, $now, $communityId): void {
                $updated = Database::execute(
                    "UPDATE community_verifications
                     SET status = 'approved', reviewed_by = ?, review_note = ?, reviewed_at = ?
                     WHERE id = ? AND status = 'pending'",
                    [$adminId, $note !== '' ? $note : null, $now, $verificationId],
                );

                if ($updated < 1) {
                    throw new \RuntimeException('Pengajuan verifikasi sudah berubah status.');
                }

                Community::setVerificationStatus($communityId, 'approved', $now);
            });

            $managerIds = CommunityMember::managerIds($communityId, (int) (\App\Models\Community::find($communityId)['manager_id'] ?? 0));
            CommunityMember::notifyUsers(
                $managerIds,
                'community_verification_approved',
                'Verifikasi Komunitas Disetujui',
                'Komunitas "' . (string) $verification['community_name'] . '" telah diverifikasi admin. Badge terverifikasi sekarang tampil di direktori komunitas.'
                    . ($note !== '' ? ' Catatan admin: ' . $note : ''),
                $communityId,
            );

            return ['ok' => true, 'message' => 'Verifikasi komunitas disetujui.'];
        } catch (Throwable $exception) {
            Logger::error('Gagal menyetujui verifikasi komunitas.', [
                'verification_id' => $verificationId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return ['ok' => false, 'message' => 'Verifikasi gagal disetujui. Silakan coba lagi.'];
        }
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function rejectVerification(int $verificationId, int $adminId, string $note): array
    {
        $verification = CommunityVerification::findDetailed($verificationId);

        if ($verification === null) {
            return ['ok' => false, 'message' => 'Pengajuan verifikasi tidak ditemukan.'];
        }

        if ((string) $verification['status'] !== 'pending') {
            return ['ok' => false, 'message' => 'Pengajuan ini sudah ditinjau sebelumnya.'];
        }

        $note = trim($note);

        if (mb_strlen($note) < 5 || mb_strlen($note) > 1000) {
            return ['ok' => false, 'message' => 'Alasan penolakan harus 5 sampai 1000 karakter.'];
        }

        $now = gmdate('Y-m-d H:i:s');
        $communityId = (int) $verification['community_id'];

        try {
            Database::transaction(static function () use ($verificationId, $adminId, $note, $now, $communityId): void {
                $updated = Database::execute(
                    "UPDATE community_verifications
                     SET status = 'rejected', reviewed_by = ?, review_note = ?, reviewed_at = ?
                     WHERE id = ? AND status = 'pending'",
                    [$adminId, $note, $now, $verificationId],
                );

                if ($updated < 1) {
                    throw new \RuntimeException('Pengajuan verifikasi sudah berubah status.');
                }

                Community::setVerificationStatus($communityId, 'rejected');
            });

            $communityRow = Community::find($communityId);
            $managerIds = CommunityMember::managerIds($communityId, (int) ($communityRow['manager_id'] ?? 0));
            CommunityMember::notifyUsers(
                $managerIds,
                'community_verification_rejected',
                'Verifikasi Komunitas Ditolak',
                'Pengajuan verifikasi komunitas "' . (string) $verification['community_name'] . '" ditolak. Alasan: ' . $note,
                $communityId,
            );

            return ['ok' => true, 'message' => 'Verifikasi komunitas ditolak.'];
        } catch (Throwable $exception) {
            Logger::error('Gagal menolak verifikasi komunitas.', [
                'verification_id' => $verificationId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return ['ok' => false, 'message' => 'Verifikasi gagal ditolak. Silakan coba lagi.'];
        }
    }
}
