<?php
/**
 * Box header standar halaman (identik dengan hero halaman Jelajahi).
 *
 * Komponen ini memakai markup dan kelas `cl-hero` milik halaman Jelajahi
 * sehingga ukuran, warna, radius, padding, tipografi, maskot Badi, dan
 * kolom pencarian selalu sama di semua halaman yang memakainya.
 *
 * Properti:
 * - $id (string) id heading
 * - $brandLead (string) teks merek utama, mis. "CILEGON"
 * - $brandAccent (string) teks merek aksen, mis. "LIVE"
 * - $dateLabel (string) tanggal pada chip
 * - $titleLead (string) judul utama
 * - $titleAccent (string) bagian judul berwarna aksen
 * - $subtitle (string) deskripsi
 * - $search (?array) action, inputId, label, placeholder, buttonLabel, value, hidden[], ariaLabel
 * - $stats (array<int, array{value: string|int, label: string, live?: bool}>)
 * - $tagTop (?array{icon?: string, dot?: bool, label: string})
 * - $tagBottom (?array{icon?: string, label: string})
 * - $mascot (string) path aset relatif public/assets
 * - $mascotWidth (int), $mascotHeight (int)
 */
$id = (string) ($id ?? 'page-hero-title');
$brandLead = (string) ($brandLead ?? 'CILEGON');
$brandAccent = (string) ($brandAccent ?? 'LIVE');
$dateLabel = (string) ($dateLabel ?? tanggal_indonesia(gmdate('Y-m-d H:i:s'), false));
$titleLead = (string) ($titleLead ?? 'Ada Apa di Cilegon');
$titleAccent = (string) ($titleAccent ?? 'Hari Ini?');
$subtitle = (string) ($subtitle ?? '');
$search = is_array($search ?? null) ? $search : null;
$stats = is_array($stats ?? null) ? $stats : [];
$tagTop = is_array($tagTop ?? null) ? $tagTop : null;
$tagBottom = is_array($tagBottom ?? null) ? $tagBottom : null;
$mascot = (string) ($mascot ?? 'images/badi-announce.png');
$mascotWidth = (int) ($mascotWidth ?? 317);
$mascotHeight = (int) ($mascotHeight ?? 349);
?>
<section class="cl-hero" aria-labelledby="<?= e($id) ?>">
    <div class="cl-hero-copy">
        <div class="cl-hero-topline">
            <span class="cl-live-brand">
                <span class="cl-live-dot" aria-hidden="true"></span>
                <?= e($brandLead) ?> <span class="cl-live-brand-accent"><?= e($brandAccent) ?></span>
            </span>
            <span class="cl-date-chip">
                <i data-lucide="calendar-days" aria-hidden="true"></i>
                <span><?= e($dateLabel) ?></span>
            </span>
        </div>

        <h1 id="<?= e($id) ?>" class="cl-hero-title">
            <?= e($titleLead) ?> <span class="cl-hero-title-accent"><?= e($titleAccent) ?></span>
        </h1>
        <?php if ($subtitle !== ''): ?>
            <p class="cl-hero-subtitle">
                <?= e($subtitle) ?>
            </p>
        <?php endif; ?>

        <?php if ($search !== null): ?>
            <form method="GET"
                  action="<?= e((string) ($search['action'] ?? url('/'))) ?>"
                  class="cl-hero-search"
                  role="search"
                  aria-label="<?= e((string) ($search['ariaLabel'] ?? 'Cari')) ?>">
                <?php foreach ((array) ($search['hidden'] ?? []) as $fieldName => $fieldValue): ?>
                    <?php if ((string) $fieldValue !== ''): ?>
                        <input type="hidden" name="<?= e((string) $fieldName) ?>" value="<?= e((string) $fieldValue) ?>">
                    <?php endif; ?>
                <?php endforeach; ?>
                <div class="cl-hero-search-field">
                    <i data-lucide="search" aria-hidden="true"></i>
                    <label class="sr-only" for="<?= e((string) ($search['inputId'] ?? 'page-hero-search-input')) ?>"><?= e((string) ($search['label'] ?? 'Cari')) ?></label>
                    <input id="<?= e((string) ($search['inputId'] ?? 'page-hero-search-input')) ?>"
                           type="search"
                           name="q"
                           value="<?= e((string) ($search['value'] ?? '')) ?>"
                           placeholder="<?= e((string) ($search['placeholder'] ?? '')) ?>"
                           maxlength="100"
                           autocomplete="off">
                    <?php if (!empty($search['clear'])): ?>
                        <button type="button"
                                class="cl-hero-search-clear"
                                data-search-input-clear
                                aria-label="Hapus kata kunci"
                                <?= (string) ($search['value'] ?? '') === '' ? 'hidden' : '' ?>>
                            <i data-lucide="x" aria-hidden="true"></i>
                        </button>
                    <?php endif; ?>
                </div>
                <button type="submit" class="btn btn-primary btn-lg cl-hero-search-btn">
                    <span class="btn-spinner" aria-hidden="true"></span>
                    <i data-lucide="search" class="btn-icon-left" aria-hidden="true"></i>
                    <span class="btn-label"><?= e((string) ($search['buttonLabel'] ?? 'Cari')) ?></span>
                </button>
            </form>
        <?php endif; ?>

        <?php if ($stats !== []): ?>
            <div class="cl-hero-stats" aria-label="Ringkasan halaman">
                <?php foreach ($stats as $stat): ?>
                    <span class="cl-hero-stat<?= !empty($stat['live']) ? ' is-live' : '' ?>">
                        <strong><?= e((string) ($stat['value'] ?? '0')) ?></strong>
                        <?= e((string) ($stat['label'] ?? '')) ?>
                    </span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="cl-hero-visual" aria-hidden="true">
        <div class="cl-hero-stage">
            <span class="cl-hero-ring cl-hero-ring-1"></span>
            <span class="cl-hero-ring cl-hero-ring-2"></span>
            <?php if ($tagTop !== null): ?>
                <span class="cl-hero-tag cl-hero-tag-top">
                    <?php if (!empty($tagTop['dot'])): ?>
                        <span class="cl-live-dot"></span>
                    <?php elseif (!empty($tagTop['icon'])): ?>
                        <i data-lucide="<?= e((string) $tagTop['icon']) ?>"></i>
                    <?php endif; ?>
                    <?= e((string) ($tagTop['label'] ?? '')) ?>
                </span>
            <?php endif; ?>
            <img src="<?= e(asset($mascot)) ?>"
                 alt=""
                 class="cl-hero-mascot"
                 width="<?= $mascotWidth ?>"
                 height="<?= $mascotHeight ?>"
                 loading="eager"
                 fetchpriority="high">
            <?php if ($tagBottom !== null): ?>
                <span class="cl-hero-tag cl-hero-tag-bottom">
                    <?php if (!empty($tagBottom['icon'])): ?>
                        <i data-lucide="<?= e((string) $tagBottom['icon']) ?>"></i>
                    <?php endif; ?>
                    <?= e((string) ($tagBottom['label'] ?? '')) ?>
                </span>
            <?php endif; ?>
        </div>
    </div>
</section>
