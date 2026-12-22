<?php
/**
 * Manajemen kategori event.
 *
 * Variabel: $categories.
 */
$categories = is_array($categories ?? null) ? $categories : [];
$errors = flash('errors', []);
$errors = is_array($errors) ? $errors : [];
?>

<div class="admin-page-head">
    <div>
        <h1>Manajemen Kategori</h1>
        <p>Tambah, ubah, nonaktifkan, atau hapus kategori event. Kategori nonaktif tidak tampil di formulir dan filter publik.</p>
    </div>
</div>

<div class="admin-columns">
    <section class="admin-panel">
        <div class="admin-panel-head">
            <div>
                <h2>Daftar Kategori</h2>
                <p><?= count($categories) ?> kategori terdaftar.</p>
            </div>
        </div>

        <?php if (empty($categories)): ?>
            <div class="admin-empty">Belum ada kategori.</div>
        <?php else: ?>
            <div class="admin-table-wrap">
                <table class="admin-table is-medium">
                    <thead>
                        <tr>
                            <th>Nama &amp; Slug</th>
                            <th>Ikon (Lucide)</th>
                            <th>Status</th>
                            <th>Event</th>
                            <th class="admin-col-actions">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $category): ?>
                            <?php $categoryId = (int) $category['id']; ?>
                            <tr>
                                <td>
                                    <form id="cat-edit-<?= $categoryId ?>" method="POST" action="<?= e(url('/admin/kategori/' . $categoryId)) ?>">
                                        <?= csrf_field() ?>
                                    </form>
                                    <label class="sr-only" for="cat-name-<?= $categoryId ?>">Nama kategori</label>
                                    <input class="admin-input" form="cat-edit-<?= $categoryId ?>" id="cat-name-<?= $categoryId ?>" type="text" name="name" value="<?= e((string) $category['name']) ?>" maxlength="80" required>
                                    <span class="admin-table-sub">slug: <?= e((string) $category['slug']) ?></span>
                                </td>
                                <td>
                                    <label class="sr-only" for="cat-icon-<?= $categoryId ?>">Ikon kategori</label>
                                    <input class="admin-input" form="cat-edit-<?= $categoryId ?>" id="cat-icon-<?= $categoryId ?>" type="text" name="icon" value="<?= e((string) $category['icon']) ?>" maxlength="40" pattern="[a-z0-9-]{2,40}" required>
                                </td>
                                <td>
                                    <label class="sr-only" for="cat-status-<?= $categoryId ?>">Status kategori</label>
                                    <select class="admin-input" form="cat-edit-<?= $categoryId ?>" id="cat-status-<?= $categoryId ?>" name="status">
                                        <option value="active" <?= (string) $category['status'] === 'active' ? 'selected' : '' ?>>Aktif</option>
                                        <option value="inactive" <?= (string) $category['status'] === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
                                    </select>
                                </td>
                                <td>
                                    <span class="admin-badge is-neutral"><?= (int) ($category['events_count'] ?? 0) ?> event</span>
                                </td>
                                <td class="admin-cell-actions">
                                    <?php
                                    $categoryActions = [
                                        [
                                            'type' => 'submit',
                                            'label' => 'Simpan Perubahan',
                                            'icon' => 'save',
                                            'form' => 'cat-edit-' . $categoryId,
                                            'tone' => 'primary',
                                        ],
                                    ];

                                    if ((int) ($category['events_count'] ?? 0) === 0) {
                                        $categoryActions[] = ['type' => 'divider'];
                                        $categoryActions[] = [
                                            'type' => 'form',
                                            'label' => 'Hapus Kategori',
                                            'icon' => 'trash-2',
                                            'tone' => 'danger',
                                            'action' => url('/admin/kategori/' . $categoryId . '/hapus'),
                                            'confirm' => 'Hapus kategori ini secara permanen?',
                                            'confirm_title' => 'Hapus Kategori',
                                            'confirm_label' => 'Ya, hapus',
                                        ];
                                    }

                                    echo render_component('action-menu', [
                                        'id' => 'category-actions-' . $categoryId,
                                        'label' => 'Aksi untuk kategori ' . (string) $category['name'],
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
                    <h2>Tambah Kategori</h2>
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

                <form method="POST" action="<?= e(url('/admin/kategori')) ?>" class="admin-form-grid">
                    <?= csrf_field() ?>
                    <div class="admin-field is-full">
                        <label for="new-cat-name">Nama kategori</label>
                        <input class="admin-input" id="new-cat-name" type="text" name="name" value="<?= e((string) old('name', '')) ?>" maxlength="80" required placeholder="Contoh: Musik &amp; Hiburan">
                    </div>
                    <div class="admin-field">
                        <label for="new-cat-icon">Ikon Lucide</label>
                        <input class="admin-input" id="new-cat-icon" type="text" name="icon" value="<?= e((string) old('icon', 'shapes')) ?>" maxlength="40" pattern="[a-z0-9-]{2,40}" required>
                        <span class="admin-field-hint">Nama ikon huruf kecil, contoh: music, trophy, utensils.</span>
                    </div>
                    <div class="admin-field">
                        <label for="new-cat-status">Status</label>
                        <select class="admin-input" id="new-cat-status" name="status">
                            <option value="active" <?= (string) old('status', 'active') === 'active' ? 'selected' : '' ?>>Aktif</option>
                            <option value="inactive" <?= (string) old('status', 'active') === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
                        </select>
                    </div>
                    <div class="admin-form-actions is-full">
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
