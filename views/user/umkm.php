<?php
/**
 * UMKM Discovery — direktori usaha lokal Kota Cilegon.
 *
 * Variabel: $directory, $view, $filters, $mapConfig
 */
$directory = is_array($directory ?? null) ? $directory : [];
$items = is_array($directory['items'] ?? null) ? $directory['items'] : [];
$recommendations = is_array($directory['recommendations'] ?? null) ? $directory['recommendations'] : [];
$picks = is_array($recommendations['picks'] ?? null) ? $recommendations['picks'] : [];
$newest = is_array($recommendations['newest'] ?? null) ? $recommendations['newest'] : [];
$verified = is_array($recommendations['verified'] ?? null) ? $recommendations['verified'] : [];
$options = is_array($directory['options'] ?? null) ? $directory['options'] : [];
$categoryOptions = is_array($options['categories'] ?? null) ? $options['categories'] : [];
$districtOptions = is_array($options['districts'] ?? null) ? $options['districts'] : [];
$categoryCounts = is_array($directory['categoryCounts'] ?? null) ? $directory['categoryCounts'] : [];
$filters = is_array($filters ?? null) ? $filters : ['q' => '', 'category' => '', 'district' => '', 'verification' => '', 'sort' => 'newest'];
$total = (int) ($directory['total'] ?? count($items));
$hasActiveFilters = !empty($directory['hasActiveFilters']);
$view = (string) ($view ?? 'daftar') === 'peta' ? 'peta' : 'daftar';
$q = (string) ($filters['q'] ?? '');
$selectedCategory = (string) ($filters['category'] ?? '');
$selectedDistrict = (string) ($filters['district'] ?? '');
$selectedVerification = (string) ($filters['verification'] ?? '');
$selectedSort = (string) ($filters['sort'] ?? 'newest');
$mapConfigJson = json_encode(
    is_array($mapConfig ?? null) ? $mapConfig : [],
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT,
);

$umkmUrl = static function (array $overrides = [], bool $resetFilters = false) use ($q, $selectedCategory, $selectedDistrict, $selectedVerification, $selectedSort, $view): string {
    $params = $resetFilters
        ? ['view' => $view]
        : array_filter([
            'q' => $q,
            'category' => $selectedCategory,
            'district' => $selectedDistrict,
            'verification' => $selectedVerification,
            'sort' => $selectedSort !== 'newest' ? $selectedSort : '',
            'view' => $view !== 'daftar' ? $view : '',
        ], static fn (string $value): bool => $value !== '');

    foreach ($overrides as $key => $value) {
        if ($value === '' || $value === null) {
            unset($params[$key]);
        } else {
            $params[$key] = (string) $value;
        }
    }

    return url('/umkm' . ($params !== [] ? '?' . http_build_query($params) : ''));
};
?>

