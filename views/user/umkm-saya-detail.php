<?php
/**
 * Detail pengajuan/profil UMKM milik pengguna.
 *
 * Variabel: $profile, $latest, $history, $effective, $status, $statusMeta,
 *           $activeRevision, $canEdit
 */
$profile = is_array($profile ?? null) ? $profile : [];
$latest = is_array($latest ?? null) ? $latest : null;
$history = is_array($history ?? null) ? $history : [];
$effective = is_array($effective ?? null) ? $effective : [];
$status = (string) ($status ?? 'draft');
$statusMeta = is_array($statusMeta ?? null) ? $statusMeta : [];
$activeRevision = is_array($activeRevision ?? null) ? $activeRevision : null;
$canEdit = !empty($canEdit ?? false);

$profileId = (int) ($profile['id'] ?? 0);
$name = (string) ($profile['name'] ?? 'UMKM');
$slug = (string) ($profile['slug'] ?? '');
$meta = $statusMeta[$status] ?? ['label' => ucfirst($status), 'variant' => 'neutral', 'icon' => 'store', 'hint' => ''];
$logo = trim((string) ($effective['logo'] ?? ($profile['logo'] ?? '')));
$gallery = is_array($effective['gallery'] ?? null) ? $effective['gallery'] : [];
$photo = trim((string) ($gallery[0] ?? ''));
$categoryName = (string) ($profile['category_name'] ?? 'Belum ada kategori');
$districtName = (string) ($profile['district_name'] ?? '-');
$latestNote = $latest !== null ? trim((string) ($latest['review_note'] ?? '')) : '';
$latestStatus = $latest !== null ? (string) ($latest['status'] ?? '') : '';
$latestMeta = $latestStatus !== '' && isset($statusMeta[$latestStatus])
    ? $statusMeta[$latestStatus]
    : null;
$revisionStatus = $activeRevision !== null ? (string) ($activeRevision['status'] ?? '') : '';
$revisionNote = $activeRevision !== null ? trim((string) ($activeRevision['review_note'] ?? '')) : '';
$revisionMeta = $revisionStatus !== '' && isset($statusMeta[$revisionStatus]) ? $statusMeta[$revisionStatus] : null;
$latitude = (string) ($effective['latitude'] ?? ($profile['latitude'] ?? ''));
$longitude = (string) ($effective['longitude'] ?? ($profile['longitude'] ?? ''));
$contact = (string) ($effective['contact'] ?? '');
$whatsapp = (string) ($effective['whatsapp'] ?? '');
$address = (string) ($effective['address'] ?? '');
$openingHours = (string) ($effective['opening_hours'] ?? '');
$ownerName = (string) ($effective['owner_name'] ?? '');
$description = (string) ($effective['description'] ?? '');
$hasPendingRevision = $activeRevision !== null && in_array($revisionStatus, ['pending', 'under_review'], true);
$canResubmit = in_array($status, ['draft', 'needs_revision', 'rejected', 'unverified'], true)
    || ($status === 'approved' && in_array($revisionStatus, ['needs_revision', 'rejected'], true));
?>

