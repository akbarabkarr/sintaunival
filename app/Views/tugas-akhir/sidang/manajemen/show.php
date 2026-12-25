<?php

declare(strict_types=1);

/** @var array<string, mixed>|null $sidang */
/** @var array<int, array<string, mixed>> $penguji */
/** @var array<int, array<string, mixed>> $dosenList */
/** @var array<int, array<string, mixed>> $revisi */
/** @var bool $canVerifyRevisi */

$deskripsi = 'Atur jadwal sidang, status, catatan, dan penugasan penguji.';
$aksiLabel = null;
$aksiHref = null;
$aksiModal = null;
require APP_PATH . '/Views/components/page-header.php';
?>
<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0">
        <a href="<?= e(url('/tugas-akhir/sidang/manajemen')) ?>" class="inline-flex items-center gap-1.5 text-xs font-medium ui-muted transition hover:text-accent-600">
            <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
            Kembali
        </a>
        <p class="ui-eyebrow mt-3">SINTA WEB</p>
        <h1 class="ui-heading mt-1 text-2xl font-bold tracking-tight">Tinjau Pendaftaran Sidang</h1>
        <p class="ui-muted mt-1 text-sm"><?= e((string) ($sidang['judul'] ?? '-')) ?></p>
    </div>
    <span class="ui-badge ui-badge-neutral"><?= e((string) ($sidang['status'] ?? '')) ?></span>
</div>

