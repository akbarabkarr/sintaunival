<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Manajemen session: cookie aman, regenerasi berkala, batas idle,
 * serta penyimpanan flash message dan input lama.
 */
final class Session
{
    public static function start(array $config = []): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $secure = self::isSecure();

        session_name((string) ($config['name'] ?? 'sinta_session'));
        session_set_cookie_params([
            'lifetime' => (int) ($config['lifetime'] ?? 0),
            'path' => '/',
            'domain' => '',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.gc_maxlifetime', (string) max(1440, (int) ($config['idle_timeout'] ?? 7200)));

        session_start();

        $idleTimeout = (int) ($config['idle_timeout'] ?? 7200);
        $lastActivity = (int) ($_SESSION['_last_activity'] ?? 0);

        if ($lastActivity > 0 && (time() - $lastActivity) > $idleTimeout) {
            self::destroy();
            session_start();
        }

        $_SESSION['_last_activity'] = time();

        $regenerateEvery = (int) ($config['regenerate_every'] ?? 1800);
        $createdAt = (int) ($_SESSION['_created_at'] ?? 0);

        if ($createdAt === 0) {
            $_SESSION['_created_at'] = time();
        } elseif ((time() - $createdAt) > $regenerateEvery) {
            session_regenerate_id(true);
            $_SESSION['_created_at'] = time();
        }

        // Flash dari permintaan sebelumnya dipindahkan ke slot baca.
        $_SESSION['_flash_old'] = is_array($_SESSION['_flash_new'] ?? null) ? $_SESSION['_flash_new'] : [];
        $_SESSION['_flash_new'] = [];
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function put(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function flash(string $key, mixed $value): void
    {
        $_SESSION['_flash_new'][$key] = $value;
    }

    public static function getFlash(string $key, mixed $default = null): mixed
    {
        return $_SESSION['_flash_old'][$key] ?? $default;
    }

    /**
     * @param array<string, mixed> $input
     */
    public static function flashInput(array $input): void
    {
        unset($input['password'], $input['password_confirmation'], $input['current_password'], $input['_token']);

        self::flash('_old', $input);
    }

    public static function regenerate(): void
    {
        session_regenerate_id(true);
        $_SESSION['_created_at'] = time();
    }

    public static function destroy(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies') !== '0') {
            $params = session_get_cookie_params();

            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    private static function isSecure(): bool
    {
        $https = $_SERVER['HTTPS'] ?? '';

        return ($https !== '' && strtolower((string) $https) !== 'off')
            || (string) ($_SERVER['SERVER_PORT'] ?? '') === '443'
            || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    }
}
