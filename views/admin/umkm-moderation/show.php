<?php
/**
 * Detail dan keputusan moderasi pengajuan UMKM.
 *
 * Variabel: $verification, $snapshot, $history, $logs, $isRevision,
 *           $canModerate, $statusMeta
 */
$verification = is_array($verification ?? null) ? $verification : [];
$snapshot = is_array($snapshot ?? null) ? $snapshot : [];
$history = is_array($history ?? null) ? $history : [];
$logs = is_array($logs ?? null) ? $logs : [];
$isRevision = !empty($isRevision ?? false);
$canModerate = !empty($canModerate ?? false);
$statusMeta = is_array($statusMeta ?? null) ? $statusMeta : [];

$verificationId = (int) ($verification['id'] ?? 0);
$umkmId = (int) ($verification['umkm_id'] ?? 0);
$status = (string) ($verification['status'] ?? 'pending');
$statusInfo = $statusMeta[$status] ?? ['label' => ucfirst($status), 'variant' => 'neutral', 'icon' => 'clock'];
$data = $snapshot !== [] ? $snapshot : [
    'name' => (string) ($verification['umkm_name'] ?? ''),
    'category_id' => $verification['umkm_category_id'] ?? null,
    'category_name' => (string) ($verification['category_name'] ?? ''),
    'description' => (string) ($verification['umkm_description'] ?? ''),
    'address' => (string) ($verification['umkm_address'] ?? ''),
    'district_id' => $verification['umkm_district_id'] ?? null,
    'district_name' => (string) ($verification['district_name'] ?? ''),
    'village_name' => (string) ($verification['village_name'] ?? ''),
    'latitude' => $verification['umkm_latitude'] ?? null,
    'longitude' => $verification['umkm_longitude'] ?? null,
    'logo' => $verification['umkm_logo'] ?? null,
    'gallery' => (new App\Services\UmkmRegistrationService())->decodeGallery($verification['umkm_gallery'] ?? null),
    'opening_hours' => (string) ($verification['umkm_opening_hours'] ?? ''),
    'contact' => (string) ($verification['umkm_contact'] ?? ''),
    'whatsapp' => (string) ($verification['umkm_whatsapp'] ?? ''),
    'owner_name' => (string) ($verification['umkm_owner_name'] ?? ''),
    'supporting_evidence' => (string) ($verification['umkm_supporting_evidence'] ?? ''),
];

$logoPath = trim((string) ($data['logo'] ?? ''));
$gallery = is_array($data['gallery'] ?? null) ? $data['gallery'] : [];
$gallery = array_values(array_filter($gallery, static fn (mixed $path): bool => is_string($path) && trim($path) !== ''));
$evidencePath = trim((string) ($data['supporting_evidence'] ?? ''));
$evidenceUrl = $evidencePath !== '' ? evidence_url($evidencePath) : '';
$latitude = (string) ($data['latitude'] ?? '');
$longitude = (string) ($data['longitude'] ?? '');
$hasCoord = $latitude !== '' && $longitude !== '';
$mapConfig = ['lat' => $hasCoord ? (float) $latitude : null, 'lng' => $hasCoord ? (float) $longitude : null, 'name' => (string) ($data['name'] ?? '')];
$returnTo = '/admin/umkm/pengajuan/' . $verificationId;
?>

