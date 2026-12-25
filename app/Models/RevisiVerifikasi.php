<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Keputusan verifikasi revisi oleh masing-masing dosen pembimbing/penguji.
 */
final class RevisiVerifikasi extends Model
{
    protected string $table = 'revisi_verifikasi';

    protected array $fillable = [
        'revisi_id',
        'dosen_id',
        'status',
        'catatan',
    ];

    /**
     * @return array<int, array<string, mixed>>
     */
    public function forRevisi(int $revisiId): array
    {
        return $this->db->select(
            'SELECT rv.*, d.nidn, u.nama AS dosen_nama
             FROM revisi_verifikasi rv
             INNER JOIN dosen d ON d.id = rv.dosen_id
             INNER JOIN users u ON u.id = d.user_id
             WHERE rv.revisi_id = ?
             ORDER BY rv.updated_at DESC, rv.id DESC',
            [$revisiId]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findFor(int $revisiId, int $dosenId): ?array
    {
        return $this->db->selectOne(
            'SELECT * FROM revisi_verifikasi WHERE revisi_id = ? AND dosen_id = ? LIMIT 1',
            [$revisiId, $dosenId]
        );
    }

    public function resetForRevisi(int $revisiId): void
    {
        $this->db->execute(
            "UPDATE revisi_verifikasi
             SET status = 'menunggu', catatan = NULL, updated_at = ?
             WHERE revisi_id = ?",
            [date('Y-m-d H:i:s'), $revisiId]
        );
    }
}
