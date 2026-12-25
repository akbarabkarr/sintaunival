<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Catatan dan tanggapan pada sebuah revisi. Dipakai sebagai riwayat
 * perubahan yang dapat dibaca mahasiswa dan dosen.
 */
final class RevisiCatatan extends Model
{
    protected string $table = 'revisi_catatan';

    protected array $fillable = [
        'revisi_id',
        'user_id',
        'tipe',
        'isi',
    ];

    /**
     * @return array<int, array<string, mixed>>
     */
    public function forRevisi(int $revisiId): array
    {
        return $this->db->select(
            'SELECT rc.*, u.nama AS user_nama
             FROM revisi_catatan rc
             LEFT JOIN users u ON u.id = rc.user_id
             WHERE rc.revisi_id = ?
             ORDER BY rc.created_at ASC, rc.id ASC',
            [$revisiId]
        );
    }
}
