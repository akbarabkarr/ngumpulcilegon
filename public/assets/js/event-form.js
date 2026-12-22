/**
 * NGUMPULCILEGON — Peta formulir event & pratinjau poster.
 *
 * - Pemilihan lokasi lewat peta Leaflet (klik atau geser marker).
 * - Deteksi kecamatan via API server (wilayah Kota Cilegon).
 * - Validasi kecocokan koordinat dengan kecamatan yang dipilih.
 * - Peta statis (read-only) pada halaman detail event.
 * - Pratinjau poster sebelum diunggah.
 */
(function () {
    'use strict';

    function init() {
        initPicker();
        initTimePicker();
        initContactBuilder();
        initViewMap();
        initPosterPreview();
        initPriceToggle();
    }

    function readJson(id) {
        var el = document.getElementById(id);

        if (!el) {
            return {};
        }

        try {
            return JSON.parse(el.textContent || '{}') || {};
        } catch (error) {
            return {};
        }
    }

    function csrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') || '' : '';
    }

    function toast(type, message) {
        if (window.Ngumpul && typeof window.Ngumpul.toast === 'function') {
            window.Ngumpul.toast({ type: type, message: message });
        }
    }

    function refreshIcons() {
        if (window.Ngumpul && typeof window.Ngumpul.refreshIcons === 'function') {
            window.Ngumpul.refreshIcons();
        }
    }

    function initPicker() {
        var root = document.querySelector('[data-event-picker]');

        if (!root) {
            return;
        }

        var scope = root.closest('form') || document;
        var mapEl = root.querySelector('[data-event-pick-map]');
        var statusEl = root.querySelector('[data-location-status]');
        var latInput = root.querySelector('[data-location-latitude]');
        var lngInput = root.querySelector('[data-location-longitude]');
        var districtSelect = scope.querySelector('[data-location-district]');
        var villageSelect = scope.querySelector('[data-location-village]');
        var nameInput = scope.querySelector('[data-location-name]') || scope.querySelector('#event-location-name');
        var locateBtn = root.querySelector('[data-pick-locate]');

        if (!mapEl || !latInput || !lngInput || !districtSelect) {
            return;
        }

        var config = readJson('event-form-config');
        var detectUrl = config.detectDistrictUrl || '/api/event/deteksi-kecamatan';
        var validateUrl = config.validateLocationUrl || '/api/event/validasi-lokasi';
        var geojsonUrl = config.geojsonUrl || '/geojson/cilegon-kecamatan.geojson';
        var villageGeojsonUrl = config.villageGeojsonUrl || '/geojson/cilegon-kelurahan.geojson';
        var token = config.csrfToken || csrfToken();
        var initial = config.initial || {};

        function setStatus(kind, message) {
            if (!statusEl) {
                return;
            }

            statusEl.textContent = message || '';
            statusEl.classList.remove('is-ok', 'is-error', 'is-loading');

            if (kind) {
                statusEl.classList.add('is-' + kind);
            }
        }

        if (!window.L || typeof window.L.map !== 'function') {
            setStatus('error', 'Peta tidak dapat dimuat. Aktifkan JavaScript dan periksa koneksi internet.');
            return;
        }

        var map = window.L.map(mapEl, {
            zoomControl: true,
            minZoom: 9,
            maxZoom: 18,
            scrollWheelZoom: true,
            doubleClickZoom: false
        });

        window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap</a> contributors'
        }).addTo(map);

        var cityBounds = null;

        if (Array.isArray(config.bounds) && config.bounds.length === 2) {
            try {
                cityBounds = window.L.latLngBounds(config.bounds);
            } catch (error) {
                cityBounds = null;
            }
        }

        var districtLayers = {};
        var selectedDistrictId = String(districtSelect.value || '');
        var villageOptions = [];
        var selectedVillageId = '';
        var villageGeoLayers = {};
        var villageGeoGroup = null;
        var villageGeoDataReady = false;
        var PICKER_VILLAGE_ZOOM = 13;

        function selectedDistrictSlug() {
            if (districtSelect.selectedIndex < 0) {
                return '';
            }

            var option = districtSelect.options[districtSelect.selectedIndex];
            return option ? String(option.getAttribute('data-slug') || '') : '';
        }

        function selectedVillageSlug() {
            if (!villageSelect || villageSelect.disabled || villageSelect.selectedIndex < 0) {
                return '';
            }

            var option = villageSelect.options[villageSelect.selectedIndex];
            return option ? String(option.getAttribute('data-slug') || '') : '';
        }

        function captureVillages() {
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
                    districtId: option.getAttribute('data-district-id') || '',
                    districtSlug: option.getAttribute('data-district-slug') || '',
                    slug: option.getAttribute('data-slug') || ''
                });
            });
        }

        function syncVillages() {
            if (!villageSelect) {
                return;
            }

            if (villageOptions.length === 0) {
                villageSelect.disabled = true;
                villageSelect.value = '';
                selectedVillageId = '';
                return;
            }

            villageSelect.disabled = false;

            while (villageSelect.firstChild) {
                villageSelect.removeChild(villageSelect.firstChild);
            }

            var districtId = String(districtSelect.value || '');
            var placeholder = document.createElement('option');
            placeholder.value = '';
            placeholder.textContent = districtId === '' ? 'Pilih kecamatan dulu' : 'Pilih kelurahan';
            villageSelect.appendChild(placeholder);

            var exists = false;

            if (districtId !== '') {
                villageOptions.forEach(function (item) {
                    if (item.districtId !== districtId) {
                        return;
                    }

                    var option = document.createElement('option');
                    option.value = item.value;
                    option.textContent = item.name;
                    option.setAttribute('data-district-id', item.districtId);
                    option.setAttribute('data-district-slug', item.districtSlug);
                    option.setAttribute('data-slug', item.slug);

                    if (item.value === selectedVillageId) {
                        option.selected = true;
                        exists = true;
                    }

                    villageSelect.appendChild(option);
                });
            }

            if (!exists) {
                selectedVillageId = '';
            }

            villageSelect.value = selectedVillageId;
        }

        function villageStyle(slug, districtSlug) {
            var activeDistrict = selectedDistrictSlug();
            var activeVillage = selectedVillageSlug();
            var isSelected = activeVillage !== '' && activeVillage === slug;
            var inDistrict = activeDistrict === '' || activeDistrict === districtSlug;

            if (isSelected) {
                return {
                    color: '#0F766E',
                    weight: 2.2,
                    opacity: 0.95,
                    dashArray: '5 3',
                    fillColor: '#0D9488',
                    fillOpacity: 0.14,
                    interactive: false
                };
            }

            if (!inDistrict) {
                return {
                    color: '#94A3B8',
                    weight: 0.8,
                    opacity: 0.25,
                    dashArray: '3 4',
                    fillColor: '#94A3B8',
                    fillOpacity: 0.02,
                    interactive: false
                };
            }

            return {
                color: '#0F766E',
                weight: 1.1,
                opacity: 0.7,
                dashArray: '4 4',
                fillColor: '#0D9488',
                fillOpacity: 0.04,
                interactive: false
            };
        }

        function applyVillageStyles() {
            Object.keys(villageGeoLayers).forEach(function (slug) {
                var info = villageGeoLayers[slug];

                if (info && info.layer) {
                    info.layer.setStyle(villageStyle(slug, info.districtSlug));
                }
            });
        }

        function updateVillageVisibility() {
            if (!villageGeoGroup) {
                return;
            }

            if (map.getZoom() >= PICKER_VILLAGE_ZOOM) {
                if (!map.hasLayer(villageGeoGroup)) {
                    villageGeoGroup.addTo(map);
                }
            } else if (map.hasLayer(villageGeoGroup)) {
                map.removeLayer(villageGeoGroup);
            }
        }

        function districtStyle(id) {
            var isSelected = selectedDistrictId !== '' && String(id) === selectedDistrictId;

            return {
                color: isSelected ? '#E85F00' : '#FF6B00',
                weight: isSelected ? 2.5 : 1.2,
                opacity: isSelected ? 0.95 : 0.5,
                fillColor: '#FF6B00',
                fillOpacity: isSelected ? 0.16 : 0.05,
                interactive: false
            };
        }

        function applyDistrictStyles() {
            Object.keys(districtLayers).forEach(function (key) {
                districtLayers[key].setStyle(districtStyle(key));
            });

            applyVillageStyles();
            updateVillageVisibility();
        }

        function loadDistricts() {
            fetch(geojsonUrl, {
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
                        return;
                    }

                    var layer = window.L.geoJSON(data, {
                        style: function () {
                            return districtStyle('');
                        },
                        onEachFeature: function (feature, featureLayer) {
                            var properties = feature.properties || {};
                            var slug = String(properties.slug || '');
                            var name = String(properties.name || 'Kecamatan');

                            featureLayer.bindTooltip(name, { sticky: true, direction: 'auto' });

                            if (slug !== '') {
                                var option = null;

                                Array.prototype.forEach.call(districtSelect.options, function (item) {
                                    if (option === null && item.textContent.trim().toLowerCase() === name.trim().toLowerCase()) {
                                        option = item;
                                    }
                                });

                                if (option && option.value !== '') {
                                    districtLayers[option.value] = featureLayer;
                                }
                            }
                        }
                    }).addTo(map);

                    applyDistrictStyles();

                    if (!cityBounds) {
                        cityBounds = layer.getBounds();
                    }
                })
                .catch(function () {
                    // Poligon wilayah opsional; peta tetap dapat dipakai.
                });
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

                    villageGeoGroup = window.L.geoJSON(data, {
                        style: function (feature) {
                            var properties = feature.properties || {};
                            return villageStyle(String(properties.slug || ''), String(properties.district_slug || ''));
                        },
                        interactive: false,
                        onEachFeature: function (feature, featureLayer) {
                            var properties = feature.properties || {};
                            var slug = String(properties.slug || '');

                            if (slug === '') {
                                return;
                            }

                            villageGeoLayers[slug] = {
                                layer: featureLayer,
                                districtSlug: String(properties.district_slug || '')
                            };
                        }
                    });

                    villageGeoDataReady = true;
                    applyVillageStyles();
                    updateVillageVisibility();
                })
                .catch(function () {
                    // Fallback kosong: batas kelurahan opsional di peta formulir.
                });
        }

        var marker = null;
        var requestSeq = 0;
        var autoName = '';
        var geocodeSeq = 0;
        var geocodeCache = {};

        function setInputs(latitude, longitude) {
            latInput.value = Number(latitude).toFixed(7);
            lngInput.value = Number(longitude).toFixed(7);
        }

        function clearStatusError() {
            setStatus('', '');
        }

        function applyAutoName(name) {
            if (!nameInput || !name) {
                return;
            }

            var cleaned = String(name).replace(/\s+/g, ' ').trim();

            if (cleaned === '' || cleaned.length > 150) {
                return;
            }

            var current = String(nameInput.value || '').trim();

            if (current !== '' && current !== autoName) {
                return;
            }

            nameInput.value = cleaned;
            autoName = cleaned;
        }

        function pickGeocodeName(payload) {
            if (!payload || typeof payload !== 'object') {
                return '';
            }

            var address = payload.address && typeof payload.address === 'object' ? payload.address : {};
            var candidates = [
                payload.name,
                address.amenity,
                address.tourism,
                address.leisure,
                address.building,
                address.shop,
                address.office,
                address.road
            ];

            for (var i = 0; i < candidates.length; i++) {
                var value = candidates[i] ? String(candidates[i]).trim() : '';

                if (value !== '') {
                    return value;
                }
            }

            return '';
        }

        function reverseGeocode(latitude, longitude, fallbackName) {
            if (!nameInput) {
                return;
            }

            var current = String(nameInput.value || '').trim();

            if (current !== '' && current !== autoName) {
                return;
            }

            var seq = ++geocodeSeq;
            var key = Number(latitude).toFixed(5) + ',' + Number(longitude).toFixed(5);

            if (Object.prototype.hasOwnProperty.call(geocodeCache, key)) {
                applyAutoName(geocodeCache[key] || fallbackName);
                return;
            }

            var url = 'https://nominatim.openstreetmap.org/reverse?format=jsonv2&addressdetails=1&accept-language=id'
                + '&lat=' + encodeURIComponent(Number(latitude).toFixed(7))
                + '&lon=' + encodeURIComponent(Number(longitude).toFixed(7));

            fetch(url, { headers: { Accept: 'application/json' } })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status);
                    }

                    return response.json();
                })
                .then(function (payload) {
                    if (seq !== geocodeSeq) {
                        return;
                    }

                    var name = pickGeocodeName(payload);

                    geocodeCache[key] = name;
                    applyAutoName(name || fallbackName);
                })
                .catch(function () {
                    if (seq !== geocodeSeq) {
                        return;
                    }

                    applyAutoName(fallbackName);
                });
        }

        function detectDistrict(latitude, longitude) {
            var seq = ++requestSeq;

            setStatus('loading', 'Mendeteksi kecamatan dan kelurahan lokasi...');

            fetch(detectUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token
                },
                body: JSON.stringify({ latitude: latitude, longitude: longitude })
            })
                .then(function (response) {
                    return response.json().then(function (payload) {
                        return { ok: response.ok, payload: payload };
                    });
                })
                .then(function (result) {
                    if (seq !== requestSeq) {
                        return;
                    }

                    if (!result.ok || !result.payload || !result.payload.valid) {
                        var errors = result.payload && result.payload.errors ? result.payload.errors : {};
                        var message = errors.location || 'Lokasi tidak valid.';

                        setStatus('error', message);
                        return;
                    }

                    var district = result.payload.district || {};
                    var village = result.payload.village || {};
                    var id = String(district.id || '');

                    if (id !== '') {
                        districtSelect.value = id;
                        selectedDistrictId = id;
                    }

                    selectedVillageId = village.id ? String(village.id) : '';
                    syncVillages();
                    applyDistrictStyles();

                    if (village.name) {
                        setStatus('ok', 'Lokasi berada di Kelurahan ' + village.name + ', Kecamatan ' + (district.name || '-') + '.');
                    } else {
                        setStatus('ok', 'Lokasi berada di Kecamatan ' + (district.name || '-') + '.');
                    }

                    var fallbackName = village.name
                        ? 'Kelurahan ' + village.name + ', ' + (district.name || '')
                        : (district.name || '');

                    reverseGeocode(latitude, longitude, fallbackName);
                })
                .catch(function () {
                    if (seq !== requestSeq) {
                        return;
                    }

                    setStatus('error', 'Lokasi tidak dapat divalidasi. Periksa koneksi internet Anda.');
                });
        }

        function validateMatch() {
            var latitude = latInput.value.trim();
            var longitude = lngInput.value.trim();
            var districtId = String(districtSelect.value || '');
            var villageId = villageSelect && !villageSelect.disabled ? String(villageSelect.value || '') : '';
            selectedDistrictId = districtId;
            selectedVillageId = villageId;
            applyDistrictStyles();

            if (latitude === '' || longitude === '' || districtId === '') {
                clearStatusError();
                return;
            }

            var seq = ++requestSeq;
            setStatus('loading', 'Memeriksa kecocokan lokasi dengan kecamatan dan kelurahan...');

            fetch(validateUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token
                },
                body: JSON.stringify({
                    latitude: latitude,
                    longitude: longitude,
                    district_id: districtId,
                    village_id: villageId
                })
            })
                .then(function (response) {
                    return response.json().then(function (payload) {
                        return { ok: response.ok, payload: payload };
                    });
                })
                .then(function (result) {
                    if (seq !== requestSeq) {
                        return;
                    }

                    var payload = result.payload || {};

                    if (result.ok && payload.valid) {
                        var detected = payload.district || {};
                        var detectedVillage = payload.village || {};

                        if (detectedVillage.name) {
                            setStatus('ok', 'Lokasi sesuai dengan Kelurahan ' + detectedVillage.name + ', Kecamatan ' + (detected.name || '-') + '.');
                        } else {
                            setStatus('ok', 'Lokasi sesuai dengan Kecamatan ' + (detected.name || '-') + '.');
                        }

                        return;
                    }

                    var errors = payload.errors || {};
                    setStatus('error', errors.village_id || errors.district_id || errors.location || 'Lokasi tidak sesuai dengan kecamatan dan kelurahan yang dipilih.');
                })
                .catch(function () {
                    if (seq !== requestSeq) {
                        return;
                    }

                    setStatus('error', 'Kecocokan lokasi tidak dapat diperiksa. Periksa koneksi internet Anda.');
                });
        }

        function placeMarker(latitude, longitude, shouldDetect) {
            if (!isFinite(latitude) || !isFinite(longitude)) {
                return;
            }

            if (marker) {
                marker.setLatLng([latitude, longitude]);
            } else {
                marker = window.L.marker([latitude, longitude], {
                    draggable: true,
                    keyboard: true,
                    title: 'Lokasi event'
                }).addTo(map);

                marker.on('dragend', function () {
                    var position = marker.getLatLng();
                    setInputs(position.lat, position.lng);
                    detectDistrict(position.lat, position.lng);
                });
            }

            setInputs(latitude, longitude);

            if (shouldDetect !== false) {
                detectDistrict(latitude, longitude);
            }
        }

        var clickTimer = null;
        var suppressClickUntil = 0;

        map.on('click', function (event) {
            if (Date.now() < suppressClickUntil) {
                return;
            }

            window.clearTimeout(clickTimer);
            clickTimer = window.setTimeout(function () {
                placeMarker(event.latlng.lat, event.latlng.lng, true);
            }, 220);
        });

        map.on('dblclick', function (event) {
            window.clearTimeout(clickTimer);
            placeMarker(event.latlng.lat, event.latlng.lng, true);
        });

        // Tahan peta (sentuh atau klik kiri) untuk menaruh marker.
        var pressTimer = null;
        var pressOrigin = null;
        var LONG_PRESS_MS = 600;

        function cancelPress() {
            if (pressTimer !== null) {
                window.clearTimeout(pressTimer);
                pressTimer = null;
            }

            pressOrigin = null;
        }

        function startPress(clientX, clientY, target) {
            if (target && target.closest && target.closest('.leaflet-marker-icon, .leaflet-control')) {
                return;
            }

            cancelPress();
            pressOrigin = { x: clientX, y: clientY };
            pressTimer = window.setTimeout(function () {
                pressTimer = null;

                if (!pressOrigin) {
                    return;
                }

                var rect = mapEl.getBoundingClientRect();
                var containerPoint = window.L.point(pressOrigin.x - rect.left, pressOrigin.y - rect.top);
                var latlng = map.containerPointToLatLng(containerPoint);

                suppressClickUntil = Date.now() + 600;
                window.clearTimeout(clickTimer);
                placeMarker(latlng.lat, latlng.lng, true);

                if (navigator.vibrate) {
                    navigator.vibrate(30);
                }
            }, LONG_PRESS_MS);
        }

        function movePress(clientX, clientY) {
            if (!pressOrigin) {
                return;
            }

            if (Math.abs(clientX - pressOrigin.x) > 12 || Math.abs(clientY - pressOrigin.y) > 12) {
                cancelPress();
            }
        }

        mapEl.addEventListener('touchstart', function (event) {
            if (event.touches && event.touches.length === 1) {
                var touch = event.touches[0];
                startPress(touch.clientX, touch.clientY, event.target);
            } else {
                cancelPress();
            }
        }, { passive: true });

        mapEl.addEventListener('touchmove', function (event) {
            if (event.touches && event.touches.length === 1) {
                movePress(event.touches[0].clientX, event.touches[0].clientY);
            } else {
                cancelPress();
            }
        }, { passive: true });

        mapEl.addEventListener('touchend', cancelPress, { passive: true });
        mapEl.addEventListener('touchcancel', cancelPress, { passive: true });

        mapEl.addEventListener('mousedown', function (event) {
            if (event.button === 0) {
                startPress(event.clientX, event.clientY, event.target);
            }
        });

        mapEl.addEventListener('mousemove', function (event) {
            movePress(event.clientX, event.clientY);
        });

        mapEl.addEventListener('mouseup', cancelPress);
        mapEl.addEventListener('mouseleave', cancelPress);

        districtSelect.addEventListener('change', function () {
            selectedDistrictId = String(districtSelect.value || '');
            selectedVillageId = '';
            syncVillages();
            applyDistrictStyles();
            validateMatch();
        });

        if (villageSelect) {
            villageSelect.addEventListener('change', function () {
                selectedVillageId = String(villageSelect.value || '');
                applyDistrictStyles();
                validateMatch();
            });
        }

        map.on('zoomend', updateVillageVisibility);

        function performLocate() {
            if (!('geolocation' in navigator) || !navigator.geolocation) {
                toast('warning', 'Browser Anda tidak mendukung fitur lokasi.');
                return;
            }

            setStatus('loading', 'Mengambil lokasi Anda...');

            navigator.geolocation.getCurrentPosition(
                function (position) {
                    var latitude = Number(position.coords.latitude);
                    var longitude = Number(position.coords.longitude);

                    map.setView([latitude, longitude], 16);
                    placeMarker(latitude, longitude, true);
                },
                function (error) {
                    var code = error && typeof error.code === 'number' ? error.code : 0;

                    if (code === 1 && window.NgumpulPermission && typeof window.NgumpulPermission.showDenied === 'function') {
                        window.NgumpulPermission.showDenied('location', locateUser);
                    }

                    setStatus('error', 'Lokasi Anda tidak dapat ditentukan. Pastikan izin lokasi diizinkan.');
                },
                { enableHighAccuracy: false, timeout: 10000, maximumAge: 60000 }
            );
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

        var initialLat = parseFloat(String(initial.latitude || '').replace(',', '.'));
        var initialLng = parseFloat(String(initial.longitude || '').replace(',', '.'));
        selectedVillageId = villageSelect && !villageSelect.disabled ? String(villageSelect.value || '') : '';
        captureVillages();
        if (initial.villageId !== undefined && initial.villageId !== null && initial.villageId !== '') {
            var initialVillageId = String(initial.villageId);
            var hasInitialVillage = false;

            Array.prototype.forEach.call(villageSelect.options, function (option) {
                if (option.value === initialVillageId) {
                    hasInitialVillage = true;
                }
            });

            if (hasInitialVillage) {
                selectedVillageId = initialVillageId;
            }
        }
        syncVillages();

        loadDistricts();
        loadVillages();

        if (isFinite(initialLat) && isFinite(initialLng) && initial.latitude !== '' && initial.longitude !== '') {
            placeMarker(initialLat, initialLng, false);
            map.setView([initialLat, initialLng], 15);

            if (String(districtSelect.value || '') !== '') {
                validateMatch();
            }
        } else if (cityBounds) {
            map.fitBounds(cityBounds, { padding: [16, 16] });
        } else {
            map.setView([-6.017, 106.055], 12);
        }

        window.setTimeout(function () {
            map.invalidateSize();
        }, 200);

        window.addEventListener('resize', function () {
            map.invalidateSize();
        });

        refreshIcons();
    }

    function initContactBuilder() {
        var root = document.querySelector('[data-contact-builder]');

        if (!root) {
            return;
        }

        var rowsEl = root.querySelector('[data-contact-rows]');
        var addBtn = root.querySelector('[data-contact-add]');
        var template = root.querySelector('[data-contact-template]');

        if (!rowsEl || !addBtn || !template) {
            return;
        }

        function getRows() {
            return Array.prototype.slice.call(rowsEl.querySelectorAll('[data-contact-row]'));
        }

        function reindex() {
            getRows().forEach(function (row, index) {
                var typeSelect = row.querySelector('[data-contact-type]');
                var valueInput = row.querySelector('[data-contact-value]');
                var typeWrap = row.querySelector('.event-contact-type');
                var valueWrap = row.querySelector('.event-contact-field-value');
                var typeLabel = typeWrap ? typeWrap.querySelector('label') : null;
                var valueLabel = valueWrap ? valueWrap.querySelector('label') : null;

                if (typeSelect) {
                    typeSelect.id = 'event-contact-type-' + index;
                    typeSelect.name = 'contacts[' + index + '][type]';
                }

                if (valueInput) {
                    valueInput.id = 'event-contact-value-' + index;
                    valueInput.name = 'contacts[' + index + '][value]';
                }

                if (typeLabel) {
                    typeLabel.setAttribute('for', 'event-contact-type-' + index);
                }

                if (valueLabel) {
                    valueLabel.setAttribute('for', 'event-contact-value-' + index);
                }
            });
        }

        function syncEmpty() {
            var empty = root.querySelector('[data-contact-empty]');

            if (empty) {
                empty.hidden = getRows().length > 0;
            }
        }

        function syncPlaceholder(row) {
            if (!row) {
                return;
            }

            var select = row.querySelector('[data-contact-type]');
            var input = row.querySelector('[data-contact-value]');

            if (!select || !input) {
                return;
            }

            var option = select.options[select.selectedIndex];
            input.placeholder = option ? String(option.getAttribute('data-placeholder') || '') : '';
        }

        rowsEl.addEventListener('change', function (event) {
            var select = event.target.closest ? event.target.closest('[data-contact-type]') : null;

            if (select) {
                syncPlaceholder(select.closest('[data-contact-row]'));
            }
        });

        rowsEl.addEventListener('click', function (event) {
            var removeBtn = event.target.closest ? event.target.closest('[data-contact-remove]') : null;

            if (!removeBtn) {
                return;
            }

            var row = removeBtn.closest('[data-contact-row]');

            if (row && row.parentNode) {
                row.parentNode.removeChild(row);
                reindex();
                syncEmpty();
            }
        });

        addBtn.addEventListener('click', function () {
            var fragment = template.content.cloneNode(true);
            rowsEl.appendChild(fragment);

            var allRows = getRows();
            var newRow = allRows[allRows.length - 1] || null;

            reindex();
            syncEmpty();
            syncPlaceholder(newRow);
            refreshIcons();

            if (newRow) {
                var input = newRow.querySelector('[data-contact-value]');

                if (input) {
                    input.focus();
                }
            }
        });

        reindex();
        getRows().forEach(syncPlaceholder);
        syncEmpty();
    }

    function initTimePicker() {
        var dialog = document.getElementById('event-time-picker');

        if (!dialog) {
            return;
        }

        var face = dialog.querySelector('[data-time-clock-face]');
        var hand = dialog.querySelector('[data-time-clock-hand]');
        var preview = dialog.querySelector('[data-time-preview]');
        var label = dialog.querySelector('[data-time-modal-label]');
        var hint = dialog.querySelector('[data-time-modal-hint]');
        var confirmBtn = dialog.querySelector('[data-time-confirm]');
        var stepBtns = dialog.querySelectorAll('[data-time-step]');
        var openers = document.querySelectorAll('[data-time-open]');

        if (!face || !confirmBtn) {
            return;
        }

        var activeInput = null;
        var step = 'hour';
        var hour = 9;
        var minute = 0;
        var hasSelection = false;

        function pad(value) {
            return (value < 10 ? '0' : '') + value;
        }

        function parseTime(value) {
            var match = String(value || '').trim().match(/^(\d{1,2}):(\d{2})$/);

            if (!match) {
                return null;
            }

            var parsedHour = parseInt(match[1], 10);
            var parsedMinute = parseInt(match[2], 10);

            if (!isFinite(parsedHour) || !isFinite(parsedMinute) || parsedHour < 0 || parsedHour > 23 || parsedMinute < 0 || parsedMinute > 59) {
                return null;
            }

            return { hour: parsedHour, minute: parsedMinute };
        }

        function updatePreview() {
            if (preview) {
                preview.textContent = hasSelection ? pad(hour) + ':' + pad(minute) : '--:--';
            }

            confirmBtn.disabled = !hasSelection;

            if (!hand) {
                return;
            }

            if (!hasSelection) {
                hand.style.opacity = '0';
                return;
            }

            var angle = step === 'hour' ? (hour / 24) * 360 : (minute / 60) * 360;
            hand.style.opacity = '1';
            hand.style.transform = 'translate(-50%, -100%) rotate(' + angle + 'deg)';
        }

        function renderFace() {
            while (face.firstChild) {
                face.removeChild(face.firstChild);
            }

            var values = [];
            var i;

            if (step === 'hour') {
                for (i = 0; i < 24; i++) {
                    values.push(i);
                }
            } else {
                for (i = 0; i < 60; i += 5) {
                    values.push(i);
                }
            }

            values.forEach(function (value) {
                var button = document.createElement('button');
                var ratio = step === 'hour' ? value / 24 : value / 60;
                var angle = ratio * Math.PI * 2 - Math.PI / 2;
                var radius = 41;
                var selected = step === 'hour'
                    ? hasSelection && value === hour
                    : hasSelection && value === minute;

                button.type = 'button';
                button.className = 'event-time-clock-btn' + (selected ? ' is-selected' : '');
                button.textContent = pad(value);
                button.style.left = (50 + Math.cos(angle) * radius) + '%';
                button.style.top = (50 + Math.sin(angle) * radius) + '%';
                button.setAttribute('aria-label', (step === 'hour' ? 'Jam ' : 'Menit ') + pad(value));
                button.setAttribute('aria-pressed', selected ? 'true' : 'false');

                button.addEventListener('click', function () {
                    if (step === 'hour') {
                        hour = value;
                        hasSelection = true;
                        setStep('minute');
                        return;
                    }

                    minute = value;
                    hasSelection = true;
                    renderFace();
                    updatePreview();
                });

                face.appendChild(button);
            });
        }

        function setStep(nextStep) {
            step = nextStep === 'minute' ? 'minute' : 'hour';

            Array.prototype.forEach.call(stepBtns, function (button) {
                var active = button.getAttribute('data-time-step') === step;
                button.classList.toggle('is-active', active);
                button.setAttribute('aria-selected', active ? 'true' : 'false');
            });

            if (hint) {
                hint.textContent = step === 'hour'
                    ? 'Pilih jam (00–23), lalu pilih menit.'
                    : 'Pilih menit kelipatan 5, lalu tekan Pakai Waktu.';
            }

            renderFace();
            updatePreview();
        }

        Array.prototype.forEach.call(stepBtns, function (button) {
            button.addEventListener('click', function () {
                setStep(button.getAttribute('data-time-step'));
            });
        });

        Array.prototype.forEach.call(openers, function (button) {
            button.addEventListener('click', function () {
                var targetId = button.getAttribute('data-time-target') || '';
                activeInput = targetId ? document.getElementById(targetId) : null;

                var parsed = activeInput ? parseTime(activeInput.value) : null;

                if (parsed) {
                    hour = parsed.hour;
                    minute = parsed.minute;
                    hasSelection = true;
                } else {
                    var now = new Date();
                    hour = now.getHours();
                    minute = 0;
                    hasSelection = false;
                }

                if (label) {
                    label.textContent = button.getAttribute('data-time-label') || 'Waktu';
                }

                if (typeof dialog.showModal === 'function') {
                    if (!dialog.open) {
                        dialog.showModal();
                    }

                    document.documentElement.classList.add('modal-open');
                } else {
                    dialog.setAttribute('open', '');
                }

                setStep('hour');
            });
        });

        confirmBtn.addEventListener('click', function () {
            if (!hasSelection || !activeInput) {
                return;
            }

            var value = pad(hour) + ':' + pad(minute);
            activeInput.value = value;
            activeInput.dispatchEvent(new Event('input', { bubbles: true }));
            activeInput.dispatchEvent(new Event('change', { bubbles: true }));

            if (typeof dialog.close === 'function') {
                dialog.close();
            } else {
                dialog.removeAttribute('open');
            }

            activeInput.focus();
        });
    }

    function initViewMap() {
        var mapEl = document.querySelector('[data-event-view-map]');

        if (!mapEl) {
            return;
        }

        if (!window.L || typeof window.L.map !== 'function') {
            return;
        }

        var latitude = parseFloat(mapEl.getAttribute('data-latitude') || '');
        var longitude = parseFloat(mapEl.getAttribute('data-longitude') || '');
        var title = mapEl.getAttribute('data-title') || 'Lokasi event';

        if (!isFinite(latitude) || !isFinite(longitude)) {
            return;
        }

        var map = window.L.map(mapEl, {
            zoomControl: true,
            dragging: false,
            scrollWheelZoom: false,
            doubleClickZoom: false,
            minZoom: 9,
            maxZoom: 18
        });

        window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap</a> contributors'
        }).addTo(map);

        var pin = window.L.divIcon({
            className: 'event-pick-pin',
            html: '<span class="event-pick-pin-dot"></span>',
            iconSize: [26, 26],
            iconAnchor: [13, 13]
        });

        window.L.marker([latitude, longitude], { icon: pin, keyboard: false, title: title }).addTo(map);
        map.setView([latitude, longitude], 15);

        window.setTimeout(function () {
            map.invalidateSize();
        }, 200);
    }

    function initPosterPreview() {
        var input = document.querySelector('[data-poster-input]');

        if (!input) {
            return;
        }

        var field = input.closest('[data-poster-field]');
        var dropzone = document.querySelector('[data-poster-dropzone]');
        var preview = document.querySelector('[data-poster-preview]');
        var previewImg = document.querySelector('[data-poster-preview-img]');
        var nameEl = document.querySelector('[data-poster-name]');
        var removeInput = document.querySelector('[data-poster-remove]');
        var changeBtn = document.querySelector('[data-poster-change]');
        var deleteBtn = document.querySelector('[data-poster-delete]');
        var maxSize = parseInt(input.getAttribute('data-max-size') || '0', 10) || 0;
        var currentPoster = field ? (field.getAttribute('data-current-poster') || '') : '';
        var currentName = field ? (field.getAttribute('data-current-name') || '') : '';
        var objectUrl = '';

        function revokeObjectUrl() {
            if (objectUrl && window.URL && typeof window.URL.revokeObjectURL === 'function') {
                window.URL.revokeObjectURL(objectUrl);
            }

            objectUrl = '';
        }

        function formatSize(bytes) {
            return Math.ceil(bytes / 1024) + ' KB';
        }

        function showCurrent() {
            var removed = removeInput && removeInput.checked;

            if (currentPoster !== '' && !removed) {
                if (previewImg) {
                    previewImg.src = currentPoster;
                }

                if (nameEl) {
                    nameEl.textContent = currentName !== '' ? 'Poster saat ini: ' + currentName : '';
                }

                if (preview) {
                    preview.hidden = false;
                }

                if (dropzone) {
                    dropzone.hidden = true;
                }
            } else {
                if (preview) {
                    preview.hidden = true;
                }

                if (dropzone) {
                    dropzone.hidden = false;
                }

                if (previewImg) {
                    previewImg.removeAttribute('src');
                }

                if (nameEl) {
                    nameEl.textContent = '';
                }
            }
        }

        function validateFile(file) {
            if (!file) {
                return false;
            }

            if (!/^image\/(jpeg|png|webp)$/.test(file.type)) {
                toast('warning', 'Format poster harus JPG, PNG, atau WEBP.');

                return false;
            }

            if (maxSize > 0 && file.size > maxSize) {
                var limit = Math.round((maxSize / 1048576) * 100) / 100;
                toast('warning', 'Ukuran poster maksimal ' + limit + ' MB.');

                return false;
            }

            return true;
        }

        function showSelected(file) {
            if (!validateFile(file)) {
                input.value = '';
                showCurrent();

                return;
            }

            if (removeInput) {
                removeInput.checked = false;
            }

            revokeObjectUrl();

            if (previewImg && window.URL && typeof window.URL.createObjectURL === 'function') {
                objectUrl = window.URL.createObjectURL(file);
                previewImg.src = objectUrl;
            }

            if (nameEl) {
                nameEl.textContent = file.name + ' (' + formatSize(file.size) + ')';
            }

            if (preview) {
                preview.hidden = false;
            }

            if (dropzone) {
                dropzone.hidden = true;
            }
        }

        input.addEventListener('change', function () {
            var file = input.files && input.files[0];

            if (!file) {
                showCurrent();

                return;
            }

            showSelected(file);
        });

        if (changeBtn) {
            changeBtn.addEventListener('click', function () {
                input.click();
            });
        }

        if (deleteBtn) {
            deleteBtn.addEventListener('click', function () {
                revokeObjectUrl();
                input.value = '';

                if (removeInput) {
                    removeInput.checked = currentPoster !== '';
                }

                showCurrent();
            });
        }

        if (removeInput) {
            removeInput.addEventListener('change', function () {
                if (removeInput.checked) {
                    revokeObjectUrl();
                    input.value = '';
                    showCurrent();
                }
            });
        }

        if (dropzone) {
            ['dragenter', 'dragover'].forEach(function (eventName) {
                dropzone.addEventListener(eventName, function (event) {
                    event.preventDefault();
                    event.stopPropagation();
                    dropzone.classList.add('is-dragover');
                });
            });

            ['dragleave', 'dragend'].forEach(function (eventName) {
                dropzone.addEventListener(eventName, function (event) {
                    event.preventDefault();
                    dropzone.classList.remove('is-dragover');
                });
            });

            dropzone.addEventListener('drop', function (event) {
                event.preventDefault();
                event.stopPropagation();
                dropzone.classList.remove('is-dragover');

                var dataTransfer = event.dataTransfer;
                var file = dataTransfer && dataTransfer.files && dataTransfer.files[0];

                if (!file || !validateFile(file)) {
                    return;
                }

                try {
                    var transfer = new DataTransfer();
                    transfer.items.add(file);
                    input.files = transfer.files;
                } catch (error) {
                    toast('warning', 'Gunakan tombol unggah untuk memilih poster.');

                    return;
                }

                showSelected(file);
            });
        }

        showCurrent();
    }

    function initPriceToggle() {
        var select = document.querySelector('[data-price-type]');

        if (!select) {
            return;
        }

        var field = document.querySelector('[data-price-field]');
        var input = field ? field.querySelector('input[data-price-input], input[name="price"]') : null;

        function formatPrice(keepCaret) {
            if (!input) {
                return;
            }

            var raw = input.value;
            var caret = input.selectionStart;
            var digitsBefore = keepCaret && typeof caret === 'number'
                ? raw.slice(0, caret).replace(/\D/g, '').length
                : null;
            var cleaned = raw.replace(/[^\d,]/g, '');

            if (cleaned === '') {
                input.value = '';
                return;
            }

            var parts = cleaned.split(',');
            var wholeDigits = parts[0].replace(/^0+(?=\d)/, '');
            var whole = wholeDigits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            var formatted = whole;

            if (parts.length > 1) {
                var decimals = parts.slice(1).join('').slice(0, 2);
                formatted = (whole !== '' ? whole : '0') + ',' + decimals;
            }

            input.value = formatted;

            if (digitsBefore !== null && document.activeElement === input) {
                var position = 0;
                var seen = 0;

                while (position < formatted.length && seen < digitsBefore) {
                    if (/\d/.test(formatted.charAt(position))) {
                        seen++;
                    }
                    position++;
                }

                input.setSelectionRange(position, position);
            }
        }

        function sync() {
            var isPaid = select.value === 'paid';

            if (field) {
                field.hidden = !isPaid;
            }

            if (input) {
                input.required = isPaid;

                if (!isPaid) {
                    input.value = '';
                } else {
                    formatPrice(false);
                }
            }
        }

        if (input) {
            input.addEventListener('input', function () {
                formatPrice(true);
            });
            input.addEventListener('blur', function () {
                input.value = input.value.replace(/,$/, '');
            });
        }

        select.addEventListener('change', sync);
        sync();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
