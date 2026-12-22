<?php
/**
 * Pengelolaan moderasi konten otomatis: daftar kata/frasa terlarang dan
 * riwayat event yang ditolak otomatis.
 *
 * Variabel: $words, $wordSearch, $history, $historySearch, $categories,
 *           $fieldLabels, $stats, $siteSettings.
 */
use App\Services\ContentModerationService;

$words = is_array($words ?? null) ? $words : [];
$history = is_array($history ?? null) ? $history : [];
$categories = is_array($categories ?? null) ? $categories : [];
$fieldLabels = is_array($fieldLabels ?? null) ? $fieldLabels : [];
$stats = is_array($stats ?? null) ? $stats : ['words' => 0, 'rejected' => 0];
$wordSearch = (string) ($wordSearch ?? '');
$historySearch = (string) ($historySearch ?? '');
$errors = flash('errors', []);
$errors = is_array($errors) ? $errors : [];
$reasonLabels = ContentModerationService::reasonLabels();
$reasonBadgeClasses = [
    ContentModerationService::REASON_FORBIDDEN => 'danger',
    ContentModerationService::REASON_NONSENSE => 'warning',
    ContentModerationService::REASON_MINIMUM => 'info',
];
?>

<div class="admin-page-head">
    <div>
        <h1>Moderasi Konten</h1>
        <p>Event diperiksa otomatis saat dikirim atau diubah. Event ditolak bila mengandung kata/frasa terlarang, terdeteksi sebagai teks acak atau tidak bermakna, atau belum memenuhi informasi minimum.</p>
    </div>
    <div class="admin-head-actions">
        <a class="btn btn-secondary btn-md" href="<?= e(url('/admin/event?status=rejected')) ?>">
            <i data-lucide="calendar-x" aria-hidden="true"></i>
            <span class="btn-label">Event Ditolak (<?= (int) ($stats['rejected'] ?? 0) ?>)</span>
        </a>
    </div>
</div>

