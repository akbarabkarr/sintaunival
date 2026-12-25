<?php

declare(strict_types=1);

/** @var array<int, array<string, mixed>> $rows */
?>
<?php if ($rows === []): ?>
    <div class="p-6">
        <?php $icon = 'graduation-cap'; $title = 'Belum ada mahasiswa tugas akhir'; $description = 'Belum ada pengajuan judul yang diterima pada filter ini.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
    </div>
<?php else: ?>
    <div class="overflow-x-auto">
        <table class="ui-table">
            <thead>
                <tr>
                    <th>Mahasiswa</th>
                    <th>Judul TA</th>
                    <th>Pembimbing</th>
                    <th class="text-center">Bimbingan</th>
                    <th class="text-center">Sidang</th>
                    <th>Tahun</th>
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
                        </td>
                        <td class="max-w-[14rem] text-xs"><?= e((string) ($row['pembimbing'] ?? '-')) ?></td>
                        <td class="text-center"><?= e((string) (int) $row['bimbingan_disetujui']) ?></td>
                        <td class="text-center"><?= e((string) (int) $row['total_sidang']) ?></td>
                        <td class="text-xs"><?= e((string) $row['tahun_kode']) ?></td>
                        <td>
                            <?php if ((string) $row['status_penyelesaian'] === 'selesai'): ?>
                                <span class="ui-badge ui-badge-success">Selesai</span>
                            <?php elseif ((int) $row['revisi_terbuka'] > 0): ?>
                                <span class="ui-badge ui-badge-warning">Revisi</span>
                            <?php else: ?>
                                <span class="ui-badge ui-badge-neutral">Berjalan</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
