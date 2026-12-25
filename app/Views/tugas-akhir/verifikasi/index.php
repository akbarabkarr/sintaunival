<?php

declare(strict_types=1);

/** @var array<int, array<string, mixed>> $rows */
/** @var array<string, int> $statusCounts */
/** @var string $status */
/** @var string $q */
/** @var int $prodi */
/** @var array<int, array<string, mixed>> $programStudi */
/** @var array{prodi_id:int, fakultas_id:int, label:string} $scope */
/** @var array<int, string> $statusOptions */
/** @var int $pending */

$deskripsi = 'Tinjau pengajuan judul, beri keputusan sesuai kewenangan, dan tetapkan pembimbing.';
$aksiLabel = null;
$aksiHref = null;
$aksiModal = null;
require APP_PATH . '/Views/components/page-header.php';
?>
<div class="flex flex-wrap items-center gap-2">
    <span class="ui-badge ui-badge-neutral"><?= e($scope['label']) ?></span>
    <span class="ui-badge <?= $pending > 0 ? 'ui-badge-warning' : 'ui-badge-success' ?>"><?= e((string) $pending) ?> menunggu keputusan</span>
</div>

<section class="ui-card p-5">
    <form method="get" action="<?= e(url('/tugas-akhir/verifikasi')) ?>" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="lg:col-span-2">
            <label for="q" class="ui-label">Cari</label>
            <input id="q" name="q" type="search" value="<?= e($q) ?>" placeholder="Nama, NIM, atau judul"
                   class="ui-input">
        </div>
        <div>
            <label for="status" class="ui-label">Status</label>
            <select id="status" name="status" class="ui-input">
                <option value="">Semua status</option>
                <?php foreach ($statusOptions as $option): ?>
                    <option value="<?= e($option) ?>" <?= $status === $option ? 'selected' : '' ?>>
                        <?= e(ucfirst(str_replace('_', ' ', $option))) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="prodi" class="ui-label">Program studi</label>
            <select id="prodi" name="prodi" class="ui-input" <?= $scope['prodi_id'] > 0 ? 'disabled' : '' ?>>
                <option value="0">Semua program studi</option>
                <?php foreach ($programStudi as $row): ?>
                    <option value="<?= e((string) $row['id']) ?>" <?= $prodi === (int) $row['id'] ? 'selected' : '' ?>>
                        <?= e((string) $row['nama']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if ($scope['prodi_id'] > 0): ?>
                <input type="hidden" name="prodi" value="<?= e((string) $scope['prodi_id']) ?>">
            <?php endif; ?>
        </div>
        <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-4">
            <button type="submit" class="ui-btn ui-btn-primary">
                <i data-lucide="search" class="h-4 w-4"></i>
                Terapkan
            </button>
            <a href="<?= e(url('/tugas-akhir/verifikasi')) ?>" class="ui-btn ui-btn-secondary">Reset</a>
            <a href="<?= e(url('/tugas-akhir/monitoring')) ?>" class="ui-btn ui-btn-ghost">
                <i data-lucide="clipboard-check" class="h-4 w-4"></i>
                Monitoring
            </a>
        </div>
    </form>
</section>

<section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
    <?php foreach ($statusOptions as $option): ?>
        <?php
        $kartu = [
            'label' => ucfirst(str_replace('_', ' ', $option)),
            'nilai' => (int) ($statusCounts[$option] ?? 0),
            'ikon' => 'file-text',
            'warna' => $option === 'diterima' ? 'accent' : ($option === 'ditolak' ? 'amber' : 'navy'),
            'caption' => 'Pengajuan berstatus ' . strtolower($option),
        ];
        include APP_PATH . '/Views/components/stat-card.php';
        ?>
    <?php endforeach; ?>
</section>

<section class="ui-card overflow-hidden">
    <div class="border-b border-[var(--sinta-border)] px-6 py-4">
        <h2 class="ui-heading text-sm font-semibold">Daftar pengajuan</h2>
        <p class="ui-muted mt-0.5 text-xs">Maksimal 300 pengajuan terbaru sesuai cakupan Anda.</p>
    </div>

    <?php if ($rows === []): ?>
        <div class="p-6">
            <?php $icon = 'inbox'; $title = 'Tidak ada pengajuan'; $description = 'Tidak ada pengajuan yang cocok dengan filter saat ini.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th scope="col">Mahasiswa</th>
                        <th scope="col">Judul</th>
                        <th scope="col">Program Studi</th>
                        <th scope="col">Status</th>
                        <th scope="col">Pembimbing</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-slate-800 dark:text-slate-100"><?= e((string) $row['nama']) ?></p>
                                <p class="ui-muted mt-0.5 text-[11px]"><?= e((string) $row['nim']) ?></p>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="max-w-md truncate text-xs"><?= e((string) $row['judul']) ?></p>
                                <p class="ui-muted mt-0.5 text-[10px]"><?= e(tanggal_indo((string) $row['created_at'])) ?></p>
                            </td>
                            <td class="px-5 py-3.5 text-xs"><?= e((string) $row['prodi_nama']) ?></td>
                            <td class="px-5 py-3.5">
                                <span class="<?= e(status_badge_class((string) $row['status'])) ?>"><?= e(ucfirst((string) $row['status'])) ?></span>
                            </td>
                            <td class="px-5 py-3.5 text-xs"><?= e((string) ($row['jumlah_pembimbing'] ?? 0)) ?> orang</td>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center justify-end">
                                    <a href="<?= e(url('/tugas-akhir/verifikasi/' . $row['id'])) ?>" class="ui-btn ui-btn-secondary ui-btn-sm">
                                        <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                                        Tinjau
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
