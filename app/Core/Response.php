<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Representasi respons HTTP yang dikirim sekali di akhir siklus permintaan.
 */
final class Response
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        private string $body = '',
        private int $status = 200,
        private array $headers = []
    ) {
    }

    /**
     * @param array<string, string> $headers
     */
    public static function html(string $body, int $status = 200, array $headers = []): self
    {
        return new self($body, $status, $headers + ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    public static function json(mixed $data, int $status = 200): self
    {
        $payload = json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
        );

        return new self($payload !== false ? $payload : '{}', $status, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
    }

    public static function redirect(string $location, int $status = 302): self
    {
        return new self('', $status, ['Location' => $location]);
    }

    public static function download(string $absolutePath, string $filename, string $mime = 'application/octet-stream'): self
    {
        $body = @file_get_contents($absolutePath);

        if ($body === false) {
            throw new HttpException(404, 'Berkas tidak ditemukan.');
        }

        $safeName = str_replace(['"', "\r", "\n"], '', basename($filename));
        $encoded = rawurlencode($filename);

        return new self($body, 200, [
            'Content-Type' => $mime,
            'Content-Length' => (string) strlen($body),
            'Content-Disposition' => 'attachment; filename="' . $safeName . '"; filename*=UTF-8\'\'' . $encoded,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public static function csv(string $body, string $filename): self
    {
        $safeName = str_replace(['"', "\r", "\n"], '', basename($filename));
        $encoded = rawurlencode($filename);

        return new self($body, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Length' => (string) strlen($body),
            'Content-Disposition' => 'attachment; filename="' . $safeName . '"; filename*=UTF-8\'\'' . $encoded,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public static function back(string $fallback): self
    {
        $referer = (string) ($_SERVER['HTTP_REFERER'] ?? '');

        if ($referer !== '') {
            $host = (string) parse_url($referer, PHP_URL_HOST);
            $port = parse_url($referer, PHP_URL_PORT);
            $hostWithPort = $host !== '' ? $host . ($port !== null ? ':' . $port : '') : '';

            if ($hostWithPort !== '' && $hostWithPort === (string) ($_SERVER['HTTP_HOST'] ?? '')) {
                return self::redirect($referer);
            }
        }

        return self::redirect($fallback);
    }

    public function withHeader(string $name, string $value): self
    {
        $clone = clone $this;
        $clone->headers[$name] = $value;

        return $clone;
    }

    public function status(): int
    {
        return $this->status;
    }

    public function body(): string
    {
        return $this->body;
    }

    public function send(): void
    {
        if (PHP_SAPI !== 'cli' && !headers_sent()) {
            http_response_code($this->status);

            foreach ($this->headers as $name => $value) {
                header($name . ': ' . $value);
            }
        }

        if (PHP_SAPI !== 'cli') {
            echo $this->body;
        }
    }
}
