<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Dokumen revisi yang diunggah mahasiswa. Seluruh versi lama tetap
 * disimpan sebagai riwayat pengumpulan.
 */
final class DokumenRevisi extends Model
{
    protected string $table = 'dokumen_revisi';

    protected array $fillable = [
        'revisi_id',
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
    public function forRevisi(int $revisiId): array
    {
        return $this->db->select(
            'SELECT dr.*, u.nama AS pengunggah_nama, v.nama AS verifikator_nama
             FROM dokumen_revisi dr
             LEFT JOIN users u ON u.id = dr.diunggah_oleh
             LEFT JOIN users v ON v.id = dr.diverifikasi_oleh
             WHERE dr.revisi_id = ?
             ORDER BY dr.versi ASC, dr.id ASC',
            [$revisiId]
        );
    }

    public function nextVersion(int $revisiId): int
    {
        $row = $this->db->selectOne(
            'SELECT MAX(versi) AS versi FROM dokumen_revisi WHERE revisi_id = ?',
            [$revisiId]
        );

        return (int) ($row['versi'] ?? 0) + 1;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function detail(int $id): ?array
    {
        return $this->db->selectOne(
            'SELECT dr.*, r.sidang_id, r.judul AS revisi_judul,
                    p.id AS pengajuan_id, p.judul, m.user_id AS mahasiswa_user_id,
                    m.id AS mahasiswa_id, m.nim, mu.nama AS mahasiswa_nama,
                    ps.id AS prodi_id, ps.nama AS prodi_nama,
                    f.id AS fakultas_id, f.nama AS fakultas_nama
             FROM dokumen_revisi dr
             INNER JOIN revisi r ON r.id = dr.revisi_id
             INNER JOIN sidang s ON s.id = r.sidang_id
             INNER JOIN pengajuan_judul p ON p.id = s.pengajuan_judul_id
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN users mu ON mu.id = m.user_id
             INNER JOIN program_studi ps ON ps.id = m.program_studi_id
             INNER JOIN fakultas f ON f.id = ps.fakultas_id
             WHERE dr.id = ? LIMIT 1',
            [$id]
        );
    }

    /**
     * Menandai hanya versi terbaru agar riwayat versi lama tetap utuh.
     */
    public function tandaiVersiTerbaru(int $revisiId, string $status, ?int $verifikatorId, ?string $catatan): void
    {
        $row = $this->db->selectOne(
            'SELECT id FROM dokumen_revisi WHERE revisi_id = ? ORDER BY versi DESC, id DESC LIMIT 1',
            [$revisiId]
        );

        if ($row === null) {
            return;
        }

        $this->db->execute(
            'UPDATE dokumen_revisi
             SET status = ?, catatan_verifikasi = ?, diverifikasi_oleh = ?, diverifikasi_at = ?, updated_at = ?
             WHERE id = ?',
            [$status, $catatan, $verifikatorId, date('Y-m-d H:i:s'), date('Y-m-d H:i:s'), (int) $row['id']]
        );
    }
}
