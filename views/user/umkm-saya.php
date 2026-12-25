<?php
/**
 * Daftar UMKM milik pengguna (UMKM Saya).
 *
 * Variabel: $items, $statusMeta
 */
$items = is_array($items ?? null) ? $items : [];
$statusMeta = is_array($statusMeta ?? null) ? $statusMeta : [];
?>

<div class="page-shell places-shell umkmreg-shell">
    <nav class="places-breadcrumb" aria-label="Jejak navigasi">
        <a href="<?= e(url('/umkm')) ?>">
            <i data-lucide="arrow-left" aria-hidden="true"></i>
            <span>UMKM Cilegon</span>
        </a>
        <span aria-hidden="true">/</span>
        <span>UMKM Saya</span>
    </nav>

    <section class="product-hero">
        <div class="product-hero-copy">
            <span class="badge badge-primary">
                <i data-lucide="store" aria-hidden="true"></i>
                UMKM Saya
            </span>
            <h1 class="product-hero-title">Pengelolaan UMKM Anda</h1>
            <p class="product-hero-desc">Lihat status pengajuan, perbaiki data yang membutuhkan revisi, dan kelola profil usaha yang sudah disetujui.</p>
        </div>
        <div class="product-hero-actions">
            <a href="<?= e(url('/umkm/daftar')) ?>" class="btn btn-primary btn-md">
                <i data-lucide="plus" class="btn-icon-left" aria-hidden="true"></i>
                <span class="btn-label">Daftarkan UMKM</span>
            </a>
        </div>
    </section>

    <?php if ($items === []): ?>
        <?= render_component('empty-state', [
            'title' => 'Belum ada UMKM yang didaftarkan',
            'description' => 'Daftarkan usaha Anda agar dapat ditemukan masyarakat Kota Cilegon di direktori UMKM. Pengajuan akan dimoderasi admin sebelum tampil publik.',
            'variant' => 'empty',
            'actionHref' => url('/umkm/daftar'),
            'actionLabel' => 'Daftarkan UMKM',
            'actionIcon' => 'plus',
        ]) ?>
    <?php else: ?>
        <section class="places-section" aria-labelledby="umkm-saya-title">
            <div class="places-section-head">
                <div>
                    <h2 id="umkm-saya-title" class="places-section-title">Daftar UMKM</h2>
                    <p class="places-section-desc"><?= count($items) ?> UMKM terdaftar pada akun Anda.</p>
                </div>
            </div>

            <div class="umkmreg-list">
                <?php foreach ($items as $item): ?>
                    <?php
                    $profile = is_array($item['profile'] ?? null) ? $item['profile'] : [];
                    $profileId = (int) ($profile['id'] ?? 0);
                    $name = (string) ($profile['name'] ?? 'UMKM');
                    $slug = (string) ($profile['slug'] ?? '');
                    $status = (string) ($item['status'] ?? 'draft');
                    $meta = is_array($item['status_meta'] ?? null) ? $item['status_meta'] : ['label' => ucfirst($status), 'variant' => 'neutral', 'icon' => 'store'];
                    $logo = trim((string) ($profile['logo'] ?? ''));
                    $categoryName = (string) ($profile['category_name'] ?? 'Belum ada kategori');
                    $districtName = (string) ($profile['district_name'] ?? '-');
                    $latest = is_array($item['latest'] ?? null) ? $item['latest'] : null;
                    $note = $latest !== null ? trim((string) ($latest['review_note'] ?? '')) : '';
                    $updated = (string) ($profile['updated_at'] ?? '');
                    ?>
                    <article class="umkmreg-card">
                        <a href="<?= e(url('/umkm/saya/' . $profileId)) ?>" class="umkmreg-card-thumb<?= $logo === '' ? ' is-placeholder' : '' ?>" aria-label="Lihat detail <?= e($name) ?>">
                            <?php if ($logo !== ''): ?>
                                <img src="<?= e(url(ltrim($logo, '/'))) ?>" alt="Logo <?= e($name) ?>" loading="lazy">
                            <?php else: ?>
                                <i data-lucide="store" aria-hidden="true"></i>
                            <?php endif; ?>
                        </a>
                        <div class="umkmreg-card-body">
                            <div class="umkmreg-card-tags">
                                <span class="badge badge-<?= e((string) ($meta['variant'] ?? 'neutral')) ?>">
                                    <i data-lucide="<?= e((string) ($meta['icon'] ?? 'store')) ?>" aria-hidden="true"></i>
                                    <?= e((string) ($meta['label'] ?? ucfirst($status))) ?>
                                </span>
                                <?php if ($status === 'approved' && $slug !== ''): ?>
                                    <a class="umkmreg-card-link" href="<?= e(url('/umkm/' . rawurlencode($slug))) ?>" target="_blank" rel="noopener">
                                        <i data-lucide="external-link" aria-hidden="true"></i>
                                        <span>Lihat Profil Publik</span>
                                    </a>
                                <?php endif; ?>
                            </div>
                            <h3 class="umkmreg-card-title">
                                <a href="<?= e(url('/umkm/saya/' . $profileId)) ?>"><?= e($name) ?></a>
                            </h3>
                            <div class="umkmreg-card-meta">
                                <span><i data-lucide="tags" aria-hidden="true"></i><?= e($categoryName) ?></span>
                                <span><i data-lucide="map-pin" aria-hidden="true"></i><?= e($districtName) ?></span>
                                <?php if ($updated !== ''): ?>
                                    <span><i data-lucide="clock" aria-hidden="true"></i>Diperbarui <?= e(tanggal_indonesia($updated, false)) ?></span>
                                <?php endif; ?>
                            </div>
                            <?php if ($note !== '' && in_array($status, ['needs_revision', 'rejected'], true)): ?>
                                <p class="umkmreg-card-note<?= $status === 'rejected' ? ' is-danger' : '' ?>">
                                    <i data-lucide="message-square-text" aria-hidden="true"></i>
                                    <span>Catatan admin: <?= e($note) ?></span>
                                </p>
                            <?php endif; ?>
                        </div>
                        <div class="umkmreg-card-actions">
                            <a href="<?= e(url('/umkm/saya/' . $profileId)) ?>" class="btn btn-secondary btn-sm">
                                <i data-lucide="eye" class="btn-icon-left" aria-hidden="true"></i>
                                <span class="btn-label">Detail</span>
                            </a>
                            <?php if (in_array($status, ['draft', 'needs_revision', 'rejected', 'approved', 'unverified'], true)): ?>
                                <a href="<?= e(url('/umkm/saya/' . $profileId . '/edit')) ?>" class="btn btn-primary btn-sm">
                                    <i data-lucide="pencil" class="btn-icon-left" aria-hidden="true"></i>
                                    <span class="btn-label">Edit</span>
                                </a>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>
