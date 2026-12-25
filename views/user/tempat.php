<?php
/**
 * Cilegon Places — direktori tempat dan lokasi aktivitas di Kota Cilegon.
 *
 * Variabel: $directory, $view, $filters, $mapConfig
 */
$directory = is_array($directory ?? null) ? $directory : [];
$items = is_array($directory['items'] ?? null) ? $directory['items'] : [];
$recommended = is_array($directory['recommended'] ?? null) ? $directory['recommended'] : [];
$options = is_array($directory['options'] ?? null) ? $directory['options'] : [];
$categoryOptions = is_array($options['categories'] ?? null) ? $options['categories'] : [];
$districtOptions = is_array($options['districts'] ?? null) ? $options['districts'] : [];
$categoryCounts = is_array($directory['categoryCounts'] ?? null) ? $directory['categoryCounts'] : [];
$filters = is_array($filters ?? null) ? $filters : ['q' => '', 'category' => '', 'district' => ''];
$total = (int) ($directory['total'] ?? count($items));
$hasActiveFilters = !empty($directory['hasActiveFilters']);
$view = (string) ($view ?? 'daftar') === 'peta' ? 'peta' : 'daftar';
$q = (string) ($filters['q'] ?? '');
$selectedCategory = (string) ($filters['category'] ?? '');
$selectedDistrict = (string) ($filters['district'] ?? '');
$mapConfigJson = json_encode(
    is_array($mapConfig ?? null) ? $mapConfig : [],
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT,
);

