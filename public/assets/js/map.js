/**
 * NGUMPULCILEGON — Peta Kegiatan Kota Cilegon.
 *
 * Fitur:
 * - Leaflet + OpenStreetMap, batas delapan kecamatan dari GeoJSON lokal.
 * - Marker event dari database via /api/events (event approved mendatang).
 * - Marker clustering, pencarian, filter kategori, filter kecamatan.
 * - Kartu pratinjau event (desktop) / bottom sheet (mobile).
 * - Lokasi pengguna: koordinat GPS hanya dipakai di browser, tidak dikirim
 *   ke server dan tidak pernah ditampilkan kepada pengguna lain.
 */
(function () {
    'use strict';

    var root = document.querySelector('[data-map-page]');

    if (!root) {
        return;
    }

    function start() {
        var mapEl = root.querySelector('[data-map-canvas]');
        var loadingEl = root.querySelector('[data-map-loading]');
        var form = root.querySelector('[data-map-filters]');
        var searchField = root.querySelector('[data-map-search-field]');
        var searchToggle = root.querySelector('[data-map-search-toggle]');
        var searchInput = root.querySelector('[data-map-search]');
        var clearBtn = root.querySelector('[data-map-search-clear]');
        var categorySelect = root.querySelector('[data-map-category]');
        var districtSelect = root.querySelector('[data-map-district]');
        var villageSelect = root.querySelector('[data-map-village]');
        var villageField = root.querySelector('.map-village-field');
        var countEl = root.querySelector('[data-map-count]');
        var resetBtn = root.querySelector('[data-map-reset]');
        var zoomInBtn = root.querySelector('[data-map-zoom-in]');
        var zoomOutBtn = root.querySelector('[data-map-zoom-out]');
        var resetViewBtn = root.querySelector('[data-map-reset-view]');
        var locateBtn = root.querySelector('[data-map-locate]');
        var sheet = root.querySelector('[data-event-preview]');
        var sheetContent = root.querySelector('[data-event-preview-content]');
        var sheetClose = root.querySelector('[data-event-preview-close]');
        var emptyPanel = root.querySelector('[data-map-empty]');
        var emptyEyebrow = root.querySelector('[data-map-empty-eyebrow]');
        var emptyTitle = root.querySelector('[data-map-empty-title]');
        var emptyDesc = root.querySelector('[data-map-empty-desc]');
        var emptyAction = root.querySelector('[data-map-empty-action]');
        var emptyLink = root.querySelector('[data-map-empty-link]');

        if (!mapEl || !sheet || !emptyPanel) {
            return;
        }

        var config = {};

        try {
            var configEl = document.getElementById('map-config');
            config = configEl ? JSON.parse(configEl.textContent || '{}') : {};
        } catch (error) {
            config = {};
        }

        var eventsUrl = config.eventsUrl || '/api/events';
        var geojsonUrl = config.geojsonUrl || '/geojson/cilegon-kecamatan.geojson';
        var villageGeojsonUrl = config.villageGeojsonUrl || '/geojson/cilegon-kelurahan.geojson';
        var homeUrl = config.homeUrl || '/';
        var createEventUrl = config.createEventUrl || '/event/buat';
        var placesUrl = config.placesUrl || '/api/places';
        var umkmUrl = config.umkmUrl || '/api/umkm';
        var placeCategoryOptions = Array.isArray(config.placeCategories)
            ? config.placeCategories.map(function (item) {
                return { value: String(item.slug || ''), label: String(item.name || '') };
            })
            : [];
        var umkmCategoryOptions = Array.isArray(config.umkmCategories)
            ? config.umkmCategories.map(function (item) {
                return { value: String(item.slug || ''), label: String(item.name || '') };
            })
            : [];
        var eventCategoryOptions = [];
        var initialMode = String(config.initialMode || 'event');
        var mapMode = initialMode === 'tempat' || initialMode === 'umkm' ? initialMode : 'event';
        var modeButtons = root.querySelectorAll('[data-map-mode]');
        var directoryLink = root.querySelector('[data-map-directory-link]');
        var defaultBadgeVariants = ['primary', 'neutral', 'success', 'warning', 'danger', 'info'];

        var map = null;
        var cityBounds = null;
        var districtLayers = {};
        var districtLabels = [];
        var currentDistrict = districtSelect ? districtSelect.value : '';
        var villageLayers = {};
        var villageLabels = [];
        var villageLayerGroup = null;
        var villageDataReady = false;
        var currentVillage = villageSelect ? villageSelect.value : '';
        var villageOptions = [];
        var VILLAGE_BORDER_ZOOM = 13;
        var VILLAGE_LABEL_ZOOM = 14;
        var DISTRICT_LABEL_MAX_ZOOM = 14;
        var filtersTimer = null;

        var markersLayer = null;
        var placesLayer = null;
        var placeMarkerById = {};
        var placesById = {};
        var placesRequestSeq = 0;
        var placesController = null;
        var umkmLayer = null;
        var umkmById = {};
        var umkmMarkerById = {};
        var umkmRequestSeq = 0;
        var umkmController = null;
        var markerById = {};
        var eventsById = {};
        var eventsRequestSeq = 0;
        var eventsController = null;
        var activeMarker = null;
        var activeEventId = null;
        var clearSheetTimer = null;
        var geoFailed = false;

        var userLocationMarker = null;
        var userLocationAccuracy = null;

        document.addEventListener('ngumpul:save-changed', function (event) {
            var detail = event.detail || {};
            var action = typeof detail.action === 'string' ? detail.action : '';

            if (action === '') {
                return;
            }

            Object.keys(eventsById).forEach(function (id) {
                var item = eventsById[id];

                if (item && item.save_url === action) {
                    item.is_saved = !!detail.saved;
                }
            });
        });

        /* -----------------------------------------------------------------
         * Helper DOM & ikon
         * --------------------------------------------------------------- */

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

        function clearNode(node) {
            if (!node) {
                return;
            }

            while (node.firstChild) {
                node.removeChild(node.firstChild);
            }
        }

        function makeIcon(iconName) {
            var icon = document.createElement('i');
            icon.setAttribute('data-lucide', iconName);
            icon.setAttribute('aria-hidden', 'true');

            return icon;
        }

        function safeIcon(iconName, fallback) {
            var name = String(iconName || '').toLowerCase();

            if (/^[a-z0-9-]+$/.test(name)) {
                return name;
            }

            return fallback || 'map-pin';
        }

        function refreshIcons() {
            if (window.Ngumpul && typeof window.Ngumpul.refreshIcons === 'function') {
                window.Ngumpul.refreshIcons();
            } else if (window.lucide && typeof window.lucide.createIcons === 'function') {
                window.lucide.createIcons();
            }
        }

        function toast(type, message) {
            if (window.Ngumpul && typeof window.Ngumpul.toast === 'function') {
                window.Ngumpul.toast({ type: type, message: message });
            }
        }

        function hasActiveFilters(filters) {
            return filters.q !== '' || filters.category !== '' || filters.district !== '' || filters.village !== '';
        }

        function readFilters() {
            return {
                q: searchInput ? searchInput.value.trim() : '',
                category: categorySelect ? categorySelect.value : '',
                district: districtSelect ? districtSelect.value : '',
                village: villageSelect ? villageSelect.value : ''
            };
        }

        function toggleSearchClear() {
            if (!searchInput || !clearBtn) {
                return;
            }

            clearBtn.hidden = searchInput.value.trim() === '';
        }

        function setSearchExpanded(expanded) {
            if (!searchField || !searchToggle) {
                return;
            }

            searchField.classList.toggle('is-collapsed', !expanded);
            searchToggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            searchToggle.setAttribute('aria-label', expanded ? 'Tutup pencarian event' : 'Buka pencarian event');
        }

        /* -----------------------------------------------------------------
         * Panel kosong / error
         * --------------------------------------------------------------- */

        function replaceEmptyIcon(container, selector, iconName) {
            var oldIcon = container.querySelector(selector) || container.querySelector('svg, i[data-lucide]');

            if (!oldIcon) {
                return;
            }

            var icon = document.createElement('i');
            icon.setAttribute('data-lucide', iconName);
            icon.setAttribute('aria-hidden', 'true');

            if (selector === '[data-map-empty-action-icon]') {
                icon.setAttribute('data-map-empty-action-icon', '');
            } else {
                icon.setAttribute('data-map-empty-link-icon', '');
            }

            oldIcon.parentNode.replaceChild(icon, oldIcon);
        }

        function setEmptyAction(iconName, label, handler) {
            if (!emptyAction) {
                return;
            }

            replaceEmptyIcon(emptyAction, '[data-map-empty-action-icon]', iconName);

            var labelEl = emptyAction.querySelector('[data-map-empty-action-label]');

            if (labelEl) {
                labelEl.textContent = label;
            }

            emptyAction.hidden = false;
            emptyAction.disabled = false;
            emptyAction.classList.remove('is-loading');
            emptyAction.removeAttribute('aria-busy');
            emptyAction.onclick = function () {
                if (typeof handler === 'function') {
                    handler();
                }
            };
        }

        function setEmptyLink(iconName, label, href) {
            if (!emptyLink) {
                return;
            }

            replaceEmptyIcon(emptyLink, '[data-map-empty-link-icon]', iconName);

            var labelEl = emptyLink.querySelector('[data-map-empty-link-label]');

            if (labelEl) {
                labelEl.textContent = label;
            }

            emptyLink.href = href;
            emptyLink.hidden = false;
        }

        function hideEmpty() {
            emptyPanel.hidden = true;
        }

        function showEmpty(options) {
            var settings = options || {};

            closePreview(false);

            if (emptyEyebrow) {
                emptyEyebrow.textContent = settings.eyebrow || '';
                emptyEyebrow.hidden = !settings.eyebrow;
            }

            if (emptyTitle) {
                emptyTitle.textContent = settings.title || '';
                emptyTitle.hidden = !settings.title;
            }

            if (emptyDesc) {
                emptyDesc.textContent = settings.description || '';
                emptyDesc.hidden = !settings.description;
            }

            if (emptyAction) {
                emptyAction.hidden = true;
                emptyAction.onclick = null;
            }

            if (emptyLink) {
                emptyLink.hidden = true;
            }

            if (settings.action) {
                setEmptyAction(settings.action.icon, settings.action.label, settings.action.onClick);
            }

            if (settings.link) {
                setEmptyLink(settings.link.icon, settings.link.label, settings.link.href);
            }

            emptyPanel.hidden = false;
            refreshIcons();
        }

        function showFatalState(title, description) {
            if (loadingEl) {
                loadingEl.hidden = true;
            }

            showEmpty({
                eyebrow: 'Peta tidak tersedia',
                title: title,
                description: description,
                action: {
                    icon: 'refresh-cw',
                    label: 'Muat Ulang',
                    onClick: function () {
                        window.location.reload();
                    }
                }
            });
        }

        /* -----------------------------------------------------------------
         * Pemeriksaan library peta
         * --------------------------------------------------------------- */

        if (!window.L || typeof window.L.map !== 'function' || typeof window.L.markerClusterGroup !== 'function') {
            geoFailed = true;
            showFatalState(
                'Peta gagal dimuat',
                'Library peta tidak dapat dimuat. Periksa koneksi internet Anda, lalu muat ulang halaman.'
            );

            return;
        }

        /* -----------------------------------------------------------------
         * Inisialisasi peta, tile OpenStreetMap, pane
         * --------------------------------------------------------------- */

        map = window.L.map(mapEl, {
            zoomControl: false,
            attributionControl: true,
            minZoom: 9,
            maxZoom: 18,
            zoomSnap: 0.5,
            wheelPxPerZoomLevel: 120
        });

        window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap</a> contributors'
        }).addTo(map);

        map.createPane('districtLabels');
        map.getPane('districtLabels').style.zIndex = '450';
        map.getPane('districtLabels').style.pointerEvents = 'none';

        map.createPane('villageLabels');
        map.getPane('villageLabels').style.zIndex = '440';
        map.getPane('villageLabels').style.pointerEvents = 'none';

        map.createPane('userLocationPane');
        map.getPane('userLocationPane').style.zIndex = '680';

        if (Array.isArray(config.bounds) && config.bounds.length === 2) {
            try {
                cityBounds = window.L.latLngBounds(config.bounds);
            } catch (error) {
                cityBounds = null;
            }
        }

        markersLayer = window.L.markerClusterGroup({
            showCoverageOnHover: false,
            zoomToBoundsOnClick: true,
            spiderfyOnMaxZoom: true,
            removeOutsideVisibleBounds: true,
            maxClusterRadius: 46,
            disableClusteringAtZoom: 17,
            keyboard: true,
            iconCreateFunction: function (cluster) {
                var count = cluster.getChildCount();
                var sizeClass = count >= 100 ? 'is-lg' : (count >= 10 ? 'is-md' : 'is-sm');
                var size = sizeClass === 'is-lg' ? 58 : (sizeClass === 'is-md' ? 52 : 46);

                return window.L.divIcon({
                    html: '<span class="event-cluster-count">' + count + '</span>',
                    className: 'event-cluster ' + sizeClass,
                    iconSize: window.L.point(size, size)
                });
            }
        });

        map.addLayer(markersLayer);

        placesLayer = window.L.markerClusterGroup({
            showCoverageOnHover: false,
            zoomToBoundsOnClick: true,
            spiderfyOnMaxZoom: true,
            removeOutsideVisibleBounds: true,
            maxClusterRadius: 46,
            disableClusteringAtZoom: 17,
            keyboard: true,
            iconCreateFunction: function (cluster) {
                var count = cluster.getChildCount();
                var sizeClass = count >= 100 ? 'is-lg' : (count >= 10 ? 'is-md' : 'is-sm');
                var size = sizeClass === 'is-lg' ? 58 : (sizeClass === 'is-md' ? 52 : 46);

                return window.L.divIcon({
                    html: '<span class="event-cluster-count">' + count + '</span>',
                    className: 'event-cluster is-place ' + sizeClass,
                    iconSize: window.L.point(size, size)
                });
            }
        });

        umkmLayer = window.L.markerClusterGroup({
            showCoverageOnHover: false,
            zoomToBoundsOnClick: true,
            spiderfyOnMaxZoom: true,
            removeOutsideVisibleBounds: true,
            maxClusterRadius: 46,
            disableClusteringAtZoom: 17,
            keyboard: true,
            iconCreateFunction: function (cluster) {
                var count = cluster.getChildCount();
                var sizeClass = count >= 100 ? 'is-lg' : (count >= 10 ? 'is-md' : 'is-sm');
                var size = sizeClass === 'is-lg' ? 58 : (sizeClass === 'is-md' ? 52 : 46);

                return window.L.divIcon({
                    html: '<span class="event-cluster-count">' + count + '</span>',
                    className: 'event-cluster is-umkm ' + sizeClass,
                    iconSize: window.L.point(size, size)
                });
            }
        });

        if (categorySelect) {
            Array.prototype.forEach.call(categorySelect.options, function (option) {
                if (option.value === '') {
                    return;
                }

                eventCategoryOptions.push({
                    value: option.value,
                    label: String(option.textContent || '').trim()
                });
            });
        }

        map.on('click', function () {
            if (sheet.classList.contains('is-open')) {
                closePreview(false);
            }
        });

        function getPadding(extraBottom) {
            if (window.innerWidth < 768) {
                return {
                    paddingTopLeft: window.L.point(14, 150),
                    paddingBottomRight: window.L.point(14, extraBottom || 24)
                };
            }

            return {
                paddingTopLeft: window.L.point(24, 116),
                paddingBottomRight: window.L.point(24, extraBottom || 28)
            };
        }

        function fitAll(animate) {
            if (!cityBounds) {
                return;
            }

            var padding = getPadding(0);

            map.fitBounds(cityBounds, {
                paddingTopLeft: padding.paddingTopLeft,
                paddingBottomRight: padding.paddingBottomRight,
                maxZoom: 13,
                animate: !!animate,
                duration: 0.45
            });
        }

        function fitDistrict(slug, animate) {
            var layer = districtLayers[slug];

            if (!layer) {
                return;
            }

            var padding = getPadding(0);

            map.fitBounds(layer.getBounds(), {
                paddingTopLeft: padding.paddingTopLeft,
                paddingBottomRight: padding.paddingBottomRight,
                maxZoom: 14,
                animate: !!animate,
                duration: 0.45
            });
        }

        function fitVillage(slug, animate) {
            var info = villageLayers[slug];

            if (!info || !info.layer) {
                return;
            }

            var padding = getPadding(0);

            map.fitBounds(info.layer.getBounds(), {
                paddingTopLeft: padding.paddingTopLeft,
                paddingBottomRight: padding.paddingBottomRight,
                maxZoom: 15,
                animate: !!animate,
                duration: 0.45
            });
        }

        /* -----------------------------------------------------------------
         * Batas kecamatan (GeoJSON lokal)
         * --------------------------------------------------------------- */

        function polygonInfo(ring) {
            if (!Array.isArray(ring) || ring.length < 3) {
                return null;
            }

            var points = ring.slice();

            if (
                points.length > 1
                && points[0][0] === points[points.length - 1][0]
                && points[0][1] === points[points.length - 1][1]
            ) {
                points.pop();
            }

            if (points.length < 3) {
                return null;
            }

            var twiceArea = 0;
            var centroidX = 0;
            var centroidY = 0;

            for (var i = 0, j = points.length - 1; i < points.length; j = i++) {
                var x1 = Number(points[j][0]);
                var y1 = Number(points[j][1]);
                var x2 = Number(points[i][0]);
                var y2 = Number(points[i][1]);
                var cross = x1 * y2 - x2 * y1;

                twiceArea += cross;
                centroidX += (x1 + x2) * cross;
                centroidY += (y1 + y2) * cross;
            }

            var area = Math.abs(twiceArea) / 2;

            if (area < 1e-12) {
                return null;
            }

            var factor = 1 / (3 * twiceArea);

            return {
                area: area,
                latlng: window.L.latLng(centroidY * factor, centroidX * factor)
            };
        }

        function largestPolygonCenter(geometry) {
            if (!geometry || !Array.isArray(geometry.coordinates)) {
                return null;
            }

            var polygons = [];

            if (geometry.type === 'MultiPolygon') {
                polygons = geometry.coordinates;
            } else if (geometry.type === 'Polygon') {
                polygons = [geometry.coordinates];
            }

            var best = null;

            polygons.forEach(function (polygon) {
                if (!Array.isArray(polygon) || !Array.isArray(polygon[0])) {
                    return;
                }

                var info = polygonInfo(polygon[0]);

                if (info && (best === null || info.area > best.area)) {
                    best = info;
                }
            });

            return best ? best.latlng : null;
        }

        function districtStyle(isSelected, isDimmed) {
            if (isDimmed) {
                return {
                    color: '#9AA4AE',
                    weight: 1,
                    opacity: 0.45,
                    fillColor: '#89949E',
                    fillOpacity: 0.02,
                    interactive: true
                };
            }

            if (isSelected) {
                return {
                    color: '#E85F00',
                    weight: 2.5,
                    opacity: 0.95,
                    fillColor: '#FF6B00',
                    fillOpacity: 0.15,
                    interactive: true
                };
            }

            return {
                color: '#FF6B00',
                weight: 1.5,
                opacity: 0.58,
                fillColor: '#FF6B00',
                fillOpacity: 0.06,
                interactive: true
            };
        }

        function applyDistrictStyles() {
            Object.keys(districtLayers).forEach(function (slug) {
                var layer = districtLayers[slug];
                var isSelected = currentDistrict !== '' && currentDistrict === slug;
                var isDimmed = currentDistrict !== '' && currentDistrict !== slug;

                layer.setStyle(districtStyle(isSelected, isDimmed));
            });

            if (currentDistrict !== '' && districtLayers[currentDistrict]) {
                districtLayers[currentDistrict].bringToFront();
            }

            districtLabels.forEach(function (item) {
                var element = item.tooltip.getElement();

                if (!element) {
                    return;
                }

                if (currentDistrict === '') {
                    element.style.opacity = '1';
                } else {
                    element.style.opacity = item.slug === currentDistrict ? '1' : '0.25';
                }
            });

            applyVillageStyles();
            updateZoomLayers();
        }

        function setupDistricts(geojson) {
            var layer = window.L.geoJSON(geojson, {
                style: function () {
                    return districtStyle(false, false);
                },
                onEachFeature: function (feature, featureLayer) {
                    var properties = feature.properties || {};
                    var slug = String(properties.slug || '');
                    var name = String(properties.name || 'Kecamatan');

                    if (slug === '') {
                        return;
                    }

                    districtLayers[slug] = featureLayer;
                    featureLayer.options.bubblingMouseEvents = false;

                    featureLayer.on('mouseover', function () {
                        if (currentDistrict === '') {
                            featureLayer.setStyle({ fillOpacity: 0.14, weight: 2 });
                        }
                    });

                    featureLayer.on('mouseout', function () {
                        applyDistrictStyles();
                    });

                    featureLayer.on('click', function (event) {
                        if (event && event.originalEvent) {
                            window.L.DomEvent.stopPropagation(event.originalEvent);
                        }

                        if (districtSelect) {
                            districtSelect.value = slug;
                        }

                        applyFilters();
                    });

                    var labelLatLng = largestPolygonCenter(feature.geometry);

                    if (labelLatLng) {
                        var label = window.L.tooltip({
                            permanent: true,
                            direction: 'center',
                            className: 'district-label',
                            pane: 'districtLabels',
                            opacity: 1,
                            interactive: false
                        })
                            .setLatLng(labelLatLng)
                            .setContent(document.createTextNode(name));

                        label.addTo(map);
                        districtLabels.push({ slug: slug, tooltip: label });
                    }
                }
            });

            layer.addTo(map);

            if (!cityBounds) {
                cityBounds = layer.getBounds();
            }

            applyDistrictStyles();

            if (currentDistrict !== '' && districtLayers[currentDistrict]) {
                fitDistrict(currentDistrict, false);
            } else {
                fitAll(false);
            }
        }

        function loadDistricts() {
            return fetch(geojsonUrl, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' }
            })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status);
                    }

                    return response.json();
                })
                .then(function (data) {
                    if (!data || data.type !== 'FeatureCollection' || !Array.isArray(data.features)) {
                        throw new Error('GeoJSON tidak valid');
                    }

                    setupDistricts(data);
                });
        }

        /* -----------------------------------------------------------------
         * Batas kelurahan (opsional, tampil berdasarkan zoom)
         * --------------------------------------------------------------- */

        function villageStyle(slug, districtSlug) {
            var isSelected = currentVillage !== '' && currentVillage === slug;
            var inDistrict = currentDistrict === '' || currentDistrict === districtSlug;

            if (isSelected) {
                return {
                    color: '#0F766E',
                    weight: 2.2,
                    opacity: 0.95,
                    dashArray: '5 3',
                    fillColor: '#0D9488',
                    fillOpacity: 0.16,
                    interactive: true
                };
            }

            if (!inDistrict) {
                return {
                    color: '#94A3B8',
                    weight: 0.8,
                    opacity: 0.28,
                    dashArray: '3 4',
                    fillColor: '#94A3B8',
                    fillOpacity: 0.02,
                    interactive: true
                };
            }

            return {
                color: '#0F766E',
                weight: 1.1,
                opacity: 0.7,
                dashArray: '4 4',
                fillColor: '#0D9488',
                fillOpacity: 0.04,
                interactive: true
            };
        }

        function applyVillageStyles() {
            Object.keys(villageLayers).forEach(function (slug) {
                var info = villageLayers[slug];

                if (info && info.layer) {
                    info.layer.setStyle(villageStyle(slug, info.districtSlug));
                }
            });

            villageLabels.forEach(function (item) {
                var element = item.tooltip.getElement();

                if (!element) {
                    return;
                }

                if (currentVillage !== '') {
                    element.style.opacity = item.slug === currentVillage ? '1' : '0.35';
                } else if (currentDistrict !== '') {
                    element.style.opacity = item.districtSlug === currentDistrict ? '1' : '0.2';
                } else {
                    element.style.opacity = '1';
                }
            });
        }

        function updateZoomLayers() {
            if (!map) {
                return;
            }

            var zoom = map.getZoom();
            var showVillages = villageDataReady && zoom >= VILLAGE_BORDER_ZOOM;
            var showVillageLabels = villageDataReady && zoom >= VILLAGE_LABEL_ZOOM;
            var showDistrictLabels = zoom < DISTRICT_LABEL_MAX_ZOOM;

            if (villageLayerGroup) {
                if (showVillages) {
                    if (!map.hasLayer(villageLayerGroup)) {
                        villageLayerGroup.addTo(map);
                    }
                } else if (map.hasLayer(villageLayerGroup)) {
                    map.removeLayer(villageLayerGroup);
                }
            }

            districtLabels.forEach(function (item) {
                var element = item.tooltip.getElement();

                if (element) {
                    element.style.display = showDistrictLabels ? '' : 'none';
                }
            });

            villageLabels.forEach(function (item) {
                var element = item.tooltip.getElement();

                if (element) {
                    element.style.display = showVillageLabels ? '' : 'none';
                }
            });
        }

        function setupVillages(geojson) {
            villageLayerGroup = window.L.geoJSON(geojson, {
                style: function (feature) {
                    var properties = feature.properties || {};
                    return villageStyle(String(properties.slug || ''), String(properties.district_slug || ''));
                },
                onEachFeature: function (feature, featureLayer) {
                    var properties = feature.properties || {};
                    var slug = String(properties.slug || '');
                    var districtSlug = String(properties.district_slug || '');
                    var name = String(properties.name || 'Kelurahan');

                    if (slug === '') {
                        return;
                    }

                    villageLayers[slug] = {
                        layer: featureLayer,
                        districtSlug: districtSlug,
                        name: name
                    };
                    featureLayer.options.bubblingMouseEvents = false;

                    featureLayer.on('mouseover', function () {
                        if (currentVillage === '') {
                            featureLayer.setStyle({ fillOpacity: 0.14, weight: 1.8 });
                        }
                    });

                    featureLayer.on('mouseout', function () {
                        applyVillageStyles();
                    });

                    featureLayer.on('click', function (event) {
                        if (event && event.originalEvent) {
                            window.L.DomEvent.stopPropagation(event.originalEvent);
                        }

                        if (districtSelect && districtSlug !== '') {
                            districtSelect.value = districtSlug;
                        }

                        currentDistrict = districtSelect ? districtSelect.value : districtSlug;
                        currentVillage = slug;
                        syncVillageFilter();

                        if (villageSelect) {
                            villageSelect.value = slug;
                        }

                        applyFilters();
                    });

                    var labelLatLng = largestPolygonCenter(feature.geometry);

                    if (labelLatLng) {
                        var label = window.L.tooltip({
                            permanent: true,
                            direction: 'center',
                            className: 'village-label',
                            pane: 'villageLabels',
                            opacity: 1,
                            interactive: false
                        })
                            .setLatLng(labelLatLng)
                            .setContent(document.createTextNode(name));

                        label.addTo(map);
                        villageLabels.push({
                            slug: slug,
                            districtSlug: districtSlug,
                            tooltip: label
                        });
                    }
                }
            });

            villageDataReady = true;
            applyVillageStyles();
            updateZoomLayers();
        }

        function loadVillages() {
            return fetch(villageGeojsonUrl, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' }
            })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status);
                    }

                    return response.json();
                })
                .then(function (data) {
                    if (!data || data.type !== 'FeatureCollection' || !Array.isArray(data.features) || data.features.length === 0) {
                        return;
                    }

                    setupVillages(data);
                })
                .catch(function () {
                    // Fallback kosong: batas kelurahan opsional, peta tetap berfungsi.
                });
        }

        /* -----------------------------------------------------------------
         * Filter kelurahan (dinamis mengikuti kecamatan)
         * --------------------------------------------------------------- */

        function captureVillageOptions() {
            villageOptions = [];

            if (!villageSelect) {
                return;
            }

            Array.prototype.forEach.call(villageSelect.options, function (option) {
                if (option.value === '') {
                    return;
                }

                villageOptions.push({
                    value: option.value,
                    name: String(option.textContent || '').replace(/\s+/g, ' ').trim(),
                    districtSlug: option.getAttribute('data-district-slug') || '',
                    districtName: option.getAttribute('data-district-name') || ''
                });
            });
        }

        function syncVillageFilter() {
            if (!villageSelect) {
                return;
            }

            if (villageOptions.length === 0) {
                villageSelect.disabled = true;
                villageSelect.value = '';
                currentVillage = '';
                return;
            }

            villageSelect.disabled = false;
            clearNode(villageSelect);

            var placeholder = document.createElement('option');
            placeholder.value = '';
            placeholder.textContent = 'Semua Kelurahan';
            villageSelect.appendChild(placeholder);

            var exists = false;

            villageOptions.forEach(function (item) {
                if (currentDistrict !== '' && item.districtSlug !== currentDistrict) {
                    return;
                }

                var option = document.createElement('option');
                option.value = item.value;
                option.textContent = currentDistrict === ''
                    ? item.name + ' (' + item.districtName + ')'
                    : item.name;

                if (item.value === currentVillage) {
                    option.selected = true;
                    exists = true;
                }

                villageSelect.appendChild(option);
            });

            if (!exists) {
                currentVillage = '';
            }

            villageSelect.value = currentVillage;
        }

        /* -----------------------------------------------------------------
         * Data event & marker
         * --------------------------------------------------------------- */

        function buildEventsQuery() {
            var filters = readFilters();
            var params = new URLSearchParams();

            if (filters.q !== '') {
                params.set('q', filters.q);
            }

            if (filters.category !== '') {
                params.set('category', filters.category);
            }

            if (filters.district !== '') {
                params.set('district', filters.district);
            }

            if (filters.village !== '') {
                params.set('village', filters.village);
            }

            var query = params.toString();

            return query === '' ? '' : '?' + query;
        }

        function syncUrl() {
            var filters = readFilters();

            if (!hasActiveFilters(filters)) {
                if (window.location.search !== '') {
                    window.history.replaceState(null, '', window.location.pathname);
                }

                return;
            }

            window.history.replaceState(null, '', window.location.pathname + buildEventsQuery());
        }

        function updateToolbarCount(meta, failed) {
            var filters = readFilters();
            var active = hasActiveFilters(filters);

            if (resetBtn) {
                resetBtn.hidden = !active;
            }

            if (!countEl) {
                return;
            }

            if (failed) {
                countEl.textContent = 'Gagal memuat event';
                return;
            }

            var total = Math.max(0, parseInt(String(meta && meta.total !== undefined ? meta.total : 0), 10) || 0);
            var shown = Math.max(0, parseInt(String(meta && meta.count !== undefined ? meta.count : total), 10) || 0);

            if (mapMode === 'tempat' || mapMode === 'umkm') {
                var isUmkmMode = mapMode === 'umkm';
                var entityLabel = isUmkmMode ? 'UMKM' : 'tempat';

                if (active) {
                    countEl.textContent = total === 0
                        ? 'Tidak ada ' + entityLabel + ' yang cocok'
                        : total + ' ' + entityLabel + ' ditemukan';
                } else if (total === 0) {
                    countEl.textContent = isUmkmMode ? 'Belum ada UMKM berlokasi' : 'Belum ada tempat aktif';
                } else {
                    countEl.textContent = total + ' ' + entityLabel + (isUmkmMode ? ' berlokasi di Kota Cilegon' : ' di Kota Cilegon');
                }

                return;
            }

            if (active) {
                countEl.textContent = total === 0
                    ? 'Tidak ada event yang cocok'
                    : total + ' event ditemukan';
            } else if (total === 0) {
                countEl.textContent = 'Belum ada event mendatang';
            } else if (shown < total) {
                countEl.textContent = 'Menampilkan ' + shown + ' dari ' + total + ' event';
            } else {
                countEl.textContent = total + ' event mendatang di Kota Cilegon';
            }
        }

        function showNoResultState() {
            var filters = readFilters();

            if (mapMode === 'tempat' || mapMode === 'umkm') {
                var isUmkmMode = mapMode === 'umkm';
                var entityLabel = isUmkmMode ? 'UMKM' : 'tempat';
                var directoryHref = isUmkmMode ? '/umkm' : '/tempat';

                if (hasActiveFilters(filters)) {
                    showEmpty({
                        eyebrow: 'Tidak ditemukan',
                        title: (isUmkmMode ? 'UMKM' : 'Tempat') + ' tidak ditemukan',
                        description: 'Coba kata kunci lain atau longgarkan filter kategori dan kecamatan untuk melihat ' + entityLabel + ' lainnya.',
                        action: {
                            icon: 'rotate-ccw',
                            label: 'Reset Filter',
                            onClick: resetFilters
                        },
                        link: {
                            icon: 'list',
                            label: 'Buka Direktori',
                            href: directoryHref
                        }
                    });

                    return;
                }

                showEmpty({
                    eyebrow: '',
                    title: isUmkmMode ? 'Belum ada UMKM berlokasi' : 'Belum ada tempat aktif',
                    description: isUmkmMode
                        ? 'Admin belum menambahkan UMKM dengan koordinat lokasi di direktori UMKM Cilegon.'
                        : 'Admin belum menambahkan tempat di direktori Cilegon Places.',
                    link: {
                        icon: 'list',
                        label: 'Buka Direktori',
                        href: directoryHref
                    }
                });

                return;
            }

            if (hasActiveFilters(filters)) {
                showEmpty({
                    eyebrow: 'Tidak ditemukan',
                    title: 'Event tidak ditemukan',
                    description: 'Coba kata kunci lain atau longgarkan filter kategori, kecamatan, dan kelurahan untuk melihat event lainnya.',
                    action: {
                        icon: 'rotate-ccw',
                        label: 'Reset Filter',
                        onClick: resetFilters
                    },
                    link: {
                        icon: 'plus',
                        label: 'Buat Event',
                        href: createEventUrl
                    }
                });

                return;
            }

            showEmpty({
                eyebrow: '',
                title: 'Belum ada event mendatang',
                description: '',
                link: {
                    icon: 'plus',
                    label: 'Buat Event',
                    href: createEventUrl
                }
            });
        }

        function clearActiveMarker() {
            if (!activeMarker) {
                return;
            }

            var element = activeMarker.getElement();

            if (element) {
                element.classList.remove('is-active');
            }

            activeMarker.setZIndexOffset(0);
            activeMarker = null;
        }

        function renderEvents(list) {
            clearActiveMarker();
            eventsById = {};
            markerById = {};

            if (markersLayer) {
                markersLayer.clearLayers();
            }

            list.forEach(function (event) {
                var id = String(event.id);
                var latitude = Number(event.latitude);
                var longitude = Number(event.longitude);
                var category = event.category && typeof event.category === 'object' ? event.category : {};
                var iconName = safeIcon(category.icon, 'map-pin');
                var title = String(event.title || 'Event');

                eventsById[id] = event;

                if (!isFinite(latitude) || !isFinite(longitude)) {
                    return;
                }

                var markerIcon = window.L.divIcon({
                    className: 'event-marker-wrap',
                    html: '<span class="event-marker-pin"><i data-lucide="' + iconName + '"></i></span>',
                    iconSize: [40, 46],
                    iconAnchor: [20, 43]
                });

                var marker = window.L.marker([latitude, longitude], {
                    icon: markerIcon,
                    keyboard: true,
                    title: title,
                    alt: title,
                    riseOnHover: true
                });

                marker.on('click', function (markerEvent) {
                    if (markerEvent && markerEvent.originalEvent) {
                        window.L.DomEvent.stopPropagation(markerEvent.originalEvent);
                    }

                    openPreview(event, marker);
                });

                marker.bindTooltip(title, {
                    direction: 'top',
                    offset: [0, -44],
                    className: 'event-marker-tooltip',
                    opacity: 1
                });

                markersLayer.addLayer(marker);
                markerById[id] = marker;
            });

            refreshIcons();
        }

        function loadEvents() {
            var sequence = ++eventsRequestSeq;

            if (eventsController) {
                eventsController.abort();
                eventsController = null;
            }

            if (typeof AbortController !== 'undefined') {
                eventsController = new AbortController();
            }

            closePreview(false);
            hideEmpty();

            if (countEl) {
                countEl.textContent = 'Memuat event...';
            }

            root.classList.add('is-fetching');

            var requestOptions = {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' }
            };

            if (eventsController) {
                requestOptions.signal = eventsController.signal;
            }

            fetch(eventsUrl + buildEventsQuery(), requestOptions)
                .then(function (response) {
                    if (response.status === 401) {
                        var unauthorized = new Error('Unauthorized');
                        unauthorized.code = 'unauthorized';
                        throw unauthorized;
                    }

                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status);
                    }

                    return response.json();
                })
                .then(function (payload) {
                    if (sequence !== eventsRequestSeq) {
                        return;
                    }

                    root.classList.remove('is-fetching');

                    var data = payload && Array.isArray(payload.data) ? payload.data : [];
                    var meta = payload && payload.meta && typeof payload.meta === 'object'
                        ? payload.meta
                        : { total: data.length, count: data.length };

                    renderEvents(data);
                    updateToolbarCount(meta, false);

                    if (data.length === 0) {
                        showNoResultState();
                    } else {
                        hideEmpty();
                    }
                })
                .catch(function (error) {
                    if (error && error.name === 'AbortError') {
                        return;
                    }

                    if (sequence !== eventsRequestSeq) {
                        return;
                    }

                    root.classList.remove('is-fetching');

                    if (error && error.code === 'unauthorized') {
                        window.location.assign(homeUrl);
                        return;
                    }

                    eventsById = {};
                    renderEvents([]);
                    updateToolbarCount(null, true);

                    showEmpty({
                        eyebrow: 'Koneksi terputus',
                        title: 'Event tidak dapat dimuat',
                        description: 'Periksa koneksi internet Anda, lalu coba lagi untuk memuat kegiatan di Kota Cilegon.',
                        action: {
                            icon: 'refresh-cw',
                            label: 'Coba Lagi',
                            onClick: loadEvents
                        }
                    });
                });
        }

        /* -----------------------------------------------------------------
         * Data tempat Cilegon Places & marker peta
         * --------------------------------------------------------------- */

        function buildPlacesQuery() {
            var filters = readFilters();
            var params = new URLSearchParams();

            if (filters.q !== '') {
                params.set('q', filters.q);
            }

            if (filters.category !== '') {
                params.set('category', filters.category);
            }

            if (filters.district !== '') {
                params.set('district', filters.district);
            }

            var query = params.toString();

            return query === '' ? '' : '?' + query;
        }

        function renderPlaces(list) {
            clearActiveMarker();
            placesById = {};
            placeMarkerById = {};

            if (placesLayer) {
                placesLayer.clearLayers();
            }

            list.forEach(function (place) {
                var id = String(place.id);
                var latitude = Number(place.latitude);
                var longitude = Number(place.longitude);
                var category = place.category && typeof place.category === 'object' ? place.category : {};
                var iconName = safeIcon(category.icon, 'map-pin');
                var title = String(place.name || 'Tempat');

                placesById[id] = place;

                if (!isFinite(latitude) || !isFinite(longitude)) {
                    return;
                }

                var markerIcon = window.L.divIcon({
                    className: 'place-marker-wrap',
                    html: '<span class="place-marker-pin"><i data-lucide="' + iconName + '"></i></span>',
                    iconSize: [40, 46],
                    iconAnchor: [20, 43]
                });

                var marker = window.L.marker([latitude, longitude], {
                    icon: markerIcon,
                    keyboard: true,
                    title: title,
                    alt: title,
                    riseOnHover: true
                });

                marker.on('click', function (markerEvent) {
                    if (markerEvent && markerEvent.originalEvent) {
                        window.L.DomEvent.stopPropagation(markerEvent.originalEvent);
                    }

                    openPlacePreview(place, marker);
                });

                marker.bindTooltip(title, {
                    direction: 'top',
                    offset: [0, -44],
                    className: 'event-marker-tooltip',
                    opacity: 1
                });

                placesLayer.addLayer(marker);
                placeMarkerById[id] = marker;
            });

            refreshIcons();
        }

        function loadPlaces() {
            var sequence = ++placesRequestSeq;

            if (placesController) {
                placesController.abort();
                placesController = null;
            }

            if (typeof AbortController !== 'undefined') {
                placesController = new AbortController();
            }

            closePreview(false);
            hideEmpty();

            if (countEl) {
                countEl.textContent = 'Memuat tempat...';
            }

            root.classList.add('is-fetching');

            var requestOptions = {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' }
            };

            if (placesController) {
                requestOptions.signal = placesController.signal;
            }

            fetch(placesUrl + buildPlacesQuery(), requestOptions)
                .then(function (response) {
                    if (response.status === 401) {
                        var unauthorized = new Error('Unauthorized');
                        unauthorized.code = 'unauthorized';
                        throw unauthorized;
                    }

                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status);
                    }

                    return response.json();
                })
                .then(function (payload) {
                    if (sequence !== placesRequestSeq) {
                        return;
                    }

                    root.classList.remove('is-fetching');

                    var data = payload && Array.isArray(payload.data) ? payload.data : [];
                    var meta = payload && payload.meta && typeof payload.meta === 'object'
                        ? payload.meta
                        : { total: data.length, count: data.length };

                    renderPlaces(data);
                    updateToolbarCount(meta, false);

                    if (data.length === 0) {
                        showNoResultState();
                    } else {
                        hideEmpty();
                    }
                })
                .catch(function (error) {
                    if (error && error.name === 'AbortError') {
                        return;
                    }

                    if (sequence !== placesRequestSeq) {
                        return;
                    }

                    root.classList.remove('is-fetching');

                    if (error && error.code === 'unauthorized') {
                        window.location.assign(homeUrl);
                        return;
                    }

                    placesById = {};
                    renderPlaces([]);
                    updateToolbarCount(null, true);

                    showEmpty({
                        eyebrow: 'Koneksi terputus',
                        title: 'Tempat tidak dapat dimuat',
                        description: 'Periksa koneksi internet Anda, lalu coba lagi untuk memuat tempat di Kota Cilegon.',
                        action: {
                            icon: 'refresh-cw',
                            label: 'Coba Lagi',
                            onClick: loadPlaces
                        }
                    });
                });
        }

        /* -----------------------------------------------------------------
         * Data UMKM Discovery & marker peta
         * --------------------------------------------------------------- */

        function renderUmkm(list) {
            clearActiveMarker();
            umkmById = {};
            umkmMarkerById = {};

            if (umkmLayer) {
                umkmLayer.clearLayers();
            }

            list.forEach(function (umkm) {
                var id = String(umkm.id);
                var latitude = Number(umkm.latitude);
                var longitude = Number(umkm.longitude);
                var category = umkm.category && typeof umkm.category === 'object' ? umkm.category : {};
                var iconName = safeIcon(category.icon, 'store');
                var title = String(umkm.name || 'UMKM');

                umkmById[id] = umkm;

                if (!isFinite(latitude) || !isFinite(longitude)) {
                    return;
                }

                var markerIcon = window.L.divIcon({
                    className: 'place-marker-wrap',
                    html: '<span class="place-marker-pin"><i data-lucide="' + iconName + '"></i></span>',
                    iconSize: [40, 46],
                    iconAnchor: [20, 43]
                });

                var marker = window.L.marker([latitude, longitude], {
                    icon: markerIcon,
                    keyboard: true,
                    title: title,
                    alt: title,
                    riseOnHover: true
                });

                marker.on('click', function (markerEvent) {
                    if (markerEvent && markerEvent.originalEvent) {
                        window.L.DomEvent.stopPropagation(markerEvent.originalEvent);
                    }

                    openUmkmPreview(umkm, marker);
                });

                marker.bindTooltip(title, {
                    direction: 'top',
                    offset: [0, -44],
                    className: 'event-marker-tooltip',
                    opacity: 1
                });

                umkmLayer.addLayer(marker);
                umkmMarkerById[id] = marker;
            });

            refreshIcons();
        }

        function loadUmkm() {
            var sequence = ++umkmRequestSeq;

            if (umkmController) {
                umkmController.abort();
                umkmController = null;
            }

            if (typeof AbortController !== 'undefined') {
                umkmController = new AbortController();
            }

            closePreview(false);
            hideEmpty();

            if (countEl) {
                countEl.textContent = 'Memuat UMKM...';
            }

            root.classList.add('is-fetching');

            var requestOptions = {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' }
            };

            if (umkmController) {
                requestOptions.signal = umkmController.signal;
            }

            fetch(umkmUrl + buildPlacesQuery(), requestOptions)
                .then(function (response) {
                    if (response.status === 401) {
                        var unauthorized = new Error('Unauthorized');
                        unauthorized.code = 'unauthorized';
                        throw unauthorized;
                    }

                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status);
                    }

                    return response.json();
                })
                .then(function (payload) {
                    if (sequence !== umkmRequestSeq) {
                        return;
                    }

                    root.classList.remove('is-fetching');

                    var data = payload && Array.isArray(payload.data) ? payload.data : [];
                    var meta = payload && payload.meta && typeof payload.meta === 'object'
                        ? payload.meta
                        : { total: data.length, count: data.length };

                    renderUmkm(data);
                    updateToolbarCount(meta, false);

                    if (data.length === 0) {
                        showNoResultState();
                    } else {
                        hideEmpty();
                    }
                })
                .catch(function (error) {
                    if (error && error.name === 'AbortError') {
                        return;
                    }

                    if (sequence !== umkmRequestSeq) {
                        return;
                    }

                    root.classList.remove('is-fetching');

                    if (error && error.code === 'unauthorized') {
                        window.location.assign(homeUrl);
                        return;
                    }

                    umkmById = {};
                    renderUmkm([]);
                    updateToolbarCount(null, true);

                    showEmpty({
                        eyebrow: 'Koneksi terputus',
                        title: 'UMKM tidak dapat dimuat',
                        description: 'Periksa koneksi internet Anda, lalu coba lagi untuk memuat UMKM di Kota Cilegon.',
                        action: {
                            icon: 'refresh-cw',
                            label: 'Coba Lagi',
                            onClick: loadUmkm
                        }
                    });
                });
        }

        function buildUmkmPreviewContent(umkm) {
            var category = umkm.category && typeof umkm.category === 'object' ? umkm.category : {};
            var district = umkm.district && typeof umkm.district === 'object' ? umkm.district : {};
            var village = umkm.village && typeof umkm.village === 'object' ? umkm.village : {};
            var media = el('div', 'event-preview-media');
            var photoUrl = typeof umkm.logo_url === 'string' ? umkm.logo_url : '';

            if (photoUrl !== '') {
                var image = document.createElement('img');
                image.src = photoUrl;
                image.alt = 'Foto ' + String(umkm.name || 'UMKM');
                image.loading = 'lazy';
                image.addEventListener('error', function () {
                    clearNode(media);
                    media.className = 'event-preview-media is-placeholder';
                    media.appendChild(buildPreviewPlaceholder(umkm, category));
                    refreshIcons();
                });
                media.appendChild(image);
            } else {
                media.className = 'event-preview-media is-placeholder';
                media.appendChild(buildPreviewPlaceholder(umkm, category));
            }

            var content = el('div', 'event-preview-content');
            var badges = el('div', 'event-preview-badges');

            badges.appendChild(buildBadge({
                label: category.name || 'UMKM',
                variant: 'primary',
                icon: category.icon || 'store'
            }, 'primary'));

            if (umkm.is_verified) {
                badges.appendChild(buildBadge({ label: 'Terverifikasi', variant: 'success', icon: 'badge-check' }, 'success'));
            }

            content.appendChild(badges);

            var title = el('h2', 'event-preview-title', String(umkm.name || 'UMKM'));
            title.id = 'event-preview-title';
            content.appendChild(title);

            var meta = el('ul', 'event-preview-meta');
            var locationSecondary = [];

            if (village.name) {
                locationSecondary.push('Kel. ' + String(village.name));
            }

            if (district.name) {
                locationSecondary.push('Kec. ' + String(district.name));
            }

            meta.appendChild(createMetaRow('map-pin', umkm.address || String(umkm.name || 'UMKM'), locationSecondary.join(' - ')));

            if (umkm.opening_hours) {
                meta.appendChild(createMetaRow('clock', umkm.opening_hours, ''));
            }

            content.appendChild(meta);

            if (umkm.excerpt) {
                content.appendChild(el('p', 'event-preview-desc', String(umkm.excerpt)));
            }

            if (umkm.contact) {
                var contactWrap = el('div', 'event-preview-facts');
                var contactFact = el('span', 'event-fact');
                contactFact.appendChild(makeIcon('phone'));
                contactFact.appendChild(document.createTextNode(String(umkm.contact)));
                contactWrap.appendChild(contactFact);
                content.appendChild(contactWrap);
            }

            var footer = el('div', 'event-preview-footer');
            var actions = el('div', 'event-preview-actions');
            var detailUrl = typeof umkm.detail_url === 'string' ? umkm.detail_url : '';

            if (/^https?:\/\//.test(detailUrl)) {
                var detailLink = document.createElement('a');
                detailLink.href = detailUrl;
                detailLink.className = 'btn btn-primary btn-sm';
                detailLink.appendChild(makeIcon('eye'));
                detailLink.appendChild(el('span', 'btn-label', 'Lihat Detail'));
                actions.appendChild(detailLink);
            }

            if (typeof umkm.maps_url === 'string' && /^https?:\/\//.test(umkm.maps_url)) {
                var navLink = document.createElement('a');
                navLink.href = umkm.maps_url;
                navLink.target = '_blank';
                navLink.rel = 'noopener noreferrer';
                navLink.className = 'btn btn-secondary btn-sm';
                navLink.appendChild(makeIcon('navigation'));
                navLink.appendChild(el('span', 'btn-label', 'Navigasi'));
                actions.appendChild(navLink);
            }

            if (actions.childNodes.length > 0) {
                footer.appendChild(actions);
            }

            content.appendChild(footer);

            var fragment = document.createDocumentFragment();
            fragment.appendChild(media);
            fragment.appendChild(content);

            return fragment;
        }

        function openUmkmPreview(umkm, marker) {
            if (!sheetContent) {
                return;
            }

            hideEmpty();
            clearActiveMarker();

            window.clearTimeout(clearSheetTimer);
            clearNode(sheetContent);
            sheetContent.appendChild(buildUmkmPreviewContent(umkm));
            sheetContent.scrollTop = 0;

            activeEventId = 'umkm:' + String(umkm.id);
            activeMarker = marker;

            if (marker) {
                marker.setZIndexOffset(1000);

                var markerElement = marker.getElement();

                if (markerElement) {
                    markerElement.classList.add('is-active');
                }
            }

            sheet.classList.add('is-open');
            sheet.setAttribute('aria-hidden', 'false');
            refreshIcons();

            try {
                sheet.focus({ preventScroll: true });
            } catch (error) {
                sheet.focus();
            }

            ensureMarkerVisible(window.L.latLng(Number(umkm.latitude), Number(umkm.longitude)));
        }

        /* -----------------------------------------------------------------
         * Filter pencarian
         * --------------------------------------------------------------- */

        function refreshData() {
            if (mapMode === 'tempat') {
                loadPlaces();
            } else if (mapMode === 'umkm') {
                loadUmkm();
            } else {
                loadEvents();
            }
        }

        function rebuildCategoryOptions() {
            if (!categorySelect) {
                return;
            }

            var source = mapMode === 'tempat'
                ? placeCategoryOptions
                : (mapMode === 'umkm' ? umkmCategoryOptions : eventCategoryOptions);

            clearNode(categorySelect);

            var allOption = document.createElement('option');
            allOption.value = '';
            allOption.textContent = mapMode === 'tempat'
                ? 'Semua Kategori Tempat'
                : (mapMode === 'umkm' ? 'Semua Kategori UMKM' : 'Semua Kategori');
            categorySelect.appendChild(allOption);

            source.forEach(function (item) {
                var option = document.createElement('option');
                option.value = item.value;
                option.textContent = item.label;
                categorySelect.appendChild(option);
            });
        }

        function applyMode() {
            var isPlaceMode = mapMode === 'tempat' || mapMode === 'umkm';

            if (isPlaceMode) {
                if (map.hasLayer(markersLayer)) {
                    map.removeLayer(markersLayer);
                }

                if (mapMode === 'tempat') {
                    if (!map.hasLayer(placesLayer)) {
                        placesLayer.addTo(map);
                    }

                    if (map.hasLayer(umkmLayer)) {
                        map.removeLayer(umkmLayer);
                    }
                } else {
                    if (!map.hasLayer(umkmLayer)) {
                        umkmLayer.addTo(map);
                    }

                    if (map.hasLayer(placesLayer)) {
                        map.removeLayer(placesLayer);
                    }
                }
            } else {
                if (!map.hasLayer(markersLayer)) {
                    markersLayer.addTo(map);
                }

                if (map.hasLayer(placesLayer)) {
                    map.removeLayer(placesLayer);
                }

                if (map.hasLayer(umkmLayer)) {
                    map.removeLayer(umkmLayer);
                }
            }

            var filterActive = searchInput ? searchInput.value.trim() !== '' : false;
            currentDistrict = districtSelect ? districtSelect.value : '';
            currentVillage = villageSelect ? villageSelect.value : '';
            rebuildCategoryOptions();

            if (categorySelect) {
                categorySelect.value = '';
            }

            if (searchInput) {
                searchInput.placeholder = mapMode === 'tempat'
                    ? 'Cari tempat, fasilitas, kecamatan, atau kategori...'
                    : (mapMode === 'umkm'
                        ? 'Cari UMKM, alamat, kecamatan, atau kategori...'
                        : 'Cari event, lokasi, kelurahan, atau kategori...');
            }

            if (villageField) {
                villageField.hidden = isPlaceMode;
            }

            if (directoryLink) {
                directoryLink.href = mapMode === 'umkm' ? '/umkm' : '/tempat';
            }

            Array.prototype.forEach.call(modeButtons, function (button) {
                var isActive = button.getAttribute('data-map-mode') === mapMode;
                button.classList.toggle('is-active', isActive);
                button.setAttribute('aria-pressed', isActive ? 'true' : 'false');
            });

            if (!filterActive && searchField) {
                setSearchExpanded(false);
            }

            refreshIcons();
        }

        /* -----------------------------------------------------------------
         * Filter pencarian
         * --------------------------------------------------------------- */

        function applyFilters() {
            var previousDistrict = currentDistrict;
            var previousVillage = currentVillage;
            var next = readFilters();

            currentDistrict = next.district;
            currentVillage = next.village;

            if (currentDistrict !== previousDistrict) {
                syncVillageFilter();
                currentVillage = villageSelect ? villageSelect.value : currentVillage;
            }

            var districtChanged = currentDistrict !== previousDistrict;
            var villageChanged = currentVillage !== previousVillage;

            toggleSearchClear();
            syncUrl();
            applyDistrictStyles();
            updateZoomLayers();

            if (currentVillage !== '' && villageChanged && villageLayers[currentVillage]) {
                fitVillage(currentVillage, true);
            } else if (districtChanged) {
                if (currentDistrict !== '' && districtLayers[currentDistrict]) {
                    fitDistrict(currentDistrict, true);
                } else if (currentDistrict === '') {
                    fitAll(true);
                }
            }

            refreshData();
        }

        function resetFilters() {
            window.clearTimeout(filtersTimer);

            if (searchInput) {
                searchInput.value = '';
            }

            if (categorySelect) {
                categorySelect.value = '';
            }

            if (districtSelect) {
                districtSelect.value = '';
            }

            if (villageSelect) {
                villageSelect.value = '';
            }

            currentVillage = '';
            toggleSearchClear();
            applyFilters();
        }

        if (form) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                window.clearTimeout(filtersTimer);
                applyFilters();
            });
        }

        if (searchToggle && searchField) {
            searchToggle.addEventListener('click', function () {
                if (searchField.classList.contains('is-collapsed')) {
                    setSearchExpanded(true);
                    if (searchInput) {
                        searchInput.focus();
                    }
                } else if (searchInput && searchInput.value.trim() === '') {
                    setSearchExpanded(false);
                } else if (searchInput) {
                    searchInput.focus();
                }
            });
        }

        if (searchInput) {
            searchInput.addEventListener('input', function () {
                toggleSearchClear();
                window.clearTimeout(filtersTimer);
                filtersTimer = window.setTimeout(applyFilters, 350);
            });

            searchInput.addEventListener('keydown', function (event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    window.clearTimeout(filtersTimer);
                    applyFilters();
                } else if (event.key === 'Escape') {
                    event.stopPropagation();

                    if (searchInput.value !== '') {
                        searchInput.value = '';
                        toggleSearchClear();
                        applyFilters();
                        searchInput.focus();
                    } else {
                        setSearchExpanded(false);
                        if (searchToggle) {
                            searchToggle.focus();
                        }
                    }
                }
            });
        }

        if (searchField) {
            searchField.addEventListener('focusout', function () {
                window.setTimeout(function () {
                    if (searchField.contains(document.activeElement)) {
                        return;
                    }

                    if (searchInput && searchInput.value.trim() !== '') {
                        return;
                    }

                    setSearchExpanded(false);
                }, 120);
            });
        }

        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                if (!searchInput) {
                    return;
                }

                window.clearTimeout(filtersTimer);
                searchInput.value = '';
                toggleSearchClear();
                applyFilters();
                searchInput.focus();
            });
        }

        if (categorySelect) {
            categorySelect.addEventListener('change', function () {
                window.clearTimeout(filtersTimer);
                applyFilters();
            });
        }

        if (districtSelect) {
            districtSelect.addEventListener('change', function () {
                window.clearTimeout(filtersTimer);
                applyFilters();
            });
        }

        if (villageSelect) {
            villageSelect.addEventListener('change', function () {
                var selected = villageSelect.value;

                if (selected !== '' && districtSelect && currentDistrict === '') {
                    var match = null;

                    villageOptions.forEach(function (item) {
                        if (item.value === selected && match === null) {
                            match = item;
                        }
                    });

                    if (match && match.districtSlug !== '') {
                        districtSelect.value = match.districtSlug;
                    }
                }

                window.clearTimeout(filtersTimer);
                applyFilters();
            });
        }

        if (resetBtn) {
            resetBtn.addEventListener('click', resetFilters);
        }

        /* -----------------------------------------------------------------
         * Kartu pratinjau event / bottom sheet
         * --------------------------------------------------------------- */

        function buildBadge(badge, fallbackVariant) {
            var settings = badge && typeof badge === 'object' ? badge : {};
            var variant = typeof settings.variant === 'string' && defaultBadgeVariants.indexOf(settings.variant) !== -1
                ? settings.variant
                : (fallbackVariant || 'neutral');
            var node = el('span', 'badge badge-' + variant);

            if (settings.icon) {
                node.appendChild(makeIcon(safeIcon(settings.icon, 'info')));
            }

            node.appendChild(document.createTextNode(String(settings.label || 'Event')));

            return node;
        }

        function buildPreviewPlaceholder(event, category) {
            var placeholder = el('div', 'event-preview-placeholder');
            var tile = el('span', 'event-preview-placeholder-icon');

            tile.appendChild(makeIcon(safeIcon(category.icon, 'calendar-days')));
            placeholder.appendChild(tile);
            placeholder.appendChild(el('span', 'event-preview-placeholder-text', String(category.name || 'Event')));

            return placeholder;
        }

        function createMetaRow(iconName, primary, secondary) {
            var row = el('li', 'event-preview-meta-row');
            var iconWrap = el('span', 'event-preview-meta-icon');

            iconWrap.appendChild(makeIcon(iconName));
            row.appendChild(iconWrap);

            var copy = el('div', 'event-preview-meta-copy');
            copy.appendChild(el('span', 'event-preview-meta-primary', String(primary || '-')));

            if (secondary) {
                copy.appendChild(el('span', 'event-preview-meta-secondary', String(secondary)));
            }

            row.appendChild(copy);

            return row;
        }

        function buildSaveForm(event) {
            var saveUrl = typeof event.save_url === 'string' ? event.save_url : '';

            if (!/^https?:\/\//.test(saveUrl)) {
                return null;
            }

            var saved = !!event.is_saved;
            var csrfMeta = document.querySelector('meta[name="csrf-token"]');
            var token = csrfMeta ? csrfMeta.getAttribute('content') || '' : '';
            var form = document.createElement('form');
            form.method = 'POST';
            form.action = saveUrl;
            form.className = 'save-event-form';
            form.setAttribute('data-save-event-form', '');
            form.setAttribute('data-saved', saved ? '1' : '0');

            var hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = '_token';
            hidden.value = token;
            form.appendChild(hidden);

            var button = document.createElement('button');
            button.type = 'submit';
            button.className = 'btn btn-secondary btn-sm save-event-btn' + (saved ? ' is-active' : '');
            button.setAttribute('data-save-event-button', '');
            button.setAttribute('aria-pressed', saved ? 'true' : 'false');
            button.appendChild(makeIcon('bookmark'));
            button.appendChild(el('span', 'save-event-label-off', 'Simpan'));
            button.appendChild(el('span', 'save-event-label-on', 'Tersimpan'));
            form.appendChild(button);

            return form;
        }

        function buildPreviewContent(event) {
            var category = event.category && typeof event.category === 'object' ? event.category : {};
            var district = event.district && typeof event.district === 'object' ? event.district : {};
            var village = event.village && typeof event.village === 'object' ? event.village : {};
            var media = el('div', 'event-preview-media');
            var posterUrl = typeof event.poster_url === 'string' ? event.poster_url : '';

            if (posterUrl !== '') {
                var image = document.createElement('img');
                image.src = posterUrl;
                image.alt = 'Poster ' + String(event.title || 'event');
                image.loading = 'lazy';
                image.addEventListener('error', function () {
                    clearNode(media);
                    media.className = 'event-preview-media is-placeholder';
                    media.appendChild(buildPreviewPlaceholder(event, category));
                    refreshIcons();
                });
                media.appendChild(image);
            } else {
                media.className = 'event-preview-media is-placeholder';
                media.appendChild(buildPreviewPlaceholder(event, category));
            }

            var content = el('div', 'event-preview-content');
            var badges = el('div', 'event-preview-badges');

            badges.appendChild(buildBadge({
                label: category.name || 'Event',
                variant: 'primary',
                icon: category.icon || 'shapes'
            }, 'primary'));
            badges.appendChild(buildBadge(event.status_badge, 'neutral'));
            content.appendChild(badges);

            var title = el('h2', 'event-preview-title', String(event.title || 'Event'));
            title.id = 'event-preview-title';
            content.appendChild(title);

            var meta = el('ul', 'event-preview-meta');
            var locationSecondary = [];

            if (village.name) {
                locationSecondary.push('Kel. ' + String(village.name));
            }

            if (district.name) {
                locationSecondary.push('Kec. ' + String(district.name));
            }

            meta.appendChild(createMetaRow('calendar-days', event.date_label, ''));
            meta.appendChild(createMetaRow('map-pin', event.location_name, locationSecondary.join(' - ')));
            content.appendChild(meta);

            var facts = el('div', 'event-preview-facts');
            var priceFact = el('span', 'event-fact');
            priceFact.appendChild(makeIcon('wallet'));
            priceFact.appendChild(document.createTextNode(String(event.price_label || 'Gratis')));
            facts.appendChild(priceFact);

            var quotaFact = el('span', 'event-fact');
            quotaFact.appendChild(makeIcon('users'));
            quotaFact.appendChild(document.createTextNode(String(event.quota_summary || '0 peserta')));
            facts.appendChild(quotaFact);
            content.appendChild(facts);

            var footer = el('div', 'event-preview-footer');
            var organizer = el('p', 'event-preview-organizer');
            organizer.appendChild(document.createTextNode('Oleh '));
            organizer.appendChild(el('strong', null, String(event.organizer_name || 'Penyelenggara')));
            footer.appendChild(organizer);

            var actions = el('div', 'event-preview-actions');
            var saveForm = buildSaveForm(event);

            if (saveForm) {
                actions.appendChild(saveForm);
            }

            var detailUrl = typeof event.detail_url === 'string' ? event.detail_url : '';

            if (/^https?:\/\//.test(detailUrl)) {
                var detailLink = document.createElement('a');
                detailLink.href = detailUrl;
                detailLink.className = 'btn btn-primary btn-sm';
                detailLink.appendChild(makeIcon('eye'));
                detailLink.appendChild(el('span', 'btn-label', 'Lihat'));
                actions.appendChild(detailLink);
            }

            if (actions.childNodes.length > 0) {
                footer.appendChild(actions);
            }

            content.appendChild(footer);

            var fragment = document.createDocumentFragment();
            fragment.appendChild(media);
            fragment.appendChild(content);

            return fragment;
        }

        function ensureMarkerVisible(latlng) {
            window.requestAnimationFrame(function () {
                var paddingTopLeft;
                var paddingBottomRight;

                if (window.innerWidth < 768) {
                    var sheetHeight = sheet.classList.contains('is-open') ? sheet.offsetHeight : 0;
                    var bottomSpace = Math.min(sheetHeight + 20, Math.max(80, mapEl.clientHeight - 190));

                    paddingTopLeft = window.L.point(18, 150);
                    paddingBottomRight = window.L.point(18, bottomSpace);
                } else {
                    var cardWidth = sheet.offsetWidth || 360;

                    paddingTopLeft = window.L.point(cardWidth + 32, 126);
                    paddingBottomRight = window.L.point(24, 28);
                }

                map.panInside(latlng, {
                    paddingTopLeft: paddingTopLeft,
                    paddingBottomRight: paddingBottomRight,
                    animate: true,
                    duration: 0.35
                });
            });
        }

        function openPreview(event, marker) {
            if (!sheetContent) {
                return;
            }

            hideEmpty();
            clearActiveMarker();

            window.clearTimeout(clearSheetTimer);
            clearNode(sheetContent);
            sheetContent.appendChild(buildPreviewContent(event));
            sheetContent.scrollTop = 0;

            activeEventId = String(event.id);
            activeMarker = marker;

            if (marker) {
                marker.setZIndexOffset(1000);

                var markerElement = marker.getElement();

                if (markerElement) {
                    markerElement.classList.add('is-active');
                }
            }

            sheet.classList.add('is-open');
            sheet.setAttribute('aria-hidden', 'false');
            refreshIcons();

            try {
                sheet.focus({ preventScroll: true });
            } catch (error) {
                sheet.focus();
            }

            ensureMarkerVisible(window.L.latLng(Number(event.latitude), Number(event.longitude)));
        }

        function buildPlacePreviewContent(place) {
            var category = place.category && typeof place.category === 'object' ? place.category : {};
            var district = place.district && typeof place.district === 'object' ? place.district : {};
            var village = place.village && typeof place.village === 'object' ? place.village : {};
            var media = el('div', 'event-preview-media');
            var photoUrl = typeof place.photo_url === 'string' ? place.photo_url : '';

            if (photoUrl !== '') {
                var image = document.createElement('img');
                image.src = photoUrl;
                image.alt = 'Foto ' + String(place.name || 'tempat');
                image.loading = 'lazy';
                image.addEventListener('error', function () {
                    clearNode(media);
                    media.className = 'event-preview-media is-placeholder';
                    media.appendChild(buildPreviewPlaceholder(place, category));
                    refreshIcons();
                });
                media.appendChild(image);
            } else {
                media.className = 'event-preview-media is-placeholder';
                media.appendChild(buildPreviewPlaceholder(place, category));
            }

            var content = el('div', 'event-preview-content');
            var badges = el('div', 'event-preview-badges');

            badges.appendChild(buildBadge({
                label: category.name || 'Tempat',
                variant: 'primary',
                icon: category.icon || 'map-pin'
            }, 'primary'));

            if (place.is_verified) {
                badges.appendChild(buildBadge({ label: 'Terverifikasi', variant: 'success', icon: 'badge-check' }, 'success'));
            }

            content.appendChild(badges);

            var title = el('h2', 'event-preview-title', String(place.name || 'Tempat'));
            title.id = 'event-preview-title';
            content.appendChild(title);

            var meta = el('ul', 'event-preview-meta');
            var locationSecondary = [];

            if (village.name) {
                locationSecondary.push('Kel. ' + String(village.name));
            }

            if (district.name) {
                locationSecondary.push('Kec. ' + String(district.name));
            }

            meta.appendChild(createMetaRow('map-pin', place.address || String(place.name || 'Tempat'), locationSecondary.join(' - ')));

            if (place.opening_hours) {
                meta.appendChild(createMetaRow('clock', place.opening_hours, ''));
            }

            content.appendChild(meta);

            if (place.excerpt) {
                content.appendChild(el('p', 'event-preview-desc', String(place.excerpt)));
            }

            if (Array.isArray(place.facilities) && place.facilities.length > 0) {
                var facilities = el('div', 'event-preview-facts');

                place.facilities.slice(0, 4).forEach(function (facility) {
                    var fact = el('span', 'event-fact');
                    fact.appendChild(makeIcon('check'));
                    fact.appendChild(document.createTextNode(String(facility)));
                    facilities.appendChild(fact);
                });

                content.appendChild(facilities);
            }

            var events = Array.isArray(place.event_preview) ? place.event_preview : [];

            if (events.length > 0) {
                var eventsWrap = el('div', 'event-preview-place-events');
                eventsWrap.appendChild(el('p', 'event-preview-place-events-label', 'Event mendatang di tempat ini'));
                var eventList = el('ul', 'event-preview-place-event-list');

                events.forEach(function (eventItem) {
                    var item = el('li');
                    var link = document.createElement('a');
                    link.href = typeof eventItem.detail_url === 'string' ? eventItem.detail_url : '#';
                    link.textContent = String(eventItem.title || 'Event');
                    item.appendChild(link);

                    if (eventItem.date_label) {
                        item.appendChild(document.createTextNode(' · ' + String(eventItem.date_label)));
                    }

                    eventList.appendChild(item);
                });

                eventsWrap.appendChild(eventList);
                content.appendChild(eventsWrap);
            }

            var footer = el('div', 'event-preview-footer');
            var actions = el('div', 'event-preview-actions');
            var detailUrl = typeof place.detail_url === 'string' ? place.detail_url : '';

            if (/^https?:\/\//.test(detailUrl)) {
                var detailLink = document.createElement('a');
                detailLink.href = detailUrl;
                detailLink.className = 'btn btn-primary btn-sm';
                detailLink.appendChild(makeIcon('eye'));
                detailLink.appendChild(el('span', 'btn-label', 'Lihat Detail'));
                actions.appendChild(detailLink);
            }

            if (typeof place.maps_url === 'string' && /^https?:\/\//.test(place.maps_url)) {
                var navLink = document.createElement('a');
                navLink.href = place.maps_url;
                navLink.target = '_blank';
                navLink.rel = 'noopener noreferrer';
                navLink.className = 'btn btn-secondary btn-sm';
                navLink.appendChild(makeIcon('navigation'));
                navLink.appendChild(el('span', 'btn-label', 'Navigasi'));
                actions.appendChild(navLink);
            }

            if (actions.childNodes.length > 0) {
                footer.appendChild(actions);
            }

            content.appendChild(footer);

            var fragment = document.createDocumentFragment();
            fragment.appendChild(media);
            fragment.appendChild(content);

            return fragment;
        }

        function openPlacePreview(place, marker) {
            if (!sheetContent) {
                return;
            }

            hideEmpty();
            clearActiveMarker();

            window.clearTimeout(clearSheetTimer);
            clearNode(sheetContent);
            sheetContent.appendChild(buildPlacePreviewContent(place));
            sheetContent.scrollTop = 0;

            activeEventId = 'place:' + String(place.id);
            activeMarker = marker;

            if (marker) {
                marker.setZIndexOffset(1000);

                var markerElement = marker.getElement();

                if (markerElement) {
                    markerElement.classList.add('is-active');
                }
            }

            sheet.classList.add('is-open');
            sheet.setAttribute('aria-hidden', 'false');
            refreshIcons();

            try {
                sheet.focus({ preventScroll: true });
            } catch (error) {
                sheet.focus();
            }

            ensureMarkerVisible(window.L.latLng(Number(place.latitude), Number(place.longitude)));
        }

        function closePreview(returnFocus) {
            if (!sheet.classList.contains('is-open')) {
                return;
            }

            var markerElement = activeMarker ? activeMarker.getElement() : null;

            clearActiveMarker();
            activeEventId = null;

            sheet.classList.remove('is-open');
            sheet.setAttribute('aria-hidden', 'true');

            window.clearTimeout(clearSheetTimer);
            clearSheetTimer = window.setTimeout(function () {
                if (!sheet.classList.contains('is-open')) {
                    clearNode(sheetContent);
                }
            }, 280);

            if (returnFocus && markerElement && document.contains(markerElement)) {
                markerElement.focus({ preventScroll: true });
            }
        }

        if (sheetClose) {
            sheetClose.addEventListener('click', function () {
                closePreview(true);
            });
        }

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && sheet.classList.contains('is-open')) {
                closePreview(true);
            }
        });

        /* -----------------------------------------------------------------
         * Kontrol peta
         * --------------------------------------------------------------- */

        if (zoomInBtn) {
            zoomInBtn.addEventListener('click', function () {
                map.zoomIn(1);
            });
        }

        if (zoomOutBtn) {
            zoomOutBtn.addEventListener('click', function () {
                map.zoomOut(1);
            });
        }

        if (resetViewBtn) {
            resetViewBtn.addEventListener('click', function () {
                closePreview(false);
                fitAll(true);
            });
        }

        function setLocateBusy(isBusy) {
            if (!locateBtn) {
                return;
            }

            locateBtn.disabled = isBusy;
            locateBtn.classList.toggle('is-loading', isBusy);
            locateBtn.setAttribute('aria-busy', isBusy ? 'true' : 'false');
        }

        function showUserLocation(position) {
            var latitude = Number(position.coords.latitude);
            var longitude = Number(position.coords.longitude);
            var accuracy = Number(position.coords.accuracy);

            if (!isFinite(latitude) || !isFinite(longitude)) {
                toast('warning', 'Koordinat lokasi tidak valid. Coba lagi beberapa saat.');
                setLocateBusy(false);

                return;
            }

            if (userLocationMarker) {
                map.removeLayer(userLocationMarker);
                userLocationMarker = null;
            }

            if (userLocationAccuracy) {
                map.removeLayer(userLocationAccuracy);
                userLocationAccuracy = null;
            }

            if (isFinite(accuracy) && accuracy > 0) {
                userLocationAccuracy = window.L.circle([latitude, longitude], {
                    radius: Math.min(Math.max(accuracy, 10), 1500),
                    pane: 'userLocationPane',
                    color: '#1D4ED8',
                    weight: 1,
                    opacity: 0.55,
                    fillColor: '#1D4ED8',
                    fillOpacity: 0.08,
                    interactive: false
                }).addTo(map);
            }

            var markerIcon = window.L.divIcon({
                className: 'user-location-marker',
                html: '<span class="user-location-halo"></span><span class="user-location-dot"></span>',
                iconSize: [26, 26],
                iconAnchor: [13, 13]
            });

            userLocationMarker = window.L.marker([latitude, longitude], {
                icon: markerIcon,
                pane: 'userLocationPane',
                keyboard: true,
                title: 'Lokasi Anda (hanya tampil di perangkat ini)',
                alt: 'Lokasi Anda'
            }).addTo(map);

            userLocationMarker.bindTooltip('Lokasi Anda — hanya tampil di perangkat ini', {
                direction: 'top',
                offset: [0, -14],
                className: 'user-location-tooltip',
                opacity: 1
            });

            map.setView([latitude, longitude], Math.max(map.getZoom(), 14), { animate: true });
            setLocateBusy(false);

            toast('info', 'Lokasi Anda ditampilkan di peta ini saja. Koordinat tidak dikirim ke server dan tidak dibagikan ke pengguna lain.');
        }

        function showUserLocationError(error) {
            setLocateBusy(false);

            var code = error && typeof error.code === 'number' ? error.code : 0;
            var message = 'Lokasi Anda tidak dapat ditentukan saat ini. Coba lagi beberapa saat.';

            if (code === 1) {
                message = 'Izin lokasi ditolak. Aktifkan izin lokasi browser untuk menampilkan posisi Anda di peta.';

                if (window.NgumpulPermission && typeof window.NgumpulPermission.showDenied === 'function') {
                    window.NgumpulPermission.showDenied('location', locateUser);
                }
            } else if (code === 3) {
                message = 'Waktu permintaan lokasi habis. Coba lagi beberapa saat.';
            }

            toast('warning', message);
        }

        function performLocate() {
            if (!('geolocation' in navigator) || !navigator.geolocation) {
                toast('warning', 'Browser Anda tidak mendukung fitur lokasi. Gunakan browser terbaru untuk menampilkan posisi Anda.');
                return;
            }

            setLocateBusy(true);

            navigator.geolocation.getCurrentPosition(showUserLocation, showUserLocationError, {
                enableHighAccuracy: false,
                timeout: 10000,
                maximumAge: 60000
            });
        }

        function locateUser() {
            if (window.NgumpulPermission && typeof window.NgumpulPermission.request === 'function') {
                window.NgumpulPermission.request('location', { onAllow: performLocate });
            } else {
                performLocate();
            }
        }

        if (locateBtn) {
            locateBtn.addEventListener('click', locateUser);
        }

        /* -----------------------------------------------------------------
         * Inisialisasi halaman
         * --------------------------------------------------------------- */

        toggleSearchClear();

        window.addEventListener('resize', function () {
            map.invalidateSize();
        });

        map.on('zoomend', updateZoomLayers);

        captureVillageOptions();
        syncVillageFilter();

        Array.prototype.forEach.call(modeButtons, function (button) {
            button.addEventListener('click', function () {
                var rawNextMode = button.getAttribute('data-map-mode');
                var nextMode = rawNextMode === 'tempat' || rawNextMode === 'umkm' ? rawNextMode : 'event';

                if (nextMode === mapMode) {
                    return;
                }

                mapMode = nextMode;
                closePreview(false);
                applyMode();
                syncUrl();
                fitAll(true);
                refreshData();
            });
        });

        applyMode();
        refreshData();

        loadDistricts()
            .then(function () {
                if (loadingEl) {
                    loadingEl.hidden = true;
                }

                loadVillages();
            })
            .catch(function () {
                geoFailed = true;
                showFatalState(
                    'Batas wilayah gagal dimuat',
                    'Data batas kecamatan Kota Cilegon tidak dapat dimuat. Periksa koneksi internet Anda, lalu muat ulang halaman.'
                );
            });

        if (geoFailed) {
            return;
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
