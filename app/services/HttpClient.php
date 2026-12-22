<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * HTTP client minimal untuk kebutuhan OAuth (server-side).
 * - Verifikasi SSL aktif.
 * - Tanpa redirect otomatis.
 * - Timeout terbatas.
 */
final class HttpClient
{
    /**
     * @return array{status: int, body: string, cache_control: ?string}
     */
    public static function get(string $url, int $timeout = 10, array $headers = []): array
    {
        return self::request('GET', $url, null, $headers, $timeout);
    }

    /**
     * @param array<string, string> $data
     * @return array{status: int, body: string, cache_control: ?string}
     */
    public static function postForm(string $url, array $data, int $timeout = 10): array
    {
        return self::request(
            'POST',
            $url,
            http_build_query($data, '', '&', PHP_QUERY_RFC3986),
            ['Accept: application/json'],
            $timeout,
        );
    }

    /**
     * @param array<int, string> $headers
     * @return array{status: int, body: string, cache_control: ?string}
     */
    private static function request(string $method, string $url, ?string $body, array $headers, int $timeout): array
    {
        $timeout = max(3, $timeout);
        $headers[] = 'User-Agent: NGUMPULCILEGON/1.0';

        if ($body !== null) {
            $headers[] = 'Content-Type: application/x-www-form-urlencoded';
        }

        if (function_exists('curl_init')) {
            return self::viaCurl($method, $url, $body, $headers, $timeout);
        }

        return self::viaStream($method, $url, $body, $headers, $timeout);
    }

    /**
     * @param array<int, string> $headers
     * @return array{status: int, body: string, cache_control: ?string}
     */
    private static function viaCurl(string $method, string $url, ?string $body, array $headers, int $timeout): array
    {
        $responseHeaders = [];

        $handle = curl_init($url);

        if ($handle === false) {
            throw new RuntimeException('Tidak dapat menginisialisasi cURL.');
        }

        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => $timeout,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HEADERFUNCTION => static function ($curl, string $line) use (&$responseHeaders): int {
                $length = strlen($line);
                $parts = explode(':', $line, 2);

                if (count($parts) === 2) {
                    $responseHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
                }

                return $length;
            },
        ]);

        if ($body !== null) {
            curl_setopt($handle, CURLOPT_POSTFIELDS, $body);
        }

        $raw = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $error = curl_error($handle);

        curl_close($handle);

        if ($raw === false) {
            throw new RuntimeException('Permintaan HTTP gagal: ' . $error);
        }

        return [
            'status' => $status,
            'body' => (string) $raw,
            'cache_control' => $responseHeaders['cache-control'] ?? null,
        ];
    }

    /**
     * @param array<int, string> $headers
     * @return array{status: int, body: string, cache_control: ?string}
     */
    private static function viaStream(string $method, string $url, ?string $body, array $headers, int $timeout): array
    {
        $context = stream_context_create([
            'http' => [
                'method' => $method,
                'header' => implode("\r\n", $headers),
                'content' => $body ?? '',
                'timeout' => $timeout,
                'ignore_errors' => true,
                'follow_location' => 0,
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);

        $raw = @file_get_contents($url, false, $context);

        if ($raw === false) {
            throw new RuntimeException('Permintaan HTTP gagal.');
        }

        $status = 0;
        $cacheControl = null;

        foreach ($http_response_header ?? [] as $line) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $match) === 1) {
                $status = (int) $match[1];

                continue;
            }

            $parts = explode(':', $line, 2);

            if (count($parts) === 2 && strtolower(trim($parts[0])) === 'cache-control') {
                $cacheControl = trim($parts[1]);
            }
        }

        return [
            'status' => $status,
            'body' => (string) $raw,
            'cache_control' => $cacheControl,
        ];
    }
}
