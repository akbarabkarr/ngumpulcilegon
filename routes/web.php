<?php

declare(strict_types=1);

/**
 * Route web NGUMPULCILEGON.
 *
 * @var App\Core\Router $router
 */

use App\Controllers\ActivityController;
use App\Controllers\AdminActivityLogController;
use App\Controllers\AdminCategoryController;
use App\Controllers\AdminCommunityController;
use App\Controllers\AdminDashboardController;
use App\Controllers\AdminEventController;
use App\Controllers\AdminEvidenceController;
use App\Controllers\AdminModerationController;
use App\Controllers\AdminPlaceCategoryController;
use App\Controllers\AdminUmkmCategoryController;
use App\Controllers\AdminUmkmController;
use App\Controllers\AdminUmkmModerationController;
use App\Controllers\AdminPlaceController;
use App\Controllers\AdminReportController;
use App\Controllers\AdminUserController;
use App\Controllers\AdminVerificationController;
use App\Controllers\AuthController;
use App\Controllers\CheckinController;
use App\Controllers\CommunityController;
use App\Controllers\EventController;
use App\Controllers\ExploreController;
use App\Controllers\HomeController;
use App\Controllers\MapController;
use App\Controllers\NotificationController;
use App\Controllers\OrganizerController;
use App\Controllers\PlaceController;
use App\Controllers\ProductController;
use App\Controllers\ProfileController;
use App\Controllers\PublicProfileController;
use App\Controllers\RegistrationController;
use App\Controllers\ReportController;
use App\Controllers\SavedEventController;
use App\Controllers\SearchController;
use App\Controllers\UmkmController;
use App\Controllers\UmkmRegistrationController;
use App\Middleware\Authenticate;
use App\Middleware\EnsureAdmin;
use App\Middleware\EnsureGuest;
use App\Middleware\RateLimit;
use App\Middleware\VerifyCsrfToken;

// Welcome Screen untuk pengguna yang belum login.
$router->get('/', [HomeController::class, 'index'], [EnsureGuest::class]);

// Memulai login dengan Google (state, nonce, PKCE dibuat di server).
$router->get('/auth/google/redirect', [AuthController::class, 'redirectToGoogle'], [
    EnsureGuest::class,
    [RateLimit::class, ['max' => 20, 'window' => 60]],
]);

// Callback OAuth Google.
$router->get('/auth/google/callback', [AuthController::class, 'callback'], [
    [RateLimit::class, ['max' => 30, 'window' => 60]],
]);

// Logout: hanya POST + token CSRF.
$router->post('/logout', [AuthController::class, 'logout'], [
    Authenticate::class,
    VerifyCsrfToken::class,
]);

// ----------------------------------------------------------
// Halaman pengguna (wajib login, layout pengguna tanpa sidebar)
// ----------------------------------------------------------

// Halaman utama pengguna: peta kegiatan interaktif.
$router->get('/peta', [MapController::class, 'index'], [Authenticate::class]);

// Jelajahi event: pencarian, filter, sorting.
$router->get('/jelajahi', [ExploreController::class, 'index'], [Authenticate::class]);

// Event yang disimpan pengguna (rute statis sebelum /event/{slug}).
$router->get('/event/tersimpan', [SavedEventController::class, 'index'], [Authenticate::class]);

// Pengelolaan event oleh penyelenggara.
$router->get('/event/saya', [EventController::class, 'mine'], [Authenticate::class]);
$router->get('/event/buat', [EventController::class, 'create'], [Authenticate::class]);
$router->post('/event', [EventController::class, 'store'], [
    Authenticate::class,
    VerifyCsrfToken::class,
    [RateLimit::class, ['max' => 20, 'window' => 60]],
]);
$router->get('/event/{slug}/edit', [EventController::class, 'edit'], [Authenticate::class]);
$router->post('/event/{slug}', [EventController::class, 'update'], [
    Authenticate::class,
    VerifyCsrfToken::class,
    [RateLimit::class, ['max' => 30, 'window' => 60]],
]);
$router->post('/event/{slug}/batal', [EventController::class, 'cancel'], [
    Authenticate::class,
    VerifyCsrfToken::class,
]);
$router->delete('/event/{slug}', [EventController::class, 'destroy'], [
    Authenticate::class,
    VerifyCsrfToken::class,
]);
$router->post('/event/{slug}/simpan', [SavedEventController::class, 'toggle'], [
    Authenticate::class,
    VerifyCsrfToken::class,
    [RateLimit::class, ['max' => 60, 'window' => 60]],
]);
$router->get('/event/{slug}', [EventController::class, 'show'], [Authenticate::class]);

