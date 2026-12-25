<?php

declare(strict_types=1);

/** @var array<int, array<string, mixed>> $rows */
?>
<?php if ($rows === []): ?>
    <div class="p-6">
        <?php $icon = 'users-round'; $title = 'Belum ada aktivitas dosen'; $description = 'Belum ada data dosen pada filter yang dipilih.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
    </div>
<?php else: ?>
    <div class="overflow-x-auto">
        <table class="ui-table">
            <thead>
                <tr>
                    <th>Dosen</th>
                    <th>Program studi</th>
                    <th class="text-center">Mahasiswa</th>
                    <th class="text-center">Bimbingan</th>
                    <th class="text-center">Disetujui</th>
                    <th class="text-center">Penguji</th>
                    <th class="text-center">Penilaian</th>
                    <th class="text-center">Verifikasi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td>
                            <p class="font-medium"><?= e((string) $row['nama']) ?></p>
                            <p class="ui-muted text-xs"><?= e((string) ($row['nidn'] ?: 'NIDN belum diisi')) ?></p>
                        </td>
                        <td class="text-xs">
                            <?= e((string) $row['prodi_nama']) ?>
                            <span class="ui-muted block"><?= e((string) $row['fakultas_nama']) ?></span>
                        </td>
                        <td class="text-center"><?= e((string) (int) $row['mahasiswa_bimbingan']) ?></td>
                        <td class="text-center"><?= e((string) (int) $row['bimbingan_total']) ?></td>
                        <td class="text-center"><?= e((string) (int) $row['bimbingan_disetujui']) ?></td>
                        <td class="text-center"><?= e((string) (int) $row['penguji_sidang']) ?></td>
                        <td class="text-center"><?= e((string) (int) $row['penilaian_total']) ?></td>
                        <td class="text-center"><?= e((string) (int) $row['verifikasi_revisi']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
