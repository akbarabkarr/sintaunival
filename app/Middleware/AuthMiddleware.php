<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;
use App\Core\Middleware;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

/**
 * Membatasi akses hanya untuk pengguna yang sudah terautentikasi.
 */
final class AuthMiddleware implements Middleware
{
    public function handle(Request $request, callable $next, ?string $parameter = null): Response
    {
        if (!Auth::check()) {
            Session::put('_intended_path', $request->uri());
            Session::flash('_error_message', 'Silakan masuk terlebih dahulu untuk melanjutkan.');

            return Response::redirect(url('/login'));
        }

        return $next($request);
    }
}
