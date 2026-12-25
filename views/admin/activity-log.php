<?php
/**
 * Log aktivitas administratif.
 *
 * Variabel: $logs, $actions, $admins, $search, $actionFilter, $adminFilter.
 */
$logs = is_array($logs ?? null) ? $logs : [];
$actions = is_array($actions ?? null) ? $actions : [];
$admins = is_array($admins ?? null) ? $admins : [];
$actionLabels = [
    'event.approve' => 'Setujui event',
    'event.reject' => 'Tolak event',
    'event.request_revision' => 'Minta perbaikan',
    'event.cancel' => 'Batalkan event',
    'moderation.word_create' => 'Tambah kata terlarang',
    'moderation.word_update' => 'Ubah kata terlarang',
    'moderation.word_delete' => 'Hapus kata terlarang',
    'category.create' => 'Tambah kategori',
    'category.update' => 'Ubah kategori',
    'category.delete' => 'Hapus kategori',
    'place.create' => 'Tambah tempat',
    'place.update' => 'Ubah tempat',
    'place.delete' => 'Hapus tempat',
    'place.verify' => 'Verifikasi tempat',
    'place.unverify' => 'Batalkan verifikasi tempat',
    'place_category.create' => 'Tambah kategori tempat',
    'place_category.update' => 'Ubah kategori tempat',
    'place_category.delete' => 'Hapus kategori tempat',
    'user.update' => 'Ubah pengguna',
    'verification.approve' => 'Setujui verifikasi',
    'verification.reject' => 'Tolak verifikasi',
    'report.start_review' => 'Mulai investigasi laporan',
    'report.action' => 'Tindakan laporan',
    'report.resolve' => 'Selesaikan laporan',
    'report.dismiss' => 'Tutup laporan tanpa tindakan',
];
?>

<div class="admin-page-head">
    <div>
        <h1>Log Aktivitas Admin</h1>
        <p>Semua tindakan administratif tercatat: moderasi konten, pembatalan event, pengelolaan kategori, tempat, pengguna, verifikasi penyelenggara, dan investigasi laporan.</p>
    </div>
</div>

<section class="admin-panel">
    <div class="admin-panel-head">
        <div>
            <h2>Riwayat Aktivitas</h2>
            <p><?= count($logs) ?> aktivitas ditampilkan<?= (string) $search !== '' || (string) $actionFilter !== '' || (string) $adminFilter !== '' ? ' sesuai filter' : '' ?>.</p>
        </div>
    </div>

    <form class="admin-filter-bar" method="GET" action="<?= e(url('/admin/log-aktivitas')) ?>">
        <div class="admin-field">
            <label for="log-search">Cari deskripsi aktivitas</label>
            <input class="admin-input" id="log-search" type="search" name="q" value="<?= e((string) $search) ?>" placeholder="Kata kunci deskripsi atau aksi">
        </div>
        <div class="admin-field is-narrow">
            <label for="log-action">Jenis aksi</label>
            <select class="admin-input" id="log-action" name="action">
                <option value="">Semua aksi</option>
                <?php foreach ($actions as $action): ?>
                    <option value="<?= e($action) ?>" <?= (string) $actionFilter === $action ? 'selected' : '' ?>>
                        <?= e($actionLabels[$action] ?? $action) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="admin-field is-narrow">
            <label for="log-admin">Admin</label>
            <select class="admin-input" id="log-admin" name="admin_id">
                <option value="">Semua admin</option>
                <?php foreach ($admins as $admin): ?>
                    <option value="<?= (int) $admin['id'] ?>" <?= (string) $adminFilter === (string) $admin['id'] ? 'selected' : '' ?>>
                        <?= e((string) $admin['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="admin-form-actions">
            <button type="submit" class="btn btn-primary btn-md">
                <i data-lucide="filter" aria-hidden="true"></i>
                <span class="btn-label">Terapkan</span>
            </button>
            <?php if ((string) $search !== '' || (string) $actionFilter !== '' || (string) $adminFilter !== ''): ?>
                <a class="btn btn-secondary btn-md" href="<?= e(url('/admin/log-aktivitas')) ?>">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if (empty($logs)): ?>
        <div class="admin-empty">Belum ada aktivitas administratif yang cocok dengan filter.</div>
    <?php else: ?>
        <div class="admin-log-list">
            <?php foreach ($logs as $log): ?>
                <div class="admin-log-item">
                    <span class="admin-log-icon" aria-hidden="true"><i data-lucide="history"></i></span>
                    <div class="admin-log-body">
                        <p class="admin-log-text">
                            <strong><?= e((string) ($log['admin_name'] ?? 'Admin')) ?></strong>
                            <span class="admin-badge is-neutral"><?= e($actionLabels[(string) $log['action']] ?? (string) $log['action']) ?></span>
                            — <?= e((string) ($log['description'] ?? '')) ?>
                        </p>
                        <p class="admin-log-meta">
                            <span><?= e(tanggal_indonesia((string) ($log['created_at'] ?? ''), true)) ?></span>
                            <?php if (!empty($log['target_type'])): ?>
                                <span>Target: <?= e((string) $log['target_type']) ?><?= $log['target_id'] !== null ? ' #' . (int) $log['target_id'] : '' ?></span>
                            <?php endif; ?>
                            <?php if (!empty($log['ip_address'])): ?>
                                <span>IP: <?= e((string) $log['ip_address']) ?></span>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
