<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * Validasi dan penyimpanan bukti pendukung (verifikasi penyelenggara & laporan).
 *
 * Keamanan:
 * - Hanya JPG, PNG, WEBP, atau PDF sesuai konfigurasi app.security.uploads.evidence_mimes.
 * - MIME dideteksi ulang dengan finfo, bukan dari browser.
 * - Gambar diverifikasi getimagesize; PDF diverifikasi tanda tangan %PDF-.
 * - Ukuran mengikuti app.security.uploads.max_size.
 * - Nama file acak, ekstensi ditentukan server.
 * - Disimpan di storage/private/evidence/{verification|reports}, di luar web root.
 * - Hanya admin yang dapat membuka berkas melalui rute /admin/bukti/{folder}/{file}.
 */
final class EvidenceUploadService
{
    private const ALLOWED = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
    ];

    private const FOLDERS = ['verification', 'reports', 'community_verification', 'umkm_verification'];

    private const MAX_DIMENSION = 8000;

    /**
     * @param array<string, mixed>|null $file Entri $_FILES
     * @return array{ok: bool, path: ?string, error: ?string}
     */
    public function store(?array $file, string $folder, bool $required = false): array
    {
        if ($folder === '' || !in_array($folder, self::FOLDERS, true)) {
            return ['ok' => false, 'path' => null, 'error' => 'Tujuan penyimpanan bukti tidak valid.'];
        }

        if ($file === null || !isset($file['error']) || (int) $file['error'] === UPLOAD_ERR_NO_FILE) {
            if ($required) {
                return ['ok' => false, 'path' => null, 'error' => 'Bukti pendukung wajib diunggah.'];
            }

            return ['ok' => true, 'path' => null, 'error' => null];
        }

        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

        if (in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            return ['ok' => false, 'path' => null, 'error' => 'Ukuran bukti melebihi batas yang diizinkan.'];
        }

        if ($error !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'path' => null, 'error' => 'Bukti gagal diunggah. Silakan coba lagi.'];
        }

        $maxSize = (int) config('app.security.uploads.max_size', 2097152);
        $size = (int) ($file['size'] ?? 0);
        $tmp = (string) ($file['tmp_name'] ?? '');

        if ($size <= 0 || $size > $maxSize) {
            $limit = rtrim(rtrim(number_format($maxSize / 1048576, 2, ',', ''), '0'), ',');

            return [
                'ok' => false,
                'path' => null,
                'error' => 'Ukuran bukti maksimal ' . $limit . ' MB.',
            ];
        }

        if ($tmp === '' || !is_file($tmp) || !is_uploaded_file($tmp)) {
            return ['ok' => false, 'path' => null, 'error' => 'File bukti tidak valid.'];
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp) ?: '';
        $allowedMimes = $this->allowedMimes();

        if (!isset(self::ALLOWED[$mime]) || !in_array($mime, $allowedMimes, true)) {
            return ['ok' => false, 'path' => null, 'error' => 'Format bukti harus JPG, PNG, WEBP, atau PDF.'];
        }

        if ($mime === 'application/pdf') {
            $handle = @fopen($tmp, 'rb');
            $head = $handle !== false ? (string) fread($handle, 5) : '';

            if ($handle !== false) {
                fclose($handle);
            }

            if ($head !== '%PDF-') {
                return ['ok' => false, 'path' => null, 'error' => 'File PDF bukti tidak valid.'];
            }
        } else {
            $info = @getimagesize($tmp);

            if ($info === false || ($info['mime'] ?? '') !== $mime) {
                return ['ok' => false, 'path' => null, 'error' => 'File bukti bukan gambar yang valid.'];
            }

            $width = (int) ($info[0] ?? 0);
            $height = (int) ($info[1] ?? 0);

            if ($width < 1 || $height < 1 || $width > self::MAX_DIMENSION || $height > self::MAX_DIMENSION) {
                return ['ok' => false, 'path' => null, 'error' => 'Dimensi gambar bukti tidak valid (maksimal 8000 x 8000 piksel).'];
            }
        }

        $directory = $this->directory($folder);

        if (!is_dir($directory) && !@mkdir($directory, 0775, true) && !is_dir($directory)) {
            return ['ok' => false, 'path' => null, 'error' => 'Folder unggahan bukti tidak dapat dibuat.'];
        }

        if (!is_writable($directory)) {
            return ['ok' => false, 'path' => null, 'error' => 'Folder unggahan bukti tidak dapat ditulis.'];
        }

        $filename = date('Ymd') . '-' . bin2hex(random_bytes(12)) . '.' . self::ALLOWED[$mime];
        $destination = $directory . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($tmp, $destination)) {
            return ['ok' => false, 'path' => null, 'error' => 'Bukti gagal disimpan. Silakan coba lagi.'];
        }

        @chmod($destination, 0644);

        return ['ok' => true, 'path' => '/uploads/' . $folder . '/' . $filename, 'error' => null];
    }

    /**
     * Hapus bukti hanya jika berada di folder unggahan yang sesuai.
     */
    public function delete(?string $publicPath, string $folder): void
    {
        if (!in_array($folder, self::FOLDERS, true)) {
            return;
        }

        $path = trim((string) $publicPath);
        $prefix = '/uploads/' . $folder . '/';

        if ($path === '' || !str_starts_with($path, $prefix)) {
            return;
        }

        $filename = basename($path);

        if ($filename === '' || $filename === '.' || $filename === '..') {
            return;
        }

        foreach ($this->legacyDirectories($folder) as $baseDirectory) {
            $directory = realpath($baseDirectory);
            $target = realpath($baseDirectory . DIRECTORY_SEPARATOR . $filename);

            if ($directory === false || $target === false) {
                continue;
            }

            if (str_starts_with($target, $directory . DIRECTORY_SEPARATOR) && is_file($target)) {
                @unlink($target);
            }
        }
    }

    /**
     * @return array<int, string>
     */
    private function allowedMimes(): array
    {
        $configured = config('app.security.uploads.evidence_mimes');

        if (!is_array($configured) || $configured === []) {
            return array_keys(self::ALLOWED);
        }

        return array_values(array_intersect(
            array_map('strval', $configured),
            array_keys(self::ALLOWED),
        ));
    }

    private function directory(string $folder): string
    {
        return BASE_PATH . '/storage/private/evidence/' . $folder;
    }

    /**
     * Folder lama di public/uploads untuk berkas yang diunggah sebelum pemindahan.
     *
     * @return array<int, string>
     */
    private function legacyDirectories(string $folder): array
    {
        return [
            $this->directory($folder),
            BASE_PATH . '/public/uploads/' . $folder,
        ];
    }
}
