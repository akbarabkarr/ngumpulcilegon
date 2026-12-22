<?php
/**
 * Formulir laporan event atau penyelenggara.
 *
 * Variabel: $reportTarget, $target, $targetLabel, $targetMeta, $actionUrl,
 *           $backUrl, $categories, $errors, $alreadyOpen.
 */
$reportTarget = (string) ($reportTarget ?? 'event');
$targetLabel = (string) ($targetLabel ?? '');
$targetMeta = (string) ($targetMeta ?? '');
$actionUrl = (string) ($actionUrl ?? '');
$backUrl = (string) ($backUrl ?? url('/jelajahi'));
$categories = is_array($categories ?? null) ? $categories : [];
$errors = is_array($errors ?? null) ? $errors : [];
$alreadyOpen = !empty($alreadyOpen);
$oldType = (string) old('report_type', '');
$oldDescription = (string) old('description', '');
$isEvent = $reportTarget === 'event';
?>

<div class="page-shell is-narrow">
    <div class="event-detail-topbar">
        <a href="<?= e($backUrl) ?>" class="event-detail-back">
            <i data-lucide="arrow-left" aria-hidden="true"></i>
            <span>Kembali</span>
        </a>
    </div>

    <div class="page-heading">
        <div class="page-heading-copy">
            <span class="eyebrow">
                <i data-lucide="flag" class="h-3.5 w-3.5" aria-hidden="true"></i>
                Pusat Pelaporan
            </span>
            <h1><?= $isEvent ? 'Laporkan Event' : 'Laporkan Penyelenggara' ?></h1>
            <p>Sampaikan laporan dengan jelas dan lampirkan bukti bila ada. Laporan akan ditinjau admin terlebih dahulu.</p>
        </div>
    </div>

    <div class="alert alert-info" role="note">
        <i data-lucide="info" aria-hidden="true"></i>
        <div>
            <p class="alert-title">Laporan tidak otomatis menjadi pelanggaran</p>
            <p>Setiap laporan diperiksa admin. Pelanggaran hanya tercatat pada reputasi penyelenggara jika sudah dikonfirmasi melalui investigasi admin.</p>
        </div>
    </div>

    <section class="card lapor-target-card" aria-labelledby="lapor-target-title">
        <div class="profile-card-head">
            <span class="profile-card-icon" aria-hidden="true">
                <i data-lucide="<?= $isEvent ? 'calendar-days' : 'building-2' ?>"></i>
            </span>
            <div>
                <h2 id="lapor-target-title" class="profile-card-title"><?= $isEvent ? 'Event yang Dilaporkan' : 'Penyelenggara yang Dilaporkan' ?></h2>
                <p class="profile-card-subtitle">Pastikan target laporan sudah benar.</p>
            </div>
        </div>
        <div class="profile-card-body">
            <p class="lapor-target-label"><?= e($targetLabel) ?></p>
            <p class="lapor-target-meta"><?= e($targetMeta) ?></p>
        </div>
    </section>

    <?php if ($alreadyOpen): ?>
        <div class="alert alert-warning" role="status">
            <i data-lucide="clock" aria-hidden="true"></i>
            <div>
                <p class="alert-title">Masih ada laporan terbuka</p>
                <p>Anda masih memiliki laporan yang sedang ditinjau untuk target ini. Tunggu hasil peninjauan admin sebelum mengirim laporan baru.</p>
                <p style="margin-top:0.5rem"><a class="btn btn-secondary btn-sm" href="<?= e(url('/laporan')) ?>">Lihat Laporan Saya</a></p>
            </div>
        </div>
    <?php else: ?>
        <section class="card lapor-form-card" aria-labelledby="lapor-form-title">
            <div class="profile-card-head">
                <span class="profile-card-icon" aria-hidden="true"><i data-lucide="file-pen-line"></i></span>
                <div>
                    <h2 id="lapor-form-title" class="profile-card-title">Formulir Laporan</h2>
                    <p class="profile-card-subtitle">Kategori, deskripsi kejadian, dan bukti pendukung opsional.</p>
                </div>
            </div>
            <div class="profile-card-body">
                <form method="POST" action="<?= e($actionUrl) ?>" enctype="multipart/form-data" class="form-stack" data-loading-form>
                    <?= csrf_field() ?>

                    <div class="form-group">
                        <label class="form-label" for="report-type">
                            <span>Kategori Laporan <span class="form-required" aria-hidden="true">*</span></span>
                        </label>
                        <select id="report-type" name="report_type" class="form-control" required <?= isset($errors['report_type']) ? 'aria-invalid="true"' : '' ?>>
                            <option value="">Pilih kategori laporan</option>
                            <?php foreach ($categories as $value => $label): ?>
                                <option value="<?= e((string) $value) ?>" <?= $oldType === (string) $value ? 'selected' : '' ?>>
                                    <?= e((string) $label) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['report_type'])): ?>
                            <p class="form-error"><?= e((string) $errors['report_type']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="report-description">
                            <span>Deskripsi Kejadian <span class="form-required" aria-hidden="true">*</span></span>
                            <span class="form-counter" id="report-description-counter" aria-live="polite"></span>
                        </label>
                        <textarea id="report-description" name="description" class="form-control" rows="6" minlength="10" maxlength="2000" required data-char-counter="report-description-counter" placeholder="Jelaskan apa yang terjadi, kapan, dan informasi pendukung lain secara faktual..." <?= isset($errors['description']) ? 'aria-invalid="true"' : '' ?>><?= e($oldDescription) ?></textarea>
                        <p class="form-hint">Minimal 10 karakter, maksimal 2000 karakter. Tuliskan fakta yang dapat diperiksa.</p>
                        <?php if (isset($errors['description'])): ?>
                            <p class="form-error"><?= e((string) $errors['description']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="report-evidence">
                            <span>Bukti Pendukung (opsional)</span>
                        </label>
                        <input type="file" id="report-evidence" name="evidence" class="form-control form-file" accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf" <?= isset($errors['evidence']) ? 'aria-invalid="true"' : '' ?>>
                        <p class="form-hint">Satu file JPG, PNG, WEBP, atau PDF. Ukuran maksimal mengikuti batas unggah server (2 MB).</p>
                        <?php if (isset($errors['evidence'])): ?>
                            <p class="form-error"><?= e((string) $errors['evidence']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="alert alert-warning" role="note">
                        <i data-lucide="shield-alert" aria-hidden="true"></i>
                        <div>
                            <p class="alert-title">Gunakan laporan dengan bertanggung jawab</p>
                            <p>Laporan palsu atau penyalahgunaan fitur pelaporan dapat ditindak sesuai aturan platform. Data pelapor hanya diakses admin untuk keperluan investigasi.</p>
                        </div>
                    </div>

                    <div class="form-actions-end">
                        <a href="<?= e($backUrl) ?>" class="btn btn-secondary btn-md">
                            <i data-lucide="x" aria-hidden="true"></i>
                            <span class="btn-label">Batal</span>
                        </a>
                        <?= render_component('button', [
                            'label' => 'Kirim Laporan',
                            'type' => 'submit',
                            'variant' => 'primary',
                            'icon' => 'send',
                        ]) ?>
                    </div>
                </form>
            </div>
        </section>
    <?php endif; ?>
</div>
