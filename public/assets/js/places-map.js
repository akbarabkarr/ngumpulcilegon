/**
 * NGUMPULCILEGON — Cilegon Places.
 *
 * - Peta direktori tempat di halaman /tempat (tampilan peta).
 * - Peta mini lokasi pada halaman detail tempat.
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

    function makeIcon(name) {
        var icon = document.createElement('i');
        icon.setAttribute('data-lucide', name || 'map-pin');
        icon.setAttribute('aria-hidden', 'true');

        return icon;
    }

    function safeIcon(name, fallback) {
        var value = String(name || '').toLowerCase();

        return /^[a-z0-9-]+$/.test(value) ? value : (fallback || 'map-pin');
    }

    function initMiniMap() {
        var node = document.querySelector('[data-place-mini]');

        if (!node || !window.L || typeof window.L.map !== 'function') {
            return;
        }

        var lat = Number(node.getAttribute('data-lat'));
        var lng = Number(node.getAttribute('data-lng'));

        if (!isFinite(lat) || !isFinite(lng)) {
            return;
        }

        var iconName = safeIcon(node.getAttribute('data-icon'), 'map-pin');
        var name = node.getAttribute('data-name') || 'Tempat';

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

    function initPlacesMap() {
        var root = document.querySelector('[data-places-map-root]');
        var canvas = root ? root.querySelector('[data-places-map-canvas]') : null;

        if (!root || !canvas) {
            return;
        }

        var loadingEl = root.querySelector('[data-places-map-loading]');
        var emptyEl = root.querySelector('[data-places-map-empty]');
        var emptyText = root.querySelector('[data-places-map-empty-text]');
        var countEl = root.querySelector('[data-places-map-count]');
        var categorySelect = root.querySelector('[data-places-map-category]');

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
            var configEl = document.getElementById('places-map-config');
            config = configEl ? JSON.parse(configEl.textContent || '{}') : {};
        } catch (error) {
            config = {};
        }

        var placesUrl = config.placesUrl || '/api/places';
        var geojsonUrl = config.geojsonUrl || '/geojson/cilegon-kecamatan.geojson';
        var filters = config.filters || {};
        var allPlaces = [];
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
                        className: 'event-cluster is-sm',
                        iconSize: window.L.point(46, 46)
                    });
                }
            });
        } else {
            markers = window.L.layerGroup();
        }

        markers.addTo(map);

        function buildPopup(place) {
            var popup = el('div', 'place-popup');
            var category = place.category || {};
            var district = place.district || {};
            var village = place.village || {};

            popup.appendChild(el('span', 'place-popup-category', category.name || 'Tempat'));

            var title = el('h3', 'place-popup-title', place.name || 'Tempat');
            popup.appendChild(title);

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

            if (place.excerpt) {
                popup.appendChild(el('p', 'place-popup-desc', place.excerpt));
            }

            if (Array.isArray(place.facilities) && place.facilities.length > 0) {
                var facilities = el('div', 'place-popup-facilities');

                place.facilities.slice(0, 4).forEach(function (facility) {
                    facilities.appendChild(el('span', 'place-chip', facility));
                });

                popup.appendChild(facilities);
            }

            if (Array.isArray(place.event_preview) && place.event_preview.length > 0) {
                var eventsWrap = el('div', 'place-popup-events');
                eventsWrap.appendChild(el('p', 'place-popup-events-label', 'Event mendatang di tempat ini'));

                var list = el('ul', 'place-popup-event-list');

                place.event_preview.forEach(function (eventItem) {
                    var item = el('li');
                    var link = el('a', null, eventItem.title || 'Event');
                    link.href = eventItem.detail_url || '#';
                    item.appendChild(link);

                    if (eventItem.date_label) {
                        item.appendChild(document.createTextNode(' · ' + eventItem.date_label));
                    }

                    list.appendChild(item);
                });

                eventsWrap.appendChild(list);
                popup.appendChild(eventsWrap);
            }

            var actions = el('div', 'place-popup-actions');
            var detailLink = el('a', 'btn btn-primary btn-sm', 'Lihat Detail');
            detailLink.href = place.detail_url || '#';
            actions.appendChild(detailLink);

            if (place.maps_url) {
                var navLink = el('a', 'btn btn-secondary btn-sm', 'Navigasi');
                navLink.href = place.maps_url;
                navLink.target = '_blank';
                navLink.rel = 'noopener noreferrer';
                actions.appendChild(navLink);
            }

            popup.appendChild(actions);

            return popup;
        }

        function render() {
            var list = activeCategory === ''
                ? allPlaces
                : allPlaces.filter(function (place) {
                    return place.category && place.category.slug === activeCategory;
                });

            markers.clearLayers();

            list.forEach(function (place) {
                var lat = Number(place.latitude);
                var lng = Number(place.longitude);

                if (!isFinite(lat) || !isFinite(lng)) {
                    return;
                }

                var iconName = safeIcon(place.category && place.category.icon, 'map-pin');
                var markerIcon = window.L.divIcon({
                    className: 'place-marker-wrap',
                    html: '<span class="place-marker-pin"><i data-lucide="' + iconName + '"></i></span>',
                    iconSize: [40, 46],
                    iconAnchor: [20, 43]
                });

                var marker = window.L.marker([lat, lng], {
                    icon: markerIcon,
                    keyboard: true,
                    title: place.name || 'Tempat',
                    alt: place.name || 'Tempat',
                    riseOnHover: true
                });

                marker.bindPopup(buildPopup(place), {
                    maxWidth: 300,
                    minWidth: 240,
                    className: 'place-popup-shell',
                    autoPanPadding: [24, 24]
                });

                markers.addLayer(marker);
            });

            if (countEl) {
                countEl.textContent = list.length === 0
                    ? 'Tidak ada tempat yang cocok'
                    : list.length + ' tempat ditampilkan di peta';
            }

            if (emptyEl) {
                emptyEl.hidden = list.length !== 0;
            }

            if (emptyText && list.length === 0) {
                emptyText.textContent = 'Tidak ada tempat untuk ditampilkan dengan filter ini.';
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

            if (loadingEl) {
                loadingEl.hidden = false;
            }

            if (countEl) {
                countEl.textContent = 'Memuat tempat...';
            }

            fetch(placesUrl + (params.toString() !== '' ? '?' + params.toString() : ''), {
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

                    allPlaces = payload && Array.isArray(payload.data) ? payload.data : [];

                    if (loadingEl) {
                        loadingEl.hidden = true;
                    }

                    render();
                })
                .catch(function () {
                    if (sequence !== requestSeq) {
                        return;
                    }

                    allPlaces = [];

                    if (loadingEl) {
                        loadingEl.hidden = true;
                    }

                    render();

                    if (emptyText) {
                        emptyText.textContent = 'Tempat tidak dapat dimuat. Periksa koneksi internet lalu muat ulang halaman.';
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
        initPlacesMap();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
