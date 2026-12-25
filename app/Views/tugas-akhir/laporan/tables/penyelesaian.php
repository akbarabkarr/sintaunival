<?php

declare(strict_types=1);

use App\Services\TugasAkhirService;

/** @var array<int, array<string, mixed>> $rows */
?>
<?php if ($rows === []): ?>
    <div class="p-6">
        <?php $icon = 'badge-check'; $title = 'Belum ada penyelesaian TA'; $description = 'Belum ada tugas akhir yang selesai pada filter yang dipilih.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
    </div>
<?php else: ?>
    <div class="overflow-x-auto">
        <table class="ui-table">
            <thead>
                <tr>
                    <th>Mahasiswa</th>
                    <th>Judul TA</th>
                    <th>Tahun</th>
                    <th>Status</th>
                    <th>Arsip</th>
                    <th class="text-center">Revisi terbuka</th>
                    <th class="text-center">Dokumen</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td>
                            <p class="font-medium"><?= e((string) $row['mahasiswa_nama']) ?></p>
                            <p class="ui-muted text-xs"><?= e((string) $row['nim']) ?> &middot; <?= e((string) $row['prodi_nama']) ?></p>
                        </td>
                        <td class="max-w-xs"><p class="line-clamp-2 text-sm"><?= e((string) $row['judul']) ?></p></td>
                        <td class="text-xs"><?= e((string) $row['tahun_kode']) ?></td>
                        <td>
                            <?php if ((string) $row['status_penyelesaian'] === 'selesai'): ?>
                                <span class="ui-badge ui-badge-success">Selesai</span>
                            <?php else: ?>
                                <span class="ui-badge ui-badge-neutral">Berjalan</span>
                            <?php endif; ?>
                            <?php if ($row['selesai_at'] !== null): ?>
                                <span class="ui-muted mt-1 block text-[10px]"><?= e(tanggal_indo((string) $row['selesai_at'])) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="text-xs">
                            <?php if (!empty($row['nomor_arsip'])): ?>
                                <p class="font-medium"><?= e((string) $row['nomor_arsip']) ?></p>
                                <p class="ui-muted"><?= e(TugasAkhirService::kategoriArsipLabel($row['kategori'] ?? null)) ?></p>
                            <?php else: ?>
                                <span class="ui-muted">Belum diarsipkan</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center"><?= e((string) (int) $row['revisi_terbuka']) ?></td>
                        <td class="text-center"><?= e((string) (int) $row['dokumen_disetujui']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
