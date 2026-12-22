<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Validasi dan penyimpanan foto profil pengguna.
 *
 * Keamanan:
 * - Batas ukuran dari konfigurasi app.security.uploads.max_size.
 * - Format dibatasi JPEG, PNG, dan WebP (app.security.uploads.avatar_mimes).
 * - MIME dideteksi ulang dengan finfo (tidak memakai MIME kiriman browser).
 * - Pastikan file benar-benar gambar (getimagesize) dan MIME cocok.
 * - Nama file acak, ekstensi ditentukan dari MIME (bukan nama asli).
 * - File disimpan di public/uploads/avatars (dilindungi .htaccess upload).
 */
final class AvatarUploadService
{
    private const ALLOWED = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    private const MAX_DIMENSION = 8000;

    /**
     * @param array<string, mixed> $file Entri $_FILES untuk foto profil
     * @return array{ok: bool, path: ?string, error: ?string}
     */
    public function store(array $file): array
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

        if ($error === UPLOAD_ERR_NO_FILE) {
            return ['ok' => false, 'path' => null, 'error' => 'Pilih foto profil terlebih dahulu.'];
        }

        if (in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            return ['ok' => false, 'path' => null, 'error' => 'Ukuran foto profil melebihi batas yang diizinkan.'];
        }

        if ($error !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'path' => null, 'error' => 'Foto profil gagal diunggah. Silakan coba lagi.'];
        }

        $maxSize = (int) config('app.security.uploads.max_size', 2097152);
        $size = (int) ($file['size'] ?? 0);
        $tmp = (string) ($file['tmp_name'] ?? '');

        if ($size <= 0 || $size > $maxSize) {
            $limit = rtrim(rtrim(number_format($maxSize / 1048576, 2, ',', ''), '0'), ',');

            return [
                'ok' => false,
                'path' => null,
                'error' => 'Ukuran foto profil maksimal ' . $limit . ' MB.',
            ];
        }

        if ($tmp === '' || !is_file($tmp) || !is_uploaded_file($tmp)) {
            return ['ok' => false, 'path' => null, 'error' => 'File foto profil tidak valid.'];
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp) ?: '';
        $allowedMimes = $this->allowedMimes();

        if (!isset(self::ALLOWED[$mime]) || !in_array($mime, $allowedMimes, true)) {
            return ['ok' => false, 'path' => null, 'error' => 'Format foto profil harus JPG, PNG, atau WEBP.'];
        }

        $info = @getimagesize($tmp);

        if ($info === false || ($info['mime'] ?? '') !== $mime) {
            return ['ok' => false, 'path' => null, 'error' => 'File foto profil bukan gambar yang valid.'];
        }

        $width = (int) ($info[0] ?? 0);
        $height = (int) ($info[1] ?? 0);

        if ($width < 1 || $height < 1 || $width > self::MAX_DIMENSION || $height > self::MAX_DIMENSION) {
            return ['ok' => false, 'path' => null, 'error' => 'Dimensi foto profil tidak valid (maksimal 8000 x 8000 piksel).'];
        }

        $directory = $this->directory();

        if (!is_dir($directory) && !@mkdir($directory, 0775, true) && !is_dir($directory)) {
            return ['ok' => false, 'path' => null, 'error' => 'Folder upload foto profil tidak dapat dibuat.'];
        }

        if (!is_writable($directory)) {
            return ['ok' => false, 'path' => null, 'error' => 'Folder upload foto profil tidak dapat ditulis.'];
        }

        $filename = date('Ymd') . '-' . bin2hex(random_bytes(12)) . '.' . self::ALLOWED[$mime];
        $destination = $directory . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($tmp, $destination)) {
            return ['ok' => false, 'path' => null, 'error' => 'Foto profil gagal disimpan. Silakan coba lagi.'];
        }

        @chmod($destination, 0644);

        return ['ok' => true, 'path' => '/uploads/avatars/' . $filename, 'error' => null];
    }

    /**
     * Hapus foto profil lama hanya jika berada di folder uploads/avatars.
     */
    public function delete(?string $publicPath): void
    {
        $path = trim((string) $publicPath);

        if ($path === '' || !str_starts_with($path, '/uploads/avatars/')) {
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

    /**
     * @return array<int, string>
     */
    private function allowedMimes(): array
    {
        $configured = config('app.security.uploads.avatar_mimes');

        if (!is_array($configured) || $configured === []) {
            return array_keys(self::ALLOWED);
        }

        return array_values(array_intersect(
            array_map('strval', $configured),
            array_keys(self::ALLOWED),
        ));
    }

    private function directory(): string
    {
        return BASE_PATH . '/public/uploads/avatars';
    }
}
