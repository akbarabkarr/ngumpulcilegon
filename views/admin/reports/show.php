<?php
/**
 * Investigasi dan tindakan admin atas laporan pengguna.
 *
 * Variabel: $report, $targetProfile, $reputation, $violations, $logs,
 *           $statusMeta, $categoryMeta, $violationTypes, $adminActions.
 */
use App\Services\OrganizerProfileService;

$report = is_array($report ?? null) ? $report : [];
$targetProfile = is_array($targetProfile ?? null) ? $targetProfile : null;
$reputation = is_array($reputation ?? null) ? $reputation : null;
$violations = is_array($violations ?? null) ? $violations : [];
$logs = is_array($logs ?? null) ? $logs : [];
$statusMeta = is_array($statusMeta ?? null) ? $statusMeta : [];
$categoryMeta = is_array($categoryMeta ?? null) ? $categoryMeta : [];
$violationTypes = is_array($violationTypes ?? null) ? $violationTypes : OrganizerProfileService::VIOLATION_TYPES;
$adminActions = is_array($adminActions ?? null) ? $adminActions : [];

$reportId = (int) ($report['id'] ?? 0);
$status = (string) ($report['status'] ?? 'pending');
$statusInfo = $statusMeta[$status] ?? ['label' => ucfirst($status), 'variant' => 'neutral', 'icon' => 'circle'];
$type = (string) ($report['report_type'] ?? '');
$typeInfo = $categoryMeta[$type] ?? ['label' => $type, 'variant' => 'neutral', 'icon' => 'flag'];
$isOpen = in_array($status, ['pending', 'reviewing'], true);
$evidencePath = trim((string) ($report['evidence_path'] ?? ''));
$evidenceUrl = evidence_url($evidencePath);
$evidenceExt = strtolower(pathinfo($evidencePath, PATHINFO_EXTENSION));
$isPdf = $evidenceExt === 'pdf';
$isEventReport = !empty($report['event_id']);
$canConfirmViolation = $targetProfile !== null;
?>

