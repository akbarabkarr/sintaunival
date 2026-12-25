<?php

declare(strict_types=1);

/** @var array{prodi_id:int, fakultas_id:int, label:string} $scope */
/** @var array<int, array<string, mixed>> $rows */
/** @var array<string, int> $counts */
/** @var array<int, array<string, mixed>> $statusDistribusi */
/** @var array<int, array<string, mixed>> $dosenActivity */
/** @var array<int, array<string, mixed>> $programStudi */
/** @var int $prodi */
/** @var string $q */
/** @var string $status */
/** @var array<int, string> $statusOptions */
/** @var int $minBimbingan */
/** @var array<string, int> $ringkasan */

$deskripsi = 'Pantau status judul, sebaran pembimbing, progres bimbingan, dan aktivitas dosen.';
$aksiLabel = 'Verifikasi Pengajuan';
$aksiHref = url('/tugas-akhir/verifikasi');
$aksiModal = null;
require APP_PATH . '/Views/components/page-header.php';
?>
<div class="flex flex-wrap items-center gap-2">
    <span class="ui-badge ui-badge-neutral"><?= e($scope['label']) ?></span>
    <span class="ui-badge ui-badge-warning"><?= e((string) $ringkasan['menunggu_keputusan']) ?> menunggu keputusan</span>
</div>

<section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-6">
    <?php
    $kartu = ['label' => 'Mahasiswa', 'nilai' => $ringkasan['total_mahasiswa'], 'ikon' => 'graduation-cap', 'warna' => 'navy', 'caption' => $ringkasan['belum_mengajukan'] . ' belum mengajukan'];
    include APP_PATH . '/Views/components/stat-card.php';
    $kartu = ['label' => 'Pengajuan judul', 'nilai' => $ringkasan['total_ta'], 'ikon' => 'file-text', 'warna' => 'accent', 'caption' => $ringkasan['diterima'] . ' diterima'];
    include APP_PATH . '/Views/components/stat-card.php';
    $kartu = ['label' => 'Dalam bimbingan', 'nilai' => $ringkasan['dalam_bimbingan'], 'ikon' => 'messages-square', 'warna' => 'violet', 'caption' => 'Judul diterima dan punya pembimbing'];
    include APP_PATH . '/Views/components/stat-card.php';
    $kartu = ['label' => 'Memenuhi target', 'nilai' => $ringkasan['memenuhi'], 'ikon' => 'target', 'warna' => 'accent', 'caption' => 'Minimal ' . $minBimbingan . ' bimbingan disetujui'];
    include APP_PATH . '/Views/components/stat-card.php';
    $kartu = ['label' => 'Bimbingan disetujui', 'nilai' => $ringkasan['bimbingan_disetujui'], 'ikon' => 'check-check', 'warna' => 'navy', 'caption' => $ringkasan['bimbingan_total'] . ' sesi tercatat'];
    include APP_PATH . '/Views/components/stat-card.php';
    $kartu = ['label' => 'Arsip TA', 'nilai' => $ringkasan['arsip'], 'ikon' => 'archive', 'warna' => 'amber', 'caption' => 'Tugas akhir terarsip'];
    include APP_PATH . '/Views/components/stat-card.php';
    ?>
</section>

<div class="grid gap-6 xl:grid-cols-3">
    <section class="ui-card p-6">
        <h2 class="ui-heading text-sm font-semibold">Distribusi status judul</h2>
        <div class="mt-5">
            <?php $items = $statusDistribusi; $centerLabel = 'Pengajuan'; include APP_PATH . '/Views/components/donut-chart.php'; ?>
        </div>
    </section>

    <section class="ui-card p-6 xl:col-span-2">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="ui-heading text-sm font-semibold">Aktivitas dosen</h2>
                <p class="ui-muted mt-0.5 text-xs">Sebaran mahasiswa dan jumlah bimbingan per dosen.</p>
            </div>
        </div>
        <div class="mt-5 grid gap-6 lg:grid-cols-2">
            <div>
                <p class="ui-muted mb-3 text-xs font-medium">Mahasiswa bimbingan aktif</p>
                <?php
                $items = [];
                foreach ($dosenActivity as $row) {
                    $items[] = [
                        'label' => (string) $row['nama'],
                        'value' => (int) $row['mahasiswa'],
                        'color' => '#142B4A',
                    ];
                }
                $suffix = ' mhs';
                include APP_PATH . '/Views/components/bar-chart.php';
                ?>
            </div>
            <div>
                <p class="ui-muted mb-3 text-xs font-medium">Sesi bimbingan tercatat</p>
                <?php
                $items = [];
                foreach ($dosenActivity as $row) {
                    $items[] = [
                        'label' => (string) $row['nama'],
                        'value' => (int) $row['total_bimbingan'],
                        'meta' => (int) $row['disetujui'] . ' disetujui, ' . (int) $row['menunggu'] . ' menunggu',
                        'color' => '#3B82F6',
                    ];
                }
                $suffix = ' sesi';
                include APP_PATH . '/Views/components/bar-chart.php';
                ?>
            </div>
        </div>
    </section>
