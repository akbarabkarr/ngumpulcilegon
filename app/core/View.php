<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;
use Throwable;

/**
 * Render view PHP sederhana dengan dukungan layout.
 */
final class View
{
    /**
     * @param array<string, mixed> $data
     */
    public static function render(
        string $view,
        array $data = [],
        ?string $layout = 'layouts/app',
        int $status = 200,
    ): Response {
        $content = self::renderRaw($view, $data);

        if ($layout !== null) {
            $content = self::renderRaw($layout, array_merge($data, ['content' => $content]));
        }

        return Response::html($content, $status);
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function renderRaw(string $view, array $data = []): string
    {
        $file = BASE_PATH . '/views/' . str_replace('.', '/', $view) . '.php';

        if (!is_file($file)) {
            throw new RuntimeException('View tidak ditemukan: ' . $view);
        }

        extract($data, EXTR_SKIP);

        ob_start();

        try {
            require $file;
        } catch (Throwable $exception) {
            ob_end_clean();

            throw $exception;
        }

        return (string) ob_get_clean();
    }
}
