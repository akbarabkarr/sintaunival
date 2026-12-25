<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\User;

/**
 * Autentikasi berbasis session dengan password hashing bawaan PHP.
 */
final class Auth
{
    /** @var array<string, mixed>|null */
    private static ?array $user = null;

    private static bool $resolved = false;

    public static function attempt(string $login, string $password): bool
    {
        $model = new User();

        // Satu identitas dapat cocok dengan beberapa akun. Kata sandi
        // yang benar dan kesesuaian identitas-role menentukan akun.
        foreach ($model->findAllByLogin($login) as $user) {
            if (!password_verify($password, (string) $user['password'])) {
                continue;
            }

            if ((int) $user['is_active'] !== 1 || !self::loginIdentityAllowed($user)) {
                continue;
            }

            if (password_needs_rehash((string) $user['password'], self::algorithm())) {
                $model->update((int) $user['id'], [
                    'password' => password_hash($password, self::algorithm()),
                ]);
            }

            $fresh = $model->findWithRoles((int) $user['id']);

            if ($fresh === null) {
                continue;
            }

            self::login($fresh);
            $model->update((int) $fresh['id'], ['last_login_at' => date('Y-m-d H:i:s')]);

            return true;
        }

        return false;
    }

    /**
     * Login hanya dengan email (semua role) atau NIM (mahasiswa).
     * NIDN tetap identitas akademik dosen dan bukan identitas login.
     *
     * @param array<string, mixed> $user
     */
    private static function loginIdentityAllowed(array $user): bool
    {
        if ((int) ($user['matched_email'] ?? 0) === 1) {
            return true;
        }

        $roles = array_filter(explode(',', (string) ($user['role_slugs'] ?? '')));

        return (int) ($user['matched_nim'] ?? 0) === 1 && in_array('mahasiswa', $roles, true);
    }

    /**
     * @param array<string, mixed> $user
     */
    public static function login(array $user): void
    {
        Session::regenerate();
        Csrf::regenerate();

        $_SESSION['auth_id'] = (int) $user['id'];

        unset($user['password']);
        $user['roles'] = $user['roles'] ?? (new User())->rolesFor((int) $user['id']);

        self::$user = $user;
        self::$resolved = true;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function user(): ?array
    {
        if (self::$resolved) {
            return self::$user;
        }

        self::$resolved = true;

        $id = (int) ($_SESSION['auth_id'] ?? 0);

        if ($id <= 0) {
            return null;
        }

        $user = (new User())->findWithRoles($id);

        if ($user === null || (int) $user['is_active'] !== 1) {
            return null;
        }

        unset($user['password']);
        self::$user = $user;

        return self::$user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function guest(): bool
    {
        return !self::check();
    }

    public static function id(): ?int
    {
        $user = self::user();

        return $user !== null ? (int) $user['id'] : null;
    }

    public static function hasRole(string $slug): bool
    {
        $user = self::user();

        if ($user === null) {
            return false;
        }

        foreach ($user['roles'] ?? [] as $role) {
            if (($role['slug'] ?? null) === $slug) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<int, string> $roles
     */
    public static function hasAnyRole(array $roles): bool
    {
        return array_intersect($roles, self::roleSlugs()) !== [];
    }

    /**
     * Memeriksa kewenangan berdasarkan matriks RBAC pada Config/rbac.php.
     */
    public static function can(string $permission): bool
    {
        // Nama permission sendiri mengandung titik (mis. "ta.manage.own"),
        // jadi matriks diambil utuh lalu dicari
        // sebagai key literal; Application::config() memecah titik
        // per segmen dan tidak akan menemukan key tersebut.
        $permissions = Application::config('rbac.permissions', []);
        $roles = is_array($permissions) ? ($permissions[$permission] ?? []) : [];

        if (!is_array($roles)) {
            return false;
        }

        return self::hasAnyRole($roles);
    }

    /**
     * Role utama berdasarkan prioritas tampilan (dekan > kaprodi > dosen).
     *
     * @return array<string, mixed>|null
     */
    public static function primaryRole(): ?array
    {
        $user = self::user();

        if ($user === null) {
            return null;
        }

        $roles = $user['roles'] ?? [];
        $priority = ['admin', 'dekan', 'kaprodi', 'dosen', 'mahasiswa'];

        foreach ($priority as $slug) {
            foreach ($roles as $role) {
                if (($role['slug'] ?? null) === $slug) {
                    return $role;
                }
            }
        }

        return $roles[0] ?? null;
    }

    /**
     * @return array<int, string>
     */
    public static function roleSlugs(): array
    {
        $user = self::user();

        return array_values(array_map(
            static fn (array $role): string => (string) $role['slug'],
            $user['roles'] ?? []
        ));
    }

    public static function logout(): void
    {
        unset($_SESSION['auth_id']);

        self::$user = null;
        self::$resolved = true;

        Session::regenerate();
    }

    public static function algorithm(): string|int
    {
        return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
    }
}
