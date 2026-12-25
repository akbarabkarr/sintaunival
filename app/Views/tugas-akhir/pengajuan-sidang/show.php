<?php

declare(strict_types=1);

/** @var array<string, mixed>|null $sidang */
/** @var array<int, array<string, mixed>> $komponen */
/** @var bool $selesai */
/** @var array<int, array<string, mixed>> $revisi */
/** @var bool $canVerifyRevisi */

$deskripsi = 'Detail sidang, informasi mahasiswa, dan nilai per komponen.';
$aksiLabel = null;
$aksiHref = null;
$aksiModal = null;
require APP_PATH . '/Views/components/page-header.php';
?>
<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0">
        <a href="<?= e(url('/tugas-akhir/pengajuan-sidang')) ?>" class="inline-flex items-center gap-1.5 text-xs font-medium ui-muted transition hover:text-accent-600">
            <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
            Kembali
        </a>
        <p class="ui-eyebrow mt-3">SINTA WEB</p>
        <h1 class="ui-heading mt-1 text-2xl font-bold tracking-tight"><?= e((string) ($sidang['judul'] ?? '-')) ?></h1>
        <p class="ui-muted mt-1 text-sm">
            <?= e((string) ($sidang['mahasiswa_nama'] ?? '')) ?> &middot; <?= e((string) ($sidang['status'] ?? '')) ?>
        </p>
    </div>
    <span class="ui-badge ui-badge-neutral"><?= e(\App\Services\TugasAkhirService::statusLabel((string) ($sidang['status'] ?? ''))) ?></span>
</div>

<div class="grid gap-6 xl:grid-cols-3">
    <section class="ui-card p-6 xl:col-span-2">
        <p class="ui-eyebrow">Informasi sidang</p>
        <dl class="mt-4 grid gap-3 text-xs sm:grid-cols-2">
            <div><dt class="ui-muted">Jenis</dt><dd class="ui-heading mt-0.5 font-medium"><?= e((string) ($sidang['jenis'] ?? '-')) ?></dd></div>
            <div><dt class="ui-muted">Tanggal</dt><dd class="ui-heading mt-0.5 font-medium"><?= e($sidang['tanggal'] !== null ? (string) $sidang['tanggal'] : '-') ?></dd></div>
            <div><dt class="ui-muted">Ruang</dt><dd class="ui-heading mt-0.5 font-medium"><?= e((string) ($sidang['ruang'] ?? '-')) ?></dd></div>
            <div><dt class="ui-muted">NIM</dt><dd class="ui-heading mt-0.5 font-medium"><?= e((string) ($sidang['nim'] ?? '-')) ?></dd></div>
        </dl>
    </section>
    <section class="ui-card p-6">
        <h2 class="ui-heading text-sm font-semibold">Komponen aktif</h2>
        <p class="ui-muted mt-2 text-xs"><?= e((string) count($komponen)) ?> komponen</p>
        <?php if ($selesai): ?>
            <p class="ui-muted mt-2 text-xs">Semua penguji sudah menilai semua komponen.</p>
        <?php endif; ?>
    </section>
</div>

