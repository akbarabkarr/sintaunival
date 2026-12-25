<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Logger;
use App\Core\Model;
use App\Core\Request;
use Throwable;

/**
 * Riwayat aktivitas penting pengguna untuk keperluan audit.
 */
final class LogAktivitas extends Model
{
    protected string $table = 'log_aktivitas';

    protected bool $timestamps = false;

    protected array $fillable = [
        'user_id',
        'aksi',
        'entitas',
        'entitas_id',
        'deskripsi',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    public function catat(
        ?int $userId,
        string $aksi,
        ?string $entitas = null,
        ?int $entitasId = null,
        ?string $deskripsi = null
    ): void {
        $request = Request::instance();

        try {
            $this->create([
                'user_id' => $userId,
                'aksi' => $aksi,
                'entitas' => $entitas,
                'entitas_id' => $entitasId,
                'deskripsi' => $deskripsi,
                'ip_address' => $request?->ip(),
                'user_agent' => $request !== null ? mb_substr($request->userAgent(), 0, 255) : null,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (Throwable $exception) {
            // Jangan pernah menggagalkan alur utama hanya karena log gagal ditulis.
            Logger::warning('Gagal menulis log aktivitas', ['message' => $exception->getMessage()]);
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function latest(int $limit = 50): array
    {
        $limit = max(1, min(200, $limit));

        return $this->db->select(
            "SELECT l.*, u.nama AS user_nama
             FROM log_aktivitas l
             LEFT JOIN users u ON u.id = l.user_id
             ORDER BY l.created_at DESC
             LIMIT {$limit}"
        );
    }
}
