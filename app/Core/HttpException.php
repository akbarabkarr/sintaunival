<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Exception yang merepresentasikan kesalahan HTTP (404, 403, 419, dan sebagainya).
 */
final class HttpException extends RuntimeException
{
    public function __construct(
        private readonly int $statusCode,
        string $message = ''
    ) {
        parent::__construct($message !== '' ? $message : self::defaultMessage($statusCode));
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public static function defaultMessage(int $statusCode): string
    {
        return match ($statusCode) {
            400 => 'Permintaan tidak dapat diproses.',
            401 => 'Anda harus masuk terlebih dahulu.',
            403 => 'Anda tidak memiliki hak akses untuk halaman ini.',
            404 => 'Halaman yang Anda cari tidak ditemukan.',
            405 => 'Metode permintaan tidak didukung.',
            419 => 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.',
            429 => 'Terlalu banyak permintaan. Silakan coba beberapa saat lagi.',
            default => 'Terjadi kesalahan pada server.',
        };
    }
}
