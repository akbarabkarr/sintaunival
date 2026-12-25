<?php

declare(strict_types=1);

use App\Core\Application;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Env;
use App\Core\Request;
use App\Core\Session;

/**
 * Helper global. Dijaga tetap kecil dan tanpa efek samping.
 */

if (!function_exists('env')) {
    function env(string $key, mixed $default = null): mixed
    {
        return Env::get($key, $default);
    }
}

if (!function_exists('config')) {
    function config(string $key, mixed $default = null): mixed
    {
        return Application::config($key, $default);
    }
}

if (!function_exists('db')) {
    function db(): Database
    {
        return Database::instance();
    }
}

if (!function_exists('e')) {
    /**
     * Escape output HTML.
     */
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        if (preg_match('#^https?://#i', $path) === 1) {
            return $path;
        }

        $base = (string) config('app.url', '');

        if ($base === '') {
            $scheme = ($_SERVER['HTTPS'] ?? '') !== '' && strtolower((string) $_SERVER['HTTPS']) !== 'off'
                ? 'https'
                : 'http';
            $base = $scheme . '://' . (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        }

        $base = rtrim($base, '/');

        return $path === '' ? $base : $base . '/' . ltrim($path, '/');
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        $path = 'assets/' . ltrim($path, '/');
        $documentRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath((string) $_SERVER['DOCUMENT_ROOT']) : false;
        $publicRoot = defined('PUBLIC_PATH') ? realpath(PUBLIC_PATH) : false;

        // Saat server dijalankan dari akar proyek, aset berada di public/assets.
        // Saat document root sudah menunjuk public/, URL tetap /assets.
        if ($documentRoot !== false && $publicRoot !== false && $documentRoot !== $publicRoot) {
            $path = 'public/' . $path;
        }

        return url($path);
    }
}

if (!function_exists('storage_path')) {
    function storage_path(string $path = ''): string
    {
        return STORAGE_PATH . ($path !== '' ? '/' . ltrim($path, '/') : '');
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return Csrf::token();
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return Csrf::field();
    }
}

if (!function_exists('old')) {
    function old(string $key, mixed $default = ''): mixed
    {
        $old = Session::getFlash('_old', []);

        return is_array($old) && array_key_exists($key, $old) ? $old[$key] : $default;
    }
}

if (!function_exists('form_error')) {
    function form_error(string $field): ?string
    {
        $errors = Session::getFlash('_errors', []);

        return is_array($errors) && isset($errors[$field]) ? (string) $errors[$field] : null;
    }
}

if (!function_exists('has_error')) {
    function has_error(string $field): bool
    {
        return form_error($field) !== null;
    }
}

if (!function_exists('flash')) {
    function flash(string $key, mixed $default = null): mixed
    {
        return Session::getFlash($key, $default);
    }
}

if (!function_exists('current_user')) {
    /**
     * @return array<string, mixed>|null
     */
    function current_user(): ?array
    {
        return Auth::user();
    }
}

if (!function_exists('has_role')) {
    function has_role(string $slug): bool
    {
        return Auth::hasRole($slug);
    }
}

if (!function_exists('can')) {
    function can(string $permission): bool
    {
        return Auth::can($permission);
    }
}

if (!function_exists('primary_role')) {
    /**
     * @return array<string, mixed>|null
     */
    function primary_role(): ?array
    {
        return Auth::primaryRole();
    }
}

if (!function_exists('role_label')) {
    function role_label(?array $role = null): string
    {
        $role ??= primary_role();

        return $role !== null ? (string) ($role['nama'] ?? 'Pengguna') : 'Pengguna';
    }
}

if (!function_exists('current_path')) {
    function current_path(): string
    {
        return Request::instance()?->uri() ?? '/';
    }
}

if (!function_exists('is_active_path')) {
    function is_active_path(string $prefix): bool
    {
        $current = current_path();

        return $prefix === '/' ? $current === '/' : str_starts_with($current, $prefix);
    }
}

if (!function_exists('initials')) {
    function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $initials = '';

        foreach (array_slice($parts, 0, 2) as $part) {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return $initials !== '' ? $initials : '?';
    }
}

if (!function_exists('tanggal_indo')) {
    function tanggal_indo(?string $date, bool $withTime = false): string
    {
        if ($date === null || $date === '' || $date === '0000-00-00 00:00:00') {
            return '-';
        }

        $timestamp = strtotime($date);

        if ($timestamp === false) {
            return '-';
        }

        $bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $formatted = date('j', $timestamp) . ' ' . $bulan[(int) date('n', $timestamp)] . ' ' . date('Y', $timestamp);

        return $withTime ? $formatted . ', ' . date('H:i', $timestamp) . ' WIB' : $formatted;
    }
}

if (!function_exists('status_badge_class')) {
    function status_badge_class(string $status): string
    {
        return match ($status) {
            'aktif', 'diterima', 'disetujui', 'selesai', 'final', 'lulus' => 'ui-badge ui-badge-success',
            'diajukan', 'didaftarkan', 'dijadwalkan', 'menunggu', 'draft', 'revisi' => 'ui-badge ui-badge-warning',
            'ditolak', 'dibatalkan', 'nonaktif', 'tidak_aktif' => 'ui-badge ui-badge-danger',
            default => 'ui-badge ui-badge-neutral',
        };
    }
}

if (!function_exists('status_label')) {
    function status_label(string $status): string
    {
        return ucwords(str_replace(['_', '-'], ' ', $status));
    }
}

if (!function_exists('tanggal_valid')) {
    function tanggal_valid(?string $date): bool
    {
        return is_string($date) && $date !== '' && strtotime($date) !== false;
    }
}

if (!function_exists('format_bytes')) {
    function format_bytes(int $bytes, int $precision = 1): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $power = (int) min((int) floor(log($bytes, 1024)), count($units) - 1);
        $value = $bytes / (1024 ** $power);

        return number_format($value, $precision, ',', '.') . ' ' . $units[$power];
    }
}

if (!function_exists('persen')) {
    function persen(int|float $value, int|float $total): int
    {
        if ($total <= 0) {
            return 0;
        }

        return (int) max(0, min(100, round(($value / $total) * 100)));
    }
}

if (!function_exists('jenis_kelamin_label')) {
    function jenis_kelamin_label(?string $value): string
    {
        return match ($value) {
            'L' => 'Laki-laki',
            'P' => 'Perempuan',
            default => '-',
        };
    }
}
