<?php

declare(strict_types=1);

use App\Services\TugasAkhirService;

/** @var array<string, mixed> $pengajuan */
/** @var array<int, array<string, mixed>> $dokumen */
/** @var array<int, array<string, mixed>> $latest */
/** @var array<int, array<string, mixed>> $checklist */
/** @var array<string, int> $revisiSummary */
/** @var array<string, mixed>|null $arsip */
/** @var bool $canArchive */

$deskripsi = 'Periksa kelengkapan dokumen, beri catatan, lalu setujui atau tolak setiap dokumen.';
$aksiLabel = null;
$aksiHref = null;
$aksiModal = null;
require APP_PATH . '/Views/components/page-header.php';
?>
<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0">
        <a href="<?= e(url('/tugas-akhir/verifikasi-dokumen')) ?>" class="inline-flex items-center gap-1.5 text-xs font-medium ui-muted transition hover:text-accent-600">
            <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
            Kembali
        </a>
        <p class="ui-eyebrow mt-3">VERIFIKASI DOKUMEN AKHIR</p>
        <h1 class="ui-heading mt-1 text-2xl font-bold tracking-tight"><?= e((string) $pengajuan['mahasiswa_nama']) ?></h1>
        <p class="ui-muted mt-1 text-sm"><?= e((string) $pengajuan['judul']) ?></p>
        <p class="ui-muted mt-1 text-xs">
            <?= e((string) $pengajuan['nim']) ?> &middot; <?= e((string) $pengajuan['prodi_nama']) ?>
            &middot; <?= e((string) ($pengajuan['periode_nama'] ?? '-')) ?>
        </p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <span class="<?= e(status_badge_class((string) $pengajuan['status_penyelesaian'])) ?>">
            <?= e(ucfirst((string) $pengajuan['status_penyelesaian'])) ?>
        </span>
        <?php if ($arsip !== null): ?>
            <a href="<?= e(url('/tugas-akhir/arsip/' . $arsip['id'])) ?>" class="ui-btn ui-btn-secondary ui-btn-sm">
                <i data-lucide="archive" class="h-3.5 w-3.5"></i>
                Lihat arsip
            </a>
        <?php elseif ($canArchive): ?>
            <a href="<?= e(url('/tugas-akhir/arsip/buat/' . $pengajuan['id'])) ?>" class="ui-btn ui-btn-primary ui-btn-sm">
                <i data-lucide="archive" class="h-3.5 w-3.5"></i>
                Arsipkan
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="grid gap-6 xl:grid-cols-3">
    <section class="ui-card p-5 xl:col-span-2">
        <h2 class="ui-heading text-sm font-semibold">Kelengkapan dokumen wajib</h2>
        <div class="mt-3 grid gap-3 sm:grid-cols-2">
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

    <section class="ui-card p-6">
        <h2 class="ui-heading text-sm font-semibold">Ringkasan revisi</h2>
        <p class="ui-muted mt-1 text-xs"><?= e((string) $revisiSummary['total']) ?> revisi tercatat.</p>
        <ul class="mt-3 space-y-2 text-xs">
            <li class="flex items-center justify-between"><span class="ui-muted">Terbuka</span><span class="ui-heading font-medium"><?= e((string) $revisiSummary['terbuka']) ?></span></li>
            <li class="flex items-center justify-between"><span class="ui-muted">Menunggu verifikasi</span><span class="ui-heading font-medium"><?= e((string) $revisiSummary['diajukan']) ?></span></li>
            <li class="flex items-center justify-between"><span class="ui-muted">Disetujui</span><span class="ui-heading font-medium"><?= e((string) $revisiSummary['disetujui']) ?></span></li>
        </ul>
        <?php if (((int) $revisiSummary['terbuka'] + (int) $revisiSummary['diajukan']) > 0): ?>
            <p class="ui-muted mt-3 text-xs">Pengarsipan menunggu seluruh revisi disetujui.</p>
        <?php endif; ?>
    </section>
</div>

<section class="ui-card overflow-hidden">
    <div class="border-b border-[var(--sinta-border)] px-6 py-4">
        <h2 class="ui-heading text-sm font-semibold">Dokumen akhir</h2>
        <p class="ui-muted mt-0.5 text-xs">Setiap versi dapat ditinjau. Keputusan terbaru menggantikan status keputusan sebelumnya.</p>
    </div>

    <?php if ($dokumen === []): ?>
        <div class="p-6">
            <?php $icon = 'inbox'; $title = 'Belum ada dokumen'; $description = 'Mahasiswa belum mengunggah dokumen akhir.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
        </div>
    <?php else: ?>
        <div class="divide-y divide-[var(--sinta-border)]">
            <?php foreach ($dokumen as $row): ?>
                <div class="p-5">
                    <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                        <div class="min-w-0">
                            <p class="ui-heading text-sm font-semibold">
                                <?= e(TugasAkhirService::jenisDokumenAkhirLabel((string) $row['jenis'])) ?>
                                <span class="ui-muted font-normal">&middot; versi <?= e((string) $row['versi']) ?></span>
                            </p>
                            <p class="ui-text mt-1 truncate text-xs"><?= e((string) $row['nama_asli']) ?></p>
                            <p class="ui-muted mt-0.5 text-[10px]">
                                <?= e(tanggal_indo((string) $row['created_at'], true)) ?>
                                &middot; <?= e(format_bytes((int) ($row['ukuran'] ?? 0))) ?>
                                <?php if (!empty($row['pengunggah_nama'])): ?>&middot; <?= e((string) $row['pengunggah_nama']) ?><?php endif; ?>
                            </p>
                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                <span class="<?= e(status_badge_class((string) $row['status'])) ?>"><?= e(TugasAkhirService::statusDokumenAkhirLabel((string) $row['status'])) ?></span>
                                <a href="<?= e(url('/tugas-akhir/dokumen/akhir/' . $row['id'])) ?>" class="ui-btn ui-btn-secondary ui-btn-sm">
                                    <i data-lucide="download" class="h-3.5 w-3.5"></i>
                                    Unduh
                                </a>
                            </div>
                            <?php if (!empty($row['catatan_verifikasi'])): ?>
                                <p class="ui-muted mt-2 text-xs">Catatan: <?= e((string) $row['catatan_verifikasi']) ?></p>
                            <?php endif; ?>
                        </div>

                        <form method="post" action="<?= e(url('/tugas-akhir/verifikasi-dokumen/dokumen/' . $row['id'])) ?>" class="w-full space-y-2 lg:w-80">
                            <?= csrf_field() ?>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label for="status_<?= e((string) $row['id']) ?>" class="ui-label">Keputusan</label>
                                    <select id="status_<?= e((string) $row['id']) ?>" name="status" required class="ui-input">
                                        <option value="disetujui" <?= (string) $row['status'] === 'disetujui' ? 'selected' : '' ?>>Setujui</option>
                                        <option value="ditolak" <?= (string) $row['status'] === 'ditolak' ? 'selected' : '' ?>>Tolak</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="catatan_<?= e((string) $row['id']) ?>" class="ui-label">Catatan</label>
                                    <input id="catatan_<?= e((string) $row['id']) ?>" name="catatan" type="text" maxlength="2000" class="ui-input" placeholder="Opsional">
                                </div>
                            </div>
                            <button type="submit" class="ui-btn ui-btn-primary ui-btn-sm w-full">
                                <i data-lucide="check" class="h-3.5 w-3.5"></i>
                                Simpan keputusan
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
