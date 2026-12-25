<?php

declare(strict_types=1);

/** @var array<string, mixed> $mahasiswa */
/** @var array<string, mixed>|null $pengajuan */
/** @var array<int, array<string, mixed>> $pembimbing */
/** @var array<int, array<string, mixed>> $rows */
/** @var int $approved */
/** @var int $minBimbingan */
/** @var bool $bisaAjukan */

$deskripsi = 'Catat sesi bimbingan, unggah dokumen pendukung, dan pantau persetujuan pembimbing.';
if ($bisaAjukan) {
    $aksiLabel = 'Ajukan Bimbingan';
    $aksiHref = url('/tugas-akhir/bimbingan/tambah');
} else {
    $aksiLabel = null;
    $aksiHref = null;
}
$aksiModal = null;
require APP_PATH . '/Views/components/page-header.php';
?>
<div class="grid gap-6 xl:grid-cols-3">
    <section class="ui-card p-6 xl:col-span-2">
        <div class="flex items-start justify-between gap-4">
            <div class="min-w-0">
                <p class="ui-eyebrow">Target bimbingan</p>
                <h2 class="ui-heading mt-1.5 text-lg font-semibold">
                    <?= e((string) ($pengajuan['judul'] ?? 'Judul belum diterima')) ?>
                </h2>
                <p class="ui-muted mt-1 text-xs">
                    <?php if ($pengajuan !== null): ?>
                        Status judul: <?= e(ucfirst(str_replace('_', ' ', (string) $pengajuan['status']))) ?>
                    <?php else: ?>
                        Belum ada pengajuan judul yang tercatat.
                    <?php endif; ?>
                </p>
            </div>
            <?php if ($pengajuan !== null): ?>
                <span class="<?= e(status_badge_class((string) $pengajuan['status'])) ?>"><?= e(ucfirst((string) $pengajuan['status'])) ?></span>
            <?php endif; ?>
        </div>

        <div class="mt-5">
            <?php $label = 'Bimbingan disetujui'; $value = $approved; $max = max(1, $minBimbingan); $caption = $approved >= $minBimbingan ? 'Minimal bimbingan terpenuhi.' : 'Kurang ' . max(0, $minBimbingan - $approved) . ' sesi dari target.'; include APP_PATH . '/Views/components/progress-bar.php'; ?>
        </div>

        <?php if (!$bisaAjukan): ?>
            <div class="mt-5 rounded-xl border border-[var(--sinta-border)] bg-[var(--sinta-surface-muted)] px-4 py-3 text-xs">
                <?php if ($pengajuan === null): ?>
                    Ajukan judul tugas akhir terlebih dahulu sebelum memulai bimbingan.
                <?php elseif ((string) $pengajuan['status'] !== 'diterima'): ?>
                    Bimbingan tersedia setelah judul tugas akhir diterima.
                <?php else: ?>
                    Bimbingan dapat diajukan setelah pembimbing ditetapkan program studi.
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="ui-card p-6">
        <h2 class="ui-heading text-sm font-semibold">Pembimbing Anda</h2>
        <?php if ($pembimbing === []): ?>
            <p class="ui-muted mt-3 text-xs">Belum ada pembimbing aktif.</p>
        <?php else: ?>
            <ul class="mt-4 space-y-3">
                <?php foreach ($pembimbing as $row): ?>
                    <li class="flex items-start gap-3 rounded-xl border border-[var(--sinta-border)] px-3 py-3">
                        <span class="grid h-9 w-9 flex-none place-items-center rounded-lg bg-accent-500/10 text-xs font-bold text-accent-600"><?= e((string) $row['urutan']) ?></span>
                        <div class="min-w-0">
                            <p class="ui-heading truncate text-sm font-medium"><?= e((string) $row['dosen_nama']) ?></p>
                            <p class="ui-muted truncate text-[11px]"><?= e((string) ($row['nidn'] ?? '-')) ?></p>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<section class="ui-card overflow-hidden">
    <div class="border-b border-[var(--sinta-border)] px-6 py-4">
        <h2 class="ui-heading text-sm font-semibold">Riwayat bimbingan</h2>
        <p class="ui-muted mt-0.5 text-xs">Sesi yang menunggu persetujuan, disetujui, atau perlu revisi.</p>
    </div>

    <?php if ($rows === []): ?>
        <div class="p-6">
            <?php $icon = 'messages-square'; $title = 'Belum ada bimbingan'; $description = 'Ajukan sesi bimbingan pertama untuk mulai mencatat progres.'; $actionLabel = $bisaAjukan ? 'Ajukan bimbingan' : null; $actionHref = $bisaAjukan ? url('/tugas-akhir/bimbingan/tambah') : null; include APP_PATH . '/Views/components/empty-state.php'; ?>
        </div>
    <?php else: ?>
        <?php
        $nomorSesi = [];
        $counterSesi = [];
        foreach (array_reverse($rows) as $nomorRow) {
            $kunciPengajuan = (int) $nomorRow['pengajuan_id'];
            $counterSesi[$kunciPengajuan] = ($counterSesi[$kunciPengajuan] ?? 0) + 1;
            $nomorSesi[(int) $nomorRow['id']] = $counterSesi[$kunciPengajuan];
        }
        ?>
        <div class="overflow-x-auto">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th scope="col">Sesi</th>
                        <th scope="col">Tanggal</th>
                        <th scope="col">Topik</th>
                        <th scope="col">Pembimbing</th>
                        <th scope="col">Status</th>
                        <th scope="col">Dokumen</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td class="px-5 py-3.5 text-xs">
                                <p class="font-medium text-slate-800 dark:text-slate-100">Sesi <?= e((string) ($nomorSesi[(int) $row['id']] ?? '-')) ?></p>
                                <p class="ui-muted text-[10px]">#<?= e((string) $row['id']) ?></p>
                            </td>
                            <td class="px-5 py-3.5 text-xs"><?= e(tanggal_indo((string) $row['tanggal'])) ?></td>
                            <td class="px-5 py-3.5">
                                <p class="max-w-sm truncate font-medium text-slate-800 dark:text-slate-100"><?= e((string) $row['topik']) ?></p>
                            </td>
                            <td class="px-5 py-3.5 text-xs"><?= e((string) ($row['pembimbing_nama'] ?? '-')) ?></td>
                            <td class="px-5 py-3.5">
                                <span class="<?= e(status_badge_class((string) $row['status'])) ?>"><?= e(\App\Services\TugasAkhirService::statusBimbinganLabel((string) $row['status'])) ?></span>
                            </td>
                            <td class="px-5 py-3.5 text-xs"><?= e((string) ($row['jumlah_dokumen'] ?? 0)) ?> berkas</td>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="<?= e(url('/tugas-akhir/bimbingan/' . $row['id'])) ?>" class="ui-btn ui-btn-secondary ui-btn-sm">
                                        <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                                        Detail
                                    </a>
                                    <?php if ((string) $row['status'] === 'revisi'): ?>
                                        <a href="<?= e(url('/tugas-akhir/bimbingan/tambah')) ?>" class="ui-btn ui-btn-primary ui-btn-sm">
                                            <i data-lucide="plus" class="h-3.5 w-3.5"></i>
                                            Ajukan Baru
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
