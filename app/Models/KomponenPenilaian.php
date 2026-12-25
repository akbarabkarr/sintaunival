<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Komponen penilaian sidang. Bobot ditentukan oleh universitas
 * melalui pengaturan, bukan ditetapkan di dalam kode.
 */
final class KomponenPenilaian extends Model
{
    protected string $table = 'komponen_penilaian';

    protected array $fillable = ['nama', 'deskripsi', 'kelompok', 'bobot', 'is_active'];

    /**
     * @return array<int, array<string, mixed>>
     */
    public function active(): array
    {
        return $this->where(['is_active' => 1], 'id ASC');
    }
}
