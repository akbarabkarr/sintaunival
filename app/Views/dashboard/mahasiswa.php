<?php

declare(strict_types=1);

/** @var array<int, array<string, mixed>> $statistik */
/** @var array<string, mixed>|null $pengajuan */
/** @var array<int, array<string, mixed>> $pengajuanRows */
/** @var array<int, array<string, mixed>> $pembimbing */
/** @var array<int, array<string, mixed>> $bimbingan */
/** @var array<int, array<string, mixed>> $sidang */
/** @var array<int, array<string, mixed>> $jadwal */
/** @var array<int, array<string, mixed>> $revisi */
/** @var array<int, array<string, mixed>> $checklist */
/** @var array<string, string> $nextAction */
/** @var int $progress */
/** @var int $bimbinganProgress */
/** @var int $bimbinganTotal */
/** @var int $bimbinganDisetujui */
/** @var int $bimbinganMenunggu */
/** @var string $cakupan */
/** @var string $deskripsi */
/** @var array<int, array<string, mixed>> $actions */
/** @var array<string, mixed>|null $currentUser */
/** @var string|null $catatanProfil */

$currentUser = $currentUser ?? current_user();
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

    <?php if (!empty($syaratSidang)): ?>
        <section class="ui-card p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="ui-heading text-sm font-semibold">Persyaratan Sidang</h2>
                    <p class="ui-muted mt-0.5 text-xs">Minimal <?= e((string) $syaratSidang['min']) ?> sesi disetujui per dosen dan pernyataan selesai dari kedua dosen pembimbing.</p>
                </div>
                <span class="ui-badge <?= !empty($syaratSidang['layak']) ? 'ui-badge-success' : 'ui-badge-warning' ?>">
                    <?= !empty($syaratSidang['layak']) ? 'Memenuhi Syarat' : 'Belum Memenuhi Syarat' ?>
                </span>
            </div>

            <div class="ui-table-wrap mt-4">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <th scope="col">Persyaratan</th>
                            <th scope="col">Progres</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ([1, 2] as $urutanSyarat): ?>
                            <?php $dospemSyarat = $syaratSidang['dospem' . $urutanSyarat]; ?>
                            <tr>
                                <td>
                                    <p class="ui-text text-xs font-medium">Bimbingan Dospem <?= e((string) $urutanSyarat) ?></p>
                                    <p class="ui-muted text-[10px]"><?= e((string) ($dospemSyarat['nama'] ?? 'Belum ditetapkan')) ?></p>
                                </td>
                                <td class="text-xs"><?= e((string) $dospemSyarat['approved']) ?>/<?= e((string) $dospemSyarat['min']) ?></td>
                                <td><span class="ui-badge <?= ($dospemSyarat['status'] ?? '') === 'Selesai' ? 'ui-badge-success' : (($dospemSyarat['status'] ?? '') === 'Menunggu Penyelesaian' ? 'ui-badge-warning' : 'ui-badge-neutral') ?>"><?= e((string) ($dospemSyarat['status'] ?? 'Dalam Proses')) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php foreach ([1, 2] as $urutanSyarat): ?>
                            <?php $dospemSyarat = $syaratSidang['dospem' . $urutanSyarat]; ?>
                            <tr>
                                <td><p class="ui-text text-xs font-medium">Penyelesaian Dospem <?= e((string) $urutanSyarat) ?></p></td>
                                <td class="text-xs">-</td>
                                <td><span class="ui-badge <?= !empty($dospemSyarat['selesai']) ? 'ui-badge-success' : 'ui-badge-neutral' ?>"><?= !empty($dospemSyarat['selesai']) ? 'Selesai' : e((string) ($dospemSyarat['status'] ?? 'Dalam Proses')) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr>
                            <td><p class="ui-text text-xs font-medium">Kelayakan Sidang</p></td>
                            <td class="text-xs">-</td>
                            <td><span class="ui-badge <?= !empty($syaratSidang['layak']) ? 'ui-badge-success' : 'ui-badge-warning' ?>"><?= !empty($syaratSidang['layak']) ? 'Memenuhi Syarat' : 'Belum Memenuhi Syarat' ?></span></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <?php if (!empty($syaratSidang['layak'])): ?>
                    <p class="ui-muted text-xs">Seluruh persyaratan terpenuhi. Anda dapat mendaftar sidang.</p>
                    <a href="<?= e(url('/tugas-akhir/sidang/tambah')) ?>" class="ui-btn ui-btn-primary flex-none">
                        <i data-lucide="presentation"></i>
                        Daftar Sidang
                    </a>
                <?php else: ?>
                    <ul class="space-y-1 text-xs ui-muted">
                        <?php foreach ((array) ($syaratSidang['belum'] ?? []) as $belumItem): ?>
                            <li class="flex items-start gap-1.5">
                                <i data-lucide="circle-alert" class="mt-0.5 h-3.5 w-3.5 flex-none text-amber-500"></i>
                                <span><?= e((string) $belumItem) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <button type="button" disabled aria-disabled="true" class="ui-btn ui-btn-primary flex-none opacity-50">
                        <i data-lucide="presentation"></i>
                        Daftar Sidang
                    </button>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

    <div class="grid gap-6 xl:grid-cols-3">
        <section id="pengajuan" class="ui-card p-6 xl:col-span-2">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <p class="ui-muted text-[10px] font-semibold uppercase tracking-[0.14em]">Progres tugas akhir</p>
                    <h2 class="ui-heading mt-1 truncate text-lg font-bold">
                        <?= e($pengajuan['judul'] ?? 'Judul belum diajukan') ?>
                    </h2>
                    <p class="ui-muted mt-1 text-xs">
                        <?= $pengajuan ? 'Periode ' . e($pengajuan['periode'] ?? '-') . ' · ' . e(ucfirst(str_replace('_', ' ', (string) $pengajuan['status']))) : 'Belum ada pengajuan judul pada sistem.' ?>
                    </p>
                </div>
                <div class="flex flex-none items-center gap-3">
                    <div class="relative grid h-20 w-20 place-items-center rounded-full"
                         style="background: conic-gradient(#3B82F6 0% <?= e((string) $progress) ?>%, var(--sinta-surface-muted) <?= e((string) $progress) ?>% 100%)">
                        <div class="absolute inset-[7px] grid place-items-center rounded-full bg-[var(--sinta-surface)]">
                            <span class="ui-heading text-lg font-bold"><?= e((string) $progress) ?>%</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-5">
                <?php $label = 'Kelengkapan proses'; $value = $progress; $max = 100; $caption = 'Dihitung dari tahapan yang sudah tercatat pada sistem.'; include APP_PATH . '/Views/components/progress-bar.php'; ?>
            </div>

            <div class="mt-6 grid gap-3 sm:grid-cols-2">
                <?php foreach ($checklist as $item): ?>
                    <div class="flex items-start gap-3 rounded-xl border border-[var(--sinta-border)] p-3">
                        <span class="mt-0.5 grid h-7 w-7 flex-none place-items-center rounded-full <?= $item['done'] ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-300' : 'bg-[var(--sinta-surface-muted)] text-[var(--sinta-text-soft)]' ?>">
                            <i data-lucide="<?= $item['done'] ? 'check' : $item['icon'] ?>" class="h-3.5 w-3.5"></i>
                        </span>
                        <div class="min-w-0">
                            <p class="ui-text text-xs font-medium"><?= e($item['label']) ?></p>
                            <p class="ui-muted mt-0.5 text-[10px]"><?= e($item['done'] ? 'Sudah tercatat' : $item['hint']) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <div class="space-y-6">
            <section class="ui-card overflow-hidden border-accent-500/25 p-6">
                <div class="flex items-center gap-2">
                    <span class="grid h-8 w-8 place-items-center rounded-lg bg-accent-500/10 text-accent-600 dark:text-accent-300">
                        <i data-lucide="<?= e($nextAction['icon']) ?>" class="h-4 w-4"></i>
                    </span>
                    <h2 class="ui-heading text-sm font-semibold">Next Action</h2>
                </div>
                <p class="ui-heading mt-3 text-base font-semibold"><?= e($nextAction['label']) ?></p>
                <p class="ui-muted mt-1 text-xs leading-relaxed"><?= e($nextAction['description']) ?></p>
                <a href="<?= e(url($nextAction['href'])) ?>" class="ui-btn ui-btn-primary ui-btn-sm mt-4">
                    Buka Profil
                    <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                </a>
            </section>

            <section id="bimbingan" class="ui-card p-6">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="ui-heading text-sm font-semibold">Progres Bimbingan</h2>
                        <p class="ui-muted mt-0.5 text-[11px]">Sesi bimbingan yang tercatat</p>
                    </div>
                    <span class="ui-badge <?= $bimbinganMenunggu > 0 ? 'ui-badge-warning' : 'ui-badge-success' ?>">
                        <?= e((string) $bimbinganMenunggu) ?> menunggu
                    </span>
                </div>
                <div class="mt-4">
                    <?php $minTarget = \App\Services\TugasAkhirService::minBimbingan(); $label = 'Bimbingan disetujui'; $value = $bimbinganDisetujui; $max = max(1, $minTarget); $caption = $bimbinganTotal === 0 ? 'Belum ada sesi bimbingan tercatat. Target minimal ' . $minTarget . ' sesi.' : $bimbinganDisetujui . ' dari target ' . $minTarget . ' sesi disetujui.'; include APP_PATH . '/Views/components/progress-bar.php'; ?>
                </div>
                <?php if ($bimbingan !== []): ?>
                    <ul class="mt-4 space-y-2.5">
                        <?php foreach (array_slice($bimbingan, 0, 3) as $sesi): ?>
                            <li class="flex items-start justify-between gap-3 rounded-xl border border-[var(--sinta-border)] p-3">
                                <div class="min-w-0">
                                    <p class="ui-text truncate text-xs font-medium"><?= e($sesi['topik']) ?></p>
                                    <p class="ui-muted mt-0.5 text-[10px]"><?= e($sesi['pembimbing_nama']) ?> · <?= e(tanggal_indo((string) $sesi['tanggal'])) ?></p>
                                </div>
                                <span class="<?= e(status_badge_class((string) $sesi['status'])) ?>"><?= e(status_label((string) $sesi['status'])) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <p class="ui-muted mt-3 text-[10px]">Persentase dihitung terhadap target minimal bimbingan yang disetujui.</p>
            </section>

            <section class="ui-card p-6">
                <h2 class="ui-heading text-sm font-semibold">Pembimbing</h2>
                <p class="ui-muted mt-0.5 text-[11px]">Dosen pembimbing tugas akhir</p>
                <div class="mt-4 space-y-3">
                    <?php if ($pembimbing === []): ?>
                        <?php $icon = 'user-check'; $title = 'Belum ada pembimbing'; $description = 'Pembimbing ditetapkan oleh program studi.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
                    <?php else: ?>
                        <?php foreach ($pembimbing as $pb): ?>
                            <div class="flex items-start gap-3">
                                <span class="grid h-9 w-9 flex-none place-items-center rounded-full bg-navy-800/10 text-navy-800 dark:bg-accent-500/15 dark:text-accent-300">
                                    <i data-lucide="user-round" class="h-4 w-4"></i>
                                </span>
                                <div class="min-w-0">
                                    <p class="ui-text text-xs font-semibold"><?= e($pb['nama']) ?></p>
                                    <p class="ui-muted mt-0.5 text-[10px]">Pembimbing <?= e((string) $pb['urutan']) ?><?= $pb['nidn'] ? ' · NIDN ' . e($pb['nidn']) : '' ?></p>
                                    <?php if (!empty($pb['email'])): ?>
                                        <p class="ui-muted mt-0.5 truncate text-[10px]"><?= e($pb['email']) ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <section id="jadwal" class="ui-card p-6 xl:col-span-2">
            <div class="mb-4 flex items-center justify-between gap-3">
                <div>
                    <h2 class="ui-heading text-sm font-semibold">Jadwal Bimbingan & Sidang</h2>
                    <p class="ui-muted mt-0.5 text-[11px]">Agenda mendatang yang tercatat</p>
                </div>
                <span class="ui-badge ui-badge-info"><?= e(count($jadwal)) ?> agenda</span>
            </div>

            <?php if ($jadwal === []): ?>
                <?php $icon = 'calendar-days'; $title = 'Belum ada agenda'; $description = 'Jadwal bimbingan atau sidang mendatang akan tampil di sini.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
            <?php else: ?>
                <div class="space-y-2">
                    <?php foreach ($jadwal as $agenda): ?>
                        <div class="flex items-start gap-3 rounded-xl border border-[var(--sinta-border)] p-3.5">
                            <span class="grid h-10 w-10 flex-none place-items-center rounded-lg <?= $agenda['jenis'] === 'Sidang' ? 'bg-violet-500/10 text-violet-600 dark:text-violet-300' : 'bg-accent-500/10 text-accent-600 dark:text-accent-300' ?>">
                                <i data-lucide="<?= $agenda['jenis'] === 'Sidang' ? 'presentation' : 'messages-square' ?>" class="h-4 w-4"></i>
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="ui-text min-w-0 truncate text-xs font-semibold"><?= e($agenda['judul']) ?></p>
                                    <span class="<?= e(status_badge_class($agenda['status'])) ?>"><?= e(ucfirst(str_replace('_', ' ', (string) $agenda['status']))) ?></span>
                                </div>
                                <p class="ui-muted mt-1 text-[10px]"><?= e($agenda['jenis']) ?> · <?= e(tanggal_indo($agenda['tanggal'], str_contains((string) $agenda['tanggal'], ':'))) ?> · <?= e($agenda['meta']) ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section id="revisi" class="ui-card p-6">
            <div class="mb-4 flex items-center justify-between gap-3">
                <div>
                    <h2 class="ui-heading text-sm font-semibold">Status Revisi</h2>
                    <p class="ui-muted mt-0.5 text-[11px]">Revisi yang masih terbuka</p>
                </div>
                <span class="ui-badge <?= $revisi === [] ? 'ui-badge-success' : 'ui-badge-warning' ?>"><?= e(count($revisi)) ?> terbuka</span>
            </div>

            <?php if ($revisi === []): ?>
                <?php $icon = 'file-check-2'; $title = 'Tidak ada revisi terbuka'; $description = 'Catatan revisi dari sidang akan tampil di sini.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
            <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($revisi as $item): ?>
                        <div class="rounded-xl border border-amber-500/25 bg-amber-500/5 p-3">
                            <p class="ui-text text-xs font-medium"><?= e($item['catatan']) ?></p>
                            <p class="ui-muted mt-1 text-[10px]">
                                Batas: <?= e($item['batas_waktu'] ? tanggal_indo($item['batas_waktu']) : 'belum ditentukan') ?>
                            </p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <div class="grid gap-6">
        <section class="ui-card overflow-hidden">
            <div class="border-b border-[var(--sinta-border)] px-6 py-4">
                <h2 class="ui-heading text-sm font-semibold">Riwayat Pengajuan Judul</h2>
            </div>
            <?php if ($pengajuanRows === []): ?>
                <?php $icon = 'file-text'; $title = 'Belum ada pengajuan'; $description = 'Pengajuan judul tugas akhir belum tercatat.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="ui-table">
                        <thead><tr><th>Judul</th><th>Periode</th><th>Status</th><th>Diajukan</th></tr></thead>
                        <tbody>
                            <?php foreach ($pengajuanRows as $row): ?>
                                <tr>
                                    <td class="max-w-sm"><p class="ui-text line-clamp-2 text-xs font-medium"><?= e($row['judul']) ?></p></td>
                                    <td class="text-xs"><?= e($row['periode'] ?? '-') ?></td>
                                    <td><span class="<?= e(status_badge_class($row['status'])) ?>"><?= e(ucfirst(str_replace('_', ' ', (string) $row['status']))) ?></span></td>
                                    <td class="whitespace-nowrap text-xs"><?= e($row['diajukan_at'] ? tanggal_indo($row['diajukan_at'], true) : '-') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

    </div>
</div>
