<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Pendaftaran dan jadwal sidang tugas akhir.
 * Jenis sidang dibiarkan bebas karena ketentuan akademik
 * ditetapkan oleh universitas.
 */
final class Sidang extends Model
{
    protected string $table = 'sidang';

    protected array $fillable = [
        'pengajuan_judul_id',
        'periode_akademik_id',
        'jenis',
        'tanggal',
        'ruang',
        'status',
        'catatan',
    ];

    /**
     * @return array<int, array<string, mixed>>
     */
    public function forPengajuan(int $pengajuanId): array
    {
        return $this->db->select(
            'SELECT * FROM sidang WHERE pengajuan_judul_id = ? ORDER BY tanggal DESC, id DESC',
            [$pengajuanId]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function forMahasiswa(int $mahasiswaId): array
    {
        return $this->db->select(
            'SELECT s.*, (SELECT COUNT(*) FROM penguji pg WHERE pg.sidang_id = s.id AND pg.status = \'aktif\') AS jumlah_penguji
             FROM sidang s
             INNER JOIN pengajuan_judul p ON p.id = s.pengajuan_judul_id
             WHERE p.mahasiswa_id = ?
             ORDER BY s.tanggal DESC, s.id DESC',
            [$mahasiswaId]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function forPenguji(int $dosenId): array
    {
        return $this->db->select(
            'SELECT s.*, p.judul, u.nama AS mahasiswa_nama
             FROM sidang s
             INNER JOIN penguji pg ON pg.sidang_id = s.id
             INNER JOIN pengajuan_judul p ON p.id = s.pengajuan_judul_id
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN users u ON u.id = m.user_id
             WHERE pg.dosen_id = ?
             ORDER BY s.tanggal DESC, s.id DESC',
            [$dosenId]
        );
    }

    /**
     * Detail satu pendaftaran sidang dengan info TA.
     *
     * @return array<string, mixed>|null
     */
    public function detail(int $id): ?array
    {
        return $this->db->selectOne(
            'SELECT s.*, pa.nama AS periode_nama, ta.kode AS tahun_kode,
                    p.id AS pengajuan_id, p.judul, p.status AS status_pengajuan,
                    m.id AS mahasiswa_id, m.user_id AS mahasiswa_user_id, m.nim, u.nama AS mahasiswa_nama,
                    ps.id AS prodi_id, ps.nama AS prodi_nama, f.id AS fakultas_id, f.nama AS fakultas_nama
             FROM sidang s
             INNER JOIN periode_akademik pa ON pa.id = s.periode_akademik_id
             INNER JOIN tahun_akademik ta ON ta.id = pa.tahun_akademik_id
             INNER JOIN pengajuan_judul p ON p.id = s.pengajuan_judul_id
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN users u ON u.id = m.user_id
             INNER JOIN program_studi ps ON ps.id = m.program_studi_id
             INNER JOIN fakultas f ON f.id = ps.fakultas_id
             WHERE s.id = ? LIMIT 1',
            [$id]
        );
    }
}