<div class="admin-page-head">
    <div>
        <h1>Investigasi Laporan #<?= $reportId ?></h1>
        <p>Periksa bukti dan konteks laporan. Pelanggaran hanya dicatat jika Anda mengonfirmasinya secara eksplisit.</p>
    </div>
    <div class="admin-head-actions">
        <a class="btn btn-secondary btn-md" href="<?= e(url('/admin/laporan')) ?>">
            <i data-lucide="arrow-left" aria-hidden="true"></i>
            <span class="btn-label">Daftar Laporan</span>
        </a>
        <?php if (!empty($report['event_slug'])): ?>
            <a class="btn btn-secondary btn-md" href="<?= e(url('/event/' . rawurlencode((string) $report['event_slug']))) ?>" target="_blank" rel="noopener">
                <i data-lucide="external-link" aria-hidden="true"></i>
                <span class="btn-label">Lihat Event</span>
            </a>
        <?php endif; ?>
        <?php if ($targetProfile !== null): ?>
            <a class="btn btn-secondary btn-md" href="<?= e(url('/penyelenggara/' . (int) $targetProfile['id'])) ?>" target="_blank" rel="noopener">
                <i data-lucide="external-link" aria-hidden="true"></i>
                <span class="btn-label">Profil Penyelenggara</span>
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="admin-moderation-grid" style="margin-top:0.85rem">
    <div>
        <section class="admin-panel">
            <div class="admin-panel-head">
                <div>
                    <h2>Isi Laporan</h2>
                    <p>Laporan dari pengguna, bukan bukti pelanggaran yang sudah terbukti.</p>
                </div>
                <span class="admin-badge is-<?= e((string) $statusInfo['variant']) ?>">
                    <i data-lucide="<?= e((string) $statusInfo['icon']) ?>" aria-hidden="true"></i>
                    <?= e((string) $statusInfo['label']) ?>
                </span>
            </div>
            <div class="admin-panel-body">
                <dl class="admin-dl">
                    <div>
                        <dt>Kategori Laporan</dt>
                        <dd>
                            <span class="admin-badge is-<?= e((string) $typeInfo['variant']) ?>">
                                <i data-lucide="<?= e((string) $typeInfo['icon']) ?>" aria-hidden="true"></i>
                                <?= e((string) $typeInfo['label']) ?>
                            </span>
                            <small><?= e($isEventReport ? 'Laporan event' : 'Laporan penyelenggara') ?></small>
                        </dd>
                    </div>
                    <div>
                        <dt>Pelapor</dt>
                        <dd>
                            <?= e((string) ($report['reporter_name'] ?? '-')) ?>
                            <small><?= e((string) ($report['reporter_email'] ?? '-')) ?> - Pengguna #<?= (int) ($report['reporter_id'] ?? 0) ?></small>
                        </dd>
                    </div>
                    <div>
                        <dt>Target Dilaporkan</dt>
                        <dd>
                            <?php if ($isEventReport): ?>
                                <?= e((string) ($report['event_title'] ?? 'Event tidak ditemukan')) ?>
                                <small>
                                    Event #<?= (int) ($report['event_id'] ?? 0) ?>
                                    <?php if (!empty($report['event_status'])): ?>
                                        - status event: <?= e((string) $report['event_status']) ?>
                                    <?php endif; ?>
                                </small>
                            <?php else: ?>
                                <?= e((string) ($report['reported_name'] ?? 'Pengguna tidak ditemukan')) ?>
                                <small>Penyelenggara - Pengguna #<?= (int) ($report['reported_user_id'] ?? 0) ?></small>
                            <?php endif; ?>
                        </dd>
                    </div>
                    <div>
                        <dt>Dibuat</dt>
                        <dd><?= e(tanggal_indonesia((string) ($report['created_at'] ?? ''), true)) ?></dd>
                    </div>
                    <?php if (!empty($report['resolved_at'])): ?>
                        <div>
                            <dt>Ditutup</dt>
                            <dd>
                                <?= e(tanggal_indonesia((string) $report['resolved_at'], true)) ?>
                                <?php if (!empty($report['reviewer_name'])): ?>
                                    <small>Oleh <?= e((string) $report['reviewer_name']) ?></small>
                                <?php endif; ?>
                            </dd>
                        </div>
                    <?php endif; ?>
                </dl>

                <div class="admin-moderation-section">
                    <h3>Deskripsi Laporan</h3>
                    <p><?= nl2br(e((string) ($report['description'] ?? '-'))) ?></p>
                </div>

                <div class="admin-moderation-section">
                    <h3>Bukti Pendukung</h3>
                    <?php if ($evidenceUrl === ''): ?>
                        <p class="admin-field-hint" style="margin:0">Pelapor tidak melampirkan bukti pendukung.</p>
                    <?php elseif ($isPdf): ?>
                        <p style="margin:0 0 0.6rem">Berkas PDF bukti laporan.</p>
                        <a class="btn btn-secondary btn-md" href="<?= e($evidenceUrl) ?>" target="_blank" rel="noopener">
                            <i data-lucide="file-text" aria-hidden="true"></i>
                            <span class="btn-label">Buka Bukti PDF</span>
                        </a>
                    <?php else: ?>
                        <a href="<?= e($evidenceUrl) ?>" target="_blank" rel="noopener">
                            <img class="admin-moderation-poster" src="<?= e($evidenceUrl) ?>" alt="Bukti laporan #<?= $reportId ?>" style="max-height:420px;object-fit:contain;width:auto;max-width:100%">
                        </a>
                        <p class="admin-field-hint" style="margin-top:0.5rem">Klik gambar untuk membuka ukuran penuh.</p>
                    <?php endif; ?>
                </div>

                <?php if (trim((string) ($report['admin_note'] ?? '')) !== ''): ?>
                    <div class="admin-moderation-section">
                        <h3>Catatan Admin Terakhir</h3>
                        <p><?= nl2br(e((string) $report['admin_note'])) ?></p>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <?php if ($targetProfile !== null): ?>
            <section class="admin-panel">
                <div class="admin-panel-head">
                    <div>
                        <h2>Profil Terlapor</h2>
                        <p>Data penyelenggara yang dapat dikaitkan dengan pelanggaran terkonfirmasi.</p>
                    </div>
                    <span class="admin-badge is-<?= e((string) ($targetProfile['verification_status'] ?? 'unverified') === 'approved' ? 'success' : 'neutral') ?>">
                        <?= e((string) ($targetProfile['verification_status'] ?? 'unverified') === 'approved' ? 'Terverifikasi' : 'Belum Terverifikasi') ?>
                    </span>
                </div>
                <div class="admin-panel-body">
                    <dl class="admin-dl">
                        <div>
                            <dt>Nama Organisasi</dt>
                            <dd><?= e((string) ($targetProfile['organization_name'] ?? '-')) ?></dd>
                        </div>
                        <div>
                            <dt>Jenis Organisasi</dt>
                            <dd><?= e((string) ($targetProfile['organization_type'] ?? '-')) ?></dd>
                        </div>
                        <?php if ($reputation !== null): ?>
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
                        <?php endif; ?>
                    </dl>

                    <?php if ($violations !== []): ?>
                        <div class="admin-moderation-section">
                            <h3>Riwayat Pelanggaran Terkonfirmasi</h3>
                            <div class="admin-log-list">
                                <?php foreach ($violations as $violation): ?>
                                    <div class="admin-log-item" style="padding:0.6rem 0">
                                        <span class="admin-log-icon" aria-hidden="true"><i data-lucide="shield-alert"></i></span>
                                        <div class="admin-log-body">
                                            <p class="admin-log-text">
                                                <strong><?= e((string) ($violationTypes[(string) ($violation['violation_type'] ?? '')] ?? ($violation['violation_type'] ?? 'Pelanggaran'))) ?></strong>
                                            </p>
                                            <p class="admin-log-meta">
                                                <span><?= e(tanggal_indonesia((string) ($violation['created_at'] ?? ''), true)) ?></span>
                                                <?php if (!empty($violation['action_taken'])): ?>
                                                    <span>Tindakan: <?= e((string) $violation['action_taken']) ?></span>
                                                <?php endif; ?>
                                            </p>
                                            <?php if (trim((string) ($violation['description'] ?? '')) !== ''): ?>
                                                <p class="admin-field-hint" style="margin-top:0.25rem"><?= e((string) $violation['description']) ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>
    </div>

    <aside>
        <section class="admin-action-card">
            <h3>Status &amp; Tindakan</h3>

            <?php if ($status === 'pending'): ?>
                <form method="POST" action="<?= e(url('/admin/laporan/' . $reportId . '/mulai')) ?>">
                    <?= csrf_field() ?>
                    <div class="admin-field">
                        <label for="start-note">Catatan awal investigasi (opsional)</label>
                        <textarea class="admin-input" id="start-note" name="admin_note" maxlength="2000" placeholder="Contoh: Akan dikonfirmasi ke penyelenggara dan peserta terkait."></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-md btn-block">
                        <i data-lucide="search-check" aria-hidden="true"></i>
                        <span class="btn-label">Mulai Investigasi</span>
                    </button>
                </form>
            <?php endif; ?>

            <?php if ($isOpen): ?>
                <div class="admin-action-stack" style="margin-top:0.9rem">
                    <form method="POST" action="<?= e(url('/admin/laporan/' . $reportId . '/tindakan')) ?>">
                        <?= csrf_field() ?>
                        <div class="admin-field">
                            <label for="action-note">Tambah catatan tindakan</label>
                            <textarea class="admin-input" id="action-note" name="admin_note" minlength="5" maxlength="2000" required placeholder="Tuliskan tindakan atau temuan investigasi (5-2000 karakter)"></textarea>
                            <span class="admin-field-hint">Laporan tetap terbuka. Catatan ini tercatat di log admin.</span>
                        </div>

                        <?php if ($canConfirmViolation): ?>
                            <details class="admin-disclosure">
                                <summary>Konfirmasi pelanggaran (opsional)</summary>
                                <div class="admin-disclosure-body">
                                    <label class="admin-inline-check" for="action-confirm-violation">
                                        <input type="checkbox" id="action-confirm-violation" name="confirm_violation" value="1">
                                        <span>Pelanggaran terkonfirmasi</span>
                                    </label>
                                    <div class="admin-field">
                                        <label for="action-violation-type">Jenis pelanggaran</label>
                                        <select class="admin-input" id="action-violation-type" name="violation_type">
                                            <option value="">Pilih jenis pelanggaran</option>
                                            <?php foreach ($violationTypes as $value => $label): ?>
                                                <option value="<?= e((string) $value) ?>"><?= e((string) $label) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="admin-field">
                                        <label for="action-violation-desc">Uraian pelanggaran</label>
                                        <textarea class="admin-input" id="action-violation-desc" name="violation_description" maxlength="1000" placeholder="Dasar fakta pelanggaran (minimal 5 karakter)"></textarea>
                                    </div>
                                    <div class="admin-field">
                                        <label for="action-taken">Tindakan admin</label>
                                        <select class="admin-input" id="action-taken" name="action_taken">
                                            <?php foreach ($adminActions as $value => $label): ?>
                                                <option value="<?= e((string) $value) ?>"><?= e((string) $label) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <span class="admin-field-hint">Pembatalan event memerlukan laporan terkait event. Penangguhan akun tidak berlaku untuk admin.</span>
                                    </div>
                                </div>
                            </details>
                        <?php endif; ?>

                        <button type="submit" class="btn btn-secondary btn-md btn-block" style="margin-top:0.7rem">
                            <i data-lucide="notebook-pen" aria-hidden="true"></i>
                            <span class="btn-label">Simpan Tindakan</span>
                        </button>
                    </form>

                    <form method="POST" action="<?= e(url('/admin/laporan/' . $reportId . '/selesaikan')) ?>" data-confirm="Selesaikan laporan ini? Status laporan akan menjadi selesai ditindaklanjuti.">
                        <?= csrf_field() ?>
                        <div class="admin-field">
                            <label for="resolve-note">Catatan penyelesaian</label>
                            <textarea class="admin-input" id="resolve-note" name="admin_note" minlength="5" maxlength="2000" required placeholder="Ringkasan hasil investigasi dan tindakan (5-2000 karakter)"></textarea>
                        </div>

                        <?php if ($canConfirmViolation): ?>
                            <details class="admin-disclosure">
                                <summary>Konfirmasi pelanggaran (opsional)</summary>
                                <div class="admin-disclosure-body">
                                    <label class="admin-inline-check" for="resolve-confirm-violation">
                                        <input type="checkbox" id="resolve-confirm-violation" name="confirm_violation" value="1">
                                        <span>Pelanggaran terkonfirmasi</span>
                                    </label>
                                    <div class="admin-field">
                                        <label for="resolve-violation-type">Jenis pelanggaran</label>
                                        <select class="admin-input" id="resolve-violation-type" name="violation_type">
                                            <option value="">Pilih jenis pelanggaran</option>
                                            <?php foreach ($violationTypes as $value => $label): ?>
                                                <option value="<?= e((string) $value) ?>"><?= e((string) $label) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="admin-field">
                                        <label for="resolve-violation-desc">Uraian pelanggaran</label>
                                        <textarea class="admin-input" id="resolve-violation-desc" name="violation_description" maxlength="1000" placeholder="Dasar fakta pelanggaran (minimal 5 karakter)"></textarea>
                                    </div>
                                    <div class="admin-field">
                                        <label for="resolve-action-taken">Tindakan admin</label>
                                        <select class="admin-input" id="resolve-action-taken" name="action_taken">
                                            <?php foreach ($adminActions as $value => $label): ?>
                                                <option value="<?= e((string) $value) ?>"><?= e((string) $label) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <span class="admin-field-hint">Pelanggaran hanya masuk reputasi penyelenggara setelah dikonfirmasi di sini.</span>
                                    </div>
                                </div>
                            </details>
                        <?php else: ?>
                            <p class="admin-field-hint" style="margin:0 0 0.6rem">Pelanggaran tidak dapat dicatat karena pihak terlapor belum memiliki profil penyelenggara.</p>
                        <?php endif; ?>

                        <button type="submit" class="btn btn-primary btn-md btn-block" style="margin-top:0.7rem">
                            <i data-lucide="check-circle-2" aria-hidden="true"></i>
                            <span class="btn-label">Selesaikan Laporan</span>
                        </button>
                    </form>

                    <form method="POST" action="<?= e(url('/admin/laporan/' . $reportId . '/abaikan')) ?>" data-confirm="Tutup laporan ini tanpa tindakan? Pelapor akan menerima notifikasi.">
                        <?= csrf_field() ?>
                        <div class="admin-field">
                            <label for="dismiss-note">Alasan menutup tanpa tindakan</label>
                            <textarea class="admin-input" id="dismiss-note" name="admin_note" minlength="5" maxlength="2000" required placeholder="Contoh: Bukti tidak cukup untuk mengonfirmasi pelanggaran (5-2000 karakter)"></textarea>
                            <span class="admin-field-hint">Laporan ditutup tanpa mencatat pelanggaran pada reputasi penyelenggara.</span>
                        </div>
                        <button type="submit" class="btn btn-danger btn-md btn-block">
                            <i data-lucide="archive" aria-hidden="true"></i>
                            <span class="btn-label">Tutup Tanpa Tindakan</span>
                        </button>
                    </form>
                </div>
            <?php else: ?>
                <div class="admin-alert is-<?= $status === 'resolved' ? 'success' : 'info' ?>" style="margin-top:0.75rem">
                    <i data-lucide="<?= e((string) $statusInfo['icon']) ?>" aria-hidden="true"></i>
                    <div>
                        <strong><?= e((string) $statusInfo['label']) ?>.</strong><br>
                        Ditutup oleh <?= e((string) ($report['reviewer_name'] ?? 'Admin')) ?> pada <?= e(tanggal_indonesia((string) ($report['resolved_at'] ?? ''), true)) ?>.
                    </div>
                </div>
                <?php if (trim((string) ($report['admin_note'] ?? '')) !== ''): ?>
                    <p class="admin-field-hint" style="margin:0.6rem 0 0">Catatan: <?= e((string) $report['admin_note']) ?></p>
                <?php endif; ?>
            <?php endif; ?>
        </section>

        <section class="admin-action-card">
            <h3>Riwayat Investigasi</h3>
            <?php if ($logs === []): ?>
                <p class="admin-field-hint" style="margin:0">Belum ada tindakan admin untuk laporan ini.</p>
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
            <h3>Informasi Laporan</h3>
            <dl class="admin-dl" style="grid-template-columns:minmax(0,1fr)">
                <div>
                    <dt>ID Laporan</dt>
                    <dd>#<?= $reportId ?></dd>
                </div>
                <div>
                    <dt>Jenis</dt>
                    <dd><?= e($isEventReport ? 'Laporan Event' : 'Laporan Penyelenggara') ?></dd>
                </div>
                <div>
                    <dt>Status</dt>
                    <dd><?= e((string) $statusInfo['label']) ?></dd>
                </div>
            </dl>
        </section>
    </aside>
</div>
