/**
 * NGUMPULCILEGON — UMKM Registration: pratinjau file dan pemilih lokasi peta.
 */
(function () {
    'use strict';

    function initPreview(inputSelector, previewSelector, placeholderSelector, removeSelector, allowedMessage) {
        var input = document.querySelector(inputSelector);
        var preview = document.querySelector(previewSelector);
        var placeholder = document.querySelector(placeholderSelector);
        var remove = document.querySelector(removeSelector);

        if (!input) {
            return;
        }

        function showPlaceholder() {
            if (preview) {
                preview.hidden = true;
                preview.removeAttribute('src');
            }
            if (placeholder) {
                placeholder.hidden = false;
            }
        }

        function showPreview(url) {
            if (!preview) {
                return;
            }
            preview.src = url;
            preview.hidden = false;
            if (placeholder) {
                placeholder.hidden = true;
            }
        }

        input.addEventListener('change', function () {
            var file = input.files && input.files[0] ? input.files[0] : null;

            if (!file) {
                return;
            }

            if (!/^image\/(jpeg|png|webp)$/.test(file.type)) {
                if (window.Ngumpul && typeof window.Ngumpul.toast === 'function') {
                    window.Ngumpul.toast({ type: 'warning', message: allowedMessage });
                }
                input.value = '';
                return;
            }

            if (remove) {
                remove.checked = false;
            }

            if (typeof FileReader !== 'undefined') {
                var reader = new FileReader();
                reader.onload = function (event) {
                    if (event.target && typeof event.target.result === 'string') {
                        showPreview(event.target.result);
                    }
                };
                reader.readAsDataURL(file);
            }
        });

        if (remove) {
            remove.addEventListener('change', function () {
                if (remove.checked && (!input.files || input.files.length === 0)) {
                    showPlaceholder();
                }
            });
        }
    }

    function initMap() {
        var mapNode = document.querySelector('[data-umkmreg-map]');
        var configNode = document.getElementById('umkm-registration-map-config');
        var latInput = document.querySelector('[data-umkmreg-lat]');
        var lngInput = document.querySelector('[data-umkmreg-lng]');

        if (!mapNode || !configNode || !latInput || !lngInput || !window.L) {
            return;
        }

        var config = {};
        try {
            config = JSON.parse(configNode.textContent || '{}');
        } catch (error) {
            return;
        }

        if (typeof window.L.map !== 'function') {
            return;
        }

        var map = window.L.map(mapNode, { scrollWheelZoom: true });

        if (Array.isArray(config.bounds) && config.bounds.length === 2) {
            try {
                map.fitBounds(window.L.latLngBounds(config.bounds));
            } catch (error) {
                map.setView([-6.0027, 106.0531], 12);
            }
        } else {
            map.setView([-6.0027, 106.0531], 12);
        }

        window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap</a> contributors'
        }).addTo(map);

        if (config.geojsonUrl) {
            fetch(config.geojsonUrl, { credentials: 'same-origin' })
                .then(function (response) { return response.ok ? response.json() : null; })
                .then(function (geojson) {
                    if (!geojson || !window.L.geoJSON) {
                        return;
                    }
                    window.L.geoJSON(geojson, {
                        style: {
                            color: '#FF6B00',
                            weight: 1.5,
                            fillColor: '#FF6B00',
                            fillOpacity: 0.06
                        },
                        interactive: false
                    }).addTo(map);
                })
                .catch(function () {});
        }

        var marker = null;

        function placeMarker(latitude, longitude, pan) {
            latitude = Number(latitude);
            longitude = Number(longitude);
            if (!isFinite(latitude) || !isFinite(longitude)) {
                return;
            }
            if (marker) {
                marker.setLatLng([latitude, longitude]);
            } else {
                marker = window.L.marker([latitude, longitude]).addTo(map);
            }
            if (pan) {
                map.setView([latitude, longitude], Math.max(map.getZoom(), 16));
            }
        }

        latInput.addEventListener('change', function () {
            if (latInput.value.trim() !== '' && lngInput.value.trim() !== '') {
                placeMarker(latInput.value, lngInput.value, true);
            }
        });

        lngInput.addEventListener('change', function () {
            if (latInput.value.trim() !== '' && lngInput.value.trim() !== '') {
                placeMarker(latInput.value, lngInput.value, true);
            }
        });

        map.on('click', function (event) {
            latInput.value = Number(event.latlng.lat).toFixed(7);
            lngInput.value = Number(event.latlng.lng).toFixed(7);
            placeMarker(event.latlng.lat, event.latlng.lng, false);
        });

        if (latInput.value.trim() !== '' && lngInput.value.trim() !== '') {
            placeMarker(latInput.value, lngInput.value, true);
        }
    }

    function init() {
        initPreview('[data-umkmreg-logo-input]', '[data-umkmreg-logo-preview]', '[data-umkmreg-logo-placeholder]', '[data-umkmreg-logo-remove]', 'Format logo harus JPG, PNG, atau WEBP.');
        initPreview('[data-umkmreg-photo-input]', '[data-umkmreg-photo-preview]', '[data-umkmreg-photo-placeholder]', '[data-umkmreg-photo-remove]', 'Format foto harus JPG, PNG, atau WEBP.');
        initMap();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
