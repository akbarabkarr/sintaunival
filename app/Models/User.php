<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Pengguna aplikasi. Password selalu disimpan dalam bentuk hash.
 */
final class User extends Model
{
    protected string $table = 'users';

    protected array $fillable = [
        'nama',
        'email',
        'password',
        'is_active',
        'last_login_at',
    ];

    /**
     * Seluruh akun yang cocok dengan identitas login: email atau NIM
     * mahasiswa. NIM berada di tabel master mahasiswa dan tidak
     * diduplikasi ke users; NIDN tidak digunakan sebagai identitas login.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findAllByLogin(string $login): array
    {
        return $this->db->select(
            'SELECT u.*,
                    GROUP_CONCAT(DISTINCT r.slug ORDER BY r.slug SEPARATOR \',\') AS role_slugs,
                    MAX(CASE WHEN u.email = ? THEN 1 ELSE 0 END) AS matched_email,
                    MAX(CASE WHEN m.nim = ? THEN 1 ELSE 0 END) AS matched_nim
             FROM users u
             LEFT JOIN mahasiswa m ON m.user_id = u.id
             LEFT JOIN user_roles ur ON ur.user_id = u.id
             LEFT JOIN roles r ON r.id = ur.role_id
             WHERE u.email = ? OR m.nim = ?
             GROUP BY u.id',
            [$login, $login, $login, $login]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByLogin(string $login): ?array
    {
        $candidates = $this->findAllByLogin($login);

        return $candidates[0] ?? null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findWithRoles(int $id): ?array
    {
        $user = $this->find($id);

        if ($user === null) {
            return null;
        }

        $user['roles'] = $this->rolesFor($id);

        return $user;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function rolesFor(int $id): array
    {
        return $this->db->select(
            'SELECT r.id, r.nama, r.slug
             FROM roles r
             INNER JOIN user_roles ur ON ur.role_id = r.id
             WHERE ur.user_id = ?
             ORDER BY r.nama ASC',
            [$id]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listWithRoles(string $search = ''): array
    {
        $sql = 'SELECT u.id, u.nama, u.email, u.is_active, u.last_login_at, u.created_at,
                       GROUP_CONCAT(DISTINCT r.nama ORDER BY r.nama SEPARATOR \', \') AS role_nama,
                       GROUP_CONCAT(DISTINCT r.slug ORDER BY r.slug SEPARATOR \',\') AS role_slug
                FROM users u
                LEFT JOIN user_roles ur ON ur.user_id = u.id
                LEFT JOIN roles r ON r.id = ur.role_id';

        $parameters = [];

        if ($search !== '') {
            $sql .= ' WHERE (u.nama LIKE ? OR u.email LIKE ?)';
            $term = '%' . $search . '%';
            $parameters = [$term, $term];
        }

        $sql .= ' GROUP BY u.id ORDER BY u.nama ASC LIMIT 200';

        return $this->db->select($sql, $parameters);
    }
}
