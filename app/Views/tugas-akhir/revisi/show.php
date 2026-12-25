<?php

declare(strict_types=1);

use App\Services\TugasAkhirService;

/** @var array<string, mixed> $revisi */
/** @var array<int, array<string, mixed>> $dokumen */
/** @var array<int, array<string, mixed>> $catatan */
/** @var array<int, array<string, mixed>> $verifikasi */
/** @var array<int, int> $approvers */
/** @var bool $canVerify */
/** @var bool $canUpload */
/** @var bool $isMahasiswaOwner */
/** @var array<string, mixed>|null $myVerification */

$approvedCount = 0;
foreach ($verifikasi as $row) {
    if ((string) $row['status'] === 'disetujui') {
        $approvedCount++;
    }
}
$totalApprover = count($approvers);
$persen = $totalApprover > 0 ? (int) round(($approvedCount / $totalApprover) * 100) : 0;

$deskripsi = 'Catatan revisi, dokumen perbaikan, persetujuan pembimbing/penguji, dan riwayat perubahan.';
$aksiLabel = null;
$aksiHref = null;
$aksiModal = null;
require APP_PATH . '/Views/components/page-header.php';
?>
<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0">
        <a href="<?= e(url('/tugas-akhir/revisi')) ?>" class="inline-flex items-center gap-1.5 text-xs font-medium ui-muted transition hover:text-accent-600">
            <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
            Kembali ke daftar revisi
        </a>
        <p class="ui-eyebrow mt-3">REVISI TUGAS AKHIR</p>
        <h1 class="ui-heading mt-1 text-2xl font-bold tracking-tight"><?= e((string) $revisi['judul']) ?></h1>
        <p class="ui-muted mt-1 text-sm"><?= e((string) $revisi['judul_ta']) ?></p>
        <p class="ui-muted mt-1 text-xs">
            <?= e((string) $revisi['mahasiswa_nama']) ?> &middot; <?= e((string) $revisi['nim']) ?>
            &middot; <?= e((string) $revisi['prodi_nama']) ?>
        </p>
    </div>
    <span class="<?= e(status_badge_class((string) $revisi['status'])) ?>">
        <?= e(TugasAkhirService::revisiStatusLabel((string) $revisi['status'])) ?>
    </span>
</div>

