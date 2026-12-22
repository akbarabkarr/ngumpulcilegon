<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\GoogleOAuthService;

/**
 * Welcome Screen untuk pengguna yang belum login.
 *
 * Jika ada flash error login OAuth, tampilkan halaman error standalone
 * dengan gambar Badi2 sebagai objek, bukan welcome screen.
 */
final class HomeController extends Controller
{
    public function index(Request $request): Response
    {
        $oauth = new GoogleOAuthService();

        $error = Session::flashGet('oauth_error');

        if (is_string($error) && $error !== '') {
            return $this->view('errors/oauth-login', [
                'message' => $error,
            ], null);
        }

        return $this->view('welcome', [
            'title' => config('app.name') . ' — Ada Apa di Cilegon Hari Ini? Yuk Ngumpul!',
            'googleReady' => $oauth->isConfigured(),
            'slides' => $this->welcomeSlides(),
        ]);
    }

    /**
     * Data konten slideshow Welcome Screen.
     *
     * @return array<int, array{image: string, alt: string, title: string, description: string}>
     */
    private function welcomeSlides(): array
    {
        return [
            [
                'image' => 'images/slide1.jpeg',
                'alt' => 'Ilustrasi warga Cilegon melihat berbagai kegiatan dan event di sekitarnya',
                'title' => 'Ada Apa di Cilegon Hari Ini?',
                'description' => 'Temukan berbagai kegiatan menarik di sekitarmu. Mulai dari olahraga, musik, komunitas, hingga kegiatan sosial.',
            ],
            [
                'image' => 'images/slide2.jpeg',
                'alt' => 'Ilustrasi orang bergabung dan bertukar sapa dengan komunitas di Cilegon',
                'title' => 'Temukan Teman Satu Frekuensi.',
                'description' => 'Kenali komunitas baru, temukan teman dengan minat yang sama, dan bangun koneksi positif di Cilegon.',
            ],
            [
                'image' => 'images/slide3.jpeg',
                'alt' => 'Ilustrasi seseorang membuat dan menyiapkan event sendiri',
                'title' => 'Punya Ide Kegiatan? Yuk, Wujudkan!',
                'description' => 'Buat event-mu sendiri dan ajak masyarakat Cilegon untuk ikut berpartisipasi dalam kegiatan yang kamu selenggarakan.',
            ],
            [
                'image' => 'images/slide4.jpeg',
                'alt' => 'Ilustrasi peserta mendaftar event dan menunjukkan Event Pass saat hadir',
                'title' => 'Jangan Cuma Lihat, Ikutan Juga!',
                'description' => 'Daftar event dengan mudah, dapatkan Event Pass, dan tunjukkan QR Code saat menghadiri kegiatan.',
            ],
            [
                'image' => 'images/slide5.jpeg',
                'alt' => 'Ilustrasi komunitas, penyelenggara, dan warga Cilegon berkumpul dan tumbuh bersama',
                'title' => 'Cilegon Lebih Hidup Kalau Kita Ngumpul!',
                'description' => 'Bersama komunitas, penyelenggara, dan masyarakat, mari ciptakan Cilegon yang lebih aktif dan penuh kegiatan.',
            ],
        ];
    }
}