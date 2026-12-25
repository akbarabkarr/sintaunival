<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Penetapan dosen pembimbing untuk sebuah pengajuan judul.
 * Baris lama disimpan sebagai riwayat; yang berlaku hanya status 'aktif'.
 */
final class Pembimbing extends Model
{
    protected string $table = 'pembimbing';

    protected array $fillable = [
        'pengajuan_judul_id',
        'dosen_id',
        'urutan',
        'status',
        'catatan',
        'ditetapkan_at',
        'ditetapkan_oleh',
        'dilepas_at',
        'dilepas_oleh',
        'selesai_at',
        'selesai_oleh',
    ];

    /**
     * Seluruh penugasan aktif untuk satu pengajuan.
     *
     * @return array<int, array<string, mixed>>
     */
    public function activeForPengajuan(int $pengajuanId): array
    {
        return $this->db->select(
            'SELECT pb.*, d.nidn, d.user_id, u.nama AS dosen_nama, u.email AS dosen_email,
                    p.id AS pengajuan_id, p.judul, p.status AS status_pengajuan
             FROM pembimbing pb
             INNER JOIN dosen d ON d.id = pb.dosen_id
             INNER JOIN users u ON u.id = d.user_id
             INNER JOIN pengajuan_judul p ON p.id = pb.pengajuan_judul_id
             WHERE pb.pengajuan_judul_id = ? AND pb.status = \'aktif\'
             ORDER BY pb.urutan ASC, pb.ditetapkan_at ASC',
            [$pengajuanId]
        );
    }

    /**
     * Riwayat penugasan, termasuk yang sudah dilepas atau diganti.
     *
     * @return array<int, array<string, mixed>>
     */
    public function historyForPengajuan(int $pengajuanId): array
    {
        return $this->db->select(
            'SELECT pb.*, d.nidn, u.nama AS dosen_nama,
                    pen.nama AS penetap_nama, pel.nama AS pelepas_nama
             FROM pembimbing pb
             INNER JOIN dosen d ON d.id = pb.dosen_id
             INNER JOIN users u ON u.id = d.user_id
             LEFT JOIN users pen ON pen.id = pb.ditetapkan_oleh
             LEFT JOIN users pel ON pel.id = pb.dilepas_oleh
             WHERE pb.pengajuan_judul_id = ?
             ORDER BY pb.urutan ASC, pb.created_at DESC, pb.id DESC',
            [$pengajuanId]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function forPengajuan(int $pengajuanId): array
    {
        return $this->activeForPengajuan($pengajuanId);
    }

    /**
     * Penugasan aktif seorang dosen.
     *
     * @return array<int, array<string, mixed>>
     */
    public function forDosen(int $dosenId): array
    {
        return $this->db->select(
            'SELECT pb.*, pb.id AS pembimbing_id, p.id AS pengajuan_id, p.judul, p.status AS status_pengajuan,
                    m.id AS mahasiswa_id, m.nim, u.nama AS mahasiswa_nama,
                    ps.nama AS prodi_nama,
                    (SELECT COUNT(*) FROM bimbingan b WHERE b.pembimbing_id = pb.id) AS total_bimbingan,
                    (SELECT COUNT(*) FROM bimbingan b WHERE b.pembimbing_id = pb.id AND b.status = \'disetujui\') AS bimbingan_disetujui,
                    (SELECT COUNT(*) FROM bimbingan b WHERE b.pembimbing_id = pb.id AND b.status = \'diajukan\') AS bimbingan_menunggu,
                    (SELECT MAX(b.tanggal) FROM bimbingan b WHERE b.pembimbing_id = pb.id) AS bimbingan_terakhir
             FROM pembimbing pb
             INNER JOIN pengajuan_judul p ON p.id = pb.pengajuan_judul_id
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN users u ON u.id = m.user_id
             INNER JOIN program_studi ps ON ps.id = m.program_studi_id
             WHERE pb.dosen_id = ? AND pb.status = \'aktif\'
             ORDER BY u.nama ASC',
            [$dosenId]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function detail(int $id): ?array
    {
        return $this->db->selectOne(
            'SELECT pb.*, d.nidn, d.user_id AS dosen_user_id, du.nama AS dosen_nama,
                    p.id AS pengajuan_id, p.judul, p.status AS status_pengajuan,
                    m.id AS mahasiswa_id, m.nim, mu.id AS mahasiswa_user_id, mu.nama AS mahasiswa_nama,
                    ps.id AS prodi_id, ps.nama AS prodi_nama, f.id AS fakultas_id, f.nama AS fakultas_nama
             FROM pembimbing pb
             INNER JOIN dosen d ON d.id = pb.dosen_id
             INNER JOIN users du ON du.id = d.user_id
             INNER JOIN pengajuan_judul p ON p.id = pb.pengajuan_judul_id
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN users mu ON mu.id = m.user_id
             INNER JOIN program_studi ps ON ps.id = m.program_studi_id
             INNER JOIN fakultas f ON f.id = ps.fakultas_id
             WHERE pb.id = ? LIMIT 1',
            [$id]
        );
    }

    public function activeCount(int $pengajuanId): int
    {
        $row = $this->db->selectOne(
            'SELECT COUNT(*) AS total FROM pembimbing WHERE pengajuan_judul_id = ? AND status = \'aktif\'',
            [$pengajuanId]
        );

        return (int) ($row['total'] ?? 0);
    }

    public function nextUrutan(int $pengajuanId): int
    {
        $rows = $this->db->select(
            'SELECT urutan FROM pembimbing WHERE pengajuan_judul_id = ? AND status = \'aktif\' ORDER BY urutan',
            [$pengajuanId]
        );
        $used = array_map(static fn (array $row): int => (int) $row['urutan'], $rows);

        foreach ([1, 2] as $candidate) {
            if (!in_array($candidate, $used, true)) {
                return $candidate;
            }
        }

        return 3;
    }
}
