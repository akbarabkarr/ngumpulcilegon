<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Validasi dan penyimpanan foto tempat Cilegon Places.
 *
 * Aturan keamanan sama dengan PosterUploadService:
 * - MIME dideteksi dengan finfo, dicek ulang dengan getimagesize.
 * - Nama file acak, ekstensi mengikuti MIME.
 * - Disimpan di public/uploads/places.
 */
final class PlaceImageUploadService
{
    private const ALLOWED = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private const MAX_DIMENSION = 8000;

    /**
     * @param array<string, mixed> $file Entri $_FILES untuk satu gambar
     * @return array{ok: bool, path: ?string, error: ?string}
     */
    public function store(array $file): array
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

        if ($error === UPLOAD_ERR_NO_FILE) {
            return ['ok' => true, 'path' => null, 'error' => null];
        }

        if (in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            return ['ok' => false, 'path' => null, 'error' => 'Ukuran foto melebihi batas yang diizinkan.'];
        }

        if ($error !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'path' => null, 'error' => 'Foto gagal diunggah. Silakan coba lagi.'];
        }

        $maxSize = (int) config('app.security.uploads.max_size', 2097152);
        $size = (int) ($file['size'] ?? 0);
        $tmp = (string) ($file['tmp_name'] ?? '');

        if ($size <= 0 || $size > $maxSize) {
            $limit = rtrim(rtrim(number_format($maxSize / 1048576, 2, ',', ''), '0'), ',');

            return ['ok' => false, 'path' => null, 'error' => 'Ukuran foto maksimal ' . $limit . ' MB.'];
        }

        if ($tmp === '' || !is_file($tmp) || !is_uploaded_file($tmp)) {
            return ['ok' => false, 'path' => null, 'error' => 'File foto tidak valid.'];
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp) ?: '';

        if (!isset(self::ALLOWED[$mime])) {
            return ['ok' => false, 'path' => null, 'error' => 'Format foto harus JPG, PNG, atau WEBP.'];
        }

        $info = @getimagesize($tmp);

        if ($info === false || ($info['mime'] ?? '') !== $mime) {
            return ['ok' => false, 'path' => null, 'error' => 'File foto bukan gambar yang valid.'];
        }

        $width = (int) ($info[0] ?? 0);
        $height = (int) ($info[1] ?? 0);

        if ($width < 1 || $height < 1 || $width > self::MAX_DIMENSION || $height > self::MAX_DIMENSION) {
            return ['ok' => false, 'path' => null, 'error' => 'Dimensi foto tidak valid (maksimal 8000 x 8000 piksel).'];
        }

        $directory = $this->directory();

        if (!is_dir($directory) && !@mkdir($directory, 0775, true) && !is_dir($directory)) {
            return ['ok' => false, 'path' => null, 'error' => 'Folder upload foto tidak dapat dibuat.'];
        }

        if (!is_writable($directory)) {
            return ['ok' => false, 'path' => null, 'error' => 'Folder upload foto tidak dapat ditulis.'];
        }

        $filename = date('Ymd') . '-' . bin2hex(random_bytes(12)) . '.' . self::ALLOWED[$mime];
        $destination = $directory . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($tmp, $destination)) {
            return ['ok' => false, 'path' => null, 'error' => 'Foto gagal disimpan. Silakan coba lagi.'];
        }

        @chmod($destination, 0644);

        return ['ok' => true, 'path' => '/uploads/places/' . $filename, 'error' => null];
    }

    /**
     * Simpan beberapa foto galeri (input multiple gallery[]).
     *
     * @param array<string, mixed> $entry Entri $_FILES dengan array nama
     * @return array{paths: array<int, string>, error: ?string}
     */
    public function storeMany(array $entry, int $maxFiles = 4): array
    {
        $paths = [];
        $names = is_array($entry['name'] ?? null) ? $entry['name'] : [];
        $count = count($names);

        if ($count === 0) {
            return ['paths' => [], 'error' => null];
        }

        if ($count > $maxFiles) {
            return ['paths' => [], 'error' => 'Maksimal ' . $maxFiles . ' foto galeri tambahan.'];
        }

        for ($i = 0; $i < $count; $i++) {
            $file = [
                'name' => $names[$i] ?? '',
                'type' => is_array($entry['type'] ?? null) ? ($entry['type'][$i] ?? '') : '',
                'tmp_name' => is_array($entry['tmp_name'] ?? null) ? ($entry['tmp_name'][$i] ?? '') : '',
                'error' => is_array($entry['error'] ?? null) ? ($entry['error'][$i] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE,
                'size' => is_array($entry['size'] ?? null) ? ($entry['size'][$i] ?? 0) : 0,
            ];

            if ((int) $file['error'] === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            $result = $this->store($file);

            if (!$result['ok']) {
                return ['paths' => [], 'error' => (string) $result['error']];
            }

            if ($result['path'] !== null) {
                $paths[] = $result['path'];
            }
        }

        return ['paths' => $paths, 'error' => null];
    }

    public function delete(?string $publicPath): void
    {
        $path = trim((string) $publicPath);

        if ($path === '' || !str_starts_with($path, '/uploads/places/')) {
            return;
        }

        $filename = basename($path);

        if ($filename === '' || $filename === '.' || $filename === '..') {
            return;
        }

        $directory = realpath($this->directory());
        $target = realpath($this->directory() . DIRECTORY_SEPARATOR . $filename);

        if ($directory === false || $target === false) {
            return;
        }

        if (str_starts_with($target, $directory . DIRECTORY_SEPARATOR) && is_file($target)) {
            @unlink($target);
        }
    }

    private function directory(): string
    {
        return BASE_PATH . '/public/uploads/places';
    }
}
