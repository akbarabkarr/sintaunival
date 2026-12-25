<?php

declare(strict_types=1);

/** @var array<string, mixed>|null $fakultas */

$edit = $fakultas !== null;
$aksi = $edit ? '/admin/fakultas/' . $fakultas['id'] : '/admin/fakultas';
?>
<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0">
        <a href="<?= e(url('/admin/fakultas')) ?>" class="inline-flex items-center gap-1.5 text-xs font-medium ui-muted transition hover:text-accent-600">
            <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
            Kembali ke daftar fakultas
        </a>
        <p class="ui-eyebrow mt-3">SINTA WEB</p>
        <h1 class="ui-heading mt-1 text-2xl font-bold tracking-tight"><?= e($edit ? 'Ubah Fakultas' : 'Tambah Fakultas') ?></h1>
        <p class="ui-muted mt-1 text-sm">Data induk program studi pada struktur akademik.</p>
    </div>
</div>

<form method="post" action="<?= e(url($aksi)) ?>" class="space-y-6">
    <?= csrf_field() ?>

    <section class="ui-card overflow-hidden">
        <div class="border-b border-[var(--sinta-border)] px-6 py-4">
            <h2 class="ui-heading text-sm font-semibold">Informasi fakultas</h2>
            <p class="ui-muted mt-0.5 text-xs">Kode fakultas harus unik di seluruh sistem.</p>
        </div>
        <div class="grid gap-4 px-6 py-5 sm:grid-cols-2">
            <div>
                <label for="kode" class="ui-label">Kode</label>
                <input id="kode" name="kode" type="text" required maxlength="20"
                       value="<?= e(old('kode', $fakultas['kode'] ?? '')) ?>" placeholder="Contoh: FT"
                       class="ui-input" <?= has_error('kode') ? 'aria-invalid="true"' : '' ?>>
                <?php if (has_error('kode')): ?><p class="ui-error"><?= e(form_error('kode')) ?></p><?php endif; ?>
            </div>
            <div>
                <label for="nama" class="ui-label">Nama fakultas</label>
                <input id="nama" name="nama" type="text" required maxlength="150"
                       value="<?= e(old('nama', $fakultas['nama'] ?? '')) ?>" placeholder="Nama lengkap fakultas"
                       class="ui-input" <?= has_error('nama') ? 'aria-invalid="true"' : '' ?>>
                <?php if (has_error('nama')): ?><p class="ui-error"><?= e(form_error('nama')) ?></p><?php endif; ?>
            </div>

            <?php if ($edit): ?>
                <div class="sm:col-span-2">
                    <label class="flex items-start gap-3 rounded-xl border border-[var(--sinta-border)] bg-[var(--sinta-surface-muted)] px-4 py-3">
                        <input type="checkbox" name="is_active" value="1"
                               <?= (string) old('is_active', (string) ($fakultas['is_active'] ?? 0)) === '1' ? 'checked' : '' ?>
                               class="mt-0.5 h-4 w-4 rounded border-[var(--sinta-border)] text-accent-600 focus:ring-accent-500">
                        <span>
                            <span class="ui-heading block text-sm font-medium">Fakultas aktif</span>
                            <span class="ui-muted block text-xs">Fakultas nonaktif tidak ditampilkan pada pilihan program studi.</span>
                        </span>
                    </label>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <div class="flex items-center justify-end gap-2">
        <a href="<?= e(url('/admin/fakultas')) ?>" class="ui-btn ui-btn-secondary">Batal</a>
        <button type="submit" class="ui-btn ui-btn-primary">
            <i data-lucide="save" class="h-4 w-4"></i>
            Simpan
        </button>
    </div>
</form>
