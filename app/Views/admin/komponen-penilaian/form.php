<?php

declare(strict_types=1);

/** @var array<string, mixed>|null $komponen */

$edit = $komponen !== null;
$aksi = $edit ? '/admin/komponen-penilaian/' . $komponen['id'] : '/admin/komponen-penilaian';
?>
<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0">
        <a href="<?= e(url('/admin/komponen-penilaian')) ?>" class="inline-flex items-center gap-1.5 text-xs font-medium ui-muted transition hover:text-accent-600">
            <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
            Kembali ke daftar komponen
        </a>
        <p class="ui-eyebrow mt-3">SINTA WEB</p>
        <h1 class="ui-heading mt-1 text-2xl font-bold tracking-tight"><?= e($edit ? 'Ubah Komponen Penilaian' : 'Tambah Komponen Penilaian') ?></h1>
        <p class="ui-muted mt-1 text-sm">Bobot dipakai untuk menghitung nilai tertimbang sidang.</p>
    </div>
</div>

<form method="post" action="<?= e(url($aksi)) ?>" class="space-y-6">
    <?= csrf_field() ?>

    <section class="ui-card overflow-hidden">
        <div class="border-b border-[var(--sinta-border)] px-6 py-4">
            <h2 class="ui-heading text-sm font-semibold">Informasi komponen</h2>
            <p class="ui-muted mt-0.5 text-xs">Total bobot komponen aktif sebaiknya berjumlah 100%.</p>
        </div>
        <div class="grid gap-4 px-6 py-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="nama" class="ui-label">Nama komponen</label>
                <input id="nama" name="nama" type="text" required maxlength="100"
                       value="<?= e(old('nama', $komponen['nama'] ?? '')) ?>" placeholder="Contoh: Presentasi"
                       class="ui-input" <?= has_error('nama') ? 'aria-invalid="true"' : '' ?>>
                <?php if (has_error('nama')): ?><p class="ui-error"><?= e(form_error('nama')) ?></p><?php endif; ?>
            </div>

            <div>
                <label for="deskripsi" class="ui-label">Deskripsi <span class="ui-muted">(opsional)</span></label>
                <input id="deskripsi" name="deskripsi" type="text" maxlength="255"
                       value="<?= e(old('deskripsi', $komponen['deskripsi'] ?? '')) ?>"
                       class="ui-input" <?= has_error('deskripsi') ? 'aria-invalid="true"' : '' ?>>
                <?php if (has_error('deskripsi')): ?><p class="ui-error"><?= e(form_error('deskripsi')) ?></p><?php endif; ?>
            </div>

            <div>
                <label for="kelompok" class="ui-label">Kelompok <span class="ui-muted">(opsional)</span></label>
                <input id="kelompok" name="kelompok" type="text" maxlength="100"
                       value="<?= e(old('kelompok', $komponen['kelompok'] ?? '')) ?>"
                       class="ui-input" <?= has_error('kelompok') ? 'aria-invalid="true"' : '' ?>>
                <?php if (has_error('kelompok')): ?><p class="ui-error"><?= e(form_error('kelompok')) ?></p><?php endif; ?>
            </div>

            <div>
                <label for="bobot" class="ui-label">Bobot (%)</label>
                <input id="bobot" name="bobot" type="number" required min="0.01" max="100" step="0.01"
                       value="<?= e(old('bobot', $komponen['bobot'] ?? '')) ?>" placeholder="Contoh: 30"
                       class="ui-input" <?= has_error('bobot') ? 'aria-invalid="true"' : '' ?>>
                <?php if (has_error('bobot')): ?><p class="ui-error"><?= e(form_error('bobot')) ?></p><?php endif; ?>
            </div>

            <div class="flex items-end">
                <label class="flex w-full items-start gap-3 rounded-xl border border-[var(--sinta-border)] bg-[var(--sinta-surface-muted)] px-4 py-3">
                    <input type="checkbox" name="is_active" value="1"
                           <?= (string) old('is_active', (string) ($komponen['is_active'] ?? ($edit ? '0' : '1'))) === '1' ? 'checked' : '' ?>
                           class="mt-0.5 h-4 w-4 rounded border-[var(--sinta-border)] text-accent-600 focus:ring-accent-500">
                    <span>
                        <span class="ui-heading block text-sm font-medium">Komponen aktif</span>
                        <span class="ui-muted block text-xs">Hanya komponen aktif yang dihitung.</span>
                    </span>
                </label>
            </div>
        </div>
    </section>

    <div class="flex items-center justify-end gap-2">
        <a href="<?= e(url('/admin/komponen-penilaian')) ?>" class="ui-btn ui-btn-secondary">Batal</a>
        <button type="submit" class="ui-btn ui-btn-primary">
            <i data-lucide="save" class="h-4 w-4"></i>
            Simpan
        </button>
    </div>
</form>
