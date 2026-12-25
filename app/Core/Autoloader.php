<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Autoloader sederhana bergaya PSR-4.
 * Namespace App\ dipetakan langsung ke direktori /app.
 */
final class Autoloader
{
    private const PREFIX = 'App\\';

    private static string $baseDirectory = '';

    public static function register(string $baseDirectory): void
    {
        self::$baseDirectory = rtrim($baseDirectory, '/\\');
        spl_autoload_register([self::class, 'load']);
    }

    public static function load(string $class): void
    {
        if (!str_starts_with($class, self::PREFIX)) {
            return;
        }

        $relative = substr($class, strlen(self::PREFIX));
        $file = self::$baseDirectory . '/' . str_replace('\\', '/', $relative) . '.php';

        if (is_file($file)) {
            require $file;
        }
    }
}
