<?php
/**
 * Halaman hasil Global Search (pencarian terpadu).
 *
 * Variabel: $search (hasil GlobalSearchService::search), $history (riwayat pencarian)
 */
$search = is_array($search ?? null) ? $search : [];
$history = is_array($history ?? null) ? $history : [];

$q = (string) ($search['q'] ?? '');
$type = (string) ($search['type'] ?? 'semua');
$filters = is_array($search['filters'] ?? null) ? $search['filters'] : ['category' => '', 'district' => '', 'date' => ''];
$counts = is_array($search['counts'] ?? null) ? $search['counts'] : [];
$groups = is_array($search['groups'] ?? null) ? $search['groups'] : [];
$options = is_array($search['options'] ?? null) ? $search['options'] : [];
$labels = is_array($search['labels'] ?? null) ? $search['labels'] : [];
$total = (int) ($search['total'] ?? 0);
$umkmAvailable = !empty($search['umkmAvailable']);

$tabOrder = ['semua', 'event', 'komunitas', 'tempat', 'umkm', 'produk', 'pengguna'];
$typeIcons = [
    'semua' => 'layout-grid',
    'event' => 'calendar-days',
    'komunitas' => 'users-round',
    'tempat' => 'map-pin',
    'umkm' => 'store',
    'produk' => 'shopping-bag',
    'pengguna' => 'user-round',
];
$groupOrder = ['event', 'komunitas', 'tempat', 'umkm', 'produk', 'pengguna'];
$groupTitles = [
    'event' => 'Event',
    'komunitas' => 'Komunitas',
    'tempat' => 'Tempat',
    'umkm' => 'UMKM',
    'produk' => 'Produk',
    'pengguna' => 'Pengguna',
];

$selectedCategory = (string) ($filters['category'] ?? '');
$selectedDistrict = (string) ($filters['district'] ?? '');
$selectedDate = (string) ($filters['date'] ?? '');

$categoryOptions = match ($type) {
    'event' => $options['eventCategories'] ?? [],
    'komunitas' => $options['communityCategories'] ?? [],
    'tempat' => $options['placeCategories'] ?? [],
    'umkm' => $options['umkmCategories'] ?? [],
    'produk' => $options['umkmCategories'] ?? [],
    default => [],
};
$districtOptions = $options['districts'] ?? [];

$buildUrl = static function (string $targetType, bool $resetFilters = false) use ($q, $type, $selectedCategory, $selectedDistrict, $selectedDate): string {
    $params = [];
    if ($q !== '') {
        $params['q'] = $q;
    }
    if ($targetType !== 'semua') {
        $params['type'] = $targetType === 'event' || $targetType === 'komunitas' || $targetType === 'tempat' ? $targetType : $targetType;
    }
    if (!$resetFilters) {
        if ($targetType === $type && $selectedCategory !== '' && $targetType !== 'semua' && $targetType !== 'pengguna') {
            $params['category'] = $selectedCategory;
        }
        if ($targetType !== 'semua' && $targetType !== 'pengguna' && $selectedDistrict !== '') {
            $params['district'] = $selectedDistrict;
        }
        if ($targetType === 'event' && $targetType === $type && $selectedDate !== '') {
            $params['date'] = $selectedDate;
        }
    }

    $query = $params !== [] ? '?' . http_build_query($params) : '';
    return url('/cari') . $query;
};

$visibleTotal = $type === 'semua' ? $total : (int) ($counts[$type] ?? 0);
$stats = [];
if ($q !== '') {
    foreach (['event', 'komunitas', 'tempat', 'umkm', 'produk', 'pengguna'] as $statKey) {
        $stats[] = ['value' => (string) ((int) ($counts[$statKey] ?? 0)), 'label' => $groupTitles[$statKey]];
    }
}
?>

<?= render_component('hero-box', [
    'id' => 'search-hero-title',
    'brandLead' => 'CILEGON',
    'brandAccent' => 'SEARCH',
    'titleLead' => 'Cari Apa Saja di',
    'titleAccent' => 'Cilegon',
    'subtitle' => 'Temukan event, komunitas, tempat, UMKM, dan pengguna dalam satu pencarian.',
    'search' => [
        'action' => url('/cari'),
        'inputId' => 'search-page-input',
        'label' => 'Cari event, komunitas, tempat, UMKM, produk, atau pengguna',
        'placeholder' => 'Cari event, komunitas, tempat, UMKM, produk, atau pengguna...',
        'buttonLabel' => 'Cari',
        'value' => $q,
        'hidden' => ['type' => $type === 'semua' ? '' : $type],
        'ariaLabel' => 'Pencarian terpadu',
        'clear' => true,
    ],
    'stats' => $stats,
    'tagTop' => ['icon' => 'search', 'label' => 'Pencarian Terpadu'],
    'tagBottom' => ['icon' => 'map-pin', 'label' => 'Kota Cilegon'],
    'mascot' => 'images/badi-announce.png',
]) ?>

