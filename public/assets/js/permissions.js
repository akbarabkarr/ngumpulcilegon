/**
 * NGUMPULCILEGON — Mekanisme permintaan izin lokasi & kamera.
 *
 * Menampilkan modal internal terlebih dahulu, lalu memicu Browser API
 * (Geolocation / getUserMedia) hanya setelah pengguna menyetujui.
 */
(function () {
    'use strict';

    var TYPES = {
        location: {
            icon: 'map-pin',
            title: 'Izinkan Akses Lokasi',
            desc: 'Fitur ini membutuhkan lokasi Anda untuk menampilkan posisi pada peta atau memilih lokasi event. Akses hanya diminta saat fitur benar-benar digunakan.',
            privacy: 'Koordinat hanya dipakai di browser. Tidak dikirim ke server dan tidak dibagikan ke pengguna lain.'
        },
        camera: {
            icon: 'camera',
            title: 'Izinkan Akses Kamera',
            desc: 'Pemindaian QR membutuhkan akses kamera untuk membaca kode. Akses hanya diminta saat fitur benar-benar digunakan.',
            privacy: 'Stream kamera dihentikan setelah pemindaian selesai. Video tidak disimpan atau dikirim.'
        }
    };

    function refreshIcons() {
        if (window.Ngumpul && typeof window.Ngumpul.refreshIcons === 'function') {
            window.Ngumpul.refreshIcons();
        } else if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    }

    var modal = null;
    var iconEl = null;
    var titleEl = null;
    var descEl = null;
    var privacyEl = null;
    var requestActions = null;
    var deniedActions = null;
    var allowBtn = null;
    var cancelBtn = null;
    var retryBtn = null;
    var understoodBtn = null;

    var resolver = null;
    var currentType = 'location';
    var currentMode = 'request';

    function cacheDom() {
        modal = document.getElementById('permission-modal');
        if (!modal) {
            return false;
        }

        iconEl = modal.querySelector('[data-permission-icon]');
        titleEl = modal.querySelector('[data-permission-title]');
        descEl = modal.querySelector('[data-permission-desc]');
        privacyEl = modal.querySelector('[data-permission-privacy]');
        requestActions = modal.querySelector('[data-permission-request-actions]');
        deniedActions = modal.querySelector('[data-permission-denied-actions]');
        allowBtn = modal.querySelector('[data-permission-allow]');
        cancelBtn = modal.querySelector('[data-permission-cancel]');
        retryBtn = modal.querySelector('[data-permission-retry]');
        understoodBtn = modal.querySelector('[data-permission-understood]');

        return true;
    }

    function deniedDesc(type) {
        if (type === 'camera') {
            return 'Akses kamera belum diberikan. Aktifkan izin kamera melalui pengaturan browser atau perangkat, lalu coba lagi.';
        }

        return 'Akses lokasi belum diberikan. Aktifkan izin lokasi melalui pengaturan browser atau perangkat, lalu coba lagi.';
    }

    function deniedGuide(type) {
        if (type === 'camera') {
            return 'Panduan: klik ikon kunci/gembok di address bar, pilih Izin, set Kamera ke Izinkan, lalu muat ulang halaman.';
        }

        return 'Panduan: klik ikon kunci/gembok di address bar, pilih Izin, set Lokasi ke Izinkan, lalu muat ulang halaman.';
    }

    function closeWith(result) {
        if (resolver) {
            var r = resolver;
            resolver = null;
            r(result);
        }

        if (modal && modal.open) {
            modal.close();
        }

        syncScrollLock();
    }

    function syncScrollLock() {
        var hasOpen = document.querySelector('dialog.modal[open]') !== null;
        document.documentElement.classList.toggle('modal-open', hasOpen);
    }

    function openModal(type, mode) {
        if (!cacheDom()) {
            return Promise.resolve(mode === 'denied' ? 'understood' : 'cancel');
        }

        currentType = type;
        currentMode = mode;

        var info = TYPES[type] || TYPES.location;

        if (iconEl) {
            iconEl.setAttribute('data-lucide', info.icon);
        }

        if (titleEl) {
            titleEl.textContent = mode === 'denied' ? 'Akses Belum Diberikan' : info.title;
        }

        if (descEl) {
            descEl.textContent = mode === 'denied' ? deniedDesc(type) : info.desc;
        }

        if (privacyEl) {
            privacyEl.textContent = mode === 'denied' ? deniedGuide(type) : info.privacy;
        }

        if (requestActions) {
            requestActions.hidden = mode !== 'request';
        }

        if (deniedActions) {
            deniedActions.hidden = mode !== 'denied';
        }

        return new Promise(function (resolve) {
            resolver = resolve;

            if (typeof modal.showModal === 'function' && !modal.open) {
                modal.showModal();
            }

            document.documentElement.classList.add('modal-open');
            refreshIcons();
        });
    }

    function getPermissionState(type) {
        return new Promise(function (resolve) {
            if (!navigator.permissions || typeof navigator.permissions.query !== 'function') {
                resolve('unknown');

                return;
            }

            var name = type === 'camera' ? 'camera' : 'geolocation';

            navigator.permissions.query({ name: name }).then(function (status) {
                resolve(status && status.state ? status.state : 'unknown');
            }).catch(function () {
                resolve('unknown');
            });
        });
    }

    function showDenied(type, retryFn) {
        openModal(type, 'denied').then(function (action) {
            if (action !== 'retry') {
                return;
            }

            getPermissionState(type).then(function (state) {
                if (state === 'granted') {
                    if (typeof retryFn === 'function') {
                        retryFn();
                    }

                    return;
                }

                if (state === 'prompt') {
                    requestPermission(type, { onAllow: retryFn });
                } else {
                    if (window.Ngumpul && typeof window.Ngumpul.toast === 'function') {
                        window.Ngumpul.toast({
                            type: 'warning',
                            message: 'Izin masih diblokir. Ubah di pengaturan browser, lalu muat ulang halaman.'
                        });
                    }
                }
            });
        });
    }

    function requestPermission(type, handlers) {
        handlers = handlers || {};

        getPermissionState(type).then(function (state) {
            if (state === 'granted') {
                if (typeof handlers.onAllow === 'function') {
                    handlers.onAllow();
                }

                return;
            }

            if (state === 'denied') {
                showDenied(type, handlers.onAllow);

                return;
            }

            openModal(type, 'request').then(function (action) {
                if (action !== 'allow') {
                    return;
                }

                if (typeof handlers.onAllow === 'function') {
                    handlers.onAllow();
                }
            });
        });
    }

    if (cacheDom()) {
        modal.addEventListener('click', function (event) {
            if (event.target === modal) {
                closeWith(currentMode === 'denied' ? 'understood' : 'cancel');
            }
        });

        modal.addEventListener('cancel', function (event) {
            event.preventDefault();
            closeWith(currentMode === 'denied' ? 'understood' : 'cancel');
        });

        if (allowBtn) {
            allowBtn.addEventListener('click', function () {
                closeWith('allow');
            });
        }

        if (cancelBtn) {
            cancelBtn.addEventListener('click', function () {
                closeWith('cancel');
            });
        }

        if (retryBtn) {
            retryBtn.addEventListener('click', function () {
                closeWith('retry');
            });
        }

        if (understoodBtn) {
            understoodBtn.addEventListener('click', function () {
                closeWith('understood');
            });
        }
    }

    window.NgumpulPermission = {
        request: requestPermission,
        showDenied: showDenied,
        getState: getPermissionState
    };
})();
