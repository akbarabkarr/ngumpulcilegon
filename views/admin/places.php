<?php
/**
 * Manajemen tempat Cilegon Places.
 *
 * Variabel: $places, $categories, $search, $statusFilter, $categoryFilter.
 */
$places = is_array($places ?? null) ? $places : [];
$categories = is_array($categories ?? null) ? $categories : [];
$categoryFilter = isset($categoryFilter) ? (int) $categoryFilter : 0;
?>

<div class="admin-page-head">
    <div>
        <h1>Manajemen Tempat</h1>
        <p>Kelola tempat Cilegon Places di wilayah Kota Cilegon: kategori, foto, fasilitas, koordinat, dan verifikasi.</p>
    </div>
    <div class="admin-head-actions">
        <a class="btn btn-secondary btn-md" href="<?= e(url('/admin/tempat/kategori')) ?>">
            <i data-lucide="map" aria-hidden="true"></i>
            <span class="btn-label">Kategori Tempat</span>
        </a>
        <a class="btn btn-primary btn-md" href="<?= e(url('/admin/tempat/buat')) ?>">
            <i data-lucide="plus" aria-hidden="true"></i>
            <span class="btn-label">Tambah Tempat</span>
        </a>
    </div>
</div>

<section class="admin-panel">
    <div class="admin-panel-head">
        <div>
            <h2>Daftar Tempat</h2>
            <p><?= count($places) ?> tempat ditampilkan<?= (string) $search !== '' || (string) $statusFilter !== '' || $categoryFilter > 0 ? ' sesuai filter' : '' ?>.</p>
        </div>
    </div>

    <form class="admin-filter-bar" method="GET" action="<?= e(url('/admin/tempat')) ?>">
        <div class="admin-field">
            <label for="place-search">Cari tempat, alamat, kecamatan, kelurahan, atau kategori</label>
            <input class="admin-input" id="place-search" type="search" name="q" value="<?= e((string) $search) ?>" placeholder="Nama tempat, alamat, kecamatan, kelurahan">
        </div>
        <div class="admin-field is-narrow">
            <label for="place-category-filter">Kategori</label>
            <select class="admin-input" id="place-category-filter" name="category">
                <option value="">Semua kategori</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= (int) $category['id'] ?>" <?= $categoryFilter === (int) $category['id'] ? 'selected' : '' ?>>
                        <?= e((string) $category['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="admin-field is-narrow">
            <label for="place-status">Status</label>
            <select class="admin-input" id="place-status" name="status">
                <option value="">Semua status</option>
                <option value="active" <?= (string) $statusFilter === 'active' ? 'selected' : '' ?>>Aktif</option>
                <option value="inactive" <?= (string) $statusFilter === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
            </select>
        </div>
        <div class="admin-form-actions">
            <button type="submit" class="btn btn-primary btn-md">
                <i data-lucide="filter" aria-hidden="true"></i>
                <span class="btn-label">Terapkan</span>
            </button>
            <?php if ((string) $search !== '' || (string) $statusFilter !== '' || $categoryFilter > 0): ?>
                <a class="btn btn-secondary btn-md" href="<?= e(url('/admin/tempat')) ?>">Reset</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if (empty($places)): ?>
        <div class="admin-empty">Belum ada tempat terdaftar yang cocok dengan filter.</div>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Tempat</th>
                        <th>Kategori</th>
                        <th>Kecamatan</th>
                        <th>Koordinat</th>
                        <th>Status</th>
                        <th>Verifikasi</th>
                        <th class="admin-col-actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($places as $place): ?>
                        <?php
                        $placeId = (int) $place['id'];
                        $lat = (string) $place['latitude'];
                        $lng = (string) $place['longitude'];
                        $isActive = (string) $place['status'] === 'active';
                        $isVerified = (int) ($place['is_verified'] ?? 0) === 1;
                        $isFeatured = (int) ($place['is_featured'] ?? 0) === 1;
                        $slug = (string) ($place['slug'] ?? '');
                        $photo = trim((string) ($place['photo'] ?? ''));
                        $categoryIcon = preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($place['category_icon'] ?? ''))) ?: 'map-pin';
                        ?>
                        <tr>
                            <td>
                                <div class="admin-place-cell">
                                    <?php if ($photo !== ''): ?>
                                        <img class="admin-place-thumb" src="<?= e(url(ltrim($photo, '/'))) ?>" alt="">
                                    <?php else: ?>
                                        <span class="admin-place-thumb is-placeholder" aria-hidden="true"><i data-lucide="<?= e($categoryIcon) ?>"></i></span>
                                    <?php endif; ?>
                                    <span>
                                        <span class="admin-table-title">
                                            <?= e((string) $place['name']) ?>
                                            <?php if ($isFeatured): ?><span class="admin-badge is-warning">Unggulan</span><?php endif; ?>
                                        </span>
                                        <span class="admin-table-sub"><?= e((string) $place['address']) ?></span>
                                    </span>
                                </div>
                            </td>
                            <td><?= e((string) ($place['category_name'] ?? 'Belum ada kategori')) ?></td>
                            <td>
                                <?= e((string) ($place['district_name'] ?? '-')) ?>
                                <?php if (($place['village_name'] ?? '') !== ''): ?>
                                    <span class="admin-table-sub"><?= e((string) $place['village_name']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="admin-coord"><?= e($lat) ?>, <?= e($lng) ?></span>
                            </td>
                            <td>
                                <span class="admin-badge is-<?= $isActive ? 'success' : 'neutral' ?>"><?= $isActive ? 'Aktif' : 'Nonaktif' ?></span>
                            </td>
                            <td>
                                <span class="admin-badge is-<?= $isVerified ? 'success' : 'neutral' ?>"><?= $isVerified ? 'Terverifikasi' : 'Belum' ?></span>
                            </td>
                            <td class="admin-cell-actions">
                                <?php
                                $items = [
                                    [
                                        'type' => 'link',
                                        'label' => 'Edit Tempat',
                                        'icon' => 'pencil',
                                        'href' => url('/admin/tempat/' . $placeId . '/edit'),
                                        'tone' => 'primary',
                                    ],
                                    [
                                        'type' => 'form',
                                        'label' => $isVerified ? 'Batalkan Verifikasi' : 'Verifikasi Tempat',
                                        'icon' => $isVerified ? 'shield-x' : 'shield-check',
                                        'action' => url('/admin/tempat/' . $placeId . '/verifikasi'),
                                    ],
                                ];

                                if ($slug !== '') {
                                    $items[] = [
                                        'type' => 'link',
                                        'label' => 'Lihat Halaman Publik',
                                        'icon' => 'external-link',
                                        'href' => url('/tempat/' . rawurlencode($slug)),
                                        'target' => '_blank',
                                        'rel' => 'noopener noreferrer',
                                    ];
                                }

                                $items[] = [
                                    'type' => 'link',
                                    'label' => 'Buka di Google Maps',
                                    'icon' => 'map-pin',
                                    'href' => 'https://www.google.com/maps?q=' . rawurlencode($lat . ',' . $lng),
                                    'target' => '_blank',
                                    'rel' => 'noopener noreferrer',
                                ];
                                $items[] = ['type' => 'divider'];
                                $items[] = [
                                    'type' => 'form',
                                    'label' => 'Hapus Tempat',
                                    'icon' => 'trash-2',
                                    'tone' => 'danger',
                                    'action' => url('/admin/tempat/' . $placeId . '/hapus'),
                                    'confirm' => 'Hapus tempat ini secara permanen? Foto tempat juga akan dihapus.',
                                    'confirm_title' => 'Hapus Tempat',
                                    'confirm_label' => 'Ya, hapus',
                                ];

                                echo render_component('action-menu', [
                                    'id' => 'place-actions-' . $placeId,
                                    'label' => 'Aksi untuk tempat ' . (string) $place['name'],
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