<div class="admin-columns">
    <div class="admin-columns-left">
        <section class="admin-panel" id="daftar-kata">
            <div class="admin-panel-head">
                <div>
                    <h2>Daftar Kata &amp; Frasa Terlarang</h2>
                    <p><?= (int) ($stats['words'] ?? count($words)) ?> kata/frasa terdaftar. Perubahan langsung berlaku pada pemeriksaan event berikutnya.</p>
                </div>
            </div>

            <form class="admin-filter-bar" method="GET" action="<?= e(url('/admin/moderasi')) ?>#daftar-kata">
                <div class="admin-field">
                    <label for="word-search">Cari kata atau frasa</label>
                    <input class="admin-input" id="word-search" type="search" name="kata" value="<?= e($wordSearch) ?>" placeholder="Contoh: goblok atau dasar">
                </div>
                <div class="admin-form-actions">
                    <button type="submit" class="btn btn-primary btn-md">
                        <i data-lucide="search" aria-hidden="true"></i>
                        <span class="btn-label">Cari</span>
                    </button>
                    <?php if ($wordSearch !== ''): ?>
                        <a class="btn btn-secondary btn-md" href="<?= e(url('/admin/moderasi')) ?>#daftar-kata">Reset</a>
                    <?php endif; ?>
                </div>
            </form>

            <?php if (empty($words)): ?>
                <div class="admin-empty">
                    <?= $wordSearch !== '' ? 'Tidak ada kata atau frasa terlarang yang cocok dengan pencarian.' : 'Belum ada kata atau frasa terlarang.' ?>
                </div>
            <?php else: ?>
                <div class="admin-table-wrap">
                    <table class="admin-table is-medium">
                        <thead>
                            <tr>
                                <th>Kata / Frasa</th>
                                <th>Kategori</th>
                                <th>Bentuk Normal</th>
                                <th class="admin-col-actions">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($words as $word): ?>
                                <?php
                                $wordId = (int) ($word['id'] ?? 0);
                                $categoryKey = (string) ($word['category'] ?? 'umum');
                                ?>
                                <tr>
                                    <td>
                                        <form id="word-edit-<?= $wordId ?>" method="POST" action="<?= e(url('/admin/moderasi/kata/' . $wordId)) ?>">
                                            <?= csrf_field() ?>
                                        </form>
                                        <label class="sr-only" for="word-phrase-<?= $wordId ?>">Kata atau frasa terlarang</label>
                                        <input class="admin-input"
                                               form="word-edit-<?= $wordId ?>"
                                               id="word-phrase-<?= $wordId ?>"
                                               type="text"
                                               name="phrase"
                                               value="<?= e((string) ($word['phrase'] ?? '')) ?>"
                                               maxlength="190"
                                               required>
                                    </td>
                                    <td>
                                        <label class="sr-only" for="word-category-<?= $wordId ?>">Kategori</label>
                                        <select class="admin-input" form="word-edit-<?= $wordId ?>" id="word-category-<?= $wordId ?>" name="category">
                                            <?php foreach ($categories as $categoryValue => $categoryLabel): ?>
                                                <option value="<?= e((string) $categoryValue) ?>" <?= $categoryKey === (string) $categoryValue ? 'selected' : '' ?>>
                                                    <?= e((string) $categoryLabel) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <code><?= e((string) ($word['normalized'] ?? '')) ?></code>
                                    </td>
                                    <td class="admin-cell-actions">
                                        <?= render_component('action-menu', [
                                            'id' => 'word-actions-' . $wordId,
                                            'label' => 'Aksi untuk kata ' . (string) ($word['phrase'] ?? ''),
                                            'items' => [
                                                [
                                                    'type' => 'submit',
                                                    'label' => 'Simpan Perubahan',
                                                    'icon' => 'save',
                                                    'form' => 'word-edit-' . $wordId,
                                                    'tone' => 'primary',
                                                ],
                                                ['type' => 'divider'],
                                                [
                                                    'type' => 'form',
                                                    'label' => 'Hapus Kata',
                                                    'icon' => 'trash-2',
                                                    'tone' => 'danger',
                                                    'action' => url('/admin/moderasi/kata/' . $wordId . '/hapus'),
                                                    'confirm' => 'Hapus kata atau frasa terlarang ini dari daftar?',
                                                    'confirm_title' => 'Hapus Kata Terlarang',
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

        <section class="admin-panel" id="riwayat">
            <div class="admin-panel-head">
                <div>
                    <h2>Riwayat Event Ditolak Otomatis</h2>
                    <p><?= (int) ($stats['rejected'] ?? count($history)) ?> penolakan otomatis tercatat. Riwayat ini hanya dapat dibaca admin.</p>
                </div>
            </div>

            <form class="admin-filter-bar" method="GET" action="<?= e(url('/admin/moderasi')) ?>#riwayat">
                <div class="admin-field">
                    <label for="history-search">Cari riwayat penolakan</label>
                    <input class="admin-input" id="history-search" type="search" name="q" value="<?= e($historySearch) ?>" placeholder="Judul event, nama/email pembuat, atau kata terdeteksi">
                </div>
                <div class="admin-form-actions">
                    <button type="submit" class="btn btn-primary btn-md">
                        <i data-lucide="search" aria-hidden="true"></i>
                        <span class="btn-label">Cari</span>
                    </button>
                    <?php if ($historySearch !== ''): ?>
                        <a class="btn btn-secondary btn-md" href="<?= e(url('/admin/moderasi')) ?>#riwayat">Reset</a>
                    <?php endif; ?>
                </div>
            </form>

            <?php if (empty($history)): ?>
                <div class="admin-empty">
                    <?= $historySearch !== '' ? 'Tidak ada riwayat penolakan yang cocok dengan pencarian.' : 'Belum ada event yang ditolak otomatis.' ?>
                </div>
            <?php else: ?>
                <div class="admin-table-wrap">
                    <table class="admin-table is-xl">
                        <thead>
                            <tr>
                                <th>Waktu Penolakan</th>
                                <th>Event</th>
                                <th>Pembuat Event</th>
                                <th>Kata / Frasa / Pola Terdeteksi</th>
                                <th>Bagian Terdeteksi</th>
                                <th>Alasan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($history as $log): ?>
                                <?php
                                $terms = json_decode((string) ($log['matched_terms'] ?? ''), true);
                                $fields = json_decode((string) ($log['matched_fields'] ?? ''), true);
                                $terms = is_array($terms) ? array_values(array_filter(array_map('strval', $terms))) : [];
                                $fields = is_array($fields) ? array_keys($fields) : [];
                                $fieldNames = [];

                                foreach ($fields as $fieldKey) {
                                    $fieldNames[] = $fieldLabels[(string) $fieldKey] ?? (string) $fieldKey;
                                }

                                $reasonType = (string) ($log['reason_type'] ?? '');

                                if (!isset($reasonLabels[$reasonType])) {
                                    $reasonType = $terms !== [] ? ContentModerationService::REASON_FORBIDDEN : ContentModerationService::REASON_MINIMUM;
                                }

                                $reasonBadgeClass = $reasonBadgeClasses[$reasonType] ?? 'neutral';
                                ?>
                                <tr>
                                    <td>
                                        <span><?= e(tanggal_indonesia((string) ($log['created_at'] ?? ''), true)) ?></span>
                                    </td>
                                    <td>
                                        <a class="admin-table-title" href="<?= e(url('/admin/event/' . (int) ($log['event_id'] ?? 0))) ?>">
                                            <?= e((string) ($log['event_title'] ?? 'Event')) ?>
                                        </a>
                                        <span class="admin-table-sub">
                                            #<?= (int) ($log['event_id'] ?? 0) ?><?php if (!empty($log['event_location_name'])): ?> · <?= e((string) $log['event_location_name']) ?><?php endif; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="admin-table-name"><?= e((string) ($log['creator_name'] ?? '-')) ?></span>
                                        <span class="admin-table-sub"><?= e((string) ($log['creator_email'] ?? '')) ?></span>
                                    </td>
                                    <td>
                                        <?php if ($terms !== []): ?>
                                            <div class="admin-badge-list">
                                                <?php foreach ($terms as $term): ?>
                                                    <span class="admin-badge is-<?= e($reasonBadgeClass) ?>"><?= e($term) ?></span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td><?= e($fieldNames !== [] ? implode(', ', $fieldNames) : '-') ?></td>
                                    <td>
                                        <span class="admin-badge is-<?= e($reasonBadgeClass) ?>"><?= e($reasonLabels[$reasonType] ?? $reasonType) ?></span>
                                        <span class="admin-table-sub is-spaced"><?= e((string) ($log['reason'] ?? '-')) ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <aside>
        <section class="admin-panel">
            <div class="admin-panel-head">
                <div>
                    <h2>Tambah Kata / Frasa</h2>
                    <p>Tambahkan kata tunggal atau frasa (beberapa kata).</p>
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

                <form method="POST" action="<?= e(url('/admin/moderasi/kata')) ?>" class="admin-form-grid">
                    <?= csrf_field() ?>
                    <div class="admin-field is-full">
                        <label for="new-word-phrase">Kata atau frasa terlarang</label>
                        <input class="admin-input"
                               id="new-word-phrase"
                               type="text"
                               name="phrase"
                               value="<?= e((string) old('phrase', '')) ?>"
                               maxlength="190"
                               required
                               placeholder="Contoh: goblok atau dasar goblok">
                    </div>
                    <div class="admin-field is-full">
                        <label for="new-word-category">Kategori</label>
                        <select class="admin-input" id="new-word-category" name="category">
                            <?php $oldCategory = (string) old('category', 'umum'); ?>
                            <?php foreach ($categories as $categoryValue => $categoryLabel): ?>
                                <option value="<?= e((string) $categoryValue) ?>" <?= $oldCategory === (string) $categoryValue ? 'selected' : '' ?>>
                                    <?= e((string) $categoryLabel) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="admin-form-actions is-full">
                        <button type="submit" class="btn btn-primary btn-md">
                            <i data-lucide="plus" aria-hidden="true"></i>
                            <span class="btn-label">Tambah ke Daftar</span>
                        </button>
                    </div>
                </form>

                <div class="admin-alert is-info is-spaced">
                    <i data-lucide="info" aria-hidden="true"></i>
                    <div>
                        Pemeriksaan tidak membedakan huruf besar/kecil dan menormalkan variasi seperti <code>g0bl0k</code>, <code>g.o.b.l.o.k</code>, <code>g o b l o k</code>, atau huruf berulang. Pencocokan tetap per kata atau frasa.
                    </div>
                </div>
            </div>
        </section>
    </aside>
</div>
