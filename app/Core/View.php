<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;
use Throwable;

/**
 * Renderer view berbasis PHP murni.
 * Layout menerima seluruh data view ditambah variabel $content.
 */
final class View
{
    /**
     * @param array<string, mixed> $data
     */
    public static function render(string $view, array $data = [], ?string $layout = 'layouts/app'): string
    {
        $content = self::capture(self::resolve($view), $data);

        if ($layout === null) {
            return $content;
        }

        return self::capture(
            self::resolve($layout),
            array_merge($data, ['content' => $content])
        );
    }

    public static function exists(string $view): bool
    {
        return is_file(self::resolve($view));
    }

    private static function resolve(string $view): string
    {
        $file = APP_PATH . '/Views/' . str_replace('.', '/', $view) . '.php';

        if (!is_file($file)) {
            throw new RuntimeException('View tidak ditemukan: ' . $view);
        }

        return $file;
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function capture(string $file, array $data): string
    {
        extract($data, EXTR_SKIP);

        ob_start();

        try {
            require $file;
        } catch (Throwable $exception) {
            ob_end_clean();
            throw $exception;
        }

        return (string) ob_get_clean();
    }
}
