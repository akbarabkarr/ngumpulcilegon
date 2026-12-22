<?php
/**
 * Manajemen tempat terdaftar.
 *
 * Variabel: $places, $search, $statusFilter.
 */
$places = is_array($places ?? null) ? $places : [];
?>

<div class="admin-page-head">
    <div>
        <h1>Manajemen Tempat</h1>
        <p>Kelola tempat terdaftar di wilayah Kota Cilegon beserta koordinat, kecamatan, dan kelurahannya.</p>
    </div>
    <div class="admin-head-actions">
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
            <p><?= count($places) ?> tempat ditampilkan<?= (string) $search !== '' || (string) $statusFilter !== '' ? ' sesuai filter' : '' ?>.</p>
        </div>
    </div>

    <form class="admin-filter-bar" method="GET" action="<?= e(url('/admin/tempat')) ?>">
        <div class="admin-field">
            <label for="place-search">Cari tempat, alamat, kecamatan, atau kelurahan</label>
            <input class="admin-input" id="place-search" type="search" name="q" value="<?= e((string) $search) ?>" placeholder="Nama tempat, alamat, kecamatan, kelurahan">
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
            <?php if ((string) $search !== '' || (string) $statusFilter !== ''): ?>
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
                        <th>Kecamatan</th>
                        <th>Kelurahan</th>
                        <th>Koordinat</th>
                        <th>Status</th>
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
                        ?>
                        <tr>
                            <td>
                                <span class="admin-table-title"><?= e((string) $place['name']) ?></span>
                                <span class="admin-table-sub"><?= e((string) $place['address']) ?></span>
                            </td>
                            <td><?= e((string) ($place['district_name'] ?? '-')) ?></td>
                            <td><?= e((string) ($place['village_name'] ?? '-')) ?></td>
                            <td>
                                <span class="admin-coord"><?= e($lat) ?>, <?= e($lng) ?></span>
                            </td>
                            <td>
                                <span class="admin-badge is-<?= $isActive ? 'success' : 'neutral' ?>"><?= $isActive ? 'Aktif' : 'Nonaktif' ?></span>
                            </td>
                            <td class="admin-cell-actions">
                                <?= render_component('action-menu', [
                                    'id' => 'place-actions-' . $placeId,
                                    'label' => 'Aksi untuk tempat ' . (string) $place['name'],
                                    'items' => [
                                        [
                                            'type' => 'link',
                                            'label' => 'Edit Tempat',
                                            'icon' => 'pencil',
                                            'href' => url('/admin/tempat/' . $placeId . '/edit'),
                                            'tone' => 'primary',
                                        ],
                                        [
                                            'type' => 'link',
                                            'label' => 'Buka di Google Maps',
                                            'icon' => 'map-pin',
                                            'href' => 'https://www.google.com/maps?q=' . rawurlencode($lat . ',' . $lng),
                                            'target' => '_blank',
                                            'rel' => 'noopener noreferrer',
                                        ],
                                        ['type' => 'divider'],
                                        [
                                            'type' => 'form',
                                            'label' => 'Hapus Tempat',
                                            'icon' => 'trash-2',
                                            'tone' => 'danger',
                                            'action' => url('/admin/tempat/' . $placeId . '/hapus'),
                                            'confirm' => 'Hapus tempat ini secara permanen?',
                                            'confirm_title' => 'Hapus Tempat',
                                            'confirm_label' => 'Ya, hapus',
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
