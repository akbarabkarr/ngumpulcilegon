<?php
/**
 * Detail pengguna dan pengelolaan status akun.
 *
 * Variabel: $target, $targetId, $isSelf, $isMainAdmin, $canChangeStatus.
 */
$target = is_array($target ?? null) ? $target : [];
$targetId = (int) ($targetId ?? ($target['id'] ?? 0));
$isSelf = !empty($isSelf);
$isMainAdmin = !empty($isMainAdmin);
$canChangeStatus = !empty($canChangeStatus);

$statusLabels = ['active' => 'Aktif', 'suspended' => 'Ditangguhkan', 'disabled' => 'Dinonaktifkan'];
$statusVariants = ['active' => 'success', 'suspended' => 'warning', 'disabled' => 'danger'];
$currentStatus = (string) ($target['status'] ?? 'active');
$currentVariant = $statusVariants[$currentStatus] ?? 'neutral';
$roleLabel = ($target['role'] ?? 'user') === 'admin' ? 'Administrator' : 'Pengguna';
$joinedLabel = !empty($target['created_at']) ? tanggal_indonesia((string) $target['created_at'], false) : '-';
?>

<div class="admin-page-head">
    <div>
        <h1>Detail Pengguna</h1>
    </div>
    <div class="admin-head-actions">
        <a class="btn btn-secondary btn-md" href="<?= e(url('/admin/pengguna')) ?>">
            <i data-lucide="arrow-left" aria-hidden="true"></i>
            <span class="btn-label">Daftar Pengguna</span>
        </a>
    </div>
</div>

<div class="admin-moderation-grid admin-user-detail-grid">
    <div>
        <section class="admin-panel">
            <div class="admin-panel-head">
                <div>
                    <h2>Informasi Pengguna</h2>
                </div>
            </div>
            <div class="admin-panel-body">
                <div class="admin-user-profile">
                    <?= render_component('avatar', [
                        'user' => [
                            'name' => (string) ($target['name'] ?? 'Pengguna'),
                            'avatar' => (string) ($target['avatar'] ?? ''),
                            'local_avatar' => (string) ($target['local_avatar'] ?? ''),
                            'hide_google_avatar' => (int) ($target['hide_google_avatar'] ?? 0),
                        ],
                        'size' => 'xl',
                    ]) ?>
                    <div class="admin-user-profile-copy">
                        <p class="admin-user-profile-name"><?= e((string) ($target['name'] ?? 'Pengguna')) ?></p>
                        <p class="admin-user-profile-email"><?= e((string) ($target['email'] ?? '-')) ?></p>
                        <?php if ($isSelf): ?>
                            <span class="admin-badge is-neutral">Akun Anda</span>
                        <?php endif; ?>
                    </div>
                </div>

                <dl class="admin-dl">
                    <div>
                        <dt>Nama Pengguna</dt>
                        <dd><?= e((string) ($target['name'] ?? '-')) ?></dd>
                    </div>
                    <div>
                        <dt>Alamat Email</dt>
                        <dd><?= e((string) ($target['email'] ?? '-')) ?></dd>
                    </div>
                    <div>
                        <dt>Tanggal Bergabung</dt>
                        <dd><?= e($joinedLabel) ?></dd>
                    </div>
                    <div>
                        <dt>Status Akun Saat Ini</dt>
                        <dd>
                            <span class="admin-badge is-<?= e($currentVariant) ?>"><?= e($statusLabels[$currentStatus] ?? $currentStatus) ?></span>
                        </dd>
                    </div>
                    <div>
                        <dt>Peran</dt>
                        <dd>
                            <?= e($roleLabel) ?>
                            <small>Peran hanya ditentukan melalui konfigurasi server.</small>
                        </dd>
                    </div>
                </dl>
            </div>
        </section>
    </div>

    <div>
        <section class="admin-panel admin-user-status-panel">
            <div class="admin-panel-head">
                <div>
                    <h2>Kelola Status Akun</h2>
                    <p>Perubahan status langsung berlaku pada akses pengguna setelah disimpan.</p>
                </div>
            </div>
            <div class="admin-panel-body">
                <?php if ($isSelf): ?>
                    <div class="admin-alert is-warning">
                        <i data-lucide="shield" aria-hidden="true"></i>
                        <div>Anda tidak dapat mengubah status akun sendiri.</div>
                    </div>
                <?php elseif ($isMainAdmin): ?>
                    <div class="admin-alert is-warning">
                        <i data-lucide="shield" aria-hidden="true"></i>
                        <div>Akun administrator utama tidak dapat diubah statusnya melalui panel pengelolaan pengguna.</div>
                    </div>
                <?php else: ?>
                    <form method="POST"
                          action="<?= e(url('/admin/pengguna/' . $targetId)) ?>"
                          class="admin-user-status-form"
                          data-confirm="Status akun pengguna akan diubah. Pengguna dengan status non-aktif tidak dapat mengakses akun. Lanjutkan?"
                          data-confirm-title="Simpan perubahan status?"
                          data-confirm-label="Ya, Simpan">
                        <?= csrf_field() ?>
                        <div class="admin-user-status-row">
                            <div class="admin-field">
                                <label for="account-status">Status akun</label>
                                <select id="account-status" name="status" class="admin-input" required>
                                    <?php foreach ($statusLabels as $value => $label): ?>
                                        <option value="<?= e($value) ?>" <?= $currentStatus === $value ? 'selected' : '' ?>>
                                            <?= e($label) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary btn-md admin-user-status-save">
                                <i data-lucide="save" aria-hidden="true"></i>
                                <span class="btn-label">Simpan Perubahan</span>
                            </button>
                        </div>
                        <p class="admin-field-hint admin-user-status-hint">
                            Aktif: pengguna dapat masuk dan memakai fitur akun.
                            Ditangguhkan/Dinonaktifkan: akses akun dibatasi.
                        </p>
                    </form>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>
