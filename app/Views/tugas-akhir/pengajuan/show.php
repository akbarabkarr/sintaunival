<?php

declare(strict_types=1);

/** @var array<string, mixed> $pengajuan */
/** @var array<int, array<string, mixed>> $dokumen */
/** @var array<int, array<string, mixed>> $pembimbing */
/** @var array<int, array<string, mixed>> $riwayatPembimbing */
/** @var array<int, array<string, mixed>> $bimbingan */
/** @var array<int, array<string, mixed>> $tanggapan */
/** @var int $minBimbingan */
/** @var int $approved */
/** @var bool $bisaEdit */

$status = (string) $pengajuan['status'];
$sudahDiterbitkan = !empty($pengajuan['diterbitkan_at']);
$labelStatus = ($status === 'diterima' && !$sudahDiterbitkan)
    ? 'Menunggu Penerbitan'
    : ucfirst(str_replace('_', ' ', $status));
$classStatus = ($status === 'diterima' && !$sudahDiterbitkan)
    ? 'ui-badge ui-badge-warning'
    : status_badge_class($status);
$maks = format_bytes(\App\Core\Upload::maxSize());
$ekstensi = strtoupper(implode(', ', \App\Core\Upload::extensions()));
?>
<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0">
        <a href="<?= e(url('/tugas-akhir/pengajuan')) ?>" class="inline-flex items-center gap-1.5 text-xs font-medium ui-muted transition hover:text-accent-600">
            <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
            Kembali ke pengajuan
        </a>
        <p class="ui-eyebrow mt-3">SINTA WEB</p>
        <h1 class="ui-heading mt-1 text-2xl font-bold tracking-tight">Detail Pengajuan Judul</h1>
        <p class="ui-muted mt-1 text-sm">
            <?= e((string) ($pengajuan['periode_nama'] ?? '-')) ?>
            &middot; <?= e((string) ($pengajuan['tahun_kode'] ?? '-')) ?>
        </p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <span class="<?= e($classStatus) ?>"><?= e($labelStatus) ?></span>
        <?php if ($bisaEdit): ?>
            <a href="<?= e(url('/tugas-akhir/pengajuan/' . $pengajuan['id'] . '/edit')) ?>" class="ui-btn ui-btn-primary ui-btn-sm">
                <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                Ubah
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="grid gap-6 xl:grid-cols-3">
    <section class="ui-card p-6 xl:col-span-2">
        <p class="ui-eyebrow">Judul diajukan</p>
        <h2 class="ui-heading mt-1.5 text-lg font-semibold"><?= e((string) $pengajuan['judul']) ?></h2>

        <dl class="mt-4 grid gap-3 text-xs sm:grid-cols-2">
            <div>
                <dt class="ui-muted">Judul (EN)</dt>
                <dd class="ui-heading mt-0.5 font-medium"><?= e((string) ($pengajuan['judul_en'] ?? '-')) ?></dd>
            </div>
            <div>
                <dt class="ui-muted">Topik</dt>
                <dd class="ui-heading mt-0.5 font-medium"><?= e((string) ($pengajuan['topik'] ?? '-')) ?></dd>
            </div>
            <div>
                <dt class="ui-muted">Topik (EN)</dt>
                <dd class="ui-heading mt-0.5 font-medium"><?= e((string) ($pengajuan['topik_en'] ?? '-')) ?></dd>
            </div>
            <div>
                <dt class="ui-muted">Diajukan pada</dt>
                <dd class="ui-heading mt-0.5 font-medium">
                    <?= e(!empty($pengajuan['diajukan_at']) ? tanggal_indo((string) $pengajuan['diajukan_at']) : tanggal_indo((string) $pengajuan['created_at'])) ?>
                </dd>
            </div>
            <?php if ($sudahDiterbitkan): ?>
                <div>
                    <dt class="ui-muted">Diterbitkan pada</dt>
                    <dd class="ui-heading mt-0.5 font-medium"><?= e(tanggal_indo((string) $pengajuan['diterbitkan_at'], true)) ?></dd>
                </div>
            <?php endif; ?>
        </dl>

        <?php if (!empty($pengajuan['abstrak'])): ?>
            <div class="mt-5">
                <p class="ui-muted text-xs font-medium">Abstrak</p>
                <p class="ui-text mt-1 whitespace-pre-line text-sm leading-relaxed"><?= e((string) $pengajuan['abstrak']) ?></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($pengajuan['catatan']) && ($sudahDiterbitkan || in_array($status, ['revisi', 'ditolak'], true))): ?>
            <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                <p class="font-semibold">Catatan keputusan</p>
                <p class="mt-1 whitespace-pre-line"><?= e((string) $pengajuan['catatan']) ?></p>
            </div>
        <?php endif; ?>
    </section>

    <section class="ui-card p-6">
        <h2 class="ui-heading text-sm font-semibold">Progres bimbingan</h2>
        <div class="mt-4">
            <?php $label = 'Sesi disetujui'; $value = $approved; $max = max(1, $minBimbingan); $caption = 'Minimal ' . $minBimbingan . ' sesi bimbingan disetujui.'; include APP_PATH . '/Views/components/progress-bar.php'; ?>
        </div>
        <a href="<?= e(url('/tugas-akhir/bimbingan')) ?>" class="ui-btn ui-btn-secondary ui-btn-sm mt-5">
            <i data-lucide="messages-square" class="h-3.5 w-3.5"></i>
            Buka bimbingan
        </a>
    </section>
