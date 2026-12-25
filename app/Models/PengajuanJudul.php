<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Pengajuan judul tugas akhir oleh mahasiswa.
 * Nilai status dikelola aplikasi: draft, diajukan, diverifikasi,
 * diterima, ditolak, revisi.
 */
final class PengajuanJudul extends Model
{
    protected string $table = 'pengajuan_judul';

    protected array $fillable = [
        'mahasiswa_id',
        'periode_akademik_id',
        'judul',
        'judul_en',
        'abstrak',
        'topik',
        'topik_en',
        'status',
        'status_penyelesaian',
        'selesai_at',
        'catatan',
        'diajukan_at',
        'diputuskan_at',
        'diputuskan_oleh',
        'diterbitkan_at',
        'diterbitkan_oleh',
    ];

    /**
     * @return array<int, array<string, mixed>>
     */
    public function forMahasiswa(int $mahasiswaId): array
    {
        return $this->db->select(
            'SELECT p.*, pa.nama AS periode_nama, ta.kode AS tahun_kode,
                    (SELECT COUNT(*) FROM pembimbing pb WHERE pb.pengajuan_judul_id = p.id AND pb.status = \'aktif\') AS jumlah_pembimbing,
                    (SELECT COUNT(*) FROM dokumen_pengajuan dp WHERE dp.pengajuan_judul_id = p.id) AS jumlah_dokumen
             FROM pengajuan_judul p
             INNER JOIN periode_akademik pa ON pa.id = p.periode_akademik_id
             INNER JOIN tahun_akademik ta ON ta.id = pa.tahun_akademik_id
             WHERE p.mahasiswa_id = ?
             ORDER BY p.created_at DESC',
            [$mahasiswaId]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function latestForMahasiswa(int $mahasiswaId): ?array
    {
        return $this->db->selectOne(
            'SELECT p.*, pa.nama AS periode_nama, ta.kode AS tahun_kode
             FROM pengajuan_judul p
             INNER JOIN periode_akademik pa ON pa.id = p.periode_akademik_id
             INNER JOIN tahun_akademik ta ON ta.id = pa.tahun_akademik_id
             WHERE p.mahasiswa_id = ?
             ORDER BY (p.status = \'diterima\') DESC, p.created_at DESC LIMIT 1',
            [$mahasiswaId]
        );
    }

    /**
     * Pengajuan terakhir yang sudah diterima dan menjadi dasar bimbingan.
     *
     * @return array<string, mixed>|null
     */
    public function acceptedForMahasiswa(int $mahasiswaId): ?array
    {
        return $this->db->selectOne(
            'SELECT p.*, pa.nama AS periode_nama, ta.kode AS tahun_kode
             FROM pengajuan_judul p
             INNER JOIN periode_akademik pa ON pa.id = p.periode_akademik_id
             INNER JOIN tahun_akademik ta ON ta.id = pa.tahun_akademik_id
             WHERE p.mahasiswa_id = ? AND p.status = \'diterima\'
             ORDER BY p.created_at DESC, p.id DESC LIMIT 1',
            [$mahasiswaId]
        );
    }

    /**
     * Daftar pengajuan untuk verifikasi dan monitoring.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listForScope(
        int $programStudiId = 0,
        int $fakultasId = 0,
        string $status = '',
        string $search = ''
    ): array {
        $sql = 'SELECT p.*, m.nim, u.nama, u.email, ps.nama AS prodi_nama, ps.jenjang,
                       f.nama AS fakultas_nama, pa.nama AS periode_nama, ta.kode AS tahun_kode,
                       (SELECT COUNT(*) FROM pembimbing pb WHERE pb.pengajuan_judul_id = p.id AND pb.status = \'aktif\') AS jumlah_pembimbing,
                       (SELECT COUNT(*) FROM dokumen_pengajuan dp WHERE dp.pengajuan_judul_id = p.id) AS jumlah_dokumen
                FROM pengajuan_judul p
                INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
                INNER JOIN users u ON u.id = m.user_id
                INNER JOIN program_studi ps ON ps.id = m.program_studi_id
                INNER JOIN fakultas f ON f.id = ps.fakultas_id
                INNER JOIN periode_akademik pa ON pa.id = p.periode_akademik_id
                INNER JOIN tahun_akademik ta ON ta.id = pa.tahun_akademik_id';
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
            $clauses[] = 'p.status = ?';
            $parameters[] = $status;
        }

        if ($search !== '') {
            $term = '%' . $search . '%';
            $clauses[] = '(p.judul LIKE ? OR m.nim LIKE ? OR u.nama LIKE ?)';
            array_push($parameters, $term, $term, $term);
        }

        if ($clauses !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $clauses);
        }

        $sql .= ' ORDER BY p.created_at DESC LIMIT 300';

        return $this->db->select($sql, $parameters);
    }

    /**
     * @return array<string, int>
     */
    public function statusCounts(int $programStudiId = 0, int $fakultasId = 0): array
    {
        $sql = 'SELECT p.status, COUNT(*) AS total
                FROM pengajuan_judul p
                INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
                INNER JOIN program_studi ps ON ps.id = m.program_studi_id';
        $parameters = [];
        $clauses = [];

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

        $sql .= ' GROUP BY p.status';

        $counts = [];

        foreach ($this->db->select($sql, $parameters) as $row) {
            $counts[(string) $row['status']] = (int) $row['total'];
        }

        return $counts;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function detail(int $id): ?array
    {
        return $this->db->selectOne(
            'SELECT p.*, m.nim, m.user_id AS mahasiswa_user_id, u.nama AS mahasiswa_nama,
                    u.email AS mahasiswa_email, ps.id AS prodi_id, ps.nama AS prodi_nama,
                    ps.jenjang, f.id AS fakultas_id, f.nama AS fakultas_nama,
                    pa.nama AS periode_nama, ta.kode AS tahun_kode
             FROM pengajuan_judul p
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN users u ON u.id = m.user_id
             INNER JOIN program_studi ps ON ps.id = m.program_studi_id
             INNER JOIN fakultas f ON f.id = ps.fakultas_id
             INNER JOIN periode_akademik pa ON pa.id = p.periode_akademik_id
             INNER JOIN tahun_akademik ta ON ta.id = pa.tahun_akademik_id
             WHERE p.id = ? LIMIT 1',
            [$id]
        );
    }
}
