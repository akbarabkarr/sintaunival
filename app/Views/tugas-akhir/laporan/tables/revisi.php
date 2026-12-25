<?php

declare(strict_types=1);

use App\Services\TugasAkhirService;

/** @var array<int, array<string, mixed>> $rows */
?>
<?php if ($rows === []): ?>
    <div class="p-6">
        <?php $icon = 'file-pen-line'; $title = 'Belum ada revisi'; $description = 'Tidak ada catatan revisi pada filter yang dipilih.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
    </div>
<?php else: ?>
    <div class="overflow-x-auto">
        <table class="ui-table">
            <thead>
                <tr>
                    <th>Mahasiswa</th>
                    <th>Revisi</th>
                    <th>Sidang</th>
                    <th>Batas waktu</th>
                    <th class="text-center">Dokumen</th>
                    <th class="text-center">Persetujuan</th>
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
                        <td class="max-w-xs">
                            <p class="line-clamp-2 text-sm"><?= e((string) $row['judul']) ?></p>
                            <p class="ui-muted mt-0.5 line-clamp-1 text-xs"><?= e((string) $row['judul_ta']) ?></p>
                        </td>
                        <td class="text-xs"><?= e(ucfirst((string) $row['sidang_jenis'])) ?></td>
                        <td class="whitespace-nowrap text-xs"><?= e($row['batas_waktu'] !== null ? tanggal_indo((string) $row['batas_waktu']) : '-') ?></td>
                        <td class="text-center"><?= e((string) (int) $row['jumlah_dokumen']) ?></td>
                        <td class="text-center text-xs"><?= e((string) (int) $row['jumlah_disetujui']) ?>/<?= e((string) (int) $row['jumlah_verifikasi']) ?></td>
                        <td><span class="<?= e(status_badge_class((string) $row['status'])) ?>"><?= e(TugasAkhirService::revisiStatusLabel((string) $row['status'])) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
