<?php
/**
 * Menu aksi baris tabel/daftar dengan tombol ikon titik tiga.
 *
 * Properti:
 * - $id (string) ID unik elemen menu.
 * - $label (string) Label aksesibel tombol pemicu.
 * - $items (array<int, array<string, mixed>>) Daftar aksi:
 *   - type: link|form|submit|divider
 *   - label, icon, tone (primary|danger), href, target, rel
 *   - action, fields, confirm, confirm_title, confirm_label, form
 */
$id = (string) ($id ?? '');
$label = (string) ($label ?? 'Buka menu aksi');
$items = is_array($items ?? null) ? $items : [];
$id = $id !== '' ? $id : 'admin-actions-' . substr(md5(json_encode($items) ?: ''), 0, 10);
$toneClass = static function (array $item): string {
    $tone = (string) ($item['tone'] ?? '');

    return in_array($tone, ['primary', 'danger'], true) ? ' is-' . $tone : '';
};
?>
<div class="admin-action-menu-wrap" data-admin-actions>
    <button type="button"
            class="admin-action-trigger"
            data-admin-actions-toggle
            aria-haspopup="menu"
            aria-expanded="false"
            aria-controls="<?= e($id) ?>"
            aria-label="<?= e($label) ?>">
        <i data-lucide="more-vertical" aria-hidden="true"></i>
    </button>

    <div class="admin-actions-menu"
         id="<?= e($id) ?>"
         data-admin-actions-menu
         role="menu"
         aria-label="<?= e($label) ?>"
         hidden>
        <?php foreach ($items as $item): ?>
            <?php $type = (string) ($item['type'] ?? 'link'); ?>

            <?php if ($type === 'divider'): ?>
                <div class="admin-actions-divider" role="separator"></div>
            <?php elseif ($type === 'link'): ?>
                <a class="admin-actions-item<?= $toneClass($item) ?>"
                   role="menuitem"
                   href="<?= e((string) ($item['href'] ?? '#')) ?>"
                   <?= !empty($item['target']) ? 'target="' . e((string) $item['target']) . '"' : '' ?>
                   <?= !empty($item['rel']) ? 'rel="' . e((string) $item['rel']) . '"' : '' ?>>
                    <?php if (!empty($item['icon'])): ?><i data-lucide="<?= e((string) $item['icon']) ?>" aria-hidden="true"></i><?php endif; ?>
                    <span><?= e((string) ($item['label'] ?? '')) ?></span>
                </a>
            <?php elseif ($type === 'form'): ?>
                <form class="admin-actions-form"
                      method="POST"
                      action="<?= e((string) ($item['action'] ?? '')) ?>"
                      <?= !empty($item['confirm']) ? 'data-confirm="' . e((string) $item['confirm']) . '"' : '' ?>
                      <?= !empty($item['confirm_title']) ? 'data-confirm-title="' . e((string) $item['confirm_title']) . '"' : '' ?>
                      <?= !empty($item['confirm_label']) ? 'data-confirm-label="' . e((string) $item['confirm_label']) . '"' : '' ?>>
                    <?= csrf_field() ?>
                    <?php foreach ((array) ($item['fields'] ?? []) as $name => $value): ?>
                        <input type="hidden" name="<?= e((string) $name) ?>" value="<?= e((string) $value) ?>">
                    <?php endforeach; ?>
                    <button type="submit" class="admin-actions-item<?= $toneClass($item) ?>" role="menuitem">
                        <?php if (!empty($item['icon'])): ?><i data-lucide="<?= e((string) $item['icon']) ?>" aria-hidden="true"></i><?php endif; ?>
                        <span><?= e((string) ($item['label'] ?? '')) ?></span>
                    </button>
                </form>
            <?php elseif ($type === 'submit'): ?>
                <button type="submit"
                        class="admin-actions-item<?= $toneClass($item) ?>"
                        role="menuitem"
                        <?= !empty($item['form']) ? 'form="' . e((string) $item['form']) . '"' : '' ?>>
                    <?php if (!empty($item['icon'])): ?><i data-lucide="<?= e((string) $item['icon']) ?>" aria-hidden="true"></i><?php endif; ?>
                    <span><?= e((string) ($item['label'] ?? '')) ?></span>
                </button>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
</div>
