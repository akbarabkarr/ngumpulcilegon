<?php
/**
 * Welcome Screen NGUMPULCILEGON.
 * Pengguna yang belum login hanya melihat halaman ini dan masuk melalui Google.
 *
 * Variabel:
 * - $googleReady (bool)
 * - $slides (array) data konten slideshow
 */
$googleReady = !empty($googleReady);
$slides = isset($slides) && is_array($slides) ? array_values($slides) : [];
$totalSlides = count($slides);
?>
<div class="welcome-page">
    <header class="welcome-header">
        <a href="<?= e(url('/')) ?>" class="brand" aria-label="NGUMPULCILEGON — Beranda">
            <span class="brand-mark" aria-hidden="true">
                <img src="<?= e(asset('icons/favicon.png')) ?>" alt="">
            </span>
            <span class="brand-text">
                <span class="brand-name">NgumpulCilegon</span>
            </span>
        </a>
    </header>

    <div class="welcome-stage">
        <section class="welcome-pane" aria-labelledby="welcome-title">
            <main id="konten" class="welcome-main">
                <div class="welcome-content">
                    <h1 id="welcome-title" class="welcome-title">
                        Ada Apa di Cilegon Hari Ini?
                        <span class="welcome-title-accent">Yuk Ngumpul!</span>
                    </h1>

                    <div class="welcome-cta">
                        <a href="<?= e(url('/auth/google/redirect')) ?>"
                           class="btn btn-google btn-lg btn-block welcome-google-btn"
                           data-google-login>
                            <span class="btn-spinner" aria-hidden="true"></span>
                            <svg class="btn-icon-left" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true">
                                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                                <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"/>
                                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/>
                            </svg>
                            <span data-login-label data-default-label="Masuk dengan Google">Masuk dengan Google</span>
                        </a>

                        <p class="welcome-note">
                            Dengan bergabung, kamu bisa menemukan event dan terhubung dengan komunitas di Cilegon.
                        </p>

                        <?php if (!$googleReady): ?>
                            <div class="welcome-config-note">
                                <strong class="font-bold text-ink">Login Google belum dikonfigurasi.</strong>
                                Isi <code>OAUTH_GOOGLE_CLIENT_ID</code>, <code>OAUTH_GOOGLE_CLIENT_SECRET</code>, dan
                                <code>OAUTH_GOOGLE_REDIRECT_URI</code> di <code>.env</code> untuk mengaktifkan login.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </section>

        <?php if ($totalSlides > 0): ?>
            <section class="welcome-showcase"
                     aria-roledescription="carousel"
                     aria-label="Fitur NGUMPULCILEGON"
                     data-welcome-slideshow>
                <div class="welcome-slides">
                    <?php foreach ($slides as $index => $slide): ?>
                        <?php $isActive = $index === 0; ?>
                        <article class="welcome-slide<?= $isActive ? ' is-active' : '' ?>"
                                 role="group"
                                 aria-roledescription="slide"
                                 aria-label="<?= e(($index + 1) . ' dari ' . $totalSlides) ?>"
                                 <?= $isActive ? '' : 'aria-hidden="true"' ?>
                                 data-slide>
                            <figure class="welcome-slide-media">
                                <img src="<?= e(asset($slide['image'])) ?>"
                                     alt="<?= e($slide['alt']) ?>"
                                     width="1344"
                                     height="756"
                                     decoding="async"
                                     <?= $isActive ? 'loading="eager" fetchpriority="high"' : 'loading="lazy"' ?>>
                            </figure>
                            <div class="welcome-slide-body">
                                <h2 class="welcome-slide-title"><?= e($slide['title']) ?></h2>
                                <p class="welcome-slide-desc"><?= e($slide['description']) ?></p>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>

                <div class="welcome-controls">
                    <div class="welcome-dots" role="group" aria-label="Pilih slide">
                        <?php foreach ($slides as $index => $slide): ?>
                            <button type="button"
                                    class="welcome-dot<?= $index === 0 ? ' is-active' : '' ?>"
                                    aria-label="Tampilkan slide <?= $index + 1 ?>: <?= e($slide['title']) ?>"
                                    <?= $index === 0 ? 'aria-current="true"' : '' ?>
                                    data-slide-dot="<?= $index ?>"></button>
                        <?php endforeach; ?>
                    </div>

                    <div class="welcome-nav">
                        <button type="button" class="welcome-nav-btn" aria-label="Slide sebelumnya" data-slide-prev>
                            <i data-lucide="arrow-left" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="welcome-nav-btn" aria-label="Slide berikutnya" data-slide-next>
                            <i data-lucide="arrow-right" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
            </section>
        <?php endif; ?>
    </div>

    <footer class="welcome-footer">
        <span>&copy; <?= date('Y') ?> NgumpulCilegon By Akbar Maulana</span>
    </footer>
</div>
