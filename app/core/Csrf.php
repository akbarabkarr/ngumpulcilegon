<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Perlindungan CSRF berbasis token session.
 */
final class Csrf
{
    private const TOKEN_KEY = '_csrf_token';

    public static function token(): string
    {
        $token = Session::get(self::TOKEN_KEY);

        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            Session::put(self::TOKEN_KEY, $token);
        }

        return $token;
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_token" value="'
            . htmlspecialchars(self::token(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '">';
    }

    public static function verify(?string $token): bool
    {
        $expected = Session::get(self::TOKEN_KEY);

        return is_string($token)
            && is_string($expected)
            && $expected !== ''
            && hash_equals($expected, $token);
    }

    public static function rotate(): void
    {
        Session::forget(self::TOKEN_KEY);
    }
}
