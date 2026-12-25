<?php

declare(strict_types=1);

/** @var array<int, array<string, mixed>> $statistik */
/** @var array<int, array<string, mixed>> $prodiRows */
/** @var array<int, array<string, mixed>> $prodiChart */
/** @var array<int, array<string, mixed>> $sidangDistribusi */
/** @var array<int, array<string, mixed>> $sidangTerbaru */
/** @var array<int, array<string, mixed>> $aktivitasDosen */
/** @var array<int, array<string, mixed>> $approvals */
/** @var array<string, array<int, array<string, mixed>>> $tugasSaya */
/** @var string $cakupan */
/** @var string $deskripsi */
/** @var array<int, array<string, mixed>> $actions */
/** @var array<string, mixed>|null $currentUser */
/** @var string|null $catatanProfil */

$currentUser = $currentUser ?? current_user();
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
        <section id="monitoring" class="ui-card p-6 xl:col-span-2">
            <div class="mb-5 flex items-start justify-between gap-3">
                <div>
                    <h2 class="ui-heading text-sm font-semibold">Penyelesaian TA per Program Studi</h2>
                    <p class="ui-muted mt-0.5 text-[11px]">Persentase arsip tugas akhir terhadap pengajuan judul</p>
                </div>
                <span class="ui-badge ui-badge-navy"><?= e((string) count($prodiRows)) ?> prodi</span>
            </div>
            <?php $items = $prodiChart; $suffix = '%'; include APP_PATH . '/Views/components/bar-chart.php'; ?>
        </section>

        <section class="ui-card p-6">
            <div class="mb-5 flex items-start justify-between gap-3">
                <div>
                    <h2 class="ui-heading text-sm font-semibold">Rekapitulasi Sidang</h2>
                    <p class="ui-muted mt-0.5 text-[11px]">Distribusi status seluruh sidang fakultas</p>
                </div>
            </div>
            <?php $items = $sidangDistribusi; $centerLabel = 'Sidang'; include APP_PATH . '/Views/components/donut-chart.php'; ?>
        </section>
    </div>

    <section class="ui-card overflow-hidden">
        <div class="flex items-center justify-between gap-3 border-b border-[var(--sinta-border)] px-6 py-4">
            <div>
                <h2 class="ui-heading text-sm font-semibold">Monitoring Program Studi</h2>
                <p class="ui-muted mt-0.5 text-[11px]">Jumlah mahasiswa, dosen, pengajuan, dan arsip TA</p>
            </div>
            <span class="ui-badge ui-badge-neutral"><?= e((string) count($prodiRows)) ?> program studi</span>
        </div>

        <?php if ($prodiRows === []): ?>
            <?php $icon = 'school'; $title = 'Belum ada program studi'; $description = 'Data program studi pada fakultas akan tampil di sini.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
        <?php else: ?>
            <div class="ui-table-wrap">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <th scope="col">Program Studi</th>
                            <th scope="col">Mahasiswa</th>
                            <th scope="col">Dosen</th>
                            <th scope="col">Pengajuan</th>
                            <th scope="col">Selesai</th>
                            <th scope="col">Penyelesaian</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($prodiRows as $row): ?>
                            <?php
                            $pengajuan = (int) $row['pengajuan'];
                            $selesai = (int) $row['selesai'];
                            $persentase = persen($selesai, max(1, $pengajuan));
                            ?>
                            <tr>
                                <td>
                                    <p class="ui-heading text-xs font-semibold"><?= e($row['nama']) ?></p>
                                    <p class="ui-muted text-[10px]"><?= e($row['jenjang']) ?></p>
                                </td>
                                <td class="text-xs"><?= e(number_format((int) $row['mahasiswa'], 0, ',', '.')) ?></td>
                                <td class="text-xs"><?= e(number_format((int) $row['dosen'], 0, ',', '.')) ?></td>
                                <td class="text-xs"><?= e(number_format($pengajuan, 0, ',', '.')) ?></td>
                                <td class="text-xs"><?= e(number_format($selesai, 0, ',', '.')) ?></td>
                                <td class="min-w-[10rem]">
                                    <div class="flex items-center gap-2">
                                        <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-[var(--sinta-surface-muted)]">
                                            <div class="h-full rounded-full bg-emerald-500" style="width: <?= e((string) $persentase) ?>%"></div>
                                        </div>
                                        <span class="ui-muted flex-none text-[10px]"><?= e((string) $persentase) ?>%</span>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <div class="grid gap-6 xl:grid-cols-2">
        <section class="ui-card overflow-hidden">
            <div class="flex items-center justify-between gap-3 border-b border-[var(--sinta-border)] px-6 py-4">
                <div>
                    <h2 class="ui-heading text-sm font-semibold">Sidang Terbaru</h2>
                    <p class="ui-muted mt-0.5 text-[11px]">Pendaftaran dan jadwal sidang terakhir</p>
                </div>
                <span class="ui-badge ui-badge-neutral"><?= e((string) count($sidangTerbaru)) ?> data</span>
            </div>
            <?php if ($sidangTerbaru === []): ?>
                <?php $icon = 'presentation'; $title = 'Belum ada sidang'; $description = 'Sidang yang didaftarkan akan tampil di sini.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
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
                            <?php foreach ($sidangTerbaru as $row): ?>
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

        <section class="ui-card overflow-hidden">
            <div class="flex items-center justify-between gap-3 border-b border-[var(--sinta-border)] px-6 py-4">
                <div>
                    <h2 class="ui-heading text-sm font-semibold">Aktivitas Dosen</h2>
                    <p class="ui-muted mt-0.5 text-[11px]">Bimbingan dan persetujuan yang tercatat</p>
                </div>
                <span class="ui-badge ui-badge-neutral"><?= e((string) count($aktivitasDosen)) ?> dosen</span>
            </div>
            <?php if ($aktivitasDosen === []): ?>
                <?php $icon = 'activity'; $title = 'Belum ada aktivitas'; $description = 'Aktivitas dosen akan tampil setelah bimbingan tercatat.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
            <?php else: ?>
                <div class="ui-table-wrap">
                    <table class="ui-table">
                        <thead>
                            <tr>
                                <th scope="col">Dosen</th>
                                <th scope="col">Bimbingan</th>
                                <th scope="col">Disetujui</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($aktivitasDosen as $row): ?>
                                <tr>
                                    <td>
                                        <p class="ui-text text-xs font-medium"><?= e($row['nama']) ?></p>
                                        <p class="ui-muted text-[10px]"><?= e($row['prodi']) ?> · <?= e((string) $row['mahasiswa']) ?> mahasiswa</p>
                                    </td>
                                    <td class="text-xs"><?= e(number_format((int) $row['bimbingan'], 0, ',', '.')) ?></td>
                                    <td class="text-xs"><?= e(number_format((int) $row['disetujui'], 0, ',', '.')) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <section class="ui-card overflow-hidden">
        <div class="flex items-center justify-between gap-3 border-b border-[var(--sinta-border)] px-6 py-4">
            <div>
                <h2 class="ui-heading text-sm font-semibold">Persetujuan Sesuai Kewenangan</h2>
                <p class="ui-muted mt-0.5 text-[11px]">Pengajuan yang menunggu keputusan tingkat fakultas</p>
            </div>
            <span class="ui-badge <?= $approvals === [] ? 'ui-badge-success' : 'ui-badge-warning' ?>"><?= e((string) count($approvals)) ?> menunggu</span>
        </div>
        <?php if ($approvals === []): ?>
            <?php $icon = 'badge-check'; $title = 'Tidak ada persetujuan tertunda'; $description = 'Seluruh pengajuan pada fakultas sudah diproses.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
        <?php else: ?>
            <div class="ui-table-wrap">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <th scope="col">Mahasiswa</th>
                            <th scope="col">Program Studi</th>
                            <th scope="col">Judul</th>
                            <th scope="col">Status</th>
                            <th scope="col">Diajukan</th>
                            <th scope="col" class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($approvals as $row): ?>
                            <tr>
                                <td>
                                    <p class="ui-text text-xs font-medium"><?= e($row['nama']) ?></p>
                                    <p class="ui-muted text-[10px]"><?= e($row['nim']) ?></p>
                                </td>
                                <td class="text-xs"><?= e($row['prodi']) ?></td>
                                <td class="max-w-[22rem]"><p class="ui-text line-clamp-2 text-xs"><?= e($row['judul']) ?></p></td>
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

    <section id="tugas-saya" class="space-y-4">
        <div class="flex items-center gap-2">
            <span class="grid h-8 w-8 place-items-center rounded-lg bg-violet-500/10 text-violet-600 dark:text-violet-300">
                <i data-lucide="briefcase-business" class="h-4 w-4"></i>
            </span>
            <div>
                <h2 class="ui-heading text-base font-bold">Tugas Saya</h2>
                <p class="ui-muted text-[11px]">Penugasan sebagai dosen pembimbing dan penguji</p>
            </div>
        </div>

        <div class="grid gap-6 xl:grid-cols-3">
            <section class="ui-card p-6">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h3 class="ui-heading text-sm font-semibold">Mahasiswa Bimbingan</h3>
                    <span class="ui-badge ui-badge-accent"><?= e((string) count($tugasPembimbing['advisees'])) ?></span>
                </div>
                <?php if ($tugasPembimbing['advisees'] === []): ?>
                    <?php $icon = 'users'; $title = 'Belum ada mahasiswa'; $description = 'Penugasan pembimbing akan tampil di sini.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
                <?php else: ?>
                    <div class="space-y-2.5">
                        <?php foreach (array_slice($tugasPembimbing['advisees'], 0, 4) as $row): ?>
                            <div class="rounded-xl border border-[var(--sinta-border)] p-3">
                                <p class="ui-text truncate text-xs font-medium"><?= e($row['nama']) ?> · <?= e($row['nim']) ?></p>
                                <p class="ui-muted mt-0.5 text-[10px]"><?= e($row['disetujui']) ?>/<?= e($row['total_bimbingan']) ?> bimbingan disetujui</p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <div class="mt-4 flex items-center justify-between gap-3 rounded-xl bg-[var(--sinta-surface-muted)] px-3.5 py-2.5">
                    <p class="ui-muted text-[11px]">Menunggu persetujuan</p>
                    <span class="ui-badge <?= $tugasPembimbing['menunggu'] === [] ? 'ui-badge-success' : 'ui-badge-warning' ?>"><?= e((string) count($tugasPembimbing['menunggu'])) ?></span>
                </div>
            </section>

            <section class="ui-card p-6">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h3 class="ui-heading text-sm font-semibold">Sidang sebagai Penguji</h3>
                    <span class="ui-badge ui-badge-neutral"><?= e((string) count($tugasPenguji['sidang'])) ?></span>
                </div>
                <?php if ($tugasPenguji['sidang'] === []): ?>
                    <?php $icon = 'presentation'; $title = 'Belum ada penugasan'; $description = 'Penugasan penguji akan tampil di sini.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
                <?php else: ?>
                    <div class="space-y-2.5">
                        <?php foreach (array_slice($tugasPenguji['sidang'], 0, 4) as $row): ?>
                            <div class="rounded-xl border border-[var(--sinta-border)] p-3">
                                <p class="ui-text truncate text-xs font-medium"><?= e($row['nama']) ?> · <?= e($row['nim']) ?></p>
                                <p class="ui-muted mt-0.5 text-[10px]"><?= e($row['tanggal'] ? tanggal_indo((string) $row['tanggal'], true) : 'Belum dijadwalkan') ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <section class="ui-card p-6">
                <h3 class="ui-heading mb-4 text-sm font-semibold">Revisi & Penilaian</h3>
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-3 rounded-xl border border-[var(--sinta-border)] p-3">
                        <p class="ui-text text-xs">Revisi perlu diperiksa</p>
                        <span class="ui-badge <?= $tugasPenguji['revisi'] === [] ? 'ui-badge-success' : 'ui-badge-warning' ?>"><?= e((string) count($tugasPenguji['revisi'])) ?></span>
                    </div>
                    <div class="flex items-center justify-between gap-3 rounded-xl border border-[var(--sinta-border)] p-3">
                        <p class="ui-text text-xs">Penilaian belum selesai</p>
                        <span class="ui-badge <?= $tugasPenguji['penilaian'] === [] ? 'ui-badge-success' : 'ui-badge-warning' ?>"><?= e((string) count($tugasPenguji['penilaian'])) ?></span>
                    </div>
                    <div class="flex items-center justify-between gap-3 rounded-xl border border-[var(--sinta-border)] p-3">
                        <p class="ui-text text-xs">Jadwal bimbingan mendatang</p>
                        <span class="ui-badge ui-badge-accent"><?= e((string) count($tugasPembimbing['jadwal'])) ?></span>
                    </div>
                </div>
            </section>
        </div>
    </section>
</div>
