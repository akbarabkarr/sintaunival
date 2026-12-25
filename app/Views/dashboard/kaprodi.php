<?php

declare(strict_types=1);

/** @var array<int, array<string, mixed>> $statistik */
/** @var array<int, array<string, mixed>> $distribusi */
/** @var array<int, array<string, mixed>> $pengajuanPending */
/** @var array<int, array<string, mixed>> $bebanDosen */
/** @var array<string, int> $rekap */
/** @var array<int, array<string, mixed>> $grafikPenyelesaian */
/** @var array<string, array<int, array<string, mixed>>> $tugasSaya */
/** @var int $totalMahasiswaProdi */
/** @var string $cakupan */
/** @var string $deskripsi */
/** @var array<int, array<string, mixed>> $actions */
/** @var array<string, mixed>|null $currentUser */
/** @var string|null $catatanProfil */

$currentUser = $currentUser ?? current_user();
$bebanMaksimal = 1;
foreach ($bebanDosen as $dosen) {
    $bebanMaksimal = max($bebanMaksimal, (int) $dosen['jumlah']);
}
$rekapBimbingan = (int) ($rekap['bimbingan_total'] ?? 0);
$rekapBimbinganDisetujui = (int) ($rekap['bimbingan_disetujui'] ?? 0);
$rekapSidang = (int) ($rekap['sidang_total'] ?? 0);
$rekapSidangSelesai = (int) ($rekap['sidang_selesai'] ?? 0);
$tugasPembimbing = [
    'advisees' => $tugasSaya['advisees'] ?? [],
    'menunggu' => $tugasSaya['menunggu'] ?? [],
    'jadwal' => $tugasSaya['jadwal'] ?? [],
];
$tugasPenguji = [
    'sidang' => $tugasSaya['sidang'] ?? [],
    'revisi' => $tugasSaya['revisi'] ?? [],
    'penilaian' => $tugasSaya['penilaian'] ?? [],
];
?>

