<?php

declare(strict_types=1);

/** @var array<string, mixed>|null $tahun */

$edit = $tahun !== null;
$aksi = $edit ? '/admin/tahun-akademik/' . $tahun['id'] : '/admin/tahun-akademik';
?>
<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0">
        <a href="<?= e(url('/admin/tahun-akademik')) ?>" class="inline-flex items-center gap-1.5 text-xs font-medium ui-muted transition hover:text-accent-600">
            <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
            Kembali ke daftar tahun akademik
        </a>
        <p class="ui-eyebrow mt-3">SINTA WEB</p>
        <h1 class="ui-heading mt-1 text-2xl font-bold tracking-tight"><?= e($edit ? 'Ubah Tahun Akademik' : 'Tambah Tahun Akademik') ?></h1>
        <p class="ui-muted mt-1 text-sm">Rentang tahun akademik yang digunakan seluruh proses akademik.</p>
    </div>
</div>

<form method="post" action="<?= e(url($aksi)) ?>" class="space-y-6">
    <?= csrf_field() ?>

    <section class="ui-card overflow-hidden">
        <div class="border-b border-[var(--sinta-border)] px-6 py-4">
            <h2 class="ui-heading text-sm font-semibold">Informasi tahun akademik</h2>
            <p class="ui-muted mt-0.5 text-xs">Hanya satu tahun akademik yang dapat aktif pada satu waktu.</p>
        </div>
        <div class="grid gap-4 px-6 py-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="kode" class="ui-label">Kode tahun akademik</label>
                <input id="kode" name="kode" type="text" required maxlength="15"
                       value="<?= e(old('kode', $tahun['kode'] ?? '')) ?>" placeholder="Contoh: 2025/2026"
                       class="ui-input" <?= has_error('kode') ? 'aria-invalid="true"' : '' ?>>
                <?php if (has_error('kode')): ?><p class="ui-error"><?= e(form_error('kode')) ?></p><?php endif; ?>
            </div>

            <div>
                <label for="tanggal_mulai" class="ui-label">Tanggal mulai</label>
                <input id="tanggal_mulai" name="tanggal_mulai" type="date" required
                       value="<?= e(old('tanggal_mulai', $tahun['tanggal_mulai'] ?? '')) ?>"
                       class="ui-input" <?= has_error('tanggal_mulai') ? 'aria-invalid="true"' : '' ?>>
                <?php if (has_error('tanggal_mulai')): ?><p class="ui-error"><?= e(form_error('tanggal_mulai')) ?></p><?php endif; ?>
            </div>

            <div>
                <label for="tanggal_selesai" class="ui-label">Tanggal selesai</label>
                <input id="tanggal_selesai" name="tanggal_selesai" type="date" required
                       value="<?= e(old('tanggal_selesai', $tahun['tanggal_selesai'] ?? '')) ?>"
                       class="ui-input" <?= has_error('tanggal_selesai') ? 'aria-invalid="true"' : '' ?>>
                <?php if (has_error('tanggal_selesai')): ?><p class="ui-error"><?= e(form_error('tanggal_selesai')) ?></p><?php endif; ?>
            </div>

            <div class="sm:col-span-2">
                <label class="flex items-start gap-3 rounded-xl border border-[var(--sinta-border)] bg-[var(--sinta-surface-muted)] px-4 py-3">
                    <input type="checkbox" name="is_active" value="1"
                           <?= (string) old('is_active', (string) ($tahun['is_active'] ?? ($edit ? '0' : '1'))) === '1' ? 'checked' : '' ?>
                           class="mt-0.5 h-4 w-4 rounded border-[var(--sinta-border)] text-accent-600 focus:ring-accent-500">
                    <span>
                        <span class="ui-heading block text-sm font-medium">Jadikan tahun akademik aktif</span>
                        <span class="ui-muted block text-xs">Tahun akademik lain akan dinonaktifkan otomatis.</span>
                    </span>
                </label>
            </div>
        </div>
    </section>

    <div class="flex items-center justify-end gap-2">
        <a href="<?= e(url('/admin/tahun-akademik')) ?>" class="ui-btn ui-btn-secondary">Batal</a>
        <button type="submit" class="ui-btn ui-btn-primary">
            <i data-lucide="save" class="h-4 w-4"></i>
            Simpan
        </button>
    </div>
</form>
