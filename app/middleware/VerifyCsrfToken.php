<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Csrf;
use App\Core\Middleware;
use App\Core\Request;
use App\Core\Response;
use Closure;

/**
 * Verifikasi token CSRF untuk request yang mengubah data.
 * Token dibaca dari field _token atau header X-CSRF-TOKEN.
 */
final class VerifyCsrfToken implements Middleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return $next($request);
        }

        $token = $request->input('_token') ?? $request->header('x-csrf-token');

        if (!is_string($token) || !Csrf::verify($token)) {
            if ($request->wantsJson()) {
                return Response::json([
                    'error' => [
                        'status' => 419,
                        'message' => 'Sesi keamanan telah kedaluwarsa. Silakan coba lagi.',
                    ],
                ], 419);
            }

            abort(419);
        }

        return $next($request);
    }
}
