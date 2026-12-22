<?php
/**
 * Layout dasar untuk halaman publik / tamu (Welcome Screen, halaman admin placeholder).
 *
 * Variabel: $title, $content
 */
$metaDescription = $metaDescription ?? 'NGUMPULCILEGON — pusat informasi dan partisipasi kegiatan di Kota Cilegon, Banten. Ada Apa di Cilegon Hari Ini? Yuk Ngumpul!';
require __DIR__ . '/_head.php';
?>
<body class="min-h-full bg-surface font-sans text-ink antialiased selection:bg-highlight selection:text-ink">
    <a class="skip-link" href="#konten">Lewati ke konten utama</a>

    <?= $content ?>

    <?= render_component('toast-region') ?>
</body>
</html>
