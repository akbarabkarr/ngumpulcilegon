<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Registry konfigurasi aplikasi.
 * Setiap file di app/config/*.php menjadi satu grup konfigurasi.
 */
final class Config
{
    /** @var array<string, mixed> */
    private static array $items = [];

    public static function load(string $directory): void
    {
        $files = glob(rtrim($directory, '/\\') . '/*.php') ?: [];

        foreach ($files as $file) {
            $key = basename($file, '.php');
            $config = require $file;

            self::$items[$key] = is_array($config) ? $config : [];
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = self::$items;

        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }

            $value = $value[$segment];
        }

        return $value;
    }

    /**
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        return self::$items;
    }
}
