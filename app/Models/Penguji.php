<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Dosen penguji yang ditetapkan pada sebuah sidang.
 */
final class Penguji extends Model
{
    protected string $table = 'penguji';

    protected array $fillable = [
        'sidang_id',
        'dosen_id',
        'urutan',
        'status',
        'catatan',
        'ditetapkan_at',
        'ditetapkan_oleh',
        'dilepas_at',
        'dilepas_oleh',
    ];

    /**
     * @return array<int, array<string, mixed>>
     */
    public function forSidang(int $sidangId): array
    {
        return $this->db->select(
            'SELECT pg.*, d.nidn, u.nama AS dosen_nama
             FROM penguji pg
             INNER JOIN dosen d ON d.id = pg.dosen_id
             INNER JOIN users u ON u.id = d.user_id
             WHERE pg.sidang_id = ?
             ORDER BY pg.urutan ASC',
            [$sidangId]
        );
    }

    /**
     * Seluruh penguji aktif untuk satu sidang.
     *
     * @return array<int, array<string, mixed>>
     */
    public function forSidangActive(int $sidangId): array
    {
        return $this->db->select(
            'SELECT pg.*, d.nidn, u.nama AS dosen_nama
             FROM penguji pg
             INNER JOIN dosen d ON d.id = pg.dosen_id
             INNER JOIN users u ON u.id = d.user_id
             WHERE pg.sidang_id = ? AND pg.status = \'aktif\'
             ORDER BY pg.urutan ASC',
            [$sidangId]
        );
    }

    /**
     * Penguji yang ditugaskan pada sidang milik dosen ini.
     *
     * @return array<int, array<string, mixed>>
     */
    public function forDosen(int $dosenId): array
    {
        return $this->db->select(
            'SELECT pg.sidang_id, pg.urutan FROM penguji pg
             WHERE pg.dosen_id = ? AND pg.status = \'aktif\'
             ORDER BY pg.urutan ASC',
            [$dosenId]
        );
    }

    /**
     * Urutan berikutnya yang tersedia untuk sidang ini.
     *
     * @return array<int, array<string, mixed>>
     */
    public function nextUrutan(int $sidangId): array
    {
        $rows = $this->db->select(
            'SELECT urutan FROM penguji WHERE sidang_id = ? AND status = \'aktif\' ORDER BY urutan',
            [$sidangId]
        );
        $used = array_map(static fn (array $row): int => (int) $row['urutan'], $rows);

        foreach ([1, 2] as $candidate) {
            if (!in_array($candidate, $used, true)) {
                return [['urutan' => $candidate]];
            }
        }

        return [];
    }
}
