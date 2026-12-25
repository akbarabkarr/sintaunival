<?php

declare(strict_types=1);

/** @var array<int, array<string, mixed>> $komponen */

$deskripsi = 'Komponen dan bobot nilai sidang yang dipakai pada perhitungan nilai akhir.';
$aksiHref = url('/admin/komponen-penilaian/tambah');
$aksiLabel = 'Tambah Komponen';
require APP_PATH . '/Views/components/page-header.php';

$totalAktif = 0;
foreach ($komponen as $row) {
    if ((int) $row['is_active'] === 1) {
        $totalAktif += (float) $row['bobot'];
    }
}
?>
<div class="grid gap-4 sm:grid-cols-3">
    <div class="ui-card p-5">
        <p class="ui-muted text-xs font-medium">Total Komponen</p>
        <p class="ui-heading mt-2 text-3xl font-bold"><?= e((string) count($komponen)) ?></p>
        <p class="ui-muted mt-1 text-[11px]">Seluruh komponen terdaftar</p>
    </div>
    <div class="ui-card p-5">
        <p class="ui-muted text-xs font-medium">Komponen Aktif</p>
        <p class="ui-heading mt-2 text-3xl font-bold"><?= e((string) count(array_filter($komponen, static fn (array $row): bool => (int) $row['is_active'] === 1))) ?></p>
        <p class="ui-muted mt-1 text-[11px]">Digunakan pada penilaian</p>
    </div>
    <div class="ui-card p-5">
        <p class="ui-muted text-xs font-medium">Akumulasi Bobot Aktif</p>
        <p class="ui-heading mt-2 text-3xl font-bold"><?= e(number_format($totalAktif, 2, ',', '.')) ?>%</p>
        <p class="ui-muted mt-1 text-[11px]">Sesuaikan agar total bobot mencapai 100%</p>
    </div>
</div>

<div class="ui-card overflow-hidden">
    <?php if ($komponen === []): ?>
        <?php $icon = 'list-checks'; $title = 'Belum ada komponen penilaian'; $description = 'Tambahkan komponen nilai sebelum sidang dinilai.'; $actionLabel = 'Tambah Komponen'; $actionHref = url('/admin/komponen-penilaian/tambah'); include APP_PATH . '/Views/components/empty-state.php'; ?>
    <?php else: ?>
        <div class="ui-table-wrap">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th scope="col">Komponen</th>
                        <th scope="col">Deskripsi</th>
                        <th scope="col">Kelompok</th>
                        <th scope="col">Bobot</th>
                        <th scope="col">Status</th>
                        <th scope="col">Diperbarui</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($komponen as $row): ?>
                        <tr>
                            <td>
                                <div class="flex items-center gap-2.5">
                                    <span class="grid h-8 w-8 flex-none place-items-center rounded-lg bg-accent-500/10 text-accent-600 dark:text-accent-300">
                                        <i data-lucide="list-checks" class="h-4 w-4"></i>
                                    </span>
                                    <p class="ui-heading text-xs font-semibold"><?= e($row['nama']) ?></p>
                                </div>
                            </td>
                            <td class="ui-muted max-w-xs truncate text-xs"><?= e($row['deskripsi'] ?? '-') ?></td>
                            <td class="text-xs"><?= e($row['kelompok'] ?? '-') ?></td>
                            <td>
                                <div class="flex items-center gap-2">
                                    <div class="h-1.5 w-24 overflow-hidden rounded-full bg-[var(--sinta-surface-muted)]">
                                        <div class="h-full rounded-full bg-accent-500" style="width: <?= e((string) max(0, min(100, (float) $row['bobot']))) ?>%"></div>
                                    </div>
                                    <span class="ui-text text-xs font-medium"><?= e(number_format((float) $row['bobot'], 2, ',', '.')) ?>%</span>
                                </div>
                            </td>
                            <td>
                                <span class="<?= e(status_badge_class((int) $row['is_active'] === 1 ? 'aktif' : 'nonaktif')) ?>">
                                    <?= (int) $row['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                                </span>
                            </td>
                            <td class="whitespace-nowrap text-xs"><?= e(tanggal_indo((string) $row['updated_at'], true)) ?></td>
                            <td>
                                <div class="flex items-center justify-end gap-2">
                                    <a href="<?= e(url('/admin/komponen-penilaian/' . $row['id'] . '/edit')) ?>" class="ui-btn ui-btn-secondary ui-btn-sm">
                                        <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                        Ubah
                                    </a>
                                    <form method="post"
                                          action="<?= e(url('/admin/komponen-penilaian/' . $row['id'] . '/hapus')) ?>"
                                          data-confirm="Hapus komponen <?= e($row['nama']) ?>?"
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
