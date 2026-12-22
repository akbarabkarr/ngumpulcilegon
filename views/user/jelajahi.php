<?php
/**
 * Halaman Jelajahi Event.
 *
 * Pencarian, filter kategori, filter kecamatan, filter kelurahan, sorting, dan pagination
 * diproses di server berdasarkan query string.
 *
 * Variabel: $explore
 */
$explore = is_array($explore ?? null) ? $explore : [];
$items = is_array($explore['items'] ?? null) ? $explore['items'] : [];
$options = is_array($explore['options'] ?? null) ? $explore['options'] : [];
$categories = is_array($options['categories'] ?? null) ? $options['categories'] : [];
$districts = is_array($options['districts'] ?? null) ? $options['districts'] : [];
$villages = is_array($options['villages'] ?? null) ? $options['villages'] : [];
$filters = is_array($explore['filters'] ?? null) ? $explore['filters'] : ['q' => '', 'category' => '', 'district' => '', 'village' => ''];
$sort = (string) ($explore['sort'] ?? 'soonest');
$sortOptions = ['soonest' => 'Segera Dimulai', 'newest' => 'Baru Ditambahkan', 'title' => 'Nama A–Z'];
$total = (int) ($explore['total'] ?? 0);
$page = (int) ($explore['page'] ?? 1);
$pages = (int) ($explore['pages'] ?? 1);
$hasActiveFilters = !empty($explore['hasActiveFilters']);
$q = (string) ($filters['q'] ?? '');
$selectedCategory = (string) ($filters['category'] ?? '');
$selectedDistrict = (string) ($filters['district'] ?? '');
$selectedVillage = (string) ($filters['village'] ?? '');
$villageOptions = array_values(array_filter(
    $villages,
    static fn (array $village): bool => $selectedDistrict === '' || (string) ($village['district_slug'] ?? '') === $selectedDistrict,
));

$queryBase = array_filter([
    'q' => $q,
    'category' => $selectedCategory,
    'district' => $selectedDistrict,
    'village' => $selectedVillage,
    'sort' => $sort !== 'soonest' ? $sort : '',
], static fn (string $value): bool => $value !== '');

$pageUrl = static function (int $targetPage) use ($queryBase): string {
    $params = $queryBase;

    if ($targetPage > 1) {
        $params['page'] = $targetPage;
    }

    return url('/jelajahi' . ($params !== [] ? '?' . http_build_query($params) : ''));
};

$resultSummary = $total === 0
    ? 'Tidak ada event yang cocok dengan pencarian atau filter.'
    : ($hasActiveFilters ? $total . ' event ditemukan' : $total . ' event mendatang di Kota Cilegon');

