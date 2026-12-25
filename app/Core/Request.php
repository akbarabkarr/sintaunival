<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Abstraksi permintaan HTTP. Semua input dibaca melalui kelas ini
 * agar controller tidak bergantung langsung pada superglobal.
 */
final class Request
{
    private static ?self $instance = null;

    private string $method;

    private string $path;

    /** @var array<string, mixed> */
    private array $query;

    /** @var array<string, mixed> */
    private array $body;

    /** @var array<string, mixed> */
    private array $files;

    /** @var array<string, mixed> */
    private array $server;

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $body
     * @param array<string, mixed> $files
     * @param array<string, mixed> $server
     */
    private function __construct(
        string $method,
        string $path,
        array $query,
        array $body,
        array $files,
        array $server
    ) {
        $this->method = $method;
        $this->path = $path;
        $this->query = $query;
        $this->body = $body;
        $this->files = $files;
        $this->server = $server;
    }

    public static function capture(): self
    {
        $server = $_SERVER;
        $method = strtoupper((string) ($server['REQUEST_METHOD'] ?? 'GET'));

        $body = $_POST;
        $contentType = (string) ($server['CONTENT_TYPE'] ?? '');

        if (str_contains(strtolower($contentType), 'application/json')) {
            $decoded = json_decode((string) file_get_contents('php://input'), true);
            if (is_array($decoded)) {
                $body = array_replace($body, $decoded);
            }
        }

        // Method spoofing untuk form HTML (PUT/PATCH/DELETE).
        if ($method === 'POST' && isset($body['_method']) && is_string($body['_method'])) {
            $spoofed = strtoupper($body['_method']);
            if (in_array($spoofed, ['PUT', 'PATCH', 'DELETE'], true)) {
                $method = $spoofed;
            }
            unset($body['_method']);
        }

        $path = self::resolvePath($server);

        $request = new self(
            $method,
            $path,
            $_GET,
            $body,
            $_FILES,
            $server
        );

        self::$instance = $request;

        return $request;
    }

    private static function resolvePath(array $server): string
    {
        $path = (string) parse_url((string) ($server['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        $path = rawurldecode($path !== '' ? $path : '/');
        $path = str_replace("\0", '', $path);

        // Dukung instalasi pada subfolder bila APP_URL memuat path.
        $configuredPath = (string) parse_url((string) Application::config('app.url', ''), PHP_URL_PATH);

        if ($configuredPath !== '' && $configuredPath !== '/') {
            $configuredPath = rtrim($configuredPath, '/');

            if (str_starts_with($path, $configuredPath)) {
                $path = substr($path, strlen($configuredPath));
            }
        }

        $scriptName = str_replace('\\', '/', (string) ($server['SCRIPT_NAME'] ?? '/index.php'));
        $basePath = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');

        if ($basePath !== '' && $basePath !== '/' && str_starts_with($path, $basePath)) {
            $path = substr($path, strlen($basePath));
        }

        $path = '/' . trim($path, '/');

        return $path === '//' ? '/' : $path;
    }

    public static function instance(): ?self
    {
        return self::$instance;
    }

    public function method(): string
    {
        return $this->method;
    }

    public function isMethod(string $method): bool
    {
        return $this->method === strtoupper($method);
    }

    public function uri(): string
    {
        return $this->path;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $this->body)) {
            return $this->body[$key];
        }

        return $this->query[$key] ?? $default;
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return array_replace($this->query, $this->body);
    }

    public function has(string $key): bool
    {
        $value = $this->input($key);

        return $value !== null && $value !== '';
    }

    public function file(string $key): ?array
    {
        return isset($this->files[$key]) && is_array($this->files[$key]) ? $this->files[$key] : null;
    }

    public function header(string $name): ?string
    {
        $normalized = strtoupper(str_replace('-', '_', $name));
        $value = $this->server['HTTP_' . $normalized] ?? null;

        if ($value === null && in_array($normalized, ['CONTENT_TYPE', 'CONTENT_LENGTH'], true)) {
            $value = $this->server[$normalized] ?? null;
        }

        return is_string($value) ? $value : null;
    }

    public function ip(): string
    {
        return (string) ($this->server['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    public function userAgent(): string
    {
        return (string) ($this->server['HTTP_USER_AGENT'] ?? '');
    }

    public function isAjax(): bool
    {
        return strtolower((string) $this->header('X-Requested-With')) === 'xmlhttprequest';
    }

    public function wantsJson(): bool
    {
        $accept = strtolower((string) $this->header('Accept'));

        return $this->isAjax() || str_contains($accept, 'application/json');
    }
}
