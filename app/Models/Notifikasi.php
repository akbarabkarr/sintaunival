<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Notifikasi pengguna yang dibaca melalui Fetch API.
 */
final class Notifikasi extends Model
{
    protected string $table = 'notifikasi';

    protected bool $timestamps = false;

    protected array $fillable = [
        'user_id',
        'judul',
        'pesan',
        'tipe',
        'tautan',
        'dibaca_at',
        'created_at',
    ];

    /**
     * @return array<int, array<string, mixed>>
     */
    public function untukUser(int $userId, int $limit = 10): array
    {
        $limit = max(1, min(50, $limit));

        return $this->db->select(
            "SELECT id, judul, pesan, tipe, tautan, dibaca_at, created_at
             FROM notifikasi
             WHERE user_id = ?
             ORDER BY created_at DESC
             LIMIT {$limit}",
            [$userId]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function semuaUntukUser(int $userId, bool $hanyaBelumDibaca = false, int $limit = 200): array
    {
        $limit = max(1, min(500, $limit));
        $sql = "SELECT id, judul, pesan, tipe, tautan, dibaca_at, created_at
                FROM notifikasi
                WHERE user_id = ?";

        if ($hanyaBelumDibaca) {
            $sql .= ' AND dibaca_at IS NULL';
        }

        $sql .= " ORDER BY created_at DESC LIMIT {$limit}";

        return $this->db->select($sql, [$userId]);
    }

    public function jumlahBelumDibaca(int $userId): int
    {
        $row = $this->db->selectOne(
            'SELECT COUNT(*) AS total FROM notifikasi WHERE user_id = ? AND dibaca_at IS NULL',
            [$userId]
        );

        return (int) ($row['total'] ?? 0);
    }

    public function tandaiDibaca(int $id, int $userId): bool
    {
        return $this->db->execute(
            'UPDATE notifikasi SET dibaca_at = ? WHERE id = ? AND user_id = ? AND dibaca_at IS NULL',
            [date('Y-m-d H:i:s'), $id, $userId]
        );
    }

    public function tandaiSemuaDibaca(int $userId): bool
    {
        return $this->db->execute(
            'UPDATE notifikasi SET dibaca_at = ? WHERE user_id = ? AND dibaca_at IS NULL',
            [date('Y-m-d H:i:s'), $userId]
        );
    }

    public function kirim(
        int $userId,
        string $judul,
        string $pesan,
        string $tipe = 'info',
        ?string $tautan = null
    ): int {
        return $this->create([
            'user_id' => $userId,
            'judul' => $judul,
            'pesan' => $pesan,
            'tipe' => $tipe,
            'tautan' => $tautan,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