// Pendaftaran peserta (Gue Ikut) dan Event Pass.
$router->post('/event/{slug}/daftar', [RegistrationController::class, 'store'], [
    Authenticate::class,
    VerifyCsrfToken::class,
    [RateLimit::class, ['max' => 20, 'window' => 60]],
]);
$router->get('/pendaftaran/{id}', [RegistrationController::class, 'show'], [Authenticate::class]);
$router->post('/pendaftaran/{id}/batal', [RegistrationController::class, 'cancel'], [
    Authenticate::class,
    VerifyCsrfToken::class,
    [RateLimit::class, ['max' => 20, 'window' => 60]],
]);

// Pengelolaan peserta dan check-in oleh penyelenggara pemilik event atau admin.
$router->get('/event/{slug}/peserta', [CheckinController::class, 'participants'], [Authenticate::class]);
$router->get('/event/{slug}/peserta/{id}/tiket', [CheckinController::class, 'ticket'], [Authenticate::class]);
$router->post('/event/{slug}/checkin/qr', [CheckinController::class, 'checkInQr'], [
    Authenticate::class,
    VerifyCsrfToken::class,
    [RateLimit::class, ['max' => 120, 'window' => 60]],
]);
$router->post('/event/{slug}/checkin/manual', [CheckinController::class, 'checkInManual'], [
    Authenticate::class,
    VerifyCsrfToken::class,
    [RateLimit::class, ['max' => 60, 'window' => 60]],
]);

// Aktivitas pengguna.
$router->get('/aktivitas', [ActivityController::class, 'index'], [Authenticate::class]);

// Notifikasi pengguna.
$router->get('/notifikasi', [NotificationController::class, 'index'], [Authenticate::class]);
$router->post('/notifikasi/baca', [NotificationController::class, 'markAllRead'], [
    Authenticate::class,
    VerifyCsrfToken::class,
]);

// Profil pengguna.
$router->get('/profil', [ProfileController::class, 'show'], [Authenticate::class]);
$router->patch('/profil', [ProfileController::class, 'update'], [
    Authenticate::class,
    VerifyCsrfToken::class,
]);
$router->post('/profil/foto', [ProfileController::class, 'uploadAvatar'], [
    Authenticate::class,
    VerifyCsrfToken::class,
    [RateLimit::class, ['max' => 20, 'window' => 60]],
]);
$router->post('/profil/foto/hapus', [ProfileController::class, 'removeAvatar'], [
    Authenticate::class,
    VerifyCsrfToken::class,
]);

// Profil penyelenggara dan pengajuan verifikasi (opsional, bukan role).
$router->get('/penyelenggara', [OrganizerController::class, 'index'], [Authenticate::class]);
$router->post('/penyelenggara/profil', [OrganizerController::class, 'saveProfile'], [
    Authenticate::class,
    VerifyCsrfToken::class,
    [RateLimit::class, ['max' => 30, 'window' => 60]],
]);
$router->post('/penyelenggara/verifikasi', [OrganizerController::class, 'submitVerification'], [
    Authenticate::class,
    VerifyCsrfToken::class,
    [RateLimit::class, ['max' => 10, 'window' => 60]],
]);
$router->get('/penyelenggara/{id}', [OrganizerController::class, 'show'], [Authenticate::class]);