</div>

<div class="grid gap-6 xl:grid-cols-2">
    <section class="ui-card overflow-hidden">
        <div class="flex items-center justify-between gap-3 border-b border-[var(--sinta-border)] px-6 py-4">
            <div>
                <h2 class="ui-heading text-sm font-semibold">Pembimbing aktif</h2>
                <p class="ui-muted mt-0.5 text-xs">Ditetapkan oleh program studi.</p>
            </div>
            <span class="ui-badge ui-badge-neutral"><?= $sudahDiterbitkan ? e((string) count($pembimbing)) . ' orang' : 'Belum diterbitkan' ?></span>
        </div>

        <div class="p-6">
            <?php if (!$sudahDiterbitkan): ?>
                <?php $icon = 'user-check'; $title = 'Pembimbing belum diterbitkan'; $description = 'Nama Dosen Pembimbing 1 dan 2 akan tampil setelah hasil persetujuan diterbitkan oleh Kaprodi.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
            <?php elseif ($pembimbing === []): ?>
                <?php $icon = 'user-check'; $title = 'Pembimbing belum ditetapkan'; $description = 'Penetapan dilakukan program studi pada proses persetujuan judul.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
            <?php else: ?>
                <ul class="space-y-3">
                    <?php foreach ($pembimbing as $row): ?>
                        <li class="flex items-start gap-3 rounded-xl border border-[var(--sinta-border)] px-3 py-3">
                            <span class="grid h-9 w-9 flex-none place-items-center rounded-lg bg-accent-500/10 text-xs font-bold text-accent-600">
                                <?= e((string) $row['urutan']) ?>
                            </span>
                            <div class="min-w-0">
                                <p class="ui-heading truncate text-sm font-medium"><?= e((string) $row['dosen_nama']) ?></p>
                                <p class="ui-muted truncate text-[11px]"><?= e((string) ($row['nidn'] ?? '-')) ?></p>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <?php if (count($riwayatPembimbing) > count($pembimbing)): ?>
            <div class="border-t border-[var(--sinta-border)] px-6 py-4">
                <p class="ui-muted text-xs font-medium">Riwayat penugasan</p>
                <ul class="mt-2 space-y-2">
                    <?php foreach ($riwayatPembimbing as $row): ?>
                        <?php if ((string) $row['status'] === 'aktif') { continue; } ?>
                        <li class="flex items-center justify-between gap-3 text-[11px]">
                            <span class="ui-muted"><?= e((string) $row['dosen_nama']) ?> &middot; Pembimbing <?= e((string) $row['urutan']) ?></span>
                            <span class="ui-badge ui-badge-neutral"><?= e(ucfirst((string) $row['status'])) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </section>

    <section class="ui-card overflow-hidden">
        <div class="flex items-center justify-between gap-3 border-b border-[var(--sinta-border)] px-6 py-4">
            <div>
                <h2 class="ui-heading text-sm font-semibold">Dokumen Pendukung</h2>
                <p class="ui-muted mt-0.5 text-xs">Format <?= e($ekstensi) ?>, maksimal <?= e($maks) ?>.</p>
            </div>
        </div>

        <div class="p-6">
            <?php if ($dokumen === []): ?>
                <p class="ui-muted text-xs">Belum ada dokumen pendukung.</p>
            <?php else: ?>
                <ul class="space-y-2">
                    <?php foreach ($dokumen as $row): ?>
                        <li class="flex items-center justify-between gap-3 rounded-xl border border-[var(--sinta-border)] px-3 py-2.5">
                            <div class="flex min-w-0 items-center gap-2.5">
                                <i data-lucide="file-text" class="h-4 w-4 flex-none text-slate-400"></i>
                                <div class="min-w-0">
                                    <p class="ui-heading truncate text-xs font-medium"><?= e((string) $row['nama_asli']) ?></p>
                                    <p class="ui-muted text-[10px]"><?= e(format_bytes((int) ($row['ukuran'] ?? 0))) ?></p>
                                </div>
                            </div>
                            <div class="flex flex-none items-center gap-1">
                                <a href="<?= e(url('/tugas-akhir/dokumen/pengajuan/' . $row['id'])) ?>" class="ui-btn ui-btn-ghost ui-btn-icon !h-8 !w-8" aria-label="Unduh dokumen">
                                    <i data-lucide="download" class="h-3.5 w-3.5"></i>
                                </a>
                                <?php if (in_array($status, ['draft', 'diajukan', 'revisi', 'ditolak'], true)): ?>
                                    <form method="post" action="<?= e(url('/tugas-akhir/pengajuan/' . $pengajuan['id'] . '/dokumen/' . $row['id'] . '/hapus')) ?>" data-confirm="Hapus dokumen ini?" class="inline-flex">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="ui-btn ui-btn-ghost ui-btn-icon !h-8 !w-8 text-rose-500" aria-label="Hapus dokumen">
                                            <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <?php if (in_array($status, ['draft', 'diajukan', 'revisi', 'ditolak'], true)): ?>
                <form method="post" action="<?= e(url('/tugas-akhir/pengajuan/' . $pengajuan['id'] . '/dokumen')) ?>" enctype="multipart/form-data" class="mt-4 space-y-2">
                    <?= csrf_field() ?>
                    <label for="dokumen-baru" class="ui-label">Unggah dokumen</label>
                    <input id="dokumen-baru" name="dokumen" type="file" required accept=".pdf,.doc,.docx"
                           class="ui-input file:mr-3 file:rounded-lg file:border-0 file:bg-accent-500/10 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-accent-700">
                    <?php if (has_error('dokumen')): ?><p class="ui-error"><?= e(form_error('dokumen')) ?></p><?php endif; ?>
                    <button type="submit" class="ui-btn ui-btn-secondary ui-btn-sm">
                        <i data-lucide="upload" class="h-3.5 w-3.5"></i>
                        Unggah
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </section>
</div>

