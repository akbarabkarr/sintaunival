<?php

declare(strict_types=1);

use App\Services\TugasAkhirService;

/** @var array<int, array<string, mixed>> $rows */
/** @var array<string, int> $statusCounts */
/** @var string $status */
/** @var string $q */
/** @var array<int, string> $statusOptions */
/** @var array{prodi_id:int, fakultas_id:int, label:string} $scope */

$deskripsi = 'Periksa kelengkapan dokumen akhir, berikan catatan, dan setujui atau tolak sesuai kewenangan.';
$aksiLabel = null;
$aksiHref = null;
$aksiModal = null;
require APP_PATH . '/Views/components/page-header.php';
?>
<div class="flex flex-wrap items-center gap-2">
    <span class="ui-badge ui-badge-neutral"><?= e($scope['label']) ?></span>
    <span class="ui-badge <?= ((int) ($statusCounts['diajukan'] ?? 0)) > 0 ? 'ui-badge-warning' : 'ui-badge-success' ?>">
        <?= e((string) ((int) ($statusCounts['diajukan'] ?? 0))) ?> dokumen menunggu
    </span>
</div>

<section class="ui-card p-5">
    <form method="get" action="<?= e(url('/tugas-akhir/verifikasi-dokumen')) ?>" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="lg:col-span-2">
            <label for="q" class="ui-label">Cari</label>
            <input id="q" name="q" type="search" value="<?= e($q) ?>" placeholder="Nama, NIM, atau judul TA" class="ui-input">
        </div>
        <div>
            <label for="status" class="ui-label">Status dokumen</label>
            <select id="status" name="status" class="ui-input">
                <option value="">Semua status</option>
                <?php foreach ($statusOptions as $option): ?>
                    <option value="<?= e($option) ?>" <?= $status === $option ? 'selected' : '' ?>>
                        <?= e(TugasAkhirService::statusDokumenAkhirLabel($option)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="ui-btn ui-btn-primary">
                <i data-lucide="search" class="h-4 w-4"></i>
                Terapkan
            </button>
            <a href="<?= e(url('/tugas-akhir/verifikasi-dokumen')) ?>" class="ui-btn ui-btn-secondary">Reset</a>
        </div>
    </form>
</section>

<section class="ui-card overflow-hidden">
    <div class="border-b border-[var(--sinta-border)] px-6 py-4">
        <h2 class="ui-heading text-sm font-semibold">Pengajuan dengan dokumen akhir</h2>
        <p class="ui-muted mt-0.5 text-xs">Maksimal 300 pengajuan terbaru sesuai cakupan Anda.</p>
    </div>

    <?php if ($rows === []): ?>
        <div class="p-6">
            <?php $icon = 'file-check'; $title = 'Tidak ada dokumen'; $description = 'Belum ada dokumen akhir yang cocok dengan filter saat ini.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th scope="col">Mahasiswa</th>
                        <th scope="col">Judul TA</th>
                        <th scope="col">Program Studi</th>
                        <th scope="col">Dokumen</th>
                        <th scope="col">Menunggu</th>
                        <th scope="col">Disetujui</th>
                        <th scope="col">Ditolak</th>
                        <th scope="col">Status TA</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td class="px-5 py-3.5">
                                <p class="text-xs font-medium"><?= e((string) $row['mahasiswa_nama']) ?></p>
                                <p class="ui-muted mt-0.5 text-[10px]"><?= e((string) $row['nim']) ?></p>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="max-w-sm truncate text-xs"><?= e((string) $row['judul']) ?></p>
                                <p class="ui-muted mt-0.5 text-[10px]">Terakhir: <?= e(tanggal_indo((string) ($row['terakhir_diunggah'] ?? ''), true)) ?></p>
                            </td>
                            <td class="px-5 py-3.5 text-xs"><?= e((string) $row['prodi_nama']) ?></td>
                            <td class="px-5 py-3.5 text-xs"><?= e((string) $row['total_dokumen']) ?></td>
                            <td class="px-5 py-3.5">
                                <span class="<?= (int) $row['menunggu'] > 0 ? 'ui-badge ui-badge-warning' : 'ui-badge ui-badge-neutral' ?>"><?= e((string) $row['menunggu']) ?></span>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="ui-badge ui-badge-success"><?= e((string) $row['disetujui']) ?></span>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="<?= (int) $row['ditolak'] > 0 ? 'ui-badge ui-badge-danger' : 'ui-badge ui-badge-neutral' ?>"><?= e((string) $row['ditolak']) ?></span>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="<?= e(status_badge_class((string) $row['status_penyelesaian'])) ?>">
                                    <?= e(ucfirst((string) $row['status_penyelesaian'])) ?>
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <a href="<?= e(url('/tugas-akhir/verifikasi-dokumen/' . $row['id'])) ?>" class="ui-btn ui-btn-secondary ui-btn-sm">
                                    <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                                    Tinjau
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
