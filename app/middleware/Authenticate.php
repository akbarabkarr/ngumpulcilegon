<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Middleware;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use Closure;

/**
 * Wajib login. Pengguna anonim diarahkan ke Welcome Screen (route "/").
 * Endpoint API menerima 401 JSON.
 */
final class Authenticate implements Middleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::user() !== null) {
            return $next($request);
        }

        if ($request->wantsJson()) {
            return Response::json([
                'error' => [
                    'status' => 401,
                    'message' => 'Anda harus masuk terlebih dahulu.',
                ],
            ], 401);
        }

        if ($request->method === 'GET') {
            Session::put('url.intended', $request->path);
        }

        return redirect('/', 302);
    }
}
