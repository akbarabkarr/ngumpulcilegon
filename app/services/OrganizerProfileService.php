<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Models\District;
use App\Models\Notification;
use App\Models\OrganizerProfile;
use App\Models\OrganizerVerification;
use App\Models\OrganizerViolation;
use Throwable;

/**
 * Profil penyelenggara, pengajuan verifikasi, dan reputasi berbasis data faktual.
 *
 * Prinsip:
 * - Verifikasi bersifat opsional; pengguna tetap boleh membuat event tanpanya.
 * - Reputasi tidak memakai skor otomatis. Yang ditampilkan adalah hitungan
 *   faktual: event terselenggara, peserta, check-in, pembatalan, dan
 *   pelanggaran yang sudah dikonfirmasi admin.
 * - Verifikasi hanya disetujui/ditolak melalui tindakan admin dan dicatat.
 */
final class OrganizerProfileService
{
    public const ORGANIZATION_TYPES = [
        'Komunitas',
        'Organisasi Pemuda',
        'Sekolah atau Kampus',
        'UMKM',
        'Instansi atau Pemerintah',
        'Lainnya',
    ];

    public const VIOLATION_TYPES = [
        'informasi_palsu' => 'Informasi palsu atau menyesatkan',
        'event_fiktif' => 'Event fiktif atau tidak dilaksanakan',
        'penyalahgunaan_dana' => 'Penyalahgunaan dana atau pungutan',
        'pelanggaran_aturan' => 'Pelanggaran aturan platform',
        'perilaku_kasar' => 'Perilaku kasar atau pelecehan',
        'lainnya' => 'Pelanggaran lain',
    ];

    private EvidenceUploadService $evidence;

    public function __construct(?EvidenceUploadService $evidence = null)
    {
        $this->evidence = $evidence ?? new EvidenceUploadService();
    }

