<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Profil mahasiswa yang terhubung satu-satu dengan pengguna.
 */
final class Mahasiswa extends Model
{
    protected string $table = 'mahasiswa';

    protected array $fillable = [
        'user_id',
        'program_studi_id',
        'nim',
        'angkatan',
        'no_hp',
        'alamat',
        'status',
    ];

    /**
     * @return array<string, mixed>|null
     */
    public function findByUserId(int $userId): ?array
    {
        return $this->findBy('user_id', $userId);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listWithRelations(string $search = '', int $programStudiId = 0, string $status = ''): array
    {
        $sql = 'SELECT m.*, u.nama, u.email, u.is_active,
                       ps.nama AS prodi_nama, ps.jenjang, f.nama AS fakultas_nama,
                       (SELECT COUNT(*) FROM pengajuan_judul p WHERE p.mahasiswa_id = m.id) AS total_pengajuan
                FROM mahasiswa m
                INNER JOIN users u ON u.id = m.user_id
                INNER JOIN program_studi ps ON ps.id = m.program_studi_id
                INNER JOIN fakultas f ON f.id = ps.fakultas_id';
        $clauses = [];
        $parameters = [];

        if ($search !== '') {
            $term = '%' . $search . '%';
            $clauses[] = '(u.nama LIKE ? OR m.nim LIKE ? OR u.email LIKE ?)';
            $parameters = [$term, $term, $term];
        }

        if ($programStudiId > 0) {
            $clauses[] = 'm.program_studi_id = ?';
            $parameters[] = $programStudiId;
        }

        if ($status !== '') {
            $clauses[] = 'm.status = ?';
            $parameters[] = $status;
        }

        if ($clauses !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $clauses);
        }

        $sql .= ' ORDER BY u.nama ASC LIMIT 300';

        return $this->db->select($sql, $parameters);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function detail(int $id): ?array
    {
        return $this->db->selectOne(
            'SELECT m.*, u.nama, u.email, u.is_active,
                    ps.nama AS prodi_nama, ps.jenjang, f.nama AS fakultas_nama
             FROM mahasiswa m
             INNER JOIN users u ON u.id = m.user_id
             INNER JOIN program_studi ps ON ps.id = m.program_studi_id
             INNER JOIN fakultas f ON f.id = ps.fakultas_id
             WHERE m.id = ? LIMIT 1',
            [$id]
        );
    }
}
