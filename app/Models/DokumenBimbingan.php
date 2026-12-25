<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Dokumen pendukung sesi bimbingan.
 */
final class DokumenBimbingan extends Model
{
    protected string $table = 'dokumen_bimbingan';

    protected array $fillable = [
        'bimbingan_id',
        'nama_asli',
        'path',
        'mime_type',
        'ukuran',
        'diunggah_oleh',
    ];

    /**
     * @return array<int, array<string, mixed>>
     */
    public function forBimbingan(int $bimbinganId): array
    {
        return $this->db->select(
            'SELECT db.*, u.nama AS pengunggah_nama
             FROM dokumen_bimbingan db
             LEFT JOIN users u ON u.id = db.diunggah_oleh
             WHERE db.bimbingan_id = ?
             ORDER BY db.created_at DESC, db.id DESC',
            [$bimbinganId]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function detail(int $id): ?array
    {
        return $this->db->selectOne(
            'SELECT db.*, b.pembimbing_id, b.topik, pb.dosen_id,
                    p.id AS pengajuan_id, p.mahasiswa_id, m.user_id AS mahasiswa_user_id,
                    ps.id AS prodi_id, f.id AS fakultas_id
             FROM dokumen_bimbingan db
             INNER JOIN bimbingan b ON b.id = db.bimbingan_id
             INNER JOIN pembimbing pb ON pb.id = b.pembimbing_id
             INNER JOIN pengajuan_judul p ON p.id = pb.pengajuan_judul_id
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN program_studi ps ON ps.id = m.program_studi_id
             INNER JOIN fakultas f ON f.id = ps.fakultas_id
             WHERE db.id = ? LIMIT 1',
            [$id]
        );
    }
}