<div class="grid gap-6 xl:grid-cols-3">
    <section class="ui-card p-6 xl:col-span-2">
        <p class="ui-eyebrow">Catatan revisi</p>
        <p class="ui-text mt-3 whitespace-pre-line text-sm"><?= e((string) $revisi['catatan']) ?></p>
        <dl class="mt-5 grid gap-3 text-xs sm:grid-cols-2">
            <div><dt class="ui-muted">Batas waktu</dt><dd class="ui-heading mt-0.5 font-medium"><?= e($revisi['batas_waktu'] !== null ? tanggal_indo((string) $revisi['batas_waktu']) : '-') ?></dd></div>
            <div><dt class="ui-muted">Dibuat oleh</dt><dd class="ui-heading mt-0.5 font-medium"><?= e((string) ($revisi['pembuat_nama'] ?? '-')) ?></dd></div>
            <div><dt class="ui-muted">Sidang</dt><dd class="ui-heading mt-0.5 font-medium"><?= e((string) ($revisi['sidang_jenis'] ?? '-')) ?> &middot; <?= e(tanggal_indo((string) ($revisi['sidang_tanggal'] ?? ''))) ?></dd></div>
            <div><dt class="ui-muted">Disetujui pada</dt><dd class="ui-heading mt-0.5 font-medium"><?= e($revisi['diverifikasi_at'] !== null ? tanggal_indo((string) $revisi['diverifikasi_at'], true) : '-') ?></dd></div>
        </dl>
    </section>

    <section class="ui-card p-6">
        <h2 class="ui-heading text-sm font-semibold">Status persetujuan</h2>
        <p class="ui-muted mt-1 text-xs"><?= e((string) $approvedCount) ?> dari <?= e((string) $totalApprover) ?> pembimbing/penguji menyetujui.</p>
        <div class="mt-3 h-2 overflow-hidden rounded-full bg-[var(--sinta-muted)]">
            <div class="h-full rounded-full bg-accent-500" style="width: <?= e((string) $persen) ?>%"></div>
        </div>
        <?php if ($verifikasi === []): ?>
            <p class="ui-muted mt-3 text-xs">Belum ada keputusan verifikasi.</p>
        <?php else: ?>
            <ul class="mt-3 space-y-2">
                <?php foreach ($verifikasi as $row): ?>
                    <li class="flex items-start justify-between gap-2 text-xs">
                        <div class="min-w-0">
                            <p class="ui-heading truncate font-medium"><?= e((string) $row['dosen_nama']) ?></p>
                            <?php if (!empty($row['catatan'])): ?>
                                <p class="ui-muted mt-0.5 whitespace-pre-line"><?= e((string) $row['catatan']) ?></p>
                            <?php endif; ?>
                        </div>
                        <span class="<?= e(status_badge_class((string) $row['status'])) ?> flex-none"><?= e(TugasAkhirService::verifikasiRevisiLabel((string) $row['status'])) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<section class="ui-card p-5">
    <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="ui-heading text-sm font-semibold">Dokumen revisi</h2>
            <p class="ui-muted mt-0.5 text-xs">Seluruh versi disimpan. Versi baru tidak menghapus riwayat sebelumnya.</p>
        </div>
    </div>

    <?php if ($dokumen === []): ?>
        <p class="ui-muted mt-3 text-xs">Belum ada dokumen revisi yang diunggah.</p>
    <?php else: ?>
        <ul class="mt-3 divide-y divide-[var(--sinta-border)]">
            <?php foreach (array_reverse($dokumen) as $row): ?>
                <li class="flex flex-col gap-2 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <p class="ui-text truncate text-xs font-medium">Versi <?= e((string) $row['versi']) ?> &middot; <?= e((string) $row['nama_asli']) ?></p>
                        <p class="ui-muted mt-0.5 text-[10px]">
                            <?= e(tanggal_indo((string) $row['created_at'], true)) ?>
                            &middot; <?= e(format_bytes((int) ($row['ukuran'] ?? 0))) ?>
                            <?php if (!empty($row['catatan_verifikasi'])): ?>
                                &middot; <?= e((string) $row['catatan_verifikasi']) ?>
                            <?php endif; ?>
                        </p>
                    </div>
                    <div class="flex flex-none items-center gap-2">
                        <span class="<?= e(status_badge_class((string) $row['status'])) ?>"><?= e(status_label((string) $row['status'])) ?></span>
                        <a href="<?= e(url('/tugas-akhir/dokumen/revisi/' . $row['id'])) ?>" class="ui-btn ui-btn-secondary ui-btn-sm">
                            <i data-lucide="download" class="h-3.5 w-3.5"></i>
                            Unduh
                        </a>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<div class="grid gap-6 xl:grid-cols-2">
    <?php if ($canUpload): ?>
        <section class="ui-card p-5">
            <h2 class="ui-heading text-sm font-semibold">Unggah dokumen revisi</h2>
            <p class="ui-muted mt-1 text-xs">Format PDF, DOC, atau DOCX. Berkas divalidasi dan disimpan di direktori non-publik.</p>
            <form method="post" action="<?= e(url('/tugas-akhir/revisi/' . $revisi['id'] . '/dokumen')) ?>" enctype="multipart/form-data" class="mt-3 space-y-3">
                <?= csrf_field() ?>
                <div>
                    <label for="dokumen" class="ui-label">Dokumen revisi</label>
                    <input id="dokumen" name="dokumen" type="file" required class="ui-input">
                </div>
                <button type="submit" class="ui-btn ui-btn-primary">
                    <i data-lucide="upload" class="h-4 w-4"></i>
                    Unggah dokumen
                </button>
            </form>
        </section>
    <?php endif; ?>

    <?php if ($canVerify): ?>
        <section class="ui-card p-5">
            <h2 class="ui-heading text-sm font-semibold">Verifikasi revisi</h2>
            <p class="ui-muted mt-1 text-xs">Keputusan Anda dihitung bersama pembimbing dan penguji lain.</p>
            <?php if ($myVerification !== null): ?>
                <p class="ui-muted mt-2 text-xs">Keputusan terakhir Anda: <span class="ui-heading font-medium"><?= e(TugasAkhirService::verifikasiRevisiLabel((string) $myVerification['status'])) ?></span></p>
            <?php endif; ?>
            <form method="post" action="<?= e(url('/tugas-akhir/revisi/' . $revisi['id'] . '/verifikasi')) ?>" class="mt-3 space-y-3">
                <?= csrf_field() ?>
                <div>
                    <label for="status" class="ui-label">Keputusan</label>
                    <select id="status" name="status" required class="ui-input">
                        <option value="disetujui">Setujui revisi</option>
                        <option value="revisi">Perlu diperbaiki</option>
                    </select>
                </div>
                <div>
                    <label for="catatan_verifikasi" class="ui-label">Catatan <span class="ui-muted">(wajib bila perlu diperbaiki)</span></label>
                    <textarea id="catatan_verifikasi" name="catatan" rows="3" maxlength="2000" class="ui-input"></textarea>
                </div>
                <button type="submit" class="ui-btn ui-btn-primary">
                    <i data-lucide="check" class="h-4 w-4"></i>
                    Simpan keputusan
                </button>
            </form>
        </section>
    <?php endif; ?>
