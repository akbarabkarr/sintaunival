<?php

declare(strict_types=1);

/** @var array<int, array<string, mixed>> $rows */

$deskripsi = 'Rekapitulasi nilai penilaian per sidang.';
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
                    <th scope="col">Mahasiswa</th>
                    <th scope="col">Total</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><p class="ui-text text-xs font-medium"><?= e((string) ($row['sidang']['judul'] ?? '-')) ?></p></td>
                        <td class="text-xs"><?= e((string) ($row['sidang']['mahasiswa_nama'] ?? '-')) ?></td>
                        <td class="text-xs"><?= e((string) number_format((float) $row['total'], 2, ',', '.')) ?></td>
                        <td>
                            <span class="ui-badge <?= $row['selesai'] ? 'ui-badge-success' : 'ui-badge-warning' ?>">
                                <?= $row['selesai'] ? 'Lengkap' : 'Belum lengkap' ?>
                            </span>
                        </td>
                        <td class="text-right">
                            <a href="<?= e(url('/tugas-akhir/rekapitulasi/' . $row['sidang']['id'])) ?>" class="ui-btn ui-btn-secondary ui-btn-sm">Detail</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
