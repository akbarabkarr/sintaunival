<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Catatan revisi setelah sidang.
 * Status: terbuka, diajukan, disetujui.
 */
final class Revisi extends Model
{
    protected string $table = 'revisi';

    protected array $fillable = [
        'sidang_id',
        'judul',
        'catatan',
        'dibuat_oleh',
        'batas_waktu',
        'status',
        'diverifikasi_oleh',
        'diverifikasi_at',
    ];

    /**
     * @return array<int, array<string, mixed>>
     */
    public function forSidang(int $sidangId): array
    {
        return $this->db->select(
            'SELECT r.*, u.nama AS pembuat_nama,
                    (SELECT COUNT(*) FROM dokumen_revisi dr WHERE dr.revisi_id = r.id) AS jumlah_dokumen,
                    (SELECT COUNT(*) FROM revisi_catatan rc WHERE rc.revisi_id = r.id) AS jumlah_catatan
             FROM revisi r
             LEFT JOIN users u ON u.id = r.dibuat_oleh
             WHERE r.sidang_id = ?
             ORDER BY r.created_at ASC, r.id ASC',
            [$sidangId]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function forMahasiswa(int $mahasiswaId): array
    {
        return $this->db->select(
            'SELECT r.*, s.jenis AS sidang_jenis, s.tanggal AS sidang_tanggal, p.judul AS judul_ta,
                    u.nama AS pembuat_nama,
                    (SELECT COUNT(*) FROM dokumen_revisi dr WHERE dr.revisi_id = r.id) AS jumlah_dokumen
             FROM revisi r
             INNER JOIN sidang s ON s.id = r.sidang_id
             INNER JOIN pengajuan_judul p ON p.id = s.pengajuan_judul_id
             LEFT JOIN users u ON u.id = r.dibuat_oleh
             WHERE p.mahasiswa_id = ?
             ORDER BY r.created_at DESC, r.id DESC',
            [$mahasiswaId]
        );
    }

    /**
     * Revisi pada sidang yang diuji dosen atau pengajuan yang dibimbingnya.
     *
     * @return array<int, array<string, mixed>>
     */
    public function forDosen(int $dosenId, string $status = '', string $search = ''): array
    {
        $sql = 'SELECT DISTINCT r.*, s.jenis AS sidang_jenis, s.tanggal AS sidang_tanggal,
                       p.judul AS judul_ta, p.id AS pengajuan_id, m.nim, mu.nama AS mahasiswa_nama,
                       ps.nama AS prodi_nama, u.nama AS pembuat_nama,
                       (SELECT COUNT(*) FROM dokumen_revisi dr WHERE dr.revisi_id = r.id) AS jumlah_dokumen
                FROM revisi r
                INNER JOIN sidang s ON s.id = r.sidang_id
                INNER JOIN pengajuan_judul p ON p.id = s.pengajuan_judul_id
                INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
                INNER JOIN users mu ON mu.id = m.user_id
                INNER JOIN program_studi ps ON ps.id = m.program_studi_id
                LEFT JOIN users u ON u.id = r.dibuat_oleh
                LEFT JOIN pembimbing pb ON pb.pengajuan_judul_id = p.id AND pb.status = \'aktif\'
                LEFT JOIN penguji pg ON pg.sidang_id = s.id AND pg.status = \'aktif\'';
        $clauses = ['(pb.dosen_id = ? OR pg.dosen_id = ?)'];
        $parameters = [$dosenId, $dosenId];

        if ($status !== '') {
            $clauses[] = 'r.status = ?';
            $parameters[] = $status;
        }

        if ($search !== '') {
            $term = '%' . $search . '%';
            $clauses[] = '(p.judul LIKE ? OR m.nim LIKE ? OR mu.nama LIKE ? OR r.judul LIKE ?)';
            array_push($parameters, $term, $term, $term, $term);
        }

        $sql .= ' WHERE ' . implode(' AND ', $clauses);
        $sql .= ' ORDER BY r.created_at DESC, r.id DESC LIMIT 300';

        return $this->db->select($sql, $parameters);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listForScope(
        int $programStudiId = 0,
        int $fakultasId = 0,
        string $status = '',
        string $search = ''
    ): array {
        $sql = 'SELECT r.*, s.jenis AS sidang_jenis, s.tanggal AS sidang_tanggal,
                       p.judul AS judul_ta, p.id AS pengajuan_id, m.nim, mu.nama AS mahasiswa_nama,
                       ps.nama AS prodi_nama, f.nama AS fakultas_nama, u.nama AS pembuat_nama,
                       (SELECT COUNT(*) FROM dokumen_revisi dr WHERE dr.revisi_id = r.id) AS jumlah_dokumen
                FROM revisi r
                INNER JOIN sidang s ON s.id = r.sidang_id
                INNER JOIN pengajuan_judul p ON p.id = s.pengajuan_judul_id
                INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
                INNER JOIN users mu ON mu.id = m.user_id
                INNER JOIN program_studi ps ON ps.id = m.program_studi_id
                INNER JOIN fakultas f ON f.id = ps.fakultas_id
                LEFT JOIN users u ON u.id = r.dibuat_oleh';
        $clauses = [];
        $parameters = [];

        if ($programStudiId > 0) {
            $clauses[] = 'm.program_studi_id = ?';
            $parameters[] = $programStudiId;
        }

        if ($fakultasId > 0) {
            $clauses[] = 'ps.fakultas_id = ?';
            $parameters[] = $fakultasId;
        }

        if ($status !== '') {
            $clauses[] = 'r.status = ?';
            $parameters[] = $status;
        }

        if ($search !== '') {
            $term = '%' . $search . '%';
            $clauses[] = '(p.judul LIKE ? OR m.nim LIKE ? OR mu.nama LIKE ? OR r.judul LIKE ?)';
            array_push($parameters, $term, $term, $term, $term);
        }

        if ($clauses !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $clauses);
        }

        $sql .= ' ORDER BY r.created_at DESC, r.id DESC LIMIT 300';

        return $this->db->select($sql, $parameters);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function detail(int $id): ?array
    {
        return $this->db->selectOne(
            'SELECT r.*, s.jenis AS sidang_jenis, s.tanggal AS sidang_tanggal,
                    s.status AS status_sidang,
                    p.id AS pengajuan_id, p.judul AS judul_ta, p.status_penyelesaian,
                    m.id AS mahasiswa_id, m.nim, m.user_id AS mahasiswa_user_id,
                    mu.nama AS mahasiswa_nama,
                    ps.id AS prodi_id, ps.nama AS prodi_nama,
                    f.id AS fakultas_id, f.nama AS fakultas_nama,
                    pa.nama AS periode_nama, ta.kode AS tahun_kode,
                    u.nama AS pembuat_nama
             FROM revisi r
             INNER JOIN sidang s ON s.id = r.sidang_id
             INNER JOIN pengajuan_judul p ON p.id = s.pengajuan_judul_id
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN users mu ON mu.id = m.user_id
             INNER JOIN program_studi ps ON ps.id = m.program_studi_id
             INNER JOIN fakultas f ON f.id = ps.fakultas_id
             INNER JOIN periode_akademik pa ON pa.id = s.periode_akademik_id
             INNER JOIN tahun_akademik ta ON ta.id = pa.tahun_akademik_id
             LEFT JOIN users u ON u.id = r.dibuat_oleh
             WHERE r.id = ? LIMIT 1',
            [$id]
        );
    }

    /**
     * @return array<string, int>
     */
    public function statusCounts(int $programStudiId = 0, int $fakultasId = 0): array
    {
        $sql = 'SELECT r.status, COUNT(*) AS total
                FROM revisi r
                INNER JOIN sidang s ON s.id = r.sidang_id
                INNER JOIN pengajuan_judul p ON p.id = s.pengajuan_judul_id
                INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
                INNER JOIN program_studi ps ON ps.id = m.program_studi_id';
        $clauses = [];
        $parameters = [];

        if ($programStudiId > 0) {
            $clauses[] = 'm.program_studi_id = ?';
            $parameters[] = $programStudiId;
        }

        if ($fakultasId > 0) {
            $clauses[] = 'ps.fakultas_id = ?';
            $parameters[] = $fakultasId;
        }

        if ($clauses !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $clauses);
        }

        $sql .= ' GROUP BY r.status';

        $counts = [];
        foreach ($this->db->select($sql, $parameters) as $row) {
            $counts[(string) $row['status']] = (int) $row['total'];
        }

        return $counts;
    }
}
