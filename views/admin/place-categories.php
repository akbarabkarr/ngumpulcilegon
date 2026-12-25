<?php
/**
 * Manajemen kategori tempat Cilegon Places.
 *
 * Variabel: $categories.
 */
$categories = is_array($categories ?? null) ? $categories : [];
$errors = flash('errors', []);
$errors = is_array($errors) ? $errors : [];
?>

<div class="admin-page-head">
    <div>
        <h1>Kategori Tempat</h1>
        <p>Tambah, ubah, nonaktifkan, atau hapus kategori Cilegon Places. Kategori nonaktif tidak tampil di filter publik.</p>
    </div>
    <div class="admin-head-actions">
        <a class="btn btn-secondary btn-md" href="<?= e(url('/admin/tempat')) ?>">
            <i data-lucide="arrow-left" aria-hidden="true"></i>
            <span class="btn-label">Kembali ke Tempat</span>
        </a>
    </div>
</div>

<div class="admin-columns">
    <section class="admin-panel">
        <div class="admin-panel-head">
            <div>
                <h2>Daftar Kategori Tempat</h2>
                <p><?= count($categories) ?> kategori terdaftar.</p>
            </div>
        </div>

        <?php if (empty($categories)): ?>
            <div class="admin-empty">Belum ada kategori tempat.</div>
        <?php else: ?>
            <div class="admin-table-wrap">
                <table class="admin-table is-medium">
                    <thead>
                        <tr>
                            <th>Nama &amp; Slug</th>
                            <th>Ikon (Lucide)</th>
                            <th>Urutan</th>
                            <th>Status</th>
                            <th>Tempat</th>
                            <th class="admin-col-actions">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $category): ?>
                            <?php $categoryId = (int) $category['id']; ?>
                            <tr>
                                <td>
                                    <form id="pcat-edit-<?= $categoryId ?>" method="POST" action="<?= e(url('/admin/tempat/kategori/' . $categoryId)) ?>">
                                        <?= csrf_field() ?>
                                    </form>
                                    <label class="sr-only" for="pcat-name-<?= $categoryId ?>">Nama kategori</label>
                                    <input class="admin-input" form="pcat-edit-<?= $categoryId ?>" id="pcat-name-<?= $categoryId ?>" type="text" name="name" value="<?= e((string) $category['name']) ?>" maxlength="100" required>
                                    <span class="admin-table-sub">slug: <?= e((string) $category['slug']) ?></span>
                                </td>
                                <td>
                                    <label class="sr-only" for="pcat-icon-<?= $categoryId ?>">Ikon kategori</label>
                                    <input class="admin-input" form="pcat-edit-<?= $categoryId ?>" id="pcat-icon-<?= $categoryId ?>" type="text" name="icon" value="<?= e((string) $category['icon']) ?>" maxlength="40" pattern="[a-z0-9-]{2,40}" required>
                                </td>
                                <td>
                                    <label class="sr-only" for="pcat-order-<?= $categoryId ?>">Urutan</label>
                                    <input class="admin-input" form="pcat-edit-<?= $categoryId ?>" id="pcat-order-<?= $categoryId ?>" type="number" name="sort_order" value="<?= (int) ($category['sort_order'] ?? 0) ?>" min="0" max="999" style="width:5.5rem">
                                </td>
                                <td>
                                    <label class="sr-only" for="pcat-status-<?= $categoryId ?>">Status kategori</label>
                                    <select class="admin-input" form="pcat-edit-<?= $categoryId ?>" id="pcat-status-<?= $categoryId ?>" name="status">
                                        <option value="active" <?= (string) $category['status'] === 'active' ? 'selected' : '' ?>>Aktif</option>
                                        <option value="inactive" <?= (string) $category['status'] === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
                                    </select>
                                </td>
                                <td>
                                    <span class="admin-badge is-neutral"><?= (int) ($category['places_count'] ?? 0) ?> tempat</span>
                                </td>
                                <td class="admin-cell-actions">
                                    <?php
                                    $categoryActions = [
                                        [
                                            'type' => 'submit',
                                            'label' => 'Simpan Perubahan',
                                            'icon' => 'save',
                                            'form' => 'pcat-edit-' . $categoryId,
                                            'tone' => 'primary',
                                        ],
                                    ];

                                    if ((int) ($category['places_count'] ?? 0) === 0) {
                                        $categoryActions[] = ['type' => 'divider'];
                                        $categoryActions[] = [
                                            'type' => 'form',
                                            'label' => 'Hapus Kategori',
                                            'icon' => 'trash-2',
                                            'tone' => 'danger',
                                            'action' => url('/admin/tempat/kategori/' . $categoryId . '/hapus'),
                                            'confirm' => 'Hapus kategori tempat ini secara permanen?',
                                            'confirm_title' => 'Hapus Kategori Tempat',
                                            'confirm_label' => 'Ya, hapus',
                                        ];
                                    }

                                    echo render_component('action-menu', [
                                        'id' => 'place-category-actions-' . $categoryId,
                                        'label' => 'Aksi untuk kategori tempat ' . (string) $category['name'],
                                        'items' => $categoryActions,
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

    <aside>
        <section class="admin-panel">
            <div class="admin-panel-head">
                <div>
                    <h2>Tambah Kategori Tempat</h2>
                    <p>Slug dibuat otomatis dari nama kategori.</p>
                </div>
            </div>
            <div class="admin-panel-body">
                <?php if (!empty($errors)): ?>
                    <div class="admin-alert is-danger is-spaced">
                        <i data-lucide="circle-alert" aria-hidden="true"></i>
                        <div>
                            <?php foreach ($errors as $message): ?>
                                <div><?= e((string) $message) ?></div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?= e(url('/admin/tempat/kategori')) ?>" class="form-stack">
                    <?= csrf_field() ?>
                    <div class="admin-field">
                        <label for="new-pcat-name">Nama kategori</label>
                        <input class="admin-input" id="new-pcat-name" type="text" name="name" value="<?= e((string) old('name', '')) ?>" maxlength="100" required placeholder="Contoh: Taman dan Ruang Publik">
                    </div>
                    <div class="admin-field">
                        <label for="new-pcat-icon">Ikon Lucide</label>
                        <input class="admin-input" id="new-pcat-icon" type="text" name="icon" value="<?= e((string) old('icon', 'map-pin')) ?>" maxlength="40" pattern="[a-z0-9-]{2,40}" required>
                        <span class="admin-field-hint">Contoh: tree-pine, building-2, trophy, utensils, map-pin.</span>
                    </div>
                    <div class="admin-field">
                        <label for="new-pcat-order">Urutan tampil</label>
                        <input class="admin-input" id="new-pcat-order" type="number" name="sort_order" value="<?= e((string) old('sort_order', '10')) ?>" min="0" max="999">
                    </div>
                    <div class="admin-field">
                        <label for="new-pcat-description">Deskripsi singkat</label>
                        <input class="admin-input" id="new-pcat-description" type="text" name="description" value="<?= e((string) old('description', '')) ?>" maxlength="255" placeholder="Opsional">
                    </div>
                    <div class="admin-field">
                        <label for="new-pcat-status">Status</label>
                        <select class="admin-input" id="new-pcat-status" name="status">
                            <option value="active" selected>Aktif</option>
                            <option value="inactive">Nonaktif</option>
                        </select>
                    </div>
                    <div class="admin-form-actions">
                        <button type="submit" class="btn btn-primary btn-md">
                            <i data-lucide="plus" aria-hidden="true"></i>
                            <span class="btn-label">Tambah Kategori</span>
                        </button>
                    </div>
                </form>
            </div>
        </section>
    </aside>
</div>
