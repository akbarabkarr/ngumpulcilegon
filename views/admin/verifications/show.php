<?php
/**
 * Detail dan peninjauan pengajuan verifikasi penyelenggara.
 *
 * Variabel: $verification, $reputation, $reputationLabel, $history, $logs,
 *           $submissionMeta, $verificationMeta.
 */
$verification = is_array($verification ?? null) ? $verification : [];
$reputation = is_array($reputation ?? null) ? $reputation : [];
$reputationLabel = (string) ($reputationLabel ?? 'new');
$history = is_array($history ?? null) ? $history : [];
$logs = is_array($logs ?? null) ? $logs : [];
$submissionMeta = is_array($submissionMeta ?? null) ? $submissionMeta : [];

$verificationId = (int) ($verification['id'] ?? 0);
$status = (string) ($verification['status'] ?? 'pending');
$statusMeta = $submissionMeta[$status] ?? ['label' => ucfirst($status), 'variant' => 'neutral', 'icon' => 'clock'];
$profileStatus = (string) ($verification['profile_verification_status'] ?? 'unverified');
$isPending = $status === 'pending';
$evidencePath = trim((string) ($verification['evidence_path'] ?? ''));
$evidenceUrl = evidence_url($evidencePath);
$evidenceExt = strtolower(pathinfo($evidencePath, PATHINFO_EXTENSION));
$isPdf = $evidenceExt === 'pdf';
$snapshot = [];

if (!empty($verification['submitted_data'])) {
    $decoded = json_decode((string) $verification['submitted_data'], true);
    $snapshot = is_array($decoded) ? $decoded : [];
}
?>

