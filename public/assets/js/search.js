(function () {
    'use strict';

    var GROUP_ORDER = ['event', 'komunitas', 'tempat', 'umkm', 'produk', 'pengguna'];
    var GROUP_LABELS = {
        event: 'Event',
        komunitas: 'Komunitas',
        tempat: 'Tempat',
        umkm: 'UMKM',
        produk: 'Produk',
        pengguna: 'Pengguna'
    };

    function refreshIcons() {
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    }

    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) {
            node.className = className;
        }
        if (typeof text === 'string') {
            node.textContent = text;
        }
        return node;
    }

    function icon(name) {
        var i = document.createElement('i');
        i.setAttribute('data-lucide', name);
        i.setAttribute('aria-hidden', 'true');
        return i;
    }

    function readConfig() {
        var node = document.getElementById('global-search-config');
        if (!node) {
            return null;
        }
        try {
            var parsed = JSON.parse(node.textContent || '{}');
            return parsed && typeof parsed === 'object' ? parsed : null;
        } catch (error) {
            return null;
        }
    }

    var config = readConfig();

    /* ------------------------------------------------------------------
     * Clear button untuk input pencarian (overlay & hero halaman)
     * ------------------------------------------------------------------ */
    function bindInputClear(input, clearButton) {
        if (!input || !clearButton) {
            return;
        }
        var sync = function () {
            clearButton.hidden = input.value.trim() === '';
        };
        input.addEventListener('input', sync);
        clearButton.addEventListener('click', function () {
            input.value = '';
            sync();
            input.focus();
            input.dispatchEvent(new Event('input', { bubbles: true }));
        });
        sync();
    }

    document.querySelectorAll('[data-search-input-clear]').forEach(function (button) {
        var form = button.closest('form');
        if (!form) {
            return;
        }
        var input = form.querySelector('input[name="q"]');
        bindInputClear(input, button);
    });

    /* ------------------------------------------------------------------
     * Overlay Global Search + autocomplete + riwayat
     * ------------------------------------------------------------------ */
    var dialog = document.getElementById('global-search-dialog');
    if (!dialog || !config) {
        return;
    }

    var form = dialog.querySelector('[data-global-search-form]');
    var input = dialog.querySelector('[data-global-search-input]');
    var clearButton = dialog.querySelector('[data-global-search-clear]');
    var closeButton = dialog.querySelector('[data-global-search-close]');
    var historySection = dialog.querySelector('[data-global-search-history-section]');
    var historyList = dialog.querySelector('[data-global-search-history]');
    var historyEmpty = dialog.querySelector('[data-global-search-history-empty]');
    var historyClear = dialog.querySelector('[data-global-search-history-clear]');
    var stateEl = dialog.querySelector('[data-global-search-state]');
    var resultsEl = dialog.querySelector('[data-global-search-results]');

    var debounceTimer = null;
    var requestToken = 0;
    var lastQuery = '';

    bindInputClear(input, clearButton);

    function openDialog() {
        if (typeof dialog.showModal === 'function') {
            if (!dialog.open) {
                dialog.showModal();
            }
        } else {
            dialog.setAttribute('open', 'open');
        }
        document.body.classList.add('gs-open');
        window.setTimeout(function () {
            input.focus();
            input.select();
        }, 30);
        loadHistory();
    }

    function closeDialog() {
        if (typeof dialog.close === 'function' && dialog.open) {
            dialog.close();
        } else {
            dialog.removeAttribute('open');
        }
        document.body.classList.remove('gs-open');
    }

    document.querySelectorAll('[data-global-search-open]').forEach(function (trigger) {
        trigger.addEventListener('click', openDialog);
    });

    if (closeButton) {
        closeButton.addEventListener('click', closeDialog);
    }

    dialog.addEventListener('click', function (event) {
        if (event.target === dialog) {
            closeDialog();
        }
    });

    dialog.addEventListener('close', function () {
        document.body.classList.remove('gs-open');
    });

    document.addEventListener('keydown', function (event) {
        if (event.key !== '/' || event.ctrlKey || event.metaKey || event.altKey) {
            return;
        }
        var target = event.target;
        var tag = target && target.tagName ? target.tagName.toLowerCase() : '';
        if (tag === 'input' || tag === 'textarea' || tag === 'select' || (target && target.isContentEditable)) {
            return;
        }
        if (document.querySelector('dialog[open]')) {
            return;
        }
        event.preventDefault();
        openDialog();
    });

    function setState(mode, message, retry) {
        if (!stateEl) {
            return;
        }
        stateEl.innerHTML = '';
        stateEl.hidden = mode === 'hidden';

        if (mode === 'hidden') {
            return;
        }

        if (mode === 'loading') {
            stateEl.className = 'gs-state is-loading';
            var spinner = el('span', 'gs-spinner');
            spinner.setAttribute('aria-hidden', 'true');
            stateEl.appendChild(spinner);
            stateEl.appendChild(el('span', '', message || 'Mencari...'));
            return;
        }

        stateEl.className = 'gs-state' + (mode === 'error' ? ' is-error' : '');
        stateEl.appendChild(el('p', 'gs-state-text', message || ''));

        if (typeof retry === 'function') {
            var retryBtn = el('button', 'gs-text-btn', 'Coba lagi');
            retryBtn.type = 'button';
            retryBtn.addEventListener('click', retry);
            stateEl.appendChild(retryBtn);
        }
    }

    function showHistory(show) {
        if (historySection) {
            historySection.hidden = !show;
        }
    }

    function renderHistory(items) {
        if (!historyList) {
            return;
        }
        historyList.innerHTML = '';

        var list = Array.isArray(items) ? items : [];
        if (historyEmpty) {
            historyEmpty.hidden = list.length > 0;
        }
        if (historyClear) {
            historyClear.hidden = list.length === 0;
        }

        list.forEach(function (item) {
            var keyword = String(item && item.keyword ? item.keyword : '');
            if (!keyword) {
                return;
            }
            var row = el('div', 'gs-history-item');
            var link = el('a', 'gs-history-link');
            link.href = config.searchUrl + '?q=' + encodeURIComponent(keyword);
            link.appendChild(icon('history'));
            link.appendChild(el('span', '', keyword));

            var removeBtn = el('button', 'gs-history-remove');
            removeBtn.type = 'button';
            removeBtn.setAttribute('aria-label', 'Hapus riwayat ' + keyword);
            removeBtn.appendChild(icon('x'));
            removeBtn.addEventListener('click', function () {
                updateHistory('delete', keyword);
            });

            row.appendChild(link);
            row.appendChild(removeBtn);
            historyList.appendChild(row);
        });

        if (list.length === 0) {
            historyList.appendChild(el('p', 'gs-muted', 'Belum ada riwayat pencarian.'));
        }

        refreshIcons();
    }

    function historyRequest(action, keyword) {
        var url = action === 'clear' ? config.clearUrl : config.deleteUrl;
        var body = new URLSearchParams();
        body.set('_token', config.csrf);
        if (keyword) {
            body.set('keyword', keyword);
        }

        return fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                'X-CSRF-TOKEN': config.csrf
            },
            body: body.toString()
        }).then(function (response) {
            return response.json().then(function (data) {
                if (!response.ok) {
                    throw new Error((data && data.error && data.error.message) || 'Gagal memperbarui riwayat.');
                }
                return data;
            });
        });
    }

    function updateHistory(action, keyword) {
        historyRequest(action, keyword).then(function (data) {
            renderHistory(data && data.items ? data.items : []);
        }).catch(function () {
            renderHistory([]);
        });
    }

    function loadHistory() {
        fetch(config.historyUrl, {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        }).then(function (response) {
            if (!response.ok) {
                throw new Error('history');
            }
            return response.json();
        }).then(function (data) {
            renderHistory(data && data.items ? data.items : []);
        }).catch(function () {
            renderHistory([]);
        });
    }

    if (historyClear) {
        historyClear.addEventListener('click', function () {
            updateHistory('clear', '');
        });
    }

    function metaText(parts) {
        return parts.filter(function (part) {
            return typeof part === 'string' && part.trim() !== '';
        }).join(' · ');
    }

    function thumbNode(source, imageUrl, fallbackIcon, initialText) {
        var thumb = el('span', 'gs-item-thumb');
        if (imageUrl) {
            var img = document.createElement('img');
            img.src = imageUrl;
            img.alt = '';
            img.loading = 'lazy';
            thumb.appendChild(img);
        } else if (initialText) {
            thumb.appendChild(el('span', 'gs-item-initial', initialText));
        } else {
            thumb.appendChild(icon(fallbackIcon || 'search'));
        }
        return thumb;
    }

    function normalizeItem(group, item) {
        if (group === 'event') {
            return {
                url: item.detail_url || '#',
                thumb: thumbNode('event', item.poster_url, (item.category && item.category.icon) || 'calendar-days', ''),
                title: item.title || 'Event',
                meta: metaText([
                    item.category && item.category.name,
                    item.date_label,
                    item.district && item.district.name ? 'Kec. ' + item.district.name : ''
                ])
            };
        }
        if (group === 'komunitas') {
            return {
                url: item.detail_url || '#',
                thumb: thumbNode('komunitas', item.logo_url, item.category_icon || 'users-round', ''),
                title: item.name || 'Komunitas',
                meta: metaText([
                    item.category_name,
                    item.district_name ? 'Kec. ' + item.district_name : ''
                ])
            };
        }
        if (group === 'tempat') {
            return {
                url: item.detail_url || '#',
                thumb: thumbNode('tempat', item.photo_url, (item.category && item.category.icon) || 'map-pin', ''),
                title: item.name || 'Tempat',
                meta: metaText([
                    item.category && item.category.name,
                    item.district && item.district.name ? 'Kec. ' + item.district.name : ''
                ])
            };
        }
        if (group === 'umkm') {
            return {
                url: item.detail_url || '#',
                thumb: thumbNode('umkm', item.logo_url || item.photo_url || '', (item.category && item.category.icon) || 'store', ''),
                title: item.name || 'UMKM',
                meta: metaText([
                    item.category && item.category.name,
                    item.district && item.district.name ? 'Kec. ' + item.district.name : '',
                    item.is_verified ? 'Terverifikasi' : ''
                ])
            };
        }
        if (group === 'produk') {
            return {
                url: item.detail_url || '#',
                thumb: thumbNode('produk', item.photo_url || '', (item.category && item.category.icon) || 'package', ''),
                title: item.name || 'Produk',
                meta: metaText([
                    item.price_label,
                    item.umkm && item.umkm.name,
                    item.category && item.category.name
                ])
            };
        }
        if (group === 'pengguna') {
            var initial = String(item.initial || (item.name ? item.name.charAt(0) : 'P')).toUpperCase();
            return {
                url: item.profile_url || '#',
                thumb: thumbNode('pengguna', item.avatar_url, 'user-round', initial),
                title: item.name || 'Pengguna',
                meta: metaText([
                    item.district_name ? 'Kec. ' + item.district_name : '',
                    item.bio_excerpt || '',
                    item.organizer_verified ? 'Penyelenggara Terverifikasi' : ''
                ])
            };
        }
        return null;
    }

    function renderResults(data) {
        if (!resultsEl) {
            return;
        }
        resultsEl.innerHTML = '';

        var q = String(data && data.q ? data.q : '');
        var groups = (data && data.groups) || {};
        var counts = (data && data.counts) || {};
        var total = Number(data && data.total ? data.total : 0);

        if (total === 0) {
            resultsEl.hidden = true;
            setState('empty', 'Tidak ada hasil untuk "' + q + '". Coba kata kunci lain.', null);
            return;
        }

        setState('hidden', '', null);
        resultsEl.hidden = false;

        GROUP_ORDER.forEach(function (group) {
            var items = Array.isArray(groups[group]) ? groups[group] : [];
            var count = Number(counts[group] || 0);
            if (!items.length) {
                return;
            }

            var section = el('section', 'gs-group');
            var head = el('div', 'gs-group-head');
            head.appendChild(el('span', 'gs-group-title', GROUP_LABELS[group] || group));

            if (count > 0) {
                var allLink = el('a', 'gs-group-all');
                allLink.href = config.searchUrl + '?q=' + encodeURIComponent(q) + '&type=' + encodeURIComponent(group);
                allLink.appendChild(el('span', '', 'Lihat semua'));
                allLink.appendChild(icon('arrow-right'));
                head.appendChild(allLink);
            }
            section.appendChild(head);

            var list = el('div', 'gs-group-list');
            items.forEach(function (item) {
                var normalized = normalizeItem(group, item);
                if (!normalized) {
                    return;
                }
                var link = el('a', 'gs-item');
                link.href = normalized.url;
                link.appendChild(normalized.thumb);

                var copy = el('span', 'gs-item-copy');
                copy.appendChild(el('span', 'gs-item-title', normalized.title));
                if (normalized.meta) {
                    copy.appendChild(el('span', 'gs-item-meta', normalized.meta));
                }
                link.appendChild(copy);
                list.appendChild(link);
            });
            section.appendChild(list);
            resultsEl.appendChild(section);
        });

        var footer = el('div', 'gs-results-foot');
        var viewAll = el('a', 'btn btn-primary btn-md btn-block');
        viewAll.href = config.searchUrl + '?q=' + encodeURIComponent(q);
        viewAll.appendChild(icon('search'));
        viewAll.appendChild(el('span', 'btn-label', 'Lihat semua hasil untuk "' + q + '"'));
        footer.appendChild(viewAll);
        resultsEl.appendChild(footer);

        refreshIcons();
    }

    function runSuggest(q) {
        var token = ++requestToken;
        setState('loading', 'Mencari "' + q + '"...', null);
        if (resultsEl) {
            resultsEl.hidden = true;
        }
        showHistory(false);

        fetch(config.suggestUrl + '?q=' + encodeURIComponent(q), {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        }).then(function (response) {
            if (!response.ok) {
                throw new Error('suggest');
            }
            return response.json();
        }).then(function (data) {
            if (token !== requestToken) {
                return;
            }
            renderResults(data);
        }).catch(function () {
            if (token !== requestToken) {
                return;
            }
            setState('error', 'Terjadi kesalahan saat mencari. Periksa koneksi Anda lalu coba lagi.', function () {
                runSuggest(q);
            });
            if (resultsEl) {
                resultsEl.hidden = true;
            }
        });
    }

    if (input) {
        input.addEventListener('input', function () {
            var q = input.value.trim();
            window.clearTimeout(debounceTimer);

            if (q === '') {
                requestToken++;
                lastQuery = '';
                setState('hidden', '', null);
                if (resultsEl) {
                    resultsEl.hidden = true;
                }
                showHistory(true);
                loadHistory();
                return;
            }

            debounceTimer = window.setTimeout(function () {
                lastQuery = q;
                runSuggest(q);
            }, 300);
        });
    }

    if (form) {
        form.addEventListener('submit', function (event) {
            var q = input ? input.value.trim() : '';
            if (q === '') {
                event.preventDefault();
                if (input) {
                    input.focus();
                }
            }
        });
    }

    refreshIcons();
})();
