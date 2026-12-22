<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Middleware;
use App\Core\Request;
use App\Core\Response;
use Closure;

/**
 * Rate limiting sederhana berbasis file (sliding window).
 *
 * Contoh pemakaian pada route:
 * [RateLimit::class, ['max' => 10, 'window' => 60]]
 */
final class RateLimit implements Middleware
{
    /** @param array{max?: int, window?: int, key?: string} $options */
    public function __construct(private readonly array $options = [])
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $max = max(1, (int) ($this->options['max'] ?? config('app.security.rate_limit.max', 60)));
        $window = max(1, (int) ($this->options['window'] ?? config('app.security.rate_limit.window', 60)));

        $key = (string) ($this->options['key'] ?? ($request->ip . '|' . $request->method . '|' . $request->path));

        $directory = BASE_PATH . '/storage/cache/ratelimit';

        if (!is_dir($directory)) {
            @mkdir($directory, 0775, true);
        }

        $file = $directory . '/' . hash('sha256', $key) . '.json';

        $now = time();
        $hits = [];

        if (is_file($file)) {
            $decoded = json_decode((string) file_get_contents($file), true);
            $hits = is_array($decoded) ? array_map('intval', $decoded) : [];
        }

        $hits = array_values(array_filter($hits, static fn (int $timestamp): bool => $timestamp > $now - $window));

        if (count($hits) >= $max) {
            $retryAfter = max(1, $window - ($now - min($hits)));

            return Response::json([
                'error' => [
                    'status' => 429,
                    'message' => 'Terlalu banyak permintaan. Silakan coba beberapa saat lagi.',
                ],
            ], 429)->withHeader('Retry-After', (string) $retryAfter);
        }

        $hits[] = $now;

        @file_put_contents($file, json_encode($hits), LOCK_EX);

        return $next($request);
    }
}
