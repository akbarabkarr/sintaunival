<?php

declare(strict_types=1);

/** @var array<int, array<string, mixed>> $periode */
/** @var array<int, array<string, mixed>> $tahunAkademik */

$deskripsi = 'Periode akademik (semester) di dalam tahun akademik.';
$aksiModal = 'dialog-periode';
$aksiLabel = 'Tambah Periode';
require APP_PATH . '/Views/components/page-header.php';

$labelClass = 'ui-label';
$inputClass = 'ui-input';
$normalBorder = '';
$errorBorder = '';
$errorText = 'ui-error';
?>
<?php if ($tahunAkademik === []): ?>
    <div class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
        <i data-lucide="info" class="mt-0.5 h-5 w-5 flex-none"></i>
        <p>
            Tambahkan tahun akademik terlebih dahulu sebelum membuat periode akademik.
            <a href="<?= e(url('/admin/tahun-akademik')) ?>" class="font-semibold underline decoration-amber-400 underline-offset-2">Buka halaman tahun akademik</a>.
        </p>
    </div>
<?php endif; ?>

<div class="ui-card overflow-hidden">
    <?php if ($periode === []): ?>
        <div class="px-6 py-16 text-center">
            <span class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-slate-50 text-slate-300">
                <i data-lucide="calendar-clock" class="h-6 w-6"></i>
            </span>
            <p class="mt-3 text-sm font-medium text-slate-600">Belum ada periode akademik</p>
            <p class="mt-1 text-xs text-slate-400">Periode akademik menjadi acuan pengajuan dan pelaksanaan tugas akhir.</p>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th scope="col">Periode</th>
                        <th scope="col">Tahun Akademik</th>
                        <th scope="col">Jenis</th>
                        <th scope="col">Rentang</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($periode as $row): ?>
                        <tr>
                            <td class="px-5 py-3.5 font-medium text-slate-800"><?= e($row['nama']) ?></td>
                            <td class="px-5 py-3.5 text-xs text-slate-500"><?= e($row['tahun_kode']) ?></td>
                            <td class="px-5 py-3.5 text-xs text-slate-500"><?= e($row['jenis']) ?></td>
                            <td class="px-5 py-3.5 text-xs text-slate-500">
                                <?= e(tanggal_indo($row['tanggal_mulai'])) ?> &ndash; <?= e(tanggal_indo($row['tanggal_selesai'])) ?>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="<?= e(status_badge_class((int) $row['is_active'] === 1 ? 'aktif' : 'nonaktif')) ?>">
                                    <?= (int) $row['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="<?= e(url('/admin/periode-akademik/' . $row['id'] . '/edit')) ?>" class="ui-btn ui-btn-secondary ui-btn-sm">
                                        <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                        Ubah
                                    </a>
                                    <form method="post"
                                          action="<?= e(url('/admin/periode-akademik/' . $row['id'] . '/hapus')) ?>"
                                          data-confirm="Hapus periode <?= e($row['nama']) ?>?"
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

<dialog id="dialog-periode"
        data-open-on-load="<?= has_error('tahun_akademik_id') || has_error('nama') || has_error('jenis') || has_error('tanggal_mulai') || has_error('tanggal_selesai') ? '1' : '0' ?>"
        class="ui-dialog max-w-lg">
    <form method="post" action="<?= e(url('/admin/periode-akademik')) ?>" class="flex max-h-[85vh] flex-col">
        <?= csrf_field() ?>
        <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-5 py-4">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Tambah Periode Akademik</h2>
                <p class="mt-0.5 text-xs text-slate-400">Hanya satu periode yang dapat aktif pada satu waktu.</p>
            </div>
            <button type="button" data-modal-close class="grid h-8 w-8 place-items-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-600" aria-label="Tutup">
                <i data-lucide="x" class="h-4 w-4"></i>
            </button>
        </div>

        <div class="space-y-4 overflow-y-auto px-5 py-5">
            <div>
                <label for="periode-tahun" class="<?= e($labelClass) ?>">Tahun akademik</label>
                <select id="periode-tahun" name="tahun_akademik_id" required
                        class="<?= e($inputClass . ' ' . (has_error('tahun_akademik_id') ? $errorBorder : $normalBorder)) ?>">
                    <option value="">Pilih tahun akademik</option>
                    <?php foreach ($tahunAkademik as $item): ?>
                        <option value="<?= e((string) $item['id']) ?>" <?= (string) old('tahun_akademik_id') === (string) $item['id'] ? 'selected' : '' ?>>
                            <?= e($item['kode']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (has_error('tahun_akademik_id')): ?>
                    <p class="<?= e($errorText) ?>"><?= e(form_error('tahun_akademik_id')) ?></p>
                <?php endif; ?>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="periode-nama" class="<?= e($labelClass) ?>">Nama periode</label>
                    <input id="periode-nama" name="nama" type="text" required maxlength="50"
                           value="<?= e(old('nama')) ?>" placeholder="Contoh: Ganjil 2025/2026"
                           class="<?= e($inputClass . ' ' . (has_error('nama') ? $errorBorder : $normalBorder)) ?>">
                    <?php if (has_error('nama')): ?>
                        <p class="<?= e($errorText) ?>"><?= e(form_error('nama')) ?></p>
                    <?php endif; ?>
                </div>
                <div>
                    <label for="periode-jenis" class="<?= e($labelClass) ?>">Jenis</label>
                    <input id="periode-jenis" name="jenis" type="text" required maxlength="20" list="jenis-periode"
                           value="<?= e(old('jenis')) ?>" placeholder="Contoh: ganjil"
                           class="<?= e($inputClass . ' ' . (has_error('jenis') ? $errorBorder : $normalBorder)) ?>">
                    <datalist id="jenis-periode">
                        <option value="ganjil"></option>
                        <option value="genap"></option>
                    </datalist>
                    <?php if (has_error('jenis')): ?>
                        <p class="<?= e($errorText) ?>"><?= e(form_error('jenis')) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="periode-mulai" class="<?= e($labelClass) ?>">Tanggal mulai</label>
                    <input id="periode-mulai" name="tanggal_mulai" type="date" required
                           value="<?= e(old('tanggal_mulai')) ?>"
                           class="<?= e($inputClass . ' ' . (has_error('tanggal_mulai') ? $errorBorder : $normalBorder)) ?>">
                    <?php if (has_error('tanggal_mulai')): ?>
                        <p class="<?= e($errorText) ?>"><?= e(form_error('tanggal_mulai')) ?></p>
                    <?php endif; ?>
                </div>
                <div>
                    <label for="periode-selesai" class="<?= e($labelClass) ?>">Tanggal selesai</label>
                    <input id="periode-selesai" name="tanggal_selesai" type="date" required
                           value="<?= e(old('tanggal_selesai')) ?>"
                           class="<?= e($inputClass . ' ' . (has_error('tanggal_selesai') ? $errorBorder : $normalBorder)) ?>">
                    <?php if (has_error('tanggal_selesai')): ?>
                        <p class="<?= e($errorText) ?>"><?= e(form_error('tanggal_selesai')) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <label class="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50/60 px-3.5 py-3">
                <input type="checkbox" name="is_active" value="1" <?= old('is_active') === '1' ? 'checked' : '' ?>
                       class="mt-0.5 h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                <span>
                    <span class="block text-sm font-medium text-slate-700">Jadikan periode aktif</span>
                    <span class="block text-xs text-slate-400">Periode lain akan otomatis dinonaktifkan.</span>
                </span>
            </label>
        </div>

        <div class="flex items-center justify-end gap-2 border-t border-slate-100 bg-slate-50/70 px-5 py-4">
            <button type="button" data-modal-close class="ui-btn ui-btn-secondary">
                Batal
            </button>
            <button type="submit" <?= $tahunAkademik === [] ? 'disabled' : '' ?> class="ui-btn ui-btn-primary">
                Simpan
            </button>
        </div>
    </form>
</dialog>
