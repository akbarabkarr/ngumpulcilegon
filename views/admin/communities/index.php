<?php
/**
 * Manajemen komunitas untuk admin.
 *
 * Variabel: $communities, $verificationCounts, $stats, $statusFilter,
 *           $search, $verificationMeta.
 */
$communities = is_array($communities ?? null) ? $communities : [];
$verificationCounts = is_array($verificationCounts ?? null) ? $verificationCounts : ['pending' => 0, 'approved' => 0, 'rejected' => 0, 'total' => 0];
$stats = is_array($stats ?? null) ? $stats : ['total' => 0, 'verified' => 0, 'members' => 0, 'events' => 0];
$verificationMeta = is_array($verificationMeta ?? null) ? $verificationMeta : [];
$statusFilter = (string) ($statusFilter ?? '');
$search = (string) ($search ?? '');
$hasFilter = $statusFilter !== '' || $search !== '';
?>

<div class="admin-page-head">
    <div>
        <h1>Manajemen Komunitas</h1>
        <p>Pantau komunitas warga Kota Cilegon, atur status publikasi dan unggulan, serta akses peninjauan verifikasi komunitas.</p>
    </div>
    <div class="admin-head-actions">
        <a class="btn btn-primary btn-md" href="<?= e(url('/admin/komunitas/verifikasi')) ?>">
            <i data-lucide="shield-check" aria-hidden="true"></i>
            <span class="btn-label">Verifikasi Komunitas<?= (int) ($verificationCounts['pending'] ?? 0) > 0 ? ' (' . (int) $verificationCounts['pending'] . ')' : '' ?></span>
        </a>
    </div>
</div>

<div class="admin-stat-grid">
    <article class="admin-stat" data-tone="primary">
        <div class="admin-stat-top"><span class="admin-stat-icon" aria-hidden="true"><i data-lucide="users-round"></i></span></div>
        <div class="admin-stat-value"><?= number_format((int) ($stats['total'] ?? 0), 0, ',', '.') ?></div>
        <div class="admin-stat-label">Komunitas Aktif</div>
    </article>
    <article class="admin-stat" data-tone="success">
        <div class="admin-stat-top"><span class="admin-stat-icon is-success" aria-hidden="true"><i data-lucide="shield-check"></i></span></div>
        <div class="admin-stat-value"><?= number_format((int) ($stats['verified'] ?? 0), 0, ',', '.') ?></div>
        <div class="admin-stat-label">Terverifikasi</div>
    </article>
    <article class="admin-stat" data-tone="warning">
        <div class="admin-stat-top"><span class="admin-stat-icon is-warning" aria-hidden="true"><i data-lucide="clock"></i></span></div>
        <div class="admin-stat-value"><?= number_format((int) ($verificationCounts['pending'] ?? 0), 0, ',', '.') ?></div>
        <div class="admin-stat-label">Verifikasi Menunggu</div>
    </article>
    <article class="admin-stat" data-tone="neutral">
        <div class="admin-stat-top"><span class="admin-stat-icon is-dark" aria-hidden="true"><i data-lucide="calendar-heart"></i></span></div>
        <div class="admin-stat-value"><?= number_format((int) ($stats['events'] ?? 0), 0, ',', '.') ?></div>
        <div class="admin-stat-label">Event Komunitas</div>
    </article>
</div>

