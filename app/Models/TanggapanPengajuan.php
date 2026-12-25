<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Tanggapan dosen atau verifikator terhadap pengajuan judul.
 */
final class TanggapanPengajuan extends Model
{
    protected string $table = 'tanggapan_pengajuan';

    protected array $fillable = ['pengajuan_judul_id', 'user_id', 'isi'];

    /**
     * @return array<int, array<string, mixed>>
     */
    public function forPengajuan(int $pengajuanId): array
    {
        return $this->db->select(
            'SELECT t.*, u.nama
             FROM tanggapan_pengajuan t
             LEFT JOIN users u ON u.id = t.user_id
             WHERE t.pengajuan_judul_id = ?
             ORDER BY t.created_at ASC, t.id ASC',
            [$pengajuanId]
        );
    }
}
