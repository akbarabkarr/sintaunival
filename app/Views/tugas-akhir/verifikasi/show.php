<?php

declare(strict_types=1);

/** @var array<string, mixed> $pengajuan */
/** @var array<int, array<string, mixed>> $dokumen */
/** @var array<int, array<string, mixed>> $pembimbing */
/** @var array<int, array<string, mixed>> $riwayatPembimbing */
/** @var array<int, array<string, mixed>> $tanggapan */
/** @var int $approved */
/** @var int $minBimbingan */
/** @var array<int, string> $decisions */
/** @var bool $canDecide */
/** @var bool $canAssign */
/** @var bool $canRelease */
/** @var bool $canRespond */
/** @var int $maxPembimbing */
/** @var array<int, array<string, mixed>> $dosenList */

$status = (string) $pengajuan['status'];
$labelKeputusan = [
    'diverifikasi' => 'Verifikasi',
    'diterima' => 'Terima',
    'revisi' => 'Minta revisi',
    'ditolak' => 'Tolak',
];
?>
<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0">
        <a href="<?= e(url('/tugas-akhir/verifikasi')) ?>" class="inline-flex items-center gap-1.5 text-xs font-medium ui-muted transition hover:text-accent-600">
            <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
            Kembali ke verifikasi
        </a>
        <p class="ui-eyebrow mt-3">SINTA WEB</p>
        <h1 class="ui-heading mt-1 text-2xl font-bold tracking-tight">Tinjau Pengajuan</h1>
        <p class="ui-muted mt-1 text-sm">
            <?= e((string) $pengajuan['mahasiswa_nama']) ?> &middot; <?= e((string) $pengajuan['nim']) ?>
            &middot; <?= e((string) $pengajuan['prodi_nama']) ?>
        </p>
    </div>
    <span class="<?= e(status_badge_class($status)) ?>"><?= e(ucfirst(str_replace('_', ' ', $status))) ?></span>
</div>

