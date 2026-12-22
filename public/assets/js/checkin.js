/**
 * NGUMPULCILEGON - Check-in QR Event Pass.
 *
 * Memindai QR melalui kamera memakai jsQR (lokal) atau BarcodeDetector bawaan
 * browser bila tersedia. Token tetap divalidasi di server; hasil sukses/gagal
 * ditampilkan di panel hasil dan data peserta di halaman diperbarui.
 */
(function () {
    'use strict';

    var FAILURE_TITLES = {
        invalid_token: 'QR Code Tidak Valid',
        already_used: 'QR Code Sudah Digunakan',
        cancelled: 'Pendaftaran Dibatalkan',
        revoked_pass: 'Event Pass Nonaktif',
        wrong_method: 'Metode Check-in Tidak Sesuai',
        invalid_event_status: 'Check-in Belum Tersedia',
        not_found: 'Peserta Tidak Ditemukan',
        invalid_status: 'Status Tidak Valid',
        error: 'Check-in Gagal'
    };

    function initCheckinScanner() {
        var root = document.querySelector('[data-checkin-scanner]');

        if (!root) {
            return;
        }

        var url = root.getAttribute('data-checkin-url') || '';

        if (!url) {
            return;
        }

        var video = root.querySelector('[data-scanner-video]');
        var canvas = root.querySelector('[data-scanner-canvas]');
        var placeholder = root.querySelector('[data-scanner-placeholder]');
        var startBtn = root.querySelector('[data-scanner-start]');
        var stopBtn = root.querySelector('[data-scanner-stop]');
        var hint = root.querySelector('[data-scanner-hint]');
        var resultBox = root.querySelector('[data-checkin-result]');
        var codeForm = root.querySelector('[data-checkin-code-form]');
        var tokenInput = root.querySelector('[data-checkin-token-input]');
        var tokenSubmit = root.querySelector('[data-checkin-token-submit]');
        var csrfMeta = document.querySelector('meta[name="csrf-token"]');
        var csrfToken = csrfMeta ? (csrfMeta.getAttribute('content') || '') : '';

        if (!video || !canvas || !startBtn || !resultBox) {
            return;
        }

        var stream = null;
        var scanning = false;
        var paused = false;
        var requesting = false;
        var rafId = 0;
        var detector = null;
        var lastFrameAt = 0;
        var lastToken = '';
        var lastTokenAt = 0;
        var resumeTimer = 0;
        var consumedTokens = {};
        var defaultHint = hint ? hint.textContent : '';
        var successModal = document.querySelector('[data-checkin-success-modal]');
        var successModalShown = false;
        var hasJsQr = typeof window.jsQR === 'function';
        var cameraSupported = hasJsQr;

        if (successModal) {
            successModal.addEventListener('close', function () {
                successModalShown = false;

                if (scanning) {
                    resumeScanning();
                }
            });
        }

        if (!hasJsQr) {
            if (typeof window.BarcodeDetector === 'function') {
                try {
                    detector = new window.BarcodeDetector({ formats: ['qr_code'] });
                    cameraSupported = true;
                } catch (error) {
                    detector = null;
                }
            }
        }

        if (!cameraSupported) {
            startBtn.disabled = true;

            if (hint) {
                hint.textContent = 'Browser ini belum mendukung pemindaian QR lewat kamera. Gunakan input Kode Pass di samping.';
                hint.classList.add('is-error');
            }
        }

        function refreshIcons() {
            if (window.Ngumpul && typeof window.Ngumpul.refreshIcons === 'function') {
                window.Ngumpul.refreshIcons();
            } else if (window.lucide && typeof window.lucide.createIcons === 'function') {
                window.lucide.createIcons();
            }
        }

        function iconNode(name) {
            var icon = document.createElement('i');
            icon.setAttribute('data-lucide', name);
            icon.setAttribute('aria-hidden', 'true');

            return icon;
        }

        function setHint(message, isError) {
            if (!hint) {
                return;
            }

            hint.textContent = message;
            hint.classList.toggle('is-error', !!isError);
        }

        function renderResult(type, title, message, name, showResume) {
            resultBox.hidden = false;
            resultBox.className = 'checkin-result is-' + type;
            resultBox.innerHTML = '';

            var iconWrap = document.createElement('span');
            iconWrap.className = 'checkin-result-icon';
            iconWrap.setAttribute('aria-hidden', 'true');
            iconWrap.appendChild(iconNode(type === 'success' ? 'check-circle-2' : 'x-circle'));

            var copy = document.createElement('div');
            copy.className = 'checkin-result-copy';

            var titleEl = document.createElement('p');
            titleEl.className = 'checkin-result-title';
            titleEl.textContent = title;
            copy.appendChild(titleEl);

            if (name) {
                var nameEl = document.createElement('p');
                nameEl.className = 'checkin-result-name';
                nameEl.textContent = name;
                copy.appendChild(nameEl);
            }

            var msgEl = document.createElement('p');
            msgEl.className = 'checkin-result-message';
            msgEl.textContent = message;
            copy.appendChild(msgEl);

            if (showResume && scanning) {
                var resumeBtn = document.createElement('button');
                resumeBtn.type = 'button';
                resumeBtn.className = 'btn btn-secondary btn-sm';
                resumeBtn.appendChild(iconNode('scan-qr-code'));

                var resumeLabel = document.createElement('span');
                resumeLabel.className = 'btn-label';
                resumeLabel.textContent = 'Pindai QR Lain';
                resumeBtn.appendChild(resumeLabel);
                resumeBtn.addEventListener('click', resumeScanning);
                copy.appendChild(resumeBtn);
            }

            resultBox.appendChild(iconWrap);
            resultBox.appendChild(copy);

            refreshIcons();
        }

        function openSuccessModal(participant) {
            if (!successModal || successModal.open) {
                return false;
            }

            var participantName = String((participant && participant.name) || '').trim();
            var eventTitle = String(successModal.getAttribute('data-event-title') || '').trim();
            var nameEl = successModal.querySelector('[data-checkin-success-name]');
            var eventEl = successModal.querySelector('[data-checkin-success-event]');

            if (nameEl) {
                nameEl.textContent = participantName !== '' ? participantName : '-';
            }

            if (eventEl) {
                eventEl.textContent = eventTitle !== '' ? eventTitle : '-';
            }

            if (scanning) {
                paused = true;
            }

            if (typeof successModal.showModal === 'function') {
                successModal.showModal();
                document.documentElement.classList.add('modal-open');
            } else {
                successModal.setAttribute('open', '');
            }

            refreshIcons();

            var closeBtn = successModal.querySelector('[data-modal-close]');

            if (closeBtn && typeof closeBtn.focus === 'function') {
                closeBtn.focus();
            }

            return true;
        }

        function updateStats(stats) {
            ['registered', 'checked_in', 'not_checked_in', 'cancelled'].forEach(function (key) {
                if (typeof stats[key] === 'undefined') {
                    return;
                }

                var wrap = document.querySelector('[data-checkin-stat="' + key + '"]');

                if (!wrap) {
                    return;
                }

                var valueEl = wrap.querySelector('.stat-value');

                if (valueEl) {
                    valueEl.textContent = String(stats[key]);
                }
            });
        }

        function updateParticipantRow(participant) {
            var id = String(participant.registration_id || '');

            if (!/^\d+$/.test(id)) {
                return;
            }

            var row = document.querySelector('[data-participant-row][data-registration-id="' + id + '"]');

            if (!row) {
                return;
            }

            row.setAttribute('data-status', 'checked_in');
            row.classList.add('is-checked-in');

            var statusCell = row.querySelector('[data-participant-status]');

            if (statusCell) {
                statusCell.innerHTML = '';

                var badge = document.createElement('span');
                badge.className = 'badge badge-success';
                badge.appendChild(iconNode('check-circle-2'));
                badge.appendChild(document.createTextNode('Sudah Check-in'));
                statusCell.appendChild(badge);
            }

            var timeCell = row.querySelector('[data-participant-checkin-time]');

            if (timeCell) {
                timeCell.textContent = participant.checked_in_at_label || '-';
            }

            refreshIcons();
        }

        function resumeScanning() {
            if (resumeTimer) {
                window.clearTimeout(resumeTimer);
                resumeTimer = 0;
            }

            paused = false;
            requesting = false;
            lastToken = '';
            lastTokenAt = 0;
            resultBox.hidden = true;

            if (scanning) {
                setHint('Kamera aktif. Arahkan QR Code ke dalam bingkai.', false);
            }
        }

        function scheduleResume() {
            if (!scanning) {
                paused = false;
                requesting = false;

                return;
            }

            if (resumeTimer) {
                window.clearTimeout(resumeTimer);
            }

            paused = true;

            resumeTimer = window.setTimeout(function () {
                resumeTimer = 0;

                if (!scanning) {
                    return;
                }

                paused = false;
                requesting = false;
                setHint('Kamera aktif. Arahkan QR Code ke dalam bingkai.', false);
            }, 2400);
        }

        function submitToken(rawToken, fromCamera) {
            var token = String(rawToken || '').trim();

            if (token === '') {
                return Promise.resolve(false);
            }

            if (fromCamera) {
                requesting = true;
            } else if (tokenSubmit) {
                tokenSubmit.disabled = true;
                tokenSubmit.classList.add('is-loading');
            }

            return fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ token: token })
            }).then(function (response) {
                return response.text().then(function (text) {
                    var data = null;

                    try {
                        data = JSON.parse(text);
                    } catch (error) {
                        data = null;
                    }

                    return { response: response, data: data || {} };
                });
            }).then(function (outcome) {
                var data = outcome.data || {};
                var ok = outcome.response.ok && data.ok === true;
                var message = data.message || (data.error && data.error.message) || '';

                if (ok) {
                    var participant = data.participant || {};
                    var details = [];

                    if (fromCamera) {
                        consumedTokens[token] = true;
                    }

                    if (participant.email) {
                        details.push(String(participant.email));
                    }

                    if (participant.checked_in_at_label) {
                        details.push('Check-in ' + String(participant.checked_in_at_label));
                    }

                    details.push('Kehadiran tercatat.');

                    renderResult(
                        'success',
                        'Check-in Berhasil',
                        details.join(' \u00B7 '),
                        String(participant.name || ''),
                        false
                    );

                    successModalShown = openSuccessModal(participant);

                    if (participant.registration_id) {
                        updateParticipantRow(participant);
                    }

                    if (data.stats) {
                        updateStats(data.stats);
                    }

                    if (window.Ngumpul && typeof window.Ngumpul.toast === 'function') {
                        window.Ngumpul.toast('success', data.message || 'Check-in berhasil.');
                    }

                    return true;
                }

                var code = String(data.code || 'error');
                var failMessage = message;

                if (!failMessage) {
                    failMessage = outcome.response.status === 419
                        ? 'Sesi keamanan telah kedaluwarsa. Muat ulang halaman lalu coba lagi.'
                        : 'Check-in gagal diproses. Silakan coba lagi.';
                }

                renderResult(
                    'error',
                    FAILURE_TITLES[code] || 'Check-in Gagal',
                    failMessage,
                    '',
                    fromCamera
                );

                if (fromCamera) {
                    requesting = false;
                    paused = true;
                }

                if (window.Ngumpul && typeof window.Ngumpul.toast === 'function') {
                    window.Ngumpul.toast('error', failMessage);
                }

                return false;
            }).catch(function () {
                var failMessage = 'Koneksi ke server gagal. Periksa jaringan lalu coba lagi.';

                renderResult('error', 'Koneksi Gagal', failMessage, '', fromCamera);

                if (fromCamera) {
                    requesting = false;
                    paused = true;
                }

                return false;
            }).then(function (ok) {
                if (fromCamera) {
                    requesting = false;

                    if (ok) {
                        paused = true;

                        if (!successModalShown) {
                            scheduleResume();
                        }
                    }
                } else if (tokenSubmit) {
                    tokenSubmit.disabled = false;
                    tokenSubmit.classList.remove('is-loading');
                }

                return ok;
            });
        }

        function handleDetectedToken(rawValue) {
            if (paused || requesting) {
                return;
            }

            var token = String(rawValue || '').trim();

            if (token === '' || consumedTokens[token]) {
                return;
            }

            var now = Date.now();

            if (token === lastToken && now - lastTokenAt < 2500) {
                return;
            }

            lastToken = token;
            lastTokenAt = now;
            paused = true;
            submitToken(token, true);
        }

        function decodeWithJsQr() {
            var videoWidth = video.videoWidth || 0;
            var videoHeight = video.videoHeight || 0;

            if (videoWidth < 2 || videoHeight < 2) {
                return null;
            }

            var targetWidth = Math.min(640, videoWidth);
            var targetHeight = Math.max(1, Math.round(videoHeight * (targetWidth / videoWidth)));

            if (canvas.width !== targetWidth) {
                canvas.width = targetWidth;
            }

            if (canvas.height !== targetHeight) {
                canvas.height = targetHeight;
            }

            var context = canvas.getContext('2d', { willReadFrequently: true });

            if (!context) {
                return null;
            }

            context.drawImage(video, 0, 0, targetWidth, targetHeight);

            var image = context.getImageData(0, 0, targetWidth, targetHeight);
            var result = window.jsQR(image.data, targetWidth, targetHeight, {
                inversionAttempts: 'attemptBoth'
            });

            return result && typeof result.data === 'string' && result.data !== '' ? result.data : null;
        }

        function tick() {
            if (!scanning) {
                return;
            }

            rafId = window.requestAnimationFrame(tick);

            if (paused || requesting) {
                return;
            }

            var now = Date.now();

            if (now - lastFrameAt < 180) {
                return;
            }

            lastFrameAt = now;

            if (video.readyState < 2) {
                return;
            }

            if (hasJsQr) {
                var token = null;

                try {
                    token = decodeWithJsQr();
                } catch (error) {
                    token = null;
                }

                if (token) {
                    handleDetectedToken(token);
                }

                return;
            }

            if (detector) {
                detector.detect(video).then(function (codes) {
                    if (!codes || !codes.length) {
                        return;
                    }

                    var value = typeof codes[0].rawValue === 'string' ? codes[0].rawValue : '';

                    if (value) {
                        handleDetectedToken(value);
                    }
                }).catch(function () {
                    /* abaikan frame yang gagal didekode */
                });
            }
        }

        function handleCameraError(error) {
            scanning = false;
            paused = false;
            requesting = false;

            if (rafId) {
                window.cancelAnimationFrame(rafId);
                rafId = 0;
            }

            if (stream) {
                try {
                    stream.getTracks().forEach(function (track) {
                        track.stop();
                    });
                } catch (stopError) {
                    /* abaikan */
                }

                stream = null;
            }

            root.classList.remove('is-scanning');

            if (placeholder) {
                placeholder.hidden = false;
            }

            startBtn.hidden = false;
            startBtn.disabled = false;
            startBtn.classList.remove('is-loading');

            if (stopBtn) {
                stopBtn.hidden = true;
            }

            var name = error && error.name ? String(error.name) : '';
            var message;
            var permissionDenied = false;

            if (!window.isSecureContext) {
                message = 'Kamera hanya tersedia melalui HTTPS atau localhost. Gunakan input Kode Pass di samping.';
            } else if (name === 'NotAllowedError' || name === 'SecurityError' || name === 'PermissionDeniedError') {
                message = 'Izin kamera ditolak. Izinkan akses kamera di pengaturan browser, lalu coba lagi.';
                permissionDenied = true;
            } else if (name === 'NotFoundError' || name === 'DevicesNotFoundError' || name === 'OverconstrainedError') {
                message = 'Kamera tidak ditemukan. Gunakan input Kode Pass di samping.';
            } else if (name === 'NotReadableError' || name === 'TrackStartError') {
                message = 'Kamera sedang digunakan aplikasi lain. Tutup aplikasi tersebut lalu coba lagi.';
            } else {
                message = 'Kamera tidak dapat diakses. Periksa izin browser atau gunakan input Kode Pass di samping.';
            }

            setHint(message, true);

            if (permissionDenied && window.NgumpulPermission && typeof window.NgumpulPermission.showDenied === 'function') {
                window.NgumpulPermission.showDenied('camera', startCameraFlow);
            } else {
                renderResult('error', 'Kamera Tidak Tersedia', message, '', false);
            }
        }

        function startCamera() {
            if (scanning || requesting) {
                return;
            }

            if (!cameraSupported) {
                setHint('Browser ini belum mendukung pemindaian QR lewat kamera. Gunakan input Kode Pass di samping.', true);

                return;
            }

            if (!navigator.mediaDevices || typeof navigator.mediaDevices.getUserMedia !== 'function') {
                handleCameraError({ name: 'UnsupportedError' });

                return;
            }

            if (resumeTimer) {
                window.clearTimeout(resumeTimer);
                resumeTimer = 0;
            }

            paused = false;
            requesting = false;
            startBtn.disabled = true;
            startBtn.classList.add('is-loading');
            setHint('Meminta akses kamera...', false);

            navigator.mediaDevices.getUserMedia({
                audio: false,
                video: {
                    facingMode: { ideal: 'environment' },
                    width: { ideal: 1280 },
                    height: { ideal: 720 }
                }
            }).then(function (mediaStream) {
                stream = mediaStream;
                video.srcObject = mediaStream;
                video.muted = true;
                video.setAttribute('playsinline', '');

                try {
                    var playPromise = video.play();

                    if (playPromise && typeof playPromise.catch === 'function') {
                        playPromise.catch(function () {
                            /* video tetap diproses saat frame tersedia */
                        });
                    }
                } catch (playError) {
                    /* abaikan */
                }

                scanning = true;
                lastFrameAt = 0;
                lastToken = '';
                lastTokenAt = 0;
                consumedTokens = {};
                startBtn.classList.remove('is-loading');
                startBtn.hidden = true;

                if (stopBtn) {
                    stopBtn.hidden = false;
                    stopBtn.disabled = false;
                }

                if (placeholder) {
                    placeholder.hidden = true;
                }

                root.classList.add('is-scanning');
                setHint('Kamera aktif. Arahkan QR Code ke dalam bingkai.', false);

                if (rafId) {
                    window.cancelAnimationFrame(rafId);
                }

                rafId = window.requestAnimationFrame(tick);
            }).catch(function (error) {
                handleCameraError(error);
            });
        }

        function stopCamera() {
            scanning = false;
            paused = false;
            requesting = false;

            if (resumeTimer) {
                window.clearTimeout(resumeTimer);
                resumeTimer = 0;
            }

            if (rafId) {
                window.cancelAnimationFrame(rafId);
                rafId = 0;
            }

            if (stream) {
                try {
                    stream.getTracks().forEach(function (track) {
                        track.stop();
                    });
                } catch (error) {
                    /* abaikan */
                }

                stream = null;
            }

            try {
                video.pause();
            } catch (error) {
                /* abaikan */
            }

            video.srcObject = null;
            root.classList.remove('is-scanning');

            if (placeholder) {
                placeholder.hidden = false;
            }

            startBtn.hidden = false;
            startBtn.disabled = !cameraSupported;
            startBtn.classList.remove('is-loading');

            if (stopBtn) {
                stopBtn.hidden = true;
            }

            if (cameraSupported) {
                setHint(defaultHint, false);
            }
        }

        function startCameraFlow() {
            if (window.NgumpulPermission && typeof window.NgumpulPermission.request === 'function') {
                window.NgumpulPermission.request('camera', { onAllow: startCamera });
            } else {
                startCamera();
            }
        }

        startBtn.addEventListener('click', startCameraFlow);

        if (stopBtn) {
            stopBtn.addEventListener('click', stopCamera);
        }

        if (codeForm && tokenInput) {
            codeForm.addEventListener('submit', function (event) {
                event.preventDefault();

                var token = tokenInput.value.trim();

                if (token === '') {
                    renderResult(
                        'error',
                        'Kode Pass Kosong',
                        'Tempel Kode Pass 64 karakter dari halaman Event Pass peserta, lalu tekan Validasi.',
                        '',
                        false
                    );
                    tokenInput.focus();

                    return;
                }

                submitToken(token, false).then(function (ok) {
                    if (ok) {
                        tokenInput.value = '';
                    }
                });
            });
        }

        window.addEventListener('pagehide', stopCamera);
    }

    /* ---------------------------------------------------------------------
     * Unduh tiket QR peserta (PNG)
     * ------------------------------------------------------------------- */

    function ticketToast(type, message) {
        if (window.Ngumpul && typeof window.Ngumpul.toast === 'function') {
            window.Ngumpul.toast({ type: type, message: message });
        }
    }

    function setTicketBusy(button, busy) {
        if (!button) {
            return;
        }

        button.classList.toggle('is-loading', busy);
        button.disabled = Boolean(busy);

        if (busy) {
            button.setAttribute('aria-busy', 'true');
        } else {
            button.removeAttribute('aria-busy');
        }
    }

    function roundRectPath(ctx, x, y, width, height, radius) {
        var r = Math.min(radius, width / 2, height / 2);

        ctx.beginPath();
        ctx.moveTo(x + r, y);
        ctx.arcTo(x + width, y, x + width, y + height, r);
        ctx.arcTo(x + width, y + height, x, y + height, r);
        ctx.arcTo(x, y + height, x, y, r);
        ctx.arcTo(x, y, x + width, y, r);
        ctx.closePath();
    }

    function wrapCanvasText(ctx, text, maxWidth, maxLines) {
        var words = String(text || '').trim().split(/\s+/).filter(Boolean);

        if (!words.length) {
            return ['-'];
        }

        var lines = [];
        var current = '';

        words.forEach(function (word) {
            var candidate = current ? current + ' ' + word : word;

            if (ctx.measureText(candidate).width <= maxWidth || !current) {
                current = candidate;

                return;
            }

            lines.push(current);
            current = word;
        });

        if (current) {
            lines.push(current);
        }

        if (lines.length > maxLines) {
            lines = lines.slice(0, maxLines);

            var last = lines[maxLines - 1];
            var ellipsis = '...';

            while (last.length > 1 && ctx.measureText(last + ellipsis).width > maxWidth) {
                last = last.slice(0, -1);
            }

            lines[maxLines - 1] = last.replace(/\s+$/, '') + ellipsis;
        }

        return lines;
    }

    function buildTicketCanvas(ticket) {
        return new Promise(function (resolve, reject) {
            if (typeof window.qrcode !== 'function') {
                reject(new Error('Pustaka QR Code belum termuat. Muat ulang halaman lalu coba lagi.'));

                return;
            }

            var token = String(ticket.token || '');

            if (!token) {
                reject(new Error('Token QR peserta tidak tersedia.'));

                return;
            }

            var qr = window.qrcode(0, 'M');
            qr.addData(token);
            qr.make();

            var count = qr.getModuleCount();
            var width = 1080;
            var height = 1680;
            var canvas = document.createElement('canvas');
            canvas.width = width;
            canvas.height = height;

            var ctx = canvas.getContext('2d');

            if (!ctx) {
                reject(new Error('Browser ini tidak mendukung pembuatan gambar tiket.'));

                return;
            }

            var fontStack = '"Plus Jakarta Sans", "Segoe UI", Arial, sans-serif';
            var monoStack = 'ui-monospace, SFMono-Regular, Menlo, Consolas, monospace';
            var ORANGE = '#FF6B00';
            var INK = '#171717';
            var SUB = '#4B5563';
            var LINE = '#E3E7EA';
            var WHITE = '#FFFFFF';

            ctx.textBaseline = 'alphabetic';
            ctx.fillStyle = '#FAFAF8';
            ctx.fillRect(0, 0, width, height);

            // Kepala tiket: warna solid oranye NGUMPULCILEGON.
            ctx.fillStyle = ORANGE;
            ctx.fillRect(0, 0, width, 300);
            ctx.fillStyle = 'rgba(255, 255, 255, 0.12)';
            ctx.beginPath();
            ctx.arc(width - 70, 50, 150, 0, Math.PI * 2);
            ctx.fill();
            ctx.beginPath();
            ctx.arc(width - 250, 260, 110, 0, Math.PI * 2);
            ctx.fill();

            ctx.fillStyle = WHITE;
            ctx.font = '800 52px ' + fontStack;
            ctx.fillText('NGUMPULCILEGON', 70, 122, 640);
            ctx.font = '600 24px ' + fontStack;
            ctx.fillText('KOTA CILEGON, BANTEN', 72, 166);

            roundRectPath(ctx, width - 320, 74, 250, 60, 30);
            ctx.fillStyle = WHITE;
            ctx.fill();
            ctx.fillStyle = ORANGE;
            ctx.font = '800 24px ' + fontStack;
            ctx.textAlign = 'center';
            ctx.fillText('EVENT PASS', width - 195, 113);
            ctx.textAlign = 'left';

            // Kartu tiket.
            roundRectPath(ctx, 50, 250, width - 100, height - 330, 38);
            ctx.fillStyle = WHITE;
            ctx.fill();
            ctx.lineWidth = 2;
            ctx.strokeStyle = LINE;
            ctx.stroke();

            var x = 110;
            var contentW = width - 220;
            var y = 330;

            var drawLabel = function (text, baseline) {
                ctx.fillStyle = ORANGE;
                ctx.font = '800 21px ' + fontStack;
                ctx.fillText(text, x, baseline, contentW);
            };

            drawLabel('EVENT', y);
            y += 18;
            ctx.fillStyle = INK;
            ctx.font = '800 46px ' + fontStack;
            wrapCanvasText(ctx, ticket.event_title, contentW, 2).forEach(function (line) {
                y += 54;
                ctx.fillText(line, x, y, contentW);
            });

            y += 52;
            drawLabel('NAMA PESERTA', y);
            y += 20;
            ctx.fillStyle = INK;
            ctx.font = '800 40px ' + fontStack;
            wrapCanvasText(ctx, ticket.participant_name, contentW, 2).forEach(function (line) {
                y += 48;
                ctx.fillText(line, x, y, contentW);
            });

            // Kotak QR.
            y += 22;
            var boxSize = 420;
            var boxX = (width - boxSize) / 2;
            var boxTop = y;

            roundRectPath(ctx, boxX, boxTop, boxSize, boxSize, 32);
            ctx.fillStyle = WHITE;
            ctx.fill();
            ctx.lineWidth = 3;
            ctx.strokeStyle = LINE;
            ctx.stroke();

            ctx.save();
            ctx.strokeStyle = ORANGE;
            ctx.lineWidth = 8;
            ctx.lineCap = 'round';
            var corner = 34;
            var inset = 10;

            ctx.beginPath();
            ctx.moveTo(boxX + inset, boxTop + inset + corner);
            ctx.lineTo(boxX + inset, boxTop + inset);
            ctx.lineTo(boxX + inset + corner, boxTop + inset);
            ctx.moveTo(boxX + boxSize - inset - corner, boxTop + inset);
            ctx.lineTo(boxX + boxSize - inset, boxTop + inset);
            ctx.lineTo(boxX + boxSize - inset, boxTop + inset + corner);
            ctx.moveTo(boxX + boxSize - inset, boxTop + boxSize - inset - corner);
            ctx.lineTo(boxX + boxSize - inset, boxTop + boxSize - inset);
            ctx.lineTo(boxX + boxSize - inset - corner, boxTop + boxSize - inset);
            ctx.moveTo(boxX + inset + corner, boxTop + boxSize - inset);
            ctx.lineTo(boxX + inset, boxTop + boxSize - inset);
            ctx.lineTo(boxX + inset, boxTop + boxSize - inset - corner);
            ctx.stroke();
            ctx.restore();

            var quiet = 4;
            var cell = Math.floor((boxSize - 48) / (count + quiet * 2));
            cell = Math.max(1, cell);
            var qrSize = cell * (count + quiet * 2);
            var qrStartX = boxX + Math.round((boxSize - qrSize) / 2);
            var qrStartY = boxTop + Math.round((boxSize - qrSize) / 2);

            ctx.fillStyle = WHITE;
            ctx.fillRect(qrStartX, qrStartY, qrSize, qrSize);
            ctx.fillStyle = INK;

            for (var row = 0; row < count; row += 1) {
                for (var col = 0; col < count; col += 1) {
                    if (qr.isDark(row, col)) {
                        ctx.fillRect(
                            qrStartX + (col + quiet) * cell,
                            qrStartY + (row + quiet) * cell,
                            cell,
                            cell
                        );
                    }
                }
            }

            y = boxTop + boxSize + 46;
            ctx.textAlign = 'center';
            ctx.fillStyle = SUB;
            ctx.font = '700 24px ' + monoStack;
            ctx.fillText(
                'ID TIKET  ' + String(ticket.ticket_code || ('REG-' + ticket.registration_id)),
                width / 2,
                y,
                contentW
            );
            ctx.textAlign = 'left';

            // Garis putus-putus pemisah.
            y += 38;
            ctx.save();
            ctx.strokeStyle = '#D1D5DB';
            ctx.lineWidth = 3;
            ctx.setLineDash([12, 12]);
            ctx.beginPath();
            ctx.moveTo(x, y);
            ctx.lineTo(width - x, y);
            ctx.stroke();
            ctx.restore();

            // Tanggal dan waktu.
            y += 46;
            drawLabel('TANGGAL & WAKTU', y);
            y += 20;
            ctx.fillStyle = INK;
            ctx.font = '700 28px ' + fontStack;
            y += 36;
            ctx.fillText(String(ticket.event_start_label || '-'), x, y, contentW);

            if (
                ticket.event_end_label
                && ticket.event_end_label !== '-'
                && ticket.event_end_label !== ticket.event_start_label
            ) {
                y += 34;
                ctx.fillStyle = SUB;
                ctx.font = '500 24px ' + fontStack;
                ctx.fillText('Hingga ' + String(ticket.event_end_label), x, y, contentW);
            }

            // Lokasi.
            y += 48;
            drawLabel('LOKASI', y);
            y += 20;
            ctx.fillStyle = INK;
            ctx.font = '700 28px ' + fontStack;
            wrapCanvasText(ctx, ticket.location_name, contentW, 2).forEach(function (line) {
                y += 36;
                ctx.fillText(line, x, y, contentW);
            });

            if (ticket.location_detail) {
                ctx.fillStyle = SUB;
                ctx.font = '500 23px ' + fontStack;
                wrapCanvasText(ctx, ticket.location_detail, contentW, 2).forEach(function (line) {
                    y += 31;
                    ctx.fillText(line, x, y, contentW);
                });
            }

            // Catatan kaki.
            var footerY = height - 156;
            ctx.textAlign = 'center';
            ctx.fillStyle = SUB;
            ctx.font = '600 22px ' + fontStack;
            ctx.fillText(
                'Tunjukkan QR Code ini kepada penyelenggara saat check-in.',
                width / 2,
                footerY,
                contentW
            );
            ctx.fillStyle = ORANGE;
            ctx.font = '800 22px ' + fontStack;
            ctx.fillText(
                'QR hanya berlaku sekali pakai dan divalidasi di server.',
                width / 2,
                footerY + 34,
                contentW
            );
            ctx.textAlign = 'left';

            resolve(canvas);
        });
    }

    function triggerBrowserDownload(url, filename, shouldRevoke) {
        var link = document.createElement('a');
        link.href = url;
        link.download = filename;
        link.style.display = 'none';
        document.body.appendChild(link);
        link.click();

        window.setTimeout(function () {
            if (link.parentNode) {
                link.parentNode.removeChild(link);
            }

            if (shouldRevoke) {
                URL.revokeObjectURL(url);
            }
        }, 1000);
    }

    function downloadTicketCanvas(canvas, filename) {
        return new Promise(function (resolve, reject) {
            if (typeof canvas.toBlob !== 'function') {
                try {
                    triggerBrowserDownload(canvas.toDataURL('image/png'), filename, false);
                    resolve();
                } catch (error) {
                    reject(new Error('Gambar tiket gagal dibuat.'));
                }

                return;
            }

            canvas.toBlob(function (blob) {
                if (!blob) {
                    reject(new Error('Gambar tiket gagal dibuat.'));

                    return;
                }

                triggerBrowserDownload(URL.createObjectURL(blob), filename, true);
                resolve();
            }, 'image/png');
        });
    }

    function initTicketDownloads() {
        var buttons = document.querySelectorAll('[data-ticket-download]');

        if (!buttons.length) {
            return;
        }

        buttons.forEach(function (button) {
            button.addEventListener('click', function () {
                if (button.classList.contains('is-loading')) {
                    return;
                }

                var url = button.getAttribute('data-ticket-url') || '';

                if (!url) {
                    return;
                }

                setTicketBusy(button, true);

                var fontsReady = document.fonts && document.fonts.ready
                    ? document.fonts.ready.catch(function () {})
                    : Promise.resolve();

                fetch(url, {
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json' },
                    cache: 'no-store'
                })
                    .then(function (response) {
                        return response.json()
                            .catch(function () { return {}; })
                            .then(function (data) {
                                if (!response.ok || !data || !data.ok || !data.ticket) {
                                    throw new Error((data && data.message) || 'Tiket tidak dapat diunduh.');
                                }

                                return fontsReady
                                    .then(function () {
                                        return buildTicketCanvas(data.ticket);
                                    })
                                    .then(function (canvas) {
                                        return downloadTicketCanvas(
                                            canvas,
                                            data.ticket.filename || 'tiket-qr.png'
                                        );
                                    });
                            });
                    })
                    .then(function () {
                        ticketToast('success', 'Tiket QR berhasil diunduh.');
                    })
                    .catch(function (error) {
                        ticketToast(
                            'error',
                            error && error.message
                                ? error.message
                                : 'Tiket QR gagal diunduh. Coba lagi.'
                        );
                    })
                    .then(function () {
                        setTicketBusy(button, false);
                    });
            });
        });
    }

    function initCheckinPage() {
        initCheckinScanner();
        initTicketDownloads();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initCheckinPage);
    } else {
        initCheckinPage();
    }
})();
