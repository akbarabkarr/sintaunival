<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Fakultas di lingkungan universitas.
 */
final class Fakultas extends Model
{
    protected string $table = 'fakultas';

    protected array $fillable = ['kode', 'nama', 'is_active'];

    /**
     * @return array<int, array<string, mixed>>
     */
    public function withProdiCount(): array
    {
        return $this->db->select(
            'SELECT f.*,
                    (SELECT COUNT(*) FROM program_studi ps WHERE ps.fakultas_id = f.id) AS jumlah_prodi
             FROM fakultas f
             ORDER BY f.nama ASC'
        );
    }
}
