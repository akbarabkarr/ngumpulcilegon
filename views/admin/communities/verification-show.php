<?php
/**
 * Detail dan peninjauan pengajuan verifikasi komunitas.
 *
 * Variabel: $verification, $history, $logs, $submissionMeta, $verificationMeta.
 */
$verification = is_array($verification ?? null) ? $verification : [];
$history = is_array($history ?? null) ? $history : [];
$logs = is_array($logs ?? null) ? $logs : [];
$submissionMeta = is_array($submissionMeta ?? null) ? $submissionMeta : [];
$verificationMeta = is_array($verificationMeta ?? null) ? $verificationMeta : [];

$verificationId = (int) ($verification['id'] ?? 0);
$communityId = (int) ($verification['community_id'] ?? 0);
$communitySlug = (string) ($verification['community_slug'] ?? '');
$status = (string) ($verification['status'] ?? 'pending');
$statusMeta = $submissionMeta[$status] ?? ['label' => ucfirst($status), 'variant' => 'neutral', 'icon' => 'clock'];
$communityVerificationStatus = (string) ($verification['community_verification_status'] ?? 'unverified');
$communityVerificationMeta = $verificationMeta[$communityVerificationStatus] ?? ['label' => 'Belum Terverifikasi', 'variant' => 'neutral', 'icon' => 'shield'];
$isPending = $status === 'pending';

$evidencePath = trim((string) ($verification['evidence_path'] ?? ''));
$evidenceUrl = evidence_url($evidencePath);
$evidenceExt = strtolower(pathinfo($evidencePath, PATHINFO_EXTENSION));
$isEvidencePdf = $evidenceExt === 'pdf';

$documentPath = trim((string) ($verification['document_path'] ?? ''));
$documentUrl = $documentPath !== '' ? evidence_url($documentPath) : '';
$documentExt = strtolower(pathinfo($documentPath, PATHINFO_EXTENSION));
$isDocumentPdf = $documentExt === 'pdf';

$snapshot = [];

if (!empty($verification['submitted_data'])) {
    $decoded = json_decode((string) $verification['submitted_data'], true);
    $snapshot = is_array($decoded) ? $decoded : [];
}

$returnTo = '/admin/komunitas/verifikasi/' . $verificationId;
?>

