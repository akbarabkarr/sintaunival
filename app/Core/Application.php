<?php

declare(strict_types=1);

namespace App\Core;

use Throwable;

/**
 * Kernel aplikasi: memuat session, memeriksa CSRF, menjalankan router,
 * dan menangani exception secara terpusat.
 */
final class Application
{
    private static ?self $instance = null;

    /** @var array<string, mixed> */
    private array $config;

    /**
     * @param array<string, mixed> $config
     */
    public function __construct(array $config)
    {
        $this->config = $config;
        self::$instance = $this;
    }

    public static function instance(): self
    {
        if (self::$instance === null) {
            throw new \RuntimeException('Aplikasi belum diinisialisasi.');
        }

        return self::$instance;
    }

    public static function config(string $key, mixed $default = null): mixed
    {
        $config = self::$instance !== null ? self::$instance->config : [];

        foreach (explode('.', $key) as $segment) {
            if (!is_array($config) || !array_key_exists($segment, $config)) {
                return $default;
            }

            $config = $config[$segment];
        }

        return $config;
    }

    public function basePath(): string
    {
        return BASE_PATH;
    }

    public function run(): void
    {
        $this->applySecurityHeaders();

        $sessionConfig = $this->config['app']['session'] ?? [];
        Session::start(is_array($sessionConfig) ? $sessionConfig : []);

        $request = Request::capture();
        $router = new Router();

        /** @var callable(Router): void $registerRoutes */
        $registerRoutes = require APP_PATH . '/Config/routes.php';
        $registerRoutes($router);

        try {
            if (
                in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)
                && !Csrf::validate($request)
            ) {
                throw new HttpException(419, 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.');
            }

            $response = $router->dispatch($request);
        } catch (ValidationException $exception) {
            Session::flashInput($exception->input());
            Session::flash('_errors', $exception->errors());
            Session::flash('_error_message', 'Periksa kembali data yang Anda masukkan.');
            $response = Response::back(url('/'));
        } catch (Throwable $exception) {
            $response = ErrorHandler::response($exception, $request);
        }

        $response->send();
    }

    private function applySecurityHeaders(): void
    {
        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }

        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

        $https = ($_SERVER['HTTPS'] ?? '') !== '' && strtolower((string) $_SERVER['HTTPS']) !== 'off';

        if ($https) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }
}
