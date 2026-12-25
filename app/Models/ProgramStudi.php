<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Program studi yang berada di bawah fakultas.
 */
final class ProgramStudi extends Model
{
    protected string $table = 'program_studi';

    protected array $fillable = ['fakultas_id', 'kode', 'nama', 'jenjang', 'is_active'];

    /**
     * @return array<int, array<string, mixed>>
     */
    public function withFakultas(): array
    {
        return $this->db->select(
            'SELECT ps.*, f.nama AS fakultas_nama, f.kode AS fakultas_kode
             FROM program_studi ps
             INNER JOIN fakultas f ON f.id = ps.fakultas_id
             ORDER BY f.nama ASC, ps.nama ASC'
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function forSelect(): array
    {
        return $this->db->select(
            'SELECT ps.id, ps.kode, ps.nama, ps.jenjang, f.nama AS fakultas_nama
             FROM program_studi ps
             INNER JOIN fakultas f ON f.id = ps.fakultas_id
             WHERE ps.is_active = 1
             ORDER BY f.nama ASC, ps.nama ASC'
        );
    }
}
