<?php
/**
 * Modal bagikan event: salin link di atas, opsi media sosial di bawah.
 *
 * Properti:
 * - $eventTitle (string) judul event
 * - $eventUrl (string) tautan halaman detail event
 */
$eventTitle = trim((string) ($eventTitle ?? 'Event'));
$eventTitle = $eventTitle !== '' ? $eventTitle : 'Event';
$eventUrl = trim((string) ($eventUrl ?? ''));

if ($eventUrl === '') {
    return;
}

$encodedUrl = rawurlencode($eventUrl);
$encodedTitle = rawurlencode($eventTitle);
$shareText = rawurlencode($eventTitle . ' — ' . $eventUrl);

$shareOptions = [
    [
        'label' => 'WhatsApp',
        'class' => 'is-whatsapp',
        'icon' => 'message-circle',
        'glyph' => '',
        'href' => 'https://wa.me/?text=' . $shareText,
    ],
    [
        'label' => 'Facebook',
        'class' => 'is-facebook',
        'icon' => '',
        'glyph' => 'f',
        'href' => 'https://www.facebook.com/sharer/sharer.php?u=' . $encodedUrl,
    ],
    [
        'label' => 'X',
        'class' => 'is-x',
        'icon' => '',
        'glyph' => 'X',
        'href' => 'https://twitter.com/intent/tweet?text=' . $encodedTitle . '&url=' . $encodedUrl,
    ],
    [
        'label' => 'Telegram',
        'class' => 'is-telegram',
        'icon' => 'send',
        'glyph' => '',
        'href' => 'https://t.me/share/url?url=' . $encodedUrl . '&text=' . $encodedTitle,
    ],
    [
        'label' => 'LinkedIn',
        'class' => 'is-linkedin',
        'icon' => '',
        'glyph' => 'in',
        'href' => 'https://www.linkedin.com/sharing/share-offsite/?url=' . $encodedUrl,
    ],
    [
        'label' => 'Email',
        'class' => 'is-email',
        'icon' => 'mail',
        'glyph' => '',
        'href' => 'mailto:?subject=' . rawurlencode('Event: ' . $eventTitle) . '&body=' . rawurlencode($eventTitle . "\n" . $eventUrl),
    ],
];
?>
<dialog id="share-event-modal"
        class="modal modal-share-event"
        aria-labelledby="share-event-title"
        aria-describedby="share-event-desc">
    <div class="modal-card share-event-card">
        <div class="modal-head share-event-head">
            <div class="share-event-heading">
                <span class="share-event-heading-icon" aria-hidden="true">
                    <i data-lucide="share-2"></i>
                </span>
                <div>
                    <h2 id="share-event-title" class="modal-title">Bagikan Event</h2>
                    <p id="share-event-desc" class="modal-description">
                        Ajak teman-teman ikut meramaikan <?= e($eventTitle) ?>.
                    </p>
                </div>
            </div>

            <button type="button" class="modal-close-btn" data-modal-close aria-label="Tutup dialog">
                <i data-lucide="x" aria-hidden="true"></i>
            </button>
        </div>

        <div class="share-event-copy">
            <label for="share-event-url" class="share-event-label">Salin Link Event</label>
            <div class="share-event-copy-row">
                <input id="share-event-url"
                       type="text"
                       class="form-control share-event-url"
                       value="<?= e($eventUrl) ?>"
                       readonly
                       aria-label="Link event">
                <button type="button"
                        class="btn btn-primary btn-md share-event-copy-btn"
                        data-copy-value="<?= e($eventUrl) ?>"
                        data-copy-label="Link event">
                    <i data-lucide="copy" aria-hidden="true"></i>
                    <span class="btn-label">Salin</span>
                </button>
            </div>
        </div>

        <div class="share-event-social">
            <p class="share-event-label">Bagikan ke Media Sosial</p>
            <div class="share-event-grid">
                <?php foreach ($shareOptions as $option): ?>
                    <a href="<?= e((string) $option['href']) ?>"
                       class="share-event-option <?= e((string) $option['class']) ?>"
                       target="_blank"
                       rel="noopener noreferrer">
                        <span class="share-event-option-icon" aria-hidden="true">
                            <?php if ((string) $option['icon'] !== ''): ?>
                                <i data-lucide="<?= e((string) $option['icon']) ?>"></i>
                            <?php else: ?>
                                <span class="share-event-option-glyph"><?= e((string) $option['glyph']) ?></span>
                            <?php endif; ?>
                        </span>
                        <span class="share-event-option-label"><?= e((string) $option['label']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</dialog>
