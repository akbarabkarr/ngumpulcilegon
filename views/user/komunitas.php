<?php
/**
 * Direktori Komunitas Kota Cilegon.
 *
 * Variabel: $directory, $verificationMeta, $managedCommunities, $user
 */
$directory = is_array($directory ?? null) ? $directory : [];
$managedCommunities = is_array($managedCommunities ?? null) ? $managedCommunities : [];
$verificationMeta = is_array($verificationMeta ?? null) ? $verificationMeta : [];

$filters = is_array($directory['filters'] ?? null)
    ? $directory['filters']
    : ['q' => '', 'category' => '', 'district' => '', 'verification' => ''];
$items = is_array($directory['items'] ?? null) ? $directory['items'] : [];
$featured = is_array($directory['featured'] ?? null) ? $directory['featured'] : [];
$options = is_array($directory['options'] ?? null) ? $directory['options'] : [];
$categories = is_array($options['categories'] ?? null) ? $options['categories'] : [];
$districts = is_array($options['districts'] ?? null) ? $options['districts'] : [];
$stats = is_array($directory['stats'] ?? null) ? $directory['stats'] : ['total' => 0, 'verified' => 0, 'members' => 0, 'events' => 0];
$total = (int) ($directory['total'] ?? 0);
$page = (int) ($directory['page'] ?? 1);
$pages = (int) ($directory['pages'] ?? 1);
$hasActiveFilters = !empty($directory['hasActiveFilters']);

$q = (string) ($filters['q'] ?? '');
$selectedCategory = (string) ($filters['category'] ?? '');
$selectedDistrict = (string) ($filters['district'] ?? '');
$selectedVerification = (string) ($filters['verification'] ?? '');

$queryBase = array_filter([
    'q' => $q,
    'category' => $selectedCategory,
    'district' => $selectedDistrict,
    'verification' => $selectedVerification,
], static fn (string $value): bool => $value !== '');

$buildUrl = static function (array $params): string {
    $query = http_build_query($params);

    return url('/komunitas' . ($query !== '' ? '?' . $query : ''));
};

$pageUrl = static function (int $targetPage) use ($queryBase, $buildUrl): string {
    $params = $queryBase;

    if ($targetPage > 1) {
        $params['page'] = $targetPage;
    }

    return $buildUrl($params);
};

$categoryUrl = static function (string $slug) use ($queryBase, $buildUrl): string {
    $params = $queryBase;

    if ($slug === '') {
        unset($params['category']);
    } else {
        $params['category'] = $slug;
    }

    unset($params['page']);

    return $buildUrl($params);
};

