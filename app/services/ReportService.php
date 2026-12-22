<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Models\Event;
use App\Models\EventReport;
use App\Models\Notification;
use App\Models\OrganizerProfile;
use App\Models\OrganizerViolation;
use Throwable;

/**
 * Sistem pelaporan event dan penyelenggara, termasuk alur investigasi admin.
 *
 * Prinsip:
 * - Laporan pengguna tidak otomatis membuktikan pelanggaran.
 * - Pelanggaran hanya dicatat ke organizer_violations melalui tindakan admin.
 * - Setiap perubahan status/tindakan admin diaudit oleh controller melalui
 *   AdminActivityLogger.
 */
final class ReportService
{
    public const EVENT_TYPES = [
        'informasi_palsu' => 'Informasi event palsu atau menyesatkan',
        'event_fiktif' => 'Event fiktif atau tidak dilaksanakan',
        'penyalahgunaan_dana' => 'Penyalahgunaan dana atau pungutan',
        'konten_tidak_pantas' => 'Konten tidak pantas atau menyinggung',
        'pelanggaran_aturan' => 'Pelanggaran aturan platform',
        'lainnya' => 'Lainnya',
    ];

    public const ORGANIZER_TYPES = [
        'tidak_menepati_janji' => 'Tidak menepati janji atau informasi event',
        'perilaku_kasar' => 'Perilaku kasar atau pelecehan',
        'penyalahgunaan_dana' => 'Penyalahgunaan dana atau pungutan',
        'event_fiktif' => 'Menyelenggarakan event fiktif',
        'pelanggaran_aturan' => 'Pelanggaran aturan platform',
        'lainnya' => 'Lainnya',
    ];

    public const ADMIN_ACTIONS = [
        'teguran' => 'Teguran tertulis',
        'peringatan' => 'Peringatan resmi',
        'batalkan_event' => 'Batalkan event terkait',
        'suspend_akun' => 'Tangguhkan akun penyelenggara',
        'lainnya' => 'Tindakan lain',
    ];

    private EvidenceUploadService $evidence;

    public function __construct(?EvidenceUploadService $evidence = null)
    {
        $this->evidence = $evidence ?? new EvidenceUploadService();
    }

    /**
     * @return array<string, array{label: string, variant: string, icon: string}>
     */
    public static function statusMeta(): array
    {
        return [
            'pending' => ['label' => 'Menunggu Tinjauan', 'variant' => 'warning', 'icon' => 'clock'],
            'reviewing' => ['label' => 'Sedang Diinvestigasi', 'variant' => 'info', 'icon' => 'search-check'],
            'resolved' => ['label' => 'Selesai Ditindaklanjuti', 'variant' => 'success', 'icon' => 'check-circle-2'],
            'dismissed' => ['label' => 'Ditutup Tanpa Tindakan', 'variant' => 'neutral', 'icon' => 'archive'],
        ];
    }

    /**
     * @return array<string, array{label: string, variant: string, icon: string}>
     */
    public static function categoryMeta(): array
    {
        return [
            'informasi_palsu' => ['label' => 'Informasi palsu', 'variant' => 'warning', 'icon' => 'file-warning'],
            'event_fiktif' => ['label' => 'Event fiktif', 'variant' => 'danger', 'icon' => 'ghost'],
            'penyalahgunaan_dana' => ['label' => 'Penyalahgunaan dana', 'variant' => 'danger', 'icon' => 'wallet'],
            'konten_tidak_pantas' => ['label' => 'Konten tidak pantas', 'variant' => 'warning', 'icon' => 'flag'],
            'pelanggaran_aturan' => ['label' => 'Pelanggaran aturan', 'variant' => 'info', 'icon' => 'scale'],
            'tidak_menepati_janji' => ['label' => 'Tidak menepati janji', 'variant' => 'warning', 'icon' => 'handshake'],
            'perilaku_kasar' => ['label' => 'Perilaku kasar', 'variant' => 'danger', 'icon' => 'message-square-warning'],
            'lainnya' => ['label' => 'Lainnya', 'variant' => 'neutral', 'icon' => 'more-horizontal'],
        ];
    }

