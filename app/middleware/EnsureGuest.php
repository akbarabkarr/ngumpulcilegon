<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Middleware;
use App\Core\Request;
use App\Core\Response;
use Closure;

/**
 * Hanya untuk pengguna yang belum login (mis. Welcome Screen).
 * Pengguna yang sudah login diarahkan ke halaman awal pengguna (/peta).
 */
final class EnsureGuest implements Middleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user !== null) {
            return redirect(Auth::homePath($user), 302);
        }

        return $next($request);
    }
}
