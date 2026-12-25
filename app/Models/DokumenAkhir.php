<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Dokumen akhir tugas akhir beserta versinya.
 * Status: diajukan, disetujui, ditolak.
 */
final class DokumenAkhir extends Model
{
    protected string $table = 'dokumen_akhir';

    protected array $fillable = [
        'pengajuan_judul_id',
        'jenis',
        'nama_asli',
        'path',
        'mime_type',
        'ukuran',
        'versi',
        'status',
        'catatan_verifikasi',
        'diverifikasi_oleh',
        'diverifikasi_at',
        'diunggah_oleh',
    ];

    /**
     * @return array<int, array<string, mixed>>
     */
    public function forPengajuan(int $pengajuanId): array
    {
        return $this->db->select(
            'SELECT da.*, u.nama AS pengunggah_nama, v.nama AS verifikator_nama
             FROM dokumen_akhir da
             LEFT JOIN users u ON u.id = da.diunggah_oleh
             LEFT JOIN users v ON v.id = da.diverifikasi_oleh
             WHERE da.pengajuan_judul_id = ?
             ORDER BY da.jenis ASC, da.versi DESC, da.id DESC',
            [$pengajuanId]
        );
    }

    /**
     * Versi terbaru setiap jenis dokumen.
     *
     * @return array<int, array<string, mixed>>
     */
    public function latestForPengajuan(int $pengajuanId): array
    {
        return $this->db->select(
            'SELECT da.*
             FROM dokumen_akhir da
             INNER JOIN (
                 SELECT jenis, MAX(versi) AS versi
                 FROM dokumen_akhir
                 WHERE pengajuan_judul_id = ?
                 GROUP BY jenis
             ) terbaru ON terbaru.jenis = da.jenis AND terbaru.versi = da.versi
             WHERE da.pengajuan_judul_id = ?
             ORDER BY da.jenis ASC, da.id DESC',
            [$pengajuanId, $pengajuanId]
        );
    }

