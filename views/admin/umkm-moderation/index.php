<?php
/**
 * Daftar pengajuan UMKM untuk moderasi admin.
 *
 * Variabel: $verifications, $counts, $statusFilter, $search, $statusMeta
 */
$verifications = is_array($verifications ?? null) ? $verifications : [];
$counts = is_array($counts ?? null) ? $counts : [];
$statusFilter = (string) ($statusFilter ?? '');
$search = (string) ($search ?? '');
$statusMeta = is_array($statusMeta ?? null) ? $statusMeta : [];

$variantBadge = static fn (string $status): string => (string) ($statusMeta[$status]['variant'] ?? 'neutral');
$statusLabel = static fn (string $status): string => (string) ($statusMeta[$status]['label'] ?? ucfirst($status));
$statusIcon = static fn (string $status): string => (string) ($statusMeta[$status]['icon'] ?? 'clock');
?>

<div class="admin-page-head">
    <div>
        <h1>Moderasi UMKM</h1>
        <p>Tinjau pengajuan pendaftaran UMKM dan perubahan data profil sebelum dipublikasikan di direktori UMKM Cilegon.</p>
    </div>
    <div class="admin-head-actions">
        <a class="btn btn-secondary btn-md" href="<?= e(url('/admin/umkm')) ?>">
            <i data-lucide="store" aria-hidden="true"></i>
            <span class="btn-label">Manajemen UMKM</span>
        </a>
    </div>
</div>

<div class="admin-stat-grid">
    <article class="admin-stat" data-tone="warning">
        <div class="admin-stat-top"><span class="admin-stat-icon is-warning" aria-hidden="true"><i data-lucide="clock"></i></span></div>
        <div class="admin-stat-value"><?= (int) ($counts['pending'] ?? 0) ?></div>
        <div class="admin-stat-label">Menunggu Moderasi</div>
    </article>
    <article class="admin-stat" data-tone="info">
        <div class="admin-stat-top"><span class="admin-stat-icon is-info" aria-hidden="true"><i data-lucide="search"></i></span></div>
        <div class="admin-stat-value"><?= (int) ($counts['under_review'] ?? 0) ?></div>
        <div class="admin-stat-label">Sedang Diperiksa</div>
    </article>
    <article class="admin-stat" data-tone="warning">
        <div class="admin-stat-top"><span class="admin-stat-icon is-warning" aria-hidden="true"><i data-lucide="triangle-alert"></i></span></div>
        <div class="admin-stat-value"><?= (int) ($counts['needs_revision'] ?? 0) ?></div>
        <div class="admin-stat-label">Perlu Perbaikan</div>
    </article>
    <article class="admin-stat" data-tone="success">
        <div class="admin-stat-top"><span class="admin-stat-icon is-success" aria-hidden="true"><i data-lucide="badge-check"></i></span></div>
        <div class="admin-stat-value"><?= (int) ($counts['approved'] ?? 0) ?></div>
        <div class="admin-stat-label">Disetujui</div>
    </article>
    <article class="admin-stat" data-tone="danger">
        <div class="admin-stat-top"><span class="admin-stat-icon is-danger" aria-hidden="true"><i data-lucide="x-circle"></i></span></div>
        <div class="admin-stat-value"><?= (int) ($counts['rejected'] ?? 0) ?></div>
        <div class="admin-stat-label">Ditolak</div>
    </article>
</div>

<section class="admin-panel">
    <div class="admin-panel-head">
        <div>
            <h2>Daftar Pengajuan UMKM</h2>
            <p><?= count($verifications) ?> pengajuan ditampilkan<?= $search !== '' || $statusFilter !== '' ? ' sesuai filter' : '' ?>.</p>
        </div>
    </div>

    <form class="admin-filter-bar" method="GET" action="<?= e(url('/admin/umkm/pengajuan')) ?>">
        <div class="admin-field">
            <label for="umkm-mod-search">Cari nama usaha atau pemilik</label>
            <input class="admin-input" id="umkm-mod-search" type="search" name="q" value="<?= e($search) ?>" placeholder="Nama usaha, nama pemilik, atau email">
        </div>
        <div class="admin-field is-narrow">
            <label for="umkm-mod-status">Status pengajuan</label>
            <select class="admin-input" id="umkm-mod-status" name="status">
                <option value="">Semua status</option>
                <?php foreach (['pending', 'under_review', 'needs_revision', 'approved', 'rejected'] as $key): ?>
                    <option value="<?= e($key) ?>" <?= $statusFilter === $key ? 'selected' : '' ?>>
                        <?= e($statusLabel($key)) ?> (<?= (int) ($counts[$key] ?? 0) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="admin-form-actions">
            <button type="submit" class="btn btn-primary btn-md">
                <i data-lucide="filter" aria-hidden="true"></i>
                <span class="btn-label">Terapkan</span>
            </button>
            <?php if ($search !== '' || $statusFilter !== ''): ?>
                <a class="btn btn-secondary btn-md" href="<?= e(url('/admin/umkm/pengajuan')) ?>">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if ($verifications === []): ?>
        <div class="admin-empty">Tidak ada pengajuan UMKM yang cocok dengan filter.</div>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Pengajuan</th>
                        <th>UMKM</th>
                        <th>Pemilik</th>
                        <th>Status</th>
                        <th>Dikirim</th>
                        <th class="admin-col-actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($verifications as $item): ?>
                        <?php
                        $verificationId = (int) ($item['id'] ?? 0);
                        $itemStatus = (string) ($item['status'] ?? 'pending');
                        $isRevision = (string) ($item['umkm_verification_status'] ?? '') === 'approved';
                        $umkmName = (string) ($item['umkm_name'] ?? '-');
                        ?>
                        <tr>
                            <td>
                                <strong>#<?= $verificationId ?></strong>
                                <span class="admin-table-sub"><?= $isRevision ? 'Perubahan data profil approved' : 'Pendaftaran UMKM baru' ?></span>
                            </td>
                            <td>
                                <?= e($umkmName) ?>
                                <span class="admin-table-sub">
                                    <?= e((string) ($item['category_name'] ?? 'Tanpa kategori')) ?> · <?= e((string) ($item['district_name'] ?? '-')) ?>
                                </span>
                            </td>
                            <td>
                                <?= e((string) ($item['owner_name_account'] ?? '-')) ?>
                                <span class="admin-table-sub"><?= e((string) ($item['owner_email'] ?? '-')) ?></span>
                            </td>
                            <td>
                                <span class="admin-badge is-<?= e($variantBadge($itemStatus)) ?>">
                                    <i data-lucide="<?= e($statusIcon($itemStatus)) ?>" aria-hidden="true"></i>
                                    <?= e($statusLabel($itemStatus)) ?>
                                </span>
                            </td>
                            <td>
                                <?= e(tanggal_indonesia((string) ($item['submitted_at'] ?? ''), true)) ?>
                                <?php if (!empty($item['reviewed_at'])): ?>
                                    <span class="admin-table-sub">Ditinjau <?= e(tanggal_indonesia((string) $item['reviewed_at'], true)) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="admin-cell-actions">
                                <a class="btn btn-primary btn-sm" href="<?= e(url('/admin/umkm/pengajuan/' . $verificationId)) ?>">
                                    <i data-lucide="eye" aria-hidden="true"></i>
                                    <span class="btn-label">Tinjau</span>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
