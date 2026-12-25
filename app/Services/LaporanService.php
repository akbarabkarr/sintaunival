<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Query laporan akademik dengan filter fakultas, program studi,
 * dan tahun akademik. Seluruh agregasi dilakukan di database.
 */
final class LaporanService
{
    /**
     * @return array<string, mixed>
     */
    public static function ringkasan(int $programStudiId = 0, int $fakultasId = 0, int $tahunAkademikId = 0): array
    {
        $joins = ' FROM pengajuan_judul p
                   INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
                   INNER JOIN program_studi ps ON ps.id = m.program_studi_id
                   INNER JOIN periode_akademik pa ON pa.id = p.periode_akademik_id
                   INNER JOIN tahun_akademik ta ON ta.id = pa.tahun_akademik_id';
        [$clauses, $params] = self::filters(
            $programStudiId,
            $fakultasId,
            $tahunAkademikId,
            'm.program_studi_id',
            'ps.fakultas_id',
            'p.periode_akademik_id'
        );
        $where = $clauses !== [] ? ' WHERE ' . implode(' AND ', $clauses) : '';

        $mahasiswaTa = self::scalar(
            'SELECT COUNT(DISTINCT p.mahasiswa_id) AS total' . $joins . $where,
            $params
        );

        $pengajuanStatus = [];
        foreach (db()->select(
            'SELECT p.status, COUNT(*) AS total' . $joins . $where . ' GROUP BY p.status',
            $params
        ) as $row) {
            $pengajuanStatus[(string) $row['status']] = (int) $row['total'];
        }

        $bimbingan = db()->selectOne(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN b.status = 'disetujui' THEN 1 ELSE 0 END) AS disetujui,
                    SUM(CASE WHEN b.status = 'diajukan' THEN 1 ELSE 0 END) AS menunggu,
                    COUNT(DISTINCT pb.dosen_id) AS dosen
             FROM bimbingan b
             INNER JOIN pembimbing pb ON pb.id = b.pembimbing_id
             INNER JOIN pengajuan_judul p ON p.id = pb.pengajuan_judul_id
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN program_studi ps ON ps.id = m.program_studi_id
             INNER JOIN periode_akademik pa ON pa.id = p.periode_akademik_id" . $where,
            $params
        ) ?? [];

