<?php

declare(strict_types=1);

/** @var array<string, mixed>|null $periode */
/** @var array<int, array<string, mixed>> $tahunAkademik */

$edit = $periode !== null;
$aksi = $edit ? '/admin/periode-akademik/' . $periode['id'] : '/admin/periode-akademik';
$tahunTerpilih = (string) old('tahun_akademik_id', (string) ($periode['tahun_akademik_id'] ?? ''));
?>
<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0">
        <a href="<?= e(url('/admin/periode-akademik')) ?>" class="inline-flex items-center gap-1.5 text-xs font-medium ui-muted transition hover:text-accent-600">
            <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
            Kembali ke daftar periode akademik
        </a>
        <p class="ui-eyebrow mt-3">SINTA WEB</p>
        <h1 class="ui-heading mt-1 text-2xl font-bold tracking-tight"><?= e($edit ? 'Ubah Periode Akademik' : 'Tambah Periode Akademik') ?></h1>
        <p class="ui-muted mt-1 text-sm">Periode akademik menjadi acuan pengajuan dan pelaksanaan tugas akhir.</p>
    </div>
</div>

<?php if ($tahunAkademik === []): ?>
    <div class="flex items-start gap-3 rounded-2xl border border-amber-500/25 bg-amber-500/10 px-4 py-3 text-sm text-amber-800 dark:text-amber-200">
        <i data-lucide="info" class="mt-0.5 h-5 w-5 flex-none"></i>
        <p>
            Tambahkan tahun akademik terlebih dahulu sebelum membuat periode akademik.
            <a href="<?= e(url('/admin/tahun-akademik')) ?>" class="font-semibold underline underline-offset-2">Buka halaman tahun akademik</a>.
        </p>
    </div>
<?php endif; ?>

<form method="post" action="<?= e(url($aksi)) ?>" class="space-y-6">
    <?= csrf_field() ?>

    <section class="ui-card overflow-hidden">
        <div class="border-b border-[var(--sinta-border)] px-6 py-4">
            <h2 class="ui-heading text-sm font-semibold">Informasi periode akademik</h2>
            <p class="ui-muted mt-0.5 text-xs">Hanya satu periode yang dapat aktif pada satu waktu.</p>
        </div>
        <div class="grid gap-4 px-6 py-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="tahun_akademik_id" class="ui-label">Tahun akademik</label>
                <select id="tahun_akademik_id" name="tahun_akademik_id" required class="ui-select" <?= has_error('tahun_akademik_id') ? 'aria-invalid="true"' : '' ?>>
                    <option value="">Pilih tahun akademik</option>
                    <?php foreach ($tahunAkademik as $item): ?>
                        <option value="<?= e((string) $item['id']) ?>" <?= $tahunTerpilih === (string) $item['id'] ? 'selected' : '' ?>>
                            <?= e($item['kode']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (has_error('tahun_akademik_id')): ?><p class="ui-error"><?= e(form_error('tahun_akademik_id')) ?></p><?php endif; ?>
            </div>

            <div>
                <label for="nama" class="ui-label">Nama periode</label>
                <input id="nama" name="nama" type="text" required maxlength="50"
                       value="<?= e(old('nama', $periode['nama'] ?? '')) ?>" placeholder="Contoh: Ganjil 2025/2026"
                       class="ui-input" <?= has_error('nama') ? 'aria-invalid="true"' : '' ?>>
                <?php if (has_error('nama')): ?><p class="ui-error"><?= e(form_error('nama')) ?></p><?php endif; ?>
            </div>

            <div>
                <label for="jenis" class="ui-label">Jenis</label>
                <input id="jenis" name="jenis" type="text" required maxlength="20" list="jenis-periode"
                       value="<?= e(old('jenis', $periode['jenis'] ?? '')) ?>" placeholder="Contoh: ganjil"
                       class="ui-input" <?= has_error('jenis') ? 'aria-invalid="true"' : '' ?>>
                <datalist id="jenis-periode">
                    <option value="ganjil"></option>
                    <option value="genap"></option>
                    <option value="antara"></option>
                </datalist>
                <?php if (has_error('jenis')): ?><p class="ui-error"><?= e(form_error('jenis')) ?></p><?php endif; ?>
            </div>

            <div>
                <label for="tanggal_mulai" class="ui-label">Tanggal mulai</label>
                <input id="tanggal_mulai" name="tanggal_mulai" type="date" required
                       value="<?= e(old('tanggal_mulai', $periode['tanggal_mulai'] ?? '')) ?>"
                       class="ui-input" <?= has_error('tanggal_mulai') ? 'aria-invalid="true"' : '' ?>>
                <?php if (has_error('tanggal_mulai')): ?><p class="ui-error"><?= e(form_error('tanggal_mulai')) ?></p><?php endif; ?>
            </div>

            <div>
                <label for="tanggal_selesai" class="ui-label">Tanggal selesai</label>
                <input id="tanggal_selesai" name="tanggal_selesai" type="date" required
                       value="<?= e(old('tanggal_selesai', $periode['tanggal_selesai'] ?? '')) ?>"
                       class="ui-input" <?= has_error('tanggal_selesai') ? 'aria-invalid="true"' : '' ?>>
                <?php if (has_error('tanggal_selesai')): ?><p class="ui-error"><?= e(form_error('tanggal_selesai')) ?></p><?php endif; ?>
            </div>

            <div class="sm:col-span-2">
                <label class="flex items-start gap-3 rounded-xl border border-[var(--sinta-border)] bg-[var(--sinta-surface-muted)] px-4 py-3">
                    <input type="checkbox" name="is_active" value="1"
                           <?= (string) old('is_active', (string) ($periode['is_active'] ?? ($edit ? '0' : '1'))) === '1' ? 'checked' : '' ?>
                           class="mt-0.5 h-4 w-4 rounded border-[var(--sinta-border)] text-accent-600 focus:ring-accent-500">
                    <span>
                        <span class="ui-heading block text-sm font-medium">Jadikan periode aktif</span>
                        <span class="ui-muted block text-xs">Periode lain akan dinonaktifkan otomatis.</span>
                    </span>
                </label>
            </div>
        </div>
    </section>

    <div class="flex items-center justify-end gap-2">
        <a href="<?= e(url('/admin/periode-akademik')) ?>" class="ui-btn ui-btn-secondary">Batal</a>
        <button type="submit" <?= $tahunAkademik === [] ? 'disabled' : '' ?> class="ui-btn ui-btn-primary">
            <i data-lucide="save" class="h-4 w-4"></i>
            Simpan
        </button>
    </div>
</form>
