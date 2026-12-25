<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\HttpException;
use App\Core\Middleware;
use App\Core\Request;
use App\Core\Response;

/**
 * Membatasi rute berdasarkan permission pada Config/rbac.php.
 * Contoh: PermissionMiddleware::class . ':master-data.manage'
 */
final class PermissionMiddleware implements Middleware
{
    public function handle(Request $request, callable $next, ?string $parameter = null): Response
    {
        if (!Auth::check()) {
            return Response::redirect(url('/login'));
        }

        if ($parameter === null || $parameter === '' || !Auth::can($parameter)) {
            throw new HttpException(403, 'Anda tidak memiliki kewenangan untuk mengakses halaman ini.');
        }

        return $next($request);
    }
}