// Global Search: halaman hasil, profil publik pengguna, dan riwayat pencarian.
$router->get('/cari', [SearchController::class, 'index'], [Authenticate::class]);
$router->post('/cari/riwayat/hapus', [SearchController::class, 'destroyHistory'], [
    Authenticate::class,
    VerifyCsrfToken::class,
]);
$router->post('/cari/riwayat/hapus-semua', [SearchController::class, 'clearHistory'], [
    Authenticate::class,
    VerifyCsrfToken::class,
]);
$router->get('/pengguna/{id}', [PublicProfileController::class, 'show'], [Authenticate::class]);

// Product Catalog: etalase produk UMKM Kota Cilegon.
$router->get('/produk', [ProductController::class, 'index'], [Authenticate::class]);
$router->get('/produk/saya', [ProductController::class, 'mine'], [Authenticate::class]);
$router->get('/produk/buat', [ProductController::class, 'create'], [Authenticate::class]);
$router->post('/produk', [ProductController::class, 'store'], [
    Authenticate::class,
    VerifyCsrfToken::class,
    [RateLimit::class, ['max' => 20, 'window' => 60]],
]);
$router->get('/produk/{id}/edit', [ProductController::class, 'edit'], [Authenticate::class]);
$router->post('/produk/{id}/hapus', [ProductController::class, 'destroy'], [
    Authenticate::class,
    VerifyCsrfToken::class,
]);
$router->post('/produk/{id}', [ProductController::class, 'update'], [
    Authenticate::class,
    VerifyCsrfToken::class,
    [RateLimit::class, ['max' => 30, 'window' => 60]],
]);
$router->get('/produk/{id}', [ProductController::class, 'show'], [Authenticate::class]);

// Pendaftaran UMKM mandiri & halaman UMKM Saya (rute statis sebelum /umkm/{slug}).
$router->get('/umkm/daftar', [UmkmRegistrationController::class, 'createForm'], [Authenticate::class]);
$router->post('/umkm/daftar', [UmkmRegistrationController::class, 'store'], [
    Authenticate::class,
    VerifyCsrfToken::class,
    [RateLimit::class, ['max' => 20, 'window' => 60]],
]);
$router->get('/umkm/saya', [UmkmRegistrationController::class, 'mine'], [Authenticate::class]);
$router->get('/umkm/saya/{id}/edit', [UmkmRegistrationController::class, 'editForm'], [Authenticate::class]);
$router->post('/umkm/saya/{id}/kirim', [UmkmRegistrationController::class, 'resubmit'], [
    Authenticate::class,
    VerifyCsrfToken::class,
    [RateLimit::class, ['max' => 20, 'window' => 60]],
]);
$router->post('/umkm/saya/{id}', [UmkmRegistrationController::class, 'update'], [
    Authenticate::class,
    VerifyCsrfToken::class,
    [RateLimit::class, ['max' => 30, 'window' => 60]],
]);
$router->get('/umkm/saya/{id}', [UmkmRegistrationController::class, 'show'], [Authenticate::class]);

// UMKM Discovery: direktori usaha lokal Kota Cilegon.
$router->get('/umkm', [UmkmController::class, 'index'], [Authenticate::class]);
$router->post('/umkm/{slug}/simpan', [UmkmController::class, 'toggleSave'], [
    Authenticate::class,
    VerifyCsrfToken::class,
    [RateLimit::class, ['max' => 60, 'window' => 60]],
]);
$router->get('/umkm/{slug}', [UmkmController::class, 'show'], [Authenticate::class]);

// Cilegon Places: direktori tempat dan aktivitas di Kota Cilegon.
$router->get('/tempat', [PlaceController::class, 'index'], [Authenticate::class]);
$router->get('/tempat/{slug}', [PlaceController::class, 'show'], [Authenticate::class]);

