<?php
/**
 * Kartu event untuk bagian LIVE NOW (event yang sedang berlangsung).
 *
 * Properti:
 * - $event (array) data event dari EventService::present()
 */
$event = is_array($event ?? null) ? $event : [];
$category = is_array($event['category'] ?? null) ? $event['category'] : [];
$district = is_array($event['district'] ?? null) ? $event['district'] : [];
$village = is_array($event['village'] ?? null) ? $event['village'] : [];
$statusBadge = is_array($event['lifecycle_badge'] ?? null) ? $event['lifecycle_badge'] : [];
$categoryIcon = (string) ($category['icon'] ?? 'shapes');
$posterUrl = $event['poster_url'] ?? null;
$detailUrl = (string) ($event['detail_url'] ?? '#');
$endTs = (int) ($event['end_ts'] ?? 0);
$locationLine = (string) ($event['location_name'] ?? '-');
if (!empty($village['name'])) {
    $locationLine .= ', Kel. ' . (string) $village['name'];
}
if (!empty($district['name'])) {
    $locationLine .= ', Kec. ' . (string) $district['name'];
}
$timeLabel = (string) ($event['time_label'] ?? '');
?>
<article class="cl-live-card is-clickable"
         data-card-link="<?= e($detailUrl) ?>"
         tabindex="0"
         role="link"
         aria-label="Lihat detail event <?= e((string) ($event['title'] ?? 'Event')) ?>">
    <div class="cl-live-card-media<?= $posterUrl ? '' : ' is-placeholder' ?>">
        <?php if ($posterUrl): ?>
            <img src="<?= e((string) $posterUrl) ?>"
                 alt="Poster <?= e((string) ($event['title'] ?? 'event')) ?>"
                 loading="lazy">
        <?php else: ?>
            <div class="event-card-placeholder" aria-hidden="true">
                <span class="event-card-placeholder-icon">
                    <i data-lucide="<?= e($categoryIcon) ?>"></i>
                </span>
                <span><?= e((string) ($category['name'] ?? 'Event')) ?></span>
            </div>
        <?php endif; ?>

        <span class="cl-live-ribbon">
            <span class="cl-live-dot" aria-hidden="true"></span>
            LIVE
        </span>
    </div>

    <div class="cl-live-card-body">
        <div class="cl-live-card-badges">
            <span class="badge event-card-category">
                <i data-lucide="<?= e($categoryIcon) ?>" aria-hidden="true"></i>
                <?= e((string) ($category['name'] ?? 'Event')) ?>
            </span>
            <?= render_component('badge', [
                'label' => (string) ($statusBadge['label'] ?? 'Sedang Berlangsung'),
                'variant' => (string) ($statusBadge['variant'] ?? 'primary'),
                'icon' => $statusBadge['icon'] ?? 'radio',
                'class' => (string) ($statusBadge['class'] ?? 'badge-live'),
            ]) ?>
        </div>

        <h3 class="cl-live-card-title">
            <a href="<?= e($detailUrl) ?>"><?= e((string) ($event['title'] ?? 'Event')) ?></a>
        </h3>

        <div class="cl-live-card-meta">
            <span>
                <i data-lucide="map-pin" aria-hidden="true"></i>
                <span><?= e($locationLine) ?></span>
            </span>
            <span>
                <i data-lucide="calendar-days" aria-hidden="true"></i>
                <span><?= e((string) ($event['date_label'] ?? '-')) ?><?= $timeLabel !== '' && $timeLabel !== '-' ? ' · ' . e($timeLabel) : '' ?></span>
            </span>
        </div>

        <div class="cl-live-card-footer">
            <?php if ($endTs > 0): ?>
                <?= render_component('countdown', [
                    'targetMs' => $endTs,
                    'mode' => 'end',
                    'size' => 'sm',
                    'label' => 'Berakhir dalam',
                    'doneLabel' => 'Berakhir',
                ]) ?>
            <?php endif; ?>

            <a href="<?= e($detailUrl) ?>" class="btn btn-primary btn-sm cl-live-card-detail" data-card-ignore>
                <span class="btn-label">Lihat Detail</span>
                <i data-lucide="arrow-right" class="btn-icon-right" aria-hidden="true"></i>
            </a>
        </div>
    </div>
</article>