<?php if ($tanggapan !== []): ?>
    <section class="ui-card p-6">
        <h2 class="ui-heading text-sm font-semibold">Tanggapan</h2>
        <ul class="mt-4 space-y-4">
            <?php foreach ($tanggapan as $row): ?>
                <li class="rounded-xl border border-[var(--sinta-border)] px-4 py-3">
                    <div class="flex items-center justify-between gap-3">
                        <p class="ui-heading text-xs font-semibold"><?= e((string) ($row['nama'] ?? 'Sistem')) ?></p>
                        <p class="ui-muted text-[10px]"><?= e(tanggal_indo((string) $row['created_at'])) ?></p>
                    </div>
                    <p class="ui-text mt-1 whitespace-pre-line text-xs leading-relaxed"><?= e((string) $row['isi']) ?></p>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<section class="ui-card overflow-hidden">
    <div class="flex items-center justify-between gap-3 border-b border-[var(--sinta-border)] px-6 py-4">
        <div>
            <h2 class="ui-heading text-sm font-semibold">Bimbingan tercatat</h2>
            <p class="ui-muted mt-0.5 text-xs">Seluruh sesi bimbingan Anda.</p>
        </div>
        <a href="<?= e(url('/tugas-akhir/bimbingan')) ?>" class="ui-btn ui-btn-secondary ui-btn-sm">Kelola</a>
    </div>
    <div class="p-6">
        <?php if ($bimbingan === []): ?>
            <?php $icon = 'messages-square'; $title = 'Belum ada bimbingan'; $description = 'Sesi bimbingan tampil setelah Anda mengirim pengajuan bimbingan.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
        <?php else: ?>
            <ul class="space-y-2">
                <?php foreach (array_slice($bimbingan, 0, 8) as $row): ?>
                    <li class="flex items-center justify-between gap-3 rounded-xl border border-[var(--sinta-border)] px-3 py-2.5">
                        <div class="min-w-0">
                            <p class="ui-heading truncate text-xs font-medium"><?= e((string) $row['topik']) ?></p>
                            <p class="ui-muted text-[10px]">
                                <?= e(tanggal_indo((string) $row['tanggal'])) ?>
                                &middot; <?= e((string) ($row['pembimbing_nama'] ?? '-')) ?>
                            </p>
                        </div>
                        <div class="flex flex-none items-center gap-2">
                            <span class="<?= e(status_badge_class((string) $row['status'])) ?>"><?= e(ucfirst((string) $row['status'])) ?></span>
                            <a href="<?= e(url('/tugas-akhir/bimbingan/' . $row['id'])) ?>" class="ui-btn ui-btn-ghost ui-btn-icon !h-8 !w-8" aria-label="Detail bimbingan">
                                <i data-lucide="chevron-right" class="h-4 w-4"></i>
                            </a>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>
