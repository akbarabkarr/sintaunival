<?php

declare(strict_types=1);

/** @var array<string, mixed>|null $programStudi */
/** @var array<int, array<string, mixed>> $fakultas */

$edit = $programStudi !== null;
$aksi = $edit ? '/admin/program-studi/' . $programStudi['id'] : '/admin/program-studi';
$fakultasTerpilih = (string) old('fakultas_id', (string) ($programStudi['fakultas_id'] ?? ''));
?>
<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0">
        <a href="<?= e(url('/admin/program-studi')) ?>" class="inline-flex items-center gap-1.5 text-xs font-medium ui-muted transition hover:text-accent-600">
            <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
            Kembali ke daftar program studi
        </a>
        <p class="ui-eyebrow mt-3">SINTA WEB</p>
        <h1 class="ui-heading mt-1 text-2xl font-bold tracking-tight"><?= e($edit ? 'Ubah Program Studi' : 'Tambah Program Studi') ?></h1>
        <p class="ui-muted mt-1 text-sm">Program studi menghubungkan mahasiswa dan dosen ke fakultas.</p>
    </div>
</div>

<?php if ($fakultas === []): ?>
    <div class="flex items-start gap-3 rounded-2xl border border-amber-500/25 bg-amber-500/10 px-4 py-3 text-sm text-amber-800 dark:text-amber-200">
        <i data-lucide="info" class="mt-0.5 h-5 w-5 flex-none"></i>
        <p>
            Tambahkan fakultas terlebih dahulu sebelum membuat program studi.
            <a href="<?= e(url('/admin/fakultas')) ?>" class="font-semibold underline underline-offset-2">Buka halaman fakultas</a>.
        </p>
    </div>
<?php endif; ?>

<form method="post" action="<?= e(url($aksi)) ?>" class="space-y-6">
    <?= csrf_field() ?>

    <section class="ui-card overflow-hidden">
        <div class="border-b border-[var(--sinta-border)] px-6 py-4">
            <h2 class="ui-heading text-sm font-semibold">Informasi program studi</h2>
            <p class="ui-muted mt-0.5 text-xs">Kode dan nama program studi harus unik.</p>
        </div>
        <div class="grid gap-4 px-6 py-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="fakultas_id" class="ui-label">Fakultas</label>
                <select id="fakultas_id" name="fakultas_id" required class="ui-select" <?= has_error('fakultas_id') ? 'aria-invalid="true"' : '' ?>>
                    <option value="">Pilih fakultas</option>
                    <?php foreach ($fakultas as $item): ?>
                        <option value="<?= e((string) $item['id']) ?>" <?= $fakultasTerpilih === (string) $item['id'] ? 'selected' : '' ?>>
                            <?= e($item['nama']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (has_error('fakultas_id')): ?><p class="ui-error"><?= e(form_error('fakultas_id')) ?></p><?php endif; ?>
            </div>

            <div>
                <label for="kode" class="ui-label">Kode</label>
                <input id="kode" name="kode" type="text" required maxlength="20"
                       value="<?= e(old('kode', $programStudi['kode'] ?? '')) ?>" placeholder="Contoh: TI"
                       class="ui-input" <?= has_error('kode') ? 'aria-invalid="true"' : '' ?>>
                <?php if (has_error('kode')): ?><p class="ui-error"><?= e(form_error('kode')) ?></p><?php endif; ?>
            </div>

            <div>
                <label for="jenjang" class="ui-label">Jenjang</label>
                <input id="jenjang" name="jenjang" type="text" required maxlength="10" list="jenjang-options"
                       value="<?= e(old('jenjang', $programStudi['jenjang'] ?? '')) ?>" placeholder="Contoh: S1"
                       class="ui-input" <?= has_error('jenjang') ? 'aria-invalid="true"' : '' ?>>
                <datalist id="jenjang-options">
                    <option value="D3"></option>
                    <option value="D4"></option>
                    <option value="S1"></option>
                    <option value="S2"></option>
                    <option value="S3"></option>
                </datalist>
                <?php if (has_error('jenjang')): ?><p class="ui-error"><?= e(form_error('jenjang')) ?></p><?php endif; ?>
            </div>

            <div class="sm:col-span-2">
                <label for="nama" class="ui-label">Nama program studi</label>
                <input id="nama" name="nama" type="text" required maxlength="150"
                       value="<?= e(old('nama', $programStudi['nama'] ?? '')) ?>" placeholder="Nama lengkap program studi"
                       class="ui-input" <?= has_error('nama') ? 'aria-invalid="true"' : '' ?>>
                <?php if (has_error('nama')): ?><p class="ui-error"><?= e(form_error('nama')) ?></p><?php endif; ?>
            </div>

            <?php if ($edit): ?>
                <div class="sm:col-span-2">
                    <label class="flex items-start gap-3 rounded-xl border border-[var(--sinta-border)] bg-[var(--sinta-surface-muted)] px-4 py-3">
                        <input type="checkbox" name="is_active" value="1"
                               <?= (string) old('is_active', (string) ($programStudi['is_active'] ?? 0)) === '1' ? 'checked' : '' ?>
                               class="mt-0.5 h-4 w-4 rounded border-[var(--sinta-border)] text-accent-600 focus:ring-accent-500">
                        <span>
                            <span class="ui-heading block text-sm font-medium">Program studi aktif</span>
                            <span class="ui-muted block text-xs">Program studi nonaktif tidak muncul pada pilihan profil.</span>
                        </span>
                    </label>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <div class="flex items-center justify-end gap-2">
        <a href="<?= e(url('/admin/program-studi')) ?>" class="ui-btn ui-btn-secondary">Batal</a>
        <button type="submit" <?= $fakultas === [] ? 'disabled' : '' ?> class="ui-btn ui-btn-primary">
            <i data-lucide="save" class="h-4 w-4"></i>
            Simpan
        </button>
    </div>
</form>