$resetUrl = url('/komunitas');
$paginationStart = max(1, $page - 2);
$paginationEnd = min($pages, $page + 2);
$footerTotal = number_format($total, 0, ',', '.');
?>
<div class="page-shell cm-shell">
    <?= render_component('hero-box', [
        'id' => 'cm-hero-title',
        'brandLead' => 'DIREKTORI',
        'brandAccent' => 'KOMUNITAS',
        'titleLead' => 'Temukan Komunitas di',
        'titleAccent' => 'Cilegon',
        'subtitle' => 'Temukan komunitas warga berdasarkan minat, kategori, dan kecamatan. Kenali pengelola, ikuti kegiatan, dan ajukan bergabung langsung dari direktori.',
        'search' => [
            'action' => url('/komunitas'),
            'inputId' => 'cm-hero-search',
            'ariaLabel' => 'Cari komunitas di Cilegon',
            'label' => 'Cari komunitas',
            'placeholder' => 'Cari nama komunitas, kategori, atau kecamatan...',
            'buttonLabel' => 'Cari Komunitas',
            'value' => $q,
            'hidden' => [
                'category' => $selectedCategory,
                'district' => $selectedDistrict,
                'verification' => $selectedVerification,
            ],
        ],
        'stats' => [
            ['value' => number_format((int) $stats['total'], 0, ',', '.'), 'label' => 'komunitas aktif'],
            ['value' => number_format((int) $stats['verified'], 0, ',', '.'), 'label' => 'terverifikasi admin'],
            ['value' => number_format((int) $stats['members'], 0, ',', '.'), 'label' => 'anggota terdaftar'],
        ],
        'tagTop' => ['icon' => 'users-round', 'label' => 'Direktori Komunitas'],
        'tagBottom' => ['icon' => 'map-pin', 'label' => 'Kota Cilegon'],
    ]) ?>

    <div class="page-hero-actions">
        <a href="<?= e(url('/komunitas/buat')) ?>" class="btn btn-primary btn-md">
            <i data-lucide="plus" aria-hidden="true"></i>
            <span class="btn-label">Buat Komunitas</span>
        </a>
        <?php if ($managedCommunities !== []): ?>
            <a href="#kelola" class="btn btn-secondary btn-md">
                <i data-lucide="settings-2" aria-hidden="true"></i>
                <span class="btn-label">Komunitas Saya (<?= count($managedCommunities) ?>)</span>
            </a>
        <?php endif; ?>
    </div>

    <?php if ($managedCommunities !== []): ?>
        <section id="kelola" class="cm-manage-strip" aria-labelledby="cm-manage-title">
            <div class="cm-manage-head">
                <div>
                    <span class="eyebrow">Akses Pengelola</span>
                    <h2 id="cm-manage-title">Komunitas yang Anda kelola</h2>
                </div>
            </div>
            <div class="cm-manage-list">
                <?php foreach ($managedCommunities as $managed): ?>
                    <?php
                    $managedSlug = (string) ($managed['slug'] ?? '');
                    $managedVerification = (string) ($managed['verification_status'] ?? 'unverified');
                    $managedStatusMeta = $verificationMeta[$managedVerification] ?? ['label' => 'Belum Terverifikasi', 'variant' => 'neutral', 'icon' => 'shield'];
                    ?>
                    <div class="cm-manage-item">
                        <?= render_component('community-logo', ['community' => $managed, 'size' => 'sm']) ?>
                        <div class="cm-manage-copy">
                            <strong><?= e((string) ($managed['name'] ?? 'Komunitas')) ?></strong>
                            <span><?= e((string) ($managed['category_name'] ?? 'Komunitas')) ?> &middot; <?= e(number_format((int) ($managed['members_count'] ?? 0), 0, ',', '.')) ?> anggota</span>
                            <div class="cm-manage-badges">
                                <?= render_component('badge', [
                                    'label' => (string) $managedStatusMeta['label'],
                                    'variant' => (string) $managedStatusMeta['variant'],
                                    'icon' => (string) $managedStatusMeta['icon'],
                                ]) ?>
                                <?php if ((string) ($managed['status'] ?? 'active') !== 'active'): ?>
                                    <?= render_component('badge', ['label' => 'Nonaktif', 'variant' => 'warning', 'icon' => 'pause-circle']) ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="cm-manage-actions">
                            <a href="<?= e(url('/komunitas/' . rawurlencode($managedSlug) . '/kelola')) ?>" class="btn btn-primary btn-sm">
                                <i data-lucide="settings-2" aria-hidden="true"></i>
                                <span class="btn-label">Kelola</span>
                            </a>
                            <a href="<?= e(url('/komunitas/' . rawurlencode($managedSlug))) ?>" class="btn btn-secondary btn-sm">
                                <span class="btn-label">Lihat</span>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <section class="cm-section" aria-labelledby="cm-categories-title">
        <div class="cm-section-head">
            <div>
                <span class="cm-section-eyebrow">Jelajahi Kategori</span>
                <h2 id="cm-categories-title">Pilih kategori komunitas</h2>
                <p>Dari pendidikan hingga hobi, temukan komunitas yang sesuai dengan minatmu.</p>
            </div>
        </div>

        <div class="cm-category-grid">
            <a href="<?= e($categoryUrl('')) ?>"
               class="cm-category-chip<?= $selectedCategory === '' ? ' is-active' : '' ?>"
               <?= $selectedCategory === '' ? 'aria-current="true"' : '' ?>>
                <span class="cm-category-icon" aria-hidden="true"><i data-lucide="layout-grid"></i></span>
                <span class="cm-category-copy">
                    <strong>Semua Kategori</strong>
                    <small><?= e(number_format((int) $stats['total'], 0, ',', '.')) ?> komunitas</small>
                </span>
            </a>
            <?php foreach ($categories as $category): ?>
                <?php
                $catSlug = (string) ($category['slug'] ?? '');
                $catIcon = preg_replace('/[^a-z0-9-]/', '', strtolower((string) ($category['icon'] ?? ''))) ?: 'users-round';
                $catCount = (int) ($category['communities_count'] ?? 0);
                $catActive = $selectedCategory === $catSlug;
                ?>
                <a href="<?= e($categoryUrl($catSlug)) ?>"
                   class="cm-category-chip<?= $catActive ? ' is-active' : '' ?>"
                   <?= $catActive ? 'aria-current="true"' : '' ?>>
                    <span class="cm-category-icon" aria-hidden="true"><i data-lucide="<?= e($catIcon) ?>"></i></span>
                    <span class="cm-category-copy">
                        <strong><?= e((string) ($category['name'] ?? 'Kategori')) ?></strong>
                        <small><?= e(number_format($catCount, 0, ',', '.')) ?> komunitas</small>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <?php if ($featured !== []): ?>
        <section class="cm-section" aria-labelledby="cm-featured-title">
            <div class="cm-section-head">
                <div>
                    <span class="cm-section-eyebrow">Pilihan Direktori</span>
                    <h2 id="cm-featured-title">Komunitas unggulan</h2>
                    <p>Komunitas pilihan yang aktif berkegiatan di Kota Cilegon.</p>
                </div>
            </div>
            <div class="cm-grid">
                <?php foreach ($featured as $community): ?>
                    <?= render_component('community-card', ['community' => $community]) ?>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <section class="cm-section" aria-labelledby="cm-list-title">
        <div class="cm-results-head">
            <div>
                <span class="cm-section-eyebrow">Direktori Lengkap</span>
                <h2 id="cm-list-title" class="cm-results-title">Semua Komunitas</h2>
                <p class="cm-results-count">
                    <?php if ($total > 0): ?>
                        Menampilkan <?= e(number_format(count($items), 0, ',', '.')) ?> dari <?= e($footerTotal) ?> komunitas<?= $hasActiveFilters ? ' sesuai filter' : ' di Kota Cilegon' ?>.
                    <?php else: ?>
                        Tidak ada komunitas yang cocok<?= $hasActiveFilters ? ' dengan filter saat ini' : '' ?>.
                    <?php endif; ?>
                </p>
            </div>
            <?php if ($hasActiveFilters): ?>
                <a href="<?= e($resetUrl) ?>" class="btn btn-ghost btn-sm">
                    <i data-lucide="rotate-ccw" aria-hidden="true"></i>
                    <span class="btn-label">Reset Filter</span>
                </a>
            <?php endif; ?>
        </div>

        <form class="cm-filter-panel" method="GET" action="<?= e(url('/komunitas')) ?>" aria-label="Filter direktori komunitas">
            <div class="cm-filter-field cm-filter-search">
                <label class="cm-filter-label" for="cm-filter-q">Cari komunitas</label>
                <div class="cm-search-field">
                    <i data-lucide="search" aria-hidden="true"></i>
                    <input id="cm-filter-q"
                           class="form-control"
                           type="search"
                           name="q"
                           value="<?= e($q) ?>"
                           maxlength="100"
                           placeholder="Nama, deskripsi, lokasi...">
                </div>
            </div>

            <div class="cm-filter-field">
                <label class="cm-filter-label" for="cm-filter-category">Kategori</label>
                <select id="cm-filter-category" name="category" class="form-control" data-auto-submit>
                    <option value="">Semua Kategori</option>
                    <?php foreach ($categories as $category): ?>
                        <?php $catSlug = (string) ($category['slug'] ?? ''); ?>
                        <option value="<?= e($catSlug) ?>" <?= $selectedCategory === $catSlug ? 'selected' : '' ?>>
                            <?= e((string) ($category['name'] ?? 'Kategori')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="cm-filter-field">
                <label class="cm-filter-label" for="cm-filter-district">Kecamatan</label>
                <select id="cm-filter-district" name="district" class="form-control" data-auto-submit>
                    <option value="">Semua Kecamatan</option>
                    <?php foreach ($districts as $district): ?>
                        <?php $districtSlug = (string) ($district['slug'] ?? ''); ?>
                        <option value="<?= e($districtSlug) ?>" <?= $selectedDistrict === $districtSlug ? 'selected' : '' ?>>
                            <?= e((string) ($district['name'] ?? 'Kecamatan')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="cm-filter-field">
                <label class="cm-filter-label" for="cm-filter-verification">Status Verifikasi</label>
                <select id="cm-filter-verification" name="verification" class="form-control" data-auto-submit>
                    <option value="">Semua Status</option>
                    <option value="verified" <?= $selectedVerification === 'verified' ? 'selected' : '' ?>>Terverifikasi</option>
                    <option value="unverified" <?= $selectedVerification === 'unverified' ? 'selected' : '' ?>>Belum Terverifikasi</option>
                </select>
            </div>

            <div class="cm-filter-actions">
                <button type="submit" class="btn btn-primary btn-md">
                    <i data-lucide="filter" aria-hidden="true"></i>
                    <span class="btn-label">Terapkan</span>
                </button>
                <?php if ($hasActiveFilters): ?>
                    <a href="<?= e($resetUrl) ?>" class="btn btn-secondary btn-md">
                        <span class="btn-label">Reset</span>
                    </a>
                <?php endif; ?>
            </div>
        </form>

        <?php if ($items === []): ?>
            <div class="card cm-empty-wrap">
                <?= render_component('empty-state', [
                    'title' => $hasActiveFilters ? 'Komunitas tidak ditemukan' : 'Belum ada komunitas terdaftar',
                    'description' => $hasActiveFilters
                        ? 'Coba ubah kata kunci, kategori, kecamatan, atau status verifikasi untuk menemukan komunitas lain.'
                        : 'Jadilah yang pertama mendaftarkan komunitas wargamu di direktori Kota Cilegon.',
                    'variant' => 'empty',
                    'actionHref' => $hasActiveFilters ? $resetUrl : url('/komunitas/buat'),
                    'actionLabel' => $hasActiveFilters ? 'Reset Filter' : 'Buat Komunitas',
                    'actionIcon' => $hasActiveFilters ? 'rotate-ccw' : 'plus',
                    'secondaryHref' => $hasActiveFilters ? url('/komunitas/buat') : null,
                    'secondaryLabel' => $hasActiveFilters ? 'Buat Komunitas' : null,
                    'secondaryIcon' => 'plus',
                ]) ?>
            </div>
        <?php else: ?>
            <div class="cm-grid">
                <?php foreach ($items as $community): ?>
                    <?= render_component('community-card', ['community' => $community]) ?>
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
    </section>

    <section class="cm-cta" aria-labelledby="cm-cta-title">
        <div class="cm-cta-copy">
            <span class="cm-section-eyebrow">Punya Komunitas?</span>
            <h2 id="cm-cta-title">Daftarkan komunitasmu di direktori Kota Cilegon</h2>
            <p>Kelola anggota, kirim pengumuman, dan buat event komunitas melalui sistem NGUMPULCILEGON.</p>
        </div>
        <a href="<?= e(url('/komunitas/buat')) ?>" class="btn btn-primary btn-lg">
            <i data-lucide="plus-circle" aria-hidden="true"></i>
            <span class="btn-label">Buat Komunitas</span>
        </a>
    </section>
</div>
