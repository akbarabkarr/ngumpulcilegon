<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Response;
use App\Core\View;

/**
 * Base controller: helper response agar controller tetap ringkas.
 */
abstract class Controller
{
    /**
     * @param array<string, mixed> $data
     */
    protected function view(
        string $view,
        array $data = [],
        ?string $layout = 'layouts/app',
        int $status = 200,
    ): Response {
        return View::render($view, $data, $layout, $status);
    }

    protected function json(mixed $data, int $status = 200): Response
    {
        return Response::json($data, $status);
    }

    protected function redirect(string $path, int $status = 302): Response
    {
        return redirect($path, $status);
    }
}
