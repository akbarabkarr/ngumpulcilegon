/**
 * NGUMPULCILEGON — UMKM Discovery.
 *
 * - Peta direktori UMKM di halaman /umkm (tampilan peta).
 * - Peta mini lokasi pada halaman detail UMKM.
 * Memakai Leaflet + OpenStreetMap + marker cluster yang sama dengan peta utama.
 */
(function () {
    'use strict';

    function refreshIcons() {
        if (window.Ngumpul && typeof window.Ngumpul.refreshIcons === 'function') {
            window.Ngumpul.refreshIcons();
        } else if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    }

    function el(tag, className, text) {
        var node = document.createElement(tag);

        if (className) {
            node.className = className;
        }

        if (text !== undefined && text !== null) {
            node.textContent = String(text);
        }

        return node;
    }

    function safeIcon(name, fallback) {
        var value = String(name || '').toLowerCase();

        return /^[a-z0-9-]+$/.test(value) ? value : (fallback || 'store');
    }

    function initMiniMap() {
        var node = document.querySelector('[data-umkm-mini]');

        if (!node || !window.L || typeof window.L.map !== 'function') {
            return;
        }

        var lat = Number(node.getAttribute('data-lat'));
        var lng = Number(node.getAttribute('data-lng'));

        if (!isFinite(lat) || !isFinite(lng)) {
            return;
        }

        var iconName = safeIcon(node.getAttribute('data-icon'), 'store');
        var name = node.getAttribute('data-name') || 'UMKM';

        var map = window.L.map(node, {
            zoomControl: true,
            scrollWheelZoom: false,
            attributionControl: true
        }).setView([lat, lng], 16);

        window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap</a> contributors'
        }).addTo(map);

        var markerIcon = window.L.divIcon({
            className: 'place-marker-wrap',
            html: '<span class="place-marker-pin"><i data-lucide="' + iconName + '"></i></span>',
            iconSize: [40, 46],
            iconAnchor: [20, 43]
        });

        window.L.marker([lat, lng], { icon: markerIcon, title: name, alt: name })
            .addTo(map)
            .bindTooltip(name, { direction: 'top', offset: [0, -44], className: 'event-marker-tooltip', opacity: 1 });

        refreshIcons();

        window.setTimeout(function () {
            map.invalidateSize();
        }, 200);
    }

    function initUmkmMap() {
        var root = document.querySelector('[data-umkm-map-root]');
        var canvas = root ? root.querySelector('[data-umkm-map-canvas]') : null;

        if (!root || !canvas) {
            return;
        }

        var loadingEl = root.querySelector('[data-umkm-map-loading]');
        var emptyEl = root.querySelector('[data-umkm-map-empty]');
        var emptyText = root.querySelector('[data-umkm-map-empty-text]');
        var countEl = root.querySelector('[data-umkm-map-count]');
        var categorySelect = root.querySelector('[data-umkm-map-category]');

        if (!window.L || typeof window.L.map !== 'function') {
            if (loadingEl) {
                loadingEl.hidden = true;
            }

            if (emptyEl) {
                emptyEl.hidden = false;
            }

            if (emptyText) {
                emptyText.textContent = 'Library peta tidak dapat dimuat. Periksa koneksi internet lalu muat ulang halaman.';
            }

            return;
        }

        var config = {};

        try {
            var configEl = document.getElementById('umkm-map-config');
            config = configEl ? JSON.parse(configEl.textContent || '{}') : {};
        } catch (error) {
            config = {};
        }

        var umkmUrl = config.umkmUrl || '/api/umkm';
        var geojsonUrl = config.geojsonUrl || '/geojson/cilegon-kecamatan.geojson';
        var filters = config.filters || {};
        var allUmkm = [];
        var activeCategory = categorySelect ? categorySelect.value : (filters.category || '');
        var markers = null;
        var requestSeq = 0;

        var map = window.L.map(canvas, {
            zoomControl: true,
            minZoom: 9,
            maxZoom: 18,
            scrollWheelZoom: true
        }).setView([-6.0027, 106.0531], 12);

        window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap</a> contributors'
        }).addTo(map);

        if (Array.isArray(config.bounds) && config.bounds.length === 2) {
            try {
                map.fitBounds(window.L.latLngBounds(config.bounds), { padding: [16, 16] });
            } catch (error) {
                // Biarkan tampilan awal.
            }
        }

        if (typeof window.L.markerClusterGroup === 'function') {
            markers = window.L.markerClusterGroup({
                showCoverageOnHover: false,
                spiderfyOnMaxZoom: true,
                disableClusteringAtZoom: 17,
                maxClusterRadius: 46,
                iconCreateFunction: function (cluster) {
                    return window.L.divIcon({
                        html: '<span class="event-cluster-count">' + cluster.getChildCount() + '</span>',
                        className: 'event-cluster is-place is-sm',
                        iconSize: window.L.point(46, 46)
                    });
                }
            });
        } else {
            markers = window.L.layerGroup();
        }

        markers.addTo(map);

        function buildPopup(umkm) {
            var popup = el('div', 'place-popup umkm-popup');
            var category = umkm.category || {};
            var district = umkm.district || {};
            var village = umkm.village || {};

            popup.appendChild(el('span', 'place-popup-category', category.name || 'UMKM'));

            popup.appendChild(el('h3', 'place-popup-title', umkm.name || 'UMKM'));

            var locationParts = [];

            if (village.name) {
                locationParts.push('Kel. ' + village.name);
            }

            if (district.name) {
                locationParts.push('Kec. ' + district.name);
            }

            if (locationParts.length > 0) {
                popup.appendChild(el('p', 'place-popup-meta', locationParts.join(', ')));
            }

            if (umkm.address) {
                popup.appendChild(el('p', 'place-popup-desc', umkm.address));
            }

            if (umkm.excerpt) {
                popup.appendChild(el('p', 'place-popup-desc', umkm.excerpt));
            }

            var actions = el('div', 'place-popup-actions');
            var detailLink = el('a', 'btn btn-primary btn-sm', 'Lihat Detail');
            detailLink.href = umkm.detail_url || '#';
            actions.appendChild(detailLink);

            if (umkm.maps_url) {
                var navLink = el('a', 'btn btn-secondary btn-sm', 'Navigasi');
                navLink.href = umkm.maps_url;
                navLink.target = '_blank';
                navLink.rel = 'noopener noreferrer';
                actions.appendChild(navLink);
            }

            popup.appendChild(actions);

            return popup;
        }

        function render() {
            var list = activeCategory === ''
                ? allUmkm
                : allUmkm.filter(function (umkm) {
                    return umkm.category && umkm.category.slug === activeCategory;
                });

            markers.clearLayers();

            list.forEach(function (umkm) {
                var lat = Number(umkm.latitude);
                var lng = Number(umkm.longitude);

                if (!isFinite(lat) || !isFinite(lng)) {
                    return;
                }

                var iconName = safeIcon(umkm.category && umkm.category.icon, 'store');
                var markerIcon = window.L.divIcon({
                    className: 'place-marker-wrap',
                    html: '<span class="place-marker-pin"><i data-lucide="' + iconName + '"></i></span>',
                    iconSize: [40, 46],
                    iconAnchor: [20, 43]
                });

                var marker = window.L.marker([lat, lng], {
                    icon: markerIcon,
                    keyboard: true,
                    title: umkm.name || 'UMKM',
                    alt: umkm.name || 'UMKM',
                    riseOnHover: true
                });

                marker.bindPopup(buildPopup(umkm), {
                    maxWidth: 300,
                    minWidth: 240,
                    className: 'place-popup-shell',
                    autoPanPadding: [24, 24]
                });

                markers.addLayer(marker);
            });

            if (countEl) {
                countEl.textContent = list.length === 0
                    ? 'Tidak ada UMKM berlokasi yang cocok'
                    : list.length + ' UMKM ditampilkan di peta';
            }

            if (emptyEl) {
                emptyEl.hidden = list.length !== 0;
            }

            if (emptyText && list.length === 0) {
                emptyText.textContent = 'Tidak ada UMKM berlokasi untuk ditampilkan dengan filter ini.';
            }

            refreshIcons();
        }

        function load() {
            var sequence = ++requestSeq;
            var params = new URLSearchParams();

            if (filters.q) {
                params.set('q', filters.q);
            }

            if (filters.district) {
                params.set('district', filters.district);
            }

            if (filters.verification) {
                params.set('verification', filters.verification);
            }

            if (loadingEl) {
                loadingEl.hidden = false;
            }

            if (countEl) {
                countEl.textContent = 'Memuat UMKM...';
            }

            fetch(umkmUrl + (params.toString() !== '' ? '?' + params.toString() : ''), {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' }
            })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status);
                    }

                    return response.json();
                })
                .then(function (payload) {
                    if (sequence !== requestSeq) {
                        return;
                    }

                    allUmkm = payload && Array.isArray(payload.data) ? payload.data : [];

                    if (loadingEl) {
                        loadingEl.hidden = true;
                    }

                    render();
                })
                .catch(function () {
                    if (sequence !== requestSeq) {
                        return;
                    }

                    allUmkm = [];

                    if (loadingEl) {
                        loadingEl.hidden = true;
                    }

                    render();

                    if (emptyText) {
                        emptyText.textContent = 'UMKM tidak dapat dimuat. Periksa koneksi internet lalu muat ulang halaman.';
                    }
                });
        }

        if (categorySelect) {
            categorySelect.addEventListener('change', function () {
                activeCategory = categorySelect.value;
                render();
            });
        }

        window.addEventListener('resize', function () {
            map.invalidateSize();
        });

        load();
    }

    function boot() {
        initMiniMap();
        initUmkmMap();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
