<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * Kegagalan saat menyiapkan atau menyinkronkan akun pengguna.
 * Pesan exception aman ditampilkan ke pengguna.
 */
final class AuthException extends RuntimeException
{
}
