<?php
/**
 * Halaman Event Tersimpan pengguna.
 *
 * Variabel: $savedEvents
 */
$savedEvents = is_array($savedEvents ?? null) ? $savedEvents : [];
?>
<div class="page-shell explore-shell">
    <div class="page-heading">
        <div class="page-heading-copy">
            <h1>Event Tersimpan</h1>
        </div>

        <div class="page-heading-actions">
            <?= render_component('button', [
                'label' => 'Jelajahi Event',
                'href' => url('/jelajahi'),
                'variant' => 'secondary',
                'icon' => 'compass',
            ]) ?>
        </div>
    </div>

    <?php if ($savedEvents === []): ?>
        <section class="surface-panel">
            <?= render_component('empty-state', [
                'variant' => 'empty',
                'eyebrow' => 'Belum ada simpanan',
                'title' => 'Belum ada event tersimpan',
                'secondaryHref' => url('/peta'),
                'secondaryLabel' => 'Buka Peta',
                'secondaryIcon' => 'map',
            ]) ?>
        </section>
    <?php else: ?>
        <div class="explore-results-head">
            <div>
                <h2 class="explore-results-title">Daftar Event Tersimpan</h2>
                <p class="explore-results-count"><?= count($savedEvents) ?> event mendatang tersimpan.</p>
            </div>
            <span class="badge badge-primary">
                <i data-lucide="bookmark" aria-hidden="true"></i>
                Tersimpan
            </span>
        </div>

        <div class="event-grid">
            <?php foreach ($savedEvents as $event): ?>
                <?= render_component('event-card', [
                    'event' => $event,
                    'saved' => true,
                    'removeOnUnsave' => true,
                ]) ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
