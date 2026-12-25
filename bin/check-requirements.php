<?php

declare(strict_types=1);

/**
 * Pemeriksaan kesiapan server shared hosting.
 * Jalankan dari akar proyek: php bin/check-requirements.php
 */

$root = dirname(__DIR__);
$failed = 0;
$warnings = 0;

function line(string $status, string $label, string $detail = ''): void
{
    $badge = match ($status) {
        'ok' => 'OK  ',
        'warn' => 'WARN',
        default => 'FAIL',
    };

    echo '[' . $badge . '] ' . $label . ($detail !== '' ? ' - ' . $detail : '') . PHP_EOL;
}

function check(bool $condition, string $label, string $detail = ''): void
{
    global $failed;

    if ($condition) {
        line('ok', $label, $detail);
        return;
    }

    $failed++;
    line('fail', $label, $detail);
}

function warn(bool $condition, string $label, string $detail = ''): void
{
    global $warnings;

    if ($condition) {
        line('ok', $label, $detail);
        return;
    }

    $warnings++;
    line('warn', $label, $detail);
}

echo "SINTA WEB - pemeriksaan lingkungan" . PHP_EOL;
echo str_repeat('=', 48) . PHP_EOL;

check(PHP_VERSION_ID >= 80200, 'PHP 8.2+', PHP_VERSION);

foreach (['pdo', 'pdo_mysql', 'mbstring', 'fileinfo', 'json', 'session'] as $extension) {
    check(extension_loaded($extension), 'Ekstensi ' . $extension);
}

$envFile = $root . '/.env';
check(is_file($envFile), 'Berkas .env tersedia', $envFile);

if (is_file($envFile)) {
    $env = (string) file_get_contents($envFile);
    check(stripos($env, 'APP_DEBUG=false') !== false, 'APP_DEBUG=false untuk produksi');
    check(!str_contains(strtolower($env), 'db_password=password'), 'DB_PASSWORD bukan nilai contoh');
    check(preg_match('/^APP_URL=https:\/\//mi', $env) === 1, 'APP_URL menggunakan HTTPS');
}

foreach (['storage/logs', 'storage/framework/throttle', 'storage/uploads'] as $directory) {
    $path = $root . '/' . $directory;
    check(is_dir($path), 'Direktori ' . $directory, $path);
    check(is_dir($path) && is_writable($path), 'Direktori dapat ditulis', $path);
}

check(is_file($root . '/public/.htaccess'), 'public/.htaccess tersedia');
check(is_file($root . '/public/index.php'), 'Front controller tersedia');

warn(is_file($root . '/storage/logs/.gitkeep') || is_writable($root . '/storage/logs'), 'Log tersedia');

echo str_repeat('-', 48) . PHP_EOL;
echo 'Gagal: ' . $failed . ' | Peringatan: ' . $warnings . PHP_EOL;

exit($failed > 0 ? 1 : 0);