        [$sidangClauses, $sidangParams] = self::filters(
            $programStudiId,
            $fakultasId,
            $tahunAkademikId,
            'm.program_studi_id',
            'ps.fakultas_id',
            's.periode_akademik_id'
        );
        $sidangWhere = $sidangClauses !== [] ? ' WHERE ' . implode(' AND ', $sidangClauses) : '';
        $sidang = db()->selectOne(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN s.status = 'selesai' THEN 1 ELSE 0 END) AS selesai,
                    SUM(CASE WHEN s.status = 'terjadwal' THEN 1 ELSE 0 END) AS terjadwal
             FROM sidang s
             INNER JOIN pengajuan_judul p ON p.id = s.pengajuan_judul_id
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN program_studi ps ON ps.id = m.program_studi_id" . $sidangWhere,
            $sidangParams
        ) ?? [];

        $hasil = db()->selectOne(
            'SELECT COUNT(*) AS total,
                    SUM(CASE WHEN v.jumlah_penilaian > 0 THEN 1 ELSE 0 END) AS dinilai,
                    AVG(v.nilai_tertimbang) AS rata_rata
             FROM v_nilai_sidang v
             INNER JOIN sidang s ON s.id = v.sidang_id
             INNER JOIN pengajuan_judul p ON p.id = s.pengajuan_judul_id
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN program_studi ps ON ps.id = m.program_studi_id' . $sidangWhere,
            $sidangParams
        ) ?? [];

        $revisiStatus = [];
        foreach (db()->select(
            'SELECT r.status, COUNT(*) AS total
             FROM revisi r
             INNER JOIN sidang s ON s.id = r.sidang_id
             INNER JOIN pengajuan_judul p ON p.id = s.pengajuan_judul_id
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN program_studi ps ON ps.id = m.program_studi_id' . $sidangWhere . '
             GROUP BY r.status',
            $sidangParams
        ) as $row) {
            $revisiStatus[(string) $row['status']] = (int) $row['total'];
        }

        $penyelesaianWhere = $clauses !== []
            ? ' WHERE ' . implode(' AND ', $clauses) . " AND p.status = 'diterima'"
            : " WHERE p.status = 'diterima'";

        $penyelesaian = db()->selectOne(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN p.status_penyelesaian = 'selesai' THEN 1 ELSE 0 END) AS selesai
             FROM pengajuan_judul p
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN program_studi ps ON ps.id = m.program_studi_id
             INNER JOIN periode_akademik pa ON pa.id = p.periode_akademik_id
             INNER JOIN tahun_akademik ta ON ta.id = pa.tahun_akademik_id" . $penyelesaianWhere,
            $params
        ) ?? [];

        $arsip = self::scalar(
            'SELECT COUNT(*) AS total
             FROM arsip_ta a
             INNER JOIN pengajuan_judul p ON p.id = a.pengajuan_judul_id
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN program_studi ps ON ps.id = m.program_studi_id
             INNER JOIN periode_akademik pa ON pa.id = p.periode_akademik_id' . $where,
            $params
        );

        return [
            'mahasiswa_ta' => $mahasiswaTa,
            'pengajuan_status' => $pengajuanStatus,
            'pengajuan_total' => array_sum($pengajuanStatus),
            'bimbingan_total' => (int) ($bimbingan['total'] ?? 0),
            'bimbingan_disetujui' => (int) ($bimbingan['disetujui'] ?? 0),
            'bimbingan_menunggu' => (int) ($bimbingan['menunggu'] ?? 0),
            'dosen_bimbingan' => (int) ($bimbingan['dosen'] ?? 0),
            'sidang_total' => (int) ($sidang['total'] ?? 0),
            'sidang_selesai' => (int) ($sidang['selesai'] ?? 0),
            'sidang_terjadwal' => (int) ($sidang['terjadwal'] ?? 0),
            'hasil_dinilai' => (int) ($hasil['dinilai'] ?? 0),
            'hasil_rata_rata' => round((float) ($hasil['rata_rata'] ?? 0), 2),
            'revisi_status' => $revisiStatus,
            'revisi_total' => array_sum($revisiStatus),
            'revisi_terbuka' => (int) ($revisiStatus['terbuka'] ?? 0),
            'revisi_diajukan' => (int) ($revisiStatus['diajukan'] ?? 0),
            'revisi_disetujui' => (int) ($revisiStatus['disetujui'] ?? 0),
            'penyelesaian_total' => (int) ($penyelesaian['total'] ?? 0),
            'penyelesaian_selesai' => (int) ($penyelesaian['selesai'] ?? 0),
            'arsip_total' => $arsip,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function mahasiswaTa(int $programStudiId = 0, int $fakultasId = 0, int $tahunAkademikId = 0): array
    {
        [$clauses, $params] = self::filters(
            $programStudiId,
            $fakultasId,
            $tahunAkademikId,
            'm.program_studi_id',
            'ps.fakultas_id',
            'p.periode_akademik_id'
        );
        $clauses[] = "p.status = 'diterima'";

        return db()->select(
            "SELECT p.id, p.judul, p.status, p.status_penyelesaian, p.selesai_at,
                    m.nim, u.nama AS mahasiswa_nama, ps.nama AS prodi_nama, ps.jenjang,
                    f.nama AS fakultas_nama, pa.nama AS periode_nama, ta.kode AS tahun_kode,
                    (SELECT GROUP_CONCAT(u2.nama ORDER BY pb.urutan SEPARATOR ', ')
                     FROM pembimbing pb
                     INNER JOIN dosen d2 ON d2.id = pb.dosen_id
                     INNER JOIN users u2 ON u2.id = d2.user_id
                     WHERE pb.pengajuan_judul_id = p.id AND pb.status = 'aktif') AS pembimbing,
                    (SELECT COUNT(*) FROM bimbingan b
                     INNER JOIN pembimbing pb2 ON pb2.id = b.pembimbing_id
                     WHERE pb2.pengajuan_judul_id = p.id AND b.status = 'disetujui') AS bimbingan_disetujui,
                    (SELECT COUNT(*) FROM sidang s WHERE s.pengajuan_judul_id = p.id) AS total_sidang,
                    (SELECT COUNT(*) FROM revisi r
                     INNER JOIN sidang s2 ON s2.id = r.sidang_id
                     WHERE s2.pengajuan_judul_id = p.id AND r.status <> 'disetujui') AS revisi_terbuka,
                    (SELECT COUNT(*) FROM arsip_ta a WHERE a.pengajuan_judul_id = p.id) AS total_arsip
             FROM pengajuan_judul p
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN users u ON u.id = m.user_id
             INNER JOIN program_studi ps ON ps.id = m.program_studi_id
             INNER JOIN fakultas f ON f.id = ps.fakultas_id
             INNER JOIN periode_akademik pa ON pa.id = p.periode_akademik_id
             INNER JOIN tahun_akademik ta ON ta.id = pa.tahun_akademik_id
             WHERE " . implode(' AND ', $clauses) . '
             ORDER BY u.nama ASC LIMIT 500',
            $params
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function pengajuan(int $programStudiId = 0, int $fakultasId = 0, int $tahunAkademikId = 0): array
    {
        [$clauses, $params] = self::filters(
            $programStudiId,
            $fakultasId,
            $tahunAkademikId,
            'm.program_studi_id',
            'ps.fakultas_id',
            'p.periode_akademik_id'
        );
        $where = $clauses !== [] ? ' WHERE ' . implode(' AND ', $clauses) : '';

        return db()->select(
            'SELECT p.id, p.judul, p.status, p.diajukan_at, p.diputuskan_at, p.created_at,
                    m.nim, u.nama AS mahasiswa_nama, ps.nama AS prodi_nama, f.nama AS fakultas_nama,
                    pa.nama AS periode_nama, ta.kode AS tahun_kode,
                    (SELECT COUNT(*) FROM pembimbing pb WHERE pb.pengajuan_judul_id = p.id AND pb.status = \'aktif\') AS jumlah_pembimbing,
                    (SELECT COUNT(*) FROM dokumen_pengajuan dp WHERE dp.pengajuan_judul_id = p.id) AS jumlah_dokumen
             FROM pengajuan_judul p
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN users u ON u.id = m.user_id
             INNER JOIN program_studi ps ON ps.id = m.program_studi_id
             INNER JOIN fakultas f ON f.id = ps.fakultas_id
             INNER JOIN periode_akademik pa ON pa.id = p.periode_akademik_id
             INNER JOIN tahun_akademik ta ON ta.id = pa.tahun_akademik_id' . $where . '
             ORDER BY p.created_at DESC LIMIT 500',
            $params
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function bimbingan(int $programStudiId = 0, int $fakultasId = 0, int $tahunAkademikId = 0): array
    {
        [$clauses, $params] = self::filters(
            $programStudiId,
            $fakultasId,
            $tahunAkademikId,
            'm.program_studi_id',
            'ps.fakultas_id',
            'p.periode_akademik_id'
        );
        $where = $clauses !== [] ? ' WHERE ' . implode(' AND ', $clauses) : '';

        return db()->select(
            'SELECT b.id, b.tanggal, b.topik, b.status, b.created_at,
                    d.nidn, du.nama AS dosen_nama,
                    m.nim, mu.nama AS mahasiswa_nama, ps.nama AS prodi_nama,
                    p.judul, ta.kode AS tahun_kode
             FROM bimbingan b
             INNER JOIN pembimbing pb ON pb.id = b.pembimbing_id
             INNER JOIN dosen d ON d.id = pb.dosen_id
             INNER JOIN users du ON du.id = d.user_id
             INNER JOIN pengajuan_judul p ON p.id = pb.pengajuan_judul_id
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN users mu ON mu.id = m.user_id
             INNER JOIN program_studi ps ON ps.id = m.program_studi_id
             INNER JOIN fakultas f ON f.id = ps.fakultas_id
             INNER JOIN periode_akademik pa ON pa.id = p.periode_akademik_id
             INNER JOIN tahun_akademik ta ON ta.id = pa.tahun_akademik_id' . $where . '
             ORDER BY b.tanggal DESC, b.id DESC LIMIT 500',
            $params
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function sidang(int $programStudiId = 0, int $fakultasId = 0, int $tahunAkademikId = 0): array
    {
        [$clauses, $params] = self::filters(
            $programStudiId,
            $fakultasId,
            $tahunAkademikId,
            'm.program_studi_id',
            'ps.fakultas_id',
            's.periode_akademik_id'
        );
        $where = $clauses !== [] ? ' WHERE ' . implode(' AND ', $clauses) : '';

        return db()->select(
            'SELECT s.id, s.jenis, s.tanggal, s.ruang, s.status, s.created_at,
                    m.nim, u.nama AS mahasiswa_nama, ps.nama AS prodi_nama, f.nama AS fakultas_nama,
                    p.judul, pa.nama AS periode_nama, ta.kode AS tahun_kode,
                    (SELECT COUNT(*) FROM penguji pg WHERE pg.sidang_id = s.id AND pg.status = \'aktif\') AS jumlah_penguji,
                    (SELECT COUNT(*) FROM penilaian pn WHERE pn.sidang_id = s.id) AS jumlah_penilaian
             FROM sidang s
             INNER JOIN pengajuan_judul p ON p.id = s.pengajuan_judul_id
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN users u ON u.id = m.user_id
             INNER JOIN program_studi ps ON ps.id = m.program_studi_id
             INNER JOIN fakultas f ON f.id = ps.fakultas_id
             INNER JOIN periode_akademik pa ON pa.id = s.periode_akademik_id
             INNER JOIN tahun_akademik ta ON ta.id = pa.tahun_akademik_id' . $where . '
             ORDER BY s.tanggal DESC, s.id DESC LIMIT 500',
            $params
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function hasilSidang(int $programStudiId = 0, int $fakultasId = 0, int $tahunAkademikId = 0): array
    {
        [$clauses, $params] = self::filters(
            $programStudiId,
            $fakultasId,
            $tahunAkademikId,
            'm.program_studi_id',
            'ps.fakultas_id',
            's.periode_akademik_id'
        );
        $where = $clauses !== [] ? ' WHERE ' . implode(' AND ', $clauses) : '';

        return db()->select(
            'SELECT s.id, s.jenis, s.tanggal, s.status, p.judul, m.nim,
                    u.nama AS mahasiswa_nama, ps.nama AS prodi_nama, ta.kode AS tahun_kode,
                    v.jumlah_penilaian,
                    ROUND(v.nilai_tertimbang, 2) AS nilai_tertimbang,
                    (SELECT COUNT(*) FROM penguji pg WHERE pg.sidang_id = s.id AND pg.status = \'aktif\') AS jumlah_penguji
             FROM v_nilai_sidang v
             INNER JOIN sidang s ON s.id = v.sidang_id
             INNER JOIN pengajuan_judul p ON p.id = s.pengajuan_judul_id
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN users u ON u.id = m.user_id
             INNER JOIN program_studi ps ON ps.id = m.program_studi_id
             INNER JOIN fakultas f ON f.id = ps.fakultas_id
             INNER JOIN periode_akademik pa ON pa.id = s.periode_akademik_id
             INNER JOIN tahun_akademik ta ON ta.id = pa.tahun_akademik_id' . $where . '
             ORDER BY s.tanggal DESC, s.id DESC LIMIT 500',
            $params
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function revisi(int $programStudiId = 0, int $fakultasId = 0, int $tahunAkademikId = 0): array
    {
        [$clauses, $params] = self::filters(
            $programStudiId,
            $fakultasId,
            $tahunAkademikId,
            'm.program_studi_id',
            'ps.fakultas_id',
            's.periode_akademik_id'
        );
        $where = $clauses !== [] ? ' WHERE ' . implode(' AND ', $clauses) : '';

        return db()->select(
            'SELECT r.id, r.judul, r.status, r.batas_waktu, r.created_at, r.diverifikasi_at,
                    s.jenis AS sidang_jenis, s.tanggal AS sidang_tanggal,
                    p.judul AS judul_ta, m.nim, u.nama AS mahasiswa_nama, ps.nama AS prodi_nama,
                    ta.kode AS tahun_kode,
                    (SELECT COUNT(*) FROM dokumen_revisi dr WHERE dr.revisi_id = r.id) AS jumlah_dokumen,
                    (SELECT COUNT(*) FROM revisi_verifikasi rv WHERE rv.revisi_id = r.id AND rv.status = \'disetujui\') AS jumlah_disetujui,
                    (SELECT COUNT(*) FROM revisi_verifikasi rv2 WHERE rv2.revisi_id = r.id) AS jumlah_verifikasi
             FROM revisi r
             INNER JOIN sidang s ON s.id = r.sidang_id
             INNER JOIN pengajuan_judul p ON p.id = s.pengajuan_judul_id
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN users u ON u.id = m.user_id
             INNER JOIN program_studi ps ON ps.id = m.program_studi_id
             INNER JOIN fakultas f ON f.id = ps.fakultas_id
             INNER JOIN periode_akademik pa ON pa.id = s.periode_akademik_id
             INNER JOIN tahun_akademik ta ON ta.id = pa.tahun_akademik_id' . $where . '
             ORDER BY r.created_at DESC, r.id DESC LIMIT 500',
            $params
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function penyelesaian(int $programStudiId = 0, int $fakultasId = 0, int $tahunAkademikId = 0): array
    {
        [$clauses, $params] = self::filters(
            $programStudiId,
            $fakultasId,
            $tahunAkademikId,
            'm.program_studi_id',
            'ps.fakultas_id',
            'p.periode_akademik_id'
        );
        $clauses[] = "p.status = 'diterima'";

        return db()->select(
            'SELECT p.id, p.judul, p.status_penyelesaian, p.selesai_at, p.created_at,
                    m.nim, u.nama AS mahasiswa_nama, ps.nama AS prodi_nama, ta.kode AS tahun_kode,
                    a.nomor_arsip, a.tanggal_arsip, a.kategori,
                    (SELECT COUNT(*) FROM revisi r
                     INNER JOIN sidang s ON s.id = r.sidang_id
                     WHERE s.pengajuan_judul_id = p.id AND r.status <> \'disetujui\') AS revisi_terbuka,
                    (SELECT COUNT(*) FROM dokumen_akhir da
                     WHERE da.pengajuan_judul_id = p.id AND da.status = \'disetujui\') AS dokumen_disetujui
             FROM pengajuan_judul p
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN users u ON u.id = m.user_id
             INNER JOIN program_studi ps ON ps.id = m.program_studi_id
             INNER JOIN fakultas f ON f.id = ps.fakultas_id
             INNER JOIN periode_akademik pa ON pa.id = p.periode_akademik_id
             INNER JOIN tahun_akademik ta ON ta.id = pa.tahun_akademik_id
             LEFT JOIN arsip_ta a ON a.pengajuan_judul_id = p.id
             WHERE ' . implode(' AND ', $clauses) . '
             ORDER BY p.selesai_at DESC, u.nama ASC LIMIT 500',
            $params
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function aktivitasDosen(int $programStudiId = 0, int $fakultasId = 0, int $tahunAkademikId = 0): array
    {
        $params = [];
        $yearPembimbing = $tahunAkademikId > 0 ? ' AND p.periode_akademik_id = ?' : '';
        $yearBimbingan = $tahunAkademikId > 0 ? ' AND p.periode_akademik_id = ?' : '';
        $yearPenguji = $tahunAkademikId > 0 ? ' AND s.periode_akademik_id = ?' : '';
        $yearPenilaian = $tahunAkademikId > 0 ? ' AND s.periode_akademik_id = ?' : '';
        $yearRevisi = $tahunAkademikId > 0 ? ' AND s.periode_akademik_id = ?' : '';

        $pembimbingSql = "SELECT pb.dosen_id, COUNT(DISTINCT pb.pengajuan_judul_id) AS mahasiswa
                          FROM pembimbing pb
                          INNER JOIN pengajuan_judul p ON p.id = pb.pengajuan_judul_id
                          WHERE pb.status = 'aktif'" . $yearPembimbing . '
                          GROUP BY pb.dosen_id';

        $bimbinganSql = "SELECT pb.dosen_id, COUNT(*) AS total,
                                SUM(CASE WHEN b.status = 'disetujui' THEN 1 ELSE 0 END) AS disetujui
                         FROM bimbingan b
                         INNER JOIN pembimbing pb ON pb.id = b.pembimbing_id
                         INNER JOIN pengajuan_judul p ON p.id = pb.pengajuan_judul_id
                         WHERE 1 = 1" . $yearBimbingan . '
                         GROUP BY pb.dosen_id';

        $pengujiSql = "SELECT pg.dosen_id, COUNT(DISTINCT pg.sidang_id) AS sidang
                       FROM penguji pg
                       INNER JOIN sidang s ON s.id = pg.sidang_id
                       WHERE pg.status = 'aktif'" . $yearPenguji . '
                       GROUP BY pg.dosen_id';

        $penilaianSql = 'SELECT pn.dosen_id, COUNT(*) AS total
                         FROM penilaian pn
                         INNER JOIN sidang s ON s.id = pn.sidang_id
                         WHERE 1 = 1' . $yearPenilaian . '
                         GROUP BY pn.dosen_id';

        $revisiSql = 'SELECT rv.dosen_id, COUNT(*) AS total
                      FROM revisi_verifikasi rv
                      INNER JOIN revisi r ON r.id = rv.revisi_id
                      INNER JOIN sidang s ON s.id = r.sidang_id
                      WHERE 1 = 1' . $yearRevisi . '
                      GROUP BY rv.dosen_id';

        if ($tahunAkademikId > 0) {
            $params = [$tahunAkademikId, $tahunAkademikId, $tahunAkademikId, $tahunAkademikId, $tahunAkademikId];
        }

        $outer = ['d.is_active = 1'];

        if ($programStudiId > 0) {
            $outer[] = 'd.program_studi_id = ?';
            $params[] = $programStudiId;
        }

        if ($fakultasId > 0) {
            $outer[] = 'ps.fakultas_id = ?';
            $params[] = $fakultasId;
        }

        $sql = 'SELECT d.id, d.nidn, u.nama, ps.nama AS prodi_nama, f.nama AS fakultas_nama,
                       COALESCE(pb.mahasiswa, 0) AS mahasiswa_bimbingan,
                       COALESCE(bm.total, 0) AS bimbingan_total,
                       COALESCE(bm.disetujui, 0) AS bimbingan_disetujui,
                       COALESCE(pg.sidang, 0) AS penguji_sidang,
                       COALESCE(pn.total, 0) AS penilaian_total,
                       COALESCE(rv.total, 0) AS verifikasi_revisi
                FROM dosen d
                INNER JOIN users u ON u.id = d.user_id
                INNER JOIN program_studi ps ON ps.id = d.program_studi_id
                INNER JOIN fakultas f ON f.id = ps.fakultas_id
                LEFT JOIN (' . $pembimbingSql . ') pb ON pb.dosen_id = d.id
                LEFT JOIN (' . $bimbinganSql . ') bm ON bm.dosen_id = d.id
                LEFT JOIN (' . $pengujiSql . ') pg ON pg.dosen_id = d.id
                LEFT JOIN (' . $penilaianSql . ') pn ON pn.dosen_id = d.id
                LEFT JOIN (' . $revisiSql . ') rv ON rv.dosen_id = d.id
                WHERE ' . implode(' AND ', $outer) . '
                ORDER BY u.nama ASC LIMIT 300';

        return db()->select($sql, $params);
    }

    /**
     * @return array{0: array<int, string>, 1: array<int, mixed>}
     */
    private static function filters(
        int $programStudiId,
        int $fakultasId,
        int $tahunAkademikId,
        string $programStudiColumn,
        string $fakultasColumn,
        string $periodeColumn
    ): array {
        $clauses = [];
        $params = [];

        if ($programStudiId > 0) {
            $clauses[] = $programStudiColumn . ' = ?';
            $params[] = $programStudiId;
        }

        if ($fakultasId > 0) {
            $clauses[] = $fakultasColumn . ' = ?';
            $params[] = $fakultasId;
        }

        if ($tahunAkademikId > 0) {
            $clauses[] = $periodeColumn . ' IN (SELECT id FROM periode_akademik WHERE tahun_akademik_id = ?)';
            $params[] = $tahunAkademikId;
        }

        return [$clauses, $params];
    }

    /** @param array<int, mixed> $params */
    private static function scalar(string $sql, array $params = []): int
    {
        $row = db()->selectOne($sql, $params);

        return (int) ($row['total'] ?? 0);
    }
}
