<?php

declare(strict_types=1);

/** @var array<string, mixed> $sesi */
/** @var array<int, array<string, mixed>> $dokumen */
/** @var int $approved */
/** @var int $minBimbingan */

$status = (string) $sesi['status'];
$bisaTanggapi = $status === 'diajukan';
?>
<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0">
        <a href="<?= e(url('/tugas-akhir/pembimbingan/' . $sesi['pembimbing_id'])) ?>" class="inline-flex items-center gap-1.5 text-xs font-medium ui-muted transition hover:text-accent-600">
            <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
            Kembali ke mahasiswa
        </a>
        <p class="ui-eyebrow mt-3">SINTA WEB</p>
        <h1 class="ui-heading mt-1 text-2xl font-bold tracking-tight"><?= e((string) $sesi['topik']) ?></h1>
        <p class="ui-muted mt-1 text-sm">
            <?= e((string) $sesi['mahasiswa_nama']) ?> &middot; <?= e((string) $sesi['nim']) ?>
            &middot; <?= e(tanggal_indo((string) $sesi['tanggal'])) ?>
        </p>
    </div>
    <span class="<?= e(status_badge_class($status)) ?>"><?= e(\App\Services\TugasAkhirService::statusBimbinganLabel($status)) ?></span>
</div>

<div class="grid gap-6 xl:grid-cols-3">
    <section class="ui-card p-6 xl:col-span-2">
        <p class="ui-eyebrow">Catatan konsultasi mahasiswa</p>
        <p class="ui-text mt-2 whitespace-pre-line text-sm leading-relaxed">
            <?= e(!empty($sesi['catatan']) ? (string) $sesi['catatan'] : 'Tidak ada catatan konsultasi.') ?>
        </p>

        <?php if (!empty($sesi['tanggapan'])): ?>
            <div class="mt-5 rounded-xl border border-[var(--sinta-border)] bg-[var(--sinta-surface-muted)] px-4 py-3">
                <p class="ui-heading text-xs font-semibold">Tanggapan sebelumnya</p>
                <p class="ui-text mt-1 whitespace-pre-line text-xs leading-relaxed"><?= e((string) $sesi['tanggapan']) ?></p>
                <?php if (!empty($sesi['ditanggapi_at'])): ?>
                    <p class="ui-muted mt-1 text-[10px]"><?= e(tanggal_indo((string) $sesi['ditanggapi_at'])) ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="ui-card p-6">
        <h2 class="ui-heading text-sm font-semibold">Progres mahasiswa</h2>
        <div class="mt-4">
            <?php $label = 'Sesi disetujui'; $value = $approved; $max = max(1, $minBimbingan); $caption = 'Target minimal ' . $minBimbingan . ' sesi.'; include APP_PATH . '/Views/components/progress-bar.php'; ?>
        </div>
    </section>
</div>

<section class="ui-card overflow-hidden">
    <div class="border-b border-[var(--sinta-border)] px-6 py-4">
        <h2 class="ui-heading text-sm font-semibold">Dokumen pendukung</h2>
    </div>
    <div class="p-6">
        <?php if ($dokumen === []): ?>
            <p class="ui-muted text-xs">Mahasiswa tidak melampirkan dokumen pada sesi ini.</p>
        <?php else: ?>
            <ul class="space-y-2">
                <?php foreach ($dokumen as $row): ?>
                    <li class="flex items-center justify-between gap-3 rounded-xl border border-[var(--sinta-border)] px-3 py-2.5">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <i data-lucide="file-text" class="h-4 w-4 flex-none text-slate-400"></i>
                            <div class="min-w-0">
                                <p class="ui-heading truncate text-xs font-medium"><?= e((string) $row['nama_asli']) ?></p>
                                <p class="ui-muted text-[10px]"><?= e(format_bytes((int) ($row['ukuran'] ?? 0))) ?></p>
                            </div>
                        </div>
                        <a href="<?= e(url('/tugas-akhir/dokumen/bimbingan/' . $row['id'])) ?>" class="ui-btn ui-btn-ghost ui-btn-icon !h-8 !w-8" aria-label="Unduh dokumen">
                            <i data-lucide="download" class="h-3.5 w-3.5"></i>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>

<?php if ($bisaTanggapi): ?>
    <section class="ui-card p-6">
        <h2 class="ui-heading text-sm font-semibold">Tanggapan pembimbing</h2>
        <p class="ui-muted mt-0.5 text-xs">Setujui bimbingan atau minta revisi dengan catatan yang jelas.</p>
        <form method="post" action="<?= e(url('/tugas-akhir/tinjauan-bimbingan/' . $sesi['id'])) ?>" enctype="multipart/form-data" class="mt-4 space-y-3">
            <?= csrf_field() ?>
            <div>
                <label for="status_tanggapan" class="ui-label">Keputusan</label>
                <select id="status_tanggapan" name="status" required class="ui-input">
                    <option value="disetujui">Disetujui / Selesai</option>
                    <option value="revisi">Perlu Revisi</option>
                </select>
            </div>
            <div>
                <label for="tanggapan" class="ui-label">Catatan</label>
                <textarea id="tanggapan" name="tanggapan" rows="4" required maxlength="3000" class="ui-input"
                          placeholder="Catatan hasil bimbingan atau revisi yang diperlukan mahasiswa."></textarea>
                <?php if (has_error('tanggapan')): ?><p class="ui-error"><?= e(form_error('tanggapan')) ?></p><?php endif; ?>
            </div>
            <div>
                <label for="dokumen" class="ui-label">Dokumen Pendukung <span class="ui-muted">(opsional)</span></label>
                <input id="dokumen" name="dokumen" type="file" accept=".pdf,.doc,.docx"
                       class="ui-input file:mr-3 file:rounded-lg file:border-0 file:bg-accent-500/10 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-accent-700"
                       <?= has_error('dokumen') ? 'aria-invalid="true"' : '' ?>>
                <?php if (has_error('dokumen')): ?><p class="ui-error"><?= e(form_error('dokumen')) ?></p><?php endif; ?>
            </div>
            <button type="submit" class="ui-btn ui-btn-primary">
                <i data-lucide="check" class="h-4 w-4"></i>
                Simpan tanggapan
            </button>
        </form>
    </section>
<?php else: ?>
    <section class="ui-card p-6">
        <p class="ui-muted text-xs">Sesi ini sudah mendapatkan respons dan terkunci. Keputusan tidak dapat diubah; sesi sebelumnya tetap tersimpan sebagai riwayat.</p>
    </section>
<?php endif; ?>
