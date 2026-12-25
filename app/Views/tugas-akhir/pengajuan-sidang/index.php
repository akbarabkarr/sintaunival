<?php

declare(strict_types=1);

/** @var array<int, array<string, mixed>> $rows */

$deskripsi = 'Jadwal sidang dan informasi penguji untuk Anda.';
$aksiLabel = null;
$aksiHref = null;
$aksiModal = null;
require APP_PATH . '/Views/components/page-header.php';
?>
<section class="ui-card p-5">
    <div class="overflow-x-auto">
        <table class="ui-table">
            <thead>
                <tr>
                    <th scope="col">Judul</th>
                    <th scope="col">Tanggal</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><p class="ui-text text-xs font-medium"><?= e((string) ($row['judul'] ?? '-')) ?></p></td>
                        <td class="text-xs"><?= e($row['tanggal'] !== null ? (string) $row['tanggal'] : '-') ?></td>
                        <td><span class="<?= e(status_badge_class((string) ($row['status'] ?? ''))) ?>"><?= e(\App\Services\TugasAkhirService::statusLabel((string) ($row['status'] ?? ''))) ?></span></td>
                        <td class="text-right">
                            <a href="<?= e(url('/tugas-akhir/pengajuan-sidang/' . $row['id'])) ?>" class="ui-btn ui-btn-secondary ui-btn-sm">Detail</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
