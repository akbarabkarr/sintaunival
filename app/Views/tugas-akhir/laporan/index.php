<?php

declare(strict_types=1);

/** @var array{prodi_id:int, fakultas_id:int, label:string} $scope */
/** @var string $jenis */
/** @var array<string, string> $jenisOptions */
/** @var array{fakultas:int, prodi:int, tahun:int} $filters */
/** @var array<string, mixed> $ringkasan */
/** @var array<int, array<string, mixed>> $rows */
/** @var array<int, array<string, mixed>> $programStudi */
/** @var array<int, array<string, mixed>> $fakultasList */
/** @var array<int, array<string, mixed>> $tahunAkademik */
/** @var string $exportUrl */

$deskripsi = 'Rekapitulasi mahasiswa, pengajuan, bimbingan, sidang, revisi, penyelesaian, dan aktivitas dosen.';
$aksiLabel = null;
$aksiHref = null;
$aksiModal = null;
require APP_PATH . '/Views/components/page-header.php';

$tabUrl = static function (string $value) use ($filters): string {
    $query = array_filter([
        'jenis' => $value,
        'fakultas' => $filters['fakultas'],
        'prodi' => $filters['prodi'],
        'tahun' => $filters['tahun'],
    ], static fn (mixed $item): bool => $item !== 0 && $item !== '' && $item !== null);

    return url('/tugas-akhir/laporan' . ($query !== [] ? '?' . http_build_query($query) : ''));
};
?>
<div class="no-print flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap items-center gap-2">
        <span class="ui-badge ui-badge-neutral"><?= e($scope['label']) ?></span>
        <span class="ui-badge ui-badge-accent"><?= e((string) count($rows)) ?> baris data</span>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <button type="button" class="ui-btn ui-btn-secondary ui-btn-sm" onclick="window.print()">
            <i data-lucide="printer" class="h-3.5 w-3.5"></i>
            Cetak
        </button>
        <a href="<?= e($exportUrl) ?>" class="ui-btn ui-btn-primary ui-btn-sm">
            <i data-lucide="file-spreadsheet" class="h-3.5 w-3.5"></i>
            Ekspor CSV
        </a>
    </div>
</div>

<section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
    <?php
    $kartu = ['label' => 'Mahasiswa TA', 'nilai' => (int) $ringkasan['mahasiswa_ta'], 'ikon' => 'graduation-cap', 'warna' => 'navy', 'caption' => (int) $ringkasan['pengajuan_total'] . ' pengajuan judul'];
    include APP_PATH . '/Views/components/stat-card.php';
    $kartu = ['label' => 'Bimbingan disetujui', 'nilai' => (int) $ringkasan['bimbingan_disetujui'], 'ikon' => 'messages-square', 'warna' => 'accent', 'caption' => (int) $ringkasan['bimbingan_total'] . ' sesi tercatat'];
    include APP_PATH . '/Views/components/stat-card.php';
    $kartu = ['label' => 'Sidang selesai', 'nilai' => (int) $ringkasan['sidang_selesai'], 'ikon' => 'presentation', 'warna' => 'violet', 'caption' => (int) $ringkasan['sidang_total'] . ' total sidang'];
    include APP_PATH . '/Views/components/stat-card.php';
    $kartu = ['label' => 'Revisi terbuka', 'nilai' => (int) $ringkasan['revisi_terbuka'], 'ikon' => 'file-pen-line', 'warna' => 'amber', 'caption' => (int) $ringkasan['revisi_disetujui'] . ' revisi disetujui'];
    include APP_PATH . '/Views/components/stat-card.php';
    $kartu = ['label' => 'TA selesai', 'nilai' => (int) $ringkasan['penyelesaian_selesai'], 'ikon' => 'badge-check', 'warna' => 'accent', 'caption' => (int) $ringkasan['arsip_total'] . ' arsip digital'];
    include APP_PATH . '/Views/components/stat-card.php';
    $kartu = ['label' => 'Rata-rata nilai', 'nilai' => number_format((float) $ringkasan['hasil_rata_rata'], 2, ',', '.'), 'ikon' => 'chart-no-axes-combined', 'warna' => 'navy', 'caption' => (int) $ringkasan['hasil_dinilai'] . ' sidang telah dinilai'];
    include APP_PATH . '/Views/components/stat-card.php';
    ?>
</section>

<section class="no-print ui-card p-5">
    <form method="get" action="<?= e(url('/tugas-akhir/laporan')) ?>" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
        <input type="hidden" name="jenis" value="<?= e($jenis) ?>">
        <?php if ($scope['fakultas_id'] <= 0): ?>
            <div class="lg:col-span-1">
                <label for="fakultas" class="ui-label">Fakultas</label>
                <select id="fakultas" name="fakultas" class="ui-input">
                    <option value="0">Semua fakultas</option>
                    <?php foreach ($fakultasList as $row): ?>
                        <option value="<?= e((string) $row['id']) ?>" <?= $filters['fakultas'] === (int) $row['id'] ? 'selected' : '' ?>>
                            <?= e((string) $row['nama']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>
        <div class="lg:col-span-2">
            <label for="prodi" class="ui-label">Program studi</label>
            <select id="prodi" name="prodi" class="ui-input" <?= $scope['prodi_id'] > 0 ? 'disabled' : '' ?>>
                <option value="0">Semua program studi</option>
                <?php foreach ($programStudi as $row): ?>
                    <option value="<?= e((string) $row['id']) ?>" <?= $filters['prodi'] === (int) $row['id'] ? 'selected' : '' ?>>
                        <?= e((string) $row['nama']) ?> &middot; <?= e((string) $row['jenjang']) ?>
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
                    <option value="<?= e((string) $row['id']) ?>" <?= $filters['tahun'] === (int) $row['id'] ? 'selected' : '' ?>>
                        <?= e((string) $row['kode']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="ui-btn ui-btn-primary">
                <i data-lucide="search" class="h-4 w-4"></i>
                Terapkan
            </button>
            <a href="<?= e(url('/tugas-akhir/laporan')) ?>" class="ui-btn ui-btn-secondary">Reset</a>
        </div>
    </form>
</section>

<nav class="no-print ui-card flex gap-1 overflow-x-auto p-1.5" aria-label="Jenis laporan">
    <?php foreach ($jenisOptions as $value => $label): ?>
        <a href="<?= e($tabUrl($value)) ?>"
           class="ui-btn <?= $jenis === $value ? 'ui-btn-primary' : 'ui-btn-ghost' ?> ui-btn-sm flex-none">
            <?= e($label) ?>
        </a>
    <?php endforeach; ?>
</nav>

<section class="ui-card overflow-hidden">
    <div class="border-b border-[var(--sinta-border)] px-6 py-4">
        <h2 class="ui-heading text-sm font-semibold"><?= e($jenisOptions[$jenis] ?? 'Laporan') ?></h2>
        <p class="ui-muted mt-0.5 text-xs">Data mengikuti cakupan kewenangan dan filter yang dipilih.</p>
    </div>
    <?php require APP_PATH . '/Views/tugas-akhir/laporan/tables/' . $jenis . '.php'; ?>
</section>
