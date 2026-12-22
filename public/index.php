<?php

declare(strict_types=1);

/**
 * Front controller NGUMPULCILEGON.
 * Seluruh request publik masuk melalui file ini.
 */

use App\Core\Application;

// Router PHP built-in server: file statis di public/ dilayani langsung.
if (PHP_SAPI === 'cli-server') {
    $requestPath = rawurldecode((string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/'));

    if ($requestPath !== '/' && !str_contains($requestPath, "\0") && preg_match('#(^|/)\.#', $requestPath) !== 1) {
        $publicRoot = realpath(__DIR__);
        $staticFile = realpath(__DIR__ . '/' . ltrim($requestPath, '/'));

        if (
            $publicRoot !== false
            && $staticFile !== false
            && is_file($staticFile)
            && str_starts_with($staticFile, $publicRoot . DIRECTORY_SEPARATOR)
        ) {
            return false;
        }
    }
}

require dirname(__DIR__) . '/app/bootstrap.php';

Application::boot(BASE_PATH)->run();
