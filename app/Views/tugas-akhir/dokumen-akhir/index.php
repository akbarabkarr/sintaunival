<?php

declare(strict_types=1);

use App\Services\TugasAkhirService;

/** @var array<string, mixed> $mahasiswa */
/** @var array<string, mixed>|null $pengajuan */
/** @var array<int, array<string, mixed>> $dokumen */
/** @var array<int, array<string, mixed>> $latest */
/** @var array<int, array<string, mixed>> $checklist */
/** @var array<string, int> $ringkasan */
/** @var array<string, string> $jenisOptions */
/** @var int $maxSize */
/** @var array<int, string> $extensions */

$deskripsi = 'Unggah dokumen akhir, lengkapi persyaratan, dan pantau status verifikasinya.';
$aksiLabel = null;
$aksiHref = null;
$aksiModal = null;
require APP_PATH . '/Views/components/page-header.php';
?>
<?php if ($pengajuan === null): ?>
    <section class="ui-card p-6">
        <?php $icon = 'file-archive'; $title = 'Dokumen akhir belum tersedia'; $description = 'Dokumen akhir dapat diunggah setelah pengajuan judul tugas akhir Anda diterima.'; $actionLabel = 'Lihat pengajuan'; $actionHref = url('/tugas-akhir/pengajuan'); include APP_PATH . '/Views/components/empty-state.php'; ?>
    </section>
<?php else: ?>
    <div class="flex flex-wrap items-center gap-2">
        <span class="ui-badge ui-badge-neutral"><?= e((string) $pengajuan['judul']) ?></span>
        <span class="ui-badge ui-badge-neutral"><?= e((string) ($pengajuan['periode_nama'] ?? '-')) ?> &middot; <?= e((string) ($pengajuan['tahun_kode'] ?? '-')) ?></span>
        <span class="<?= ((string) ($pengajuan['status_penyelesaian'] ?? 'berjalan') === 'selesai') ? 'ui-badge ui-badge-success' : 'ui-badge ui-badge-warning' ?>">
            <?= e((string) (($pengajuan['status_penyelesaian'] ?? 'berjalan') === 'selesai' ? 'Tugas akhir selesai' : 'Dalam penyelesaian')) ?>
        </span>
    </div>

    <section class="ui-card p-5">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="ui-heading text-sm font-semibold">Kelengkapan persyaratan</h2>
                <p class="ui-muted mt-0.5 text-xs">Versi terbaru setiap jenis dokumen harus disetujui sebelum pengarsipan.</p>
            </div>
            <span class="ui-muted text-xs"><?= e((string) $ringkasan['disetujui']) ?> disetujui &middot; <?= e((string) $ringkasan['diajukan']) ?> menunggu &middot; <?= e((string) $ringkasan['ditolak']) ?> ditolak</span>
        </div>
        <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <?php foreach ($checklist as $item): ?>
                <div class="rounded-xl border border-[var(--sinta-border)] p-3">
                    <p class="ui-heading text-xs font-medium"><?= e((string) $item['label']) ?></p>
                    <div class="mt-2 flex items-center justify-between gap-2">
                        <span class="<?= e(status_badge_class((string) $item['status'])) ?>">
                            <?= e($item['status'] === 'belum' ? 'Belum ada' : TugasAkhirService::statusDokumenAkhirLabel((string) $item['status'])) ?>
                        </span>
                        <?php if ($item['versi'] !== null): ?>
                            <span class="ui-muted text-[10px]">Versi <?= e((string) $item['versi']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <div class="grid gap-6 xl:grid-cols-3">
        <section class="ui-card p-5 xl:col-span-2">
            <h2 class="ui-heading text-sm font-semibold">Unggah dokumen akhir</h2>
            <p class="ui-muted mt-1 text-xs">
                Maksimal <?= e(format_bytes($maxSize)) ?> per berkas.
                Format: <?= e(strtoupper(implode(', ', $extensions))) ?>.
            </p>
            <form method="post" action="<?= e(url('/tugas-akhir/dokumen-akhir')) ?>" enctype="multipart/form-data" class="mt-3 grid gap-3 sm:grid-cols-2">
                <?= csrf_field() ?>
                <div>
                    <label for="jenis" class="ui-label">Jenis dokumen</label>
                    <select id="jenis" name="jenis" required class="ui-input">
                        <option value="">Pilih jenis dokumen</option>
                        <?php foreach ($jenisOptions as $value => $label): ?>
                            <option value="<?= e((string) $value) ?>"><?= e((string) $label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="dokumen" class="ui-label">Berkas</label>
                    <input id="dokumen" name="dokumen" type="file" required class="ui-input">
                </div>
                <div class="sm:col-span-2">
                    <button type="submit" class="ui-btn ui-btn-primary">
                        <i data-lucide="upload" class="h-4 w-4"></i>
                        Unggah dokumen
                    </button>
                </div>
            </form>
            <?php if ((string) ($pengajuan['status_penyelesaian'] ?? 'berjalan') === 'selesai'): ?>
                <p class="ui-muted mt-3 text-xs">Tugas akhir telah diarsipkan. Hubungi program studi untuk perubahan dokumen.</p>
            <?php endif; ?>
        </section>

        <section class="ui-card p-5">
            <h2 class="ui-heading text-sm font-semibold">Ringkasan versi terbaru</h2>
            <?php if ($latest === []): ?>
                <p class="ui-muted mt-2 text-xs">Belum ada dokumen yang diunggah.</p>
            <?php else: ?>
                <ul class="mt-3 space-y-2">
                    <?php foreach ($latest as $row): ?>
                        <li class="flex items-center justify-between gap-2 text-xs">
                            <span class="min-w-0 truncate"><?= e(TugasAkhirService::jenisDokumenAkhirLabel((string) $row['jenis'])) ?> &middot; v<?= e((string) $row['versi']) ?></span>
                            <span class="<?= e(status_badge_class((string) $row['status'])) ?> flex-none"><?= e(TugasAkhirService::statusDokumenAkhirLabel((string) $row['status'])) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>

    <section class="ui-card overflow-hidden">
        <div class="border-b border-[var(--sinta-border)] px-6 py-4">
            <h2 class="ui-heading text-sm font-semibold">Riwayat pengumpulan</h2>
            <p class="ui-muted mt-0.5 text-xs">Dokumen yang ditolak tetap tersimpan. Perbaiki dengan mengunggah versi baru.</p>
        </div>
        <?php if ($dokumen === []): ?>
            <div class="p-6">
                <?php $icon = 'inbox'; $title = 'Belum ada dokumen akhir'; $description = 'Unggah dokumen melalui formulir di atas.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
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
                            <th scope="col">Catatan verifikasi</th>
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
                                <td class="px-5 py-3.5 text-xs">
                                    <?= e((string) ($row['catatan_verifikasi'] ?? '-')) ?>
                                    <?php if (!empty($row['verifikator_nama'])): ?>
                                        <p class="ui-muted mt-0.5 text-[10px]">oleh <?= e((string) $row['verifikator_nama']) ?></p>
                                    <?php endif; ?>
                                </td>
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
<?php endif; ?>
