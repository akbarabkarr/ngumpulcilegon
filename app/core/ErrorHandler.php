<?php

declare(strict_types=1);

namespace App\Core;

use ErrorException;
use Throwable;

/**
 * Error & exception handler terpusat.
 * Detail teknis hanya ditampilkan ketika APP_DEBUG=true.
 */
final class ErrorHandler
{
    private static bool $debug = false;

    public static function register(bool $debug): void
    {
        self::$debug = $debug;

        error_reporting(E_ALL);
        ini_set('display_errors', $debug ? '1' : '0');
        ini_set('log_errors', '0');

        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            if ((error_reporting() & $severity) === 0) {
                return false;
            }

            throw new ErrorException($message, 0, $severity, $file, $line);
        });

        set_exception_handler([self::class, 'handleException']);

        register_shutdown_function(static function (): void {
            $error = error_get_last();

            if ($error === null) {
                return;
            }

            if (!in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
                return;
            }

            self::handleException(
                new ErrorException($error['message'], 0, $error['type'], $error['file'], $error['line'])
            );
        });
    }

    public static function handleException(Throwable $exception): void
    {
        $status = $exception instanceof HttpException ? $exception->getStatusCode() : 500;

        Logger::error($exception->getMessage(), [
            'exception' => $exception::class,
            'status' => $status,
            'file' => $exception->getFile() . ':' . $exception->getLine(),
        ]);

        if (PHP_SAPI === 'cli') {
            fwrite(
                STDERR,
                sprintf(
                    "[%d] %s (%s:%d)\n",
                    $status,
                    $exception->getMessage(),
                    $exception->getFile(),
                    $exception->getLine(),
                )
            );

            exit(1);
        }

        if (self::wantsJson()) {
            self::sendJson($status, $exception);

            return;
        }

        self::sendHtml($status, $exception);
    }

    private static function wantsJson(): bool
    {
        $path = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
        $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));

        return str_starts_with($path, '/api') || str_contains($accept, 'application/json');
    }

    private static function sendJson(int $status, Throwable $exception): void
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=UTF-8');
        }

        $payload = [
            'error' => [
                'status' => $status,
                'message' => $status === 500 && !self::$debug
                    ? 'Terjadi kesalahan pada server.'
                    : $exception->getMessage(),
            ],
        ];

        if (self::$debug) {
            $payload['error']['exception'] = $exception::class;
            $payload['error']['file'] = $exception->getFile() . ':' . $exception->getLine();
        }

        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private static function sendHtml(int $status, Throwable $exception): void
    {
        $view = is_file(BASE_PATH . '/views/errors/' . $status . '.php')
            ? 'errors/' . $status
            : 'errors/500';

        $data = [
            'status' => $status,
            'title' => 'Kesalahan ' . $status,
            'message' => self::$debug || $status < 500
                ? $exception->getMessage()
                : 'Terjadi kesalahan pada server. Silakan coba lagi nanti.',
        ];

        try {
            $content = View::renderRaw($view, $data);
        } catch (Throwable) {
            $content = '<h1>Kesalahan ' . $status . '</h1><p>Terjadi kesalahan pada server.</p>';
        }

        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: text/html; charset=UTF-8');
        }

        echo $content;
    }
}