<div class="page-shell places-shell umkm-shell">
    <?= render_component('hero-box', [
        'id' => 'umkm-hero-title',
        'brandLead' => 'CILEGON',
        'brandAccent' => 'UMKM',
        'titleLead' => 'Temukan UMKM Lokal',
        'titleAccent' => 'Cilegon',
        'subtitle' => 'Jelajahi berbagai usaha lokal, temukan produk menarik, dan dukung pertumbuhan ekonomi masyarakat Cilegon.',
        'search' => [
            'action' => url('/umkm'),
            'inputId' => 'umkm-search-input',
            'ariaLabel' => 'Cari UMKM di Cilegon',
            'label' => 'Cari UMKM di Cilegon',
            'placeholder' => 'Cari nama usaha, produk, atau kategori UMKM...',
            'buttonLabel' => 'Cari UMKM',
            'value' => $q,
            'hidden' => [
                'category' => $selectedCategory,
                'district' => $selectedDistrict,
                'verification' => $selectedVerification,
                'sort' => $selectedSort !== 'newest' ? $selectedSort : '',
                'view' => $view !== 'daftar' ? $view : '',
            ],
            'clear' => true,
        ],
        'stats' => [
            ['value' => $total, 'label' => 'UMKM ditemukan'],
            ['value' => count($categoryOptions), 'label' => 'kategori'],
            ['value' => count($districtOptions), 'label' => 'kecamatan'],
        ],
        'tagTop' => ['icon' => 'store', 'label' => 'UMKM Lokal'],
        'tagBottom' => ['icon' => 'map-pin', 'label' => 'Kota Cilegon, Banten'],
    ]) ?>

    <section class="places-section" aria-label="Pendaftaran UMKM">
        <div class="umkm-directory-actions">
            <a href="<?= e(url('/umkm/daftar')) ?>" class="btn btn-primary btn-md">
                <i data-lucide="plus" class="btn-icon-left" aria-hidden="true"></i>
                <span class="btn-label">Daftarkan UMKM</span>
            </a>
            <a href="<?= e(url('/umkm/saya')) ?>" class="btn btn-secondary btn-md">
                <i data-lucide="store" class="btn-icon-left" aria-hidden="true"></i>
                <span class="btn-label">UMKM Saya</span>
            </a>
        </div>
    </section>

    <!-- Kategori UMKM -->
    <section class="places-section" aria-labelledby="umkm-category-title">
        <div class="places-section-head">
            <div>
                <h2 id="umkm-category-title" class="places-section-title">Kategori UMKM</h2>
                <p class="places-section-desc">Pilih kategori untuk memfilter usaha lokal di direktori.</p>
            </div>
        </div>

        <div class="places-category-grid">
            <a href="<?= e($umkmUrl(['category' => ''], false)) ?>"
               class="places-category-chip<?= $selectedCategory === '' ? ' is-active' : '' ?>">
                <span class="places-category-icon"><i data-lucide="layout-grid" aria-hidden="true"></i></span>
                <span class="places-category-name">Semua Kategori</span>
                <span class="places-category-count"><?= array_sum($categoryCounts) ?></span>
            </a>
            <?php foreach ($categoryOptions as $category): ?>
                <?php
                $slug = (string) ($category['slug'] ?? '');
                $count = (int) ($categoryCounts[(int) ($category['id'] ?? 0)] ?? 0);
                $icon = preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($category['icon'] ?? ''))) ?: 'store';
                ?>
                <a href="<?= e($umkmUrl(['category' => $slug], false)) ?>"
                   class="places-category-chip<?= $selectedCategory === $slug ? ' is-active' : '' ?>">
                    <span class="places-category-icon"><i data-lucide="<?= e($icon) ?>" aria-hidden="true"></i></span>
                    <span class="places-category-name"><?= e((string) ($category['name'] ?? '')) ?></span>
                    <span class="places-category-count"><?= $count ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <?php if (!$hasActiveFilters): ?>
        <?php
        $recommendationBlocks = [
            [
                'key' => 'picks',
                'title' => 'UMKM Pilihan',
                'desc' => 'UMKM unggulan pilihan admin untuk direkomendasikan kepada warga Cilegon.',
                'items' => $picks,
                'empty' => 'Belum ada UMKM yang ditandai sebagai UMKM Pilihan.',
            ],
            [
                'key' => 'newest',
                'title' => 'UMKM Terbaru',
                'desc' => 'Usaha lokal yang baru bergabung di direktori UMKM Cilegon.',
                'items' => $newest,
                'empty' => 'Belum ada UMKM terbaru yang terdaftar.',
            ],
            [
                'key' => 'verified',
                'title' => 'UMKM Terverifikasi',
                'desc' => 'UMKM yang datanya sudah disetujui dan diverifikasi admin.',
                'items' => $verified,
                'empty' => 'Belum ada UMKM terverifikasi saat ini.',
            ],
        ];
        ?>
        <?php foreach ($recommendationBlocks as $block): ?>
            <section class="places-section" aria-labelledby="umkm-<?= e((string) $block['key']) ?>-title">
                <div class="places-section-head">
                    <div>
                        <h2 id="umkm-<?= e((string) $block['key']) ?>-title" class="places-section-title"><?= e((string) $block['title']) ?></h2>
                        <p class="places-section-desc"><?= e((string) $block['desc']) ?></p>
                    </div>
                </div>
                <?php if ($block['items'] === []): ?>
                    <div class="umkm-reco-empty">
                        <i data-lucide="store" aria-hidden="true"></i>
                        <span><?= e((string) $block['empty']) ?></span>
                    </div>
                <?php else: ?>
                    <div class="places-grid umkm-grid">
                        <?php foreach ($block['items'] as $umkm): ?>
                            <?= render_component('umkm-card', ['umkm' => $umkm]) ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>

    <!-- Daftar UMKM -->
    <section class="places-section" aria-labelledby="umkm-all-title" id="semua-umkm">
        <div class="places-section-head">
            <div>
                <h2 id="umkm-all-title" class="places-section-title">Daftar UMKM</h2>
                <p class="places-section-desc">
                    <?= $total === 0
                        ? 'Belum ada UMKM yang cocok dengan pencarian atau filter.'
                        : $total . ' UMKM ditemukan' . ($hasActiveFilters ? ' sesuai pencarian dan filter.' : ' di Kota Cilegon.') ?>
                </p>
            </div>
            <div class="places-view-toggle" role="group" aria-label="Tampilan daftar atau peta">
                <a href="<?= e($umkmUrl(['view' => ''], false)) ?>" class="places-view-btn<?= $view === 'daftar' ? ' is-active' : '' ?>" aria-current="<?= $view === 'daftar' ? 'page' : 'false' ?>">
                    <i data-lucide="list" aria-hidden="true"></i>
                    <span>Daftar</span>
                </a>
                <a href="<?= e($umkmUrl(['view' => 'peta'], false)) ?>" class="places-view-btn<?= $view === 'peta' ? ' is-active' : '' ?>" aria-current="<?= $view === 'peta' ? 'page' : 'false' ?>">
                    <i data-lucide="map" aria-hidden="true"></i>
                    <span>Peta</span>
                </a>
            </div>
        </div>

        <form method="GET" action="<?= e(url('/umkm')) ?>" class="places-filter-bar umkm-filter-bar" aria-label="Filter UMKM">
            <?php if ($q !== ''): ?>
                <input type="hidden" name="q" value="<?= e($q) ?>">
            <?php endif; ?>
            <?php if ($view !== 'daftar'): ?>
                <input type="hidden" name="view" value="<?= e($view) ?>">
            <?php endif; ?>

            <div class="places-filter-field">
                <label for="umkm-filter-category">Kategori UMKM</label>
                <select id="umkm-filter-category" name="category">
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
                <label for="umkm-filter-district">Kecamatan</label>
                <select id="umkm-filter-district" name="district">
                    <option value="">Semua kecamatan</option>
                    <?php foreach ($districtOptions as $district): ?>
                        <?php $slug = (string) ($district['slug'] ?? ''); ?>
                        <option value="<?= e($slug) ?>" <?= $selectedDistrict === $slug ? 'selected' : '' ?>>
                            <?= e((string) ($district['name'] ?? '')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="places-filter-field">
                <label for="umkm-filter-verification">Status verifikasi</label>
                <select id="umkm-filter-verification" name="verification">
                    <option value="">Semua status</option>
                    <option value="verified" <?= $selectedVerification === 'verified' ? 'selected' : '' ?>>Terverifikasi</option>
                    <option value="unverified" <?= $selectedVerification === 'unverified' ? 'selected' : '' ?>>Belum terverifikasi</option>
                </select>
            </div>

            <div class="places-filter-field">
                <label for="umkm-filter-sort">Urutkan</label>
                <select id="umkm-filter-sort" name="sort">
                    <?php foreach (($directory['sortOptions'] ?? []) as $sortKey => $sortLabel): ?>
                        <option value="<?= e((string) $sortKey) ?>" <?= $selectedSort === (string) $sortKey ? 'selected' : '' ?>>
                            <?= e((string) $sortLabel) ?>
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
                    <a href="<?= e($umkmUrl(['q' => '', 'category' => '', 'district' => '', 'verification' => ''], false)) ?>" class="btn btn-secondary btn-md">
                        <i data-lucide="rotate-ccw" class="btn-icon-left" aria-hidden="true"></i>
                        <span class="btn-label">Reset</span>
                    </a>
                <?php endif; ?>
            </div>
        </form>

        <?php if ($view === 'peta'): ?>
            <div class="places-map-panel" data-umkm-map-root>
                <div class="places-map-toolbar">
                    <div class="places-map-toolbar-title">
                        <i data-lucide="map" aria-hidden="true"></i>
                        <span>Peta UMKM di Kota Cilegon</span>
                    </div>
                    <div class="places-map-toolbar-controls">
                        <label class="sr-only" for="umkm-map-category">Filter marker berdasarkan kategori</label>
                        <select id="umkm-map-category" class="places-map-select" data-umkm-map-category>
                            <option value="">Semua kategori</option>
                            <?php foreach ($categoryOptions as $category): ?>
                                <?php $slug = (string) ($category['slug'] ?? ''); ?>
                                <option value="<?= e($slug) ?>" <?= $selectedCategory === $slug ? 'selected' : '' ?>>
                                    <?= e((string) ($category['name'] ?? '')) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="places-map-count" data-umkm-map-count aria-live="polite">Memuat UMKM...</span>
                    </div>
                </div>

                <div id="umkm-map"
                     class="places-map-canvas"
                     data-umkm-map-canvas
                     role="region"
                     aria-label="Peta interaktif UMKM di Kota Cilegon"></div>

                <div class="places-map-loading" data-umkm-map-loading role="status" aria-live="polite">
                    <span class="spinner" aria-hidden="true"></span>
                    <span>Memuat peta UMKM...</span>
                </div>

                <div class="places-map-empty" data-umkm-map-empty hidden>
                    <i data-lucide="map-pin-off" aria-hidden="true"></i>
                    <p data-umkm-map-empty-text>Tidak ada UMKM berlokasi untuk ditampilkan.</p>
                </div>
            </div>
            <noscript>
                <div class="map-noscript">Peta interaktif membutuhkan JavaScript. Aktifkan JavaScript, atau gunakan tampilan daftar.</div>
            </noscript>
        <?php elseif ($items === []): ?>
            <?= render_component('empty-state', [
                'title' => $hasActiveFilters ? 'UMKM tidak ditemukan' : 'Belum ada UMKM terdaftar',
                'description' => $hasActiveFilters
                    ? 'Coba kata kunci lain atau longgarkan filter kategori, kecamatan, dan status verifikasi untuk melihat UMKM lainnya.'
                    : 'Admin belum menambahkan UMKM di direktori UMKM Cilegon. Silakan kembali lagi nanti.',
                'variant' => 'empty',
                'actionHref' => $hasActiveFilters ? $umkmUrl(['q' => '', 'category' => '', 'district' => '', 'verification' => ''], false) : null,
                'actionLabel' => $hasActiveFilters ? 'Reset Filter' : null,
                'actionIcon' => 'rotate-ccw',
            ]) ?>
        <?php else: ?>
            <div class="places-grid umkm-grid">
                <?php foreach ($items as $umkm): ?>
                    <?= render_component('umkm-card', ['umkm' => $umkm]) ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php if ($view === 'peta'): ?>
    <script type="application/json" id="umkm-map-config"><?= $mapConfigJson !== false ? $mapConfigJson : '{}' ?></script>
<?php endif; ?>
