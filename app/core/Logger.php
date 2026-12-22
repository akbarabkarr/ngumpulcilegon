<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Logger file sederhana dengan rotasi harian.
 */
final class Logger
{
    private const LEVELS = ['debug' => 0, 'info' => 1, 'warning' => 2, 'error' => 3];

    public static function debug(string $message, array $context = []): void
    {
        self::log('debug', $message, $context);
    }

    public static function info(string $message, array $context = []): void
    {
        self::log('info', $message, $context);
    }

    public static function warning(string $message, array $context = []): void
    {
        self::log('warning', $message, $context);
    }

    public static function error(string $message, array $context = []): void
    {
        self::log('error', $message, $context);
    }

    public static function log(string $level, string $message, array $context = []): void
    {
        $level = strtolower($level);

        $minimum = strtolower((string) Config::get('app.logging.level', 'warning'));

        if ((self::LEVELS[$level] ?? 0) < (self::LEVELS[$minimum] ?? 2)) {
            return;
        }

        $directory = BASE_PATH . '/storage/logs';

        if (!is_dir($directory)) {
            @mkdir($directory, 0775, true);
        }

        $contextJson = $context === []
            ? ''
            : ' ' . json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $line = sprintf(
            "[%s] %s: %s%s%s",
            gmdate('Y-m-d H:i:s'),
            strtoupper($level),
            $message,
            $contextJson,
            PHP_EOL
        );

        @file_put_contents(
            $directory . '/app-' . gmdate('Y-m-d') . '.log',
            $line,
            FILE_APPEND | LOCK_EX
        );
    }
}
