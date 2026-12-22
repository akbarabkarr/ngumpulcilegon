<?php

declare(strict_types=1);

namespace App\Core;

use Throwable;

/**
 * Kernel aplikasi: bootstrap route, session, dispatch, dan pengiriman response.
 */
final class Application
{
    public readonly Router $router;

    private function __construct()
    {
        $this->router = new Router();
    }

    public static function boot(string $basePath): self
    {
        $app = new self();

        $app->router->addGlobalMiddleware(SecurityHeaders::class);

        $router = $app->router;

        require $basePath . '/routes/web.php';
        require $basePath . '/routes/api.php';

        return $app;
    }

    public function run(): void
    {
        Session::start();

        try {
            $response = $this->router->dispatch(Request::capture());
        } catch (Throwable $exception) {
            ErrorHandler::handleException($exception);

            return;
        }

        $response->send();
    }
}
