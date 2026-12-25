<?php

declare(strict_types=1);

namespace App\Core;

use ErrorException;
use Throwable;

/**
 * Penanganan error terpusat: konversi error PHP, logging,
 * dan penampilan halaman error yang aman.
 */
final class ErrorHandler
{
    private static bool $debug = false;

    public static function register(bool $debug = false): void
    {
        self::$debug = $debug;

        error_reporting(E_ALL);
        ini_set('display_errors', '0');
        ini_set('log_errors', '1');

        set_error_handler([self::class, 'handleError']);
        set_exception_handler([self::class, 'handleUncaught']);
        register_shutdown_function([self::class, 'handleShutdown']);
    }

    public static function handleError(int $severity, string $message, string $file = '', int $line = 0): bool
    {
        if ((error_reporting() & $severity) === 0) {
            return false;
        }

        throw new ErrorException($message, 0, $severity, $file, $line);
    }

    public static function handleUncaught(Throwable $exception): void
    {
        self::response($exception, Request::instance())->send();
    }

    public static function handleShutdown(): void
    {
        $error = error_get_last();

        if ($error === null || !in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            return;
        }

        Logger::error('Fatal error', [
            'message' => $error['message'],
            'file' => $error['file'],
            'line' => $error['line'],
        ]);

        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=UTF-8');
            echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>Kesalahan Server</title></head>'
                . '<body style="font-family:system-ui,sans-serif;display:grid;place-items:center;min-height:100vh;margin:0;background:#f8fafc;color:#0f172a">'
                . '<div style="text-align:center;max-width:28rem;padding:2rem">'
                . '<h1 style="font-size:1.5rem;margin:0 0 .75rem">Terjadi kesalahan pada server</h1>'
                . '<p style="color:#64748b;margin:0">Silakan coba beberapa saat lagi.</p>'
                . '</div></body></html>';
        }
    }

    public static function response(Throwable $exception, ?Request $request = null): Response
    {
        $status = $exception instanceof HttpException ? $exception->getStatusCode() : 500;

        Logger::error($exception->getMessage(), [
            'type' => $exception::class,
            'status' => $status,
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'uri' => $request?->uri(),
            'ip' => $request?->ip(),
        ]);

        $wantsJson = $request !== null && ($request->wantsJson() || $request->isAjax());

        if ($wantsJson) {
            $message = ($status >= 500 && !self::$debug)
                ? 'Terjadi kesalahan pada server.'
                : $exception->getMessage();

            return Response::json(['success' => false, 'message' => $message], $status);
        }

        $message = $status >= 500 && !self::$debug
            ? 'Terjadi kesalahan pada server. Silakan coba beberapa saat lagi.'
            : $exception->getMessage();

        $view = 'errors/' . $status;

        if (!View::exists($view)) {
            $view = 'errors/500';
        }

        try {
            $html = View::render($view, [
                'judul' => $status . ' - ' . HttpException::defaultMessage($status),
                'pesan' => $message,
                'status' => $status,
                'debug' => self::$debug,
                'exception' => self::$debug ? $exception : null,
            ], 'layouts/error');
        } catch (Throwable $renderError) {
            Logger::error('Gagal merender halaman error', ['message' => $renderError->getMessage()]);
            $html = '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>Error ' . $status . '</title></head>'
                . '<body style="font-family:system-ui,sans-serif;padding:3rem;text-align:center">'
                . '<h1>' . $status . '</h1><p>' . e($message) . '</p></body></html>';
        }

        return Response::html($html, $status);
    }
}
