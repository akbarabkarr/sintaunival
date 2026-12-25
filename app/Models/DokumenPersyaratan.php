<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Dokumen persyaratan pendaftaran sidang.
 */
final class DokumenPersyaratan extends Model
{
    protected string $table = 'dokumen_persyaratan';

    protected array $fillable = [
        'sidang_id',
        'nama_asli',
        'path',
        'mime_type',
        'ukuran',
        'diunggah_oleh',
    ];

    /**
     * @return array<int, array<string, mixed>>
     */
    public function forSidang(int $sidangId): array
    {
        return $this->db->select(
            'SELECT dp.*, u.nama AS pengunggah_nama
             FROM dokumen_persyaratan dp
             LEFT JOIN users u ON u.id = dp.diunggah_oleh
             WHERE dp.sidang_id = ?
             ORDER BY dp.created_at DESC, dp.id DESC',
            [$sidangId]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function detail(int $id): ?array
    {
        return $this->db->selectOne(
            'SELECT dp.*, s.pengajuan_judul_id, p.mahasiswa_id,
                    m.user_id AS mahasiswa_user_id, ps.id AS prodi_id, f.id AS fakultas_id
             FROM dokumen_persyaratan dp
             INNER JOIN sidang s ON s.id = dp.sidang_id
             INNER JOIN pengajuan_judul p ON p.id = s.pengajuan_judul_id
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN program_studi ps ON ps.id = m.program_studi_id
             INNER JOIN fakultas f ON f.id = ps.fakultas_id
             WHERE dp.id = ? LIMIT 1',
            [$id]
        );
    }
}
