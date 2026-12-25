<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Kontrak middleware. Parameter opsional berasal dari definisi
 * rute, misalnya RoleMiddleware::class . ':admin'.
 */
interface Middleware
{
    public function handle(Request $request, callable $next, ?string $parameter = null): Response;
}
