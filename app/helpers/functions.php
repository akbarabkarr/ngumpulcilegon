<?php

declare(strict_types=1);

use App\Core\Auth;
use App\Core\Config;
use App\Core\Csrf;
use App\Core\Env;
use App\Core\HttpException;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;

/**
 * Helper global NGUMPULCILEGON.
 */

if (!function_exists('env')) {
    function env(string $key, mixed $default = null): mixed
    {
        return Env::get($key, $default);
    }
}

if (!function_exists('config')) {
    function config(string $key, mixed $default = null): mixed
    {
        return Config::get($key, $default);
    }
}

if (!function_exists('e')) {
    /**
     * Escape output untuk mencegah XSS.
     */
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        $base = rtrim((string) config('app.url', ''), '/');

        if ($path === '') {
            return $base . '/';
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return $base . '/' . ltrim($path, '/');
    }
}

if (!function_exists('evidence_url')) {
    /**
     * URL admin untuk membuka bukti laporan/verifikasi secara terautentikasi.
     */
    function evidence_url(?string $path): string
    {
        $path = trim((string) $path);

        if (preg_match('#^/?(?:uploads/)?(verification|reports|community_verification|umkm_verification)/([A-Za-z0-9._-]+)$#', $path, $matches) !== 1) {
            return '';
        }

        $filename = $matches[2];

        if (str_contains($filename, '..')) {
            return '';
        }

        return url('/admin/bukti/' . $matches[1] . '/' . rawurlencode($filename));
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        return url('assets/' . ltrim($path, '/'));
    }
}

if (!function_exists('redirect')) {
    function redirect(string $path, int $status = 302): Response
    {
        return Response::redirect(url($path), $status);
    }
}

if (!function_exists('abort')) {
    function abort(int $status, string $message = ''): never
    {
        throw new HttpException($status, $message);
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return Csrf::token();
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return Csrf::field();
    }
}

if (!function_exists('method_field')) {
    function method_field(string $method): string
    {
        return '<input type="hidden" name="_method" value="' . e(strtoupper($method)) . '">';
    }
}

if (!function_exists('old')) {
    function old(string $key, mixed $default = null): mixed
    {
        $old = Session::flashGet('_old', []);

        return is_array($old) && array_key_exists($key, $old) ? $old[$key] : $default;
    }
}

if (!function_exists('flash')) {
    function flash(string $key, mixed $default = null): mixed
    {
        return Session::flashGet($key, $default);
    }
}

if (!function_exists('render_component')) {
    /**
     * Render komponen UI dari views/components.
     *
     * @param array<string, mixed> $data
     */
    function render_component(string $name, array $data = []): string
    {
        return View::renderRaw('components.' . $name, $data);
    }
}

if (!function_exists('auth_user')) {
    /**
     * @return array<string, mixed>|null
     */
    function auth_user(): ?array
    {
        return Auth::user();
    }
}

if (!function_exists('is_admin')) {
    function is_admin(): bool
    {
        return Auth::isAdmin();
    }
}

if (!function_exists('now_utc')) {
    function now_utc(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }
}

if (!function_exists('to_jakarta')) {
    /**
     * Konversi waktu UTC dari database ke Asia/Jakarta untuk tampilan.
     */
    function to_jakarta(?string $utcDateTime, string $format = 'd M Y, H:i'): string
    {
        if ($utcDateTime === null || $utcDateTime === '') {
            return '-';
        }

        try {
            $date = new DateTimeImmutable($utcDateTime, new DateTimeZone('UTC'));
        } catch (Exception) {
            return '-';
        }

        return $date
            ->setTimezone(new DateTimeZone((string) config('app.display_timezone', 'Asia/Jakarta')))
            ->format($format);
    }
}

if (!function_exists('bulan_indonesia')) {
    /**
     * Nama bulan dalam bahasa Indonesia (1–12).
     */
    function bulan_indonesia(int $month): string
    {
        $months = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        return $months[$month] ?? '';
    }
}

if (!function_exists('tanggal_indonesia')) {
    /**
     * Format tanggal dari database (UTC) menjadi tanggal Indonesia (WIB).
     * Contoh: "19 Desember 2026" atau "19 Desember 2026, 14.30 WIB".
     */
    function tanggal_indonesia(?string $utcDateTime, bool $withTime = false): string
    {
        if ($utcDateTime === null || $utcDateTime === '') {
            return '-';
        }

        try {
            $date = new DateTimeImmutable($utcDateTime, new DateTimeZone('UTC'));
        } catch (Exception) {
            return '-';
        }

        $date = $date->setTimezone(new DateTimeZone((string) config('app.display_timezone', 'Asia/Jakarta')));
        $text = $date->format('j') . ' ' . bulan_indonesia((int) $date->format('n')) . ' ' . $date->format('Y');

        if ($withTime) {
            $text .= ', ' . $date->format('H.i') . ' WIB';
        }

        return $text;
    }
}

if (!function_exists('bulan_tahun_indonesia')) {
    /**
     * Format bulan dan tahun dari database (UTC), mis. "Desember 2026".
     */
    function bulan_tahun_indonesia(?string $utcDateTime): string
    {
        if ($utcDateTime === null || $utcDateTime === '') {
            return '-';
        }

        try {
            $date = new DateTimeImmutable($utcDateTime, new DateTimeZone('UTC'));
        } catch (Exception) {
            return '-';
        }

        $date = $date->setTimezone(new DateTimeZone((string) config('app.display_timezone', 'Asia/Jakarta')));

        return bulan_indonesia((int) $date->format('n')) . ' ' . $date->format('Y');
    }
}
