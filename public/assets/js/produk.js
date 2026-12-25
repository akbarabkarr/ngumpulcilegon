/**
 * NGUMPULCILEGON — Product Catalog: pratinjau foto produk sebelum disimpan.
 */
(function () {
    'use strict';

    function init() {
        var input = document.querySelector('[data-product-photo-input]');
        var preview = document.querySelector('[data-product-photo-preview]');
        var placeholder = document.querySelector('[data-product-photo-placeholder]');
        var removeCheckbox = document.querySelector('[data-product-photo-remove]');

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
                    window.Ngumpul.toast({
                        type: 'warning',
                        message: 'Format foto harus JPG, PNG, atau WEBP.'
                    });
                }
                input.value = '';
                return;
            }

            if (removeCheckbox) {
                removeCheckbox.checked = false;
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

        if (removeCheckbox) {
            removeCheckbox.addEventListener('change', function () {
                if (removeCheckbox.checked && (!input.files || input.files.length === 0)) {
                    showPlaceholder();
                }
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
