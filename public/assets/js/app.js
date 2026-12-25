/**
 * NGUMPULCILEGON — JavaScript global design system.
 *
 * Komponen interaktif:
 * - Ikon Lucide.
 * - Tombol login Google (loading state).
 * - Dropdown (profil/top navigation).
 * - Modal/dialog native <dialog> (buka, tutup, backdrop, auto-open).
 * - Toast notification (server flash & window.Ngumpul.toast).
 * - Loading state pada form submit.
 * - Penghitung karakter textarea.
 */
(function () {
    'use strict';

    var TOAST_ICONS = {
        success: 'check-circle-2',
        error: 'circle-alert',
        warning: 'triangle-alert',
        info: 'info'
    };

    var TOAST_TITLES = {
        success: 'Berhasil',
        error: 'Terjadi kesalahan',
        warning: 'Perhatian',
        info: 'Informasi'
    };

    var TOAST_TYPES = ['success', 'error', 'warning', 'info'];

    var TOAST_BADI = {
        success: 'images/badi-success.png',
        error: 'images/badi-error.png',
        warning: 'images/badi-warning.png'
    };

    function assetUrl(path) {
        var meta = document.querySelector('meta[name="asset-base"]');
        var base = meta ? meta.getAttribute('content') || '' : '';

        if (base === '') {
            base = 'assets/';
        }

        return base.replace(/\/?$/, '/') + String(path).replace(/^\/+/, '');
    }

    function initIcons() {
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    }

    /* ---------------------------------------------------------------------
     * Tombol login Google
     * ------------------------------------------------------------------- */

    function initGoogleLoginLinks() {
        var links = document.querySelectorAll('[data-google-login]');

        links.forEach(function (link) {
            link.addEventListener('click', function () {
                links.forEach(function (item) {
                    item.classList.add('is-loading');
                    item.setAttribute('aria-disabled', 'true');
                });

                var label = link.querySelector('[data-login-label]');

                if (label) {
                    label.textContent = 'Menghubungkan ke Google...';
                }
            });
        });
    }

    function resetGoogleLoginLinks() {
        document.querySelectorAll('[data-google-login]').forEach(function (item) {
            item.classList.remove('is-loading');
            item.removeAttribute('aria-disabled');
        });

        document.querySelectorAll('[data-login-label]').forEach(function (label) {
            if (label.dataset.defaultLabel) {
                label.textContent = label.dataset.defaultLabel;
            }
        });
    }

    /* ---------------------------------------------------------------------
     * Loading state pada form
     * ------------------------------------------------------------------- */

    function initLoadingForms() {
        document.querySelectorAll('form[data-loading-form]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (form.dataset.submitting === '1') {
                    event.preventDefault();

                    return;
                }

                form.dataset.submitting = '1';

                form.querySelectorAll('button[type="submit"], button:not([type])').forEach(function (button) {
                    button.classList.add('is-loading');
                    button.setAttribute('aria-disabled', 'true');
                    button.setAttribute('aria-busy', 'true');
                });
            });
        });
    }

    function resetLoadingStates() {
        document.querySelectorAll('form[data-loading-form]').forEach(function (form) {
            delete form.dataset.submitting;

            form.querySelectorAll('button.is-loading').forEach(function (button) {
                button.classList.remove('is-loading');
                button.removeAttribute('aria-disabled');
                button.removeAttribute('aria-busy');
            });
        });
    }

    /* ---------------------------------------------------------------------
     * Dropdown
     * ------------------------------------------------------------------- */

    function closeAllDropdowns(except) {
        document.querySelectorAll('[data-dropdown].is-open').forEach(function (dropdown) {
            if (dropdown === except) {
                return;
            }

            dropdown.classList.remove('is-open');

            var toggle = dropdown.querySelector('[data-dropdown-toggle]');

            if (toggle) {
                toggle.setAttribute('aria-expanded', 'false');
            }
        });
    }

    function initDropdowns() {
        document.querySelectorAll('[data-dropdown]').forEach(function (dropdown) {
            var toggle = dropdown.querySelector('[data-dropdown-toggle]');

            if (!toggle) {
                return;
            }

            toggle.addEventListener('click', function (event) {
                event.preventDefault();
                event.stopPropagation();

                var isOpen = dropdown.classList.contains('is-open');

                closeAllDropdowns();

                if (!isOpen) {
                    dropdown.classList.add('is-open');
                    toggle.setAttribute('aria-expanded', 'true');
                } else {
                    toggle.setAttribute('aria-expanded', 'false');
                }
            });
        });

        document.addEventListener('click', function (event) {
            if (event.target.closest('.dropdown-item') || !event.target.closest('[data-dropdown]')) {
                closeAllDropdowns();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape') {
                return;
            }

            var open = document.querySelector('[data-dropdown].is-open');

            if (!open) {
                return;
            }

            closeAllDropdowns();

            var toggle = open.querySelector('[data-dropdown-toggle]');

            if (toggle) {
                toggle.focus();
            }
        });
    }

    /* ---------------------------------------------------------------------
     * Modal / dialog
     * ------------------------------------------------------------------- */

    function syncModalScrollLock() {
        var hasOpenModal = document.querySelector('dialog.modal[open]') !== null;

        document.documentElement.classList.toggle('modal-open', hasOpenModal);
    }

    function openModal(dialog) {
        if (!dialog || typeof dialog.showModal !== 'function' || dialog.open) {
            return;
        }

        closeAllDropdowns();
        dialog.showModal();
        syncModalScrollLock();
    }

    function closeModal(dialog) {
        if (dialog && dialog.open) {
            dialog.close();
        }
    }

    function initModals() {
        document.querySelectorAll('dialog.modal').forEach(function (dialog) {
            dialog.addEventListener('click', function (event) {
                if (event.target === dialog) {
                    closeModal(dialog);
                }
            });

            dialog.addEventListener('close', syncModalScrollLock);

            if (dialog.hasAttribute('data-modal-auto-open')) {
                openModal(dialog);
            }
        });

        document.addEventListener('click', function (event) {
            var opener = event.target.closest('[data-modal-open]');

            if (opener) {
                event.preventDefault();

                var id = opener.getAttribute('data-modal-open');
                var dialog = id ? document.getElementById(id) : null;

                if (dialog && dialog.classList.contains('modal')) {
                    openModal(dialog);
                }

                return;
            }

            var closer = event.target.closest('[data-modal-close]');

            if (closer) {
                event.preventDefault();

                var target = closer.closest('dialog.modal');

                if (target) {
                    closeModal(target);
                }
            }
        });
    }

    /* ---------------------------------------------------------------------
     * Toast notification
     * ------------------------------------------------------------------- */

    function setupToast(toast) {
        if (!toast || toast.dataset.toastReady === '1') {
            return;
        }

        toast.dataset.toastReady = '1';

        var duration = parseInt(toast.dataset.toastDuration || '5000', 10);

        if (!isFinite(duration) || duration < 0) {
            duration = 5000;
        }

        toast.style.setProperty('--toast-duration', duration + 'ms');

        var timer = null;
        var remaining = duration;
        var startedAt = Date.now();

        function removeToast() {
            if (!toast.isConnected || toast.dataset.toastLeaving === '1') {
                return;
            }

            toast.dataset.toastLeaving = '1';

            var removed = false;

            function remove() {
                if (removed) {
                    return;
                }

                removed = true;

                if (toast.parentNode) {
                    toast.parentNode.removeChild(toast);
                }
            }

            toast.classList.add('is-leaving');
            toast.addEventListener('animationend', function (event) {
                if (event.target === toast) {
                    remove();
                }
            });
            window.setTimeout(remove, 340);
        }

        function dismiss() {
            if (toast.classList.contains('is-leaving')) {
                return;
            }

            window.clearTimeout(timer);
            removeToast();
        }

        function schedule(ms) {
            window.clearTimeout(timer);

            if (ms > 0) {
                startedAt = Date.now();
                remaining = ms;
                timer = window.setTimeout(dismiss, ms);
            }
        }

        var closeButton = toast.querySelector('[data-toast-close]');

        if (closeButton) {
            closeButton.addEventListener('click', dismiss);
        }

        if (duration > 0) {
            schedule(duration);
        }

        toast.addEventListener('mouseenter', function () {
            if (duration <= 0 || toast.classList.contains('is-leaving')) {
                return;
            }

            window.clearTimeout(timer);
            remaining = Math.max(0, remaining - (Date.now() - startedAt));
        });

        toast.addEventListener('mouseleave', function () {
            if (duration <= 0 || toast.classList.contains('is-leaving')) {
                return;
            }

            schedule(remaining > 0 ? remaining : 1800);
        });
    }

    function initToasts() {
        document.querySelectorAll('[data-toast]').forEach(setupToast);

        var region = document.querySelector('[data-toast-region]');

        if (region && typeof MutationObserver === 'function') {
            new MutationObserver(function (mutations) {
                mutations.forEach(function (mutation) {
                    Array.prototype.forEach.call(mutation.addedNodes, function (node) {
                        if (!node || node.nodeType !== 1) {
                            return;
                        }

                        if (node.matches && node.matches('[data-toast]')) {
                            setupToast(node);
                        } else if (node.querySelectorAll) {
                            node.querySelectorAll('[data-toast]').forEach(setupToast);
                        }
                    });
                });
            }).observe(region, { childList: true });
        }
    }

    function createToast(options) {
        var settings = options || {};
        var type = TOAST_TYPES.indexOf(settings.type) !== -1 ? settings.type : 'info';
        var duration = typeof settings.duration === 'number' && settings.duration >= 0 ? settings.duration : 5000;
        var title = typeof settings.title === 'string' && settings.title !== '' ? settings.title : TOAST_TITLES[type];
        var message = typeof settings.message === 'string' ? settings.message : '';

        if (message === '') {
            return null;
        }

        var region = document.querySelector('[data-toast-region]');

        if (!region) {
            region = document.createElement('div');
            region.className = 'toast-region';
            region.setAttribute('data-toast-region', '');
            region.setAttribute('aria-live', 'polite');
            document.body.appendChild(region);
        }

        var toast = document.createElement('div');
        toast.className = 'toast toast-' + type;
        toast.setAttribute('data-toast', '');
        toast.setAttribute('data-toast-duration', String(duration));
        toast.setAttribute('role', type === 'error' ? 'alert' : 'status');

        var visualWrap;

        if (TOAST_BADI[type]) {
            visualWrap = document.createElement('span');
            visualWrap.className = 'toast-badi';
            visualWrap.setAttribute('aria-hidden', 'true');

            var badiImage = document.createElement('img');
            badiImage.src = assetUrl(TOAST_BADI[type]);
            badiImage.alt = '';
            badiImage.decoding = 'async';
            visualWrap.appendChild(badiImage);
        } else {
            visualWrap = document.createElement('span');
            visualWrap.className = 'toast-icon';
            visualWrap.setAttribute('aria-hidden', 'true');

            var icon = document.createElement('i');
            icon.setAttribute('data-lucide', TOAST_ICONS[type]);
            visualWrap.appendChild(icon);
        }

        var content = document.createElement('div');
        content.className = 'toast-content';

        var titleEl = document.createElement('p');
        titleEl.className = 'toast-title';
        titleEl.textContent = title;

        var messageEl = document.createElement('p');
        messageEl.className = 'toast-message';
        messageEl.textContent = message;

        content.appendChild(titleEl);
        content.appendChild(messageEl);

        var progress = document.createElement('span');
        progress.className = 'toast-progress';
        progress.setAttribute('aria-hidden', 'true');

        toast.appendChild(visualWrap);
        toast.appendChild(content);
        toast.appendChild(progress);
        region.appendChild(toast);

        initIcons();
        setupToast(toast);

        return toast;
    }

    /* ---------------------------------------------------------------------
     * Filter otomatis pada form GET (halaman Jelajahi)
     * ------------------------------------------------------------------- */

    function initAutoSubmit() {
        document.querySelectorAll('select[data-auto-submit]').forEach(function (select) {
            select.addEventListener('change', function () {
                var form = select.form;

                if (!form) {
                    return;
                }

                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                } else {
                    form.submit();
                }
            });
        });
    }

    /* ---------------------------------------------------------------------
     * Penghitung karakter
     * ------------------------------------------------------------------- */

    function initCharCounters() {
        document.querySelectorAll('[data-char-counter]').forEach(function (field) {
            var target = document.getElementById(field.getAttribute('data-char-counter'));

            if (!target) {
                return;
            }

            var max = field.getAttribute('maxlength') || '';

            function update() {
                target.textContent = String(field.value.length) + (max !== '' ? ' / ' + max : '');
            }

            field.addEventListener('input', update);
            update();
        });
    }

    /* ---------------------------------------------------------------------
     * Slideshow Welcome Screen
     * ------------------------------------------------------------------- */

    function initWelcomeSlideshow() {
        var root = document.querySelector('[data-welcome-slideshow]');

        if (!root) {
            return;
        }

        var slides = Array.prototype.slice.call(root.querySelectorAll('[data-slide]'));

        if (slides.length < 2) {
            return;
        }

        var dots = Array.prototype.slice.call(root.querySelectorAll('[data-slide-dot]'));
        var prevBtn = root.querySelector('[data-slide-prev]');
        var nextBtn = root.querySelector('[data-slide-next]');
        var INTERVAL = 5000;
        var current = 0;
        var timer = null;
        var isPageHidden = document.hidden === true;

        function show(index) {
            current = ((index % slides.length) + slides.length) % slides.length;

            slides.forEach(function (slide, i) {
                var active = i === current;

                slide.classList.toggle('is-active', active);

                if (active) {
                    slide.removeAttribute('aria-hidden');
                } else {
                    slide.setAttribute('aria-hidden', 'true');
                }
            });

            dots.forEach(function (dot, i) {
                if (i === current) {
                    dot.classList.add('is-active');
                    dot.setAttribute('aria-current', 'true');
                } else {
                    dot.classList.remove('is-active');
                    dot.removeAttribute('aria-current');
                }
            });
        }

        function stop() {
            if (timer !== null) {
                window.clearInterval(timer);
                timer = null;
            }
        }

        function canAutoplay() {
            return !isPageHidden;
        }

        function syncAutoplay() {
            stop();

            if (!canAutoplay()) {
                return;
            }

            timer = window.setInterval(function () {
                show(current + 1);
            }, INTERVAL);
        }

        function goTo(index) {
            show(index);
            syncAutoplay();
        }

        if (prevBtn) {
            prevBtn.addEventListener('click', function () {
                goTo(current - 1);
            });
        }

        if (nextBtn) {
            nextBtn.addEventListener('click', function () {
                goTo(current + 1);
            });
        }

        dots.forEach(function (dot, i) {
            dot.addEventListener('click', function () {
                goTo(i);
            });
        });

        root.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowLeft') {
                event.preventDefault();
                goTo(current - 1);
            } else if (event.key === 'ArrowRight') {
                event.preventDefault();
                goTo(current + 1);
            }
        });

        document.addEventListener('visibilitychange', function () {
            isPageHidden = document.hidden === true;
            syncAutoplay();
        });

        window.addEventListener('pagehide', stop);

        show(0);
        syncAutoplay();
    }

    /* ---------------------------------------------------------------------
     * Konfirmasi aksi penting (form[data-confirm])
     * ------------------------------------------------------------------- */

    function clearFormLoading(form) {
        if (!form || !form.querySelectorAll) {
            return;
        }

        delete form.dataset.submitting;

        form.querySelectorAll('button.is-loading').forEach(function (button) {
            button.classList.remove('is-loading');
            button.removeAttribute('aria-disabled');
            button.removeAttribute('aria-busy');
        });
    }

    function initConfirmForms() {
        var modal = document.getElementById('confirm-modal');
        var titleEl = modal ? modal.querySelector('#confirm-modal-title') : null;
        var descEl = modal ? modal.querySelector('#confirm-modal-desc') : null;
        var acceptLabel = modal ? modal.querySelector('[data-confirm-accept-label]') : null;
        var pendingForm = null;

        if (modal) {
            modal.addEventListener('close', function () {
                pendingForm = null;
            });
        }

        document.addEventListener('submit', function (event) {
            var form = event.target;

            if (!form || !form.getAttribute) {
                return;
            }

            var message = form.getAttribute('data-confirm');

            if (!message) {
                return;
            }

            if (form.dataset.confirmBypass === '1') {
                delete form.dataset.confirmBypass;

                return;
            }

            if (!modal) {
                if (!window.confirm(message)) {
                    event.preventDefault();
                    clearFormLoading(form);
                }

                return;
            }

            event.preventDefault();
            clearFormLoading(form);
            pendingForm = form;

            if (titleEl) {
                titleEl.textContent = form.getAttribute('data-confirm-title') || 'Konfirmasi';
            }

            if (descEl) {
                descEl.textContent = message;
            }

            if (acceptLabel) {
                acceptLabel.textContent = form.getAttribute('data-confirm-label') || 'Ya, lanjutkan';
            }

            openModal(modal);
        });

        if (!modal) {
            return;
        }

        document.addEventListener('click', function (event) {
            var accept = event.target.closest('[data-confirm-accept]');

            if (!accept) {
                return;
            }

            event.preventDefault();

            var form = pendingForm;
            pendingForm = null;
            closeModal(modal);

            if (!form || !form.isConnected) {
                return;
            }

            form.dataset.confirmBypass = '1';

            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else {
                form.submit();
            }
        });
    }

    /* ---------------------------------------------------------------------
     * Tombol simpan event (toggle saved_events)
     * ------------------------------------------------------------------- */

    function setSaveFormState(form, saved) {
        form.dataset.saved = saved ? '1' : '0';

        var button = form.querySelector('[data-save-event-button]');

        if (!button) {
            return;
        }

        button.classList.toggle('is-active', saved);
        button.setAttribute('aria-pressed', saved ? 'true' : 'false');
    }

    function initSaveEventForms() {
        document.addEventListener('submit', function (event) {
            var form = event.target && event.target.closest
                ? event.target.closest('form[data-save-event-form]')
                : null;

            if (!form) {
                return;
            }

            event.preventDefault();

            if (form.dataset.busy === '1') {
                return;
            }

            form.dataset.busy = '1';

            var action = form.getAttribute('action') || form.action;
            var button = form.querySelector('[data-save-event-button]');

            if (button) {
                button.disabled = true;
                button.setAttribute('aria-busy', 'true');
            }

            var tokenMeta = document.querySelector('meta[name="csrf-token"]');
            var token = tokenMeta ? tokenMeta.getAttribute('content') || '' : '';

            fetch(form.action, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token
                },
                body: new FormData(form)
            }).then(function (response) {
                return response.json().catch(function () {
                    return {};
                }).then(function (data) {
                    if (!response.ok || !data || data.ok !== true) {
                        var message = data && data.error && data.error.message
                            ? data.error.message
                            : 'Status simpan event gagal diubah. Coba lagi.';

                        throw new Error(message);
                    }

                    return data;
                });
            }).then(function (data) {
                var saved = !!data.saved;

                document.querySelectorAll('form[data-save-event-form]').forEach(function (other) {
                    var otherAction = other.getAttribute('action') || other.action;

                    if (otherAction === action) {
                        setSaveFormState(other, saved);
                    }
                });

                document.dispatchEvent(new CustomEvent('ngumpul:save-changed', {
                    detail: {
                        action: action,
                        saved: saved
                    }
                }));

                if (window.Ngumpul && typeof window.Ngumpul.toast === 'function') {
                    window.Ngumpul.toast({
                        type: 'success',
                        message: typeof data.message === 'string' && data.message !== ''
                            ? data.message
                            : (saved ? 'Event disimpan.' : 'Event dihapus dari simpanan.')
                    });
                }

                if (!saved && form.getAttribute('data-remove-on-unsave') === '1') {
                    var item = form.closest('[data-saved-item]');

                    if (item && item.parentNode) {
                        item.parentNode.removeChild(item);
                    }

                    if (document.querySelectorAll('[data-saved-item]').length === 0) {
                        window.location.reload();
                    }
                }
            }).catch(function (error) {
                if (window.Ngumpul && typeof window.Ngumpul.toast === 'function') {
                    window.Ngumpul.toast({
                        type: 'error',
                        message: error && error.message
                            ? error.message
                            : 'Status simpan event gagal diubah. Coba lagi.'
                    });
                }
            }).then(function () {
                form.dataset.busy = '0';

                if (button) {
                    button.disabled = false;
                    button.removeAttribute('aria-busy');
                }
            });
        });
    }

    /* ---------------------------------------------------------------------
     * Kartu yang dapat diklik untuk membuka halaman detail
     * ------------------------------------------------------------------- */

    function initClickableCards() {
        function openCard(card) {
            var url = card ? card.getAttribute('data-card-link') : '';

            if (url) {
                window.location.href = url;
            }
        }

        document.addEventListener('click', function (event) {
            var card = event.target.closest ? event.target.closest('[data-card-link]') : null;

            if (!card) {
                return;
            }

            if (event.target.closest('a, button, input, select, textarea, label, form, [data-card-ignore], [data-dropdown]')) {
                return;
            }

            if (window.getSelection && String(window.getSelection()).length > 0) {
                return;
            }

            openCard(card);
        });

        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Enter' && event.key !== ' ') {
                return;
            }

            var target = event.target;

            if (!target || !target.matches || !target.matches('[data-card-link]')) {
                return;
            }

            event.preventDefault();
            openCard(target);
        });
    }

    /* ---------------------------------------------------------------------
     * Menu aksi baris admin (tombol titik tiga)
     * ------------------------------------------------------------------- */

    function initAdminActionMenus() {
        var openMenu = null;
        var openTrigger = null;
        var openWrap = null;

        function positionMenu() {
            if (!openMenu || !openTrigger) {
                return;
            }

            var rect = openTrigger.getBoundingClientRect();
            var menuWidth = openMenu.offsetWidth || 224;
            var menuHeight = openMenu.offsetHeight || 0;
            var margin = 12;
            var left = rect.right - menuWidth;

            if (left < margin) {
                left = margin;
            }

            if (left + menuWidth > window.innerWidth - margin) {
                left = window.innerWidth - menuWidth - margin;
            }

            var top = rect.bottom + 6;

            if (top + menuHeight > window.innerHeight - margin) {
                var above = rect.top - menuHeight - 6;
                top = above >= margin ? above : Math.max(margin, window.innerHeight - menuHeight - margin);
            }

            openMenu.style.left = Math.round(left) + 'px';
            openMenu.style.top = Math.round(top) + 'px';
        }

        function closeMenu(restoreFocus) {
            if (!openMenu) {
                return;
            }

            openMenu.hidden = true;
            openMenu.classList.remove('is-open');
            openMenu.removeAttribute('style');

            if (openWrap && openMenu.parentNode !== openWrap) {
                openWrap.appendChild(openMenu);
            }

            if (openTrigger) {
                openTrigger.setAttribute('aria-expanded', 'false');
            }

            var trigger = openTrigger;
            openMenu = null;
            openTrigger = null;
            openWrap = null;

            if (restoreFocus && trigger) {
                trigger.focus();
            }
        }

        function openMenuFor(trigger) {
            var wrap = trigger.closest('[data-admin-actions]');
            var menu = wrap ? wrap.querySelector('[data-admin-actions-menu]') : null;

            if (!menu) {
                return;
            }

            closeMenu(false);
            openWrap = wrap;
            openTrigger = trigger;
            openMenu = menu;

            document.body.appendChild(menu);
            menu.hidden = false;
            menu.classList.add('is-open');
            trigger.setAttribute('aria-expanded', 'true');
            positionMenu();

            var firstItem = menu.querySelector('.admin-actions-item');

            if (firstItem) {
                firstItem.focus({ preventScroll: true });
            }
        }

        document.addEventListener('click', function (event) {
            var toggle = event.target.closest ? event.target.closest('[data-admin-actions-toggle]') : null;

            if (toggle) {
                event.preventDefault();
                event.stopPropagation();

                if (openTrigger === toggle) {
                    closeMenu(false);
                } else {
                    openMenuFor(toggle);
                }

                return;
            }

            if (openMenu && !event.target.closest('[data-admin-actions-menu]')) {
                closeMenu(false);
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && openMenu) {
                event.preventDefault();
                closeMenu(true);
            }
        });

        document.addEventListener('submit', function () {
            if (openMenu) {
                closeMenu(false);
            }
        });

        window.addEventListener('resize', function () {
            if (openMenu) {
                positionMenu();
            }
        });

        window.addEventListener('scroll', function () {
            if (openMenu) {
                positionMenu();
            }
        }, true);
    }

    /* ---------------------------------------------------------------------
     * Sidebar area admin
     * ------------------------------------------------------------------- */

    function initAdminSidebar() {
        var shell = document.querySelector('[data-admin-shell]');

        if (!shell) {
            return;
        }

        var toggle = shell.querySelector('[data-admin-sidebar-toggle]');
        var closers = shell.querySelectorAll('[data-admin-sidebar-close]');

        function setOpen(open) {
            shell.classList.toggle('is-sidebar-open', open);

            if (toggle) {
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            }

            document.body.classList.toggle('admin-sidebar-open', open);
        }

        if (toggle) {
            toggle.addEventListener('click', function () {
                setOpen(!shell.classList.contains('is-sidebar-open'));
            });
        }

        closers.forEach(function (el) {
            el.addEventListener('click', function () {
                setOpen(false);
            });
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && shell.classList.contains('is-sidebar-open')) {
                setOpen(false);
            }
        });

        shell.querySelectorAll('.admin-nav-link').forEach(function (link) {
            link.addEventListener('click', function () {
                setOpen(false);
            });
        });
    }

    /* ---------------------------------------------------------------------
     * Pratinjau unggah foto profil
     * ------------------------------------------------------------------- */

    function initAvatarUpload() {
        var root = document.querySelector('[data-profile-avatar]');
        var toggle = document.querySelector('[data-avatar-menu-toggle]');
        var menu = document.querySelector('[data-avatar-menu-list]');
        var input = document.querySelector('[data-avatar-input]');

        if (!root || !toggle || !menu || !input) {
            return;
        }

        var changeBtn = menu.querySelector('[data-avatar-change]');
        var deleteBtn = menu.querySelector('[data-avatar-delete]');
        var badiSrc = root.getAttribute('data-badi-src') || '';
        var uploadUrl = root.getAttribute('data-avatar-upload-url') || '';
        var deleteUrl = root.getAttribute('data-avatar-delete-url') || '';
        var maxSize = parseInt(input.getAttribute('data-max-size') || '0', 10) || 0;
        var busy = false;
        var deleteDialog = document.getElementById('avatar-delete-modal');
        var deleteConfirm = deleteDialog ? deleteDialog.querySelector('[data-avatar-delete-confirm]') : null;

        function notify(type, message) {
            if (window.Ngumpul && typeof window.Ngumpul.toast === 'function') {
                window.Ngumpul.toast({ type: type, message: message });
            }
        }

        function isOpen() {
            return !menu.hidden;
        }

        function positionMenu() {
            if (menu.hidden) {
                return;
            }

            var rect = toggle.getBoundingClientRect();
            var menuWidth = menu.offsetWidth || 148;
            var menuHeight = menu.offsetHeight || 92;
            var margin = 10;
            var left = rect.left;

            if (left + menuWidth > window.innerWidth - margin) {
                left = window.innerWidth - menuWidth - margin;
            }

            if (left < margin) {
                left = margin;
            }

            var top = rect.bottom + 8;

            if (top + menuHeight > window.innerHeight - margin) {
                var above = rect.top - menuHeight - 8;
                top = above >= margin ? above : Math.max(margin, window.innerHeight - menuHeight - margin);
            }

            menu.style.left = Math.round(left) + 'px';
            menu.style.top = Math.round(top) + 'px';
        }

        function openMenu() {
            menu.hidden = false;
            toggle.setAttribute('aria-expanded', 'true');
            positionMenu();
        }

        function closeMenu() {
            menu.hidden = true;
            toggle.setAttribute('aria-expanded', 'false');
        }

        function updateAvatars(avatarUrl, hasAvatar) {
            document.querySelectorAll('[data-user-avatar]').forEach(function (el) {
                el.innerHTML = '';

                if (hasAvatar && avatarUrl) {
                    el.classList.remove('avatar-badi');
                    el.setAttribute('aria-hidden', 'false');

                    var img = document.createElement('img');
                    img.src = avatarUrl;
                    img.alt = 'Foto profil';
                    img.loading = 'lazy';
                    img.referrerPolicy = 'no-referrer';
                    el.appendChild(img);
                } else {
                    el.classList.add('avatar-badi');
                    el.setAttribute('aria-hidden', 'true');

                    var badi = document.createElement('img');
                    badi.src = badiSrc;
                    badi.alt = '';
                    badi.className = 'avatar-badi-img';
                    badi.loading = 'lazy';
                    badi.decoding = 'async';
                    el.appendChild(badi);
                }
            });

            root.setAttribute('data-has-avatar', hasAvatar ? '1' : '0');

            if (deleteBtn) {
                deleteBtn.disabled = !hasAvatar;
            }
        }

        function setBusy(flag) {
            busy = flag;
            root.classList.toggle('is-uploading', flag);
            toggle.disabled = flag;

            if (changeBtn) {
                changeBtn.disabled = flag;
            }

            if (deleteBtn) {
                deleteBtn.disabled = flag || root.getAttribute('data-has-avatar') !== '1';
            }

            if (deleteConfirm) {
                deleteConfirm.disabled = flag;
            }
        }

        function postAvatar(url, formData) {
            var tokenMeta = document.querySelector('meta[name="csrf-token"]');
            var token = tokenMeta ? tokenMeta.getAttribute('content') || '' : '';

            return fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token
                },
                body: formData
            }).then(function (response) {
                return response.json().catch(function () {
                    return {};
                }).then(function (data) {
                    if (!response.ok || !data || data.ok !== true) {
                        var message = '';

                        if (data && data.error) {
                            message = typeof data.error === 'string'
                                ? data.error
                                : (data.error.message || '');
                        }

                        throw new Error(message || 'Foto profil gagal diperbarui. Coba lagi.');
                    }

                    return data;
                });
            });
        }

        toggle.addEventListener('click', function (event) {
            event.stopPropagation();

            if (isOpen()) {
                closeMenu();
            } else {
                openMenu();
            }
        });

        document.addEventListener('click', function (event) {
            if (!isOpen()) {
                return;
            }

            if (menu.contains(event.target) || toggle.contains(event.target)) {
                return;
            }

            closeMenu();
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && isOpen()) {
                closeMenu();
                toggle.focus();
            }
        });

        window.addEventListener('resize', positionMenu);
        window.addEventListener('scroll', positionMenu, true);

        if (changeBtn) {
            changeBtn.addEventListener('click', function () {
                if (busy) {
                    return;
                }

                closeMenu();
                input.click();
            });
        }

        input.addEventListener('change', function () {
            var file = input.files && input.files[0];

            if (!file) {
                return;
            }

            if (!/^image\/(jpeg|png|webp)$/.test(file.type)) {
                input.value = '';
                notify('warning', 'Format foto profil harus JPG, PNG, atau WEBP.');

                return;
            }

            if (maxSize > 0 && file.size > maxSize) {
                var limit = Math.round((maxSize / 1048576) * 100) / 100;

                input.value = '';
                notify('warning', 'Ukuran foto profil maksimal ' + limit + ' MB.');

                return;
            }

            var formData = new FormData();
            formData.append('avatar', file);
            setBusy(true);

            postAvatar(uploadUrl, formData).then(function (data) {
                updateAvatars(data.avatar_url || '', data.can_delete_avatar === true);
                notify('success', data.message || 'Foto profil berhasil diperbarui.');
            }).catch(function (error) {
                notify('error', error && error.message ? error.message : 'Foto profil gagal diperbarui. Coba lagi.');
            }).then(function () {
                setBusy(false);
                input.value = '';
            });
        });

        function performDelete() {
            if (busy || root.getAttribute('data-has-avatar') !== '1') {
                return;
            }

            setBusy(true);

            postAvatar(deleteUrl, new FormData()).then(function (data) {
                updateAvatars(data.avatar_url || '', data.can_delete_avatar === true);
                notify('success', data.message || 'Foto profil berhasil dihapus.');
            }).catch(function (error) {
                notify('error', error && error.message ? error.message : 'Foto profil gagal dihapus. Coba lagi.');
            }).then(function () {
                setBusy(false);
            });
        }

        if (deleteBtn) {
            deleteBtn.addEventListener('click', function () {
                if (busy || root.getAttribute('data-has-avatar') !== '1') {
                    return;
                }

                closeMenu();

                if (deleteDialog && typeof deleteDialog.showModal === 'function') {
                    openModal(deleteDialog);

                    return;
                }

                if (window.confirm('Yakin ingin menghapus foto profil kamu? Avatar akan kembali menggunakan maskot Badi.')) {
                    performDelete();
                }
            });
        }

        if (deleteConfirm) {
            deleteConfirm.addEventListener('click', function () {
                if (busy) {
                    return;
                }

                if (deleteDialog) {
                    closeModal(deleteDialog);
                }

                performDelete();
            });
        }
    }

    /* ---------------------------------------------------------------------
     * Salin teks (Kode Pass, link event)
     * ------------------------------------------------------------------- */

    function copyTextValue(text) {
        var fallback = function () {
            return new Promise(function (resolve, reject) {
                var helper = document.createElement('textarea');
                helper.value = text;
                helper.setAttribute('readonly', '');
                helper.style.position = 'fixed';
                helper.style.top = '-9999px';
                helper.style.opacity = '0';
                document.body.appendChild(helper);
                helper.focus();
                helper.select();

                var copied = false;

                try {
                    copied = document.execCommand('copy');
                } catch (error) {
                    copied = false;
                }

                helper.remove();

                if (copied) {
                    resolve();
                } else {
                    reject(new Error('copy_failed'));
                }
            });
        };

        if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
            return navigator.clipboard.writeText(text).catch(fallback);
        }

        return fallback();
    }

    function initCopyButtons() {
        document.addEventListener('click', function (event) {
            var button = event.target.closest ? event.target.closest('[data-copy-value]') : null;

            if (!button) {
                return;
            }

            event.preventDefault();

            var value = button.getAttribute('data-copy-value') || '';

            if (value === '') {
                return;
            }

            var label = button.getAttribute('data-copy-label') || 'Teks';
            var labelEl = button.querySelector('.btn-label, .event-pass-copy-label');
            var originalLabel = labelEl ? labelEl.textContent : '';

            copyTextValue(value).then(function () {
                if (window.Ngumpul && typeof window.Ngumpul.toast === 'function') {
                    window.Ngumpul.toast({
                        type: 'success',
                        message: label + ' berhasil disalin.'
                    });
                }

                button.classList.add('is-copied');

                if (labelEl) {
                    labelEl.textContent = 'Tersalin';
                    window.setTimeout(function () {
                        labelEl.textContent = originalLabel;
                    }, 1800);
                }

                window.setTimeout(function () {
                    button.classList.remove('is-copied');
                }, 1800);
            }).catch(function () {
                if (window.Ngumpul && typeof window.Ngumpul.toast === 'function') {
                    window.Ngumpul.toast({
                        type: 'error',
                        message: label + ' gagal disalin. Salin secara manual.'
                    });
                }
            });
        });
    }

    /* ---------------------------------------------------------------------
     * Badge navigasi (notifikasi & modul lain dengan data backend)
     * ------------------------------------------------------------------- */

    function initNavigationBadges()
    {
        var badges = document.querySelectorAll('[data-notification-badge]');

        if (!badges.length) {
            return;
        }

        var endpoint = badges[0].getAttribute('data-unread-url') || '/api/notifications/unread';
        var lastCount = -1;

        function applyCount(rawCount)
        {
            var count = Math.max(0, parseInt(String(rawCount), 10) || 0);
            var label = count > 99 ? '99+' : String(count);

            lastCount = count;

            badges.forEach(function (badge) {
                var countEl = badge.querySelector('[data-notification-count]');

                if (countEl) {
                    countEl.textContent = label;
                    countEl.hidden = count === 0;
                }

                badge.classList.toggle('has-unread', count > 0);

                var baseLabel = badge.getAttribute('data-label') || 'Notifikasi';
                badge.setAttribute('aria-label', count > 0
                    ? baseLabel + ', ' + count + ' belum dibaca'
                    : baseLabel);
            });
        }

        function refresh()
        {
            if (document.hidden) {
                return;
            }

            fetch(endpoint, {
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
                    if (data && typeof data.unread !== 'undefined') {
                        applyCount(data.unread);
                    }
                })
                .catch(function () {
                    // Badge tetap memakai angka terakhir dari server.
                });
        }

        refresh();
        window.setInterval(refresh, 60000);

        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) {
                refresh();
            }
        });

        window.addEventListener('pageshow', function (event) {
            if (event.persisted) {
                refresh();
            }
        });
    }

    /* ---------------------------------------------------------------------
     * Inisialisasi
     * ------------------------------------------------------------------- */

    function init()
    {
        initIcons();
        initGoogleLoginLinks();
        initLoadingForms();
        initDropdowns();
        initModals();
        initToasts();
        initCopyButtons();
        initAutoSubmit();
        initCharCounters();
        initWelcomeSlideshow();
        initConfirmForms();
        initSaveEventForms();
        initClickableCards();
        initAdminActionMenus();
        initAdminSidebar();
        initAvatarUpload();
        initNavigationBadges();
    }

    window.Ngumpul = {
        toast: createToast,
        refreshIcons: initIcons,
        closeDropdowns: function () {
            closeAllDropdowns();
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            resetGoogleLoginLinks();
            resetLoadingStates();
            initIcons();
        }
    });
})();