$paginationStart = max(1, $page - 2);
$paginationEnd = min($pages, $page + 2);
?>
<div class="page-shell explore-shell">
    <div class="page-heading">
        <div class="page-heading-copy">
            <h1>Jelajahi Event</h1>
        </div>

        <div class="page-heading-actions">
            <?= render_component('button', [
                'label' => 'Buka Peta',
                'href' => url('/peta'),
                'variant' => 'primary',
                'icon' => 'map',
            ]) ?>
        </div>
    </div>

    <section class="explore-filter-panel" aria-label="Pencarian dan filter event">
        <form method="GET" action="<?= e(url('/jelajahi')) ?>" class="explore-form" role="search">
            <div class="explore-search-row">
                <div class="explore-search-field">
                    <i data-lucide="search" aria-hidden="true"></i>
                    <label class="sr-only" for="explore-search">Cari event</label>
                    <input id="explore-search"
                           type="search"
                           name="q"
                           class="form-control"
                           value="<?= e($q) ?>"
                           placeholder="Cari nama event, lokasi, atau kata kunci..."
                           maxlength="100"
                           autocomplete="off">
                </div>
                <?= render_component('button', [
                    'label' => 'Cari',
                    'type' => 'submit',
                    'variant' => 'primary',
                    'icon' => 'search',
                    'class' => 'explore-search-submit',
                ]) ?>
            </div>

            <div class="explore-filter-row">
                <div class="explore-filter-field">
                    <label class="explore-filter-label" for="explore-category">Kategori</label>
                    <select id="explore-category" name="category" class="form-control" data-auto-submit>
                        <option value="">Semua Kategori</option>
                        <?php foreach ($categories as $category): ?>
                            <?php $slug = (string) ($category['slug'] ?? ''); ?>
                            <option value="<?= e($slug) ?>" <?= $selectedCategory === $slug ? 'selected' : '' ?>>
                                <?= e((string) ($category['name'] ?? '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="explore-filter-field">
                    <label class="explore-filter-label" for="explore-district">Kecamatan</label>
                    <select id="explore-district" name="district" class="form-control" data-auto-submit>
                        <option value="">Semua Kecamatan</option>
                        <?php foreach ($districts as $district): ?>
                            <?php $slug = (string) ($district['slug'] ?? ''); ?>
                            <option value="<?= e($slug) ?>" <?= $selectedDistrict === $slug ? 'selected' : '' ?>>
                                <?= e((string) ($district['name'] ?? '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="explore-filter-field">
                    <label class="explore-filter-label" for="explore-village">Kelurahan</label>
                    <select id="explore-village" name="village" class="form-control" data-auto-submit<?= $villageOptions === [] ? ' disabled' : '' ?>>
                        <option value=""><?= $villageOptions === [] ? 'Data kelurahan belum tersedia' : 'Semua Kelurahan' ?></option>
                        <?php foreach ($villageOptions as $village): ?>
                            <?php $vSlug = (string) ($village['slug'] ?? ''); ?>
                            <option value="<?= e($vSlug) ?>" <?= $selectedVillage === $vSlug ? 'selected' : '' ?>>
                                <?= e((string) ($village['name'] ?? '')) ?><?= $selectedDistrict === '' ? ' (' . e((string) ($village['district_name'] ?? '')) . ')' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="explore-filter-field">
                    <label class="explore-filter-label" for="explore-sort">Urutkan</label>
                    <select id="explore-sort" name="sort" class="form-control" data-auto-submit>
                        <?php foreach ($sortOptions as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= $sort === $value ? 'selected' : '' ?>>
                                <?= e($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <?php if ($hasActiveFilters): ?>
                    <a href="<?= e(url('/jelajahi')) ?>" class="explore-reset-link">
                        <i data-lucide="rotate-ccw" aria-hidden="true"></i>
                        <span>Reset filter</span>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <div class="explore-results-head">
        <div>
            <h2 class="explore-results-title">Event Mendatang</h2>
            <p class="explore-results-count" aria-live="polite"><?= e($resultSummary) ?></p>
        </div>
        <?php if ($hasActiveFilters): ?>
            <span class="badge badge-primary">
                <i data-lucide="filter" aria-hidden="true"></i>
                Filter aktif
            </span>
        <?php endif; ?>
    </div>

    <?php if ($items === []): ?>
        <section class="surface-panel">
            <?php if ($hasActiveFilters): ?>
                <?= render_component('empty-state', [
                    'variant' => 'empty',
                    'eyebrow' => 'Tidak ditemukan',
                    'title' => 'Event tidak ditemukan',
                    'description' => 'Coba kata kunci lain atau longgarkan filter kategori, kecamatan, dan kelurahan untuk melihat event lainnya.',
                    'actionHref' => url('/jelajahi'),
                    'actionLabel' => 'Reset Filter',
                    'actionIcon' => 'rotate-ccw',
                    'secondaryHref' => url('/peta'),
                    'secondaryLabel' => 'Buka Peta',
                    'secondaryIcon' => 'map',
                ]) ?>
            <?php else: ?>
                <?= render_component('empty-state', [
                    'variant' => 'empty',
                    'eyebrow' => 'Belum ada kegiatan',
                    'title' => 'Belum ada event mendatang',
                    'actionHref' => url('/event/buat'),
                    'actionLabel' => 'Buat Event',
                    'actionIcon' => 'circle-plus',
                    'secondaryHref' => url('/peta'),
                    'secondaryLabel' => 'Buka Peta',
                    'secondaryIcon' => 'map',
                ]) ?>
            <?php endif; ?>
        </section>
    <?php else: ?>
        <div class="event-grid">
            <?php foreach ($items as $event): ?>
                <?= render_component('event-card', [
                    'event' => $event,
                    'saved' => !empty($event['is_saved']),
                ]) ?>
            <?php endforeach; ?>
        </div>

        <?php if ($pages > 1): ?>
            <nav class="pagination" aria-label="Navigasi halaman hasil">
                <?php if ($page > 1): ?>
                    <a href="<?= e($pageUrl($page - 1)) ?>" class="pagination-nav" rel="prev" aria-label="Halaman sebelumnya">
                        <i data-lucide="chevron-left" aria-hidden="true"></i>
                        <span>Sebelumnya</span>
                    </a>
                <?php else: ?>
                    <span class="pagination-nav is-disabled" aria-disabled="true">
                        <i data-lucide="chevron-left" aria-hidden="true"></i>
                        <span>Sebelumnya</span>
                    </span>
                <?php endif; ?>

                <div class="pagination-pages">
                    <?php for ($pageNumber = $paginationStart; $pageNumber <= $paginationEnd; $pageNumber++): ?>
                        <?php if ($pageNumber === $page): ?>
                            <span class="pagination-item is-current" aria-current="page"><?= $pageNumber ?></span>
                        <?php else: ?>
                            <a href="<?= e($pageUrl($pageNumber)) ?>" class="pagination-item" aria-label="Halaman <?= $pageNumber ?>"><?= $pageNumber ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                </div>

                <?php if ($page < $pages): ?>
                    <a href="<?= e($pageUrl($page + 1)) ?>" class="pagination-nav" rel="next" aria-label="Halaman berikutnya">
                        <span>Berikutnya</span>
                        <i data-lucide="chevron-right" aria-hidden="true"></i>
                    </a>
                <?php else: ?>
                    <span class="pagination-nav is-disabled" aria-disabled="true">
                        <span>Berikutnya</span>
                        <i data-lucide="chevron-right" aria-hidden="true"></i>
                    </span>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>