<div class="admin-page-head">
    <div>
        <h1>Tinjau Verifikasi Komunitas #<?= $verificationId ?></h1>
        <p>Periksa identitas pengaju, data pengelola, uraian kegiatan, dan bukti pendukung sebelum menyetujui atau menolak pengajuan.</p>
    </div>
    <div class="admin-head-actions">
        <a class="btn btn-secondary btn-md" href="<?= e(url('/admin/komunitas/verifikasi')) ?>">
            <i data-lucide="arrow-left" aria-hidden="true"></i>
            <span class="btn-label">Daftar Verifikasi</span>
        </a>
        <?php if ($communitySlug !== ''): ?>
            <a class="btn btn-secondary btn-md" href="<?= e(url('/komunitas/' . rawurlencode($communitySlug))) ?>" target="_blank" rel="noopener">
                <i data-lucide="external-link" aria-hidden="true"></i>
                <span class="btn-label">Halaman Komunitas</span>
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="admin-moderation-grid" style="margin-top:0.85rem">
    <div>
        <section class="admin-panel">
            <div class="admin-panel-head">
                <div>
                    <h2>Data Komunitas</h2>
                    <p>Identitas komunitas yang tercatat di direktori.</p>
                </div>
                <span class="admin-badge is-<?= e((string) $statusMeta['variant']) ?>">
                    <i data-lucide="<?= e((string) $statusMeta['icon']) ?>" aria-hidden="true"></i>
                    <?= e((string) $statusMeta['label']) ?>
                </span>
            </div>
            <div class="admin-panel-body">
                <dl class="admin-dl">
                    <div>
                        <dt>Nama Komunitas</dt>
                        <dd>
                            <?= e((string) ($verification['community_name'] ?? '-')) ?>
                            <small>Komunitas #<?= $communityId ?><?= $communitySlug !== '' ? ' - slug: ' . e($communitySlug) : '' ?></small>
                        </dd>
                    </div>
                    <div>
                        <dt>Kategori</dt>
                        <dd><?= e((string) ($verification['category_name'] ?? '-')) ?></dd>
                    </div>
                    <div>
                        <dt>Kecamatan</dt>
                        <dd><?= e((string) ($verification['district_name'] ?? '-')) ?>, Kota Cilegon</dd>
                    </div>
                    <div>
                        <dt>Status Verifikasi Komunitas Saat Ini</dt>
                        <dd><?= e((string) $communityVerificationMeta['label']) ?></dd>
                    </div>
                    <div>
                        <dt>Pengaju</dt>
                        <dd>
                            <?= e((string) ($verification['submitter_name'] ?? '-')) ?>
                            <small><?= e((string) ($verification['submitter_email'] ?? '-')) ?> - Pengguna #<?= (int) ($verification['submitted_by'] ?? 0) ?></small>
                        </dd>
                    </div>
                    <div>
                        <dt>Dikirim</dt>
                        <dd><?= e(tanggal_indonesia((string) ($verification['submitted_at'] ?? ''), true)) ?></dd>
                    </div>
                </dl>

                <?php if (trim((string) ($verification['community_short_description'] ?? '')) !== ''): ?>
                    <div class="admin-moderation-section">
                        <h3>Deskripsi Singkat</h3>
                        <p><?= e((string) $verification['community_short_description']) ?></p>
                    </div>
                <?php endif; ?>

                <?php if (trim((string) ($verification['community_description'] ?? '')) !== ''): ?>
                    <div class="admin-moderation-section">
                        <h3>Deskripsi Komunitas</h3>
                        <p><?= nl2br(e((string) $verification['community_description'])) ?></p>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <section class="admin-panel">
            <div class="admin-panel-head">
                <div>
                    <h2>Data Pengajuan Verifikasi</h2>
                    <p>Data yang dikirim pengelola saat mengajukan verifikasi.</p>
                </div>
            </div>
            <div class="admin-panel-body">
                <dl class="admin-dl">
                    <div>
                        <dt>Nama Penanggung Jawab</dt>
                        <dd><?= e((string) ($verification['applicant_name'] ?? '-')) ?></dd>
                    </div>
                    <div>
                        <dt>Nomor Identitas</dt>
                        <dd><?= e((string) ($verification['identity_number'] ?? '-')) ?></dd>
                    </div>
                    <div>
                        <dt>Kontak</dt>
                        <dd><?= e((string) ($verification['contact'] ?? '-')) ?></dd>
                    </div>
                </dl>

                <div class="admin-moderation-section">
                    <h3>Susunan Pengelola</h3>
                    <p><?= nl2br(e((string) ($verification['management_info'] ?? '-'))) ?></p>
                </div>

                <div class="admin-moderation-section">
                    <h3>Uraian Kegiatan &amp; Bukti</h3>
                    <p><?= nl2br(e((string) ($verification['activity_summary'] ?? '-'))) ?></p>
                </div>

                <div class="admin-moderation-section">
                    <h3>Bukti Pendukung Utama</h3>
                    <?php if ($evidenceUrl === ''): ?>
                        <p class="admin-field-hint" style="margin:0">Tidak ada bukti pendukung yang dilampirkan.</p>
                    <?php elseif ($isEvidencePdf): ?>
                        <p style="margin:0 0 0.6rem">Berkas PDF bukti pendukung utama.</p>
                        <a class="btn btn-secondary btn-md" href="<?= e($evidenceUrl) ?>" target="_blank" rel="noopener">
                            <i data-lucide="file-text" aria-hidden="true"></i>
                            <span class="btn-label">Buka Bukti PDF</span>
                        </a>
                    <?php else: ?>
                        <a href="<?= e($evidenceUrl) ?>" target="_blank" rel="noopener">
                            <img class="admin-moderation-poster" src="<?= e($evidenceUrl) ?>" alt="Bukti pendukung verifikasi <?= e((string) ($verification['community_name'] ?? '')) ?>" style="max-height:420px;object-fit:contain;width:auto;max-width:100%">
                        </a>
                        <p class="admin-field-hint" style="margin-top:0.5rem">Klik gambar untuk membuka ukuran penuh.</p>
                    <?php endif; ?>
                </div>

                <?php if ($documentPath !== ''): ?>
                    <div class="admin-moderation-section">
                        <h3>Dokumen Tambahan</h3>
                        <?php if ($documentUrl === ''): ?>
                            <p class="admin-field-hint" style="margin:0">Dokumen tidak dapat ditampilkan.</p>
                        <?php elseif ($isDocumentPdf): ?>
                            <a class="btn btn-secondary btn-md" href="<?= e($documentUrl) ?>" target="_blank" rel="noopener">
                                <i data-lucide="file-text" aria-hidden="true"></i>
                                <span class="btn-label">Buka Dokumen PDF</span>
                            </a>
                        <?php else: ?>
                            <a href="<?= e($documentUrl) ?>" target="_blank" rel="noopener">
                                <img class="admin-moderation-poster" src="<?= e($documentUrl) ?>" alt="Dokumen tambahan verifikasi <?= e((string) ($verification['community_name'] ?? '')) ?>" style="max-height:360px;object-fit:contain;width:auto;max-width:100%">
                            </a>
                            <p class="admin-field-hint" style="margin-top:0.5rem">Klik gambar untuk membuka ukuran penuh.</p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if ($snapshot !== []): ?>
                    <details class="admin-disclosure">
                        <summary>Data snapshot saat pengajuan</summary>
                        <div class="admin-disclosure-body">
                            <dl class="admin-dl">
                                <div>
                                    <dt>Nama Komunitas</dt>
                                    <dd><?= e((string) ($snapshot['community_name'] ?? '-')) ?></dd>
                                </div>
                                <div>
                                    <dt>Nama Pengaju</dt>
                                    <dd><?= e((string) ($snapshot['applicant_name'] ?? '-')) ?></dd>
                                </div>
                                <div>
                                    <dt>Kontak</dt>
                                    <dd><?= e((string) ($snapshot['contact'] ?? '-') ?: '-') ?></dd>
                                </div>
                                <div>
                                    <dt>Dikirim Oleh</dt>
                                    <dd>Pengguna #<?= (int) ($snapshot['submitted_by'] ?? 0) ?></dd>
                                </div>
                            </dl>
                        </div>
                    </details>
                <?php endif; ?>
            </div>
        </section>
    </div>

    <aside>
        <section class="admin-action-card">
            <h3>Keputusan Verifikasi</h3>

            <?php if ($isPending): ?>
                <div class="admin-action-stack">
                    <form method="POST" action="<?= e(url('/admin/komunitas/verifikasi/' . $verificationId . '/setujui')) ?>" data-confirm="Setujui verifikasi komunitas ini? Badge terverifikasi akan tampil di direktori komunitas.">
                        <?= csrf_field() ?>
                        <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
                        <div class="admin-field">
                            <label for="community-approve-note">Catatan persetujuan (opsional)</label>
                            <textarea class="admin-input" id="community-approve-note" name="review_note" maxlength="1000" placeholder="Contoh: Data pengelola dan bukti kegiatan sesuai."></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-md btn-block">
                            <i data-lucide="shield-check" aria-hidden="true"></i>
                            <span class="btn-label">Setujui Verifikasi</span>
                        </button>
                    </form>

                    <form method="POST" action="<?= e(url('/admin/komunitas/verifikasi/' . $verificationId . '/tolak')) ?>" data-confirm="Tolak pengajuan verifikasi komunitas ini? Pengelola akan menerima alasan penolakan.">
                        <?= csrf_field() ?>
                        <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
                        <div class="admin-field">
                            <label for="community-reject-note">Alasan penolakan</label>
                            <textarea class="admin-input" id="community-reject-note" name="review_note" minlength="5" maxlength="1000" required placeholder="Tuliskan alasan penolakan (5-1000 karakter)"></textarea>
                            <span class="admin-field-hint">Pengelola dapat membaca alasan ini dan mengajukan ulang dengan bukti yang lebih jelas.</span>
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
                        $itemId = (int) ($item['id'] ?? 0);
                        $itemStatus = (string) ($item['status'] ?? 'pending');
                        $itemMeta = $submissionMeta[$itemStatus] ?? ['label' => ucfirst($itemStatus), 'variant' => 'neutral', 'icon' => 'clock'];
                        ?>
                        <div class="admin-log-item" style="padding:0.6rem 0">
                            <span class="admin-log-icon" aria-hidden="true"><i data-lucide="<?= e((string) $itemMeta['icon']) ?>"></i></span>
                            <div class="admin-log-body">
                                <p class="admin-log-text">
                                    <?php if ($itemId === $verificationId): ?>
                                        <strong>Pengajuan #<?= $itemId ?></strong>
                                    <?php else: ?>
                                        <a href="<?= e(url('/admin/komunitas/verifikasi/' . $itemId)) ?>"><strong>Pengajuan #<?= $itemId ?></strong></a>
                                    <?php endif; ?>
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
                    <dt>ID Komunitas</dt>
                    <dd>#<?= $communityId ?></dd>
                </div>
                <div>
                    <dt>Dikirim</dt>
                    <dd><?= e(tanggal_indonesia((string) ($verification['submitted_at'] ?? ''), true)) ?></dd>
                </div>
                <?php if (!empty($verification['reviewed_at'])): ?>
                    <div>
                        <dt>Ditinjau</dt>
                        <dd><?= e(tanggal_indonesia((string) ($verification['reviewed_at'] ?? ''), true)) ?></dd>
                    </div>
                <?php endif; ?>
            </dl>
        </section>
    </aside>
</div>
