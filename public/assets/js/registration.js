/**
 * NGUMPULCILEGON — Render QR Code dan unduh Event Pass PNG.
 *
 * Token Event Pass berasal dari server dan hanya ditampilkan kepada pemilik
 * pendaftaran. QR dibuat lokal di browser memakai library qrcode-generator;
 * token tidak pernah dikirim ke layanan pihak ketiga.
 */
(function () {
    'use strict';

    var FONT_FAMILY = '"Plus Jakarta Sans", Arial, sans-serif';

    function renderPassQr() {
        var nodes = document.querySelectorAll('[data-event-pass-qr]');

        if (!nodes.length) {
            return;
        }

        nodes.forEach(function (node) {
            if (node.getAttribute('data-qr-rendered') === '1') {
                return;
            }

            var token = node.getAttribute('data-token') || '';

            if (!token) {
                return;
            }

            if (typeof window.qrcode !== 'function') {
                node.textContent = 'QR Code tidak dapat dimuat. Gunakan kode pass di bawah.';

                return;
            }

            try {
                var qr = window.qrcode(0, 'M');
                qr.addData(token);
                qr.make();

                node.innerHTML = qr.createSvgTag({
                    cellSize: 7,
                    margin: 21,
                    scalable: true
                });
                node.setAttribute('data-qr-rendered', '1');

                var svg = node.querySelector('svg');

                if (svg) {
                    svg.setAttribute('role', 'img');
                    svg.setAttribute('aria-label', node.getAttribute('aria-label') || 'QR Code Event Pass');
                    svg.removeAttribute('width');
                    svg.removeAttribute('height');
                }
            } catch (error) {
                node.textContent = 'QR Code gagal dibuat. Gunakan kode pass di bawah.';
            }
        });
    }

    function notify(type, message) {
        if (window.Ngumpul && typeof window.Ngumpul.toast === 'function') {
            window.Ngumpul.toast({ type: type, message: message });
        }
    }

    function roundedRect(ctx, x, y, width, height, radius) {
        var r = Math.min(radius, width / 2, height / 2);

        ctx.beginPath();
        ctx.moveTo(x + r, y);
        ctx.arcTo(x + width, y, x + width, y + height, r);
        ctx.arcTo(x + width, y + height, x, y + height, r);
        ctx.arcTo(x, y + height, x, y, r);
        ctx.arcTo(x, y, x + width, y, r);
        ctx.closePath();
    }

    function fitWithEllipsis(ctx, text, maxWidth) {
        if (ctx.measureText(text).width <= maxWidth) {
            return text;
        }

        var trimmed = text;

        while (trimmed.length > 1 && ctx.measureText(trimmed + '…').width > maxWidth) {
            trimmed = trimmed.slice(0, -1);
        }

        return trimmed.replace(/\s+$/, '') + '…';
    }

    function measureFont(ctx, weight, size) {
        ctx.font = weight + ' ' + size + 'px ' + FONT_FAMILY;
    }

    function wrapText(ctx, text, maxWidth) {
        var words = String(text || '').replace(/\s+/g, ' ').trim().split(' ').filter(Boolean);

        if (!words.length) {
            return ['-'];
        }

        var lines = [];
        var current = '';

        words.forEach(function (word) {
            var candidate = current ? current + ' ' + word : word;

            if (ctx.measureText(candidate).width <= maxWidth) {
                current = candidate;

                return;
            }

            if (current !== '') {
                lines.push(current);
                current = '';
            }

            if (ctx.measureText(word).width <= maxWidth) {
                current = word;

                return;
            }

            var chunk = '';

            for (var i = 0; i < word.length; i++) {
                var next = chunk + word.charAt(i);

                if (ctx.measureText(next).width > maxWidth && chunk !== '') {
                    lines.push(chunk);
                    chunk = word.charAt(i);
                } else {
                    chunk = next;
                }
            }

            current = chunk;
        });

        if (current !== '') {
            lines.push(current);
        }

        return lines.length ? lines : ['-'];
    }

    function fitSingleLine(ctx, text, maxWidth, startSize, minSize, weight) {
        var value = String(text || '').replace(/\s+/g, ' ').trim() || '-';
        var size = startSize;

        measureFont(ctx, weight, size);

        while (size > minSize && ctx.measureText(value).width > maxWidth) {
            size -= 1;
            measureFont(ctx, weight, size);
        }

        return { size: size, text: fitWithEllipsis(ctx, value, maxWidth) };
    }

    function fitBlock(ctx, text, maxWidth, maxLines, startSize, minSize, weight) {
        var value = String(text || '').replace(/\s+/g, ' ').trim() || '-';
        var size = startSize;
        var lines = [];

        while (size >= minSize) {
            measureFont(ctx, weight, size);
            lines = wrapText(ctx, value, maxWidth);

            if (lines.length <= maxLines) {
                return { size: size, lines: lines };
            }

            size -= 1;
        }

        measureFont(ctx, weight, minSize);
        lines = wrapText(ctx, value, maxWidth);

        if (lines.length > maxLines) {
            lines = lines.slice(0, maxLines);
            lines[maxLines - 1] = fitWithEllipsis(ctx, lines[maxLines - 1], maxWidth);
        }

        return { size: minSize, lines: lines };
    }

    /* Template event-pass.png: ukuran asli 1344 x 756 px. Koordinat di bawah
       memakai skala 1x template lalu digambar pada kanvas 2x agar tajam. */
    var TEMPLATE_WIDTH = 1344;
    var TEMPLATE_HEIGHT = 756;
    var TEMPLATE_SCALE = 2;
    var PASS_INK = '#171717';
    var PASS_PILL_FILL = '#FAF9F7';

    function drawSingleLine(ctx, text, x, baseline, maxWidth, startSize, minSize, weight) {
        var fit = fitSingleLine(ctx, text, maxWidth, startSize, minSize, weight);
        measureFont(ctx, weight, fit.size);
        ctx.textAlign = 'left';
        ctx.fillStyle = PASS_INK;
        ctx.fillText(fit.text, x, baseline);
    }

    function drawCenteredSingleLine(ctx, text, centerX, baseline, maxWidth, startSize, minSize, weight) {
        var fit = fitSingleLine(ctx, text, maxWidth, startSize, minSize, weight);
        measureFont(ctx, weight, fit.size);
        ctx.textAlign = 'center';
        ctx.fillStyle = PASS_INK;
        ctx.fillText(fit.text, centerX, baseline);
    }

    function drawCenteredBlock(ctx, lines, size, centerX, centerY, lineHeight, weight) {
        measureFont(ctx, weight, size);
        ctx.textAlign = 'center';
        ctx.fillStyle = PASS_INK;

        var offset = ((lines.length - 1) * lineHeight) / 2;

        lines.forEach(function (line, index) {
            ctx.fillText(line, centerX, centerY - offset + index * lineHeight + size * 0.36);
        });
    }

    function buildPassCanvas(button, token, template) {
        if (typeof window.qrcode !== 'function') {
            throw new Error('QR library is not loaded.');
        }

        var attr = function (name, fallback) {
            var value = button.getAttribute(name);

            return value !== null && value !== '' ? value : fallback;
        };

        var title = attr('data-event-title', 'Event');
        var startDate = attr('data-event-start-date', attr('data-event-start', '-'));
        var startTime = attr('data-event-start-time', '');
        var endDate = attr('data-event-end-date', attr('data-event-end', '-'));
        var endTime = attr('data-event-end-time', '');
        var locationName = attr('data-event-location-name', attr('data-event-location', '-'));
        var district = attr('data-event-district', '');
        var participantName = attr('data-participant-name', '-');
        var registrationId = attr('data-registration-id', '-');
        var statusLabel = attr('data-status-label', 'Terdaftar');

        var qr = window.qrcode(0, 'M');
        qr.addData(token);
        qr.make();

        var canvas = document.createElement('canvas');
        canvas.width = TEMPLATE_WIDTH * TEMPLATE_SCALE;
        canvas.height = TEMPLATE_HEIGHT * TEMPLATE_SCALE;

        var ctx = canvas.getContext('2d');

        if (!ctx) {
            throw new Error('Canvas is not available.');
        }

        ctx.imageSmoothingEnabled = true;
        ctx.imageSmoothingQuality = 'high';
        ctx.drawImage(template, 0, 0, canvas.width, canvas.height);
        ctx.scale(TEMPLATE_SCALE, TEMPLATE_SCALE);
        ctx.textBaseline = 'alphabetic';

        // 1. Nama event di kotak putus-putus (x 340-790, y 266-328).
        var titleFit = fitBlock(ctx, title, 410, 2, 26, 12, '800');
        drawCenteredBlock(ctx, titleFit.lines, titleFit.size, 565, 297, titleFit.size * 1.2, '800');

        // 2. Tanggal dan waktu: 2 baris x 2 kolom di samping ikon kalender.
        drawSingleLine(ctx, startDate, 390, 391, 175, 17, 10, '600');
        drawSingleLine(ctx, startTime, 589, 391, 153, 17, 10, '600');
        drawSingleLine(ctx, endDate, 390, 424, 175, 17, 10, '600');
        drawSingleLine(ctx, endTime, 589, 424, 153, 17, 10, '600');

        // 3. Lokasi: dua baris di samping ikon pin.
        drawSingleLine(ctx, locationName, 390, 486, 352, 18, 10, '600');

        if (district !== '') {
            drawSingleLine(ctx, district, 390, 518, 352, 18, 10, '600');
        }

                // 4. Nama peserta di Ticket Stub di antara dua garis putus-putus (y 215 dan 251).
        var nameValue = String(participantName || '').replace(/\s+/g, ' ').trim() || '-';
        ctx.textAlign = 'left';
        ctx.fillStyle = PASS_INK;

        measureFont(ctx, '700', 15);

        if (ctx.measureText(nameValue).width <= 290) {
            drawSingleLine(ctx, nameValue, 937, 245, 290, 22, 15, '700');
        } else {
            var nameFit = fitBlock(ctx, nameValue, 290, 2, 16, 10, '700');
            measureFont(ctx, '700', nameFit.size);

            nameFit.lines.forEach(function (line, index) {
                ctx.fillText(line, 937, 228 + index * 19);
            });
        }

        // 5. ID pendaftaran di dalam kotak.
        drawSingleLine(ctx, '#' + registrationId, 952, 325, 264, 20, 12, '700');

        // 6. Status kepesertaan di dalam pill: tutup teks lama lalu tulis status asli.
        roundedRect(ctx, 937, 361, 188, 30, 15);
        ctx.fillStyle = PASS_PILL_FILL;
        ctx.fill();
        drawCenteredSingleLine(ctx, 'STATUS: ' + String(statusLabel).toUpperCase(), 1031, 382, 166, 18, 10, '700');

        // 7. QR Code asli di dalam bingkai QR (interior x 1010-1154, y 462-607).
        ctx.fillStyle = '#FFFFFF';
        ctx.fillRect(1010, 462, 144, 145);

        var modules = qr.getModuleCount();
        var quietZone = 4;
        var total = modules + quietZone * 2;
        var cellSize = Math.max(1, Math.floor(Math.min(144, 145) / total));
        var codeSize = cellSize * total;
        var originX = 1010 + Math.floor((144 - codeSize) / 2);
        var originY = 462 + Math.floor((145 - codeSize) / 2);

        ctx.fillStyle = '#111111';

        for (var row = 0; row < modules; row++) {
            for (var col = 0; col < modules; col++) {
                if (qr.isDark(row, col)) {
                    ctx.fillRect(
                        originX + (col + quietZone) * cellSize,
                        originY + (row + quietZone) * cellSize,
                        cellSize,
                        cellSize
                    );
                }
            }
        }

        return canvas;
    }

    function loadPassTemplate(src) {
        if (!src) {
            return Promise.reject(new Error('Template Event Pass tidak tersedia.'));
        }

        if (!window.__ngumpulPassTemplates) {
            window.__ngumpulPassTemplates = {};
        }

        var cache = window.__ngumpulPassTemplates;

        if (cache[src]) {
            return cache[src];
        }

        cache[src] = new Promise(function (resolve, reject) {
            var image = new Image();
            image.decoding = 'async';
            image.onload = function () {
                resolve(image);
            };
            image.onerror = function () {
                delete cache[src];
                reject(new Error('Template Event Pass gagal dimuat.'));
            };
            image.src = src;
        });

        return cache[src];
    }

    function triggerDownload(href, filename, shouldRevoke) {
        var link = document.createElement('a');
        link.href = href;
        link.download = filename;
        link.rel = 'noopener';
        link.style.display = 'none';
        document.body.appendChild(link);
        link.click();
        link.remove();

        if (shouldRevoke) {
            window.setTimeout(function () {
                URL.revokeObjectURL(href);
            }, 1500);
        }
    }

    function downloadCanvas(canvas, filename, done) {
        var fallback = function () {
            triggerDownload(canvas.toDataURL('image/png'), filename, false);
            done();
        };

        if (typeof canvas.toBlob === 'function') {
            canvas.toBlob(function (blob) {
                if (!blob) {
                    fallback();

                    return;
                }

                var url = URL.createObjectURL(blob);
                triggerDownload(url, filename, true);
                done();
            }, 'image/png');

            return;
        }

        fallback();
    }

    function initPassDownload() {
        var buttons = document.querySelectorAll('[data-event-pass-download]');
        var qrNode = document.querySelector('[data-event-pass-qr]');

        if (!buttons.length) {
            return;
        }

        var token = qrNode ? qrNode.getAttribute('data-token') || '' : '';

        buttons.forEach(function (button) {
            button.addEventListener('click', function () {
                if (button.disabled) {
                    return;
                }

                if (!token || typeof window.qrcode !== 'function') {
                    notify('error', 'Event Pass tidak dapat diunduh. Muat ulang halaman lalu coba lagi.');

                    return;
                }

                var filename = button.getAttribute('data-filename') || 'Event-Pass.png';
                var templateUrl = button.getAttribute('data-template-url') || '';
                button.disabled = true;
                button.classList.add('is-loading');
                button.setAttribute('aria-busy', 'true');

                var finish = function () {
                    button.disabled = false;
                    button.classList.remove('is-loading');
                    button.removeAttribute('aria-busy');
                };

                var run = function () {
                    loadPassTemplate(templateUrl).then(function (template) {
                        var canvas = buildPassCanvas(button, token, template);
                        downloadCanvas(canvas, filename, finish);
                    }).catch(function () {
                        finish();
                        notify('error', 'Event Pass gagal diunduh. Silakan coba lagi.');
                    });
                };

                if (document.fonts && document.fonts.ready && typeof document.fonts.ready.then === 'function') {
                    document.fonts.ready.then(function () {
                        run();
                    }, function () {
                        run();
                    });
                } else {
                    run();
                }
            });
        });
    }

    function init() {
        renderPassQr();
        initPassDownload();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