<?php if ((string) ($sidang['status'] ?? '') === 'terjadwal'): ?>
    <?php if (!empty($sudahMenilai)): ?>
        <section class="ui-card p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="ui-heading text-sm font-semibold">Nilai komponen</h2>
                <span class="ui-badge ui-badge-success">Sudah Dikirim<?php if (!empty($urutanSaya)): ?> &middot; Penguji <?= e((string) $urutanSaya) ?><?php endif; ?></span>
            </div>
            <div class="mt-4 space-y-3">
                <?php foreach ($komponen as $komponen): ?>
                    <?php $nilaiIsi = $nilaiSaya[(int) $komponen['id']] ?? null; ?>
                    <div class="rounded-xl border border-[var(--sinta-border)] p-3">
                        <p class="ui-heading text-sm font-medium"><?= e((string) $komponen['nama']) ?></p>
                        <p class="ui-text mt-1 text-sm">Nilai: <?= $nilaiIsi !== null ? e(number_format((float) $nilaiIsi['nilai'], 2, ',', '.')) : '-' ?></p>
                        <?php if ($nilaiIsi !== null && !empty($nilaiIsi['catatan'])): ?>
                            <p class="ui-muted mt-1 text-xs">Catatan: <?= e((string) $nilaiIsi['catatan']) ?></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if (!empty($rekomendasiSaya)): ?>
                <p class="ui-muted mt-3 text-xs"><span class="ui-heading font-semibold">Rekomendasi:</span> <?= e((string) $rekomendasiSaya) ?></p>
            <?php endif; ?>
            <p class="ui-muted mt-3 text-[11px]">Penilaian ini terkunci dan tidak dapat diubah.</p>
        </section>
    <?php else: ?>
    <section class="ui-card p-6">
        <h2 class="ui-heading text-sm font-semibold">Nilai komponen<?php if (!empty($urutanSaya)): ?> — Penguji <?= e((string) $urutanSaya) ?><?php endif; ?></h2>
        <form method="post" action="<?= e(url('/tugas-akhir/pengajuan-sidang/' . $sidang['id'] . '/nilai')) ?>" class="mt-4 space-y-4">
            <?= csrf_field() ?>
            <?php foreach ($komponen as $komponen): ?>
                <div class="rounded-xl border border-[var(--sinta-border)] p-3">
                    <p class="ui-heading text-sm font-medium"><?= e((string) $komponen['nama']) ?></p>
                    <?php if (!empty($komponen['deskripsi'])): ?>
                        <p class="ui-muted mt-0.5 text-[11px]"><?= e((string) $komponen['deskripsi']) ?><?php if (!empty($komponen['kelompok'])): ?> &middot; <?= e((string) $komponen['kelompok']) ?><?php endif; ?></p>
                    <?php endif; ?>
                    <div class="mt-2 grid gap-2 sm:grid-cols-2">
                        <div>
                            <label for="nilai_<?= e((string) $komponen['id']) ?>" class="ui-label">Nilai</label>
                            <input id="nilai_<?= e((string) $komponen['id']) ?>" name="nilai[<?= e((string) $komponen['id']) ?>]" type="number" step="0.01" min="0" max="999.99" required class="ui-input">
                        </div>
                        <div>
                            <label for="catatan_<?= e((string) $komponen['id']) ?>" class="ui-label">Catatan</label>
                            <input id="catatan_<?= e((string) $komponen['id']) ?>" name="catatan[<?= e((string) $komponen['id']) ?>]" type="text" maxlength="255" class="ui-input">
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            <div>
                <label for="rekomendasi" class="ui-label">Rekomendasi hasil sidang <span class="ui-muted">(opsional)</span></label>
                <textarea id="rekomendasi" name="rekomendasi" rows="3" maxlength="1000" class="ui-input"
                          placeholder="Catatan rekomendasi penguji untuk hasil sidang."></textarea>
                <?php if (has_error('rekomendasi')): ?><p class="ui-error"><?= e(form_error('rekomendasi')) ?></p><?php endif; ?>
            </div>
            <button type="submit" class="ui-btn ui-btn-primary">
                <i data-lucide="check" class="h-4 w-4"></i>
                Kirim nilai
            </button>
        </form>
    </section>
    <?php endif; ?>
<?php else: ?>
    <section class="ui-card p-6">
        <p class="ui-muted text-xs">Nilai hanya dapat disimpan saat status sidang adalah terjadwal.</p>
    </section>
<?php endif; ?>

<section class="ui-card p-6">
    <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="ui-heading text-sm font-semibold">Revisi sidang</h2>
            <p class="ui-muted mt-0.5 text-xs">Catatan revisi dan persetujuan pembimbing/penguji.</p>
        </div>
        <a href="<?= e(url('/tugas-akhir/revisi')) ?>" class="ui-btn ui-btn-ghost ui-btn-sm">Semua revisi</a>
    </div>
    <?php if ($revisi === []): ?>
        <p class="ui-muted mt-2 text-xs">Belum ada catatan revisi.</p>
    <?php else: ?>
        <ul class="mt-3 divide-y divide-[var(--sinta-border)]">
            <?php foreach ($revisi as $row): ?>
                <li class="flex items-center justify-between gap-2 py-2.5 text-xs">
                    <div class="min-w-0">
                        <a href="<?= e(url('/tugas-akhir/revisi/' . $row['id'])) ?>" class="ui-heading truncate font-medium hover:text-accent-600"><?= e((string) $row['judul']) ?></a>
                        <p class="ui-muted mt-0.5 text-[10px]"><?= e(tanggal_indo((string) $row['created_at'])) ?> &middot; <?= e((string) $row['jumlah_dokumen']) ?> dokumen</p>
                    </div>
                    <span class="<?= e(status_badge_class((string) $row['status'])) ?> flex-none"><?= e(\App\Services\TugasAkhirService::revisiStatusLabel((string) $row['status'])) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php if ($canVerifyRevisi): ?>
        <form method="post" action="<?= e(url('/tugas-akhir/sidang/' . $sidang['id'] . '/revisi')) ?>" class="mt-4 grid gap-3 border-t border-[var(--sinta-border)] pt-4 sm:grid-cols-2">
            <?= csrf_field() ?>
            <div>
                <label for="judul_revisi" class="ui-label">Judul revisi</label>
                <input id="judul_revisi" name="judul" type="text" maxlength="200" required class="ui-input">
            </div>
            <div>
                <label for="batas_waktu_revisi" class="ui-label">Batas waktu</label>
                <input id="batas_waktu_revisi" name="batas_waktu" type="date" class="ui-input">
            </div>
            <div class="sm:col-span-2">
                <label for="catatan_revisi" class="ui-label">Catatan revisi</label>
                <textarea id="catatan_revisi" name="catatan" rows="3" maxlength="4000" required class="ui-input"></textarea>
            </div>
            <div class="sm:col-span-2">
                <button type="submit" class="ui-btn ui-btn-primary">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    Tambah catatan revisi
                </button>
            </div>
        </form>
    <?php endif; ?>
</section>
