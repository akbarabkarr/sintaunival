<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Pengaturan aplikasi berbentuk pasangan kunci-nilai.
 * Digunakan untuk hal-hal yang dapat diubah tanpa mengubah kode.
 */
final class Pengaturan extends Model
{
    protected string $table = 'pengaturan';

    protected bool $timestamps = false;

    protected array $fillable = ['kunci', 'nilai', 'tipe', 'grup', 'updated_at'];

    public function ambil(string $kunci, ?string $default = null): ?string
    {
        $row = $this->findBy('kunci', $kunci);

        return $row !== null && $row['nilai'] !== null ? (string) $row['nilai'] : $default;
    }

    public function simpan(string $kunci, ?string $nilai, string $tipe = 'string', string $grup = 'umum'): void
    {
        $existing = $this->findBy('kunci', $kunci);

        if ($existing !== null) {
            $this->update((int) $existing['id'], [
                'nilai' => $nilai,
                'tipe' => $tipe,
                'grup' => $grup,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            return;
        }

        $this->create([
            'kunci' => $kunci,
            'nilai' => $nilai,
            'tipe' => $tipe,
            'grup' => $grup,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
