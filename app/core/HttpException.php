<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Exception yang membawa status HTTP.
 */
final class HttpException extends RuntimeException
{
    public function __construct(private readonly int $statusCode, string $message = '')
    {
        parent::__construct($message !== '' ? $message : self::defaultMessage($statusCode));
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    private static function defaultMessage(int $status): string
    {
        return match ($status) {
            400 => 'Permintaan tidak valid.',
            401 => 'Anda harus masuk terlebih dahulu.',
            403 => 'Anda tidak memiliki akses ke halaman ini.',
            404 => 'Halaman tidak ditemukan.',
            405 => 'Metode permintaan tidak diizinkan.',
            419 => 'Sesi keamanan telah kedaluwarsa. Silakan coba lagi.',
            429 => 'Terlalu banyak permintaan. Silakan coba beberapa saat lagi.',
            default => 'Terjadi kesalahan pada server.',
        };
    }
}