<div class="admin-page-head">
    <div>
        <h1>Tinjau Verifikasi #<?= $verificationId ?></h1>
        <p>Periksa profil penyelenggara, bukti pendukung, dan reputasi sebelum menyetujui atau menolak pengajuan.</p>
    </div>
    <div class="admin-head-actions">
        <a class="btn btn-secondary btn-md" href="<?= e(url('/admin/verifikasi')) ?>">
            <i data-lucide="arrow-left" aria-hidden="true"></i>
            <span class="btn-label">Daftar Verifikasi</span>
        </a>
        <?php if (!empty($verification['organizer_profile_id'])): ?>
            <a class="btn btn-secondary btn-md" href="<?= e(url('/penyelenggara/' . (int) $verification['organizer_profile_id'])) ?>" target="_blank" rel="noopener">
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
                    <h2>Profil Penyelenggara</h2>
                    <p>Data organisasi yang diajukan untuk diverifikasi.</p>
                </div>
                <span class="admin-badge is-<?= e((string) $statusMeta['variant']) ?>">
                    <i data-lucide="<?= e((string) $statusMeta['icon']) ?>" aria-hidden="true"></i>
                    <?= e((string) $statusMeta['label']) ?>
                </span>
            </div>
            <div class="admin-panel-body">
                <dl class="admin-dl">
                    <div>
                        <dt>Nama Organisasi</dt>
                        <dd><?= e((string) ($verification['organization_name'] ?? '-')) ?></dd>
                    </div>
                    <div>
                        <dt>Jenis Organisasi</dt>
                        <dd><?= e((string) ($verification['organization_type'] ?? '-')) ?></dd>
                    </div>
                    <div>
                        <dt>Pemilik Akun</dt>
                        <dd>
                            <?= e((string) ($verification['owner_name'] ?? '-')) ?>
                            <small><?= e((string) ($verification['owner_email'] ?? '-')) ?> - Pengguna #<?= (int) ($verification['user_id'] ?? 0) ?></small>
                        </dd>
                    </div>
                    <div>
                        <dt>Kecamatan</dt>
                        <dd><?= e((string) ($verification['district_name'] ?? '-') ?: '-') ?></dd>
                    </div>
                    <div>
                        <dt>Kontak Resmi</dt>
                        <dd><?= e((string) ($verification['organization_contact'] ?? '-') ?: '-') ?></dd>
                    </div>
                    <div>
                        <dt>Status Profil Saat Ini</dt>
                        <dd><?= e($profileStatus) ?></dd>
                    </div>
                </dl>

                <?php if (trim((string) ($verification['organization_description'] ?? '')) !== ''): ?>
                    <div class="admin-moderation-section">
                        <h3>Deskripsi Organisasi</h3>
                        <p><?= nl2br(e((string) $verification['organization_description'])) ?></p>
                    </div>
                <?php endif; ?>

                <div class="admin-moderation-section">
                    <h3>Bukti Pendukung</h3>
                    <?php if ($evidenceUrl === ''): ?>
                        <p class="admin-field-hint" style="margin:0">Tidak ada bukti pendukung yang dilampirkan.</p>
                    <?php elseif ($isPdf): ?>
                        <p style="margin:0 0 0.6rem">Berkas PDF bukti pendukung.</p>
                        <a class="btn btn-secondary btn-md" href="<?= e($evidenceUrl) ?>" target="_blank" rel="noopener">
                            <i data-lucide="file-text" aria-hidden="true"></i>
                            <span class="btn-label">Buka Bukti PDF</span>
                        </a>
                    <?php else: ?>
                        <a href="<?= e($evidenceUrl) ?>" target="_blank" rel="noopener">
                            <img class="admin-moderation-poster" src="<?= e($evidenceUrl) ?>" alt="Bukti pendukung verifikasi <?= e((string) ($verification['organization_name'] ?? '')) ?>" style="max-height:420px;object-fit:contain;width:auto;max-width:100%">
                        </a>
                        <p class="admin-field-hint" style="margin-top:0.5rem">Klik gambar untuk membuka ukuran penuh.</p>
                    <?php endif; ?>
                </div>

                <?php if ($snapshot !== []): ?>
                    <details class="admin-disclosure">
                        <summary>Data yang dikirim saat pengajuan</summary>
                        <div class="admin-disclosure-body">
                            <dl class="admin-dl">
                                <div>
                                    <dt>Nama Organisasi</dt>
                                    <dd><?= e((string) ($snapshot['organization_name'] ?? '-')) ?></dd>
                                </div>
                                <div>
                                    <dt>Jenis Organisasi</dt>
                                    <dd><?= e((string) ($snapshot['organization_type'] ?? '-')) ?></dd>
                                </div>
                                <div>
                                    <dt>Kontak</dt>
                                    <dd><?= e((string) ($snapshot['contact'] ?? '-') ?: '-') ?></dd>
                                </div>
                                <div>
                                    <dt>Kecamatan</dt>
                                    <dd><?= e((string) ($snapshot['district_name'] ?? '-') ?: '-') ?></dd>
                                </div>
                            </dl>
                        </div>
                    </details>
                <?php endif; ?>
            </div>
        </section>

        <section class="admin-panel">
            <div class="admin-panel-head">
                <div>
                    <h2>Reputasi Faktual Penyelenggara</h2>
                    <p>Data faktual tanpa skor otomatis. Pelanggaran hanya dihitung setelah dikonfirmasi admin.</p>
                </div>
                <span class="admin-badge is-<?= $reputationLabel === 'good' ? 'success' : 'neutral' ?>">
                    Reputasi <?= $reputationLabel === 'good' ? 'Baik' : 'Baru' ?>
                </span>
            </div>
            <div class="admin-panel-body">
                <dl class="admin-dl">
                    <div>
                        <dt>Event Terselenggara</dt>
                        <dd><?= (int) ($reputation['events_organized'] ?? 0) ?></dd>
                    </div>
                    <div>
                        <dt>Total Peserta</dt>
                        <dd><?= (int) ($reputation['total_participants'] ?? 0) ?></dd>
                    </div>
                    <div>
                        <dt>Total Check-in</dt>
                        <dd><?= (int) ($reputation['total_checkins'] ?? 0) ?></dd>
                    </div>
                    <div>
                        <dt>Event Dibatalkan</dt>
                        <dd><?= (int) ($reputation['cancellations'] ?? 0) ?></dd>
                    </div>
                    <div>
                        <dt>Pelanggaran Terkonfirmasi</dt>
                        <dd><?= (int) ($reputation['confirmed_violations'] ?? 0) ?></dd>
                    </div>
                </dl>
            </div>
        </section>
    </div>

    <aside>
        <section class="admin-action-card">
            <h3>Keputusan Verifikasi</h3>

            <?php if ($isPending): ?>
                <div class="admin-action-stack">
                    <form method="POST" action="<?= e(url('/admin/verifikasi/' . $verificationId . '/setujui')) ?>" data-confirm="Setujui verifikasi penyelenggara ini? Badge terverifikasi akan tampil di profil dan event penyelenggara.">
                        <?= csrf_field() ?>
                        <input type="hidden" name="return_to" value="/admin/verifikasi/<?= $verificationId ?>">
                        <div class="admin-field">
                            <label for="approve-note">Catatan persetujuan (opsional)</label>
                            <textarea class="admin-input" id="approve-note" name="review_note" maxlength="1000" placeholder="Contoh: Bukti organisasi sesuai dan dapat diverifikasi."></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-md btn-block">
                            <i data-lucide="shield-check" aria-hidden="true"></i>
                            <span class="btn-label">Setujui Verifikasi</span>
                        </button>
                    </form>

                    <form method="POST" action="<?= e(url('/admin/verifikasi/' . $verificationId . '/tolak')) ?>" data-confirm="Tolak pengajuan verifikasi ini? Pengguna akan menerima alasan penolakan.">
                        <?= csrf_field() ?>
                        <input type="hidden" name="return_to" value="/admin/verifikasi/<?= $verificationId ?>">
                        <div class="admin-field">
                            <label for="reject-note">Alasan penolakan</label>
                            <textarea class="admin-input" id="reject-note" name="review_note" minlength="5" maxlength="1000" required placeholder="Tuliskan alasan penolakan (5-1000 karakter)"></textarea>
                            <span class="admin-field-hint">Pengguna dapat memeriksa alasan ini lalu mengajukan ulang dengan bukti yang lebih jelas.</span>
                        </div>
                        <button type="submit" class="btn btn-danger btn-md btn-block">
                            <i data-lucide="shield-x" aria-hidden="true"></i>
                            <span class="btn-label">Tolak Pengajuan</span>
                        </button>
                    </form>
                </div>
            <?php elseif ($status === 'approved'): ?>
                <div class="admin-alert is-success">
                    <i data-lucide="shield-check" aria-hidden="true"></i>
                    <div>
                        <strong>Verifikasi disetujui.</strong><br>
                        Oleh <?= e((string) ($verification['reviewer_name'] ?? 'Admin')) ?> pada <?= e(tanggal_indonesia((string) ($verification['reviewed_at'] ?? ''), true)) ?>.
                    </div>
                </div>
                <?php if (trim((string) ($verification['review_note'] ?? '')) !== ''): ?>
                    <p class="admin-field-hint" style="margin:0.6rem 0 0">Catatan admin: <?= e((string) $verification['review_note']) ?></p>
                <?php endif; ?>
            <?php else: ?>
                <div class="admin-alert is-danger">
                    <i data-lucide="shield-x" aria-hidden="true"></i>
                    <div>
                        <strong>Pengajuan ditolak.</strong><br>
                        Oleh <?= e((string) ($verification['reviewer_name'] ?? 'Admin')) ?> pada <?= e(tanggal_indonesia((string) ($verification['reviewed_at'] ?? ''), true)) ?>.
                    </div>
                </div>
                <?php if (trim((string) ($verification['review_note'] ?? '')) !== ''): ?>
                    <p class="admin-field-hint" style="margin:0.6rem 0 0">Alasan: <?= e((string) $verification['review_note']) ?></p>
                <?php endif; ?>
            <?php endif; ?>
        </section>

        <section class="admin-action-card">
            <h3>Riwayat Pengajuan</h3>
            <?php if ($history === []): ?>
                <p class="admin-field-hint" style="margin:0">Belum ada riwayat pengajuan.</p>
            <?php else: ?>
                <div class="admin-log-list">
                    <?php foreach ($history as $item): ?>
                        <?php
                        $itemStatus = (string) ($item['status'] ?? 'pending');
                        $itemMeta = $submissionMeta[$itemStatus] ?? ['label' => ucfirst($itemStatus), 'variant' => 'neutral', 'icon' => 'clock'];
                        ?>
                        <div class="admin-log-item" style="padding:0.6rem 0">
                            <span class="admin-log-icon" aria-hidden="true"><i data-lucide="<?= e((string) $itemMeta['icon']) ?>"></i></span>
                            <div class="admin-log-body">
                                <p class="admin-log-text">
                                    <strong>Pengajuan #<?= (int) $item['id'] ?></strong>
                                    <span class="admin-badge is-<?= e((string) $itemMeta['variant']) ?>"><?= e((string) $itemMeta['label']) ?></span>
                                </p>
                                <p class="admin-log-meta">
                                    <span>Dikirim <?= e(tanggal_indonesia((string) ($item['submitted_at'] ?? ''), true)) ?></span>
                                    <?php if (!empty($item['reviewed_at'])): ?>
                                        <span>Ditinjau <?= e(tanggal_indonesia((string) $item['reviewed_at'], true)) ?></span>
                                    <?php endif; ?>
                                </p>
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

        <section class="admin-action-card">
            <h3>Informasi Pengajuan</h3>
            <dl class="admin-dl" style="grid-template-columns:minmax(0,1fr)">
                <div>
                    <dt>ID Pengajuan</dt>
                    <dd>#<?= $verificationId ?></dd>
                </div>
                <div>
                    <dt>Dikirim</dt>
                    <dd><?= e(tanggal_indonesia((string) ($verification['submitted_at'] ?? ''), true)) ?></dd>
                </div>
                <?php if (!empty($verification['reviewed_at'])): ?>
                    <div>
                        <dt>Ditinjau</dt>
                        <dd><?= e(tanggal_indonesia((string) $verification['reviewed_at'], true)) ?></dd>
                    </div>
                <?php endif; ?>
            </dl>
        </section>
    </aside>
</div>