</div>

<section class="ui-card p-5">
    <form method="get" action="<?= e(url('/tugas-akhir/monitoring')) ?>" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="lg:col-span-2">
            <label for="q" class="ui-label">Cari mahasiswa</label>
            <input id="q" name="q" type="search" value="<?= e($q) ?>" placeholder="Nama, NIM, judul, atau pembimbing" class="ui-input">
        </div>
        <div>
            <label for="status" class="ui-label">Status judul</label>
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
            <a href="<?= e(url('/tugas-akhir/monitoring')) ?>" class="ui-btn ui-btn-secondary">Reset</a>
        </div>
    </form>
</section>

<section class="ui-card overflow-hidden">
    <div class="border-b border-[var(--sinta-border)] px-6 py-4">
        <h2 class="ui-heading text-sm font-semibold">Progres per mahasiswa</h2>
        <p class="ui-muted mt-0.5 text-xs">Maksimal 500 mahasiswa sesuai cakupan Anda.</p>
    </div>

    <?php if ($rows === []): ?>
        <div class="p-6">
            <?php $icon = 'clipboard-check'; $title = 'Tidak ada data'; $description = 'Tidak ada mahasiswa yang cocok dengan filter saat ini.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th scope="col">Mahasiswa</th>
                        <th scope="col">Judul</th>
                        <th scope="col">Pembimbing</th>
                        <th scope="col">Status</th>
                        <th scope="col">Bimbingan</th>
                        <th scope="col">Progres</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <?php
                        $statusJudul = (string) ($row['status_pengajuan'] ?? '');
                        $disetujui = (int) $row['disetujui'];
                        $progress = $minBimbingan > 0 ? min(100, (int) round(($disetujui / $minBimbingan) * 100)) : 0;
                        ?>
                        <tr>
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-slate-800 dark:text-slate-100"><?= e((string) $row['nama']) ?></p>
                                <p class="ui-muted mt-0.5 text-[11px]"><?= e((string) $row['nim']) ?> &middot; <?= e((string) $row['prodi_nama']) ?></p>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="max-w-xs truncate text-xs"><?= e((string) ($row['judul'] ?? 'Belum mengajukan')) ?></p>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="max-w-[14rem] truncate text-xs"><?= e((string) ($row['pembimbing'] !== '' ? $row['pembimbing'] : 'Belum ditetapkan')) ?></p>
                            </td>
                            <td class="px-5 py-3.5">
                                <?php if ($statusJudul !== ''): ?>
                                    <span class="<?= e(status_badge_class($statusJudul)) ?>"><?= e(ucfirst($statusJudul)) ?></span>
                                <?php else: ?>
                                    <span class="ui-badge ui-badge-neutral">Belum ada</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-5 py-3.5 text-xs">
                                <?= e((string) $disetujui) ?> disetujui
                                <?php if ((int) $row['menunggu'] > 0): ?>
                                    <span class="ui-muted block text-[10px]"><?= e((string) $row['menunggu']) ?> menunggu</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-2">
                                    <div class="h-1.5 w-20 overflow-hidden rounded-full bg-[var(--sinta-surface-muted)]">
                                        <div class="h-full rounded-full <?= $progress >= 100 ? 'bg-emerald-500' : 'bg-accent-500' ?>" style="width: <?= e((string) $progress) ?>%"></div>
                                    </div>
                                    <span class="ui-muted text-[10px]"><?= e((string) $progress) ?>%</span>
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center justify-end">
                                    <?php if ($row['pengajuan_id'] !== null): ?>
                                        <a href="<?= e(url('/tugas-akhir/verifikasi/' . $row['pengajuan_id'])) ?>" class="ui-btn ui-btn-secondary ui-btn-sm">
                                            <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                                            Tinjau
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
