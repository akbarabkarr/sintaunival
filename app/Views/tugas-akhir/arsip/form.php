<?php

declare(strict_types=1);

use App\Services\TugasAkhirService;

/** @var array<string, mixed> $pengajuan */
/** @var array<int, array<string, mixed>> $checklist */
/** @var array{lengkap:bool, alasan:string} $siap */
/** @var array<string, int> $revisiSummary */
/** @var array<int, array<string, mixed>> $dokumen */
/** @var string $nomorArsip */
/** @var array<string, string> $kategoriOptions */
/** @var string $defaultKategori */

$deskripsi = 'Buat metadata arsip digital setelah seluruh revisi dan dokumen wajib disetujui.';
$aksiLabel = null;
$aksiHref = null;
$aksiModal = null;
require APP_PATH . '/Views/components/page-header.php';
?>
<div class="min-w-0">
    <a href="<?= e(url('/tugas-akhir/arsip')) ?>" class="inline-flex items-center gap-1.5 text-xs font-medium ui-muted transition hover:text-accent-600">
        <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
        Kembali ke arsip
    </a>
    <p class="ui-eyebrow mt-3">PENGARSIPAN TUGAS AKHIR</p>
    <h1 class="ui-heading mt-1 text-2xl font-bold tracking-tight"><?= e((string) $pengajuan['mahasiswa_nama']) ?></h1>
    <p class="ui-muted mt-1 text-sm"><?= e((string) $pengajuan['judul']) ?></p>
    <p class="ui-muted mt-1 text-xs">
        <?= e((string) $pengajuan['nim']) ?> &middot; <?= e((string) $pengajuan['prodi_nama']) ?>
        &middot; <?= e((string) ($pengajuan['periode_nama'] ?? '-')) ?> &middot; <?= e((string) ($pengajuan['tahun_kode'] ?? '-')) ?>
    </p>
</div>

<?php if (!$siap['lengkap']): ?>
    <div class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-xs text-amber-800 dark:border-amber-700 dark:bg-amber-950/40 dark:text-amber-200">
        <p class="font-semibold">Belum siap diarsipkan</p>
        <p class="mt-1"><?= e($siap['alasan']) ?></p>
    </div>
<?php endif; ?>

<div class="grid gap-6 xl:grid-cols-3">
    <section class="ui-card p-6 xl:col-span-2">
        <h2 class="ui-heading text-sm font-semibold">Metadata arsip</h2>
        <form method="post" action="<?= e(url('/tugas-akhir/arsip')) ?>" class="mt-4 grid gap-3 sm:grid-cols-2">
            <?= csrf_field() ?>
            <input type="hidden" name="pengajuan_judul_id" value="<?= e((string) $pengajuan['id']) ?>">
            <div>
                <label for="nomor_arsip" class="ui-label">Nomor arsip</label>
                <input id="nomor_arsip" name="nomor_arsip" type="text" maxlength="50" value="<?= e($nomorArsip) ?>" class="ui-input">
            </div>
            <div>
                <label for="kategori" class="ui-label">Kategori arsip</label>
                <select id="kategori" name="kategori" required class="ui-input">
                    <?php foreach ($kategoriOptions as $value => $label): ?>
                        <option value="<?= e((string) $value) ?>" <?= $defaultKategori === (string) $value ? 'selected' : '' ?>>
                            <?= e((string) $label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="tanggal_arsip" class="ui-label">Tanggal arsip</label>
                <input id="tanggal_arsip" name="tanggal_arsip" type="date" value="<?= e(date('Y-m-d')) ?>" required class="ui-input">
            </div>
            <div>
                <label for="lokasi_penyimpanan" class="ui-label">Lokasi penyimpanan</label>
                <input id="lokasi_penyimpanan" name="lokasi_penyimpanan" type="text" maxlength="150" placeholder="Rak / lemari / repositori" class="ui-input">
            </div>
            <div class="sm:col-span-2">
                <label for="dokumen_akhir_id" class="ui-label">Dokumen utama arsip</label>
                <select id="dokumen_akhir_id" name="dokumen_akhir_id" class="ui-input">
                    <option value="">Tidak memilih dokumen tertentu</option>
                    <?php foreach ($dokumen as $row): ?>
                        <option value="<?= e((string) $row['id']) ?>" <?= (string) $row['jenis'] === 'naskah_ta' && (string) $row['status'] === 'disetujui' ? 'selected' : '' ?>>
                            <?= e(TugasAkhirService::jenisDokumenAkhirLabel((string) $row['jenis'])) ?>
                            &middot; v<?= e((string) $row['versi']) ?>
                            &middot; <?= e(TugasAkhirService::statusDokumenAkhirLabel((string) $row['status'])) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="sm:col-span-2">
                <label for="keterangan" class="ui-label">Keterangan</label>
                <textarea id="keterangan" name="keterangan" rows="3" maxlength="2000" class="ui-input"></textarea>
            </div>
            <div class="sm:col-span-2">
                <button type="submit" class="ui-btn ui-btn-primary" <?= !$siap['lengkap'] ? 'disabled' : '' ?>>
                    <i data-lucide="archive" class="h-4 w-4"></i>
                    Simpan arsip &amp; tandai selesai
                </button>
            </div>
        </form>
    </section>

    <section class="ui-card p-6">
        <h2 class="ui-heading text-sm font-semibold">Pemeriksaan kelengkapan</h2>
        <ul class="mt-3 space-y-2">
            <?php foreach ($checklist as $item): ?>
                <li class="flex items-center justify-between gap-2 text-xs">
                    <span class="min-w-0 truncate"><?= e((string) $item['label']) ?></span>
                    <span class="<?= e(status_badge_class((string) $item['status'])) ?> flex-none">
                        <?= e($item['status'] === 'belum' ? 'Belum ada' : TugasAkhirService::statusDokumenAkhirLabel((string) $item['status'])) ?>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
        <h3 class="ui-heading mt-5 text-sm font-semibold">Revisi</h3>
        <ul class="mt-2 space-y-1.5 text-xs">
            <li class="flex items-center justify-between"><span class="ui-muted">Terbuka</span><span class="ui-heading font-medium"><?= e((string) $revisiSummary['terbuka']) ?></span></li>
            <li class="flex items-center justify-between"><span class="ui-muted">Menunggu verifikasi</span><span class="ui-heading font-medium"><?= e((string) $revisiSummary['diajukan']) ?></span></li>
            <li class="flex items-center justify-between"><span class="ui-muted">Disetujui</span><span class="ui-heading font-medium"><?= e((string) $revisiSummary['disetujui']) ?></span></li>
        </ul>
        <p class="ui-muted mt-4 text-[11px]">
            Saat arsip disimpan, status penyelesaian TA diubah menjadi selesai. Riwayat dokumen tetap tersimpan.
        </p>
    </section>
</div>
