<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Perlindungan CSRF berbasis token per session.
 */
final class Csrf
{
    public static function token(): string
    {
        $token = $_SESSION['_csrf_token'] ?? null;

        if (!is_string($token) || strlen($token) < 32) {
            $token = bin2hex(random_bytes(32));
            $_SESSION['_csrf_token'] = $token;
        }

        return $token;
    }

    public static function regenerate(): void
    {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_token" value="' . e(self::token()) . '">';
    }

    public static function validate(Request $request): bool
    {
        $token = $request->input('_token');

        if (!is_string($token) || $token === '') {
            $token = $request->header('X-CSRF-TOKEN');
        }

        if (!is_string($token) || $token === '') {
            return false;
        }

        return hash_equals(self::token(), $token);
    }
}