    public function nextVersion(int $pengajuanId, string $jenis): int
    {
        $row = $this->db->selectOne(
            'SELECT MAX(versi) AS versi FROM dokumen_akhir WHERE pengajuan_judul_id = ? AND jenis = ?',
            [$pengajuanId, $jenis]
        );

        return (int) ($row['versi'] ?? 0) + 1;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function detail(int $id): ?array
    {
        return $this->db->selectOne(
            'SELECT da.*, p.id AS pengajuan_id, p.judul, p.status_penyelesaian,
                    m.id AS mahasiswa_id, m.nim, m.user_id AS mahasiswa_user_id,
                    mu.nama AS mahasiswa_nama,
                    ps.id AS prodi_id, ps.nama AS prodi_nama,
                    f.id AS fakultas_id, f.nama AS fakultas_nama
             FROM dokumen_akhir da
             INNER JOIN pengajuan_judul p ON p.id = da.pengajuan_judul_id
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN users mu ON mu.id = m.user_id
             INNER JOIN program_studi ps ON ps.id = m.program_studi_id
             INNER JOIN fakultas f ON f.id = ps.fakultas_id
             WHERE da.id = ? LIMIT 1',
            [$id]
        );
    }

    /**
     * Daftar dokumen akhir untuk verifikasi.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listForScope(
        int $programStudiId = 0,
        int $fakultasId = 0,
        string $status = '',
        string $search = ''
    ): array {
        $sql = 'SELECT da.*, p.judul, p.status_penyelesaian, m.nim,
                       mu.nama AS mahasiswa_nama, ps.nama AS prodi_nama,
                       f.nama AS fakultas_nama, v.nama AS verifikator_nama
                FROM dokumen_akhir da
                INNER JOIN pengajuan_judul p ON p.id = da.pengajuan_judul_id
                INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
                INNER JOIN users mu ON mu.id = m.user_id
                INNER JOIN program_studi ps ON ps.id = m.program_studi_id
                INNER JOIN fakultas f ON f.id = ps.fakultas_id
                LEFT JOIN users v ON v.id = da.diverifikasi_oleh';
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
            $clauses[] = 'da.status = ?';
            $parameters[] = $status;
        }

        if ($search !== '') {
            $term = '%' . $search . '%';
            $clauses[] = '(p.judul LIKE ? OR m.nim LIKE ? OR mu.nama LIKE ? OR da.nama_asli LIKE ?)';
            array_push($parameters, $term, $term, $term, $term);
        }

        if ($clauses !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $clauses);
        }

        $sql .= ' ORDER BY da.created_at DESC, da.id DESC LIMIT 300';

        return $this->db->select($sql, $parameters);
    }

    /**
     * Pengajuan yang memiliki dokumen akhir, beserta ringkasan status.
     *
     * @return array<int, array<string, mixed>>
     */
    public function pengajuanForScope(
        int $programStudiId = 0,
        int $fakultasId = 0,
        string $status = '',
        string $search = ''
    ): array {
        $sql = 'SELECT p.id, p.judul, p.status_penyelesaian, m.nim,
                       mu.nama AS mahasiswa_nama, ps.nama AS prodi_nama,
                       f.nama AS fakultas_nama,
                       (SELECT COUNT(*) FROM dokumen_akhir da WHERE da.pengajuan_judul_id = p.id) AS total_dokumen,
                       (SELECT COUNT(*) FROM dokumen_akhir da WHERE da.pengajuan_judul_id = p.id AND da.status = \'diajukan\') AS menunggu,
                       (SELECT COUNT(*) FROM dokumen_akhir da WHERE da.pengajuan_judul_id = p.id AND da.status = \'disetujui\') AS disetujui,
                       (SELECT COUNT(*) FROM dokumen_akhir da WHERE da.pengajuan_judul_id = p.id AND da.status = \'ditolak\') AS ditolak,
                       (SELECT MAX(da.created_at) FROM dokumen_akhir da WHERE da.pengajuan_judul_id = p.id) AS terakhir_diunggah
                FROM pengajuan_judul p
                INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
                INNER JOIN users mu ON mu.id = m.user_id
                INNER JOIN program_studi ps ON ps.id = m.program_studi_id
                INNER JOIN fakultas f ON f.id = ps.fakultas_id
                WHERE EXISTS (SELECT 1 FROM dokumen_akhir da WHERE da.pengajuan_judul_id = p.id)';
        $parameters = [];

        if ($programStudiId > 0) {
            $sql .= ' AND m.program_studi_id = ?';
            $parameters[] = $programStudiId;
        }

        if ($fakultasId > 0) {
            $sql .= ' AND ps.fakultas_id = ?';
            $parameters[] = $fakultasId;
        }

        if ($status !== '') {
            $sql .= ' AND EXISTS (SELECT 1 FROM dokumen_akhir da WHERE da.pengajuan_judul_id = p.id AND da.status = ?)';
            $parameters[] = $status;
        }

        if ($search !== '') {
            $term = '%' . $search . '%';
            $sql .= ' AND (p.judul LIKE ? OR m.nim LIKE ? OR mu.nama LIKE ?)';
            array_push($parameters, $term, $term, $term);
        }

        $sql .= ' ORDER BY terakhir_diunggah DESC, p.id DESC LIMIT 300';

        return $this->db->select($sql, $parameters);
    }

    /**
     * @return array<string, int>
     */
    public function statusCounts(int $programStudiId = 0, int $fakultasId = 0): array
    {
        $sql = 'SELECT da.status, COUNT(*) AS total
                FROM dokumen_akhir da
                INNER JOIN pengajuan_judul p ON p.id = da.pengajuan_judul_id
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

        $sql .= ' GROUP BY da.status';

        $counts = [];
        foreach ($this->db->select($sql, $parameters) as $row) {
            $counts[(string) $row['status']] = (int) $row['total'];
        }

        return $counts;
    }
}
