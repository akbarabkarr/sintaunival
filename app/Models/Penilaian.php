<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Nilai per komponen yang diberikan oleh dosen penilai pada sidang.
 */
final class Penilaian extends Model
{
    protected string $table = 'penilaian';

    protected array $fillable = [
        'sidang_id',
        'dosen_id',
        'komponen_penilaian_id',
        'nilai',
        'catatan',
        'dinilai_at',
    ];

    /**
     * @return array<int, array<string, mixed>>
     */
    public function forSidang(int $sidangId): array
    {
        return $this->db->select(
            'SELECT pn.*, kp.nama AS komponen_nama, kp.bobot, u.nama AS penilai_nama
             FROM penilaian pn
             INNER JOIN komponen_penilaian kp ON kp.id = pn.komponen_penilaian_id
             INNER JOIN dosen d ON d.id = pn.dosen_id
             INNER JOIN users u ON u.id = d.user_id
             WHERE pn.sidang_id = ?
             ORDER BY kp.id ASC, u.nama ASC',
            [$sidangId]
        );
    }

    /**
     * Seluruh penilaian satu penguji pada satu sidang.
     *
     * @return array<int, array<string, mixed>>
     */
    public function forSidangDosen(int $sidangId, int $dosenId): array
    {
        return $this->db->select(
            'SELECT pn.*, kp.nama AS komponen_nama, kp.bobot, kp.deskripsi, kp.kelompok
             FROM penilaian pn
             INNER JOIN komponen_penilaian kp ON kp.id = pn.komponen_penilaian_id
             WHERE pn.sidang_id = ? AND pn.dosen_id = ?
             ORDER BY kp.id ASC',
            [$sidangId, $dosenId]
        );
    }

    /**
     * Hasil penilaian satu dosen untuk satu komponen pada sidang.
     *
     * @return array<string, mixed>|null
     */
    public function findBySidangDosenKomponen(int $sidangId, int $dosenId, int $komponenId): ?array
    {
        return $this->db->selectOne(
            'SELECT pn.* FROM penilaian pn
             WHERE pn.sidang_id = ? AND pn.dosen_id = ? AND pn.komponen_penilaian_id = ?
             LIMIT 1',
            [$sidangId, $dosenId, $komponenId]
        );
    }
}
