<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Periode akademik (semester) di dalam tahun akademik.
 */
final class PeriodeAkademik extends Model
{
    protected string $table = 'periode_akademik';

    protected array $fillable = [
        'tahun_akademik_id',
        'nama',
        'jenis',
        'tanggal_mulai',
        'tanggal_selesai',
        'is_active',
    ];

    /**
     * @return array<int, array<string, mixed>>
     */
    public function withTahun(): array
    {
        return $this->db->select(
            'SELECT p.*, t.kode AS tahun_kode
             FROM periode_akademik p
             INNER JOIN tahun_akademik t ON t.id = p.tahun_akademik_id
             ORDER BY t.tanggal_mulai DESC, p.tanggal_mulai DESC'
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function active(): ?array
    {
        return $this->findBy('is_active', 1);
    }
}
