<?php
/**
 * Komponen card event yang dipakai bersama oleh halaman Jelajahi dan Event Tersimpan.
 *
 * Properti:
 * - $event (array) data event
 * - $saved (bool) status tersimpan; default dari $event['is_saved']
 * - $removeOnUnsave (bool) hapus card dari daftar setelah simpanan dibatalkan
 */
$event = is_array($event ?? null) ? $event : [];
$saved = !empty($saved ?? ($event['is_saved'] ?? false));
$removeOnUnsave = !empty($removeOnUnsave ?? false);

$category = is_array($event['category'] ?? null) ? $event['category'] : [];
$district = is_array($event['district'] ?? null) ? $event['district'] : [];
$village = is_array($event['village'] ?? null) ? $event['village'] : [];
$statusBadge = is_array($event['lifecycle_badge'] ?? null)
    ? $event['lifecycle_badge']
    : (is_array($event['status_badge'] ?? null) ? $event['status_badge'] : []);
$statusLabel = (string) ($statusBadge['label'] ?? 'Event');
$lifecycleStatus = (string) ($event['lifecycle_status'] ?? '');
$categoryIcon = (string) ($category['icon'] ?? 'shapes');
$posterUrl = $event['poster_url'] ?? null;
$detailUrl = (string) ($event['detail_url'] ?? '#');
$locationLine = (string) ($event['location_name'] ?? '-');
if (!empty($village['name'])) {
    $locationLine .= ', Kel. ' . (string) $village['name'];
}
if (!empty($district['name'])) {
    $locationLine .= ', Kec. ' . (string) $district['name'];
}
$timeLabel = (string) ($event['time_label'] ?? '');
$showCountdown = $lifecycleStatus === 'soon' && (int) ($event['start_ts'] ?? 0) > 0;
$participantFacts = (string) ($event['quota_summary'] ?? '');
?>
<article class="event-card is-clickable"
         data-card-link="<?= e($detailUrl) ?>"
         data-saved-item
         tabindex="0"
         role="link"
         aria-label="Lihat detail event <?= e((string) ($event['title'] ?? 'Event')) ?>">
    <div class="event-card-media<?= $posterUrl ? '' : ' is-placeholder' ?>">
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

        <div class="event-card-status">
            <?= render_component('badge', [
                'label' => $statusLabel,
                'variant' => (string) ($statusBadge['variant'] ?? 'neutral'),
                'icon' => $statusBadge['icon'] ?? null,
                'class' => (string) ($statusBadge['class'] ?? ''),
            ]) ?>
        </div>
    </div>

    <div class="event-card-body">
        <div class="event-card-badges">
            <span class="badge event-card-category">
                <i data-lucide="<?= e($categoryIcon) ?>" aria-hidden="true"></i>
                <?= e((string) ($category['name'] ?? 'Event')) ?>
            </span>
        </div>

        <h3 class="event-card-title">
            <a href="<?= e($detailUrl) ?>"><?= e((string) ($event['title'] ?? 'Event')) ?></a>
        </h3>

        <div class="event-card-meta">
            <span>
                <i data-lucide="calendar-days" aria-hidden="true"></i>
                <span><?= e((string) ($event['date_label'] ?? '-')) ?></span>
            </span>
            <?php if ($timeLabel !== '' && $timeLabel !== '-'): ?>
                <span class="event-card-time">
                    <i data-lucide="clock" aria-hidden="true"></i>
                    <span><?= e($timeLabel) ?></span>
                </span>
            <?php endif; ?>
            <span>
                <i data-lucide="map-pin" aria-hidden="true"></i>
                <span><?= e($locationLine) ?></span>
            </span>
        </div>

        <div class="event-card-facts">
            <span class="event-fact">
                <i data-lucide="wallet" aria-hidden="true"></i>
                <?= e((string) ($event['price_label'] ?? 'Gratis')) ?>
            </span>
            <span class="event-fact">
                <i data-lucide="users" aria-hidden="true"></i>
                <?= e($participantFacts !== '' ? $participantFacts : '0 peserta') ?>
            </span>
        </div>

        <?php if ($showCountdown): ?>
            <?= render_component('countdown', [
                'targetMs' => (int) ($event['start_ts'] ?? 0),
                'mode' => 'start',
                'size' => 'sm',
                'class' => 'event-card-countdown',
            ]) ?>
        <?php endif; ?>

        <div class="event-card-footer">
            <div class="event-card-actions">
                <a href="<?= e($detailUrl) ?>" class="btn btn-primary btn-sm event-card-detail-btn" data-card-ignore>
                    <span class="btn-label">Lihat Detail</span>
                    <i data-lucide="arrow-right" class="btn-icon-right" aria-hidden="true"></i>
                </a>

                <?= render_component('save-button', [
                    'slug' => (string) ($event['slug'] ?? ''),
                    'saved' => $saved,
                    'buttonClass' => 'btn btn-secondary btn-sm event-card-save-btn',
                    'removeOnUnsave' => $removeOnUnsave,
                ]) ?>
            </div>
        </div>
    </div>
</article>
