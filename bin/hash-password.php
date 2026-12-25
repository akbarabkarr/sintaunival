<?php

declare(strict_types=1);

/**
 * Pembuat hash kata sandi untuk pembuatan/reset akun melalui database.
 *
 * Penggunaan:
 *   php bin/hash-password.php "KataSandiBaru"
 */

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$password = $argv[1] ?? null;

if (!is_string($password) || strlen($password) < 8) {
    fwrite(STDERR, "Penggunaan: php bin/hash-password.php \"kata-sandi\"\n");
    fwrite(STDERR, "Kata sandi minimal 8 karakter.\n");
    exit(1);
}

$algorithm = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;

echo password_hash($password, $algorithm), PHP_EOL;
