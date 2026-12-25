<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * Role pengguna: admin, mahasiswa, dosen (dapat dikembangkan).
 */
final class Role extends Model
{
    protected string $table = 'roles';

    protected array $fillable = ['nama', 'slug', 'deskripsi'];

    /**
     * @return array<string, mixed>|null
     */
    public function findBySlug(string $slug): ?array
    {
        return $this->findBy('slug', $slug);
    }
}