</div>

<div class="grid gap-6 xl:grid-cols-2">
    <?php if ($canVerify): ?>
        <section class="ui-card p-5">
            <h2 class="ui-heading text-sm font-semibold">Tambah catatan</h2>
            <form method="post" action="<?= e(url('/tugas-akhir/revisi/' . $revisi['id'] . '/catatan')) ?>" class="mt-3 space-y-3">
                <?= csrf_field() ?>
                <div>
                    <label for="isi_catatan" class="ui-label">Catatan untuk mahasiswa</label>
                    <textarea id="isi_catatan" name="isi" rows="3" maxlength="2000" required class="ui-input"></textarea>
                </div>
                <button type="submit" class="ui-btn ui-btn-secondary">Kirim catatan</button>
            </form>
        </section>
    <?php endif; ?>

    <?php if ($isMahasiswaOwner): ?>
        <section class="ui-card p-5">
            <h2 class="ui-heading text-sm font-semibold">Tanggapan mahasiswa</h2>
            <form method="post" action="<?= e(url('/tugas-akhir/revisi/' . $revisi['id'] . '/tanggapan')) ?>" class="mt-3 space-y-3">
                <?= csrf_field() ?>
                <div>
                    <label for="isi_tanggapan" class="ui-label">Tanggapan / keterangan perbaikan</label>
                    <textarea id="isi_tanggapan" name="isi" rows="3" maxlength="2000" required class="ui-input"></textarea>
                </div>
                <button type="submit" class="ui-btn ui-btn-secondary">Kirim tanggapan</button>
            </form>
        </section>
    <?php endif; ?>
</div>

<section class="ui-card p-5">
    <h2 class="ui-heading text-sm font-semibold">Riwayat perubahan</h2>
    <?php if ($catatan === []): ?>
        <p class="ui-muted mt-2 text-xs">Belum ada catatan atau tanggapan.</p>
    <?php else: ?>
        <ol class="mt-3 space-y-3">
            <?php foreach ($catatan as $row): ?>
                <li class="rounded-xl border border-[var(--sinta-border)] p-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="ui-heading text-xs font-semibold"><?= e((string) ($row['user_nama'] ?? 'Sistem')) ?></p>
                        <p class="ui-muted text-[10px]"><?= e(tanggal_indo((string) $row['created_at'], true)) ?> &middot; <?= e(status_label((string) $row['tipe'])) ?></p>
                    </div>
                    <p class="ui-text mt-1.5 whitespace-pre-line text-xs"><?= e((string) $row['isi']) ?></p>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>
</section>
