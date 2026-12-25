<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Tahun akademik, misalnya "2025/2026".
 */
final class TahunAkademik extends Model
{
    protected string $table = 'tahun_akademik';

    protected array $fillable = ['kode', 'tanggal_mulai', 'tanggal_selesai', 'is_active'];

    /**
     * @return array<int, array<string, mixed>>
     */
    public function allOrdered(): array
    {
        return $this->db->select(
            'SELECT * FROM tahun_akademik ORDER BY tanggal_mulai DESC, kode DESC'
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
