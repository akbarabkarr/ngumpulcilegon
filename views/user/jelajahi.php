<?php
/**
 * Halaman Jelajahi Event — pengalaman CILEGON LIVE.
 *
 * Seluruh data berasal dari EventService (event yang lolos moderasi dan belum berakhir).
 * Pencarian, filter kategori, kecamatan, kelurahan, sorting, dan pagination tetap
 * diproses di server berdasarkan query string.
 *
 * Variabel: $explore, $highlights
 */
$explore = is_array($explore ?? null) ? $explore : [];
$highlights = is_array($highlights ?? null) ? $highlights : [];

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

$liveNow = is_array($highlights['live_now'] ?? null) ? $highlights['live_now'] : [];
$todayEvents = is_array($highlights['today'] ?? null) ? $highlights['today'] : [];
$startingSoon = is_array($highlights['starting_soon'] ?? null) ? $highlights['starting_soon'] : [];
$upcomingEvents = is_array($highlights['upcoming'] ?? null) ? $highlights['upcoming'] : [];
$popularEvents = is_array($highlights['popular'] ?? null) ? $highlights['popular'] : [];
$counts = is_array($highlights['counts'] ?? null) ? $highlights['counts'] : [];
$liveCount = (int) ($counts['live'] ?? count($liveNow));
$todayCount = (int) ($counts['today'] ?? count($todayEvents));
$upcomingCount = (int) ($counts['upcoming'] ?? count($upcomingEvents));
$todayLabel = (string) ($highlights['today_label'] ?? tanggal_indonesia(gmdate('Y-m-d H:i:s'), false));
$nowMs = (int) ($highlights['now_ms'] ?? (time() * 1000));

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
<div class="page-shell explore-shell cl-page"
     data-cl-page
     data-server-now="<?= $nowMs ?>">
    <div class="cl-loading-bar" data-cl-loading aria-hidden="true"></div>

    <!-- A. HERO SECTION -->
    <section class="cl-hero" aria-labelledby="cl-hero-title">
        <div class="cl-hero-copy">
            <div class="cl-hero-topline">
                <span class="cl-live-brand">
                    <span class="cl-live-dot" aria-hidden="true"></span>
                    CILEGON <span class="cl-live-brand-accent">LIVE</span>
                </span>
                <span class="cl-date-chip">
                    <i data-lucide="calendar-days" aria-hidden="true"></i>
                    <span><?= e($todayLabel) ?></span>
                </span>
            </div>

            <h1 id="cl-hero-title" class="cl-hero-title">
                Ada Apa di Cilegon <span class="cl-hero-title-accent">Hari Ini?</span>
            </h1>
            <p class="cl-hero-subtitle">
                Temukan berbagai kegiatan, acara, dan aktivitas menarik di sekitar Kota Cilegon.
            </p>

            <form method="GET"
                  action="<?= e(url('/jelajahi')) ?>"
                  class="cl-hero-search"
                  role="search"
                  aria-label="Cari event di Cilegon"
                  data-cl-search-form>
                <div class="cl-hero-search-field">
                    <i data-lucide="search" aria-hidden="true"></i>
                    <label class="sr-only" for="cl-hero-search-input">Cari event di Cilegon</label>
                    <input id="cl-hero-search-input"
                           type="search"
                           name="q"
                           value="<?= e($q) ?>"
                           placeholder="Cari event, lokasi, atau kata kunci..."
                           maxlength="100"
                           autocomplete="off"
                           data-cl-search-input>
                </div>
                <button type="submit" class="btn btn-primary btn-lg cl-hero-search-btn" data-cl-submit>
                    <span class="btn-spinner" aria-hidden="true"></span>
                    <i data-lucide="search" class="btn-icon-left" aria-hidden="true"></i>
                    <span class="btn-label">Cari Event</span>
                </button>
            </form>

            <div class="cl-hero-stats" aria-label="Ringkasan event di Cilegon">
                <span class="cl-hero-stat is-live">
                    <strong><?= $liveCount ?></strong>
                    sedang berlangsung
                </span>
                <span class="cl-hero-stat">
                    <strong><?= $todayCount ?></strong>
                    event hari ini
                </span>
                <span class="cl-hero-stat">
                    <strong><?= $upcomingCount ?></strong>
                    event mendatang
                </span>
            </div>
        </div>

        <div class="cl-hero-visual" aria-hidden="true">
            <div class="cl-hero-stage">
                <span class="cl-hero-ring cl-hero-ring-1"></span>
                <span class="cl-hero-ring cl-hero-ring-2"></span>
                <span class="cl-hero-tag cl-hero-tag-top">
                    <span class="cl-live-dot"></span>
                    Siaran Langsung
                </span>
                <img src="<?= e(asset('images/badi-announce.png')) ?>"
                     alt=""
                     class="cl-hero-mascot"
                     width="317"
                     height="349"
                     loading="eager"
                     fetchpriority="high">
                <span class="cl-hero-tag cl-hero-tag-bottom">
                    <i data-lucide="map-pin"></i>
                    Kota Cilegon
                </span>
            </div>
        </div>
    </section>

    <!-- B. LIVE NOW -->
    <section class="cl-section cl-live-section" id="live-now" aria-labelledby="cl-live-title">
        <div class="cl-section-head">
            <div class="cl-section-head-copy">
                <span class="cl-kicker cl-kicker-live">
                    <span class="cl-live-dot" aria-hidden="true"></span>
                    Live Now
                </span>
                <h2 id="cl-live-title" class="cl-section-title">Sedang Berlangsung</h2>
                <p class="cl-section-desc">Event yang sedang berjalan di Kota Cilegon saat ini.</p>
            </div>
            <span class="cl-live-count<?= $liveCount === 0 ? ' is-idle' : '' ?>">
                <span class="cl-live-dot" aria-hidden="true"></span>
                <?= $liveCount ?> event live
            </span>
        </div>

        <?php if ($liveNow !== []): ?>
            <div class="cl-live-grid">
                <?php foreach ($liveNow as $event): ?>
                    <?= render_component('live-event-card', ['event' => $event]) ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="cl-live-empty">
                <div class="cl-live-empty-art" aria-hidden="true">
                    <?= render_component('badi', [
                        'variant' => 'empty',
                        'decorative' => true,
                    ]) ?>
                </div>
                <div class="cl-live-empty-copy">
                    <h3>Belum ada event yang sedang berlangsung</h3>
                    <p>Saat ini belum ada kegiatan yang berjalan di Cilegon. Lihat agenda hari ini atau jadwal kegiatan terdekat di bawah.</p>
                    <div class="cl-live-empty-actions">
                        <a href="#hari-ini" class="btn btn-secondary btn-sm">
                            <i data-lucide="calendar-days" class="btn-icon-left" aria-hidden="true"></i>
                            <span class="btn-label">Event Hari Ini</span>
                        </a>
                        <a href="#semua-event" class="btn btn-soft btn-sm">
                            <i data-lucide="compass" class="btn-icon-left" aria-hidden="true"></i>
                            <span class="btn-label">Jelajahi Semua Event</span>
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </section>

    <!-- C. HARI INI DI CILEGON -->
    <section class="cl-section" id="hari-ini" aria-labelledby="cl-today-title">
        <div class="cl-section-head">
            <div class="cl-section-head-copy">
                <span class="cl-kicker">
                    <i data-lucide="sun" aria-hidden="true"></i>
                    Agenda Hari Ini
                </span>
                <h2 id="cl-today-title" class="cl-section-title">Hari Ini di Cilegon</h2>
                <p class="cl-section-desc">Event yang berlangsung pada <?= e($todayLabel) ?>.</p>
            </div>
            <span class="cl-section-count"><strong><?= $todayCount ?></strong> event</span>
        </div>

        <?php if ($todayEvents !== []): ?>
            <div class="event-grid">
                <?php foreach ($todayEvents as $event): ?>
                    <?= render_component('event-card', [
                        'event' => $event,
                        'saved' => !empty($event['is_saved']),
                    ]) ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="cl-empty-panel">
                <?= render_component('empty-state', [
                    'variant' => 'empty',
                    'eyebrow' => 'Hari ini',
                    'title' => 'Belum ada event hari ini',
                    'description' => 'Belum ada kegiatan terjadwal untuk tanggal ini. Cek event mendatang atau mulai buat eventmu sendiri.',
                    'compact' => true,
                    'actionHref' => '#mendatang',
                    'actionLabel' => 'Lihat Event Mendatang',
                    'actionIcon' => 'calendar-clock',
                    'secondaryHref' => url('/event/buat'),
                    'secondaryLabel' => 'Buat Event',
                    'secondaryIcon' => 'circle-plus',
                ]) ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- D. SEGERA DIMULAI -->
    <section class="cl-section" id="segera-dimulai" aria-labelledby="cl-soon-title">
        <div class="cl-section-head">
            <div class="cl-section-head-copy">
                <span class="cl-kicker">
                    <i data-lucide="timer" aria-hidden="true"></i>
                    Dalam 24 Jam ke Depan
                </span>
                <h2 id="cl-soon-title" class="cl-section-title">Segera Dimulai</h2>
                <p class="cl-section-desc">Event yang akan segera dimulai. Hitung mundur diperbarui setiap detik.</p>
            </div>
            <span class="cl-section-count"><strong><?= count($startingSoon) ?></strong> event</span>
        </div>

        <?php if ($startingSoon !== []): ?>
            <div class="event-grid">
                <?php foreach ($startingSoon as $event): ?>
                    <?= render_component('event-card', [
                        'event' => $event,
                        'saved' => !empty($event['is_saved']),
                    ]) ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="cl-empty-panel">
                <?= render_component('empty-state', [
                    'variant' => 'empty',
                    'eyebrow' => '24 jam ke depan',
                    'title' => 'Belum ada event yang segera dimulai',
                    'description' => 'Tidak ada kegiatan yang akan dimulai dalam 24 jam ke depan. Lihat jadwal event mendatang untuk merencanakan agenda.',
                    'compact' => true,
                    'actionHref' => '#mendatang',
                    'actionLabel' => 'Lihat Event Mendatang',
                    'actionIcon' => 'calendar-clock',
                ]) ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- E. EVENT MENDATANG -->
    <section class="cl-section" id="mendatang" aria-labelledby="cl-upcoming-title">
        <div class="cl-section-head">
            <div class="cl-section-head-copy">
                <span class="cl-kicker">
                    <i data-lucide="calendar-days" aria-hidden="true"></i>
                    Rencanakan Agenda
                </span>
                <h2 id="cl-upcoming-title" class="cl-section-title">Event Mendatang</h2>
                <p class="cl-section-desc">Kegiatan yang akan berlangsung dalam beberapa hari dan minggu ke depan.</p>
            </div>
            <span class="cl-section-count"><strong><?= $upcomingCount ?></strong> event</span>
        </div>

        <?php if ($upcomingEvents !== []): ?>
            <div class="event-grid">
                <?php foreach ($upcomingEvents as $event): ?>
                    <?= render_component('event-card', [
                        'event' => $event,
                        'saved' => !empty($event['is_saved']),
                    ]) ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="cl-empty-panel">
                <?= render_component('empty-state', [
                    'variant' => 'empty',
                    'eyebrow' => 'Jadwal mendatang',
                    'title' => 'Belum ada event mendatang',
                    'description' => 'Belum ada kegiatan lain yang dijadwalkan dalam waktu dekat. Kamu bisa menjadi yang pertama membuat event di Cilegon.',
                    'compact' => true,
                    'actionHref' => url('/event/buat'),
                    'actionLabel' => 'Buat Event',
                    'actionIcon' => 'circle-plus',
                    'secondaryHref' => url('/peta'),
                    'secondaryLabel' => 'Buka Peta',
                    'secondaryIcon' => 'map',
                ]) ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- F. EVENT POPULER -->
    <section class="cl-section" id="populer" aria-labelledby="cl-popular-title">
        <div class="cl-popular-panel">
            <div class="cl-section-head">
                <div class="cl-section-head-copy">
                    <span class="cl-kicker">
                        <i data-lucide="flame" aria-hidden="true"></i>
                        Berdasarkan Data Aktual
                    </span>
                    <h2 id="cl-popular-title" class="cl-section-title">Event Populer</h2>
                    <p class="cl-section-desc">Diurutkan dari jumlah peserta terdaftar pada sistem, tanpa peringkat buatan.</p>
                </div>
            </div>

            <?php if ($popularEvents !== []): ?>
                <div class="cl-pop-grid">
                    <?php foreach ($popularEvents as $index => $event): ?>
                        <?= render_component('popular-event-card', [
                            'event' => $event,
                            'rank' => $index + 1,
                        ]) ?>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="cl-empty-panel">
                    <?= render_component('empty-state', [
                        'variant' => 'empty',
                        'eyebrow' => 'Data peserta',
                        'title' => 'Belum ada data peserta',
                        'description' => 'Event populer akan tampil setelah ada peserta yang terdaftar pada event. Tidak ada peringkat yang dikarang.',
                        'compact' => true,
                    ]) ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- G. JELAJAHI SEMUA EVENT -->
    <section class="cl-section cl-explore-section" id="semua-event" aria-labelledby="cl-explore-title">
        <div class="cl-section-head">
            <div class="cl-section-head-copy">
                <span class="cl-kicker">
                    <i data-lucide="compass" aria-hidden="true"></i>
                    Jelajahi
                </span>
                <h2 id="cl-explore-title" class="cl-section-title">Jelajahi Semua Event</h2>
                <p class="cl-section-desc">Cari, saring, dan urutkan seluruh event mendatang di Kota Cilegon.</p>
            </div>
            <?= render_component('button', [
                'label' => 'Buka Peta',
                'href' => url('/peta'),
                'variant' => 'secondary',
                'icon' => 'map',
            ]) ?>
        </div>

        <section class="explore-filter-panel" aria-label="Pencarian dan filter event">
            <form method="GET"
                  action="<?= e(url('/jelajahi')) ?>"
                  class="explore-form"
                  role="search"
                  id="explore-filter-form"
                  data-cl-filter-form>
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
                               autocomplete="off"
                               data-cl-search-input>
                    </div>
                    <?= render_component('button', [
                        'label' => 'Cari',
                        'type' => 'submit',
                        'variant' => 'primary',
                        'icon' => 'search',
                        'class' => 'explore-search-submit cl-search-submit',
                        'attrs' => 'data-cl-submit',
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
                <h2 class="explore-results-title">Daftar Event</h2>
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
    </section>
</div>