// Direktori komunitas Kota Cilegon.
$router->get('/komunitas', [CommunityController::class, 'index'], [Authenticate::class]);
$router->get('/komunitas/buat', [CommunityController::class, 'createForm'], [Authenticate::class]);
$router->post('/komunitas', [CommunityController::class, 'store'], [
    Authenticate::class,
    VerifyCsrfToken::class,
    [RateLimit::class, ['max' => 5, 'window' => 60]],
]);
$router->get('/komunitas/{slug}/kelola', [CommunityController::class, 'manage'], [Authenticate::class]);
$router->post('/komunitas/{slug}', [CommunityController::class, 'update'], [
    Authenticate::class,
    VerifyCsrfToken::class,
    [RateLimit::class, ['max' => 30, 'window' => 60]],
]);
$router->post('/komunitas/{slug}/gabung', [CommunityController::class, 'join'], [
    Authenticate::class,
    VerifyCsrfToken::class,
    [RateLimit::class, ['max' => 20, 'window' => 60]],
]);
$router->post('/komunitas/{slug}/batal', [CommunityController::class, 'cancelRequest'], [
    Authenticate::class,
    VerifyCsrfToken::class,
    [RateLimit::class, ['max' => 20, 'window' => 60]],
]);
$router->post('/komunitas/{slug}/keluar', [CommunityController::class, 'leave'], [
    Authenticate::class,
    VerifyCsrfToken::class,
    [RateLimit::class, ['max' => 20, 'window' => 60]],
]);
$router->post('/komunitas/{slug}/anggota/{id}/setujui', [CommunityController::class, 'approveMember'], [
    Authenticate::class,
    VerifyCsrfToken::class,
    [RateLimit::class, ['max' => 60, 'window' => 60]],
]);
$router->post('/komunitas/{slug}/anggota/{id}/tolak', [CommunityController::class, 'rejectMember'], [
    Authenticate::class,
    VerifyCsrfToken::class,
    [RateLimit::class, ['max' => 60, 'window' => 60]],
]);
$router->post('/komunitas/{slug}/pengumuman', [CommunityController::class, 'storeAnnouncement'], [
    Authenticate::class,
    VerifyCsrfToken::class,
    [RateLimit::class, ['max' => 20, 'window' => 60]],
]);
$router->post('/komunitas/{slug}/pengumuman/{id}/hapus', [CommunityController::class, 'deleteAnnouncement'], [
    Authenticate::class,
    VerifyCsrfToken::class,
]);
$router->post('/komunitas/{slug}/verifikasi', [CommunityController::class, 'submitVerification'], [
    Authenticate::class,
    VerifyCsrfToken::class,
    [RateLimit::class, ['max' => 5, 'window' => 60]],
]);
$router->get('/komunitas/{slug}', [CommunityController::class, 'show'], [Authenticate::class]);

// Sistem pelaporan event dan penyelenggara.
$router->get('/laporan', [ReportController::class, 'index'], [Authenticate::class]);
$router->get('/laporan/{id}', [ReportController::class, 'show'], [Authenticate::class]);
$router->get('/lapor/event/{slug}', [ReportController::class, 'eventForm'], [Authenticate::class]);
$router->post('/lapor/event/{slug}', [ReportController::class, 'storeEvent'], [
    Authenticate::class,
    VerifyCsrfToken::class,
    [RateLimit::class, ['max' => 10, 'window' => 60]],
]);
$router->get('/lapor/penyelenggara/{id}', [ReportController::class, 'organizerForm'], [Authenticate::class]);
$router->post('/lapor/penyelenggara/{id}', [ReportController::class, 'storeOrganizer'], [
    Authenticate::class,
    VerifyCsrfToken::class,
    [RateLimit::class, ['max' => 10, 'window' => 60]],
]);

// Area admin: wajib login dan role admin (diperiksa di server).
$adminMiddleware = [Authenticate::class, EnsureAdmin::class];
$adminPostMiddleware = [Authenticate::class, EnsureAdmin::class, VerifyCsrfToken::class];

// Overview dashboard.
$router->get('/admin', [AdminDashboardController::class, 'index'], $adminMiddleware);

// Event dan moderasi konten otomatis.
$router->get('/admin/event/pending', [AdminEventController::class, 'pending'], $adminMiddleware);
$router->get('/admin/event', [AdminEventController::class, 'index'], $adminMiddleware);
$router->post('/admin/event/{id}/batalkan', [AdminEventController::class, 'cancel'], $adminPostMiddleware);
$router->get('/admin/event/{id}', [AdminEventController::class, 'show'], $adminMiddleware);

