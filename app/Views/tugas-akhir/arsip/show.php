<?php

declare(strict_types=1);

use App\Services\TugasAkhirService;

/** @var array<string, mixed> $arsip */
/** @var array<int, array<string, mixed>> $pembimbing */
/** @var array<int, array<string, mixed>> $riwayatPembimbing */
/** @var array<int, array<string, mixed>> $penguji */
/** @var array<int, array<string, mixed>> $dokumen */
/** @var array<string, int> $revisiSummary */
/** @var bool $canManage */

$deskripsi = 'Metadata arsip, identitas mahasiswa, pembimbing, penguji, dan riwayat pengumpulan dokumen.';
$aksiLabel = null;
$aksiHref = null;
$aksiModal = null;
require APP_PATH . '/Views/components/page-header.php';
?>
<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0">
        <a href="<?= e(url('/tugas-akhir/arsip')) ?>" class="inline-flex items-center gap-1.5 text-xs font-medium ui-muted transition hover:text-accent-600">
            <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
            Kembali ke arsip
        </a>
        <p class="ui-eyebrow mt-3">ARSIP DIGITAL TUGAS AKHIR</p>
        <h1 class="ui-heading mt-1 text-2xl font-bold tracking-tight"><?= e((string) $arsip['judul']) ?></h1>
        <p class="ui-muted mt-1 text-sm"><?= e((string) $arsip['mahasiswa_nama']) ?> &middot; <?= e((string) $arsip['nim']) ?></p>
        <p class="ui-muted mt-1 text-xs">
            <?= e((string) $arsip['nomor_arsip']) ?> &middot; <?= e(TugasAkhirService::kategoriArsipLabel((string) ($arsip['kategori'] ?? ''))) ?>
        </p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <span class="ui-badge ui-badge-success">Selesai</span>
        <?php if ($canManage): ?>
            <a href="<?= e(url('/tugas-akhir/verifikasi-dokumen/' . $arsip['pengajuan_id'])) ?>" class="ui-btn ui-btn-secondary ui-btn-sm">
                <i data-lucide="file-check" class="h-3.5 w-3.5"></i>
                Dokumen
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="grid gap-6 xl:grid-cols-3">
    <section class="ui-card p-6 xl:col-span-2">
        <p class="ui-eyebrow">Identitas mahasiswa</p>
        <dl class="mt-4 grid gap-3 text-xs sm:grid-cols-2">
            <div><dt class="ui-muted">Nama</dt><dd class="ui-heading mt-0.5 font-medium"><?= e((string) $arsip['mahasiswa_nama']) ?></dd></div>
            <div><dt class="ui-muted">NIM</dt><dd class="ui-heading mt-0.5 font-medium"><?= e((string) $arsip['nim']) ?></dd></div>
            <div><dt class="ui-muted">Angkatan</dt><dd class="ui-heading mt-0.5 font-medium"><?= e((string) ($arsip['angkatan'] ?? '-')) ?></dd></div>
            <div><dt class="ui-muted">Email</dt><dd class="ui-heading mt-0.5 font-medium"><?= e((string) ($arsip['mahasiswa_email'] ?? '-')) ?></dd></div>
            <div><dt class="ui-muted">Program studi</dt><dd class="ui-heading mt-0.5 font-medium"><?= e((string) $arsip['prodi_nama']) ?> (<?= e((string) ($arsip['jenjang'] ?? '-')) ?>)</dd></div>
            <div><dt class="ui-muted">Fakultas</dt><dd class="ui-heading mt-0.5 font-medium"><?= e((string) $arsip['fakultas_nama']) ?></dd></div>
            <div><dt class="ui-muted">Tahun akademik</dt><dd class="ui-heading mt-0.5 font-medium"><?= e((string) $arsip['tahun_kode']) ?></dd></div>
            <div><dt class="ui-muted">Periode</dt><dd class="ui-heading mt-0.5 font-medium"><?= e((string) ($arsip['periode_nama'] ?? '-')) ?></dd></div>
        </dl>
    </section>

    <section class="ui-card p-6">
        <p class="ui-eyebrow">Metadata arsip</p>
        <dl class="mt-4 space-y-3 text-xs">
            <div><dt class="ui-muted">Nomor arsip</dt><dd class="ui-heading mt-0.5 font-medium"><?= e((string) $arsip['nomor_arsip']) ?></dd></div>
            <div><dt class="ui-muted">Kategori</dt><dd class="ui-heading mt-0.5 font-medium"><?= e(TugasAkhirService::kategoriArsipLabel((string) ($arsip['kategori'] ?? ''))) ?></dd></div>
            <div><dt class="ui-muted">Tanggal arsip</dt><dd class="ui-heading mt-0.5 font-medium"><?= e(tanggal_indo((string) $arsip['tanggal_arsip'])) ?></dd></div>
            <div><dt class="ui-muted">Lokasi penyimpanan</dt><dd class="ui-heading mt-0.5 font-medium"><?= e((string) ($arsip['lokasi_penyimpanan'] ?? '-')) ?></dd></div>
            <div><dt class="ui-muted">Diarsipkan oleh</dt><dd class="ui-heading mt-0.5 font-medium"><?= e((string) ($arsip['pengarsip_nama'] ?? '-')) ?></dd></div>
            <div><dt class="ui-muted">Selesai pada</dt><dd class="ui-heading mt-0.5 font-medium"><?= e($arsip['selesai_at'] !== null ? tanggal_indo((string) $arsip['selesai_at'], true) : '-') ?></dd></div>
        </dl>
    </section>
