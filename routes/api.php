<?php

declare(strict_types=1);

/**
 * Route API NGUMPULCILEGON.
 * Semua endpoint API mengembalikan JSON.
 *
 * @var App\Core\Router $router
 */

use App\Controllers\AdminDashboardController;
use App\Controllers\AuthController;
use App\Controllers\EventController;
use App\Controllers\HealthController;
use App\Core\Router;
use App\Middleware\Authenticate;
use App\Middleware\EnsureAdmin;
use App\Middleware\RateLimit;
use App\Middleware\VerifyCsrfToken;

$router->group(['prefix' => 'api'], function (Router $router): void {
    // Publik
    $router->get('/health', [HealthController::class, 'index']);

    // Wajib login
    $router->get('/me', [AuthController::class, 'me'], [Authenticate::class]);

    // Data event untuk peta dan pencarian (hanya event approved mendatang).
    $router->get('/events', [EventController::class, 'discover'], [Authenticate::class]);

    // Validasi lokasi event terhadap GeoJSON Kota Cilegon.
    $router->post('/event/validasi-lokasi', [EventController::class, 'validateLocation'], [
        Authenticate::class,
        VerifyCsrfToken::class,
        [RateLimit::class, ['max' => 60, 'window' => 60]],
    ]);

    // Deteksi kecamatan dari koordinat peta untuk formulir event.
    $router->post('/event/deteksi-kecamatan', [EventController::class, 'detectDistrict'], [
        Authenticate::class,
        VerifyCsrfToken::class,
        [RateLimit::class, ['max' => 120, 'window' => 60]],
    ]);

    // Wajib login + role admin
    $router->group(
        ['prefix' => 'admin', 'middleware' => [Authenticate::class, EnsureAdmin::class]],
        function (Router $router): void {
            $router->get('/overview', [AdminDashboardController::class, 'apiOverview']);
        }
    );
});