<div class="page-shell search-page-shell">
    <nav class="sr-tabs" aria-label="Kategori hasil pencarian">
        <?php foreach ($tabOrder as $tabKey): ?>
            <?php
            $tabActive = $type === $tabKey;
            $tabCount = $tabKey === 'semua' ? $total : (int) ($counts[$tabKey] ?? 0);
            ?>
            <a href="<?= e($buildUrl($tabKey)) ?>"
               class="sr-tab<?= $tabActive ? ' is-active' : '' ?>"
               <?= $tabActive ? 'aria-current="page"' : '' ?>>
                <i data-lucide="<?= e($typeIcons[$tabKey] ?? 'search') ?>" aria-hidden="true"></i>
                <span><?= e((string) ($labels[$tabKey] ?? $groupTitles[$tabKey] ?? ucfirst($tabKey))) ?></span>
                <?php if ($q !== ''): ?>
                    <span class="sr-tab-count"><?= e((string) $tabCount) ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <?php if ($q === ''): ?>
        <section class="card search-history-card" aria-labelledby="search-history-title">
            <div class="search-history-head">
                <div class="search-history-heading">
                    <span class="profile-card-icon" aria-hidden="true"><i data-lucide="history"></i></span>
                    <div>
                        <h2 id="search-history-title" class="profile-card-title">Riwayat Pencarian</h2>
                        <p class="profile-card-subtitle">Pencarian terakhir Anda tersimpan khusus untuk akun ini.</p>
                    </div>
                </div>
                <?php if ($history !== []): ?>
                    <form method="POST" action="<?= e(url('/cari/riwayat/hapus-semua')) ?>">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-secondary btn-sm">
                            <i data-lucide="trash-2" aria-hidden="true"></i>
                            <span class="btn-label">Hapus Semua Riwayat</span>
                        </button>
                    </form>
                <?php endif; ?>
            </div>

            <?php if ($history === []): ?>
                <?= render_component('empty-state', [
                    'compact' => true,
                    'variant' => 'empty',
                    'title' => 'Belum ada riwayat pencarian',
                    'description' => 'Ketik kata kunci di kolom pencarian untuk mulai mencari event, komunitas, tempat, UMKM, atau pengguna.',
                ]) ?>
            <?php else: ?>
                <div class="search-history-list">
                    <?php foreach ($history as $historyItem): ?>
                        <?php $keyword = (string) ($historyItem['keyword'] ?? ''); ?>
                        <?php if ($keyword === '') { continue; } ?>
                        <div class="search-history-item">
                            <a href="<?= e(url('/cari?q=' . rawurlencode($keyword))) ?>" class="search-history-link">
                                <i data-lucide="search" aria-hidden="true"></i>
                                <span><?= e($keyword) ?></span>
                            </a>
                            <span class="search-history-time"><?= e(tanggal_indonesia((string) ($historyItem['updated_at'] ?? ''), true)) ?></span>
                            <form method="POST" action="<?= e(url('/cari/riwayat/hapus')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="keyword" value="<?= e($keyword) ?>">
                                <button type="submit" class="search-history-remove" aria-label="Hapus riwayat <?= e($keyword) ?>">
                                    <i data-lucide="x" aria-hidden="true"></i>
                                </button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php else: ?>
        <?php if ($type !== 'semua'): ?>
            <form class="card sr-filter-form" method="GET" action="<?= e(url('/cari')) ?>" aria-label="Filter pencarian">
                <input type="hidden" name="type" value="<?= e($type) ?>">

                <?php if ($type === 'pengguna'): ?>
                    <div class="sr-filter-field is-grow">
                        <label for="sr-filter-name">Nama pengguna</label>
                        <div class="sr-filter-input">
                            <i data-lucide="user-round" aria-hidden="true"></i>
                            <input id="sr-filter-name" type="text" name="q" value="<?= e($q) ?>" maxlength="100" placeholder="Cari nama pengguna...">
                        </div>
                    </div>
                <?php else: ?>
                    <input type="hidden" name="q" value="<?= e($q) ?>">
                    <?php if (($type !== 'umkm' && $type !== 'produk') || $categoryOptions !== []): ?>
                        <div class="sr-filter-field">
                            <label for="sr-filter-category">Kategori</label>
                            <select id="sr-filter-category" name="category">
                                <option value="">Semua kategori</option>
                                <?php foreach ($categoryOptions as $option): ?>
                                    <?php $slug = (string) ($option['slug'] ?? ''); ?>
                                    <option value="<?= e($slug) ?>" <?= $selectedCategory === $slug ? 'selected' : '' ?>>
                                        <?= e((string) ($option['name'] ?? '')) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                    <div class="sr-filter-field">
                        <label for="sr-filter-district">Kecamatan</label>
                        <select id="sr-filter-district" name="district">
                            <option value="">Semua kecamatan</option>
                            <?php foreach ($districtOptions as $option): ?>
                                <?php $slug = (string) ($option['slug'] ?? ''); ?>
                                <option value="<?= e($slug) ?>" <?= $selectedDistrict === $slug ? 'selected' : '' ?>>
                                    <?= e((string) ($option['name'] ?? '')) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php if ($type === 'event'): ?>
                        <div class="sr-filter-field">
                            <label for="sr-filter-date">Tanggal</label>
                            <input id="sr-filter-date" type="date" name="date" value="<?= e($selectedDate) ?>">
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <div class="sr-filter-actions">
                    <button type="submit" class="btn btn-primary btn-md">
                        <i data-lucide="filter" aria-hidden="true"></i>
                        <span class="btn-label">Terapkan</span>
                    </button>
                    <a href="<?= e(url('/cari?q=' . rawurlencode($q) . ($type !== 'semua' ? '&type=' . rawurlencode($type) : ''))) ?>" class="btn btn-secondary btn-md">
                        <span class="btn-label">Reset</span>
                    </a>
                </div>
            </form>
        <?php endif; ?>

        <div class="sr-summary">
            <p>
                <?php if ($visibleTotal > 0): ?>
                    Menampilkan <strong><?= e((string) $visibleTotal) ?></strong> hasil untuk
                <?php else: ?>
                    Tidak ada hasil untuk
                <?php endif; ?>
                <strong>&ldquo;<?= e($q) ?>&rdquo;</strong>
                <?php if ($type !== 'semua'): ?>
                    di kategori <strong><?= e((string) ($labels[$type] ?? $type)) ?></strong>
                <?php endif; ?>
            </p>
        </div>

        <?php if ($visibleTotal === 0): ?>
            <?= render_component('empty-state', [
                'variant' => 'empty',
                'title' => 'Tidak ada hasil ditemukan',
                'description' => 'Coba kata kunci lain, periksa ejaan, atau ubah filter pencarian.',
            ]) ?>
        <?php else: ?>
            <?php foreach ($groupOrder as $groupKey): ?>
                <?php
                $isGroupVisible = $type === 'semua' ? (int) ($counts[$groupKey] ?? 0) > 0 : $groupKey === $type;
                $items = is_array($groups[$groupKey] ?? null) ? $groups[$groupKey] : [];
                $groupCount = (int) ($counts[$groupKey] ?? 0);
                if (!$isGroupVisible) {
                    continue;
                }
                ?>
                <section class="sr-results-section" aria-labelledby="sr-section-<?= e($groupKey) ?>">
                    <div class="sr-section-head">
                        <div class="sr-section-title-wrap">
                            <span class="sr-section-icon" aria-hidden="true"><i data-lucide="<?= e($typeIcons[$groupKey] ?? 'search') ?>"></i></span>
                            <h2 id="sr-section-<?= e($groupKey) ?>" class="sr-section-title"><?= e($groupTitles[$groupKey] ?? $groupKey) ?></h2>
                            <span class="sr-section-count"><?= e((string) $groupCount) ?> hasil</span>
                        </div>
                        <?php if ($type === 'semua' && $groupCount > count($items)): ?>
                            <a href="<?= e(url('/cari?q=' . rawurlencode($q) . '&type=' . rawurlencode($groupKey))) ?>" class="sr-see-all">
                                <span>Lihat semua</span>
                                <i data-lucide="arrow-right" aria-hidden="true"></i>
                            </a>
                        <?php endif; ?>
                    </div>

                    <?php if ($groupKey === 'event'): ?>
                        <div class="event-grid sr-grid">
                            <?php foreach ($items as $event): ?>
                                <?= render_component('event-card', ['event' => $event]) ?>
                            <?php endforeach; ?>
                        </div>
                    <?php elseif ($groupKey === 'komunitas'): ?>
                        <div class="cm-grid sr-grid">
                            <?php foreach ($items as $communityItem): ?>
                                <?= render_component('community-card', ['community' => $communityItem]) ?>
                            <?php endforeach; ?>
                        </div>
                    <?php elseif ($groupKey === 'tempat'): ?>
                        <div class="place-grid sr-grid">
                            <?php foreach ($items as $place): ?>
                                <?= render_component('place-card', ['place' => $place]) ?>
                            <?php endforeach; ?>
                        </div>
                    <?php elseif ($groupKey === 'umkm'): ?>
                        <div class="places-grid umkm-grid sr-grid">
                            <?php foreach ($items as $umkm): ?>
                                <?= render_component('umkm-card', ['umkm' => $umkm]) ?>
                            <?php endforeach; ?>
                        </div>
                    <?php elseif ($groupKey === 'produk'): ?>
                        <div class="product-grid sr-grid">
                            <?php foreach ($items as $product): ?>
                                <?= render_component('product-card', ['product' => $product, 'showUmkm' => true]) ?>
                            <?php endforeach; ?>
                        </div>
                    <?php elseif ($groupKey === 'pengguna'): ?>
                        <div class="sr-user-grid">
                            <?php foreach ($items as $userResult): ?>
                                <?= render_component('user-card', ['userResult' => $userResult]) ?>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endforeach; ?>
        <?php endif; ?>
    <?php endif; ?>
</div>
