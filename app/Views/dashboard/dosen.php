<?php

declare(strict_types=1);

/** @var array<int, array<string, mixed>> $statistik */
/** @var array<string, array<int, array<string, mixed>>> $tugasPembimbing */
/** @var array<string, array<int, array<string, mixed>>> $tugasPenguji */
/** @var string $cakupan */
/** @var string $deskripsi */
/** @var array<int, array<string, mixed>> $actions */
/** @var array<string, mixed>|null $currentUser */
/** @var string|null $catatanProfil */

$currentUser = $currentUser ?? current_user();
$sidangMendatang = array_values(array_filter(
    $tugasPenguji['sidang'],
    static fn (array $row): bool => !empty($row['tanggal']) && $row['tanggal'] >= date('Y-m-d H:i:s') && $row['status'] !== 'dibatalkan'
));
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

    <div class="grid gap-6 xl:grid-cols-2">
        <div id="pembimbing" class="space-y-6">
            <div class="flex items-center gap-2">
                <span class="grid h-8 w-8 place-items-center rounded-lg bg-accent-500/10 text-accent-600 dark:text-accent-300">
                    <i data-lucide="messages-square" class="h-4 w-4"></i>
                </span>
                <div>
                    <h2 class="ui-heading text-base font-bold">Tugas sebagai Pembimbing</h2>
                    <p class="ui-muted text-[11px]">Bimbingan dan progres mahasiswa</p>
                </div>
            </div>

            <section class="ui-card p-6">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h3 class="ui-heading text-sm font-semibold">Menunggu Persetujuan</h3>
                    <span class="ui-badge <?= $tugasPembimbing['menunggu'] === [] ? 'ui-badge-neutral' : 'ui-badge-warning' ?>"><?= e(count($tugasPembimbing['menunggu'])) ?></span>
                </div>
                <?php if ($tugasPembimbing['menunggu'] === []): ?>
                    <?php $icon = 'inbox'; $title = 'Tidak ada permintaan'; $description = 'Pengajuan bimbingan mahasiswa akan tampil di sini.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
                <?php else: ?>
                    <div class="space-y-2.5">
                        <?php foreach ($tugasPembimbing['menunggu'] as $row): ?>
                            <div class="rounded-xl border border-amber-500/25 bg-amber-500/5 p-3">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="ui-text truncate text-xs font-semibold"><?= e($row['mahasiswa']) ?> · <?= e($row['nim']) ?></p>
                                        <p class="ui-text mt-1 line-clamp-2 text-xs"><?= e($row['topik']) ?></p>
                                        <p class="ui-muted mt-1 text-[10px]"><?= e(tanggal_indo($row['tanggal'])) ?></p>
                                        <a href="<?= e(url('/tugas-akhir/tinjauan-bimbingan/' . $row['id'])) ?>" class="ui-btn ui-btn-secondary ui-btn-sm mt-2">
                                            <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                                            Tinjau
                                        </a>
                                    </div>
                                    <span class="<?= e(status_badge_class($row['status'])) ?>"><?= e(ucfirst($row['status'])) ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <section class="ui-card overflow-hidden">
                <div class="border-b border-[var(--sinta-border)] px-6 py-4">
                    <h3 class="ui-heading text-sm font-semibold">Progres Bimbingan</h3>
                    <p class="ui-muted mt-0.5 text-[11px]">Jumlah sesi disetujui per mahasiswa</p>
                </div>
                <?php if ($tugasPembimbing['advisees'] === []): ?>
                    <?php $icon = 'users'; $title = 'Belum ada mahasiswa bimbingan'; $description = 'Penugasan pembimbing akan tampil di sini.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="ui-table">
                            <thead><tr><th>Mahasiswa</th><th>Judul</th><th>Progres</th><th>Status</th><th class="text-right">Aksi</th></tr></thead>
                            <tbody>
                                <?php foreach ($tugasPembimbing['advisees'] as $row): ?>
                                    <tr>
                                        <td>
                                            <p class="ui-text text-xs font-medium"><?= e($row['nama']) ?></p>
                                            <p class="ui-muted text-[10px]"><?= e($row['nim']) ?> · <?= e($row['prodi']) ?></p>
                                        </td>
                                        <td class="max-w-[14rem]"><p class="ui-text line-clamp-2 text-xs"><?= e($row['judul']) ?></p></td>
                                        <td class="min-w-[8rem]">
                                            <div class="flex items-center gap-2">
                                                <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-[var(--sinta-surface-muted)]">
                                                    <div class="h-full rounded-full bg-accent-500" style="width: <?= e((string) persen((int) $row['disetujui'], max(1, (int) $row['total_bimbingan']))) ?>%"></div>
                                                </div>
                                                <span class="ui-muted flex-none text-[10px]"><?= e((string) $row['disetujui']) ?>/<?= e((string) $row['total_bimbingan']) ?></span>
                                            </div>
                                            <?php if ((int) $row['menunggu'] > 0): ?>
                                                <p class="mt-1 text-[10px] font-medium text-amber-600 dark:text-amber-300"><?= e((string) $row['menunggu']) ?> menunggu</p>
                                            <?php endif; ?>
                                        </td>
                                        <td><span class="<?= e(status_badge_class($row['status'])) ?>"><?= e(ucfirst($row['status'])) ?></span></td>
                                        <td>
                                            <a href="<?= e(url('/tugas-akhir/pembimbingan/' . $row['pembimbing_id'])) ?>" class="ui-btn ui-btn-ghost ui-btn-icon !h-7 !w-7" aria-label="Buka pembimbingan">
                                                <i data-lucide="chevron-right" class="h-4 w-4"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>

            <section class="ui-card p-6">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h3 class="ui-heading text-sm font-semibold">Jadwal Bimbingan</h3>
                    <span class="ui-badge ui-badge-info"><?= e(count($tugasPembimbing['jadwal'])) ?> mendatang</span>
                </div>
                <?php if ($tugasPembimbing['jadwal'] === []): ?>
                    <?php $icon = 'calendar-days'; $title = 'Belum ada jadwal'; $description = 'Jadwal bimbingan mendatang akan tampil di sini.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
                <?php else: ?>
                    <div class="space-y-2">
                        <?php foreach ($tugasPembimbing['jadwal'] as $row): ?>
                            <div class="flex items-start gap-3 rounded-xl border border-[var(--sinta-border)] p-3">
                                <span class="grid h-9 w-9 flex-none place-items-center rounded-lg bg-accent-500/10 text-accent-600 dark:text-accent-300">
                                    <i data-lucide="calendar-clock" class="h-4 w-4"></i>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="ui-text text-xs font-medium"><?= e($row['topik']) ?></p>
                                    <p class="ui-muted mt-0.5 text-[10px]"><?= e($row['mahasiswa']) ?> · <?= e(tanggal_indo($row['tanggal'])) ?></p>
                                </div>
                                <span class="<?= e(status_badge_class($row['status'])) ?>"><?= e(ucfirst($row['status'])) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <section class="ui-card p-6">
                <h3 class="ui-heading text-sm font-semibold">Aktivitas Mahasiswa</h3>
                <p class="ui-muted mt-0.5 text-[11px]">Catatan bimbingan terbaru</p>
                <div class="mt-4 space-y-3">
                    <?php if ($tugasPembimbing['aktivitas'] === []): ?>
                        <?php $icon = 'activity'; $title = 'Belum ada aktivitas'; $description = 'Aktivitas bimbingan mahasiswa akan muncul di sini.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
                    <?php else: ?>
                        <?php foreach ($tugasPembimbing['aktivitas'] as $row): ?>
                            <div class="flex gap-3">
                                <span class="mt-1.5 h-1.5 w-1.5 flex-none rounded-full bg-accent-500"></span>
                                <div class="min-w-0">
                                    <p class="ui-text text-xs"><span class="font-medium"><?= e($row['mahasiswa']) ?></span> — <?= e($row['topik']) ?></p>
                                    <p class="ui-muted mt-0.5 text-[10px]"><?= e(tanggal_indo($row['created_at'] ?? null, true)) ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
        </div>

        <div id="penguji" class="space-y-6">
            <div class="flex items-center gap-2">
                <span class="grid h-8 w-8 place-items-center rounded-lg bg-violet-500/10 text-violet-600 dark:text-violet-300">
                    <i data-lucide="presentation" class="h-4 w-4"></i>
                </span>
                <div>
                    <h2 class="ui-heading text-base font-bold">Tugas sebagai Penguji</h2>
                    <p class="ui-muted text-[11px]">Sidang, revisi, dan penilaian</p>
                </div>
            </div>

            <section class="ui-card overflow-hidden">
                <div class="flex items-center justify-between gap-3 border-b border-[var(--sinta-border)] px-6 py-4">
                    <h3 class="ui-heading text-sm font-semibold">Sidang sebagai Penguji</h3>
                    <span class="ui-badge ui-badge-neutral"><?= e(count($sidangMendatang)) ?> mendatang</span>
                </div>
                <?php if ($tugasPenguji['sidang'] === []): ?>
                    <?php $icon = 'presentation'; $title = 'Belum ada penugasan sidang'; $description = 'Penugasan sebagai penguji akan tampil di sini.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="ui-table">
                            <thead><tr><th>Mahasiswa</th><th>Jadwal</th><th>Ruang</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php foreach ($tugasPenguji['sidang'] as $row): ?>
                                    <tr>
                                        <td>
                                            <p class="ui-text text-xs font-medium"><?= e($row['nama']) ?></p>
                                            <p class="ui-muted text-[10px]"><?= e($row['nim']) ?> · <?= e($row['jenis'] ?? 'Sidang') ?></p>
                                        </td>
                                        <td class="whitespace-nowrap text-xs"><?= e($row['tanggal'] ? tanggal_indo($row['tanggal'], true) : 'Belum dijadwalkan') ?></td>
                                        <td class="text-xs"><?= e($row['ruang'] ?? '-') ?></td>
                                        <td><span class="<?= e(status_badge_class($row['status'])) ?>"><?= e(ucfirst(str_replace('_', ' ', (string) $row['status']))) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>

            <section class="ui-card p-6">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <div>
                        <h3 class="ui-heading text-sm font-semibold">Revisi Perlu Diperiksa</h3>
                        <p class="ui-muted mt-0.5 text-[11px]">Sebagai pembimbing atau penguji</p>
                    </div>
                    <span class="ui-badge <?= $tugasPenguji['revisi'] === [] ? 'ui-badge-success' : 'ui-badge-warning' ?>"><?= e(count($tugasPenguji['revisi'])) ?></span>
                </div>
                <?php if ($tugasPenguji['revisi'] === []): ?>
                    <?php $icon = 'file-check-2'; $title = 'Tidak ada revisi terbuka'; $description = 'Revisi mahasiswa yang perlu diperiksa akan tampil di sini.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
                <?php else: ?>
                    <div class="space-y-3">
                        <?php foreach ($tugasPenguji['revisi'] as $row): ?>
                            <div class="rounded-xl border border-amber-500/25 bg-amber-500/5 p-3">
                                <p class="ui-text text-xs font-medium"><?= e($row['nama']) ?> · <?= e($row['nim']) ?></p>
                                <p class="ui-text mt-1 line-clamp-2 text-xs"><?= e($row['catatan']) ?></p>
                                <p class="ui-muted mt-1 text-[10px]">Batas <?= e($row['batas_waktu'] ? tanggal_indo($row['batas_waktu']) : 'belum ditentukan') ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <section class="ui-card p-6">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <div>
                        <h3 class="ui-heading text-sm font-semibold">Penilaian Belum Selesai</h3>
                        <p class="ui-muted mt-0.5 text-[11px]">Berdasarkan komponen penilaian aktif</p>
                    </div>
                    <span class="ui-badge <?= $tugasPenguji['penilaian'] === [] ? 'ui-badge-success' : 'ui-badge-warning' ?>"><?= e(count($tugasPenguji['penilaian'])) ?></span>
                </div>
                <?php if ($tugasPenguji['penilaian'] === []): ?>
                    <?php $icon = 'clipboard-check'; $title = 'Semua penilaian lengkap'; $description = 'Tidak ada penilaian sidang yang tertunda.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
                <?php else: ?>
                    <div class="space-y-2.5">
                        <?php foreach ($tugasPenguji['penilaian'] as $row): ?>
                            <div class="flex items-center justify-between gap-3 rounded-xl border border-[var(--sinta-border)] p-3">
                                <div class="min-w-0">
                                    <p class="ui-text truncate text-xs font-medium"><?= e($row['nama']) ?> · <?= e($row['nim']) ?></p>
                                    <p class="ui-muted mt-0.5 text-[10px]"><?= e($row['jenis'] ?? 'Sidang') ?> · <?= e($row['tanggal'] ? tanggal_indo($row['tanggal'], true) : '-') ?></p>
                                </div>
                                <span class="ui-badge ui-badge-warning flex-none"><?= e((string) $row['dinilai']) ?>/<?= e((string) $row['komponen']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </div>
</div>
