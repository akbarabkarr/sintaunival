<?php

declare(strict_types=1);

/** @var array<int, array<string, mixed>> $programStudi */
/** @var array<int, array<string, mixed>> $fakultas */

$deskripsi = 'Program studi yang berada di bawah masing-masing fakultas.';
$aksiModal = 'dialog-prodi';
$aksiLabel = 'Tambah Program Studi';
require APP_PATH . '/Views/components/page-header.php';

$labelClass = 'ui-label';
$inputClass = 'ui-input';
$normalBorder = '';
$errorBorder = '';
$errorText = 'ui-error';
?>
<?php if ($fakultas === []): ?>
    <div class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
        <i data-lucide="info" class="mt-0.5 h-5 w-5 flex-none"></i>
        <p>
            Tambahkan fakultas terlebih dahulu sebelum membuat program studi.
            <a href="<?= e(url('/admin/fakultas')) ?>" class="font-semibold underline decoration-amber-400 underline-offset-2">Buka halaman fakultas</a>.
        </p>
    </div>
<?php endif; ?>

<div class="ui-card overflow-hidden">
    <?php if ($programStudi === []): ?>
        <div class="px-6 py-16 text-center">
            <span class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-slate-50 text-slate-300">
                <i data-lucide="school" class="h-6 w-6"></i>
            </span>
            <p class="mt-3 text-sm font-medium text-slate-600">Belum ada program studi</p>
            <p class="mt-1 text-xs text-slate-400">Program studi menghubungkan mahasiswa dan dosen ke fakultas.</p>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th scope="col">Kode</th>
                        <th scope="col">Program Studi</th>
                        <th scope="col">Jenjang</th>
                        <th scope="col">Fakultas</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($programStudi as $row): ?>
                        <tr>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex rounded-md bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-medium text-slate-600">
                                    <?= e($row['kode']) ?>
                                </span>
                            </td>
                            <td class="px-5 py-3.5 font-medium text-slate-800"><?= e($row['nama']) ?></td>
                            <td class="px-5 py-3.5 text-xs text-slate-500"><?= e($row['jenjang']) ?></td>
                            <td class="px-5 py-3.5 text-xs text-slate-500"><?= e($row['fakultas_nama']) ?></td>
                            <td class="px-5 py-3.5">
                                <span class="<?= e(status_badge_class((int) $row['is_active'] === 1 ? 'aktif' : 'nonaktif')) ?>">
                                    <?= (int) $row['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="<?= e(url('/admin/program-studi/' . $row['id'] . '/edit')) ?>" class="ui-btn ui-btn-secondary ui-btn-sm">
                                        <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                        Ubah
                                    </a>
                                    <form method="post"
                                          action="<?= e(url('/admin/program-studi/' . $row['id'] . '/hapus')) ?>"
                                          data-confirm="Hapus program studi <?= e($row['nama']) ?>?"
                                          class="inline-flex">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="ui-btn ui-btn-danger ui-btn-sm">
                                            <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<dialog id="dialog-prodi"
        data-open-on-load="<?= has_error('kode') || has_error('nama') || has_error('fakultas_id') || has_error('jenjang') ? '1' : '0' ?>"
        class="ui-dialog max-w-lg">
    <form method="post" action="<?= e(url('/admin/program-studi')) ?>" class="flex max-h-[85vh] flex-col">
        <?= csrf_field() ?>
        <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-5 py-4">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Tambah Program Studi</h2>
                <p class="mt-0.5 text-xs text-slate-400">Pilih fakultas induk dan tentukan jenjangnya.</p>
            </div>
            <button type="button" data-modal-close class="grid h-8 w-8 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600" aria-label="Tutup">
                <i data-lucide="x" class="h-4 w-4"></i>
            </button>
        </div>

        <div class="space-y-4 overflow-y-auto px-5 py-5">
            <div>
                <label for="prodi-fakultas" class="<?= e($labelClass) ?>">Fakultas</label>
                <select id="prodi-fakultas" name="fakultas_id" required
                        class="<?= e($inputClass . ' ' . (has_error('fakultas_id') ? $errorBorder : $normalBorder)) ?>">
                    <option value="">Pilih fakultas</option>
                    <?php foreach ($fakultas as $item): ?>
                        <option value="<?= e((string) $item['id']) ?>" <?= (string) old('fakultas_id') === (string) $item['id'] ? 'selected' : '' ?>>
                            <?= e($item['nama']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (has_error('fakultas_id')): ?>
                    <p class="<?= e($errorText) ?>"><?= e(form_error('fakultas_id')) ?></p>
                <?php endif; ?>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="prodi-kode" class="<?= e($labelClass) ?>">Kode</label>
                    <input id="prodi-kode" name="kode" type="text" required maxlength="20"
                           value="<?= e(old('kode')) ?>" placeholder="Contoh: TI"
                           class="<?= e($inputClass . ' ' . (has_error('kode') ? $errorBorder : $normalBorder)) ?>">
                    <?php if (has_error('kode')): ?>
                        <p class="<?= e($errorText) ?>"><?= e(form_error('kode')) ?></p>
                    <?php endif; ?>
                </div>
                <div>
                    <label for="prodi-jenjang" class="<?= e($labelClass) ?>">Jenjang</label>
                    <input id="prodi-jenjang" name="jenjang" type="text" required maxlength="10"
                           value="<?= e(old('jenjang')) ?>" placeholder="Contoh: S1"
                           class="<?= e($inputClass . ' ' . (has_error('jenjang') ? $errorBorder : $normalBorder)) ?>">
                    <?php if (has_error('jenjang')): ?>
                        <p class="<?= e($errorText) ?>"><?= e(form_error('jenjang')) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <div>
                <label for="prodi-nama" class="<?= e($labelClass) ?>">Nama program studi</label>
                <input id="prodi-nama" name="nama" type="text" required maxlength="150"
                       value="<?= e(old('nama')) ?>" placeholder="Nama lengkap program studi"
                       class="<?= e($inputClass . ' ' . (has_error('nama') ? $errorBorder : $normalBorder)) ?>">
                <?php if (has_error('nama')): ?>
                    <p class="<?= e($errorText) ?>"><?= e(form_error('nama')) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="flex items-center justify-end gap-2 border-t border-slate-100 bg-slate-50/70 px-5 py-4">
            <button type="button" data-modal-close class="ui-btn ui-btn-secondary">
                Batal
            </button>
            <button type="submit" <?= $fakultas === [] ? 'disabled' : '' ?> class="ui-btn ui-btn-primary">
                Simpan
            </button>
        </div>
    </form>
</dialog>