<div class="grid gap-6 xl:grid-cols-3">
    <section class="ui-card p-6 xl:col-span-2">
        <p class="ui-eyebrow">Judul diajukan</p>
        <h2 class="ui-heading mt-1.5 text-lg font-semibold"><?= e((string) $pengajuan['judul']) ?></h2>

        <dl class="mt-4 grid gap-3 text-xs sm:grid-cols-2">
            <div>
                <dt class="ui-muted">Judul (EN)</dt>
                <dd class="ui-heading mt-0.5 font-medium"><?= e((string) ($pengajuan['judul_en'] ?? '-')) ?></dd>
            </div>
            <div>
                <dt class="ui-muted">Topik</dt>
                <dd class="ui-heading mt-0.5 font-medium"><?= e((string) ($pengajuan['topik'] ?? '-')) ?></dd>
            </div>
            <div>
                <dt class="ui-muted">Topik (EN)</dt>
                <dd class="ui-heading mt-0.5 font-medium"><?= e((string) ($pengajuan['topik_en'] ?? '-')) ?></dd>
            </div>
            <div>
                <dt class="ui-muted">Periode</dt>
                <dd class="ui-heading mt-0.5 font-medium"><?= e((string) ($pengajuan['periode_nama'] ?? '-')) ?></dd>
            </div>
            <div>
                <dt class="ui-muted">Diajukan</dt>
                <dd class="ui-heading mt-0.5 font-medium">
                    <?= e(!empty($pengajuan['diajukan_at']) ? tanggal_indo((string) $pengajuan['diajukan_at']) : tanggal_indo((string) $pengajuan['created_at'])) ?>
                </dd>
            </div>
            <div>
                <dt class="ui-muted">Diputuskan</dt>
                <dd class="ui-heading mt-0.5 font-medium">
                    <?= e(!empty($pengajuan['diputuskan_at']) ? tanggal_indo((string) $pengajuan['diputuskan_at']) : '-') ?>
                </dd>
            </div>
        </dl>

        <?php if (!empty($pengajuan['abstrak'])): ?>
            <div class="mt-5">
                <p class="ui-muted text-xs font-medium">Abstrak</p>
                <p class="ui-text mt-1 whitespace-pre-line text-sm leading-relaxed"><?= e((string) $pengajuan['abstrak']) ?></p>
            </div>
        <?php endif; ?>

        <?php if (!empty($pengajuan['catatan'])): ?>
            <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                <p class="font-semibold">Catatan terakhir</p>
                <p class="mt-1 whitespace-pre-line"><?= e((string) $pengajuan['catatan']) ?></p>
            </div>
        <?php endif; ?>

        <?php if ($dokumen !== []): ?>
            <div class="mt-5">
                <p class="ui-muted text-xs font-medium">Dokumen Pendukung</p>
                <ul class="mt-2 space-y-2">
                    <?php foreach ($dokumen as $row): ?>
                        <li class="flex items-center justify-between gap-3 rounded-xl border border-[var(--sinta-border)] px-3 py-2.5">
                            <div class="flex min-w-0 items-center gap-2.5">
                                <i data-lucide="file-text" class="h-4 w-4 flex-none text-slate-400"></i>
                                <div class="min-w-0">
                                    <p class="ui-heading truncate text-xs font-medium"><?= e((string) $row['nama_asli']) ?></p>
                                    <p class="ui-muted text-[10px]"><?= e(format_bytes((int) ($row['ukuran'] ?? 0))) ?></p>
                                </div>
                            </div>
                            <a href="<?= e(url('/tugas-akhir/dokumen/pengajuan/' . $row['id'])) ?>" class="ui-btn ui-btn-ghost ui-btn-icon !h-8 !w-8" aria-label="Unduh dokumen">
                                <i data-lucide="download" class="h-3.5 w-3.5"></i>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </section>

    <div class="space-y-6">
        <?php if ($canDecide): ?>
            <section class="ui-card p-6">
                <h2 class="ui-heading text-sm font-semibold">Keputusan</h2>
                <p class="ui-muted mt-0.5 text-xs">Catatan wajib untuk revisi atau penolakan.</p>
                <form method="post" action="<?= e(url('/tugas-akhir/verifikasi/' . $pengajuan['id'] . '/keputusan')) ?>" class="mt-4 space-y-3">
                    <?= csrf_field() ?>
                    <?php foreach ($decisions as $decision): ?>
                        <label class="flex items-center gap-3 rounded-xl border border-[var(--sinta-border)] px-3 py-2.5 text-sm">
                            <input type="radio" name="keputusan" value="<?= e($decision) ?>" required
                                   <?= $decision === $decisions[0] ? 'checked' : '' ?>
                                   class="h-4 w-4 border-[var(--sinta-border)] text-accent-600 focus:ring-accent-500">
                            <span class="ui-heading font-medium"><?= e($labelKeputusan[$decision] ?? ucfirst($decision)) ?></span>
                        </label>
                    <?php endforeach; ?>

                    <?php if (!empty($showDospemSelects)): ?>
                        <div>
                            <label for="pembimbing_1" class="ui-label">Dosen Pembimbing 1</label>
                            <select id="pembimbing_1" name="pembimbing_1" class="ui-input"
                                    aria-invalid="<?= has_error('pembimbing_1') ? 'true' : 'false' ?>">
                                <option value="">Pilih dosen pembimbing 1</option>
                                <?php foreach ($dosenList as $row): ?>
                                    <option value="<?= e((string) $row['id']) ?>" <?= old('pembimbing_1') === (string) $row['id'] ? 'selected' : '' ?>>
                                        <?= e((string) $row['nama']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (has_error('pembimbing_1')): ?><p class="ui-error"><?= e(form_error('pembimbing_1')) ?></p><?php endif; ?>
                        </div>
                        <div>
                            <label for="pembimbing_2" class="ui-label">Dosen Pembimbing 2</label>
                            <select id="pembimbing_2" name="pembimbing_2" class="ui-input"
                                    aria-invalid="<?= has_error('pembimbing_2') ? 'true' : 'false' ?>">
                                <option value="">Pilih dosen pembimbing 2</option>
                                <?php foreach ($dosenList as $row): ?>
                                    <option value="<?= e((string) $row['id']) ?>" <?= old('pembimbing_2') === (string) $row['id'] ? 'selected' : '' ?>>
                                        <?= e((string) $row['nama']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (has_error('pembimbing_2')): ?><p class="ui-error"><?= e(form_error('pembimbing_2')) ?></p><?php endif; ?>
                        </div>
                        <p class="ui-hint">Kedua dosen berbeda dan wajib dipilih saat pengajuan diloloskan. Penetapan hanya tersimpan bila keputusan berhasil.</p>
                    <?php endif; ?>

                    <div>
                        <label for="catatan" class="ui-label">Catatan / alasan</label>
                        <textarea id="catatan" name="catatan" rows="3" maxlength="2000" class="ui-input"
                                  placeholder="Wajib diisi bila meminta revisi atau menolak."></textarea>
                        <?php if (has_error('catatan')): ?><p class="ui-error"><?= e(form_error('catatan')) ?></p><?php endif; ?>
                    </div>

                    <button type="submit" class="ui-btn ui-btn-primary w-full">
                        <i data-lucide="check" class="h-4 w-4"></i>
                        Simpan keputusan
                    </button>
                </form>
            </section>
        <?php endif; ?>

        <?php if (has_role('kaprodi')): ?>
            <section class="ui-card p-6">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="ui-heading text-sm font-semibold">Penerbitan hasil persetujuan</h2>
                    <span class="ui-badge <?= !empty($sudahDiterbitkan) ? 'ui-badge-success' : 'ui-badge-warning' ?>">
                        <?= !empty($sudahDiterbitkan) ? 'Sudah Diterbitkan' : 'Belum Diterbitkan' ?>
                    </span>
                </div>

                <?php if (!empty($sudahDiterbitkan)): ?>
                    <p class="ui-muted mt-3 text-xs leading-relaxed">
                        Diterbitkan pada <?= e(tanggal_indo((string) $pengajuan['diterbitkan_at'], true)) ?>.
                        Hasil persetujuan tidak dapat diterbitkan ulang.
                    </p>
                <?php else: ?>
                    <p class="ui-muted mt-2 text-xs leading-relaxed">
                        Keputusan persetujuan dan penetapan Dosen Pembimbing 1 dan 2 baru dapat dilihat mahasiswa setelah diterbitkan.
                    </p>
                    <form method="post" action="<?= e(url('/tugas-akhir/verifikasi/' . $pengajuan['id'] . '/terbitkan')) ?>"
                          data-confirm="Terbitkan hasil persetujuan judul ini? Mahasiswa akan menerima notifikasi dan dapat melihat keputusan beserta Dosen Pembimbing 1 dan 2."
                          data-confirm-title="Terbitkan Hasil Persetujuan"
                          data-confirm-label="Terbitkan"
                          class="mt-4">
                        <?= csrf_field() ?>
                        <button type="submit" class="ui-btn ui-btn-primary w-full" <?= empty($canPublish) ? 'disabled aria-disabled="true"' : '' ?>>
                            <i data-lucide="send"></i>
                            Terbitkan
                        </button>
                    </form>
                    <?php if (empty($canPublish)): ?>
                        <p class="ui-hint">Tombol aktif setelah pengajuan berstatus Diterima dan Dosen Pembimbing 1 serta 2 ditetapkan.</p>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <section class="ui-card p-6">
            <div class="flex items-center justify-between gap-3">
                <h2 class="ui-heading text-sm font-semibold">Pembimbing</h2>
                <span class="ui-badge ui-badge-neutral"><?= e((string) count($pembimbing)) ?> / <?= e((string) $maxPembimbing) ?></span>
            </div>

            <?php if ($pembimbing === []): ?>
                <p class="ui-muted mt-3 text-xs">Belum ada pembimbing aktif.</p>
            <?php else: ?>
                <ul class="mt-4 space-y-2">
                    <?php foreach ($pembimbing as $row): ?>
                        <li class="rounded-xl border border-[var(--sinta-border)] px-3 py-2.5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="ui-heading truncate text-sm font-medium"><?= e((string) $row['dosen_nama']) ?></p>
                                    <p class="ui-muted text-[11px]">Pembimbing <?= e((string) $row['urutan']) ?> &middot; <?= e((string) ($row['nidn'] ?? '-')) ?></p>
                                </div>
                                <?php if ($canRelease): ?>
                                    <form method="post" action="<?= e(url('/tugas-akhir/verifikasi/' . $pengajuan['id'] . '/pembimbing/' . $row['id'] . '/lepas')) ?>" data-confirm="Lepas pembimbing ini? Riwayat tetap tersimpan." class="inline-flex">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="ui-btn ui-btn-ghost ui-btn-icon !h-8 !w-8 text-rose-500" aria-label="Lepas pembimbing">
                                            <i data-lucide="user-minus" class="h-4 w-4"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <?php if ($canAssign): ?>
                <form method="post" action="<?= e(url('/tugas-akhir/verifikasi/' . $pengajuan['id'] . '/pembimbing')) ?>" class="mt-4 space-y-3">
                    <?= csrf_field() ?>
                    <div>
                        <label for="dosen_id" class="ui-label">Dosen</label>
                        <select id="dosen_id" name="dosen_id" required class="ui-input">
                            <option value="">Pilih dosen</option>
                            <?php foreach ($dosenList as $row): ?>
                                <option value="<?= e((string) $row['id']) ?>"><?= e((string) $row['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="urutan" class="ui-label">Urutan</label>
                        <select id="urutan" name="urutan" required class="ui-input">
                            <option value="1" selected>Pembimbing 1</option>
                            <option value="2">Pembimbing 2</option>
                        </select>
                    </div>
                    <button type="submit" class="ui-btn ui-btn-secondary w-full">
                        <i data-lucide="user-plus" class="h-4 w-4"></i>
                        Tetapkan pembimbing
                    </button>
                </form>
            <?php elseif ($status === 'diterima'): ?>
                <p class="ui-muted mt-3 text-xs">Jumlah pembimbing sudah mencapai batas maksimal atau Anda tidak memiliki kewenangan menetapkan.</p>
            <?php endif; ?>

            <?php if ($riwayatPembimbing !== []): ?>
                <div class="mt-4 border-t border-[var(--sinta-border)] pt-4">
                    <p class="ui-muted text-xs font-medium">Riwayat penugasan</p>
                    <ul class="mt-2 space-y-1.5">
                        <?php foreach ($riwayatPembimbing as $row): ?>
                            <?php if ((string) $row['status'] === 'aktif') { continue; } ?>
                            <li class="flex items-center justify-between gap-3 text-[11px]">
                                <span class="ui-muted"><?= e((string) $row['dosen_nama']) ?> &middot; P<?= e((string) $row['urutan']) ?></span>
                                <span class="ui-badge ui-badge-neutral"><?= e(ucfirst((string) $row['status'])) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </section>

        <section class="ui-card p-6">
            <h2 class="ui-heading text-sm font-semibold">Progres bimbingan</h2>
            <div class="mt-4">
                <?php $label = 'Sesi disetujui'; $value = $approved; $max = max(1, $minBimbingan); $caption = 'Minimal ' . $minBimbingan . ' sesi.'; include APP_PATH . '/Views/components/progress-bar.php'; ?>
            </div>
        </section>
    </div>
</div>

<?php if ($canRespond): ?>
    <section class="ui-card p-6">
        <h2 class="ui-heading text-sm font-semibold">Beri tanggapan</h2>
        <p class="ui-muted mt-0.5 text-xs">Tanggapan dapat dibaca mahasiswa dan tercatat pada riwayat.</p>
        <form method="post" action="<?= e(url('/tugas-akhir/verifikasi/' . $pengajuan['id'] . '/tanggapan')) ?>" class="mt-4 space-y-3">
            <?= csrf_field() ?>
            <div>
                <label for="isi" class="ui-label">Tanggapan</label>
                <textarea id="isi" name="isi" rows="3" required maxlength="2000" class="ui-input"></textarea>
                <?php if (has_error('isi')): ?><p class="ui-error"><?= e(form_error('isi')) ?></p><?php endif; ?>
            </div>
            <button type="submit" class="ui-btn ui-btn-secondary">
                <i data-lucide="message-square" class="h-4 w-4"></i>
                Kirim tanggapan
            </button>
        </form>
    </section>
<?php endif; ?>

<?php if ($tanggapan !== []): ?>
    <section class="ui-card p-6">
        <h2 class="ui-heading text-sm font-semibold">Riwayat tanggapan</h2>
        <ul class="mt-4 space-y-4">
            <?php foreach ($tanggapan as $row): ?>
                <li class="rounded-xl border border-[var(--sinta-border)] px-4 py-3">
                    <div class="flex items-center justify-between gap-3">
                        <p class="ui-heading text-xs font-semibold"><?= e((string) ($row['nama'] ?? 'Sistem')) ?></p>
                        <p class="ui-muted text-[10px]"><?= e(tanggal_indo((string) $row['created_at'])) ?></p>
                    </div>
                    <p class="ui-text mt-1 whitespace-pre-line text-xs leading-relaxed"><?= e((string) $row['isi']) ?></p>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>
