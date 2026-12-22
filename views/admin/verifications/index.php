<?php
/**
 * Daftar pengajuan verifikasi penyelenggara untuk admin.
 *
 * Variabel: $verifications, $counts, $statusFilter, $search,
 *           $submissionMeta, $verificationMeta.
 */
$verifications = is_array($verifications ?? null) ? $verifications : [];
$counts = is_array($counts ?? null) ? $counts : ['pending' => 0, 'approved' => 0, 'rejected' => 0, 'total' => 0];
$submissionMeta = is_array($submissionMeta ?? null) ? $submissionMeta : [];
$statusFilter = (string) ($statusFilter ?? '');
$search = (string) ($search ?? '');
?>

<div class="admin-page-head">
    <div>
        <h1>Verifikasi Penyelenggara</h1>
        <p>Tinjau pengajuan profil penyelenggara beserta bukti pendukung. Verifikasi bersifat opsional dan tidak mengubah role pengguna.</p>
    </div>
</div>

<div class="admin-stat-grid">
    <article class="admin-stat" data-tone="warning">
        <div class="admin-stat-top"><span class="admin-stat-icon is-warning" aria-hidden="true"><i data-lucide="clock"></i></span></div>
        <div class="admin-stat-value"><?= (int) ($counts['pending'] ?? 0) ?></div>
        <div class="admin-stat-label">Menunggu Tinjauan</div>
    </article>
    <article class="admin-stat" data-tone="success">
        <div class="admin-stat-top"><span class="admin-stat-icon is-success" aria-hidden="true"><i data-lucide="shield-check"></i></span></div>
        <div class="admin-stat-value"><?= (int) ($counts['approved'] ?? 0) ?></div>
        <div class="admin-stat-label">Disetujui</div>
    </article>
    <article class="admin-stat" data-tone="danger">
        <div class="admin-stat-top"><span class="admin-stat-icon is-danger" aria-hidden="true"><i data-lucide="shield-x"></i></span></div>
        <div class="admin-stat-value"><?= (int) ($counts['rejected'] ?? 0) ?></div>
        <div class="admin-stat-label">Ditolak</div>
    </article>
    <article class="admin-stat" data-tone="neutral">
        <div class="admin-stat-top"><span class="admin-stat-icon is-dark" aria-hidden="true"><i data-lucide="files"></i></span></div>
        <div class="admin-stat-value"><?= (int) ($counts['total'] ?? 0) ?></div>
        <div class="admin-stat-label">Total Pengajuan</div>
    </article>
</div>

<section class="admin-panel">
    <div class="admin-panel-head">
        <div>
            <h2>Daftar Pengajuan Verifikasi</h2>
            <p><?= count($verifications) ?> pengajuan ditampilkan<?= $search !== '' || $statusFilter !== '' ? ' sesuai filter' : '' ?>.</p>
        </div>
    </div>

    <form class="admin-filter-bar" method="GET" action="<?= e(url('/admin/verifikasi')) ?>">
        <div class="admin-field">
            <label for="verification-search">Cari organisasi atau pengguna</label>
            <input class="admin-input" id="verification-search" type="search" name="q" value="<?= e($search) ?>" placeholder="Nama organisasi, nama pengguna, atau email">
        </div>
        <div class="admin-field is-narrow">
            <label for="verification-status">Status pengajuan</label>
            <select class="admin-input" id="verification-status" name="status">
                <option value="">Semua status</option>
                <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Menunggu Tinjauan (<?= (int) ($counts['pending'] ?? 0) ?>)</option>
                <option value="approved" <?= $statusFilter === 'approved' ? 'selected' : '' ?>>Disetujui (<?= (int) ($counts['approved'] ?? 0) ?>)</option>
                <option value="rejected" <?= $statusFilter === 'rejected' ? 'selected' : '' ?>>Ditolak (<?= (int) ($counts['rejected'] ?? 0) ?>)</option>
            </select>
        </div>
        <div class="admin-form-actions">
            <button type="submit" class="btn btn-primary btn-md">
                <i data-lucide="filter" aria-hidden="true"></i>
                <span class="btn-label">Terapkan</span>
            </button>
            <?php if ($search !== '' || $statusFilter !== ''): ?>
                <a class="btn btn-secondary btn-md" href="<?= e(url('/admin/verifikasi')) ?>">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if ($verifications === []): ?>
        <div class="admin-empty">Tidak ada pengajuan verifikasi yang cocok dengan filter.</div>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table is-xl">
                <thead>
                    <tr>
                        <th>Organisasi</th>
                        <th>Pemilik Akun</th>
                        <th>Dikirim</th>
                        <th>Status</th>
                        <th class="admin-col-actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($verifications as $item): ?>
                        <?php
                        $itemId = (int) $item['id'];
                        $itemStatus = (string) ($item['status'] ?? 'pending');
                        $meta = $submissionMeta[$itemStatus] ?? ['label' => ucfirst($itemStatus), 'variant' => 'neutral', 'icon' => 'clock'];
                        ?>
                        <tr>
                            <td>
                                <a class="admin-table-title" href="<?= e(url('/admin/verifikasi/' . $itemId)) ?>"><?= e((string) ($item['organization_name'] ?? '-')) ?></a>
                                <span class="admin-table-sub"><?= e((string) ($item['organization_type'] ?? '-')) ?><?= !empty($item['district_name']) ? ' - ' . e((string) $item['district_name']) : '' ?></span>
                            </td>
                            <td>
                                <span class="admin-table-name"><?= e((string) ($item['owner_name'] ?? '-')) ?></span>
                                <span class="admin-table-sub"><?= e((string) ($item['owner_email'] ?? '')) ?></span>
                            </td>
                            <td>
                                <span><?= e(tanggal_indonesia((string) ($item['submitted_at'] ?? ''), true)) ?></span>
                                <span class="admin-table-sub"><?= !empty($item['evidence_path']) ? 'Bukti terlampir' : 'Tanpa bukti' ?></span>
                            </td>
                            <td>
                                <span class="admin-badge is-<?= e((string) $meta['variant']) ?>">
                                    <i data-lucide="<?= e((string) $meta['icon']) ?>" aria-hidden="true"></i>
                                    <?= e((string) $meta['label']) ?>
                                </span>
                            </td>
                            <td class="admin-cell-actions">
                                <?= render_component('action-menu', [
                                    'id' => 'verification-actions-' . $itemId,
                                    'label' => 'Aksi untuk pengajuan ' . (string) ($item['organization_name'] ?? ''),
                                    'items' => [
                                        [
                                            'type' => 'link',
                                            'label' => $itemStatus === 'pending' ? 'Tinjau Pengajuan' : 'Lihat Detail',
                                            'icon' => 'search-check',
                                            'href' => url('/admin/verifikasi/' . $itemId),
                                            'tone' => 'primary',
                                        ],
                                    ],
                                ]) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
