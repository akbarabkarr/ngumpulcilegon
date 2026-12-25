/**
 * NGUMPULCILEGON — UMKM Discovery: interaksi berbagi profil UMKM.
 */
(function () {
    'use strict';

    function toast(type, message) {
        if (window.Ngumpul && typeof window.Ngumpul.toast === 'function') {
            window.Ngumpul.toast({ type: type, message: message });
        }
    }

    function copyText(text) {
        if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
            return navigator.clipboard.writeText(text);
        }

        return new Promise(function (resolve, reject) {
            var area = document.createElement('textarea');
            area.value = text;
            area.setAttribute('readonly', 'readonly');
            area.style.position = 'fixed';
            area.style.opacity = '0';
            document.body.appendChild(area);
            area.select();

            try {
                var ok = document.execCommand('copy');
                document.body.removeChild(area);
                ok ? resolve() : reject(new Error('copy'));
            } catch (error) {
                document.body.removeChild(area);
                reject(error);
            }
        });
    }

    document.addEventListener('click', function (event) {
        var button = event.target && event.target.closest ? event.target.closest('[data-umkm-share]') : null;

        if (!button) {
            return;
        }

        event.preventDefault();

        var url = button.getAttribute('data-share-url') || window.location.href;
        var title = button.getAttribute('data-share-title') || 'UMKM Cilegon';

        if (typeof navigator.share === 'function') {
            navigator.share({ title: title, text: 'Lihat UMKM lokal Cilegon: ' + title, url: url })
                .then(function () {
                    toast('success', 'Profil UMKM dibagikan.');
                })
                .catch(function () {
                    // Pengguna menutup lembar berbagi; tidak perlu pesan error.
                });
            return;
        }

        copyText(url).then(function () {
            toast('success', 'Tautan profil UMKM disalin.');
        }).catch(function () {
            window.prompt('Salin tautan profil UMKM:', url);
        });
    });
})();
