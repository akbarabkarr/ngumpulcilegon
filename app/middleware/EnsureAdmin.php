<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Logger;
use App\Core\Middleware;
use App\Core\Request;
use App\Core\Response;
use Closure;

/**
 * Wajib login dengan role database "admin".
 * Role selalu diperiksa ulang dari database di server.
 */
final class EnsureAdmin implements Middleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user === null) {
            if ($request->wantsJson()) {
                return Response::json([
                    'error' => [
                        'status' => 401,
                        'message' => 'Anda harus masuk terlebih dahulu.',
                    ],
                ], 401);
            }

            return redirect('/', 302);
        }

        if (!Auth::isAdmin()) {
            Logger::warning('Akses area admin ditolak.', [
                'user_id' => (int) ($user['id'] ?? 0),
                'role' => (string) ($user['role'] ?? ''),
                'method' => $request->method,
                'path' => $request->path,
            ]);

            if ($request->wantsJson()) {
                return Response::json([
                    'error' => [
                        'status' => 403,
                        'message' => 'Anda tidak memiliki akses ke halaman ini.',
                    ],
                ], 403);
            }

            abort(403);
        }

        return $next($request);
    }
}