    public static function typeLabel(string $type): string
    {
        $all = self::EVENT_TYPES + self::ORGANIZER_TYPES;
        $meta = self::categoryMeta()[$type] ?? null;

        return $meta !== null ? (string) $meta['label'] : ($all[$type] ?? $type);
    }

    /**
     * Kategori laporan untuk event atau penyelenggara.
     *
     * @return array<string, string>
     */
    public static function categoriesFor(string $type): array
    {
        return $type === 'organizer' ? self::ORGANIZER_TYPES : self::EVENT_TYPES;
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, mixed>|null $file
     * @return array{ok: bool, code: string, message: string, errors: array<string, string>}
     */
    public function submitEvent(int $reporterId, string $slug, array $input, ?array $file): array
    {
        $event = Event::findRawBySlug($slug);

        if ($event === null) {
            return ['ok' => false, 'code' => 'not_found', 'message' => 'Event tidak ditemukan.', 'errors' => []];
        }

        if ((int) $event['user_id'] === $reporterId) {
            return [
                'ok' => false,
                'code' => 'self',
                'message' => 'Anda tidak dapat melaporkan event milik sendiri.',
                'errors' => [],
            ];
        }

        if (!in_array((string) $event['event_status'], ['approved', 'completed', 'cancelled'], true)) {
            return [
                'ok' => false,
                'code' => 'not_public',
                'message' => 'Event ini belum atau tidak dipublikasikan sehingga belum dapat dilaporkan.',
                'errors' => [],
            ];
        }

        $eventId = (int) $event['id'];

        if (EventReport::hasOpenForEvent($reporterId, $eventId)) {
            return [
                'ok' => false,
                'code' => 'duplicate',
                'message' => 'Anda masih memiliki laporan yang sedang ditinjau untuk event ini.',
                'errors' => [],
            ];
        }

        $errors = [];
        $reportType = trim((string) ($input['report_type'] ?? ''));
        $description = $this->cleanDescription($input['description'] ?? '');
        $this->validateReportFields('event', $reportType, $description, $errors);

        $upload = $this->evidence->store($file, 'reports', false);

        if (!$upload['ok']) {
            $errors['evidence'] = (string) ($upload['error'] ?? 'Bukti pendukung tidak valid.');
        }

        if ($errors !== []) {
            if (!empty($upload['path'])) {
                $this->evidence->delete((string) $upload['path'], 'reports');
            }

            return ['ok' => false, 'code' => 'validation', 'message' => 'Periksa kembali laporan Anda.', 'errors' => $errors];
        }

        try {
            EventReport::create([
                'reporter_id' => $reporterId,
                'event_id' => $eventId,
                'reported_user_id' => null,
                'report_type' => $reportType,
                'description' => $description,
                'evidence_path' => $upload['path'],
                'status' => 'pending',
                'created_at' => gmdate('Y-m-d H:i:s'),
            ]);

            return [
                'ok' => true,
                'code' => 'created',
                'message' => 'Laporan event berhasil dikirim. Admin akan meninjau laporan Anda. Laporan tidak otomatis menjadi pelanggaran.',
                'errors' => [],
            ];
        } catch (Throwable $exception) {
            if (!empty($upload['path'])) {
                $this->evidence->delete((string) $upload['path'], 'reports');
            }

            Logger::error('Gagal menyimpan laporan event.', [
                'reporter_id' => $reporterId,
                'event_id' => $eventId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return ['ok' => false, 'code' => 'error', 'message' => 'Laporan gagal dikirim. Silakan coba lagi.', 'errors' => []];
        }
    }

    /**
     * @param array<string, mixed> $input
     * @param array<string, mixed>|null $file
     * @return array{ok: bool, code: string, message: string, errors: array<string, string>}
     */
    public function submitOrganizer(int $reporterId, int $profileId, array $input, ?array $file): array
    {
        $profile = OrganizerProfile::findPublicDetailed($profileId);

        if ($profile === null) {
            return ['ok' => false, 'code' => 'not_found', 'message' => 'Profil penyelenggara tidak ditemukan.', 'errors' => []];
        }

        $reportedUserId = (int) $profile['user_id'];

        if ($reportedUserId === $reporterId) {
            return [
                'ok' => false,
                'code' => 'self',
                'message' => 'Anda tidak dapat melaporkan profil penyelenggara milik sendiri.',
                'errors' => [],
            ];
        }

        if (EventReport::hasOpenForOrganizer($reporterId, $reportedUserId)) {
            return [
                'ok' => false,
                'code' => 'duplicate',
                'message' => 'Anda masih memiliki laporan yang sedang ditinjau untuk penyelenggara ini.',
                'errors' => [],
            ];
        }

        $errors = [];
        $reportType = trim((string) ($input['report_type'] ?? ''));
        $description = $this->cleanDescription($input['description'] ?? '');
        $this->validateReportFields('organizer', $reportType, $description, $errors);

        $upload = $this->evidence->store($file, 'reports', false);

        if (!$upload['ok']) {
            $errors['evidence'] = (string) ($upload['error'] ?? 'Bukti pendukung tidak valid.');
        }

        if ($errors !== []) {
            if (!empty($upload['path'])) {
                $this->evidence->delete((string) $upload['path'], 'reports');
            }

            return ['ok' => false, 'code' => 'validation', 'message' => 'Periksa kembali laporan Anda.', 'errors' => $errors];
        }

        try {
            EventReport::create([
                'reporter_id' => $reporterId,
                'event_id' => null,
                'reported_user_id' => $reportedUserId,
                'report_type' => $reportType,
                'description' => $description,
                'evidence_path' => $upload['path'],
                'status' => 'pending',
                'created_at' => gmdate('Y-m-d H:i:s'),
            ]);

            return [
                'ok' => true,
                'code' => 'created',
                'message' => 'Laporan penyelenggara berhasil dikirim. Admin akan meninjau laporan Anda. Laporan tidak otomatis menjadi pelanggaran.',
                'errors' => [],
            ];
        } catch (Throwable $exception) {
            if (!empty($upload['path'])) {
                $this->evidence->delete((string) $upload['path'], 'reports');
            }

            Logger::error('Gagal menyimpan laporan penyelenggara.', [
                'reporter_id' => $reporterId,
                'profile_id' => $profileId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return ['ok' => false, 'code' => 'error', 'message' => 'Laporan gagal dikirim. Silakan coba lagi.', 'errors' => []];
        }
    }

    /**
     * Admin mulai meninjau laporan (pending -> reviewing).
     *
     * @return array{ok: bool, message: string}
     */
    public function startReview(int $reportId, int $adminId, string $note = ''): array
    {
        $report = EventReport::findDetailed($reportId);

        if ($report === null) {
            return ['ok' => false, 'message' => 'Laporan tidak ditemukan.'];
        }

        if ((string) $report['status'] !== 'pending') {
            return ['ok' => false, 'message' => 'Hanya laporan berstatus menunggu tinjauan yang dapat mulai diinvestigasi.'];
        }

        $note = trim($note);

        if (mb_strlen($note) > 2000) {
            return ['ok' => false, 'message' => 'Catatan admin maksimal 2000 karakter.'];
        }

        $updated = Database::execute(
            "UPDATE event_reports
             SET status = 'reviewing', reviewed_by = ?, admin_note = ?
             WHERE id = ? AND status = 'pending'",
            [$adminId, $note !== '' ? $note : null, $reportId],
        );

        if ($updated < 1) {
            return ['ok' => false, 'message' => 'Status laporan sudah berubah. Muat ulang halaman.'];
        }

        return ['ok' => true, 'message' => 'Laporan mulai diinvestigasi.'];
    }

    /**
     * Admin menambahkan catatan tindakan tanpa menutup laporan.
     *
     * @param array<string, mixed> $input
     * @return array{ok: bool, message: string, errors: array<string, string>}
     */
    public function addAction(int $reportId, int $adminId, array $input): array
    {
        $report = EventReport::findDetailed($reportId);

        if ($report === null) {
            return ['ok' => false, 'message' => 'Laporan tidak ditemukan.', 'errors' => []];
        }

        $status = (string) $report['status'];

        if (in_array($status, ['resolved', 'dismissed'], true)) {
            return ['ok' => false, 'message' => 'Laporan yang sudah ditutup tidak dapat diubah.', 'errors' => []];
        }

        $note = trim((string) ($input['admin_note'] ?? ''));

        if (mb_strlen($note) < 5) {
            return ['ok' => false, 'message' => 'Catatan tindakan minimal 5 karakter.', 'errors' => ['admin_note' => 'Catatan tindakan minimal 5 karakter.']];
        }

        if (mb_strlen($note) > 2000) {
            return ['ok' => false, 'message' => 'Catatan tindakan maksimal 2000 karakter.', 'errors' => ['admin_note' => 'Catatan tindakan maksimal 2000 karakter.']];
        }

        $violation = $this->prepareViolation($report, $input, $adminId);

        if ($violation['error'] !== null) {
            return ['ok' => false, 'message' => $violation['error'], 'errors' => ['violation' => $violation['error']]];
        }

        try {
            Database::transaction(function () use ($reportId, $report, $adminId, $note, $violation): void {
                Database::execute(
                    "UPDATE event_reports
                     SET status = IF(status = 'pending', 'reviewing', status),
                         reviewed_by = ?,
                         admin_note = ?
                     WHERE id = ? AND status IN ('pending', 'reviewing')",
                    [$adminId, $note, $reportId],
                );

                if ($violation['data'] !== null) {
                    $this->recordViolation($reportId, $report, $adminId, $violation['data']);
                }
            });

            $suffix = $violation['data'] !== null ? ' Pelanggaran terkonfirmasi dicatat pada reputasi penyelenggara.' : '';

            return ['ok' => true, 'message' => 'Tindakan admin dicatat.' . $suffix, 'errors' => []];
        } catch (Throwable $exception) {
            Logger::error('Gagal mencatat tindakan laporan.', [
                'report_id' => $reportId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return ['ok' => false, 'message' => 'Tindakan gagal disimpan. Silakan coba lagi.', 'errors' => []];
        }
    }

    /**
     * Selesaikan laporan dengan tindak lanjut.
     *
     * @param array<string, mixed> $input
     * @return array{ok: bool, message: string, errors: array<string, string>}
     */
    public function resolve(int $reportId, int $adminId, array $input): array
    {
        $report = EventReport::findDetailed($reportId);

        if ($report === null) {
            return ['ok' => false, 'message' => 'Laporan tidak ditemukan.', 'errors' => []];
        }

        if (in_array((string) $report['status'], ['resolved', 'dismissed'], true)) {
            return ['ok' => false, 'message' => 'Laporan ini sudah ditutup sebelumnya.', 'errors' => []];
        }

        $note = trim((string) ($input['admin_note'] ?? ''));

        if (mb_strlen($note) < 5) {
            return ['ok' => false, 'message' => 'Catatan penyelesaian minimal 5 karakter.', 'errors' => ['admin_note' => 'Catatan penyelesaian minimal 5 karakter.']];
        }

        if (mb_strlen($note) > 2000) {
            return ['ok' => false, 'message' => 'Catatan penyelesaian maksimal 2000 karakter.', 'errors' => ['admin_note' => 'Catatan penyelesaian maksimal 2000 karakter.']];
        }

        $violation = $this->prepareViolation($report, $input, $adminId);

        if ($violation['error'] !== null) {
            return ['ok' => false, 'message' => $violation['error'], 'errors' => ['violation' => $violation['error']]];
        }

        $now = gmdate('Y-m-d H:i:s');
        $reporterId = (int) $report['reporter_id'];

        try {
            Database::transaction(function () use ($reportId, $report, $adminId, $note, $violation, $now): void {
                $updated = Database::execute(
                    "UPDATE event_reports
                     SET status = 'resolved', reviewed_by = ?, admin_note = ?, resolved_at = ?
                     WHERE id = ? AND status IN ('pending', 'reviewing')",
                    [$adminId, $note, $now, $reportId],
                );

                if ($updated < 1) {
                    throw new \RuntimeException('Status laporan sudah berubah. Muat ulang halaman.');
                }

                if ($violation['data'] !== null) {
                    $this->recordViolation($reportId, $report, $adminId, $violation['data']);
                }
            });

            Notification::create([
                'user_id' => $reporterId,
                'type' => 'report_resolved',
                'title' => 'Laporan Selesai Ditindaklanjuti',
                'message' => $violation['data'] !== null
                    ? 'Laporan Anda telah ditinjau dan ditindaklanjuti admin. Terima kasih telah membantu menjaga kualitas kegiatan di NGUMPULCILEGON.'
                    : 'Laporan Anda telah ditinjau dan ditutup oleh admin. Terima kasih atas laporan yang Anda kirimkan.',
                'related_id' => $reportId,
            ]);

            $message = 'Laporan diselesaikan.' . ($violation['data'] !== null ? ' Pelanggaran terkonfirmasi dicatat.' : '');

            return ['ok' => true, 'message' => $message, 'errors' => []];
        } catch (Throwable $exception) {
            Logger::error('Gagal menyelesaikan laporan.', [
                'report_id' => $reportId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return ['ok' => false, 'message' => 'Laporan gagal diselesaikan. Silakan coba lagi.', 'errors' => []];
        }
    }

    /**
     * Tutup laporan tanpa tindakan (dismissed).
     *
     * @return array{ok: bool, message: string, errors: array<string, string>}
     */
    public function dismiss(int $reportId, int $adminId, string $note): array
    {
        $report = EventReport::findDetailed($reportId);

        if ($report === null) {
            return ['ok' => false, 'message' => 'Laporan tidak ditemukan.', 'errors' => []];
        }

        if (in_array((string) $report['status'], ['resolved', 'dismissed'], true)) {
            return ['ok' => false, 'message' => 'Laporan ini sudah ditutup sebelumnya.', 'errors' => []];
        }

        $note = trim($note);

        if (mb_strlen($note) < 5) {
            return ['ok' => false, 'message' => 'Alasan penutupan laporan minimal 5 karakter.', 'errors' => ['admin_note' => 'Alasan penutupan laporan minimal 5 karakter.']];
        }

        if (mb_strlen($note) > 2000) {
            return ['ok' => false, 'message' => 'Alasan penutupan laporan maksimal 2000 karakter.', 'errors' => ['admin_note' => 'Alasan penutupan laporan maksimal 2000 karakter.']];
        }

        $now = gmdate('Y-m-d H:i:s');
        $updated = Database::execute(
            "UPDATE event_reports
             SET status = 'dismissed', reviewed_by = ?, admin_note = ?, resolved_at = ?
             WHERE id = ? AND status IN ('pending', 'reviewing')",
            [$adminId, $note, $now, $reportId],
        );

        if ($updated < 1) {
            return ['ok' => false, 'message' => 'Status laporan sudah berubah. Muat ulang halaman.', 'errors' => []];
        }

        try {
            Notification::create([
                'user_id' => (int) $report['reporter_id'],
                'type' => 'report_dismissed',
                'title' => 'Laporan Ditutup',
                'message' => 'Laporan Anda telah ditinjau dan ditutup tanpa tindakan. Laporan yang belum memiliki bukti cukup tidak otomatis menjadi pelanggaran.',
                'related_id' => $reportId,
            ]);
        } catch (Throwable $exception) {
            Logger::warning('Notifikasi penutupan laporan gagal dibuat.', [
                'report_id' => $reportId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);
        }

        return ['ok' => true, 'message' => 'Laporan ditutup tanpa tindakan.', 'errors' => []];
    }

    /**
     * @param array<string, mixed> $report
     * @return array<string, mixed>|null
     */
    public function targetProfile(array $report): ?array
    {
        $ownerId = 0;

        if (!empty($report['reported_user_id'])) {
            $ownerId = (int) $report['reported_user_id'];
        } elseif (!empty($report['event_owner_id'])) {
            $ownerId = (int) $report['event_owner_id'];
        }

        if ($ownerId < 1) {
            return null;
        }

        return OrganizerProfile::findByUserId($ownerId);
    }

    /**
     * @param array<string, mixed> $profile
     * @param array<int, array<string, mixed>> $violations
     */
    public function profileViolationCount(int $profileId): int
    {
        return OrganizerViolation::countForProfile($profileId);
    }

    /**
     * @param array<string, mixed> $report
     * @param array<string, mixed> $input
     * @return array{error: ?string, data: ?array<string, mixed>}
     */
    private function prepareViolation(array $report, array $input, int $adminId): array
    {
        if ((string) ($input['confirm_violation'] ?? '') !== '1') {
            return ['error' => null, 'data' => null];
        }

        $target = $this->targetProfile($report);

        if ($target === null) {
            return [
                'error' => 'Pelanggaran tidak dapat dicatat karena pihak yang dilaporkan belum memiliki profil penyelenggara.',
                'data' => null,
            ];
        }

        $violationType = trim((string) ($input['violation_type'] ?? ''));

        if (!array_key_exists($violationType, OrganizerProfileService::VIOLATION_TYPES)) {
            return ['error' => 'Pilih jenis pelanggaran yang dikonfirmasi.', 'data' => null];
        }

        $violationDescription = trim((string) ($input['violation_description'] ?? ''));

        if (mb_strlen($violationDescription) < 5) {
            return ['error' => 'Uraian pelanggaran terkonfirmasi minimal 5 karakter.', 'data' => null];
        }

        if (mb_strlen($violationDescription) > 1000) {
            return ['error' => 'Uraian pelanggaran terkonfirmasi maksimal 1000 karakter.', 'data' => null];
        }

        $action = trim((string) ($input['action_taken'] ?? 'teguran'));

        if (!array_key_exists($action, self::ADMIN_ACTIONS)) {
            return ['error' => 'Pilih tindakan admin yang dilakukan.', 'data' => null];
        }

        $profileId = (int) $target['id'];
        $ownerId = (int) $target['user_id'];
        $eventId = !empty($report['event_id']) ? (int) $report['event_id'] : null;

        if (OrganizerViolation::existsForReport((int) $report['id'], $profileId, $violationType)) {
            return ['error' => 'Pelanggaran dengan jenis ini sudah dicatat untuk laporan tersebut.', 'data' => null];
        }

        if ($action === 'batalkan_event') {
            if ($eventId === null) {
                return ['error' => 'Tindakan pembatalan event memerlukan laporan yang terkait dengan sebuah event.', 'data' => null];
            }

            $event = Event::find($eventId);

            if ($event === null || !in_array((string) ($event['event_status'] ?? ''), ['pending', 'approved'], true)) {
                return ['error' => 'Event terkait tidak dapat dibatalkan pada status saat ini.', 'data' => null];
            }
        }

        if ($action === 'suspend_akun') {
            $owner = \App\Models\User::find($ownerId);

            if ($owner === null) {
                return ['error' => 'Akun penyelenggara tidak ditemukan.', 'data' => null];
            }

            if ((string) $owner['role'] === 'admin' || $ownerId === $adminId) {
                return ['error' => 'Akun admin tidak dapat ditangguhkan melalui tindakan laporan.', 'data' => null];
            }

            if ((string) $owner['status'] === 'disabled') {
                return ['error' => 'Akun penyelenggara sudah dinonaktifkan.', 'data' => null];
            }
        }

        return [
            'error' => null,
            'data' => [
                'profile_id' => $profileId,
                'owner_id' => $ownerId,
                'event_id' => $eventId,
                'violation_type' => $violationType,
                'violation_description' => $violationDescription,
                'action' => $action,
                'action_label' => self::ADMIN_ACTIONS[$action],
            ],
        ];
    }

    /**
     * Catat pelanggaran terkonfirmasi dan jalankan tindakan admin.
     * Harus dipanggil di dalam transaksi database.
     *
     * @param array<string, mixed> $report
     * @param array<string, mixed> $data
     */
    private function recordViolation(int $reportId, array $report, int $adminId, array $data): void
    {
        $violationId = OrganizerViolation::create([
            'organizer_profile_id' => (int) $data['profile_id'],
            'event_id' => $data['event_id'],
            'report_id' => $reportId,
            'violation_type' => (string) $data['violation_type'],
            'description' => (string) $data['violation_description'],
            'evidence_path' => !empty($report['evidence_path']) ? (string) $report['evidence_path'] : null,
            'action_taken' => (string) $data['action_label'],
            'confirmed_by' => $adminId,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);

        if ($violationId < 1) {
            throw new \RuntimeException('Pelanggaran gagal dicatat.');
        }

        $action = (string) $data['action'];

        if ($action === 'batalkan_event') {
            $eventId = (int) ($data['event_id'] ?? 0);
            $event = $eventId > 0 ? Event::findDetailed($eventId) : null;

            if ($event === null) {
                throw new \RuntimeException('Event terkait tidak ditemukan untuk dibatalkan.');
            }

            $result = (new EventManagementService())->cancel($event);

            if (!$result['ok']) {
                throw new \RuntimeException((string) $result['message']);
            }
        }

        if ($action === 'suspend_akun') {
            $affected = Database::execute(
                "UPDATE users SET status = 'suspended' WHERE id = ? AND role <> 'admin' AND deleted_at IS NULL",
                [(int) $data['owner_id']],
            );

            if ($affected < 1) {
                throw new \RuntimeException('Akun penyelenggara gagal ditangguhkan.');
            }
        }

        try {
            Notification::create([
                'user_id' => (int) $data['owner_id'],
                'type' => 'violation_confirmed',
                'title' => 'Pelanggaran Terkonfirmasi Admin',
                'message' => 'Admin mengonfirmasi pelanggaran "' . OrganizerProfileService::VIOLATION_TYPES[(string) $data['violation_type']]
                    . '" terkait laporan #' . $reportId . '. Tindakan: ' . (string) $data['action_label'] . '.',
                'related_id' => $violationId,
            ]);
        } catch (Throwable $exception) {
            Logger::warning('Notifikasi pelanggaran gagal dibuat.', [
                'violation_id' => $violationId,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * @param array<string, string> $errors
     */
    private function validateReportFields(string $type, string $reportType, string $description, array &$errors): void
    {
        $categories = self::categoriesFor($type);

        if ($reportType === '' || !array_key_exists($reportType, $categories)) {
            $errors['report_type'] = 'Pilih kategori laporan yang valid.';
        }

        if ($description === '') {
            $errors['description'] = 'Deskripsi laporan wajib diisi.';
        } elseif (mb_strlen($description) < 10) {
            $errors['description'] = 'Deskripsi laporan minimal 10 karakter.';
        } elseif (mb_strlen($description) > 2000) {
            $errors['description'] = 'Deskripsi laporan maksimal 2000 karakter.';
        }
    }

    private function cleanDescription(mixed $value): string
    {
        $text = trim((string) (is_string($value) ? $value : ''));

        if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', $text) === 1) {
            return '';
        }

        return $text;
    }
}
