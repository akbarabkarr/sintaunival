<?php

declare(strict_types=1);

/** @var array<string, mixed>|null $sesi */
/** @var array<string, mixed> $mahasiswa */
/** @var array<string, mixed> $pengajuan */
/** @var array<int, array<string, mixed>> $pembimbing */

$edit = $sesi !== null;
$aksi = $edit ? '/tugas-akhir/bimbingan/' . $sesi['id'] : '/tugas-akhir/bimbingan';
$maks = format_bytes(\App\Core\Upload::maxSize());
$ekstensi = strtoupper(implode(', ', \App\Core\Upload::extensions()));
$tanggalDefault = old('tanggal', $sesi['tanggal'] ?? date('Y-m-d'));
?>
<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0">
        <a href="<?= e(url('/tugas-akhir/bimbingan')) ?>" class="inline-flex items-center gap-1.5 text-xs font-medium ui-muted transition hover:text-accent-600">
            <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
            Kembali ke bimbingan
        </a>
        <p class="ui-eyebrow mt-3">SINTA WEB</p>
        <h1 class="ui-heading mt-1 text-2xl font-bold tracking-tight"><?= e($edit ? 'Perbarui Bimbingan' : 'Ajukan Bimbingan') ?></h1>
        <p class="ui-muted mt-1 text-sm"><?= e((string) $pengajuan['judul']) ?></p>
    </div>
</div>

<form method="post" action="<?= e(url($aksi)) ?>" enctype="multipart/form-data" class="space-y-6">
    <?= csrf_field() ?>

    <section class="ui-card overflow-hidden">
        <div class="border-b border-[var(--sinta-border)] px-6 py-4">
            <h2 class="ui-heading text-sm font-semibold">Informasi sesi</h2>
            <p class="ui-muted mt-0.5 text-xs">Pilih pembimbing dan tuliskan topik yang dibahas.</p>
        </div>

        <div class="grid gap-4 px-6 py-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="pembimbing_id" class="ui-label">Pembimbing</label>
                <select id="pembimbing_id" name="pembimbing_id" required class="ui-input" <?= has_error('pembimbing_id') ? 'aria-invalid="true"' : '' ?>>
                    <option value="">Pilih pembimbing</option>
                    <?php foreach ($pembimbing as $row): ?>
                        <option value="<?= e((string) $row['id']) ?>"
                            <?= (string) old('pembimbing_id', $sesi['pembimbing_id'] ?? '') === (string) $row['id'] ? 'selected' : '' ?>>
                            <?= e((string) $row['dosen_nama']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (has_error('pembimbing_id')): ?><p class="ui-error"><?= e(form_error('pembimbing_id')) ?></p><?php endif; ?>
            </div>

            <div>
                <label for="tanggal" class="ui-label">Tanggal bimbingan</label>
                <input id="tanggal" name="tanggal" type="date" required
                       value="<?= e((string) $tanggalDefault) ?>"
                       class="ui-input" <?= has_error('tanggal') ? 'aria-invalid="true"' : '' ?>>
                <?php if (has_error('tanggal')): ?><p class="ui-error"><?= e(form_error('tanggal')) ?></p><?php endif; ?>
            </div>

            <div>
                <label for="topik" class="ui-label">Topik</label>
                <input id="topik" name="topik" type="text" required maxlength="200"
                       value="<?= e(old('topik', $sesi['topik'] ?? '')) ?>"
                       placeholder="Contoh: Pembahasan metodologi penelitian"
                       class="ui-input" <?= has_error('topik') ? 'aria-invalid="true"' : '' ?>>
                <?php if (has_error('topik')): ?><p class="ui-error"><?= e(form_error('topik')) ?></p><?php endif; ?>
            </div>

            <div class="sm:col-span-2">
                <label for="catatan" class="ui-label">Catatan konsultasi <span class="ui-muted">(opsional)</span></label>
                <textarea id="catatan" name="catatan" rows="5" maxlength="5000"
                          placeholder="Ringkasan hasil konsultasi dan rencana tindak lanjut."
                          class="ui-input" <?= has_error('catatan') ? 'aria-invalid="true"' : '' ?>><?= e(old('catatan', $sesi['catatan'] ?? '')) ?></textarea>
                <?php if (has_error('catatan')): ?><p class="ui-error"><?= e(form_error('catatan')) ?></p><?php endif; ?>
            </div>

            <div class="sm:col-span-2">
                <label for="dokumen" class="ui-label">Dokumen pendukung <span class="ui-muted">(opsional)</span></label>
                <input id="dokumen" name="dokumen" type="file" accept=".pdf,.doc,.docx"
                       class="ui-input file:mr-3 file:rounded-lg file:border-0 file:bg-accent-500/10 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-accent-700"
                       <?= has_error('dokumen') ? 'aria-invalid="true"' : '' ?>>
                <p class="ui-muted mt-1 text-[11px]">Format <?= e($ekstensi) ?>, maksimal <?= e($maks) ?>.</p>
                <?php if (has_error('dokumen')): ?><p class="ui-error"><?= e(form_error('dokumen')) ?></p><?php endif; ?>
            </div>
        </div>
    </section>

    <div class="flex items-center justify-end gap-2">
        <a href="<?= e(url('/tugas-akhir/bimbingan' . ($edit ? '/' . $sesi['id'] : ''))) ?>" class="ui-btn ui-btn-secondary">Batal</a>
        <button type="submit" class="ui-btn ui-btn-primary">
            <i data-lucide="send" class="h-4 w-4"></i>
            <?= $edit ? 'Kirim ulang' : 'Kirim ke pembimbing' ?>
        </button>
    </div>
</form>
