<?php
/**
 * Manajemen UMKM (UMKM Discovery).
 *
 * Variabel: $umkmList, $categories, $search, $statusFilter, $verificationFilter, $categoryFilter.
 */
$umkmList = is_array($umkmList ?? null) ? $umkmList : [];
$categories = is_array($categories ?? null) ? $categories : [];
$categoryFilter = isset($categoryFilter) ? (int) $categoryFilter : 0;
$verificationFilter = (string) ($verificationFilter ?? '');
?>

<div class="admin-page-head">
    <div>
        <h1>Manajemen UMKM</h1>
        <p>Kelola direktori UMKM Kota Cilegon: kategori, foto, kontak, koordinat, verifikasi, dan UMKM pilihan.</p>
    </div>
    <div class="admin-head-actions">
        <a class="btn btn-secondary btn-md" href="<?= e(url('/admin/umkm/kategori')) ?>">
            <i data-lucide="tags" aria-hidden="true"></i>
            <span class="btn-label">Kategori UMKM</span>
        </a>
        <a class="btn btn-primary btn-md" href="<?= e(url('/admin/umkm/buat')) ?>">
            <i data-lucide="plus" aria-hidden="true"></i>
            <span class="btn-label">Tambah UMKM</span>
        </a>
    </div>
</div>

