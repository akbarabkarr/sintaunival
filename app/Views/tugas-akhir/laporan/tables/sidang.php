<?php

declare(strict_types=1);

use App\Services\TugasAkhirService;

/** @var array<int, array<string, mixed>> $rows */
?>
<?php if ($rows === []): ?>
    <div class="p-6">
        <?php $icon = 'presentation'; $title = 'Belum ada sidang'; $description = 'Tidak ada pendaftaran sidang pada filter yang dipilih.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
    </div>
<?php else: ?>
    <div class="overflow-x-auto">
        <table class="ui-table">
            <thead>
                <tr>
                    <th>Mahasiswa</th>
                    <th>Jenis</th>
                    <th>Jadwal</th>
                    <th class="text-center">Penguji</th>
                    <th class="text-center">Penilaian</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td>
                            <p class="font-medium"><?= e((string) $row['mahasiswa_nama']) ?></p>
                            <p class="ui-muted text-xs"><?= e((string) $row['nim']) ?> &middot; <?= e((string) $row['prodi_nama']) ?></p>
                        </td>
                        <td class="text-sm"><?= e(ucfirst((string) $row['jenis'])) ?></td>
                        <td class="whitespace-nowrap text-xs">
                            <?= e($row['tanggal'] !== null && $row['tanggal'] !== '' ? tanggal_indo((string) $row['tanggal']) : 'Belum dijadwalkan') ?>
                            <span class="ui-muted block"><?= e((string) ($row['ruang'] ?: '-')) ?></span>
                        </td>
                        <td class="text-center"><?= e((string) (int) $row['jumlah_penguji']) ?></td>
                        <td class="text-center"><?= e((string) (int) $row['jumlah_penilaian']) ?></td>
                        <td><span class="<?= e(status_badge_class((string) $row['status'])) ?>"><?= e(TugasAkhirService::statusLabel((string) $row['status'])) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
