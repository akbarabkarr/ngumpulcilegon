<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;

/**
 * Menyajikan bukti laporan/verifikasi untuk admin saja.
 *
 * Berkas baru tersimpan di storage/private/evidence, berkas lama masih
 * dicari di public/uploads sebagai fallback. Nama berkas dan folder
 * divalidasi ketat untuk mencegah path traversal.
 */
final class AdminEvidenceController extends Controller
{
    private const FOLDERS = ['verification', 'reports', 'community_verification', 'umkm_verification'];

    private const MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
    ];

    private const MAX_BYTES = 10485760;

    public function show(Request $request, string $folder, string $filename): Response
    {
        $folder = strtolower(trim($folder));
        $filename = trim($filename);

        if (!in_array($folder, self::FOLDERS, true)
            || $filename === ''
            || $filename !== basename($filename)
            || str_contains($filename, '..')
            || preg_match('/^[A-Za-z0-9._-]{1,120}$/', $filename) !== 1) {
            abort(404);
        }

        $path = $this->resolveFile($folder, $filename);

        if ($path === null) {
            abort(404);
        }

        $size = @filesize($path);

        if ($size === false || $size < 1 || $size > self::MAX_BYTES) {
            abort(404);
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path) ?: '';

        if (!isset(self::MIMES[$mime])) {
            abort(404);
        }

        $content = @file_get_contents($path);

        if ($content === false) {
            abort(404);
        }

        return new Response($content, 200, [
            'Content-Type' => $mime,
            'Content-Length' => (string) strlen($content),
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function resolveFile(string $folder, string $filename): ?string
    {
        $candidates = [
            BASE_PATH . '/storage/private/evidence/' . $folder . '/' . $filename,
            BASE_PATH . '/public/uploads/' . $folder . '/' . $filename,
        ];

        foreach ($candidates as $candidate) {
            $base = realpath(dirname($candidate));
            $target = realpath($candidate);

            if ($base === false || $target === false) {
                continue;
            }

            if (str_starts_with($target, $base . DIRECTORY_SEPARATOR) && is_file($target)) {
                return $target;
            }
        }

        return null;
    }
}
