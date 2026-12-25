<?php

declare(strict_types=1);

/** @var array<int, array<string, mixed>> $rows */
/** @var string $status */
/** @var string $q */
/** @var array<int, string> $statusOptions */
/** @var array{prodi_id:int, fakultas_id:int, label:string} $scope */

$deskripsi = 'Manajemen pendaftaran sidang, jadwal, dan penugasan penguji.';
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
                    <th scope="col">Tanggal</th>
                    <th scope="col">Status</th>
                    <th scope="col">Penguji</th>
                    <th scope="col" class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><p class="ui-text text-xs font-medium"><?= e((string) $row['judul']) ?></p></td>
                        <td class="text-xs"><?= e((string) $row['mahasiswa_nama']) ?> &middot; <?= e((string) $row['nim']) ?></td>
                        <td class="text-xs"><?= e($row['tanggal'] !== null ? (string) $row['tanggal'] : '-') ?></td>
                        <td><span class="<?= e(status_badge_class((string) $row['status'])) ?>"><?= e(\App\Services\TugasAkhirService::statusLabel((string) $row['status'])) ?></span></td>
                        <td class="text-xs"><?= e((string) ($row['jumlah_penguji'] ?? 0)) ?></td>
                        <td class="text-right">
                            <a href="<?= e(url('/tugas-akhir/sidang/manajemen/' . $row['id'])) ?>" class="ui-btn ui-btn-secondary ui-btn-sm">Tinjau</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