<div class="space-y-6">
    <?php
    $minimalBanner = true;
    include APP_PATH . '/Views/components/welcome-banner.php';
    ?>

    <?php if (!empty($catatanProfil)): ?>
        <div class="flex items-start gap-3 rounded-2xl border border-amber-500/25 bg-amber-500/10 px-4 py-3 text-sm text-amber-800 dark:text-amber-200">
            <i data-lucide="info" class="mt-0.5 h-5 w-5 flex-none"></i>
            <p><?= e($catatanProfil) ?></p>
        </div>
    <?php endif; ?>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <?php foreach ($statistik as $kartu): ?>
            <?php include APP_PATH . '/Views/components/stat-card.php'; ?>
        <?php endforeach; ?>
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <section class="ui-card p-6 xl:col-span-1">
            <div class="mb-5 flex items-start justify-between gap-3">
                <div>
                    <h2 class="ui-heading text-sm font-semibold">Distribusi Status TA</h2>
                    <p class="ui-muted mt-0.5 text-[11px]">Pengajuan judul pada program studi</p>
                </div>
                <span class="ui-badge ui-badge-navy"><?= e((string) $totalMahasiswaProdi) ?> mahasiswa</span>
            </div>
            <?php $items = $distribusi; $centerLabel = 'Pengajuan'; include APP_PATH . '/Views/components/donut-chart.php'; ?>
        </section>

        <section class="ui-card p-6 xl:col-span-2">
            <div class="mb-5 flex items-start justify-between gap-3">
                <div>
                    <h2 class="ui-heading text-sm font-semibold">Grafik Penyelesaian TA</h2>
                    <p class="ui-muted mt-0.5 text-[11px]">Perbandingan mahasiswa selesai, berjalan, dan belum mengajukan</p>
                </div>
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-300">
                    <i data-lucide="chart-no-axes-column" class="h-5 w-5"></i>
                </span>
            </div>
            <?php $items = $grafikPenyelesaian; $suffix = ' mahasiswa'; include APP_PATH . '/Views/components/bar-chart.php'; ?>

            <div class="mt-6 grid gap-3 sm:grid-cols-2">
                <div class="rounded-xl border border-[var(--sinta-border)] bg-[var(--sinta-surface-muted)] p-4">
                    <p class="ui-muted text-[10px] font-semibold uppercase tracking-wide">Bimbingan tercatat</p>
                    <p class="ui-heading mt-1 text-2xl font-bold"><?= e(number_format($rekapBimbingan, 0, ',', '.')) ?></p>
                    <p class="ui-muted mt-1 text-[10px]"><?= e(number_format($rekapBimbinganDisetujui, 0, ',', '.')) ?> disetujui pembimbing</p>
                </div>
                <div class="rounded-xl border border-[var(--sinta-border)] bg-[var(--sinta-surface-muted)] p-4">
                    <p class="ui-muted text-[10px] font-semibold uppercase tracking-wide">Sidang tercatat</p>
                    <p class="ui-heading mt-1 text-2xl font-bold"><?= e(number_format($rekapSidang, 0, ',', '.')) ?></p>
                    <p class="ui-muted mt-1 text-[10px]"><?= e(number_format($rekapSidangSelesai, 0, ',', '.')) ?> sidang selesai</p>
                </div>
            </div>
        </section>
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <section id="monitoring" class="ui-card overflow-hidden xl:col-span-2">
            <div class="flex items-center justify-between gap-3 border-b border-[var(--sinta-border)] px-6 py-4">
                <div>
                    <h2 class="ui-heading text-sm font-semibold">Pengajuan Judul</h2>
                    <p class="ui-muted mt-0.5 text-[11px]">Administrasi yang membutuhkan keputusan program studi</p>
                </div>
                <span class="ui-badge <?= $pengajuanPending === [] ? 'ui-badge-success' : 'ui-badge-warning' ?>">
                    <?= e((string) count($pengajuanPending)) ?> menunggu
                </span>
            </div>

            <?php if ($pengajuanPending === []): ?>
                <?php $icon = 'clipboard-check'; $title = 'Tidak ada pengajuan tertunda'; $description = 'Seluruh pengajuan judul pada program studi sudah diproses.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
            <?php else: ?>
                <div class="ui-table-wrap">
                    <table class="ui-table">
                        <thead>
                            <tr>
                                <th scope="col">Mahasiswa</th>
                                <th scope="col">Judul</th>
                                <th scope="col">Status</th>
                                <th scope="col">Diajukan</th>
                                <th scope="col" class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pengajuanPending as $row): ?>
                                <tr>
                                    <td>
                                        <p class="ui-heading text-xs font-semibold"><?= e($row['nama']) ?></p>
                                        <p class="ui-muted text-[10px]"><?= e($row['nim']) ?> · <?= e($row['prodi']) ?></p>
                                    </td>
                                    <td class="max-w-[20rem]"><p class="ui-text line-clamp-2 text-xs"><?= e($row['judul']) ?></p></td>
                                    <td><span class="<?= e(status_badge_class((string) $row['status'])) ?>"><?= e(status_label((string) $row['status'])) ?></span></td>
                                    <td class="whitespace-nowrap text-xs"><?= e(tanggal_indo((string) $row['created_at'])) ?></td>
                                    <td class="text-right">
                                        <a href="<?= e(url('/tugas-akhir/verifikasi/' . $row['id'])) ?>" class="ui-btn ui-btn-secondary ui-btn-sm">Tinjau</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <section class="ui-card p-6">
            <div class="mb-4">
                <h2 class="ui-heading text-sm font-semibold">Mahasiswa dalam Bimbingan</h2>
                <p class="ui-muted mt-0.5 text-[11px]">Rekapitulasi proses akademik prodi</p>
            </div>
            <div class="space-y-4">
                <?php
                $ringkasan = [
                    ['label' => 'Dalam bimbingan', 'value' => (int) ($statistik[1]['nilai'] ?? 0), 'color' => '#3B82F6'],
                    ['label' => 'Siap dijadwalkan', 'value' => (int) ($statistik[2]['nilai'] ?? 0), 'color' => '#8B5CF6'],
                    ['label' => 'Selesai (arsip)', 'value' => (int) ($statistik[3]['nilai'] ?? 0), 'color' => '#10B981'],
                ];
                $totalRingkasan = max(1, array_sum(array_column($ringkasan, 'value')));
                foreach ($ringkasan as $item):
                ?>
                    <div>
                        <div class="mb-1.5 flex items-center justify-between gap-3">
                            <p class="ui-text text-xs font-medium"><?= e($item['label']) ?></p>
                            <p class="ui-heading text-xs font-semibold"><?= e(number_format((int) $item['value'], 0, ',', '.')) ?></p>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-[var(--sinta-surface-muted)]">
                            <div class="h-full rounded-full" style="width: <?= e((string) persen((int) $item['value'], $totalRingkasan)) ?>%; background: <?= e($item['color']) ?>"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="mt-6 border-t border-[var(--sinta-border)] pt-4">
                <p class="ui-muted text-[10px] font-semibold uppercase tracking-wide">Sidang</p>
                <div class="mt-2 flex items-center justify-between gap-3">
                    <p class="ui-text text-xs">Total sidang tercatat</p>
                    <p class="ui-heading text-sm font-bold"><?= e(number_format($rekapSidang, 0, ',', '.')) ?></p>
                </div>
                <div class="mt-1 flex items-center justify-between gap-3">
                    <p class="ui-text text-xs">Sidang selesai</p>
                    <p class="ui-heading text-sm font-bold"><?= e(number_format($rekapSidangSelesai, 0, ',', '.')) ?></p>
                </div>
            </div>
        </section>
    </div>

    <section class="ui-card overflow-hidden">
        <div class="flex items-center justify-between gap-3 border-b border-[var(--sinta-border)] px-6 py-4">
            <div>
                <h2 class="ui-heading text-sm font-semibold">Monitoring Beban Dosen</h2>
                <p class="ui-muted mt-0.5 text-[11px]">Jumlah mahasiswa bimbingan aktif per dosen</p>
            </div>
            <span class="ui-badge ui-badge-neutral"><?= e((string) count($bebanDosen)) ?> dosen</span>
        </div>

        <?php if ($bebanDosen === []): ?>
            <?php $icon = 'user-check'; $title = 'Belum ada data dosen'; $description = 'Beban pembimbing akan tampil setelah dosen dan pembimbing ditetapkan.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
        <?php else: ?>
            <div class="ui-table-wrap">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <th scope="col">Dosen</th>
                            <th scope="col">Mahasiswa Bimbingan</th>
                            <th scope="col">Beban</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bebanDosen as $row): ?>
                            <tr>
                                <td class="text-xs font-medium"><?= e($row['nama']) ?></td>
                                <td class="text-xs"><?= e((string) $row['jumlah']) ?> mahasiswa</td>
                                <td class="min-w-[12rem]">
                                    <div class="h-2 overflow-hidden rounded-full bg-[var(--sinta-surface-muted)]">
                                        <div class="h-full rounded-full bg-accent-500" style="width: <?= e((string) persen((int) $row['jumlah'], $bebanMaksimal)) ?>%"></div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section id="tugas-saya" class="space-y-4">
        <div class="flex items-center gap-2">
            <span class="grid h-8 w-8 place-items-center rounded-lg bg-accent-500/10 text-accent-600 dark:text-accent-300">
                <i data-lucide="briefcase-business" class="h-4 w-4"></i>
            </span>
            <div>
                <h2 class="ui-heading text-base font-bold">Tugas Saya</h2>
                <p class="ui-muted text-[11px]">Penugasan sebagai dosen pembimbing dan penguji</p>
            </div>
        </div>

        <div class="grid gap-6 xl:grid-cols-2">
            <div class="space-y-6">
                <section class="ui-card p-6">
                    <div class="mb-4 flex items-center justify-between gap-3">
                        <h3 class="ui-heading text-sm font-semibold">Sebagai Pembimbing</h3>
                        <span class="ui-badge ui-badge-accent"><?= e((string) count($tugasPembimbing['advisees'])) ?> mahasiswa</span>
                    </div>

                    <?php if ($tugasPembimbing['advisees'] === []): ?>
                        <?php $icon = 'users'; $title = 'Belum ada mahasiswa bimbingan'; $description = 'Penugasan pembimbing akan tampil di sini.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
                    <?php else: ?>
                        <div class="space-y-3">
                            <?php foreach (array_slice($tugasPembimbing['advisees'], 0, 5) as $row): ?>
                                <div class="rounded-xl border border-[var(--sinta-border)] p-3">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="ui-text truncate text-xs font-semibold"><?= e($row['nama']) ?> · <?= e($row['nim']) ?></p>
                                            <p class="ui-muted mt-0.5 line-clamp-2 text-[10px]"><?= e($row['judul']) ?></p>
                                        </div>
                                        <span class="<?= e(status_badge_class((string) $row['status'])) ?>"><?= e(status_label((string) $row['status'])) ?></span>
                                    </div>
                                    <div class="mt-2 flex items-center gap-2">
                                        <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-[var(--sinta-surface-muted)]">
                                            <div class="h-full rounded-full bg-accent-500" style="width: <?= e((string) persen((int) $row['disetujui'], max(1, (int) $row['total_bimbingan']))) ?>%"></div>
                                        </div>
                                        <span class="ui-muted text-[10px]"><?= e((string) $row['disetujui']) ?>/<?= e((string) $row['total_bimbingan']) ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="mt-4 flex items-center justify-between gap-3 rounded-xl bg-[var(--sinta-surface-muted)] px-3.5 py-2.5">
                        <p class="ui-muted text-[11px]">Bimbingan menunggu persetujuan</p>
                        <span class="ui-badge <?= $tugasPembimbing['menunggu'] === [] ? 'ui-badge-success' : 'ui-badge-warning' ?>"><?= e((string) count($tugasPembimbing['menunggu'])) ?></span>
                    </div>
                </section>

                <section class="ui-card p-6">
                    <div class="mb-4 flex items-center justify-between gap-3">
                        <h3 class="ui-heading text-sm font-semibold">Jadwal Bimbingan</h3>
                        <span class="ui-badge ui-badge-info"><?= e((string) count($tugasPembimbing['jadwal'])) ?> mendatang</span>
                    </div>
                    <?php if ($tugasPembimbing['jadwal'] === []): ?>
                        <?php $icon = 'calendar-days'; $title = 'Belum ada jadwal'; $description = 'Jadwal bimbingan mendatang akan tampil di sini.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
                    <?php else: ?>
                        <div class="space-y-2">
                            <?php foreach (array_slice($tugasPembimbing['jadwal'], 0, 4) as $row): ?>
                                <div class="flex items-start gap-3 rounded-xl border border-[var(--sinta-border)] p-3">
                                    <span class="grid h-9 w-9 flex-none place-items-center rounded-lg bg-accent-500/10 text-accent-600 dark:text-accent-300">
                                        <i data-lucide="calendar-clock" class="h-4 w-4"></i>
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <p class="ui-text text-xs font-medium"><?= e($row['topik']) ?></p>
                                        <p class="ui-muted mt-0.5 text-[10px]"><?= e($row['mahasiswa']) ?> · <?= e(tanggal_indo((string) $row['tanggal'])) ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            </div>

            <div class="space-y-6">
                <section class="ui-card overflow-hidden">
                    <div class="flex items-center justify-between gap-3 border-b border-[var(--sinta-border)] px-6 py-4">
                        <h3 class="ui-heading text-sm font-semibold">Sebagai Penguji</h3>
                        <span class="ui-badge ui-badge-neutral"><?= e((string) count($tugasPenguji['sidang'])) ?> penugasan</span>
                    </div>
                    <?php if ($tugasPenguji['sidang'] === []): ?>
                        <?php $icon = 'presentation'; $title = 'Belum ada penugasan sidang'; $description = 'Penugasan sebagai penguji akan tampil di sini.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
                    <?php else: ?>
                        <div class="ui-table-wrap">
                            <table class="ui-table">
                                <thead>
                                    <tr>
                                        <th scope="col">Mahasiswa</th>
                                        <th scope="col">Jadwal</th>
                                        <th scope="col">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach (array_slice($tugasPenguji['sidang'], 0, 5) as $row): ?>
                                        <tr>
                                            <td>
                                                <p class="ui-text text-xs font-medium"><?= e($row['nama']) ?></p>
                                                <p class="ui-muted text-[10px]"><?= e($row['nim']) ?> · <?= e($row['jenis'] ?? 'Sidang') ?></p>
                                            </td>
                                            <td class="whitespace-nowrap text-xs"><?= e($row['tanggal'] ? tanggal_indo((string) $row['tanggal'], true) : 'Belum dijadwalkan') ?></td>
                                            <td><span class="<?= e(status_badge_class((string) $row['status'])) ?>"><?= e(status_label((string) $row['status'])) ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </section>

                <section class="ui-card p-6">
                    <div class="mb-4 flex items-center justify-between gap-3">
                        <h3 class="ui-heading text-sm font-semibold">Revisi & Penilaian</h3>
                        <span class="ui-badge <?= ($tugasPenguji['revisi'] === [] && $tugasPenguji['penilaian'] === []) ? 'ui-badge-success' : 'ui-badge-warning' ?>">
                            <?= e((string) (count($tugasPenguji['revisi']) + count($tugasPenguji['penilaian']))) ?> tugas
                        </span>
                    </div>
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-3 rounded-xl border border-[var(--sinta-border)] p-3">
                            <div class="min-w-0">
                                <p class="ui-text text-xs font-medium">Revisi perlu diperiksa</p>
                                <p class="ui-muted mt-0.5 text-[10px]">Sebagai pembimbing atau penguji</p>
                            </div>
                            <span class="ui-badge <?= $tugasPenguji['revisi'] === [] ? 'ui-badge-success' : 'ui-badge-warning' ?>"><?= e((string) count($tugasPenguji['revisi'])) ?></span>
                        </div>
                        <div class="flex items-center justify-between gap-3 rounded-xl border border-[var(--sinta-border)] p-3">
                            <div class="min-w-0">
                                <p class="ui-text text-xs font-medium">Penilaian belum selesai</p>
                                <p class="ui-muted mt-0.5 text-[10px]">Berdasarkan komponen aktif</p>
                            </div>
                            <span class="ui-badge <?= $tugasPenguji['penilaian'] === [] ? 'ui-badge-success' : 'ui-badge-warning' ?>"><?= e((string) count($tugasPenguji['penilaian'])) ?></span>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </section>
</div>
