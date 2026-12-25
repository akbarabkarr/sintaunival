<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\HttpException;
use App\Core\Middleware;
use App\Core\Request;
use App\Core\Response;

/**
 * Membatasi rute berdasarkan slug role, misalnya ":admin".
 * Parameter dapat berisi beberapa role dipisahkan koma.
 */
final class RoleMiddleware implements Middleware
{
    public function handle(Request $request, callable $next, ?string $parameter = null): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return Response::redirect(url('/login'));
        }

        $roles = $parameter !== null
            ? array_values(array_filter(array_map('trim', explode(',', $parameter))))
            : [];

        if ($roles === []) {
            return $next($request);
        }

        $userRoles = array_map(
            static fn (array $role): string => (string) $role['slug'],
            $user['roles'] ?? []
        );

        if (array_intersect($roles, $userRoles) === []) {
            throw new HttpException(403, 'Anda tidak memiliki hak akses ke halaman ini.');
        }

        return $next($request);
    }
}
