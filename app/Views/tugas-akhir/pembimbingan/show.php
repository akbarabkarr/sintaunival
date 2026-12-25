<?php

declare(strict_types=1);

/** @var array<string, mixed> $pembimbing */
/** @var array<int, array<string, mixed>> $sessions */
/** @var int $approved */
/** @var int $minBimbingan */
?>
<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0">
        <a href="<?= e(url('/tugas-akhir/pembimbingan')) ?>" class="inline-flex items-center gap-1.5 text-xs font-medium ui-muted transition hover:text-accent-600">
            <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
            Kembali ke pembimbingan
        </a>
        <p class="ui-eyebrow mt-3">SINTA WEB</p>
        <h1 class="ui-heading mt-1 text-2xl font-bold tracking-tight"><?= e((string) $pembimbing['mahasiswa_nama']) ?></h1>
        <p class="ui-muted mt-1 text-sm">
            <?= e((string) $pembimbing['nim']) ?> &middot; Pembimbing <?= e((string) $pembimbing['urutan']) ?>
            &middot; <?= e((string) $pembimbing['prodi_nama']) ?>
        </p>
    </div>
    <a href="<?= e(url('/tugas-akhir/verifikasi/' . $pembimbing['pengajuan_id'])) ?>" class="ui-btn ui-btn-secondary ui-btn-sm">
        <i data-lucide="file-text" class="h-3.5 w-3.5"></i>
        Lihat pengajuan judul
    </a>
</div>

<div class="grid gap-6 xl:grid-cols-3">
    <section class="ui-card p-6 xl:col-span-2">
        <p class="ui-eyebrow">Judul tugas akhir</p>
        <h2 class="ui-heading mt-1.5 text-lg font-semibold"><?= e((string) $pembimbing['judul']) ?></h2>
        <p class="ui-muted mt-2 text-xs">Status judul: <?= e(ucfirst(str_replace('_', ' ', (string) $pembimbing['status_pengajuan']))) ?></p>
    </section>

    <section class="ui-card p-6">
        <h2 class="ui-heading text-sm font-semibold">Progres bimbingan</h2>
        <div class="mt-4">
            <?php $label = 'Sesi disetujui'; $value = $approved; $max = max(1, $minBimbingan); $caption = 'Target minimal ' . $minBimbingan . ' sesi.'; include APP_PATH . '/Views/components/progress-bar.php'; ?>
        </div>

        <div class="mt-4 border-t border-[var(--sinta-border)] pt-4">
            <div class="flex items-center justify-between gap-3">
                <p class="ui-heading text-xs font-semibold">Penyelesaian bimbingan</p>
                <span class="ui-badge <?= ($statusPenyelesaian ?? '') === 'Selesai' ? 'ui-badge-success' : (($statusPenyelesaian ?? '') === 'Menunggu Penyelesaian' ? 'ui-badge-warning' : 'ui-badge-neutral') ?>">
                    <?= e((string) ($statusPenyelesaian ?? 'Dalam Proses')) ?>
                </span>
            </div>
            <p class="ui-muted mt-2 text-[11px] leading-relaxed">
                <?= e((string) ($approvedForPembimbing ?? 0)) ?>/<?= e((string) $minBimbingan) ?> sesi disetujui pada penugasan ini.
            </p>
            <?php if (!empty($sudahSelesai)): ?>
                <p class="ui-muted mt-2 text-[11px]">Dinyatakan selesai pada <?= e(tanggal_indo((string) $pembimbing['selesai_at'], true)) ?>.</p>
            <?php elseif (!empty($bisaNyatakanSelesai)): ?>
                <form method="post" action="<?= e(url('/tugas-akhir/pembimbingan/' . $pembimbing['id'] . '/selesai')) ?>"
                      data-confirm="Nyatakan bimbingan mahasiswa ini selesai? Pernyataan ini tidak dapat diubah kembali."
                      data-confirm-title="Nyatakan Selesai"
                      data-confirm-label="Nyatakan Selesai"
                      class="mt-3">
                    <?= csrf_field() ?>
                    <button type="submit" class="ui-btn ui-btn-primary ui-btn-sm w-full">
                        <i data-lucide="check"></i>
                        Nyatakan Selesai
                    </button>
                </form>
            <?php else: ?>
                <p class="ui-muted mt-2 text-[11px]">Pernyataan selesai aktif setelah minimal <?= e((string) $minBimbingan) ?> sesi disetujui pada penugasan ini.</p>
            <?php endif; ?>
        </div>
    </section>
</div>

<section class="ui-card overflow-hidden">
    <div class="border-b border-[var(--sinta-border)] px-6 py-4">
        <h2 class="ui-heading text-sm font-semibold">Riwayat bimbingan</h2>
        <p class="ui-muted mt-0.5 text-xs">Seluruh sesi yang tercatat pada penugasan ini.</p>
    </div>

    <?php if ($sessions === []): ?>
        <div class="p-6">
            <?php $icon = 'messages-square'; $title = 'Belum ada bimbingan'; $description = 'Mahasiswa belum mengirim sesi bimbingan.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th scope="col">Tanggal</th>
                        <th scope="col">Topik</th>
                        <th scope="col">Status</th>
                        <th scope="col">Dokumen</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sessions as $row): ?>
                        <tr>
                            <td class="px-5 py-3.5 text-xs"><?= e(tanggal_indo((string) $row['tanggal'])) ?></td>
                            <td class="px-5 py-3.5"><p class="max-w-md truncate text-xs"><?= e((string) $row['topik']) ?></p></td>
                            <td class="px-5 py-3.5">
                                <span class="<?= e(status_badge_class((string) $row['status'])) ?>"><?= e(ucfirst((string) $row['status'])) ?></span>
                            </td>
                            <td class="px-5 py-3.5 text-xs"><?= e((string) ($row['jumlah_dokumen'] ?? 0)) ?> berkas</td>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center justify-end">
                                    <a href="<?= e(url('/tugas-akhir/tinjauan-bimbingan/' . $row['id'])) ?>" class="ui-btn ui-btn-secondary ui-btn-sm">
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
