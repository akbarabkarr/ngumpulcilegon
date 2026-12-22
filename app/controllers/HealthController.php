<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;

/**
 * Endpoint health check API.
 */
final class HealthController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->json([
            'status' => 'ok',
            'application' => config('app.name'),
            'time' => now_utc()->format(DATE_ATOM),
        ])->withHeader('Cache-Control', 'no-store');
    }
}
