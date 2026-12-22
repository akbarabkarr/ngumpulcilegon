<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Response;

/**
 * Base controller untuk halaman pengguna yang sudah login.
 * Semua halaman memakai layout pengguna (top navigation + bottom navigation mobile).
 */
abstract class UserController extends Controller
{
    /**
     * @param array<string, mixed> $data
     */
    protected function page(string $view, string $activeNav, array $data = [], int $status = 200): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        return $this->view(
            $view,
            array_merge([
                'user' => $user,
                'activeNav' => $activeNav,
            ], $data),
            'layouts/user',
            $status,
        );
    }
}
