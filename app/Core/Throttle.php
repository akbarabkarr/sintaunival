<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Pembatas percobaan berbasis berkas (cocok untuk shared hosting
 * tanpa Redis/Memcached). Digunakan untuk membatasi percobaan login.
 */
final class Throttle
{
    public static function tooManyAttempts(string $key, int $maxAttempts = 5, int $decayMinutes = 60): bool
    {
        $data = self::read($key);

        if ($data === null) {
            return false;
        }

        if ((int) $data['reset_at'] <= time()) {
            self::clear($key);

            return false;
        }

        return (int) $data['attempts'] >= $maxAttempts;
    }

    public static function attempts(string $key): int
    {
        $data = self::read($key);

        return $data !== null ? (int) $data['attempts'] : 0;
    }

    public static function availableIn(string $key): int
    {
        $data = self::read($key);

        return $data !== null ? max(0, (int) $data['reset_at'] - time()) : 0;
    }

    public static function hit(string $key, int $decayMinutes = 60): void
    {
        $data = self::read($key);
        $now = time();

        if ($data === null || (int) $data['reset_at'] <= $now) {
            $data = ['attempts' => 0, 'reset_at' => $now + ($decayMinutes * 60)];
        }

        $data['attempts'] = (int) $data['attempts'] + 1;

        self::write($key, $data);
    }

    public static function clear(string $key): void
    {
        $path = self::path($key);

        if (is_file($path)) {
            @unlink($path);
        }
    }

    /**
     * @return array{attempts: int, reset_at: int}|null
     */
    private static function read(string $key): ?array
    {
        $path = self::path($key);

        if (!is_file($path)) {
            return null;
        }

        $contents = @file_get_contents($path);

        if ($contents === false || $contents === '') {
            return null;
        }

        $data = json_decode($contents, true);

        if (!is_array($data) || !isset($data['attempts'], $data['reset_at'])) {
            return null;
        }

        return ['attempts' => (int) $data['attempts'], 'reset_at' => (int) $data['reset_at']];
    }

    /**
     * @param array{attempts: int, reset_at: int} $data
     */
    private static function write(string $key, array $data): void
    {
        $directory = STORAGE_PATH . '/framework/throttle';

        if (!is_dir($directory)) {
            @mkdir($directory, 0755, true);
        }

        @file_put_contents(
            self::path($key),
            json_encode($data),
            LOCK_EX
        );
    }

    private static function path(string $key): string
    {
        return STORAGE_PATH . '/framework/throttle/' . sha1($key) . '.json';
    }
}
