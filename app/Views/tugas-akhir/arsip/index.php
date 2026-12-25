<?php

declare(strict_types=1);

use App\Services\TugasAkhirService;

/** @var array<int, array<string, mixed>> $rows */
/** @var string $q */
/** @var int $prodi */
/** @var int $fakultas */
/** @var int $tahun */
/** @var string $kategori */
/** @var array<string, string> $kategoriOptions */
/** @var array<int, array<string, mixed>> $programStudi */
/** @var array<int, array<string, mixed>> $tahunAkademik */
/** @var array{mode:string, prodi_id:int, fakultas_id:int, label:string} $scope */
/** @var bool $canManage */

$deskripsi = 'Pencarian dan filter arsip tugas akhir berdasarkan mahasiswa, judul, tahun akademik, dan kategori.';
$aksiLabel = null;
$aksiHref = null;
$aksiModal = null;
require APP_PATH . '/Views/components/page-header.php';
?>
<div class="flex flex-wrap items-center gap-2">
    <span class="ui-badge ui-badge-neutral"><?= e($scope['label']) ?></span>
    <span class="ui-badge ui-badge-success"><?= e((string) count($rows)) ?> arsip</span>
    <?php if ($canManage): ?>
        <a href="<?= e(url('/tugas-akhir/verifikasi-dokumen')) ?>" class="ui-btn ui-btn-ghost ui-btn-sm">
            <i data-lucide="file-check" class="h-3.5 w-3.5"></i>
            Verifikasi dokumen
        </a>
    <?php endif; ?>
</div>

<section class="ui-card p-5">
    <form method="get" action="<?= e(url('/tugas-akhir/arsip')) ?>" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
        <div class="lg:col-span-2">
            <label for="q" class="ui-label">Cari</label>
            <input id="q" name="q" type="search" value="<?= e($q) ?>" placeholder="Nama, NIM, judul, atau nomor arsip" class="ui-input">
        </div>
        <div class="lg:col-span-2">
            <label for="prodi" class="ui-label">Program studi</label>
            <select id="prodi" name="prodi" class="ui-input" <?= $scope['prodi_id'] > 0 ? 'disabled' : '' ?>>
                <option value="0">Semua program studi</option>
                <?php foreach ($programStudi as $row): ?>
                    <option value="<?= e((string) $row['id']) ?>" <?= $prodi === (int) $row['id'] ? 'selected' : '' ?>>
                        <?= e((string) $row['nama']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if ($scope['prodi_id'] > 0): ?>
                <input type="hidden" name="prodi" value="<?= e((string) $scope['prodi_id']) ?>">
            <?php endif; ?>
        </div>
        <div>
            <label for="tahun" class="ui-label">Tahun akademik</label>
            <select id="tahun" name="tahun" class="ui-input">
                <option value="0">Semua tahun</option>
                <?php foreach ($tahunAkademik as $row): ?>
                    <option value="<?= e((string) $row['id']) ?>" <?= $tahun === (int) $row['id'] ? 'selected' : '' ?>>
                        <?= e((string) $row['kode']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="kategori" class="ui-label">Kategori</label>
            <select id="kategori" name="kategori" class="ui-input">
                <option value="">Semua kategori</option>
                <?php foreach ($kategoriOptions as $value => $label): ?>
                    <option value="<?= e((string) $value) ?>" <?= $kategori === (string) $value ? 'selected' : '' ?>>
                        <?= e((string) $label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php if ($scope['fakultas_id'] > 0): ?>
            <input type="hidden" name="fakultas" value="<?= e((string) $scope['fakultas_id']) ?>">
        <?php endif; ?>
        <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-6">
            <button type="submit" class="ui-btn ui-btn-primary">
                <i data-lucide="search" class="h-4 w-4"></i>
                Terapkan
            </button>
            <a href="<?= e(url('/tugas-akhir/arsip')) ?>" class="ui-btn ui-btn-secondary">Reset</a>
        </div>
    </form>
</section>

<section class="ui-card overflow-hidden">
    <div class="border-b border-[var(--sinta-border)] px-6 py-4">
        <h2 class="ui-heading text-sm font-semibold">Daftar arsip</h2>
        <p class="ui-muted mt-0.5 text-xs">Arsip administratif tidak dihapus. Maksimal 300 data terbaru sesuai filter.</p>
    </div>

    <?php if ($rows === []): ?>
        <div class="p-6">
            <?php $icon = 'archive'; $title = 'Tidak ada arsip'; $description = 'Belum ada arsip tugas akhir yang cocok dengan filter saat ini.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th scope="col">Nomor arsip</th>
                        <th scope="col">Mahasiswa</th>
                        <th scope="col">Judul TA</th>
                        <th scope="col">Program Studi</th>
                        <th scope="col">Tahun</th>
                        <th scope="col">Kategori</th>
                        <th scope="col">Tanggal arsip</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td class="px-5 py-3.5 text-xs font-medium"><?= e((string) $row['nomor_arsip']) ?></td>
                            <td class="px-5 py-3.5">
                                <p class="text-xs font-medium"><?= e((string) $row['mahasiswa_nama']) ?></p>
                                <p class="ui-muted mt-0.5 text-[10px]"><?= e((string) $row['nim']) ?></p>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="max-w-sm truncate text-xs"><?= e((string) $row['judul']) ?></p>
                            </td>
                            <td class="px-5 py-3.5 text-xs"><?= e((string) $row['prodi_nama']) ?></td>
                            <td class="px-5 py-3.5 text-xs"><?= e((string) $row['tahun_kode']) ?></td>
                            <td class="px-5 py-3.5 text-xs"><?= e(TugasAkhirService::kategoriArsipLabel((string) $row['kategori'])) ?></td>
                            <td class="px-5 py-3.5 text-xs"><?= e(tanggal_indo((string) $row['tanggal_arsip'])) ?></td>
                            <td class="px-5 py-3.5 text-right">
                                <a href="<?= e(url('/tugas-akhir/arsip/' . $row['id'])) ?>" class="ui-btn ui-btn-secondary ui-btn-sm">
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
