/* ==========================================================================
   CILEGON LIVE — interaksi halaman Jelajahi Event
   - Countdown real-time berbasis waktu server (tanpa ketergantungan jam perangkat)
   - Loading state untuk pencarian, filter, dan pagination
   - Sinkronisasi kolom pencarian hero dan daftar event
   ========================================================================== */
(function () {
    'use strict';

    var page = document.querySelector('[data-cl-page]');

    if (!page) {
        return;
    }

    var serverNow = parseInt(page.getAttribute('data-server-now') || '0', 10);
    var timeOffset = serverNow > 0 ? serverNow - Date.now() : 0;

    function pad2(value) {
        return value < 10 ? '0' + value : String(value);
    }

    function formatRemaining(ms) {
        var totalSeconds = Math.max(0, Math.ceil(ms / 1000));
        var days = Math.floor(totalSeconds / 86400);
        totalSeconds %= 86400;
        var hours = Math.floor(totalSeconds / 3600);
        totalSeconds %= 3600;
        var minutes = Math.floor(totalSeconds / 60);
        var seconds = totalSeconds % 60;

        if (days > 0) {
            return days + ' hari ' + pad2(hours) + ' jam ' + pad2(minutes) + ' mnt';
        }

        if (hours > 0) {
            return pad2(hours) + ' jam ' + pad2(minutes) + ' mnt ' + pad2(seconds) + ' dtk';
        }

        if (minutes > 0) {
            return pad2(minutes) + ' mnt ' + pad2(seconds) + ' dtk';
        }

        return pad2(seconds) + ' dtk';
    }

    /* ---------------------------------------------------------------------
     * Countdown
     * ------------------------------------------------------------------- */

    var countdowns = Array.prototype.slice.call(page.querySelectorAll('[data-countdown]'));

    function updateCountdowns() {
        var now = Date.now() + timeOffset;

        countdowns.forEach(function (el) {
            var target = parseInt(el.getAttribute('data-countdown-to') || '0', 10);
            var valueEl = el.querySelector('[data-countdown-value]');

            if (!target || target <= 0 || !valueEl) {
                return;
            }

            var remaining = target - now;

            if (remaining <= 0) {
                if (el.getAttribute('data-countdown-state') !== 'done') {
                    el.setAttribute('data-countdown-state', 'done');
                    el.classList.add('is-done');
                    valueEl.textContent = el.getAttribute('data-countdown-done') || 'Dimulai sekarang';
                }

                return;
            }

            if (el.getAttribute('data-countdown-state') === 'done') {
                el.removeAttribute('data-countdown-state');
                el.classList.remove('is-done');
            }

            valueEl.textContent = formatRemaining(remaining);
        });
    }

    if (countdowns.length > 0) {
        updateCountdowns();
        window.setInterval(updateCountdowns, 1000);
    }

    /* ---------------------------------------------------------------------
     * Sinkronisasi kata kunci pencarian (hero <-> panel filter)
     * ------------------------------------------------------------------- */

    var searchInputs = Array.prototype.slice.call(page.querySelectorAll('[data-cl-search-input]'));

    if (searchInputs.length > 1) {
        searchInputs.forEach(function (input) {
            input.addEventListener('input', function () {
                searchInputs.forEach(function (other) {
                    if (other !== input && other.value !== input.value) {
                        other.value = input.value;
                    }
                });
            });
        });
    }

    /* ---------------------------------------------------------------------
     * Loading state
     * ------------------------------------------------------------------- */

    var loadingBar = page.querySelector('[data-cl-loading]');

    function startLoading(form) {
        if (loadingBar) {
            loadingBar.classList.add('is-active');
        }

        page.setAttribute('aria-busy', 'true');

        if (form) {
            var submit = form.querySelector('[data-cl-submit], button[type="submit"]');

            if (submit) {
                submit.classList.add('is-loading');
                submit.setAttribute('aria-busy', 'true');
            }
        }
    }

    function stopLoading() {
        if (loadingBar) {
            loadingBar.classList.remove('is-active');
        }

        page.removeAttribute('aria-busy');

        page.querySelectorAll('[data-cl-submit].is-loading, button[type="submit"].is-loading').forEach(function (button) {
            button.classList.remove('is-loading');
            button.removeAttribute('aria-busy');
        });
    }

    page.querySelectorAll('[data-cl-search-form], [data-cl-filter-form]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (event.defaultPrevented) {
                return;
            }

            startLoading(form);
        });
    });

    page.querySelectorAll('.pagination a[href], a.explore-reset-link[href]').forEach(function (link) {
        link.addEventListener('click', function (event) {
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) {
                return;
            }

            startLoading(null);
        });
    });

    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            stopLoading();
            updateCountdowns();
        }
    });
})();
