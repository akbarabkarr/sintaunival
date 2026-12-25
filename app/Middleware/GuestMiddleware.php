<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Middleware;
use App\Core\Request;
use App\Core\Response;

/**
 * Halaman tamu (login) diarahkan ke dasbor bila sudah masuk.
 */
final class GuestMiddleware implements Middleware
{
    public function handle(Request $request, callable $next, ?string $parameter = null): Response
    {
        if (Auth::check()) {
            return Response::redirect(url('/dashboard'));
        }

        return $next($request);
    }
}