    /**
     * Normalisasi teks input profil: rapikan spasi berlebih lalu trim.
     */
    private function cleanText(mixed $value): string
    {
        if (!is_scalar($value)) {
            return '';
        }

        $text = preg_replace('/\s+/u', ' ', (string) $value);

        return trim($text ?? '');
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
                'hint' => 'Anda tetap dapat membuat event tanpa verifikasi.',
            ],
            'pending' => [
                'label' => 'Menunggu Verifikasi',
                'variant' => 'warning',
                'icon' => 'clock',
                'hint' => 'Pengajuan sedang ditinjau admin.',
            ],
            'approved' => [
                'label' => 'Terverifikasi',
                'variant' => 'success',
                'icon' => 'shield-check',
                'hint' => 'Profil penyelenggara telah diverifikasi admin.',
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
    public static function verificationSubmissionMeta(): array
    {
        return [
            'pending' => ['label' => 'Sedang Ditinjau', 'variant' => 'warning', 'icon' => 'clock'],
            'approved' => ['label' => 'Disetujui', 'variant' => 'success', 'icon' => 'shield-check'],
            'rejected' => ['label' => 'Ditolak', 'variant' => 'danger', 'icon' => 'shield-x'],
        ];
    }

    /**
     * Data profil penyelenggara milik pengguna (opsional, bisa null).
     *
     * @return array<string, mixed>|null
     */
    public function profileForUser(int $userId): ?array
    {
        $profile = OrganizerProfile::findByUserId($userId);

        if ($profile === null) {
            return null;
        }

        $profile['latest_verification'] = OrganizerVerification::latestForProfile((int) $profile['id']);
        $profile['pending_verification'] = OrganizerVerification::pendingForProfile((int) $profile['id']);
        $profile['verifications'] = OrganizerVerification::forProfile((int) $profile['id'], 20);
        $profile['reputation'] = $this->reputationFor((int) $profile['id'], (int) $profile['user_id']);
        $profile['reputation_label'] = $this->reputationLabel($profile, $profile['reputation']);

        return $profile;
    }

    /**
     * Simpan atau perbarui profil penyelenggara.
     *
     * @param array<string, mixed> $input
     * @return array{ok: bool, message: string, errors: array<string, string>}
     */
    public function saveProfile(int $userId, array $input): array
    {
        $errors = [];
        $name = $this->cleanText($input['organization_name'] ?? '');
        $type = $this->cleanText($input['organization_type'] ?? '');
        $contact = $this->cleanText($input['contact'] ?? '');
        $description = trim((string) ($input['description'] ?? ''));
        $districtRaw = trim((string) ($input['district_id'] ?? ''));
        $districtId = null;

        if ($name === '') {
            $errors['organization_name'] = 'Nama organisasi atau komunitas wajib diisi.';
        } elseif (preg_match('/[\x00-\x1F\x7F]/u', $name) === 1) {
            $errors['organization_name'] = 'Nama organisasi mengandung karakter yang tidak diizinkan.';
        } elseif (mb_strlen($name) < 3) {
            $errors['organization_name'] = 'Nama organisasi minimal 3 karakter.';
        } elseif (mb_strlen($name) > 150) {
            $errors['organization_name'] = 'Nama organisasi maksimal 150 karakter.';
        }

        if ($type === '') {
            $errors['organization_type'] = 'Jenis organisasi wajib dipilih.';
        } elseif (!in_array($type, self::ORGANIZATION_TYPES, true)) {
            $errors['organization_type'] = 'Jenis organisasi tidak valid.';
        }

        if ($contact === '') {
            $errors['contact'] = 'Kontak resmi wajib diisi.';
        } elseif (preg_match('/[\x00-\x1F\x7F]/u', $contact) === 1) {
            $errors['contact'] = 'Kontak mengandung karakter yang tidak diizinkan.';
        } elseif (mb_strlen($contact) > 150) {
            $errors['contact'] = 'Kontak maksimal 150 karakter.';
        }

        if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', $description) === 1) {
            $errors['description'] = 'Deskripsi mengandung karakter yang tidak diizinkan.';
        } elseif (mb_strlen($description) > 1000) {
            $errors['description'] = 'Deskripsi maksimal 1000 karakter.';
        }

        if ($districtRaw !== '') {
            if (!ctype_digit($districtRaw) || (int) $districtRaw < 1 || District::find((int) $districtRaw) === null) {
                $errors['district_id'] = 'Kecamatan yang dipilih tidak valid.';
            } else {
                $districtId = (int) $districtRaw;
            }
        }

        if ($errors !== []) {
            return ['ok' => false, 'message' => 'Periksa kembali data profil penyelenggara.', 'errors' => $errors];
        }

        $data = [
            'organization_name' => $name,
            'organization_type' => $type,
            'description' => $description !== '' ? $description : null,
            'contact' => $contact,
            'district_id' => $districtId,
        ];

        try {
            $existing = OrganizerProfile::findByUserId($userId);

            if ($existing === null) {
                $data['user_id'] = $userId;
                $data['verification_status'] = 'unverified';
                OrganizerProfile::create($data);
                $message = 'Profil penyelenggara berhasil dibuat.';
            } else {
                OrganizerProfile::update((int) $existing['id'], $data);
                $message = 'Profil penyelenggara berhasil diperbarui.';
            }

            return ['ok' => true, 'message' => $message, 'errors' => []];
        } catch (Throwable $exception) {
            Logger::error('Gagal menyimpan profil penyelenggara.', [
                'user_id' => $userId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return ['ok' => false, 'message' => 'Profil penyelenggara gagal disimpan. Silakan coba lagi.', 'errors' => []];
        }
    }

    /**
     * Ajukan verifikasi penyelenggara dengan bukti pendukung.
     *
     * @param array<string, mixed>|null $file
     * @param array<string, mixed> $input
     * @return array{ok: bool, message: string, errors: array<string, string>}
     */
    public function submitVerification(int $userId, ?array $file, array $input): array
    {
        $profile = OrganizerProfile::findByUserId($userId);

        if ($profile === null) {
            return [
                'ok' => false,
                'message' => 'Lengkapi profil penyelenggara sebelum mengajukan verifikasi.',
                'errors' => ['profile' => 'Profil penyelenggara belum dibuat.'],
            ];
        }

        $status = (string) ($profile['verification_status'] ?? 'unverified');

        if ($status === 'approved') {
            return ['ok' => false, 'message' => 'Profil penyelenggara Anda sudah terverifikasi.', 'errors' => []];
        }

        if ($status === 'pending' || OrganizerVerification::pendingForProfile((int) $profile['id']) !== null) {
            return ['ok' => false, 'message' => 'Pengajuan verifikasi Anda masih menunggu peninjauan admin.', 'errors' => []];
        }

        $errors = [];

        if ((string) ($input['confirm_truth'] ?? '') !== '1') {
            $errors['confirm_truth'] = 'Centang pernyataan kebenaran data untuk melanjutkan.';
        }

        $upload = $this->evidence->store($file, 'verification', true);

        if (!$upload['ok']) {
            $errors['evidence'] = (string) ($upload['error'] ?? 'Bukti pendukung tidak valid.');
        }

        if ($errors !== []) {
            if (!empty($upload['path'])) {
                $this->evidence->delete((string) $upload['path'], 'verification');
            }

            return ['ok' => false, 'message' => 'Pengajuan verifikasi belum dapat dikirim.', 'errors' => $errors];
        }

        $evidencePath = (string) $upload['path'];
        $snapshot = [
            'organization_name' => (string) ($profile['organization_name'] ?? ''),
            'organization_type' => (string) ($profile['organization_type'] ?? ''),
            'description' => (string) ($profile['description'] ?? ''),
            'contact' => (string) ($profile['contact'] ?? ''),
            'district_id' => $profile['district_id'] !== null ? (int) $profile['district_id'] : null,
            'district_name' => (string) ($profile['district_name'] ?? ''),
            'submitted_from_user_id' => $userId,
        ];
        $now = gmdate('Y-m-d H:i:s');

        try {
            Database::transaction(static function () use ($profile, $snapshot, $evidencePath, $now): void {
                OrganizerVerification::create([
                    'organizer_profile_id' => (int) $profile['id'],
                    'submitted_data' => json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'evidence_path' => $evidencePath,
                    'status' => 'pending',
                    'submitted_at' => $now,
                ]);

                OrganizerProfile::updateVerificationStatus((int) $profile['id'], 'pending');
            });

            return [
                'ok' => true,
                'message' => 'Pengajuan verifikasi berhasil dikirim dan sedang menunggu peninjauan admin.',
                'errors' => [],
            ];
        } catch (Throwable $exception) {
            $this->evidence->delete($evidencePath, 'verification');

            Logger::error('Gagal mengirim pengajuan verifikasi penyelenggara.', [
                'user_id' => $userId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return ['ok' => false, 'message' => 'Pengajuan verifikasi gagal dikirim. Silakan coba lagi.', 'errors' => []];
        }
    }

    /**
     * Admin menyetujui pengajuan verifikasi.
     *
     * @return array{ok: bool, message: string}
     */
    public function approveVerification(int $verificationId, int $adminId, string $note = ''): array
    {
        $verification = OrganizerVerification::findDetailed($verificationId);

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
        $profileId = (int) $verification['organizer_profile_id'];
        $ownerId = (int) $verification['user_id'];

        try {
            Database::transaction(static function () use ($verificationId, $adminId, $note, $now, $profileId): void {
                $updated = Database::execute(
                    "UPDATE organizer_verifications
                     SET status = 'approved', reviewed_by = ?, review_note = ?, reviewed_at = ?
                     WHERE id = ? AND status = 'pending'",
                    [$adminId, $note !== '' ? $note : null, $now, $verificationId],
                );

                if ($updated < 1) {
                    throw new \RuntimeException('Pengajuan verifikasi sudah berubah status.');
                }

                OrganizerProfile::updateVerificationStatus($profileId, 'approved');
            });

            Notification::create([
                'user_id' => $ownerId,
                'type' => 'verification_approved',
                'title' => 'Verifikasi Penyelenggara Disetujui',
                'message' => 'Profil penyelenggara "' . (string) $verification['organization_name'] . '" telah diverifikasi. Badge terverifikasi sekarang tampil di profil dan event Anda.'
                    . ($note !== '' ? ' Catatan admin: ' . $note : ''),
                'related_id' => $profileId,
            ]);

            return ['ok' => true, 'message' => 'Verifikasi penyelenggara disetujui.'];
        } catch (Throwable $exception) {
            Logger::error('Gagal menyetujui verifikasi penyelenggara.', [
                'verification_id' => $verificationId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return ['ok' => false, 'message' => 'Verifikasi gagal disetujui. Silakan coba lagi.'];
        }
    }

    /**
     * Admin menolak pengajuan verifikasi dengan catatan wajib.
     *
     * @return array{ok: bool, message: string}
     */
    public function rejectVerification(int $verificationId, int $adminId, string $note): array
    {
        $verification = OrganizerVerification::findDetailed($verificationId);

        if ($verification === null) {
            return ['ok' => false, 'message' => 'Pengajuan verifikasi tidak ditemukan.'];
        }

        if ((string) $verification['status'] !== 'pending') {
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
        $profileId = (int) $verification['organizer_profile_id'];
        $ownerId = (int) $verification['user_id'];

        try {
            Database::transaction(static function () use ($verificationId, $adminId, $note, $now, $profileId): void {
                $updated = Database::execute(
                    "UPDATE organizer_verifications
                     SET status = 'rejected', reviewed_by = ?, review_note = ?, reviewed_at = ?
                     WHERE id = ? AND status = 'pending'",
                    [$adminId, $note, $now, $verificationId],
                );

                if ($updated < 1) {
                    throw new \RuntimeException('Pengajuan verifikasi sudah berubah status.');
                }

                OrganizerProfile::updateVerificationStatus($profileId, 'rejected');
            });

            Notification::create([
                'user_id' => $ownerId,
                'type' => 'verification_rejected',
                'title' => 'Verifikasi Penyelenggara Ditolak',
                'message' => 'Pengajuan verifikasi profil "' . (string) $verification['organization_name'] . '" ditolak. Alasan: ' . $note,
                'related_id' => $profileId,
            ]);

            return ['ok' => true, 'message' => 'Verifikasi penyelenggara ditolak.'];
        } catch (Throwable $exception) {
            Logger::error('Gagal menolak verifikasi penyelenggara.', [
                'verification_id' => $verificationId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return ['ok' => false, 'message' => 'Verifikasi gagal ditolak. Silakan coba lagi.'];
        }
    }

    /**
     * Reputasi faktual penyelenggara (tanpa skor otomatis).
     *
     * @return array{events_organized: int, total_participants: int, total_checkins: int, cancellations: int, confirmed_violations: int}
     */
    public function reputationFor(int $profileId, int $ownerUserId): array
    {
        $events = Database::selectOne(
            "SELECT COALESCE(SUM(event_status IN ('approved', 'completed')), 0) AS organized,
                    COALESCE(SUM(event_status = 'cancelled'), 0) AS cancelled
             FROM events
             WHERE user_id = ? AND deleted_at IS NULL",
            [$ownerUserId],
        );

        $participants = Database::selectOne(
            "SELECT COUNT(*) AS total_participants,
                    COALESCE(SUM(r.status = 'checked_in'), 0) AS total_checkins
             FROM registrations r
             INNER JOIN events e ON e.id = r.event_id
             WHERE e.user_id = ?
               AND e.deleted_at IS NULL
               AND e.event_status IN ('approved', 'completed')
               AND r.status IN ('registered', 'checked_in')",
            [$ownerUserId],
        );

        return [
            'events_organized' => (int) ($events['organized'] ?? 0),
            'total_participants' => (int) ($participants['total_participants'] ?? 0),
            'total_checkins' => (int) ($participants['total_checkins'] ?? 0),
            'cancellations' => (int) ($events['cancelled'] ?? 0),
            'confirmed_violations' => OrganizerViolation::countForProfile($profileId),
        ];
    }

    /**
     * Label reputasi kualitatif yang diturunkan dari fakta, bukan skor angka.
     * "Baik" bila sudah terverifikasi, pernah menyelenggarakan event, dan tidak
     * memiliki pelanggaran terkonfirmasi. Selain itu "Baru".
     *
     * @param array<string, mixed> $profile
     * @param array{events_organized: int, confirmed_violations: int} $reputation
     */
    public function reputationLabel(array $profile, array $reputation): string
    {
        $verified = (string) ($profile['verification_status'] ?? 'unverified') === 'approved';

        if ($verified && (int) $reputation['events_organized'] > 0 && (int) $reputation['confirmed_violations'] === 0) {
            return 'good';
        }

        return 'new';
    }

    /**
     * Data halaman publik penyelenggara.
     *
     * @return array<string, mixed>|null
     */
    public function publicProfile(int $profileId): ?array
    {
        $profile = OrganizerProfile::findPublicDetailed($profileId);

        if ($profile === null) {
            return null;
        }

        $profile['reputation'] = $this->reputationFor($profileId, (int) $profile['user_id']);
        $profile['reputation_label'] = $this->reputationLabel($profile, $profile['reputation']);
        $profile['events'] = OrganizerProfile::publicEvents((int) $profile['user_id'], 12);
        $profile['violations'] = OrganizerViolation::forProfile($profileId, 20);

        return $profile;
    }
}