<div class="admin-page-head">
    <div>
        <h1>Tinjau Pengajuan UMKM #<?= $verificationId ?></h1>
        <p><?= $isRevision ? 'Pengajuan perubahan data untuk UMKM yang sudah disetujui.' : 'Pengajuan pendaftaran UMKM baru.' ?> Periksa data, foto, lokasi, dan bukti sebelum mengambil keputusan.</p>
    </div>
    <div class="admin-head-actions">
        <a class="btn btn-secondary btn-md" href="<?= e(url('/admin/umkm/pengajuan')) ?>">
            <i data-lucide="arrow-left" aria-hidden="true"></i>
            <span class="btn-label">Daftar Pengajuan</span>
        </a>
        <?php if ((string) ($verification['umkm_verification_status'] ?? '') === 'approved' && (string) ($verification['umkm_slug'] ?? '') !== ''): ?>
            <a class="btn btn-secondary btn-md" href="<?= e(url('/umkm/' . rawurlencode((string) $verification['umkm_slug']))) ?>" target="_blank" rel="noopener">
                <i data-lucide="external-link" aria-hidden="true"></i>
                <span class="btn-label">Profil Publik</span>
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="admin-moderation-grid" style="margin-top:0.85rem">
    <div>
        <section class="admin-panel">
            <div class="admin-panel-head">
                <div>
                    <h2>Data Usaha yang Diajukan</h2>
                    <p>Data pada pengajuan ini yang akan diterapkan ke profil jika disetujui.</p>
                </div>
                <span class="admin-badge is-<?= e((string) ($statusInfo['variant'] ?? 'neutral')) ?>">
                    <i data-lucide="<?= e((string) ($statusInfo['icon'] ?? 'clock')) ?>" aria-hidden="true"></i>
                    <?= e((string) ($statusInfo['label'] ?? ucfirst($status))) ?>
                </span>
            </div>
            <div class="admin-panel-body">
                <dl class="admin-dl">
                    <div><dt>Nama Usaha</dt><dd><?= e((string) ($data['name'] ?? '-')) ?></dd></div>
                    <div><dt>Kategori</dt><dd><?= e((string) ($data['category_name'] ?? '-') ?: '-') ?></dd></div>
                    <div><dt>Pemilik / Penanggung Jawab</dt><dd><?= e((string) ($data['owner_name'] ?? '-') ?: '-') ?></dd></div>
                    <div><dt>Kecamatan</dt><dd><?= e((string) ($data['district_name'] ?? '-') ?: '-') ?><?= (string) ($data['village_name'] ?? '') !== '' ? ', Kel. ' . e((string) $data['village_name']) : '' ?></dd></div>
                    <div><dt>Alamat Lengkap</dt><dd><?= e((string) ($data['address'] ?? '-') ?: '-') ?></dd></div>
                    <div><dt>Jam Operasional</dt><dd><?= e((string) ($data['opening_hours'] ?? '-') ?: '-') ?></dd></div>
                    <div><dt>Nomor Kontak</dt><dd><?= e((string) ($data['contact'] ?? '-') ?: '-') ?></dd></div>
                    <div><dt>Nomor WhatsApp</dt><dd><?= e((string) ($data['whatsapp'] ?? '-') ?: '-') ?></dd></div>
                    <div><dt>Koordinat</dt><dd><?= $hasCoord ? e($latitude . ', ' . $longitude) : 'Tidak tersedia' ?></dd></div>
                </dl>

                <?php if (trim((string) ($data['description'] ?? '')) !== ''): ?>
                    <div class="admin-moderation-section">
                        <h3>Deskripsi Usaha</h3>
                        <p><?= nl2br(e((string) $data['description'])) ?></p>
                    </div>
                <?php endif; ?>

                <div class="admin-moderation-section">
                    <h3>Logo dan Foto Usaha</h3>
                    <div class="umkmreg-media-row">
                        <div class="umkmreg-media<?= $logoPath === '' ? ' is-placeholder' : '' ?>">
                            <?php if ($logoPath !== ''): ?>
                                <a href="<?= e(url(ltrim($logoPath, '/'))) ?>" target="_blank" rel="noopener">
                                    <img src="<?= e(url(ltrim($logoPath, '/'))) ?>" alt="Logo <?= e((string) ($data['name'] ?? 'UMKM')) ?>">
                                </a>
                            <?php else: ?>
                                <i data-lucide="store" aria-hidden="true"></i>
                            <?php endif; ?>
                        </div>
                        <?php if ($gallery === []): ?>
                            <p class="admin-field-hint" style="margin:0">Tidak ada foto usaha tambahan.</p>
                        <?php else: ?>
                            <?php foreach ($gallery as $imagePath): ?>
                                <div class="umkmreg-media">
                                    <a href="<?= e(url(ltrim((string) $imagePath, '/'))) ?>" target="_blank" rel="noopener">
                                        <img src="<?= e(url(ltrim((string) $imagePath, '/'))) ?>" alt="Foto usaha">
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="admin-moderation-section">
                    <h3>Bukti Pendukung Keberadaan Usaha</h3>
                    <?php if ($evidenceUrl === ''): ?>
                        <p class="admin-field-hint" style="margin:0">Tidak ada bukti pendukung yang dilampirkan.</p>
                    <?php else: ?>
                        <a class="btn btn-secondary btn-md" href="<?= e($evidenceUrl) ?>" target="_blank" rel="noopener">
                            <i data-lucide="file-text" aria-hidden="true"></i>
                            <span class="btn-label">Buka Bukti Pendukung</span>
                        </a>
                    <?php endif; ?>
                </div>

                <div class="admin-moderation-section">
                    <h3>Lokasi Usaha pada Peta</h3>
                    <?php if ($hasCoord): ?>
                        <div id="admin-umkm-map" style="height:320px;border-radius:14px;overflow:hidden;border:1px solid var(--color-line, #F1F2F3)"></div>
                    <?php else: ?>
                        <p class="admin-field-hint" style="margin:0">Koordinat lokasi tidak tersedia.</p>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    </div>

    <aside>
        <section class="admin-action-card">
            <h3>Informasi Pemilik</h3>
            <dl class="admin-dl" style="grid-template-columns:minmax(0,1fr)">
                <div>
                    <dt>Nama Akun</dt>
                    <dd><?= e((string) ($verification['owner_name_account'] ?? '-')) ?></dd>
                </div>
                <div>
                    <dt>Email</dt>
                    <dd><?= e((string) ($verification['owner_email'] ?? '-')) ?></dd>
                </div>
                <div>
                    <dt>ID Pengguna</dt>
                    <dd>#<?= (int) ($verification['umkm_user_id'] ?? 0) ?></dd>
                </div>
                <div>
                    <dt>Status Profil Saat Ini</dt>
                    <dd>
                        <?php
                        $profileStatus = (string) ($verification['umkm_verification_status'] ?? 'draft');
                        echo e((string) ($statusMeta[$profileStatus]['label'] ?? ucfirst($profileStatus)));
                        ?>
                    </dd>
                </div>
            </dl>
        </section>

        <section class="admin-action-card">
            <h3>Keputusan Moderasi</h3>

            <?php if ($canModerate): ?>
                <div class="admin-action-stack">
                    <?php if ($status === 'pending'): ?>
                        <form method="POST" action="<?= e(url('/admin/umkm/pengajuan/' . $verificationId . '/proses')) ?>"
                              data-confirm="Tandai pengajuan ini sedang diperiksa? Pengguna akan menerima notifikasi.">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-secondary btn-md btn-block">
                                <i data-lucide="search" aria-hidden="true"></i>
                                <span class="btn-label">Tandai Sedang Diperiksa</span>
                            </button>
                        </form>
                    <?php endif; ?>

                    <form method="POST" action="<?= e(url('/admin/umkm/pengajuan/' . $verificationId . '/setujui')) ?>"
                          data-confirm="Setujui pengajuan UMKM ini? <?= $isRevision ? 'Perubahan akan mengganti data publik.' : 'UMKM akan tampil di direktori publik.' ?>">
                        <?= csrf_field() ?>
                        <div class="admin-field">
                            <label for="approve-note">Catatan persetujuan (opsional)</label>
                            <textarea class="admin-input" id="approve-note" name="review_note" maxlength="1000" placeholder="Contoh: Data usaha sesuai dan dapat dipublikasikan."></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-md btn-block">
                            <i data-lucide="badge-check" aria-hidden="true"></i>
                            <span class="btn-label">Setujui Pengajuan</span>
                        </button>
                    </form>

                    <form method="POST" action="<?= e(url('/admin/umkm/pengajuan/' . $verificationId . '/revisi')) ?>"
                          data-confirm="Minta pengguna memperbaiki data pengajuan ini?">
                        <?= csrf_field() ?>
                        <div class="admin-field">
                            <label for="revision-note">Catatan perbaikan (wajib)</label>
                            <textarea class="admin-input" id="revision-note" name="review_note" minlength="5" maxlength="1000" required placeholder="Tuliskan data yang perlu diperbaiki (5-1000 karakter)"></textarea>
                            <span class="admin-field-hint">Pengguna dapat membaca catatan ini dan mengirim ulang pengajuan setelah diperbaiki.</span>
                        </div>
                        <button type="submit" class="btn btn-secondary btn-md btn-block">
                            <i data-lucide="triangle-alert" aria-hidden="true"></i>
                            <span class="btn-label">Minta Perbaikan</span>
                        </button>
                    </form>

                    <form method="POST" action="<?= e(url('/admin/umkm/pengajuan/' . $verificationId . '/tolak')) ?>"
                          data-confirm="Tolak pengajuan UMKM ini? Pengguna akan menerima alasan penolakan.">
                        <?= csrf_field() ?>
                        <div class="admin-field">
                            <label for="reject-note">Alasan penolakan (wajib)</label>
                            <textarea class="admin-input" id="reject-note" name="review_note" minlength="5" maxlength="1000" required placeholder="Tuliskan alasan penolakan (5-1000 karakter)"></textarea>
                        </div>
                        <button type="submit" class="btn btn-danger btn-md btn-block">
                            <i data-lucide="x-circle" aria-hidden="true"></i>
                            <span class="btn-label">Tolak Pengajuan</span>
                        </button>
                    </form>
                </div>
            <?php else: ?>
                <div class="admin-alert is-<?= $status === 'approved' ? 'success' : ($status === 'rejected' ? 'danger' : 'info') ?>">
                    <i data-lucide="<?= e((string) ($statusInfo['icon'] ?? 'info')) ?>" aria-hidden="true"></i>
                    <div>
                        <strong><?= e((string) ($statusInfo['label'] ?? ucfirst($status))) ?>.</strong><br>
                        <?php if (!empty($verification['reviewed_at'])): ?>
                            Oleh <?= e((string) ($verification['reviewer_name'] ?? 'Admin')) ?> pada <?= e(tanggal_indonesia((string) $verification['reviewed_at'], true)) ?>.
                        <?php else: ?>
                            Status pengajuan saat ini.
                        <?php endif; ?>
                    </div>
                </div>
                <?php if (trim((string) ($verification['review_note'] ?? '')) !== ''): ?>
                    <p class="admin-field-hint" style="margin:0.6rem 0 0">Catatan admin: <?= e((string) $verification['review_note']) ?></p>
                <?php endif; ?>
            <?php endif; ?>
        </section>

        <section class="admin-action-card">
            <h3>Riwayat Pengajuan UMKM</h3>
            <?php if ($history === []): ?>
                <p class="admin-field-hint" style="margin:0">Belum ada riwayat pengajuan.</p>
            <?php else: ?>
                <div class="admin-log-list">
                    <?php foreach ($history as $entry): ?>
                        <?php
                        $entryStatus = (string) ($entry['status'] ?? 'pending');
                        $entryMeta = $statusMeta[$entryStatus] ?? ['label' => ucfirst($entryStatus), 'variant' => 'neutral', 'icon' => 'clock'];
                        $entryNote = trim((string) ($entry['review_note'] ?? ''));
                        ?>
                        <div class="admin-log-item" style="padding:0.6rem 0">
                            <span class="admin-log-icon" aria-hidden="true"><i data-lucide="<?= e((string) ($entryMeta['icon'] ?? 'clock')) ?>"></i></span>
                            <div class="admin-log-body">
                                <p class="admin-log-text">
                                    <strong>Pengajuan #<?= (int) ($entry['id'] ?? 0) ?></strong>
                                    <span class="admin-badge is-<?= e((string) ($entryMeta['variant'] ?? 'neutral')) ?>"><?= e((string) ($entryMeta['label'] ?? ucfirst($entryStatus))) ?></span>
                                </p>
                                <p class="admin-log-meta">
                                    <span>Dikirim <?= e(tanggal_indonesia((string) ($entry['submitted_at'] ?? ''), true)) ?></span>
                                    <?php if (!empty($entry['reviewed_at'])): ?>
                                        <span>Ditinjau <?= e(tanggal_indonesia((string) $entry['reviewed_at'], true)) ?></span>
                                    <?php endif; ?>
                                </p>
                                <?php if ($entryNote !== ''): ?>
                                    <p class="admin-field-hint" style="margin:0.25rem 0 0">Catatan: <?= e($entryNote) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="admin-action-card">
            <h3>Riwayat Tindakan Admin</h3>
            <?php if ($logs === []): ?>
                <p class="admin-field-hint" style="margin:0">Belum ada tindakan admin untuk pengajuan ini.</p>
            <?php else: ?>
                <div class="admin-log-list">
                    <?php foreach ($logs as $log): ?>
                        <div class="admin-log-item" style="padding:0.6rem 0">
                            <div class="admin-log-body">
                                <p class="admin-log-text"><?= e((string) ($log['description'] ?? '')) ?></p>
                                <p class="admin-log-meta">
                                    <span><?= e((string) ($log['admin_name'] ?? 'Admin')) ?></span>
                                    <span><?= e(tanggal_indonesia((string) ($log['created_at'] ?? ''), true)) ?></span>
                                </p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </aside>
</div>

<?php if ($hasCoord): ?>
    <script type="application/json" id="admin-umkm-map-config"><?= json_encode($mapConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        var configNode = document.getElementById('admin-umkm-map-config');
        var mapNode = document.getElementById('admin-umkm-map');
        if (!configNode || !mapNode || !window.L) { return; }
        try {
            var config = JSON.parse(configNode.textContent || '{}');
            var map = window.L.map(mapNode).setView([config.lat, config.lng], 15);
            window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);
            window.L.marker([config.lat, config.lng]).addTo(map).bindPopup(config.name || 'Lokasi usaha');
        } catch (error) {}
    });
    </script>
<?php endif; ?>
