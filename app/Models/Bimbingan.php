<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Aktivitas bimbingan antara mahasiswa dan dosen pembimbing.
 * Status: diajukan, disetujui, revisi.
 */
final class Bimbingan extends Model
{
    protected string $table = 'bimbingan';

    protected array $fillable = [
        'pembimbing_id',
        'tanggal',
        'topik',
        'catatan',
        'tanggapan',
        'status',
        'ditanggapi_oleh',
        'ditanggapi_at',
        'diverifikasi_at',
    ];

    /**
     * Riwayat bimbingan milik seorang mahasiswa.
     *
     * @return array<int, array<string, mixed>>
     */
    public function forMahasiswa(int $mahasiswaId): array
    {
        return $this->db->select(
            'SELECT b.*, pb.urutan, du.nama AS pembimbing_nama, pb.id AS pembimbing_id,
                    p.id AS pengajuan_id, p.judul, p.status AS status_pengajuan,
                    (SELECT COUNT(*) FROM dokumen_bimbingan db WHERE db.bimbingan_id = b.id) AS jumlah_dokumen
             FROM bimbingan b
             INNER JOIN pembimbing pb ON pb.id = b.pembimbing_id
             INNER JOIN dosen d ON d.id = pb.dosen_id
             INNER JOIN users du ON du.id = d.user_id
             INNER JOIN pengajuan_judul p ON p.id = pb.pengajuan_judul_id
             WHERE p.mahasiswa_id = ?
             ORDER BY b.tanggal DESC, b.id DESC',
            [$mahasiswaId]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function forPembimbing(int $pembimbingId): array
    {
        return $this->db->select(
            'SELECT b.*, (SELECT COUNT(*) FROM dokumen_bimbingan db WHERE db.bimbingan_id = b.id) AS jumlah_dokumen
             FROM bimbingan b WHERE b.pembimbing_id = ?
             ORDER BY b.tanggal DESC, b.id DESC',
            [$pembimbingId]
        );
    }

    /**
     * Bimbingan yang masuk ke penugasan seorang dosen.
     *
     * @return array<int, array<string, mixed>>
     */
    public function forDosen(int $dosenId, string $status = '', string $search = ''): array
    {
        $sql = 'SELECT b.*, pb.id AS pembimbing_id, pb.urutan, p.id AS pengajuan_id, p.judul,
                       m.nim, u.nama AS mahasiswa_nama, ps.nama AS prodi_nama,
                       (SELECT COUNT(*) FROM dokumen_bimbingan db WHERE db.bimbingan_id = b.id) AS jumlah_dokumen,
                       (SELECT COUNT(*) FROM bimbingan bx
                        INNER JOIN pembimbing pbx ON pbx.id = bx.pembimbing_id
                        WHERE pbx.pengajuan_judul_id = p.id AND bx.status = \'disetujui\') AS total_disetujui
                FROM bimbingan b
                INNER JOIN pembimbing pb ON pb.id = b.pembimbing_id
                INNER JOIN pengajuan_judul p ON p.id = pb.pengajuan_judul_id
                INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
                INNER JOIN users u ON u.id = m.user_id
                INNER JOIN program_studi ps ON ps.id = m.program_studi_id
                WHERE pb.dosen_id = ?';
        $parameters = [$dosenId];

        if ($status !== '') {
            $sql .= ' AND b.status = ?';
            $parameters[] = $status;
        }

        if ($search !== '') {
            $term = '%' . $search . '%';
            $sql .= ' AND (b.topik LIKE ? OR u.nama LIKE ? OR m.nim LIKE ?)';
            array_push($parameters, $term, $term, $term);
        }

        $sql .= ' ORDER BY b.status = \'diajukan\' DESC, b.tanggal DESC, b.id DESC LIMIT 300';

        return $this->db->select($sql, $parameters);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function recentForDosen(int $dosenId, int $limit = 10): array
    {
        $limit = max(1, $limit);

        return $this->db->select(
            "SELECT b.*, p.judul AS judul_ta, m.nim, u.nama AS mahasiswa_nama
             FROM bimbingan b
             INNER JOIN pembimbing pb ON pb.id = b.pembimbing_id
             INNER JOIN pengajuan_judul p ON p.id = pb.pengajuan_judul_id
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN users u ON u.id = m.user_id
             WHERE pb.dosen_id = ?
             ORDER BY b.tanggal DESC, b.id DESC
             LIMIT {$limit}",
            [$dosenId]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function detail(int $id): ?array
    {
        return $this->db->selectOne(
            'SELECT b.*, pb.id AS pembimbing_id, pb.urutan, pb.status AS status_pembimbing, pb.dosen_id,
                    du.id AS dosen_user_id, du.nama AS pembimbing_nama, du.email AS pembimbing_email,
                    d.nidn,
                    p.id AS pengajuan_id, p.judul, p.status AS status_pengajuan,
                    m.id AS mahasiswa_id, m.nim, mu.id AS mahasiswa_user_id,
                    mu.nama AS mahasiswa_nama, mu.email AS mahasiswa_email,
                    ps.id AS prodi_id, ps.nama AS prodi_nama,
                    f.id AS fakultas_id, f.nama AS fakultas_nama,
                    pen.nama AS penanggap_nama
             FROM bimbingan b
             INNER JOIN pembimbing pb ON pb.id = b.pembimbing_id
             INNER JOIN dosen d ON d.id = pb.dosen_id
             INNER JOIN users du ON du.id = d.user_id
             INNER JOIN pengajuan_judul p ON p.id = pb.pengajuan_judul_id
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN users mu ON mu.id = m.user_id
             INNER JOIN program_studi ps ON ps.id = m.program_studi_id
             INNER JOIN fakultas f ON f.id = ps.fakultas_id
             LEFT JOIN users pen ON pen.id = b.ditanggapi_oleh
             WHERE b.id = ? LIMIT 1',
            [$id]
        );
    }

    /**
     * Menyimpan respons dosen hanya pada sesi yang masih berstatus
     * diajukan. Sesi yang sudah mendapatkan respons tidak dapat diubah
     * kembali; mengembalikan false bila sesi sudah terkunci.
     *
     * @param array<string, mixed> $data
     */
    public function lockResponse(int $id, array $data): bool
    {
        $columns = ['status', 'tanggapan', 'ditanggapi_oleh', 'ditanggapi_at', 'diverifikasi_at'];
        $sets = [];
        $parameters = [];

        foreach ($columns as $column) {
            if (array_key_exists($column, $data)) {
                $sets[] = "`{$column}` = ?";
                $parameters[] = $data[$column];
            }
        }

        if ($sets === []) {
            return false;
        }

        $parameters[] = $id;

        return $this->db->query(
            "UPDATE `{$this->table}` SET " . implode(', ', $sets) . " WHERE `{$this->primaryKey}` = ? AND `status` = 'diajukan'",
            $parameters
        )->rowCount() > 0;
    }

    public function approvedCountForPembimbing(int $pembimbingId): int
    {
        $row = $this->db->selectOne(
            'SELECT COUNT(*) AS total FROM bimbingan WHERE pembimbing_id = ? AND status = \'disetujui\'',
            [$pembimbingId]
        );

        return (int) ($row['total'] ?? 0);
    }

    public function approvedCount(int $pengajuanId): int
    {
        $row = $this->db->selectOne(
            'SELECT COUNT(*) AS total
             FROM bimbingan b
             INNER JOIN pembimbing pb ON pb.id = b.pembimbing_id
             WHERE pb.pengajuan_judul_id = ? AND b.status = \'disetujui\'',
            [$pengajuanId]
        );

        return (int) ($row['total'] ?? 0);
    }

    /**
     * Rekap progres bimbingan per mahasiswa dalam satu prodi/fakultas.
     *
     * @return array<int, array<string, mixed>>
     */
    public function progressRows(int $programStudiId = 0, int $fakultasId = 0): array
    {
        $sql = 'SELECT m.id AS mahasiswa_id, m.nim, u.nama, ps.nama AS prodi_nama, ps.jenjang,
                       f.nama AS fakultas_nama,
                       p.id AS pengajuan_id, p.judul, p.status AS status_pengajuan,
                       COALESCE(pb.nama_pembimbing, \'\') AS pembimbing,
                       COALESCE(b.total, 0) AS total_bimbingan,
                       COALESCE(b.disetujui, 0) AS disetujui,
                       COALESCE(b.menunggu, 0) AS menunggu,
                       b.terakhir
                FROM mahasiswa m
                INNER JOIN users u ON u.id = m.user_id
                INNER JOIN program_studi ps ON ps.id = m.program_studi_id
                INNER JOIN fakultas f ON f.id = ps.fakultas_id
                LEFT JOIN (
                    SELECT p2.mahasiswa_id, p2.id, p2.judul, p2.status
                    FROM pengajuan_judul p2
                    INNER JOIN (
                        SELECT mahasiswa_id, MAX(id) AS id FROM pengajuan_judul GROUP BY mahasiswa_id
                    ) latest ON latest.id = p2.id
                ) p ON p.mahasiswa_id = m.id
                LEFT JOIN (
                    SELECT pb2.pengajuan_judul_id,
                           GROUP_CONCAT(DISTINCT CONCAT(du.nama, \' (\', pb2.urutan, \')\') ORDER BY pb2.urutan SEPARATOR \', \') AS nama_pembimbing
                    FROM pembimbing pb2
                    INNER JOIN dosen d2 ON d2.id = pb2.dosen_id
                    INNER JOIN users du ON du.id = d2.user_id
                    WHERE pb2.status = \'aktif\'
                    GROUP BY pb2.pengajuan_judul_id
                ) pb ON pb.pengajuan_judul_id = p.id
                LEFT JOIN (
                    SELECT pb3.pengajuan_judul_id,
                           COUNT(*) AS total,
                           SUM(b3.status = \'disetujui\') AS disetujui,
                           SUM(b3.status = \'diajukan\') AS menunggu,
                           MAX(b3.tanggal) AS terakhir
                    FROM bimbingan b3
                    INNER JOIN pembimbing pb3 ON pb3.id = b3.pembimbing_id
                    GROUP BY pb3.pengajuan_judul_id
                ) b ON b.pengajuan_judul_id = p.id';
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

        $sql .= ' ORDER BY u.nama ASC LIMIT 500';

        return $this->db->select($sql, $parameters);
    }

    /**
     * Aktivitas dosen pembimbing pada satu prodi/fakultas.
     *
     * @return array<int, array<string, mixed>>
     */
    public function dosenActivity(int $programStudiId = 0, int $fakultasId = 0): array
    {
        $sql = 'SELECT d.id, u.nama, ps.nama AS prodi_nama,
                       COUNT(DISTINCT CASE WHEN pb.status = \'aktif\' THEN pb.pengajuan_judul_id END) AS mahasiswa,
                       COUNT(b.id) AS total_bimbingan,
                       SUM(b.status = \'disetujui\') AS disetujui,
                       SUM(b.status = \'diajukan\') AS menunggu,
                       MAX(b.tanggal) AS terakhir
                FROM dosen d
                INNER JOIN users u ON u.id = d.user_id
                INNER JOIN program_studi ps ON ps.id = d.program_studi_id
                LEFT JOIN pembimbing pb ON pb.dosen_id = d.id AND pb.status = \'aktif\'
                LEFT JOIN bimbingan b ON b.pembimbing_id = pb.id';
        $clauses = [];
        $parameters = [];

        if ($programStudiId > 0) {
            $clauses[] = 'd.program_studi_id = ?';
            $parameters[] = $programStudiId;
        }

        if ($fakultasId > 0) {
            $clauses[] = 'ps.fakultas_id = ?';
            $parameters[] = $fakultasId;
        }

        if ($clauses !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $clauses);
        }

        $sql .= ' GROUP BY d.id, u.nama, ps.nama ORDER BY total_bimbingan DESC, u.nama ASC LIMIT 100';

        return $this->db->select($sql, $parameters);
    }
}
