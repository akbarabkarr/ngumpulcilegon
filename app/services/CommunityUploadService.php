<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Validasi dan penyimpanan logo/cover komunitas.
 *
 * Keamanan:
 * - Ukuran mengikuti app.security.uploads.max_size.
 * - MIME dideteksi ulang dengan finfo dan dicocokkan dengan getimagesize.
 * - Nama file acak, ekstensi ditentukan dari MIME.
 * - Disimpan di public/uploads/communities/{logo|cover} dengan .htaccess tanpa eksekusi skrip.
 */
final class CommunityUploadService
{
    private const ALLOWED = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private const TYPES = ['logo', 'cover'];

    private const MAX_DIMENSION = 8000;

    /**
     * @param array<string, mixed>|null $file
     * @return array{ok: bool, path: ?string, error: ?string}
     */
    public function store(?array $file, string $type, string $label, bool $required = false): array
    {
        if (!in_array($type, self::TYPES, true)) {
            return ['ok' => false, 'path' => null, 'error' => 'Jenis unggahan komunitas tidak valid.'];
        }

        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

        if ($file === null || $error === UPLOAD_ERR_NO_FILE) {
            if ($required) {
                return ['ok' => false, 'path' => null, 'error' => $label . ' wajib diunggah.'];
            }

            return ['ok' => true, 'path' => null, 'error' => null];
        }

        if (in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            return ['ok' => false, 'path' => null, 'error' => 'Ukuran ' . $label . ' melebihi batas yang diizinkan.'];
        }

        if ($error !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'path' => null, 'error' => $label . ' gagal diunggah. Silakan coba lagi.'];
        }

        $maxSize = (int) config('app.security.uploads.max_size', 2097152);
        $size = (int) ($file['size'] ?? 0);
        $tmp = (string) ($file['tmp_name'] ?? '');

        if ($size <= 0 || $size > $maxSize) {
            $limit = rtrim(rtrim(number_format($maxSize / 1048576, 2, ',', ''), '0'), ',');

            return ['ok' => false, 'path' => null, 'error' => 'Ukuran ' . $label . ' maksimal ' . $limit . ' MB.'];
        }

        if ($tmp === '' || !is_file($tmp) || !is_uploaded_file($tmp)) {
            return ['ok' => false, 'path' => null, 'error' => 'File ' . $label . ' tidak valid.'];
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp) ?: '';

        if (!isset(self::ALLOWED[$mime])) {
            return ['ok' => false, 'path' => null, 'error' => 'Format ' . $label . ' harus JPG, PNG, atau WEBP.'];
        }

        $info = @getimagesize($tmp);

        if ($info === false || ($info['mime'] ?? '') !== $mime) {
            return ['ok' => false, 'path' => null, 'error' => 'File ' . $label . ' bukan gambar yang valid.'];
        }

        $width = (int) ($info[0] ?? 0);
        $height = (int) ($info[1] ?? 0);

        if ($width < 1 || $height < 1 || $width > self::MAX_DIMENSION || $height > self::MAX_DIMENSION) {
            return ['ok' => false, 'path' => null, 'error' => 'Dimensi ' . $label . ' tidak valid (maksimal 8000 x 8000 piksel).'];
        }

        $directory = $this->directory($type);

        if (!is_dir($directory) && !@mkdir($directory, 0775, true) && !is_dir($directory)) {
            return ['ok' => false, 'path' => null, 'error' => 'Folder unggahan ' . $label . ' tidak dapat dibuat.'];
        }

        if (!is_writable($directory)) {
            return ['ok' => false, 'path' => null, 'error' => 'Folder unggahan ' . $label . ' tidak dapat ditulis.'];
        }

        $filename = date('Ymd') . '-' . bin2hex(random_bytes(12)) . '.' . self::ALLOWED[$mime];
        $destination = $directory . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($tmp, $destination)) {
            return ['ok' => false, 'path' => null, 'error' => $label . ' gagal disimpan. Silakan coba lagi.'];
        }

        @chmod($destination, 0644);

        return ['ok' => true, 'path' => '/uploads/communities/' . $type . '/' . $filename, 'error' => null];
    }

    public function delete(?string $publicPath, string $type): void
    {
        if (!in_array($type, self::TYPES, true)) {
            return;
        }

        $path = trim((string) $publicPath);
        $prefix = '/uploads/communities/' . $type . '/';

        if ($path === '' || !str_starts_with($path, $prefix)) {
            return;
        }

        $filename = basename($path);

        if ($filename === '' || $filename === '.' || $filename === '..') {
            return;
        }

        $directory = realpath($this->directory($type));
        $target = realpath($this->directory($type) . DIRECTORY_SEPARATOR . $filename);

        if ($directory === false || $target === false) {
            return;
        }

        if (str_starts_with($target, $directory . DIRECTORY_SEPARATOR) && is_file($target)) {
            @unlink($target);
        }
    }

    private function directory(string $type): string
    {
        return BASE_PATH . '/public/uploads/communities/' . $type;
    }
}
