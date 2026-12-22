<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * Kegagalan pada alur OAuth Google.
 * Pesan exception aman ditampilkan ke pengguna; detail teknis dicatat di log.
 */
final class OAuthException extends RuntimeException
{
}