</div>

<div class="grid gap-6 xl:grid-cols-2">
    <section class="ui-card p-6">
        <h2 class="ui-heading text-sm font-semibold">Pembimbing</h2>
        <?php if ($pembimbing === []): ?>
            <p class="ui-muted mt-2 text-xs">Tidak ada pembimbing aktif.</p>
        <?php else: ?>
            <ul class="mt-3 space-y-2">
                <?php foreach ($pembimbing as $row): ?>
                    <li class="flex items-center justify-between gap-2 text-xs">
                        <span><?= e((string) $row['dosen_nama']) ?></span>
                        <span class="ui-muted">Pembimbing <?= e((string) $row['urutan']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if (count($riwayatPembimbing) > count($pembimbing)): ?>
            <h3 class="ui-heading mt-5 text-xs font-semibold">Riwayat penugasan</h3>
            <ul class="mt-2 space-y-1.5 text-[11px]">
                <?php foreach ($riwayatPembimbing as $row): ?>
                    <li class="flex items-center justify-between gap-2">
                        <span class="ui-muted"><?= e((string) $row['dosen_nama']) ?> (P<?= e((string) $row['urutan']) ?>)</span>
                        <span class="ui-muted"><?= e(status_label((string) $row['status'])) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="ui-card p-6">
        <h2 class="ui-heading text-sm font-semibold">Penguji</h2>
        <?php if ($penguji === []): ?>
            <p class="ui-muted mt-2 text-xs">Tidak ada penguji tercatat.</p>
        <?php else: ?>
            <ul class="mt-3 space-y-2">
                <?php foreach ($penguji as $row): ?>
                    <li class="flex items-center justify-between gap-2 text-xs">
                        <span><?= e((string) $row['dosen_nama']) ?></span>
                        <span class="ui-muted">Penguji <?= e((string) $row['urutan']) ?> &middot; <?= e(status_label((string) $row['status'])) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <h3 class="ui-heading mt-5 text-xs font-semibold">Ringkasan revisi</h3>
        <p class="ui-muted mt-2 text-[11px]">
            <?= e((string) $revisiSummary['disetujui']) ?> disetujui dari <?= e((string) $revisiSummary['total']) ?> revisi.
        </p>
    </section>
</div>

<?php if (!empty($arsip['keterangan'])): ?>
    <section class="ui-card p-5">
        <h2 class="ui-heading text-sm font-semibold">Keterangan arsip</h2>
        <p class="ui-text mt-2 whitespace-pre-line text-xs"><?= e((string) $arsip['keterangan']) ?></p>
    </section>
<?php endif; ?>

<section class="ui-card overflow-hidden">
    <div class="border-b border-[var(--sinta-border)] px-6 py-4">
        <h2 class="ui-heading text-sm font-semibold">Riwayat pengumpulan dokumen</h2>
        <p class="ui-muted mt-0.5 text-xs">Seluruh versi dokumen akhir tersimpan sebagai bagian dari arsip administrasi.</p>
    </div>
    <?php if ($dokumen === []): ?>
        <div class="p-6">
            <?php $icon = 'inbox'; $title = 'Tidak ada dokumen'; $description = 'Arsip ini belum memiliki dokumen akhir.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th scope="col">Jenis</th>
                        <th scope="col">Versi</th>
                        <th scope="col">Berkas</th>
                        <th scope="col">Diunggah</th>
                        <th scope="col">Status</th>
                        <th scope="col">Catatan</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dokumen as $row): ?>
                        <tr>
                            <td class="px-5 py-3.5 text-xs"><?= e(TugasAkhirService::jenisDokumenAkhirLabel((string) $row['jenis'])) ?></td>
                            <td class="px-5 py-3.5 text-xs">v<?= e((string) $row['versi']) ?></td>
                            <td class="px-5 py-3.5">
                                <p class="max-w-xs truncate text-xs"><?= e((string) $row['nama_asli']) ?></p>
                                <p class="ui-muted mt-0.5 text-[10px]"><?= e(format_bytes((int) ($row['ukuran'] ?? 0))) ?></p>
                            </td>
                            <td class="px-5 py-3.5 text-xs"><?= e(tanggal_indo((string) $row['created_at'], true)) ?></td>
                            <td class="px-5 py-3.5">
                                <span class="<?= e(status_badge_class((string) $row['status'])) ?>"><?= e(TugasAkhirService::statusDokumenAkhirLabel((string) $row['status'])) ?></span>
                            </td>
                            <td class="px-5 py-3.5 text-xs"><?= e((string) ($row['catatan_verifikasi'] ?? '-')) ?></td>
                            <td class="px-5 py-3.5 text-right">
                                <a href="<?= e(url('/tugas-akhir/dokumen/akhir/' . $row['id'])) ?>" class="ui-btn ui-btn-secondary ui-btn-sm">
                                    <i data-lucide="download" class="h-3.5 w-3.5"></i>
                                    Unduh
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