$placeUrl = static function (array $overrides = [], bool $resetFilters = false) use ($q, $selectedCategory, $selectedDistrict, $view): string {
    $params = $resetFilters
        ? ['view' => $view]
        : array_filter([
            'q' => $q,
            'category' => $selectedCategory,
            'district' => $selectedDistrict,
            'view' => $view !== 'daftar' ? $view : '',
        ], static fn (string $value): bool => $value !== '');

    foreach ($overrides as $key => $value) {
        if ($value === '' || $value === null) {
            unset($params[$key]);
        } else {
            $params[$key] = (string) $value;
        }
    }

    return url('/tempat' . ($params !== [] ? '?' . http_build_query($params) : ''));
};
?>
<div class="page-shell places-shell">
    <!-- Hero -->
    <?= render_component('hero-box', [
        'id' => 'places-hero-title',
        'brandLead' => 'CILEGON',
        'brandAccent' => 'PLACES',
        'titleLead' => 'Temukan Tempat Menarik di',
        'titleAccent' => 'Cilegon',
        'subtitle' => 'Direktori digital tempat dan lokasi aktivitas masyarakat Kota Cilegon. Cari taman, gedung, lapangan, pusat kuliner, ruang kreatif, hingga fasilitas umum di sekitar Anda.',
        'search' => [
            'action' => url('/tempat'),
            'inputId' => 'places-search-input',
            'ariaLabel' => 'Cari tempat di Cilegon',
            'label' => 'Cari tempat di Cilegon',
            'placeholder' => 'Cari nama tempat, alamat, kategori, atau fasilitas...',
            'buttonLabel' => 'Cari Tempat',
            'value' => $q,
            'hidden' => [
                'category' => $selectedCategory,
                'district' => $selectedDistrict,
                'view' => $view !== 'daftar' ? $view : '',
            ],
        ],
        'stats' => [
            ['value' => $total, 'label' => 'tempat ditemukan'],
            ['value' => count($categoryOptions), 'label' => 'kategori'],
            ['value' => count($districtOptions), 'label' => 'kecamatan'],
        ],
        'tagTop' => ['icon' => 'map-pinned', 'label' => 'Peta Interaktif'],
        'tagBottom' => ['icon' => 'map-pin', 'label' => 'Kota Cilegon, Banten'],
    ]) ?>

    <!-- Kategori -->
    <section class="places-section" aria-labelledby="places-category-title">
        <div class="places-section-head">
            <div>
                <h2 id="places-category-title" class="places-section-title">Daftar Kategori Tempat</h2>
                <p class="places-section-desc">Pilih kategori untuk memfilter tempat di direktori.</p>
            </div>
        </div>

        <div class="places-category-grid">
            <a href="<?= e($placeUrl(['category' => ''], false)) ?>"
               class="places-category-chip<?= $selectedCategory === '' ? ' is-active' : '' ?>">
                <span class="places-category-icon"><i data-lucide="layout-grid" aria-hidden="true"></i></span>
                <span class="places-category-name">Semua Kategori</span>
                <span class="places-category-count"><?= array_sum($categoryCounts) ?></span>
            </a>
            <?php foreach ($categoryOptions as $category): ?>
                <?php
                $slug = (string) ($category['slug'] ?? '');
                $count = (int) ($categoryCounts[(int) ($category['id'] ?? 0)] ?? 0);
                $icon = preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($category['icon'] ?? ''))) ?: 'map-pin';
                ?>
                <a href="<?= e($placeUrl(['category' => $slug], false)) ?>"
                   class="places-category-chip<?= $selectedCategory === $slug ? ' is-active' : '' ?>">
                    <span class="places-category-icon"><i data-lucide="<?= e($icon) ?>" aria-hidden="true"></i></span>
                    <span class="places-category-name"><?= e((string) ($category['name'] ?? '')) ?></span>
                    <span class="places-category-count"><?= $count ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Rekomendasi -->
    <?php if ($recommended !== [] && !$hasActiveFilters): ?>
        <section class="places-section" aria-labelledby="places-recommended-title">
            <div class="places-section-head">
                <div>
                    <h2 id="places-recommended-title" class="places-section-title">Rekomendasi Tempat</h2>
                    <p class="places-section-desc">Tempat unggulan dan terverifikasi di Kota Cilegon.</p>
                </div>
            </div>
            <div class="places-grid">
                <?php foreach ($recommended as $place): ?>
                    <?= render_component('place-card', ['place' => $place]) ?>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- Daftar semua tempat -->
    <section class="places-section" aria-labelledby="places-all-title" id="semua-tempat">
        <div class="places-section-head">
            <div>
                <h2 id="places-all-title" class="places-section-title">Daftar Seluruh Tempat</h2>
                <p class="places-section-desc">
                    <?= $total === 0
                        ? 'Belum ada tempat yang cocok dengan pencarian atau filter.'
                        : $total . ' tempat ditemukan' . ($hasActiveFilters ? ' sesuai pencarian dan filter.' : ' di Kota Cilegon.') ?>
                </p>
            </div>
            <div class="places-view-toggle" role="group" aria-label="Tampilan daftar atau peta">
                <a href="<?= e($placeUrl(['view' => ''], false)) ?>" class="places-view-btn<?= $view === 'daftar' ? ' is-active' : '' ?>" aria-current="<?= $view === 'daftar' ? 'page' : 'false' ?>">
                    <i data-lucide="list" aria-hidden="true"></i>
                    <span>Daftar</span>
                </a>
                <a href="<?= e($placeUrl(['view' => 'peta'], false)) ?>" class="places-view-btn<?= $view === 'peta' ? ' is-active' : '' ?>" aria-current="<?= $view === 'peta' ? 'page' : 'false' ?>">
                    <i data-lucide="map" aria-hidden="true"></i>
                    <span>Peta</span>
                </a>
            </div>
        </div>

        <form method="GET" action="<?= e(url('/tempat')) ?>" class="places-filter-bar" aria-label="Filter tempat">
            <?php if ($q !== ''): ?>
                <input type="hidden" name="q" value="<?= e($q) ?>">
            <?php endif; ?>
            <?php if ($view !== 'daftar'): ?>
                <input type="hidden" name="view" value="<?= e($view) ?>">
            <?php endif; ?>

            <div class="places-filter-field">
                <label for="places-filter-category">Kategori</label>
                <select id="places-filter-category" name="category">
                    <option value="">Semua kategori</option>
                    <?php foreach ($categoryOptions as $category): ?>
                        <?php $slug = (string) ($category['slug'] ?? ''); ?>
                        <option value="<?= e($slug) ?>" <?= $selectedCategory === $slug ? 'selected' : '' ?>>
                            <?= e((string) ($category['name'] ?? '')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="places-filter-field">
                <label for="places-filter-district">Kecamatan</label>
                <select id="places-filter-district" name="district">
                    <option value="">Semua kecamatan</option>
                    <?php foreach ($districtOptions as $district): ?>
                        <?php $slug = (string) ($district['slug'] ?? ''); ?>
                        <option value="<?= e($slug) ?>" <?= $selectedDistrict === $slug ? 'selected' : '' ?>>
                            <?= e((string) ($district['name'] ?? '')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="places-filter-actions">
                <button type="submit" class="btn btn-primary btn-md">
                    <i data-lucide="filter" class="btn-icon-left" aria-hidden="true"></i>
                    <span class="btn-label">Terapkan Filter</span>
                </button>
                <?php if ($hasActiveFilters): ?>
                    <a href="<?= e($placeUrl(['q' => '', 'category' => '', 'district' => ''], false)) ?>" class="btn btn-secondary btn-md">
                        <i data-lucide="rotate-ccw" class="btn-icon-left" aria-hidden="true"></i>
                        <span class="btn-label">Reset</span>
                    </a>
                <?php endif; ?>
            </div>
        </form>

        <?php if ($view === 'peta'): ?>
            <div class="places-map-panel" data-places-map-root>
                <div class="places-map-toolbar">
                    <div class="places-map-toolbar-title">
                        <i data-lucide="map" aria-hidden="true"></i>
                        <span>Peta Tempat di Kota Cilegon</span>
                    </div>
                    <div class="places-map-toolbar-controls">
                        <label class="sr-only" for="places-map-category">Filter marker berdasarkan kategori</label>
                        <select id="places-map-category" class="places-map-select" data-places-map-category>
                            <option value="">Semua kategori</option>
                            <?php foreach ($categoryOptions as $category): ?>
                                <?php $slug = (string) ($category['slug'] ?? ''); ?>
                                <option value="<?= e($slug) ?>" <?= $selectedCategory === $slug ? 'selected' : '' ?>>
                                    <?= e((string) ($category['name'] ?? '')) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="places-map-count" data-places-map-count aria-live="polite">Memuat tempat...</span>
                    </div>
                </div>

                <div id="places-map"
                     class="places-map-canvas"
                     data-places-map-canvas
                     role="region"
                     aria-label="Peta interaktif tempat di Kota Cilegon"></div>

                <div class="places-map-loading" data-places-map-loading role="status" aria-live="polite">
                    <span class="spinner" aria-hidden="true"></span>
                    <span>Memuat peta tempat...</span>
                </div>

                <div class="places-map-empty" data-places-map-empty hidden>
                    <i data-lucide="map-pin-off" aria-hidden="true"></i>
                    <p data-places-map-empty-text>Tidak ada tempat untuk ditampilkan.</p>
                </div>
            </div>
            <noscript>
                <div class="map-noscript">Peta interaktif membutuhkan JavaScript. Aktifkan JavaScript, atau gunakan tampilan daftar.</div>
            </noscript>
        <?php elseif ($items === []): ?>
            <?= render_component('empty-state', [
                'title' => $hasActiveFilters ? 'Tempat tidak ditemukan' : 'Belum ada tempat terdaftar',
                'description' => $hasActiveFilters
                    ? 'Coba kata kunci lain atau longgarkan filter kategori dan kecamatan untuk melihat tempat lainnya.'
                    : 'Admin belum menambahkan tempat di direktori Cilegon Places. Silakan kembali lagi nanti.',
                'variant' => 'empty',
                'actionHref' => $hasActiveFilters ? $placeUrl(['q' => '', 'category' => '', 'district' => ''], false) : null,
                'actionLabel' => $hasActiveFilters ? 'Reset Filter' : null,
                'actionIcon' => 'rotate-ccw',
            ]) ?>
        <?php else: ?>
            <div class="places-grid">
                <?php foreach ($items as $place): ?>
                    <?= render_component('place-card', ['place' => $place]) ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php if ($view === 'peta'): ?>
    <script type="application/json" id="places-map-config"><?= $mapConfigJson !== false ? $mapConfigJson : '{}' ?></script>
<?php endif; ?>
