<?php
/**
 * Bagian <head> bersama untuk layout aplikasi.
 *
 * Variabel opsional:
 * - $title
 * - $metaDescription
 */
$metaDescription = $metaDescription ?? 'NGUMPULCILEGON — pusat informasi dan partisipasi kegiatan di Kota Cilegon, Banten. Ada Apa di Cilegon Hari Ini? Yuk Ngumpul!';
?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="theme-color" content="#FF6B00">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<meta name="asset-base" content="<?= e(asset('')) ?>">
<meta name="description" content="<?= e($metaDescription) ?>">
<title><?= e($title ?? config('app.name')) ?></title>

<link rel="icon" type="image/png" href="<?= e(asset('icons/favicon.png')) ?>">
<link rel="apple-touch-icon" href="<?= e(asset('icons/favicon.png')) ?>">

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<script src="https://cdn.tailwindcss.com"></script>
<script>
    tailwind.config = {
        theme: {
            extend: {
                colors: {
                    primary: {
                        DEFAULT: '#FF6B00',
                        hover: '#E85F00',
                        active: '#CC5300'
                    },
                    surface: '#FAFAF8',
                    ink: '#171717',
                    muted: '#89949E',
                    line: '#F1F2F3',
                    highlight: '#FFF0E5',
                    success: '#15803D',
                    danger: '#DC2626',
                    warning: '#B45309'
                },
                fontFamily: {
                    sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif']
                },
                borderRadius: {
                    card: '16px'
                },
                boxShadow: {
                    soft: '0 20px 50px -30px rgba(23, 23, 23, 0.35)',
                    primary: '0 10px 24px -18px rgba(23, 23, 23, 0.3)'
                }
            }
        }
    };
</script>
<?php if (!empty($useLeaflet)): ?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css">
<?php endif; ?>
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/places.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/search.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/umkm.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/produk.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/umkm-registration.css')) ?>">
<?php if (!empty($useAdminCss)): ?>
<link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
<?php endif; ?>

<script defer src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
<?php if (!empty($useLeaflet)): ?>
<script defer src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script defer src="https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js"></script>
<?php endif; ?>
<script defer src="<?= e(asset('js/app.js')) ?>"></script>
<?php if (!empty($includeCilegonLiveScript)): ?>
<script defer src="<?= e(asset('js/cilegon-live.js')) ?>"></script>
<?php endif; ?>
<?php if (!empty($includeMapScript)): ?>
<script defer src="<?= e(asset('js/map.js')) ?>"></script>
<?php endif; ?>
<?php if (!empty($includeSearchScript)): ?>
<script defer src="<?= e(asset('js/search.js')) ?>"></script>
<?php endif; ?>
<?php if (!empty($includeUmkmScript)): ?>
<script defer src="<?= e(asset('js/umkm.js')) ?>"></script>
<?php endif; ?>
<?php if (!empty($includeProdukScript)): ?>
<script defer src="<?= e(asset('js/produk.js')) ?>"></script>
<?php endif; ?>
<?php if (!empty($includeUmkmRegistrationScript)): ?>
<script defer src="<?= e(asset('js/umkm-registration.js')) ?>"></script>
<?php endif; ?>
<?php if (!empty($includeUmkmMapScript)): ?>
<script defer src="<?= e(asset('js/umkm-map.js')) ?>"></script>
<?php endif; ?>
<?php if (!empty($includePlacesScript)): ?>
<script defer src="<?= e(asset('js/places-map.js')) ?>"></script>
<?php endif; ?>
<?php if (!empty($includeEventFormScript)): ?>
<script defer src="<?= e(asset('js/event-form.js')) ?>"></script>
<?php endif; ?>
<?php if (!empty($includeQrScript)): ?>
<script defer src="<?= e(asset('js/vendor/qrcode.min.js')) ?>"></script>
<script defer src="<?= e(asset('js/registration.js')) ?>"></script>
<?php endif; ?>
<?php if (!empty($includeCheckinScript)): ?>
<script defer src="<?= e(asset('js/vendor/jsQR.js')) ?>"></script>
<script defer src="<?= e(asset('js/checkin.js')) ?>"></script>
<?php endif; ?>
