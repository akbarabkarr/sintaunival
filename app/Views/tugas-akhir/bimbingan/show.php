<?php

declare(strict_types=1);

/** @var array<string, mixed> $sesi */
/** @var array<int, array<string, mixed>> $dokumen */
/** @var int $approved */
/** @var int $minBimbingan */
/** @var bool $bisaEdit */

$status = (string) $sesi['status'];
?>
<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0">
        <a href="<?= e(url('/tugas-akhir/bimbingan')) ?>" class="inline-flex items-center gap-1.5 text-xs font-medium ui-muted transition hover:text-accent-600">
            <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
            Kembali ke bimbingan
        </a>
        <p class="ui-eyebrow mt-3">SINTA WEB</p>
        <h1 class="ui-heading mt-1 text-2xl font-bold tracking-tight"><?= e((string) $sesi['topik']) ?></h1>
        <p class="ui-muted mt-1 text-sm">
            <?= e(tanggal_indo((string) $sesi['tanggal'])) ?>
            &middot; <?= e((string) ($sesi['pembimbing_nama'] ?? '-')) ?>
        </p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <span class="<?= e(status_badge_class($status)) ?>"><?= e(\App\Services\TugasAkhirService::statusBimbinganLabel($status)) ?></span>
        <?php if ($bisaEdit): ?>
            <a href="<?= e(url('/tugas-akhir/bimbingan/' . $sesi['id'] . '/edit')) ?>" class="ui-btn ui-btn-primary ui-btn-sm">
                <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                Perbaiki
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="grid gap-6 xl:grid-cols-3">
    <section class="ui-card p-6 xl:col-span-2">
        <p class="ui-eyebrow">Catatan konsultasi</p>
        <p class="ui-text mt-2 whitespace-pre-line text-sm leading-relaxed">
            <?= e(!empty($sesi['catatan']) ? (string) $sesi['catatan'] : 'Tidak ada catatan konsultasi.') ?>
        </p>

        <?php if (!empty($sesi['tanggapan'])): ?>
            <div class="mt-5 rounded-xl border border-[var(--sinta-border)] bg-[var(--sinta-surface-muted)] px-4 py-3">
                <div class="flex items-center justify-between gap-3">
                    <p class="ui-heading text-xs font-semibold">Tanggapan pembimbing</p>
                    <?php if (!empty($sesi['ditanggapi_at'])): ?>
                        <p class="ui-muted text-[10px]"><?= e((string) ($sesi['penanggap_nama'] ?? '-')) ?> &middot; <?= e(tanggal_indo((string) $sesi['ditanggapi_at'])) ?></p>
                    <?php endif; ?>
                </div>
                <p class="ui-text mt-1.5 whitespace-pre-line text-xs leading-relaxed"><?= e((string) $sesi['tanggapan']) ?></p>
                <p class="ui-muted mt-2 text-[10px]">Sesi ini terkunci dan tidak dapat diubah.<?php if ($status === 'revisi'): ?> Buat pengajuan bimbingan baru untuk melanjutkan.<?php endif; ?></p>
            </div>
        <?php endif; ?>
    </section>

    <section class="ui-card p-6">
        <h2 class="ui-heading text-sm font-semibold">Progres</h2>
        <div class="mt-4">
            <?php $label = 'Bimbingan disetujui'; $value = $approved; $max = max(1, $minBimbingan); $caption = 'Target minimal ' . $minBimbingan . ' sesi.'; include APP_PATH . '/Views/components/progress-bar.php'; ?>
        </div>
    </section>
</div>

<section class="ui-card overflow-hidden">
    <div class="border-b border-[var(--sinta-border)] px-6 py-4">
        <h2 class="ui-heading text-sm font-semibold">Dokumen bimbingan</h2>
        <p class="ui-muted mt-0.5 text-xs">Berkas pendukung yang Anda unggah untuk sesi ini.</p>
    </div>
    <div class="p-6">
        <?php if ($dokumen === []): ?>
            <p class="ui-muted text-xs">Belum ada dokumen pada sesi ini.</p>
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
                        <a href="<?= e(url('/tugas-akhir/dokumen/bimbingan/' . $row['id'])) ?>" class="ui-btn ui-btn-ghost ui-btn-icon !h-8 !w-8" aria-label="Unduh dokumen">
                            <i data-lucide="download" class="h-3.5 w-3.5"></i>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>
