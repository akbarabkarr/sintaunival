<?php

declare(strict_types=1);

/** @var int $minBimbingan */
/** @var int $maxPembimbing */
/** @var array<string, string> $statusPengajuan */
/** @var array<string, string> $statusBimbingan */

$deskripsi = 'Atur kebijakan minimal bimbingan dan jumlah pembimbing tanpa mengubah kode.';
$aksiLabel = null;
$aksiHref = null;
$aksiModal = null;
require APP_PATH . '/Views/components/page-header.php';
?>
<form method="post" action="<?= e(url('/admin/pengaturan-tugas-akhir')) ?>" class="space-y-6">
    <?= csrf_field() ?>

    <section class="ui-card overflow-hidden">
        <div class="border-b border-[var(--sinta-border)] px-6 py-4">
            <h2 class="ui-heading text-sm font-semibold">Kebijakan bimbingan</h2>
            <p class="ui-muted mt-0.5 text-xs">Nilai ini dipakai dashboard, monitoring, dan validasi proses.</p>
        </div>
        <div class="grid gap-4 px-6 py-5 sm:grid-cols-2">
            <div>
                <label for="min_bimbingan" class="ui-label">Minimal bimbingan disetujui</label>
                <input id="min_bimbingan" name="min_bimbingan" type="number" min="1" max="50" required
                       value="<?= e(old('min_bimbingan', (string) $minBimbingan)) ?>" class="ui-input"
                       <?= has_error('min_bimbingan') ? 'aria-invalid="true"' : '' ?>>
                <p class="ui-muted mt-1 text-[11px]">Target minimal sesi bimbingan yang harus disetujui pembimbing.</p>
                <?php if (has_error('min_bimbingan')): ?><p class="ui-error"><?= e(form_error('min_bimbingan')) ?></p><?php endif; ?>
            </div>

            <div>
                <label for="maks_pembimbing" class="ui-label">Jumlah pembimbing maksimal</label>
                <select id="maks_pembimbing" name="maks_pembimbing" required class="ui-input"
                        <?= has_error('maks_pembimbing') ? 'aria-invalid="true"' : '' ?>>
                    <option value="1" <?= (string) old('maks_pembimbing', (string) $maxPembimbing) === '1' ? 'selected' : '' ?>>1 pembimbing</option>
                    <option value="2" <?= (string) old('maks_pembimbing', (string) $maxPembimbing) === '2' ? 'selected' : '' ?>>2 pembimbing</option>
                </select>
                <p class="ui-muted mt-1 text-[11px]">Batas penetapan pembimbing 1 dan 2 per pengajuan.</p>
                <?php if (has_error('maks_pembimbing')): ?><p class="ui-error"><?= e(form_error('maks_pembimbing')) ?></p><?php endif; ?>
            </div>
        </div>
    </section>

    <section class="ui-card p-6">
        <h2 class="ui-heading text-sm font-semibold">Alur status</h2>
        <p class="ui-muted mt-0.5 text-xs">Status mengikuti matriks kewenangan pada konfigurasi aplikasi.</p>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <p class="ui-muted text-xs font-medium">Pengajuan judul</p>
                <div class="mt-2 flex flex-wrap gap-1.5">
                    <?php foreach ($statusPengajuan as $key => $label): ?>
                        <span class="<?= e(status_badge_class((string) $key)) ?>"><?= e((string) $label) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
            <div>
                <p class="ui-muted text-xs font-medium">Bimbingan</p>
                <div class="mt-2 flex flex-wrap gap-1.5">
                    <?php foreach ($statusBimbingan as $key => $label): ?>
                        <span class="<?= e(status_badge_class((string) $key)) ?>"><?= e((string) $label) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>

    <div class="flex items-center justify-end gap-2">
        <button type="submit" class="ui-btn ui-btn-primary">
            <i data-lucide="save" class="h-4 w-4"></i>
            Simpan pengaturan
        </button>
    </div>
</form>
