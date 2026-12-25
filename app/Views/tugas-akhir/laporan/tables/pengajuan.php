<?php

declare(strict_types=1);

use App\Services\TugasAkhirService;

/** @var array<int, array<string, mixed>> $rows */
?>
<?php if ($rows === []): ?>
    <div class="p-6">
        <?php $icon = 'file-text'; $title = 'Belum ada pengajuan judul'; $description = 'Tidak ada pengajuan pada filter yang dipilih.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
    </div>
<?php else: ?>
    <div class="overflow-x-auto">
        <table class="ui-table">
            <thead>
                <tr>
                    <th>Mahasiswa</th>
                    <th>Judul</th>
                    <th>Tahun</th>
                    <th class="text-center">Pembimbing</th>
                    <th class="text-center">Dokumen</th>
                    <th>Diajukan</th>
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
                        <td class="max-w-sm"><p class="line-clamp-2 text-sm"><?= e((string) $row['judul']) ?></p></td>
                        <td class="text-xs"><?= e((string) $row['tahun_kode']) ?></td>
                        <td class="text-center"><?= e((string) (int) $row['jumlah_pembimbing']) ?></td>
                        <td class="text-center"><?= e((string) (int) $row['jumlah_dokumen']) ?></td>
                        <td class="whitespace-nowrap text-xs"><?= e(tanggal_indo((string) ($row['diajukan_at'] ?? $row['created_at']))) ?></td>
                        <td><span class="<?= e(status_badge_class((string) $row['status'])) ?>"><?= e(TugasAkhirService::statusLabel((string) $row['status'])) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
