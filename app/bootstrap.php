<?php

declare(strict_types=1);

/**
 * Bootstrap NGUMPULCILEGON.
 *
 * Urutan inisialisasi:
 * 1. Autoloader PSR-4 sederhana (App\ -> app/).
 * 2. Muat environment dari .env.
 * 3. Muat helper global.
 * 4. Muat konfigurasi.
 * 5. Set timezone aplikasi.
 * 6. Daftarkan error handler.
 */

define('BASE_PATH', dirname(__DIR__));

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';

    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $segments = explode('\\', $relative);

    // Direktori fisik memakai huruf kecil: app/core, app/controllers, dst.
    $segments[0] = strtolower($segments[0]);

    $path = BASE_PATH . '/app/' . implode('/', $segments) . '.php';

    if (is_file($path)) {
        require $path;
    }
});

App\Core\Env::load(BASE_PATH . '/.env');

require BASE_PATH . '/app/helpers/functions.php';

App\Core\Config::load(BASE_PATH . '/app/config');

date_default_timezone_set((string) App\Core\Config::get('app.timezone', 'Asia/Jakarta'));

App\Core\ErrorHandler::register((bool) App\Core\Config::get('app.debug', false));
