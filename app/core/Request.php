<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Representasi request HTTP yang sudah dinormalisasi.
 */
final class Request
{
    /** @var array<string, mixed> */
    private array $attributes = [];

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $body
     * @param array<string, mixed> $files
     * @param array<string, string> $headers
     */
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        private readonly array $query,
        private readonly array $body,
        private readonly array $files,
        private readonly array $headers,
        public readonly string $ip,
        public readonly string $userAgent,
    ) {
    }

    public static function capture(): self
    {
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = (string) (parse_url($uri, PHP_URL_PATH) ?: '/');
        $path = rawurldecode($path);

        // Tolak path dengan karakter kontrol atau backslash (cegah header/path injection).
        if (preg_match('/[\x00-\x1F\x7F\\\\]/', $path) === 1) {
            throw new HttpException(400, 'Permintaan tidak valid.');
        }

        $path = preg_replace('#/+#', '/', $path) ?: '/';

        // Dukung instalasi pada subdirektori. Pada PHP built-in server tanpa router,
        // SCRIPT_NAME dapat berisi URI yang diminta (termasuk ekstensi berkas),
        // sehingga hanya nama skrip .php yang boleh dianggap sebagai direktori dasar.
        $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));

        if (str_ends_with(strtolower($scriptName), '.php')) {
            $scriptDir = dirname($scriptName);

            if ($scriptDir !== '/' && $scriptDir !== '.' && str_starts_with($path, $scriptDir)) {
                $path = substr($path, strlen($scriptDir)) ?: '/';
            }
        }

        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        $contentType = (string) ($_SERVER['CONTENT_TYPE'] ?? '');
        $body = $_POST;

        if (stripos($contentType, 'application/json') !== false) {
            $raw = file_get_contents('php://input') ?: '';
            $decoded = json_decode($raw, true);
            $body = is_array($decoded) ? $decoded : [];
        }

        $headers = [];

        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $headers[str_replace('_', '-', strtolower(substr($key, 5)))] = (string) $value;
            }
        }

        if (isset($_SERVER['CONTENT_TYPE'])) {
            $headers['content-type'] = (string) $_SERVER['CONTENT_TYPE'];
        }

        if (isset($_SERVER['CONTENT_LENGTH'])) {
            $headers['content-length'] = (string) $_SERVER['CONTENT_LENGTH'];
        }

        return new self(
            $method,
            $path,
            $_GET,
            $body,
            $_FILES,
            $headers,
            (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'),
            (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''),
        );
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $this->query[$key] ?? $default;
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return array_merge($this->query, $this->body);
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->body) || array_key_exists($key, $this->query);
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    /**
     * @return array<string, mixed>
     */
    public function files(): array
    {
        return $this->files;
    }

    public function header(string $name, ?string $default = null): ?string
    {
        return $this->headers[strtolower($name)] ?? $default;
    }

    public function isJson(): bool
    {
        return str_contains(strtolower((string) $this->header('content-type', '')), 'application/json');
    }

    public function wantsJson(): bool
    {
        return str_starts_with($this->path, '/api')
            || str_contains(strtolower((string) $this->header('accept', '')), 'application/json');
    }

    public function setAttribute(string $key, mixed $value): void
    {
        $this->attributes[$key] = $value;
    }

    public function attribute(string $key, mixed $default = null): mixed
    {
        return $this->attributes[$key] ?? $default;
    }
}