// Pengelolaan daftar kata terlarang dan riwayat penolakan otomatis.
$router->get('/admin/moderasi', [AdminModerationController::class, 'index'], $adminMiddleware);
$router->post('/admin/moderasi/kata', [AdminModerationController::class, 'storeWord'], $adminPostMiddleware);
$router->post('/admin/moderasi/kata/{id}', [AdminModerationController::class, 'updateWord'], $adminPostMiddleware);
$router->post('/admin/moderasi/kata/{id}/hapus', [AdminModerationController::class, 'destroyWord'], $adminPostMiddleware);

// Verifikasi penyelenggara oleh admin.
$router->get('/admin/verifikasi', [AdminVerificationController::class, 'index'], $adminMiddleware);
$router->post('/admin/verifikasi/{id}/setujui', [AdminVerificationController::class, 'approve'], $adminPostMiddleware);
$router->post('/admin/verifikasi/{id}/tolak', [AdminVerificationController::class, 'reject'], $adminPostMiddleware);
$router->get('/admin/verifikasi/{id}', [AdminVerificationController::class, 'show'], $adminMiddleware);

// Bukti laporan/verifikasi hanya dapat dibuka oleh admin.
$router->get('/admin/bukti/{folder}/{filename}', [AdminEvidenceController::class, 'show'], $adminMiddleware);

// Laporan pengguna: daftar, investigasi, tindakan, penyelesaian.
$router->get('/admin/laporan', [AdminReportController::class, 'index'], $adminMiddleware);
$router->post('/admin/laporan/{id}/mulai', [AdminReportController::class, 'startReview'], $adminPostMiddleware);
$router->post('/admin/laporan/{id}/tindakan', [AdminReportController::class, 'addAction'], $adminPostMiddleware);
$router->post('/admin/laporan/{id}/selesaikan', [AdminReportController::class, 'resolve'], $adminPostMiddleware);
$router->post('/admin/laporan/{id}/abaikan', [AdminReportController::class, 'dismiss'], $adminPostMiddleware);
$router->get('/admin/laporan/{id}', [AdminReportController::class, 'show'], $adminMiddleware);

// Manajemen komunitas dan verifikasi komunitas.
$router->get('/admin/komunitas', [AdminCommunityController::class, 'index'], $adminMiddleware);
$router->post('/admin/komunitas/{id}/unggulan', [AdminCommunityController::class, 'toggleFeatured'], $adminPostMiddleware);
$router->post('/admin/komunitas/{id}/status', [AdminCommunityController::class, 'toggleStatus'], $adminPostMiddleware);
$router->get('/admin/komunitas/verifikasi', [AdminCommunityController::class, 'verifications'], $adminMiddleware);
$router->get('/admin/komunitas/verifikasi/{id}', [AdminCommunityController::class, 'showVerification'], $adminMiddleware);
$router->post('/admin/komunitas/verifikasi/{id}/setujui', [AdminCommunityController::class, 'approveVerification'], $adminPostMiddleware);
$router->post('/admin/komunitas/verifikasi/{id}/tolak', [AdminCommunityController::class, 'rejectVerification'], $adminPostMiddleware);

// Manajemen kategori.
$router->get('/admin/kategori', [AdminCategoryController::class, 'index'], $adminMiddleware);
$router->post('/admin/kategori', [AdminCategoryController::class, 'store'], $adminPostMiddleware);
$router->post('/admin/kategori/{id}/hapus', [AdminCategoryController::class, 'destroy'], $adminPostMiddleware);
$router->post('/admin/kategori/{id}', [AdminCategoryController::class, 'update'], $adminPostMiddleware);

// Manajemen UMKM (UMKM Discovery).
$router->get('/admin/umkm', [AdminUmkmController::class, 'index'], $adminMiddleware);
$router->get('/admin/umkm/buat', [AdminUmkmController::class, 'create'], $adminMiddleware);
$router->post('/admin/umkm', [AdminUmkmController::class, 'store'], $adminPostMiddleware);