<section class="admin-panel">
    <div class="admin-panel-head">
        <div>
            <h2>Daftar UMKM</h2>
            <p><?= count($umkmList) ?> UMKM ditampilkan<?= (string) $search !== '' || (string) $statusFilter !== '' || (string) $verificationFilter !== '' || $categoryFilter > 0 ? ' sesuai filter' : '' ?>.</p>
        </div>
    </div>

    <form class="admin-filter-bar" method="GET" action="<?= e(url('/admin/umkm')) ?>">
        <div class="admin-field">
            <label for="umkm-search">Cari UMKM, alamat, deskripsi, kecamatan, atau kategori</label>
            <input class="admin-input" id="umkm-search" type="search" name="q" value="<?= e((string) $search) ?>" placeholder="Nama UMKM, alamat, kecamatan">
        </div>
        <div class="admin-field is-narrow">
            <label for="umkm-category-filter">Kategori</label>
            <select class="admin-input" id="umkm-category-filter" name="category">
                <option value="">Semua kategori</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= $categoryFilter === (int) $category['id'] ? 'selected' : '' ?>>
                        <?= e((string) $category['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="admin-field is-narrow">
            <label for="umkm-status">Status</label>
            <select class="admin-input" id="umkm-status" name="status">
                <option value="">Semua status</option>
                <option value="active" <?= (string) $statusFilter === 'active' ? 'selected' : '' ?>>Aktif</option>
                <option value="inactive" <?= (string) $statusFilter === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
            </select>
        </div>
        <div class="admin-field is-narrow">
            <label for="umkm-verification">Verifikasi</label>
            <select class="admin-input" id="umkm-verification" name="verification">
                <option value="">Semua</option>
                <option value="verified" <?= $verificationFilter === 'verified' ? 'selected' : '' ?>>Terverifikasi</option>
                <option value="unverified" <?= $verificationFilter === 'unverified' ? 'selected' : '' ?>>Belum terverifikasi</option>
            </select>
        </div>
        <div class="admin-form-actions">
            <button type="submit" class="btn btn-primary btn-md">
                <i data-lucide="filter" aria-hidden="true"></i>
                <span class="btn-label">Terapkan</span>
            </button>
            <?php if ((string) $search !== '' || (string) $statusFilter !== '' || (string) $verificationFilter !== '' || $categoryFilter > 0): ?>
                <a class="btn btn-secondary btn-md" href="<?= e(url('/admin/umkm')) ?>">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if (empty($umkmList)): ?>
        <div class="admin-empty">Belum ada UMKM terdaftar yang cocok dengan filter.</div>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>UMKM</th>
                        <th>Kategori</th>
                        <th>Kecamatan</th>
                        <th>Status</th>
                        <th>Verifikasi</th>
                        <th>Pilihan</th>
                        <th class="admin-col-actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($umkmList as $item): ?>
                        <?php
                        $umkmId = (int) $item['id'];
                        $isActive = (string) $item['status'] === 'active';
                        $isVerified = (string) ($item['verification_status'] ?? '') === 'approved';
                        $isFeatured = (int) ($item['is_featured'] ?? 0) === 1;
                        $slug = (string) ($item['slug'] ?? '');
                        $logo = trim((string) ($item['logo'] ?? ''));
                        $categoryIcon = preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($item['category_icon'] ?? ''))) ?: 'store';
                        $hasCoord = ($item['latitude'] ?? null) !== null && ($item['longitude'] ?? null) !== null;
                        ?>
                        <tr>
                            <td>
                                <div class="admin-place-cell">
                                    <?php if ($logo !== ''): ?>
                                        <img class="admin-place-thumb" src="<?= e(url(ltrim($logo, '/'))) ?>" alt="">
                                    <?php else: ?>
                                        <span class="admin-place-thumb is-placeholder" aria-hidden="true"><i data-lucide="<?= e($categoryIcon) ?>"></i></span>
                                    <?php endif; ?>
                                    <span>
                                        <span class="admin-table-title"><?= e((string) $item['name']) ?></span>
                                        <span class="admin-table-sub"><?= e((string) $item['address']) ?></span>
                                    </span>
                                </div>
                            </td>
                            <td><?= e((string) ($item['category_name'] ?? 'Belum ada kategori')) ?></td>
                            <td>
                                <?= e((string) ($item['district_name'] ?? '-')) ?>
                                <?php if (($item['village_name'] ?? '') !== ''): ?>
                                    <span class="admin-table-sub"><?= e((string) $item['village_name']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="admin-badge is-<?= $isActive ? 'success' : 'neutral' ?>"><?= $isActive ? 'Aktif' : 'Nonaktif' ?></span>
                            </td>
                            <td>
                                <span class="admin-badge is-<?= $isVerified ? 'success' : 'neutral' ?>"><?= $isVerified ? 'Terverifikasi' : 'Belum' ?></span>
                            </td>
                            <td>
                                <span class="admin-badge is-<?= $isFeatured ? 'warning' : 'neutral' ?>"><?= $isFeatured ? 'Pilihan' : 'Biasa' ?></span>
                            </td>
                            <td class="admin-cell-actions">
                                <?php
                                $items = [
                                    [
                                        'type' => 'link',
                                        'label' => 'Edit UMKM',
                                        'icon' => 'pencil',
                                        'href' => url('/admin/umkm/' . $umkmId . '/edit'),
                                        'tone' => 'primary',
                                    ],
                                    [
                                        'type' => 'form',
                                        'label' => $isVerified ? 'Batalkan Verifikasi' : 'Verifikasi UMKM',
                                        'icon' => $isVerified ? 'shield-x' : 'shield-check',
                                        'action' => url('/admin/umkm/' . $umkmId . '/verifikasi'),
                                    ],
                                ];

                                if ($slug !== '') {
                                    $items[] = [
                                        'type' => 'link',
                                        'label' => 'Lihat Halaman Publik',
                                        'icon' => 'external-link',
                                        'href' => url('/umkm/' . rawurlencode($slug)),
                                        'target' => '_blank',
                                        'rel' => 'noopener noreferrer',
                                    ];
                                }

                                if ($hasCoord) {
                                    $items[] = [
                                        'type' => 'link',
                                        'label' => 'Buka di Google Maps',
                                        'icon' => 'map-pin',
                                        'href' => 'https://www.google.com/maps?q=' . rawurlencode((string) $item['latitude'] . ',' . (string) $item['longitude']),
                                        'target' => '_blank',
                                        'rel' => 'noopener noreferrer',
                                    ];
                                }

                                $items[] = ['type' => 'divider'];
                                $items[] = [
                                    'type' => 'form',
                                    'label' => 'Hapus UMKM',
                                    'icon' => 'trash-2',
                                    'tone' => 'danger',
                                    'action' => url('/admin/umkm/' . $umkmId . '/hapus'),
                                    'confirm' => 'Hapus UMKM ini secara permanen? Foto UMKM juga akan dihapus.',
                                    'confirm_title' => 'Hapus UMKM',
                                    'confirm_label' => 'Ya, hapus',
                                ];

                                echo render_component('action-menu', [
                                    'id' => 'umkm-actions-' . $umkmId,
                                    'label' => 'Aksi untuk UMKM ' . (string) $item['name'],
                                    'items' => $items,
                                ]);
                                ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
