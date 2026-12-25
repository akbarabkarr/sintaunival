<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Profil dosen yang terhubung satu-satu dengan pengguna.
 */
final class Dosen extends Model
{
    protected string $table = 'dosen';

    protected array $fillable = [
        'user_id',
        'program_studi_id',
        'nidn',
        'jabatan_akademik',
        'is_active',
    ];

    /**
     * @return array<string, mixed>|null
     */
    public function findByUserId(int $userId): ?array
    {
        return $this->findBy('user_id', $userId);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function detail(int $id): ?array
    {
        return $this->db->selectOne(
            'SELECT d.*, u.nama, u.email, u.is_active,
                    ps.id AS prodi_id, ps.nama AS prodi_nama,
                    f.id AS fakultas_id, f.nama AS fakultas_nama
             FROM dosen d
             INNER JOIN users u ON u.id = d.user_id
             INNER JOIN program_studi ps ON ps.id = d.program_studi_id
             INNER JOIN fakultas f ON f.id = ps.fakultas_id
             WHERE d.id = ? LIMIT 1',
            [$id]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listWithRelations(string $search = '', int $programStudiId = 0, string $status = ''): array
    {
        $sql = 'SELECT d.*, u.nama, u.email, u.is_active,
                       ps.nama AS prodi_nama, ps.jenjang, f.nama AS fakultas_nama,
                       GROUP_CONCAT(DISTINCT r.nama ORDER BY r.nama SEPARATOR \', \') AS role_nama,
                       (SELECT COUNT(DISTINCT pb.pengajuan_judul_id) FROM pembimbing pb WHERE pb.dosen_id = d.id AND pb.status = \'aktif\') AS jumlah_bimbingan,
                       (SELECT COUNT(*) FROM penguji pg WHERE pg.dosen_id = d.id) AS jumlah_pengujian
                FROM dosen d
                INNER JOIN users u ON u.id = d.user_id
                INNER JOIN program_studi ps ON ps.id = d.program_studi_id
                INNER JOIN fakultas f ON f.id = ps.fakultas_id
                LEFT JOIN user_roles ur ON ur.user_id = u.id
                LEFT JOIN roles r ON r.id = ur.role_id';
        $clauses = [];
        $parameters = [];

        if ($search !== '') {
            $term = '%' . $search . '%';
            $clauses[] = '(u.nama LIKE ? OR d.nidn LIKE ? OR u.email LIKE ?)';
            $parameters = [$term, $term, $term];
        }

        if ($programStudiId > 0) {
            $clauses[] = 'd.program_studi_id = ?';
            $parameters[] = $programStudiId;
        }

        if ($status !== '') {
            $clauses[] = 'd.is_active = ?';
            $parameters[] = $status === 'aktif' ? 1 : 0;
        }

        if ($clauses !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $clauses);
        }

        $sql .= ' GROUP BY d.id ORDER BY u.nama ASC LIMIT 300';

        return $this->db->select($sql, $parameters);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function forSelect(): array
    {
        return $this->db->select(
            'SELECT d.id, u.nama, d.nidn, ps.nama AS prodi_nama
             FROM dosen d
             INNER JOIN users u ON u.id = d.user_id
             INNER JOIN program_studi ps ON ps.id = d.program_studi_id
             WHERE u.is_active = 1
             ORDER BY u.nama ASC'
        );
    }
}