<div class="grid gap-6 xl:grid-cols-2">
    <section class="ui-card p-6">
        <h2 class="ui-heading text-sm font-semibold">Data pendaftaran</h2>
        <dl class="mt-4 grid gap-3 text-xs sm:grid-cols-2">
            <div><dt class="ui-muted">Jenis</dt><dd class="ui-heading mt-0.5 font-medium"><?= e((string) ($sidang['jenis'] ?? '-')) ?></dd></div>
            <div><dt class="ui-muted">Tanggal</dt><dd class="ui-heading mt-0.5 font-medium"><?= e($sidang['tanggal'] !== null ? (string) $sidang['tanggal'] : '-') ?></dd></div>
            <div><dt class="ui-muted">Ruang</dt><dd class="ui-heading mt-0.5 font-medium"><?= e((string) ($sidang['ruang'] ?? '-')) ?></dd></div>
            <div><dt class="ui-muted">Catatan</dt><dd class="ui-text mt-0.5"><?= e((string) ($sidang['catatan'] ?? '-')) ?></dd></div>
        </dl>
        <form method="post" action="<?= e(url('/tugas-akhir/sidang/' . $sidang['id'] . '/jadwal')) ?>" class="mt-5 space-y-3">
            <?= csrf_field() ?>
            <div>
                <label for="tanggal" class="ui-label">Tanggal</label>
                <input id="tanggal" name="tanggal" type="datetime-local" value="<?= e((string) ($sidang['tanggal'] ?? '')) ?>" class="ui-input">
            </div>
            <div>
                <label for="ruang" class="ui-label">Ruang</label>
                <input id="ruang" name="ruang" type="text" maxlength="100" value="<?= e((string) ($sidang['ruang'] ?? '')) ?>" class="ui-input">
            </div>
            <div>
                <label for="status" class="ui-label">Status</label>
                <select id="status" name="status" class="ui-input">
                    <?php foreach (\App\Services\TugasAkhirService::sidangStatuses() as $option): ?>
                        <option value="<?= e($option) ?>" <?= (string) ($sidang['status'] ?? '') === $option ? 'selected' : '' ?>><?= e(\App\Services\TugasAkhirService::statusLabel($option)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="catatan" class="ui-label">Catatan</label>
                <textarea id="catatan" name="catatan" rows="2" maxlength="2000" class="ui-input"><?= e((string) ($sidang['catatan'] ?? '')) ?></textarea>
            </div>
            <button type="submit" class="ui-btn ui-btn-primary">Simpan</button>
        </form>
    </section>

    <section class="ui-card p-6">
        <h2 class="ui-heading text-sm font-semibold">Penguji aktif</h2>
        <?php if ($penguji === []): ?>
            <p class="ui-muted mt-2 text-xs">Belum ada penguji.</p>
        <?php else: ?>
            <ul class="mt-2 space-y-1.5">
                <?php foreach ($penguji as $row): ?>
                    <li class="flex items-center justify-between gap-2 text-xs">
                        <span><?= e((string) $row['dosen_nama']) ?> &middot; P<?= e((string) $row['urutan']) ?></span>
                        <form method="post" action="<?= e(url('/tugas-akhir/sidang/' . $sidang['id'] . '/penguji/' . $row['id'] . '/lepas')) ?>" onsubmit="return confirm('Lepas penguji ini?');">
                            <?= csrf_field() ?>
                            <button type="submit" class="ui-btn ui-btn-ghost ui-btn-icon !h-7 !w-7 text-rose-500" aria-label="Lepas penguji"></button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <h2 class="ui-heading mt-5 text-sm font-semibold">Tetapkan penguji</h2>
        <form method="post" action="<?= e(url('/tugas-akhir/sidang/' . $sidang['id'] . '/penguji')) ?>" class="mt-2 space-y-2">
            <?= csrf_field() ?>
            <div>
                <label for="dosen_id" class="ui-label">Dosen</label>
                <select id="dosen_id" name="dosen_id" required class="ui-input">
                    <option value="">Pilih dosen</option>
                    <?php foreach ($dosenList as $row): ?>
                        <option value="<?= e((string) $row['id']) ?>"><?= e((string) $row['nama']) ?> &middot; <?= e((string) $row['prodi_nama']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="urutan" class="ui-label">Urutan</label>
                <select id="urutan" name="urutan" class="ui-input">
                    <option value="">Otomatis</option>
                    <option value="1">Penguji 1</option>
                    <option value="2">Penguji 2</option>
                </select>
            </div>
            <div>
                <label for="catatan_p" class="ui-label">Catatan</label>
                <input id="catatan_p" name="catatan" type="text" maxlength="255" class="ui-input">
            </div>
            <button type="submit" class="ui-btn ui-btn-primary">Tetapkan penguji</button>
        </form>
    </section>
</div>

<section class="ui-card p-6">
    <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="ui-heading text-sm font-semibold">Revisi sidang</h2>
            <p class="ui-muted mt-0.5 text-xs">Catatan revisi dan status persetujuan pembimbing/penguji.</p>
        </div>
        <a href="<?= e(url('/tugas-akhir/revisi')) ?>" class="ui-btn ui-btn-ghost ui-btn-sm">Semua revisi</a>
    </div>
    <?php if ($revisi === []): ?>
        <p class="ui-muted mt-2 text-xs">Belum ada catatan revisi.</p>
    <?php else: ?>
        <ul class="mt-3 divide-y divide-[var(--sinta-border)]">
            <?php foreach ($revisi as $row): ?>
                <li class="flex items-center justify-between gap-2 py-2.5 text-xs">
                    <div class="min-w-0">
                        <a href="<?= e(url('/tugas-akhir/revisi/' . $row['id'])) ?>" class="ui-heading truncate font-medium hover:text-accent-600"><?= e((string) $row['judul']) ?></a>
                        <p class="ui-muted mt-0.5 text-[10px]"><?= e(tanggal_indo((string) $row['created_at'])) ?> &middot; <?= e((string) $row['jumlah_dokumen']) ?> dokumen</p>
                    </div>
                    <span class="<?= e(status_badge_class((string) $row['status'])) ?> flex-none"><?= e(\App\Services\TugasAkhirService::revisiStatusLabel((string) $row['status'])) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php if ($canVerifyRevisi): ?>
        <form method="post" action="<?= e(url('/tugas-akhir/sidang/' . $sidang['id'] . '/revisi')) ?>" class="mt-4 grid gap-3 border-t border-[var(--sinta-border)] pt-4 sm:grid-cols-2">
            <?= csrf_field() ?>
            <div>
                <label for="judul_revisi" class="ui-label">Judul revisi</label>
                <input id="judul_revisi" name="judul" type="text" maxlength="200" required class="ui-input">
            </div>
            <div>
                <label for="batas_waktu_revisi" class="ui-label">Batas waktu</label>
                <input id="batas_waktu_revisi" name="batas_waktu" type="date" class="ui-input">
            </div>
            <div class="sm:col-span-2">
                <label for="catatan_revisi" class="ui-label">Catatan revisi</label>
                <textarea id="catatan_revisi" name="catatan" rows="3" maxlength="4000" required class="ui-input"></textarea>
            </div>
            <div class="sm:col-span-2">
                <button type="submit" class="ui-btn ui-btn-primary">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    Tambah catatan revisi
                </button>
            </div>
        </form>
    <?php endif; ?>
</section>
