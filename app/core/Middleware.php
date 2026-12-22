<?php

declare(strict_types=1);

namespace App\Core;

use Closure;

/**
 * Kontrak middleware aplikasi.
 */
interface Middleware
{
    public function handle(Request $request, Closure $next): Response;
}
