<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Arsip tugas akhir yang telah selesai dan disimpan.
 */
final class ArsipTa extends Model
{
    protected string $table = 'arsip_ta';

    protected array $fillable = [
        'pengajuan_judul_id',
        'dokumen_akhir_id',
        'nomor_arsip',
        'kategori',
        'tanggal_arsip',
        'lokasi_penyimpanan',
        'keterangan',
        'diarsipkan_oleh',
    ];

    /**
     * @return array<string, mixed>|null
     */
    public function detailByPengajuan(int $pengajuanId): ?array
    {
        return $this->db->selectOne(
            'SELECT a.*, p.judul, m.nim, u.nama AS mahasiswa_nama, d.nama_asli AS dokumen_nama
             FROM arsip_ta a
             INNER JOIN pengajuan_judul p ON p.id = a.pengajuan_judul_id
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN users u ON u.id = m.user_id
             LEFT JOIN dokumen_akhir d ON d.id = a.dokumen_akhir_id
             WHERE a.pengajuan_judul_id = ? LIMIT 1',
            [$pengajuanId]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function detail(int $id): ?array
    {
        return $this->db->selectOne(
            'SELECT a.*, p.id AS pengajuan_id, p.judul, p.judul_en, p.abstrak, p.topik, p.topik_en,
                    p.status AS status_pengajuan, p.status_penyelesaian, p.selesai_at,
                    m.id AS mahasiswa_id, m.nim, m.angkatan, mu.nama AS mahasiswa_nama,
                    mu.email AS mahasiswa_email,
                    ps.id AS prodi_id, ps.nama AS prodi_nama, ps.jenjang,
                    f.id AS fakultas_id, f.nama AS fakultas_nama,
                    pa.nama AS periode_nama, ta.id AS tahun_akademik_id, ta.kode AS tahun_kode,
                    da.nama_asli AS dokumen_nama, da.jenis AS dokumen_jenis,
                    da.path AS dokumen_path, u.nama AS pengarsip_nama
             FROM arsip_ta a
             INNER JOIN pengajuan_judul p ON p.id = a.pengajuan_judul_id
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN users mu ON mu.id = m.user_id
             INNER JOIN program_studi ps ON ps.id = m.program_studi_id
             INNER JOIN fakultas f ON f.id = ps.fakultas_id
             INNER JOIN periode_akademik pa ON pa.id = p.periode_akademik_id
             INNER JOIN tahun_akademik ta ON ta.id = pa.tahun_akademik_id
             LEFT JOIN dokumen_akhir da ON da.id = a.dokumen_akhir_id
             LEFT JOIN users u ON u.id = a.diarsipkan_oleh
             WHERE a.id = ? LIMIT 1',
            [$id]
        );
    }

    /**
     * Pencarian dan filter arsip.
     *
     * @return array<int, array<string, mixed>>
     */
    public function search(
        string $q = '',
        int $programStudiId = 0,
        int $fakultasId = 0,
        int $tahunAkademikId = 0,
        string $kategori = ''
    ): array {
        $sql = 'SELECT a.*, p.judul, m.nim, mu.nama AS mahasiswa_nama,
                       ps.nama AS prodi_nama, ps.jenjang, f.nama AS fakultas_nama,
                       pa.nama AS periode_nama, ta.kode AS tahun_kode,
                       da.nama_asli AS dokumen_nama,
                       (SELECT COUNT(*) FROM dokumen_akhir dx WHERE dx.pengajuan_judul_id = p.id AND dx.status = \'disetujui\') AS jumlah_dokumen
                FROM arsip_ta a
                INNER JOIN pengajuan_judul p ON p.id = a.pengajuan_judul_id
                INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
                INNER JOIN users mu ON mu.id = m.user_id
                INNER JOIN program_studi ps ON ps.id = m.program_studi_id
                INNER JOIN fakultas f ON f.id = ps.fakultas_id
                INNER JOIN periode_akademik pa ON pa.id = p.periode_akademik_id
                INNER JOIN tahun_akademik ta ON ta.id = pa.tahun_akademik_id
                LEFT JOIN dokumen_akhir da ON da.id = a.dokumen_akhir_id';
        $clauses = [];
        $parameters = [];

        if ($q !== '') {
            $term = '%' . $q . '%';
            $clauses[] = '(p.judul LIKE ? OR m.nim LIKE ? OR mu.nama LIKE ? OR a.nomor_arsip LIKE ?)';
            array_push($parameters, $term, $term, $term, $term);
        }

        if ($programStudiId > 0) {
            $clauses[] = 'm.program_studi_id = ?';
            $parameters[] = $programStudiId;
        }

        if ($fakultasId > 0) {
            $clauses[] = 'ps.fakultas_id = ?';
            $parameters[] = $fakultasId;
        }

        if ($tahunAkademikId > 0) {
            $clauses[] = 'ta.id = ?';
            $parameters[] = $tahunAkademikId;
        }

        if ($kategori !== '') {
            $clauses[] = 'a.kategori = ?';
            $parameters[] = $kategori;
        }

        if ($clauses !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $clauses);
        }

        $sql .= ' ORDER BY a.tanggal_arsip DESC, a.id DESC LIMIT 300';

        return $this->db->select($sql, $parameters);
    }

    public function nomorExists(string $nomor, int $exceptId = 0): bool
    {
        $row = $this->db->selectOne(
            'SELECT COUNT(*) AS total FROM arsip_ta WHERE nomor_arsip = ? AND id <> ?',
            [$nomor, $exceptId]
        );

        return (int) ($row['total'] ?? 0) > 0;
    }

    public function nextNomor(): string
    {
        $tahun = date('Y');
        $row = $this->db->selectOne(
            'SELECT COUNT(*) AS total FROM arsip_ta WHERE YEAR(tanggal_arsip) = ?',
            [(int) $tahun]
        );

        $sequence = (int) ($row['total'] ?? 0) + 1;

        do {
            $nomor = 'ARSIP/' . $tahun . '/' . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
            $sequence++;
        } while ($this->nomorExists($nomor));

        return $nomor;
    }
}
