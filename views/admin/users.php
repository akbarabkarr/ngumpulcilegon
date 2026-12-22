<?php
/**
 * Manajemen pengguna.
 *
 * Variabel: $users, $stats, $search, $statusFilter, $user (akun admin aktif).
 */
$users = is_array($users ?? null) ? $users : [];
$stats = is_array($stats ?? null) ? $stats : [];
$currentAdminId = (int) (($user['id'] ?? 0));
$statusLabels = ['active' => 'Aktif', 'suspended' => 'Ditangguhkan', 'disabled' => 'Dinonaktifkan'];
$statusVariants = ['active' => 'success', 'suspended' => 'warning', 'disabled' => 'danger'];
$hasFilter = (string) $search !== '' || (string) $statusFilter !== '';
?>

<div class="admin-page-head">
    <div>
        <h1>Manajemen Pengguna</h1>
        <p>Lihat daftar pengguna, cari akun, dan kelola status akun dari halaman detail pengguna. Perubahan status selalu dicatat.</p>
    </div>
</div>

<div class="admin-stat-grid">
    <article class="admin-stat" data-tone="neutral">
        <div class="admin-stat-top"><span class="admin-stat-icon is-dark" aria-hidden="true"><i data-lucide="users"></i></span></div>
        <div class="admin-stat-value"><?= number_format((int) ($stats['total'] ?? 0), 0, ',', '.') ?></div>
        <div class="admin-stat-label">Total Pengguna</div>
    </article>
    <article class="admin-stat" data-tone="success">
        <div class="admin-stat-top"><span class="admin-stat-icon is-success" aria-hidden="true"><i data-lucide="user-check"></i></span></div>
        <div class="admin-stat-value"><?= number_format((int) ($stats['active'] ?? 0), 0, ',', '.') ?></div>
        <div class="admin-stat-label">Aktif</div>
    </article>
    <article class="admin-stat" data-tone="warning">
        <div class="admin-stat-top"><span class="admin-stat-icon is-warning" aria-hidden="true"><i data-lucide="user-x"></i></span></div>
        <div class="admin-stat-value"><?= number_format((int) ($stats['suspended'] ?? 0), 0, ',', '.') ?></div>
        <div class="admin-stat-label">Ditangguhkan</div>
    </article>
    <article class="admin-stat" data-tone="info">
        <div class="admin-stat-top"><span class="admin-stat-icon is-info" aria-hidden="true"><i data-lucide="shield-off"></i></span></div>
        <div class="admin-stat-value"><?= number_format((int) ($stats['disabled'] ?? 0), 0, ',', '.') ?></div>
        <div class="admin-stat-label">Dinonaktifkan</div>
    </article>
</div>

<section class="admin-panel">
    <div class="admin-panel-head">
        <div>
            <h2>Daftar Pengguna</h2>
            <p><?= count($users) ?> pengguna ditampilkan<?= $hasFilter ? ' sesuai filter' : '' ?>.</p>
        </div>
    </div>

    <form class="admin-filter-bar" method="GET" action="<?= e(url('/admin/pengguna')) ?>">
        <div class="admin-field">
            <label for="user-search">Cari nama atau email</label>
            <input class="admin-input" id="user-search" type="search" name="q" value="<?= e((string) $search) ?>" placeholder="Nama atau email pengguna">
        </div>
        <div class="admin-field is-narrow">
            <label for="user-status">Status</label>
            <select class="admin-input" id="user-status" name="status">
                <option value="">Semua status</option>
                <option value="active" <?= (string) $statusFilter === 'active' ? 'selected' : '' ?>>Aktif</option>
                <option value="suspended" <?= (string) $statusFilter === 'suspended' ? 'selected' : '' ?>>Ditangguhkan</option>
                <option value="disabled" <?= (string) $statusFilter === 'disabled' ? 'selected' : '' ?>>Dinonaktifkan</option>
            </select>
        </div>
        <div class="admin-form-actions">
            <button type="submit" class="btn btn-primary btn-md">
                <i data-lucide="filter" aria-hidden="true"></i>
                <span class="btn-label">Terapkan</span>
            </button>
            <?php if ($hasFilter): ?>
                <a class="btn btn-secondary btn-md" href="<?= e(url('/admin/pengguna')) ?>">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if (empty($users)): ?>
        <div class="admin-empty">Tidak ada pengguna yang cocok dengan filter.</div>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table is-medium admin-users-table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Status Akun</th>
                        <th>Bergabung</th>
                        <th class="admin-col-actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $row): ?>
                        <?php
                        $rowId = (int) $row['id'];
                        $isSelf = $rowId === $currentAdminId;
                        $rowStatus = (string) $row['status'];
                        $statusVariant = $statusVariants[$rowStatus] ?? 'neutral';
                        ?>
                        <tr>
                            <td>
                                <span class="admin-table-title"><?= e((string) $row['name']) ?><?= $isSelf ? ' (Anda)' : '' ?></span>
                            </td>
                            <td>
                                <span class="admin-users-email"><?= e((string) $row['email']) ?></span>
                            </td>
                            <td>
                                <span class="admin-badge is-<?= e($statusVariant) ?>"><?= e($statusLabels[$rowStatus] ?? $rowStatus) ?></span>
                            </td>
                            <td>
                                <span class="admin-users-date"><?= e(tanggal_indonesia((string) $row['created_at'], false)) ?></span>
                            </td>
                            <td class="admin-cell-actions">
                                <a class="admin-icon-btn"
                                   href="<?= e(url('/admin/pengguna/' . $rowId)) ?>"
                                   aria-label="Lihat detail pengguna <?= e((string) $row['name']) ?>"
                                   title="Detail pengguna">
                                    <i data-lucide="eye" aria-hidden="true"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
