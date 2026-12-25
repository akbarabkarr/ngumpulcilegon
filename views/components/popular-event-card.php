<?php
/**
 * Kartu event untuk bagian EVENT POPULER.
 * Peringkat dihitung dari jumlah peserta terdaftar (metrik aktual backend).
 *
 * Properti:
 * - $event (array) data event dari EventService::present()
 * - $rank (int) peringkat mulai dari 1
 */
$event = is_array($event ?? null) ? $event : [];
$rank = max(1, (int) ($rank ?? 1));
$category = is_array($event['category'] ?? null) ? $event['category'] : [];
$district = is_array($event['district'] ?? null) ? $event['district'] : [];
$village = is_array($event['village'] ?? null) ? $event['village'] : [];
$categoryIcon = (string) ($category['icon'] ?? 'shapes');
$posterUrl = $event['poster_url'] ?? null;
$detailUrl = (string) ($event['detail_url'] ?? '#');
$title = (string) ($event['title'] ?? 'Event');
$participants = max(0, (int) ($event['participants_count'] ?? 0));
$quota = $event['quota'] ?? null;
$quota = $quota !== null && $quota !== '' ? (int) $quota : null;
$percent = $quota !== null && $quota > 0 ? min(100, (int) round(($participants / $quota) * 100)) : null;
$locationLine = (string) ($event['location_name'] ?? '-');
if (!empty($district['name'])) {
    $locationLine .= ', Kec. ' . (string) $district['name'];
}
$timeLabel = (string) ($event['time_label'] ?? '');
?>
<article class="cl-pop-card is-clickable"
         data-card-link="<?= e($detailUrl) ?>"
         tabindex="0"
         role="link"
         aria-label="Peringkat <?= $rank ?>, lihat detail event <?= e($title) ?>">
    <span class="cl-pop-rank" aria-hidden="true">#<?= $rank ?></span>

    <div class="cl-pop-media<?= $posterUrl ? '' : ' is-placeholder' ?>">
        <?php if ($posterUrl): ?>
            <img src="<?= e((string) $posterUrl) ?>"
                 alt="Poster <?= e($title) ?>"
                 loading="lazy">
        <?php else: ?>
            <span class="cl-pop-placeholder" aria-hidden="true">
                <i data-lucide="<?= e($categoryIcon) ?>"></i>
            </span>
        <?php endif; ?>
    </div>

    <div class="cl-pop-body">
        <span class="cl-pop-category">
            <i data-lucide="<?= e($categoryIcon) ?>" aria-hidden="true"></i>
            <?= e((string) ($category['name'] ?? 'Event')) ?>
        </span>

        <h3 class="cl-pop-title">
            <a href="<?= e($detailUrl) ?>"><?= e($title) ?></a>
        </h3>

        <div class="cl-pop-meta">
            <span>
                <i data-lucide="calendar-days" aria-hidden="true"></i>
                <?= e((string) ($event['date_label'] ?? '-')) ?><?= $timeLabel !== '' && $timeLabel !== '-' ? ' · ' . e($timeLabel) : '' ?>
            </span>
            <span>
                <i data-lucide="map-pin" aria-hidden="true"></i>
                <?= e($locationLine) ?>
            </span>
        </div>

        <div class="cl-pop-metric">
            <div class="cl-pop-metric-head">
                <span class="cl-pop-metric-strong">
                    <i data-lucide="users" aria-hidden="true"></i>
                    <?= $participants ?> peserta terdaftar
                </span>
                <?php if ($quota !== null): ?>
                    <span>Kuota <?= $quota ?></span>
                <?php endif; ?>
            </div>
            <?php if ($percent !== null): ?>
                <div class="cl-pop-progress"
                     role="progressbar"
                     aria-label="Kuota terisi <?= $title ?>"
                     aria-valuemin="0"
                     aria-valuemax="100"
                     aria-valuenow="<?= $percent ?>">
                    <span style="width: <?= $percent ?>%"></span>
                </div>
            <?php endif; ?>
        </div>

        <a href="<?= e($detailUrl) ?>" class="cl-pop-link" data-card-ignore>
            Lihat Detail
            <i data-lucide="arrow-right" aria-hidden="true"></i>
        </a>
    </div>
</article>