// Moderasi pengajuan UMKM (rute statis sebelum /admin/umkm/{id}).
$router->get('/admin/umkm/pengajuan', [AdminUmkmModerationController::class, 'index'], $adminMiddleware);
$router->get('/admin/umkm/pengajuan/{id}', [AdminUmkmModerationController::class, 'show'], $adminMiddleware);
$router->post('/admin/umkm/pengajuan/{id}/proses', [AdminUmkmModerationController::class, 'underReview'], $adminPostMiddleware);
$router->post('/admin/umkm/pengajuan/{id}/setujui', [AdminUmkmModerationController::class, 'approve'], $adminPostMiddleware);
$router->post('/admin/umkm/pengajuan/{id}/revisi', [AdminUmkmModerationController::class, 'requestRevision'], $adminPostMiddleware);
$router->post('/admin/umkm/pengajuan/{id}/tolak', [AdminUmkmModerationController::class, 'reject'], $adminPostMiddleware);

// Kategori UMKM (rute statis sebelum /admin/umkm/{id}).
$router->get('/admin/umkm/kategori', [AdminUmkmCategoryController::class, 'index'], $adminMiddleware);
$router->post('/admin/umkm/kategori', [AdminUmkmCategoryController::class, 'store'], $adminPostMiddleware);
$router->post('/admin/umkm/kategori/{id}', [AdminUmkmCategoryController::class, 'update'], $adminPostMiddleware);
$router->post('/admin/umkm/kategori/{id}/hapus', [AdminUmkmCategoryController::class, 'destroy'], $adminPostMiddleware);

$router->get('/admin/umkm/{id}/edit', [AdminUmkmController::class, 'edit'], $adminMiddleware);
$router->post('/admin/umkm/{id}/verifikasi', [AdminUmkmController::class, 'verify'], $adminPostMiddleware);
$router->post('/admin/umkm/{id}/hapus', [AdminUmkmController::class, 'destroy'], $adminPostMiddleware);
$router->post('/admin/umkm/{id}', [AdminUmkmController::class, 'update'], $adminPostMiddleware);

// Manajemen tempat (Cilegon Places).
$router->get('/admin/tempat', [AdminPlaceController::class, 'index'], $adminMiddleware);
$router->get('/admin/tempat/buat', [AdminPlaceController::class, 'create'], $adminMiddleware);
$router->post('/admin/tempat', [AdminPlaceController::class, 'store'], $adminPostMiddleware);

// Kategori tempat (rute statis sebelum /admin/tempat/{id}).
$router->get('/admin/tempat/kategori', [AdminPlaceCategoryController::class, 'index'], $adminMiddleware);
$router->post('/admin/tempat/kategori', [AdminPlaceCategoryController::class, 'store'], $adminPostMiddleware);
$router->post('/admin/tempat/kategori/{id}', [AdminPlaceCategoryController::class, 'update'], $adminPostMiddleware);
$router->post('/admin/tempat/kategori/{id}/hapus', [AdminPlaceCategoryController::class, 'destroy'], $adminPostMiddleware);

$router->get('/admin/tempat/{id}/edit', [AdminPlaceController::class, 'edit'], $adminMiddleware);
$router->post('/admin/tempat/{id}/verifikasi', [AdminPlaceController::class, 'verify'], $adminPostMiddleware);
$router->post('/admin/tempat/{id}/hapus', [AdminPlaceController::class, 'destroy'], $adminPostMiddleware);
$router->post('/admin/tempat/{id}', [AdminPlaceController::class, 'update'], $adminPostMiddleware);

// Manajemen pengguna.
$router->get('/admin/pengguna', [AdminUserController::class, 'index'], $adminMiddleware);
$router->get('/admin/pengguna/{id}', [AdminUserController::class, 'show'], $adminMiddleware);
$router->post('/admin/pengguna/{id}', [AdminUserController::class, 'update'], $adminPostMiddleware);

// Log aktivitas admin.
$router->get('/admin/log-aktivitas', [AdminActivityLogController::class, 'index'], $adminMiddleware);

