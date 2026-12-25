<?php

declare(strict_types=1);

use App\Services\TugasAkhirService;

/** @var array<int, array<string, mixed>> $rows */
/** @var string $mode */
/** @var string $status */
/** @var string $q */
/** @var array<int, string> $statusOptions */
/** @var array<string, int> $statusCounts */
/** @var array{prodi_id:int, fakultas_id:int, label:string} $scope */

$deskripsi = $mode === 'mahasiswa'
    ? 'Catatan revisi pascasidang, dokumen perbaikan, dan status persetujuan pembimbing serta penguji.'
    : 'Revisi mahasiswa dalam cakupan kewenangan Anda beserta status persetujuannya.';
$aksiLabel = null;
$aksiHref = null;
$aksiModal = null;
require APP_PATH . '/Views/components/page-header.php';
?>
<?php if ($mode !== 'mahasiswa'): ?>
    <div class="flex flex-wrap items-center gap-2">
        <span class="ui-badge ui-badge-neutral"><?= e($scope['label']) ?></span>
        <span class="ui-badge <?= ((int) ($statusCounts['terbuka'] ?? 0) + (int) ($statusCounts['diajukan'] ?? 0)) > 0 ? 'ui-badge-warning' : 'ui-badge-success' ?>">
            <?= e((string) ((int) ($statusCounts['terbuka'] ?? 0) + (int) ($statusCounts['diajukan'] ?? 0))) ?> menunggu
        </span>
    </div>

    <section class="ui-card p-5">
        <form method="get" action="<?= e(url('/tugas-akhir/revisi')) ?>" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="lg:col-span-2">
                <label for="q" class="ui-label">Cari</label>
                <input id="q" name="q" type="search" value="<?= e($q) ?>" placeholder="Nama, NIM, judul TA, atau judul revisi" class="ui-input">
            </div>
            <div>
                <label for="status" class="ui-label">Status revisi</label>
                <select id="status" name="status" class="ui-input">
                    <option value="">Semua status</option>
                    <?php foreach ($statusOptions as $option): ?>
                        <option value="<?= e($option) ?>" <?= $status === $option ? 'selected' : '' ?>>
                            <?= e(TugasAkhirService::revisiStatusLabel($option)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="ui-btn ui-btn-primary">
                    <i data-lucide="search" class="h-4 w-4"></i>
                    Terapkan
                </button>
                <a href="<?= e(url('/tugas-akhir/revisi')) ?>" class="ui-btn ui-btn-secondary">Reset</a>
            </div>
        </form>
    </section>
<?php endif; ?>

<section class="ui-card overflow-hidden">
    <div class="border-b border-[var(--sinta-border)] px-6 py-4">
        <h2 class="ui-heading text-sm font-semibold">Daftar revisi</h2>
        <p class="ui-muted mt-0.5 text-xs">Riwayat revisi tidak dihapus agar tetap menjadi arsip administrasi.</p>
    </div>

    <?php if ($rows === []): ?>
        <div class="p-6">
            <?php $icon = 'file-pen-line'; $title = 'Belum ada revisi'; $description = $mode === 'mahasiswa' ? 'Catatan revisi dari pembimbing atau penguji akan tampil di sini setelah sidang.' : 'Tidak ada revisi yang cocok dengan filter saat ini.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th scope="col">Revisi</th>
                        <?php if ($mode !== 'mahasiswa'): ?>
                            <th scope="col">Mahasiswa</th>
                        <?php endif; ?>
                        <th scope="col">Judul TA</th>
                        <th scope="col">Batas waktu</th>
                        <th scope="col">Dokumen</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td class="px-5 py-3.5">
                                <p class="text-xs font-medium"><?= e((string) $row['judul']) ?></p>
                                <p class="ui-muted mt-0.5 text-[10px]">Dibuat <?= e(tanggal_indo((string) $row['created_at'])) ?></p>
                            </td>
                            <?php if ($mode !== 'mahasiswa'): ?>
                                <td class="px-5 py-3.5">
                                    <p class="text-xs font-medium"><?= e((string) $row['mahasiswa_nama']) ?></p>
                                    <p class="ui-muted mt-0.5 text-[10px]"><?= e((string) $row['nim']) ?></p>
                                </td>
                            <?php endif; ?>
                            <td class="px-5 py-3.5">
                                <p class="max-w-xs truncate text-xs"><?= e((string) $row['judul_ta']) ?></p>
                                <p class="ui-muted mt-0.5 text-[10px]"><?= e((string) ($row['sidang_jenis'] ?? '-')) ?></p>
                            </td>
                            <td class="px-5 py-3.5 text-xs"><?= e($row['batas_waktu'] !== null ? tanggal_indo((string) $row['batas_waktu']) : '-') ?></td>
                            <td class="px-5 py-3.5 text-xs"><?= e((string) ($row['jumlah_dokumen'] ?? 0)) ?> berkas</td>
                            <td class="px-5 py-3.5">
                                <span class="<?= e(status_badge_class((string) $row['status'])) ?>"><?= e(TugasAkhirService::revisiStatusLabel((string) $row['status'])) ?></span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <a href="<?= e(url('/tugas-akhir/revisi/' . $row['id'])) ?>" class="ui-btn ui-btn-secondary ui-btn-sm">
                                    <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                                    Detail
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
