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
$statusBadge = is_array($event['status_badge'] ?? null) ? $event['status_badge'] : [];
$categoryIcon = (string) ($category['icon'] ?? 'shapes');
$posterUrl = $event['poster_url'] ?? null;
$detailUrl = (string) ($event['detail_url'] ?? '#');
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
    </div>

    <div class="event-card-body">
        <div class="event-card-badges">
            <span class="badge badge-primary">
                <i data-lucide="<?= e($categoryIcon) ?>" aria-hidden="true"></i>
                <?= e((string) ($category['name'] ?? 'Event')) ?>
            </span>
            <?= render_component('badge', [
                'label' => (string) ($statusBadge['label'] ?? 'Event'),
                'variant' => (string) ($statusBadge['variant'] ?? 'neutral'),
                'icon' => $statusBadge['icon'] ?? null,
            ]) ?>
        </div>

        <h3 class="event-card-title">
            <a href="<?= e($detailUrl) ?>"><?= e((string) ($event['title'] ?? 'Event')) ?></a>
        </h3>

        <div class="event-card-meta">
            <span>
                <i data-lucide="calendar-days" aria-hidden="true"></i>
                <span><?= e((string) ($event['date_label'] ?? '-')) ?></span>
            </span>
            <span>
                <i data-lucide="map-pin" aria-hidden="true"></i>
                <span>
                    <?= e((string) ($event['location_name'] ?? '-')) ?><?php if (!empty($village['name'])): ?>, Kel. <?= e((string) $village['name']) ?><?php endif; ?><?php if (!empty($district['name'])): ?>, Kec. <?= e((string) $district['name']) ?><?php endif; ?>
                </span>
            </span>
        </div>

        <div class="event-card-footer">
            <div class="event-card-facts">
                <span class="event-fact">
                    <i data-lucide="wallet" aria-hidden="true"></i>
                    <?= e((string) ($event['price_label'] ?? 'Gratis')) ?>
                </span>
                <span class="event-fact">
                    <i data-lucide="users" aria-hidden="true"></i>
                    <?= e((string) ($event['quota_summary'] ?? '0 peserta')) ?>
                </span>
            </div>

            <div class="event-card-actions">
                <?= render_component('save-button', [
                    'slug' => (string) ($event['slug'] ?? ''),
                    'saved' => $saved,
                    'buttonClass' => 'btn btn-secondary btn-sm event-card-map-link',
                    'removeOnUnsave' => $removeOnUnsave,
                ]) ?>
            </div>
        </div>
    </div>
</article>