<div class="page-shell places-shell umkmreg-shell">
    <nav class="places-breadcrumb" aria-label="Jejak navigasi">
        <a href="<?= e(url('/umkm/saya')) ?>">
            <i data-lucide="arrow-left" aria-hidden="true"></i>
            <span>UMKM Saya</span>
        </a>
        <span aria-hidden="true">/</span>
        <span><?= e($name) ?></span>
    </nav>

    <section class="product-hero">
        <div class="product-hero-copy">
            <div class="umkmreg-detail-badges">
                <span class="badge badge-<?= e((string) ($meta['variant'] ?? 'neutral')) ?>">
                    <i data-lucide="<?= e((string) ($meta['icon'] ?? 'store')) ?>" aria-hidden="true"></i>
                    <?= e((string) ($meta['label'] ?? ucfirst($status))) ?>
                </span>
                <?php if ($status === 'approved' && $slug !== ''): ?>
                    <a href="<?= e(url('/umkm/' . rawurlencode($slug))) ?>" class="badge badge-success" target="_blank" rel="noopener">
                        <i data-lucide="external-link" aria-hidden="true"></i>
                        Lihat Profil Publik
                    </a>
                <?php endif; ?>
            </div>
            <h1 class="product-hero-title"><?= e($name) ?></h1>
            <p class="product-hero-desc"><?= e((string) ($meta['hint'] ?? '')) ?></p>
        </div>
        <div class="product-hero-actions">
            <?php if ($canEdit && !$hasPendingRevision): ?>
                <a href="<?= e(url('/umkm/saya/' . $profileId . '/edit')) ?>" class="btn btn-primary btn-md">
                    <i data-lucide="pencil" class="btn-icon-left" aria-hidden="true"></i>
                    <span class="btn-label"><?= $status === 'approved' ? 'Ajukan Perubahan' : 'Edit Data' ?></span>
                </a>
            <?php endif; ?>
            <?php if ($canResubmit && in_array($status, ['needs_revision', 'rejected'], true)): ?>
                <form method="POST" action="<?= e(url('/umkm/saya/' . $profileId . '/kirim')) ?>"
                      data-confirm="Kirim ulang pengajuan UMKM ini untuk dimoderasi admin?"
                      data-confirm-title="Kirim Ulang Pengajuan?"
                      data-confirm-label="Ya, Kirim">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-secondary btn-md">
                        <i data-lucide="send" class="btn-icon-left" aria-hidden="true"></i>
                        <span class="btn-label">Kirim Ulang Pengajuan</span>
                    </button>
                </form>
            <?php endif; ?>
            <?php if ($status === 'approved'): ?>
                <a href="<?= e(url('/produk/saya')) ?>" class="btn btn-secondary btn-md">
                    <i data-lucide="package" class="btn-icon-left" aria-hidden="true"></i>
                    <span class="btn-label">Kelola Produk</span>
                </a>
            <?php endif; ?>
        </div>
    </section>

    <?php if ($latestNote !== '' && in_array($status, ['needs_revision', 'rejected'], true) && $latestMeta !== null): ?>
        <div class="alert alert-<?= $status === 'rejected' ? 'danger' : 'warning' ?>" role="status">
            <i data-lucide="<?= e((string) ($latestMeta['icon'] ?? 'message-square-text')) ?>" aria-hidden="true"></i>
            <div>
                <p class="alert-title"><?= e((string) ($latestMeta['label'] ?? 'Catatan Admin')) ?></p>
                <p>Catatan admin: <?= nl2br(e($latestNote)) ?></p>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($activeRevision !== null && $revisionMeta !== null): ?>
        <div class="alert alert-<?= $revisionStatus === 'rejected' ? 'danger' : ($revisionStatus === 'needs_revision' ? 'warning' : 'info') ?>" role="status">
            <i data-lucide="<?= e((string) ($revisionMeta['icon'] ?? 'clock')) ?>" aria-hidden="true"></i>
            <div>
                <p class="alert-title">Perubahan data: <?= e((string) ($revisionMeta['label'] ?? $revisionStatus)) ?></p>
                <p>
                    <?php if ($hasPendingRevision): ?>
                        Perubahan yang Anda kirim sedang menunggu moderasi. Data publik masih menggunakan versi yang sudah disetujui.
                    <?php elseif ($revisionStatus === 'needs_revision'): ?>
                        Perubahan data membutuhkan perbaikan. Data publik tetap menggunakan versi yang sudah disetujui.
                    <?php else: ?>
                        Perubahan data ditolak. Data publik tetap menggunakan versi yang sudah disetujui.
                    <?php endif; ?>
                </p>
                <?php if ($revisionNote !== ''): ?>
                    <p>Catatan admin: <?= nl2br(e($revisionNote)) ?></p>
                <?php endif; ?>
                <?php if (in_array($revisionStatus, ['needs_revision', 'rejected'], true)): ?>
                    <div class="product-owner-actions" style="margin-top:0.5rem">
                        <a href="<?= e(url('/umkm/saya/' . $profileId . '/edit')) ?>" class="btn btn-secondary btn-sm">
                            <i data-lucide="pencil" class="btn-icon-left" aria-hidden="true"></i>
                            <span class="btn-label">Perbaiki Perubahan</span>
                        </a>
                        <form method="POST" action="<?= e(url('/umkm/saya/' . $profileId . '/kirim')) ?>"
                              data-confirm="Kirim ulang perubahan data UMKM untuk dimoderasi admin?"
                              data-confirm-title="Kirim Ulang Perubahan?"
                              data-confirm-label="Ya, Kirim">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i data-lucide="send" class="btn-icon-left" aria-hidden="true"></i>
                                <span class="btn-label">Kirim Ulang Perubahan</span>
                            </button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="umkmreg-detail-grid">
        <section class="card profile-card">
            <div class="profile-card-head">
                <span class="profile-card-icon" aria-hidden="true"><i data-lucide="store"></i></span>
                <div>
                    <h2 class="profile-card-title">Data Usaha</h2>
                    <p class="profile-card-subtitle">Data yang diajukan dan akan tampil di direktori UMKM.</p>
                </div>
            </div>
            <div class="profile-card-body">
                <div class="umkmreg-media-row">
                    <div class="umkmreg-media<?= $logo === '' ? ' is-placeholder' : '' ?>">
                        <?php if ($logo !== ''): ?>
                            <img src="<?= e(url(ltrim($logo, '/'))) ?>" alt="Logo <?= e($name) ?>">
                        <?php else: ?>
                            <i data-lucide="store" aria-hidden="true"></i>
                        <?php endif; ?>
                    </div>
                    <?php if ($photo !== ''): ?>
                        <div class="umkmreg-media">
                            <img src="<?= e(url(ltrim($photo, '/'))) ?>" alt="Foto <?= e($name) ?>">
                        </div>
                    <?php endif; ?>
                </div>

                <dl class="umkmreg-dl">
                    <div><dt>Nama Usaha</dt><dd><?= e($name) ?></dd></div>
                    <div><dt>Kategori</dt><dd><?= e($categoryName) ?></dd></div>
                    <div><dt>Pemilik / Penanggung Jawab</dt><dd><?= e($ownerName !== '' ? $ownerName : '-') ?></dd></div>
                    <div><dt>Kecamatan</dt><dd><?= e($districtName) ?></dd></div>
                    <div><dt>Alamat</dt><dd><?= e($address !== '' ? $address : '-') ?></dd></div>
                    <div><dt>Jam Operasional</dt><dd><?= e($openingHours !== '' ? $openingHours : '-') ?></dd></div>
                    <div><dt>Kontak</dt><dd><?= e($contact !== '' ? $contact : '-') ?></dd></div>
                    <div><dt>WhatsApp</dt><dd><?= e($whatsapp !== '' ? $whatsapp : '-') ?></dd></div>
                    <div><dt>Koordinat</dt><dd><?= $latitude !== '' && $longitude !== '' ? e($latitude . ', ' . $longitude) : 'Belum diisi' ?></dd></div>
                </dl>

                <?php if ($description !== ''): ?>
                    <div class="umkmreg-desc">
                        <h3>Deskripsi Usaha</h3>
                        <p><?= nl2br(e($description)) ?></p>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <aside class="umkmreg-side">
            <section class="card profile-card">
                <div class="profile-card-head">
                    <span class="profile-card-icon" aria-hidden="true"><i data-lucide="history"></i></span>
                    <div>
                        <h2 class="profile-card-title">Riwayat Pengajuan</h2>
                        <p class="profile-card-subtitle">Setiap pengajuan dan keputusan admin tercatat.</p>
                    </div>
                </div>
                <div class="profile-card-body">
                    <?php if ($history === []): ?>
                        <p class="umkmreg-muted">Belum ada pengajuan yang dikirim. Simpan draft lalu kirim pengajuan untuk moderasi.</p>
                    <?php else: ?>
                        <div class="umkmreg-timeline">
                            <?php foreach ($history as $entry): ?>
                                <?php
                                $entryStatus = (string) ($entry['status'] ?? 'pending');
                                $entryMeta = $statusMeta[$entryStatus] ?? ['label' => ucfirst($entryStatus), 'variant' => 'neutral', 'icon' => 'clock'];
                                $entryNote = trim((string) ($entry['review_note'] ?? ''));
                                ?>
                                <div class="umkmreg-timeline-item">
                                    <span class="umkmreg-timeline-dot is-<?= e((string) ($entryMeta['variant'] ?? 'neutral')) ?>" aria-hidden="true">
                                        <i data-lucide="<?= e((string) ($entryMeta['icon'] ?? 'clock')) ?>"></i>
                                    </span>
                                    <div class="umkmreg-timeline-body">
                                        <p class="umkmreg-timeline-title">
                                            Pengajuan #<?= (int) ($entry['id'] ?? 0) ?>
                                            <span class="badge badge-<?= e((string) ($entryMeta['variant'] ?? 'neutral')) ?>"><?= e((string) ($entryMeta['label'] ?? ucfirst($entryStatus))) ?></span>
                                        </p>
                                        <p class="umkmreg-timeline-meta">
                                            Dikirim <?= e(tanggal_indonesia((string) ($entry['submitted_at'] ?? ''), true)) ?>
                                            <?php if (!empty($entry['reviewed_at'])): ?>
                                                · Ditinjau <?= e(tanggal_indonesia((string) $entry['reviewed_at'], true)) ?>
                                            <?php endif; ?>
                                        </p>
                                        <?php if ($entryNote !== ''): ?>
                                            <p class="umkmreg-timeline-note">Catatan admin: <?= e($entryNote) ?></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </aside>
    </div>
</div>
