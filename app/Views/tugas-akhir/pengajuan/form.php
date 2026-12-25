<?php

declare(strict_types=1);

/** @var array<string, mixed>|null $pengajuan */
/** @var array<string, mixed> $mahasiswa */
/** @var array<string, mixed>|null $periode */

$edit = $pengajuan !== null;
$aksi = $edit ? '/tugas-akhir/pengajuan/' . $pengajuan['id'] : '/tugas-akhir/pengajuan';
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
        <h1 class="ui-heading mt-1 text-2xl font-bold tracking-tight">
            <?= e($edit ? 'Perbarui Pengajuan Judul' : 'Ajukan Judul Tugas Akhir') ?>
        </h1>
        <p class="ui-muted mt-1 text-sm">
            <?= $periode !== null
                ? 'Periode aktif: ' . e((string) ($periode['nama'] ?? '-'))
                : 'Belum ada periode akademik aktif.' ?>
        </p>
        <?php if (has_error('periode')): ?><p class="ui-error"><?= e(form_error('periode')) ?></p><?php endif; ?>
    </div>
</div>

<form method="post" action="<?= e(url($aksi)) ?>" enctype="multipart/form-data" class="space-y-6">
    <?= csrf_field() ?>

    <section class="ui-card overflow-hidden">
        <div class="border-b border-[var(--sinta-border)] px-6 py-4">
            <h2 class="ui-heading text-sm font-semibold">Informasi judul</h2>
            <p class="ui-muted mt-0.5 text-xs">Tuliskan judul dan penjelasan singkat rencana penelitian.</p>
        </div>

        <div class="space-y-4 px-6 py-5">
            <div>
                <label for="judul" class="ui-label">Judul</label>
                <input id="judul" name="judul" type="text" required maxlength="255"
                       value="<?= e(old('judul', $pengajuan['judul'] ?? '')) ?>"
                       placeholder="Contoh: Sistem Informasi Monitoring Tugas Akhir Berbasis Web"
                       class="ui-input" <?= has_error('judul') ? 'aria-invalid="true"' : '' ?>>
                <?php if (has_error('judul')): ?><p class="ui-error"><?= e(form_error('judul')) ?></p><?php endif; ?>
            </div>

            <div>
                <label for="judul_en" class="ui-label">Judul (EN)</label>
                <input id="judul_en" name="judul_en" type="text" required maxlength="255"
                       value="<?= e(old('judul_en', $pengajuan['judul_en'] ?? '')) ?>"
                       placeholder="Example: Web-Based Final Project Monitoring Information System"
                       class="ui-input" <?= has_error('judul_en') ? 'aria-invalid="true"' : '' ?>>
                <?php if (has_error('judul_en')): ?><p class="ui-error"><?= e(form_error('judul_en')) ?></p><?php endif; ?>
            </div>

            <div>
                <label for="topik" class="ui-label">Topik</label>
                <input id="topik" name="topik" type="text" required maxlength="100"
                       value="<?= e(old('topik', $pengajuan['topik'] ?? '')) ?>"
                       placeholder="Contoh: Rekayasa Perangkat Lunak"
                       class="ui-input" <?= has_error('topik') ? 'aria-invalid="true"' : '' ?>>
                <?php if (has_error('topik')): ?><p class="ui-error"><?= e(form_error('topik')) ?></p><?php endif; ?>
            </div>

            <div>
                <label for="topik_en" class="ui-label">Topik (EN)</label>
                <input id="topik_en" name="topik_en" type="text" required maxlength="100"
                       value="<?= e(old('topik_en', $pengajuan['topik_en'] ?? '')) ?>"
                       placeholder="Example: Software Engineering"
                       class="ui-input" <?= has_error('topik_en') ? 'aria-invalid="true"' : '' ?>>
                <?php if (has_error('topik_en')): ?><p class="ui-error"><?= e(form_error('topik_en')) ?></p><?php endif; ?>
            </div>

            <div>
                <label for="abstrak" class="ui-label">Abstrak</label>
                <textarea id="abstrak" name="abstrak" rows="5" required maxlength="5000"
                          placeholder="Ringkasan latar belakang, tujuan, dan ruang lingkup penelitian."
                          class="ui-input" <?= has_error('abstrak') ? 'aria-invalid="true"' : '' ?>><?= e(old('abstrak', $pengajuan['abstrak'] ?? '')) ?></textarea>
                <p class="ui-muted mt-1 text-[11px]">Minimal 250 kata, maksimal 300 kata.</p>
                <?php if (has_error('abstrak')): ?><p class="ui-error"><?= e(form_error('abstrak')) ?></p><?php endif; ?>
            </div>

            <div>
                <label for="dokumen" class="ui-label">Dokumen Pendukung <span class="ui-muted">(opsional)</span></label>
                <input id="dokumen" name="dokumen" type="file" accept=".pdf,.doc,.docx"
                       class="ui-input file:mr-3 file:rounded-lg file:border-0 file:bg-accent-500/10 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-accent-700"
                       <?= has_error('dokumen') ? 'aria-invalid="true"' : '' ?>>
                <p class="ui-muted mt-1 text-[11px]">Format <?= e($ekstensi) ?>, maksimal <?= e($maks) ?>.</p>
                <?php if (has_error('dokumen')): ?><p class="ui-error"><?= e(form_error('dokumen')) ?></p><?php endif; ?>
            </div>

            <?php if ($edit && !empty($pengajuan['catatan'])): ?>
                <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                    <p class="font-semibold">Catatan dari verifikator</p>
                    <p class="mt-1 whitespace-pre-line"><?= e((string) $pengajuan['catatan']) ?></p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <div class="flex flex-col-reverse items-stretch gap-2 sm:flex-row sm:items-center sm:justify-end">
        <a href="<?= e(url('/tugas-akhir/pengajuan' . ($edit ? '/' . $pengajuan['id'] : ''))) ?>" class="ui-btn ui-btn-secondary">Batal</a>
        <button type="submit" name="aksi" value="draft" class="ui-btn ui-btn-ghost">
            <i data-lucide="save" class="h-4 w-4"></i>
            Simpan draft
        </button>
        <button type="submit" name="aksi" value="submit" class="ui-btn ui-btn-primary">
            <i data-lucide="send" class="h-4 w-4"></i>
            <?= $edit ? 'Kirim ulang pengajuan' : 'Kirim pengajuan' ?>
        </button>
    </div>
</form>
