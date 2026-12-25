<?php

declare(strict_types=1);

/** @var array<string, mixed>|null $sidang */
/** @var array<int, array<string, mixed>> $penguji */
/** @var array<int, array<string, mixed>> $dokumen */
/** @var array<int, array<string, mixed>> $revisi */

$deskripsi = 'Detail pendaftaran sidang dan dokumen persyaratan.';
$aksiLabel = null;
$aksiHref = null;
$aksiModal = null;
require APP_PATH . '/Views/components/page-header.php';
?>
<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0">
        <a href="<?= e(url('/tugas-akhir/sidang')) ?>" class="inline-flex items-center gap-1.5 text-xs font-medium ui-muted transition hover:text-accent-600">
            <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
            Kembali
        </a>
        <p class="ui-eyebrow mt-3">SINTA WEB</p>
        <h1 class="ui-heading mt-1 text-2xl font-bold tracking-tight"><?= e((string) ($sidang['judul'] ?? '-')) ?></h1>
        <p class="ui-muted mt-1 text-sm"><?= e((string) ($sidang['mahasiswa_nama'] ?? '')) ?> &middot; <?= e(\App\Services\TugasAkhirService::statusLabel((string) ($sidang['status'] ?? ''))) ?></p>
    </div>
    <span class="ui-badge ui-badge-neutral"><?= e((string) ($sidang['status'] ?? '')) ?></span>
</div>

<div class="grid gap-6 xl:grid-cols-3">
    <section class="ui-card p-6 xl:col-span-2">
        <p class="ui-eyebrow">Informasi pendaftaran</p>
        <dl class="mt-4 grid gap-3 text-xs sm:grid-cols-2">
            <div><dt class="ui-muted">Jenis</dt><dd class="ui-heading mt-0.5 font-medium"><?= e((string) ($sidang['jenis'] ?? '-')) ?></dd></div>
            <div><dt class="ui-muted">Tanggal</dt><dd class="ui-heading mt-0.5 font-medium"><?= e($sidang['tanggal'] !== null ? (string) $sidang['tanggal'] : '-') ?></dd></div>
            <div><dt class="ui-muted">Ruang</dt><dd class="ui-heading mt-0.5 font-medium"><?= e((string) ($sidang['ruang'] ?? '-')) ?></dd></div>
            <div><dt class="ui-muted">Dibuat</dt><dd class="ui-heading mt-0.5 font-medium"><?= e(tanggal_indo((string) ($sidang['created_at'] ?? ''))) ?></dd></div>
            <?php if (!empty($sidang['catatan'])): ?>
                <div class="sm:col-span-2"><dt class="ui-muted">Catatan</dt><dd class="ui-text mt-0.5 text-xs"><?= e((string) $sidang['catatan']) ?></dd></div>
            <?php endif; ?>
        </dl>
    </section>

    <section class="ui-card p-6">
        <h2 class="ui-heading text-sm font-semibold">Penguji</h2>
        <?php if ($penguji === []): ?>
            <p class="ui-muted mt-2 text-xs">Belum ada penguji ditetapkan.</p>
        <?php else: ?>
            <ul class="mt-2 space-y-1.5">
                <?php foreach ($penguji as $row): ?>
                    <li class="text-xs"><?= e((string) $row['dosen_nama']) ?> &middot; P<?= e((string) $row['urutan']) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<section class="ui-card p-5">
    <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="ui-heading text-sm font-semibold">Revisi pascasidang</h2>
            <p class="ui-muted mt-0.5 text-xs">Catatan revisi dari pembimbing/penguji dan status persetujuannya.</p>
        </div>
        <a href="<?= e(url('/tugas-akhir/revisi')) ?>" class="ui-btn ui-btn-ghost ui-btn-sm">Buka revisi</a>
    </div>
    <?php if ($revisi === []): ?>
        <p class="ui-muted mt-2 text-xs">Belum ada catatan revisi.</p>
    <?php else: ?>
        <ul class="mt-3 divide-y divide-[var(--sinta-border)]">
            <?php foreach ($revisi as $row): ?>
                <li class="flex items-center justify-between gap-2 py-2.5 text-xs">
                    <div class="min-w-0">
                        <a href="<?= e(url('/tugas-akhir/revisi/' . $row['id'])) ?>" class="ui-heading truncate font-medium hover:text-accent-600"><?= e((string) $row['judul']) ?></a>
                        <p class="ui-muted mt-0.5 text-[10px]"><?= e($row['batas_waktu'] !== null ? 'Batas ' . tanggal_indo((string) $row['batas_waktu']) : 'Tanpa batas waktu') ?> &middot; <?= e((string) $row['jumlah_dokumen']) ?> dokumen</p>
                    </div>
                    <span class="<?= e(status_badge_class((string) $row['status'])) ?> flex-none"><?= e(\App\Services\TugasAkhirService::revisiStatusLabel((string) $row['status'])) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<section class="ui-card p-5">
    <h2 class="ui-heading text-sm font-semibold">Dokumen persyaratan</h2>
    <?php if ($dokumen === []): ?>
        <p class="ui-muted mt-2 text-xs">Belum ada dokumen persyaratan.</p>
    <?php else: ?>
        <ul class="mt-2 space-y-1.5">
            <?php foreach ($dokumen as $row): ?>
                <li class="flex items-center justify-between gap-3 text-xs">
                    <span class="truncate"><?= e((string) $row['nama_asli']) ?></span>
                    <a href="<?= e(url('/tugas-akhir/dokumen/persyaratan/' . $row['id'])) ?>" class="ui-btn ui-btn-ghost ui-btn-icon !h-7 !w-7" aria-label="Unduh dokumen"></a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
