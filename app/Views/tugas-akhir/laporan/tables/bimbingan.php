<?php

declare(strict_types=1);

use App\Services\TugasAkhirService;

/** @var array<int, array<string, mixed>> $rows */
?>
<?php if ($rows === []): ?>
    <div class="p-6">
        <?php $icon = 'messages-square'; $title = 'Belum ada aktivitas bimbingan'; $description = 'Tidak ada sesi bimbingan pada filter yang dipilih.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
    </div>
<?php else: ?>
    <div class="overflow-x-auto">
        <table class="ui-table">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Mahasiswa</th>
                    <th>Dosen</th>
                    <th>Topik</th>
                    <th>Tahun</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td class="whitespace-nowrap text-xs"><?= e(tanggal_indo((string) $row['tanggal'])) ?></td>
                        <td>
                            <p class="font-medium"><?= e((string) $row['mahasiswa_nama']) ?></p>
                            <p class="ui-muted text-xs"><?= e((string) $row['nim']) ?> &middot; <?= e((string) $row['prodi_nama']) ?></p>
                        </td>
                        <td class="text-sm"><?= e((string) $row['dosen_nama']) ?></td>
                        <td class="max-w-xs"><p class="line-clamp-2 text-sm"><?= e((string) $row['topik']) ?></p></td>
                        <td class="text-xs"><?= e((string) $row['tahun_kode']) ?></td>
                        <td><span class="<?= e(status_badge_class((string) $row['status'])) ?>"><?= e(TugasAkhirService::statusLabel((string) $row['status'])) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
