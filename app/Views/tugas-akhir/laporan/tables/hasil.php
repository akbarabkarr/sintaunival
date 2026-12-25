<?php

declare(strict_types=1);

use App\Services\TugasAkhirService;

/** @var array<int, array<string, mixed>> $rows */
?>
<?php if ($rows === []): ?>
    <div class="p-6">
        <?php $icon = 'chart-no-axes-combined'; $title = 'Belum ada hasil sidang'; $description = 'Belum ada sidang dengan penilaian pada filter yang dipilih.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
    </div>
<?php else: ?>
    <div class="overflow-x-auto">
        <table class="ui-table">
            <thead>
                <tr>
                    <th>Mahasiswa</th>
                    <th>Jenis</th>
                    <th>Tanggal</th>
                    <th class="text-right">Nilai</th>
                    <th class="text-center">Dinilai</th>
                    <th>Status sidang</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <?php $nilai = (float) ($row['nilai_tertimbang'] ?? 0); $lengkap = (int) $row['jumlah_penilaian'] >= (int) $row['jumlah_penguji'] && (int) $row['jumlah_penguji'] > 0; ?>
                    <tr>
                        <td>
                            <p class="font-medium"><?= e((string) $row['mahasiswa_nama']) ?></p>
                            <p class="ui-muted text-xs"><?= e((string) $row['nim']) ?> &middot; <?= e((string) $row['prodi_nama']) ?></p>
                        </td>
                        <td class="text-sm"><?= e(ucfirst((string) $row['jenis'])) ?></td>
                        <td class="whitespace-nowrap text-xs"><?= e($row['tanggal'] !== null && $row['tanggal'] !== '' ? tanggal_indo((string) $row['tanggal']) : '-') ?></td>
                        <td class="text-right font-semibold tabular-nums"><?= e(number_format($nilai, 2, ',', '.')) ?></td>
                        <td class="text-center text-xs"><?= e((string) (int) $row['jumlah_penilaian']) ?>/<?= e((string) (int) $row['jumlah_penguji']) ?></td>
                        <td>
                            <span class="<?= e(status_badge_class((string) $row['status'])) ?>"><?= e(TugasAkhirService::statusLabel((string) $row['status'])) ?></span>
                            <?php if ($lengkap): ?><span class="ui-badge ui-badge-success ml-1">Lengkap</span><?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