<section class="admin-panel">
    <div class="admin-panel-head">
        <div>
            <h2>Daftar Komunitas</h2>
            <p><?= count($communities) ?> komunitas ditampilkan<?= $hasFilter ? ' sesuai filter' : '' ?>.</p>
        </div>
    </div>

    <form class="admin-filter-bar" method="GET" action="<?= e(url('/admin/komunitas')) ?>">
        <div class="admin-field">
            <label for="community-search">Cari komunitas</label>
            <input class="admin-input" id="community-search" type="search" name="q" value="<?= e($search) ?>" placeholder="Nama komunitas, slug, pengelola, atau kecamatan">
        </div>
        <div class="admin-field is-narrow">
            <label for="community-status">Status publikasi</label>
            <select class="admin-input" id="community-status" name="status">
                <option value="">Semua status</option>
                <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Aktif</option>
                <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
            </select>
        </div>
        <div class="admin-form-actions">
            <button type="submit" class="btn btn-primary btn-md">
                <i data-lucide="filter" aria-hidden="true"></i>
                <span class="btn-label">Terapkan</span>
            </button>
            <?php if ($hasFilter): ?>
                <a class="btn btn-secondary btn-md" href="<?= e(url('/admin/komunitas')) ?>">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if ($communities === []): ?>
        <div class="admin-empty">Tidak ada komunitas yang cocok dengan filter saat ini.</div>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table is-xl">
                <thead>
                    <tr>
                        <th>Komunitas</th>
                        <th>Pengelola Utama</th>
                        <th>Wilayah</th>
                        <th>Anggota</th>
                        <th>Verifikasi</th>
                        <th>Status</th>
                        <th class="admin-col-actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($communities as $item): ?>
                        <?php
                        $communityId = (int) ($item['id'] ?? 0);
                        $itemSlug = (string) ($item['slug'] ?? '');
                        $itemName = (string) ($item['name'] ?? 'Komunitas');
                        $itemActive = (string) ($item['status'] ?? 'active') === 'active';
                        $itemFeatured = (int) ($item['is_featured'] ?? 0) === 1;
                        $itemVerification = (string) ($item['verification_status'] ?? 'unverified');
                        $itemMeta = $verificationMeta[$itemVerification] ?? ['label' => 'Belum Terverifikasi', 'variant' => 'neutral', 'icon' => 'shield'];
                        $pendingMembersCount = (int) ($item['pending_members_count'] ?? 0);
                        ?>
                        <tr>
                            <td>
                                <div class="admin-table-entity">
                                    <?= render_component('community-logo', ['community' => $item, 'size' => 'xs']) ?>
                                    <div>
                                        <a class="admin-table-title" href="<?= e(url('/komunitas/' . rawurlencode($itemSlug))) ?>" target="_blank" rel="noopener"><?= e($itemName) ?></a>
                                        <span class="admin-table-sub"><?= e((string) ($item['category_name'] ?? 'Komunitas')) ?><?= $itemFeatured ? ' - Unggulan' : '' ?></span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="admin-table-name"><?= e((string) ($item['manager_name'] ?? '-')) ?></span>
                                <span class="admin-table-sub"><?= e((string) ($item['manager_email'] ?? '')) ?></span>
                            </td>
                            <td>
                                <span><?= e((string) ($item['district_name'] ?? '-')) ?></span>
                                <span class="admin-table-sub">Kota Cilegon</span>
                            </td>
                            <td>
                                <span><?= number_format((int) ($item['members_count'] ?? 0), 0, ',', '.') ?> anggota</span>
                                <?php if ($pendingMembersCount > 0): ?>
                                    <span class="admin-table-sub"><?= $pendingMembersCount ?> permintaan menunggu</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="admin-badge is-<?= e((string) $itemMeta['variant']) ?>">
                                    <i data-lucide="<?= e((string) $itemMeta['icon']) ?>" aria-hidden="true"></i>
                                    <?= e((string) $itemMeta['label']) ?>
                                </span>
                            </td>
                            <td>
                                <span class="admin-badge is-<?= $itemActive ? 'success' : 'warning' ?>">
                                    <i data-lucide="<?= $itemActive ? 'check-circle-2' : 'pause-circle' ?>" aria-hidden="true"></i>
                                    <?= $itemActive ? 'Aktif' : 'Nonaktif' ?>
                                </span>
                                <?php if ($itemFeatured): ?>
                                    <span class="admin-table-sub">Unggulan</span>
                                <?php endif; ?>
                            </td>
                            <td class="admin-cell-actions">
                                <?= render_component('action-menu', [
                                    'id' => 'community-actions-' . $communityId,
                                    'label' => 'Aksi untuk komunitas ' . $itemName,
                                    'items' => [
                                        [
                                            'type' => 'link',
                                            'label' => 'Lihat Halaman Publik',
                                            'icon' => 'external-link',
                                            'href' => url('/komunitas/' . rawurlencode($itemSlug)),
                                            'target' => '_blank',
                                            'rel' => 'noopener',
                                            'tone' => 'primary',
                                        ],
                                        [
                                            'type' => 'form',
                                            'label' => $itemFeatured ? 'Lepas dari Unggulan' : 'Tandai Unggulan',
                                            'icon' => 'sparkles',
                                            'action' => url('/admin/komunitas/' . $communityId . '/unggulan'),
                                            'fields' => ['return_to' => '/admin/komunitas'],
                                            'confirm' => $itemFeatured
                                                ? 'Lepas komunitas ini dari daftar unggulan direktori?'
                                                : 'Tandai komunitas ini sebagai unggulan di direktori?',
                                        ],
                                        [
                                            'type' => 'form',
                                            'label' => $itemActive ? 'Nonaktifkan Komunitas' : 'Aktifkan Komunitas',
                                            'icon' => $itemActive ? 'pause-circle' : 'play-circle',
                                            'action' => url('/admin/komunitas/' . $communityId . '/status'),
                                            'fields' => ['return_to' => '/admin/komunitas'],
                                            'confirm' => $itemActive
                                                ? 'Nonaktifkan komunitas ini? Komunitas tidak akan tampil di direktori publik.'
                                                : 'Aktifkan kembali komunitas ini agar tampil di direktori publik?',
                                            'confirm_title' => $itemActive ? 'Nonaktifkan Komunitas' : 'Aktifkan Komunitas',
                                            'confirm_label' => $itemActive ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan',
                                            'tone' => $itemActive ? 'danger' : 'primary',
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
