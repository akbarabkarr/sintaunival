<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Dokumen pendukung pengajuan judul.
 */
final class DokumenPengajuan extends Model
{
    protected string $table = 'dokumen_pengajuan';

    protected array $fillable = [
        'pengajuan_judul_id',
        'nama_asli',
        'path',
        'mime_type',
        'ukuran',
        'diunggah_oleh',
    ];

    /**
     * @return array<int, array<string, mixed>>
     */
    public function forPengajuan(int $pengajuanId): array
    {
        return $this->db->select(
            'SELECT dp.*, u.nama AS pengunggah_nama
             FROM dokumen_pengajuan dp
             LEFT JOIN users u ON u.id = dp.diunggah_oleh
             WHERE dp.pengajuan_judul_id = ?
             ORDER BY dp.created_at DESC, dp.id DESC',
            [$pengajuanId]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function detail(int $id): ?array
    {
        return $this->db->selectOne(
            'SELECT dp.*, p.mahasiswa_id, p.judul, m.user_id AS mahasiswa_user_id,
                    m.nim, ps.id AS prodi_id, f.id AS fakultas_id
             FROM dokumen_pengajuan dp
             INNER JOIN pengajuan_judul p ON p.id = dp.pengajuan_judul_id
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN program_studi ps ON ps.id = m.program_studi_id
             INNER JOIN fakultas f ON f.id = ps.fakultas_id
             WHERE dp.id = ? LIMIT 1',
            [$id]
        );
    }
}
