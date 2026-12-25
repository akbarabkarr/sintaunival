<?php

declare(strict_types=1);

/** @var array<string, mixed> $mahasiswa */
/** @var array<int, array<string, mixed>> $rows */
/** @var array<string, mixed>|null $latest */
/** @var array<int, array<string, mixed>> $pembimbing */
/** @var int $approved */
/** @var int $minBimbingan */
/** @var bool $bisaAjukan */

$deskripsi = 'Ajukan judul tugas akhir, pantau status keputusan, dan lengkapi dokumen pendukung.';
if ($bisaAjukan) {
    $aksiLabel = 'Ajukan Judul';
    $aksiHref = url('/tugas-akhir/pengajuan/tambah');
} else {
    $aksiLabel = null;
    $aksiHref = null;
}
$aksiModal = null;
require APP_PATH . '/Views/components/page-header.php';
?>

<div class="grid gap-6 xl:grid-cols-3">
    <section class="ui-card p-6 xl:col-span-2">
        <div class="flex items-start justify-between gap-4">
            <div class="min-w-0">
                <p class="ui-eyebrow">Judul aktif</p>
                <h2 class="ui-heading mt-1.5 text-lg font-semibold">
                    <?= e((string) ($latest['judul'] ?? 'Belum ada pengajuan judul')) ?>
                </h2>
                <?php if ($latest !== null): ?>
                    <p class="ui-muted mt-1 text-xs">
                        <?= e((string) ($latest['periode_nama'] ?? '-')) ?>
                        &middot; <?= e((string) ($latest['tahun_kode'] ?? '-')) ?>
                    </p>
                <?php endif; ?>
            </div>
            <?php if ($latest !== null): ?>
                <span class="<?= e(status_badge_class((string) $latest['status'])) ?>">
                    <?= e(ucfirst(str_replace('_', ' ', (string) $latest['status']))) ?>
                </span>
            <?php endif; ?>
        </div>

        <?php if ($latest !== null): ?>
            <?php if (!empty($latest['abstrak'])): ?>
                <p class="ui-muted mt-4 line-clamp-3 text-sm leading-relaxed"><?= e((string) $latest['abstrak']) ?></p>
            <?php endif; ?>
            <?php if (!empty($latest['catatan'])): ?>
                <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                    <p class="font-semibold">Catatan keputusan</p>
                    <p class="mt-1 whitespace-pre-line"><?= e((string) $latest['catatan']) ?></p>
                </div>
            <?php endif; ?>
            <div class="mt-5 flex flex-wrap items-center gap-2">
                <a href="<?= e(url('/tugas-akhir/pengajuan/' . $latest['id'])) ?>" class="ui-btn ui-btn-secondary ui-btn-sm">
                    <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                    Lihat detail
                </a>
                <?php if (in_array((string) $latest['status'], ['draft', 'revisi', 'ditolak'], true)): ?>
                    <a href="<?= e(url('/tugas-akhir/pengajuan/' . $latest['id'] . '/edit')) ?>" class="ui-btn ui-btn-primary ui-btn-sm">
                        <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                        <?= (string) $latest['status'] === 'revisi' ? 'Perbaiki pengajuan' : 'Ubah pengajuan' ?>
                    </a>
                <?php endif; ?>
                <a href="<?= e(url('/tugas-akhir/bimbingan')) ?>" class="ui-btn ui-btn-ghost ui-btn-sm">
                    <i data-lucide="messages-square" class="h-3.5 w-3.5"></i>
                    Bimbingan
                </a>
            </div>
        <?php else: ?>
            <?php $icon = 'file-plus-2'; $title = 'Belum ada pengajuan judul'; $description = 'Ajukan judul tugas akhir untuk memulai proses bimbingan.'; $actionLabel = $bisaAjukan ? 'Ajukan judul' : null; $actionHref = $bisaAjukan ? url('/tugas-akhir/pengajuan/tambah') : null; include APP_PATH . '/Views/components/empty-state.php'; ?>
        <?php endif; ?>
    </section>

    <section class="ui-card p-6">
        <div class="flex items-center justify-between gap-3">
            <h2 class="ui-heading text-sm font-semibold">Pembimbing</h2>
            <span class="ui-badge <?= $pembimbing !== [] ? 'ui-badge-success' : 'ui-badge-neutral' ?>">
                <?= e((string) count($pembimbing)) ?> orang
            </span>
        </div>

        <?php if ($pembimbing === []): ?>
            <p class="ui-muted mt-3 text-xs leading-relaxed">Pembimbing ditetapkan program studi setelah judul diterima.</p>
        <?php else: ?>
            <ul class="mt-4 space-y-3">
                <?php foreach ($pembimbing as $row): ?>
                    <li class="flex items-start gap-3 rounded-xl border border-[var(--sinta-border)] px-3 py-3">
                        <span class="grid h-9 w-9 flex-none place-items-center rounded-lg bg-accent-500/10 text-xs font-bold text-accent-600">
                            <?= e((string) $row['urutan']) ?>
                        </span>
                        <div class="min-w-0">
                            <p class="ui-heading truncate text-sm font-medium"><?= e((string) $row['dosen_nama']) ?></p>
                            <p class="ui-muted truncate text-[11px]"><?= e((string) ($row['nidn'] ?? '-')) ?></p>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <div class="mt-5">
            <?php $label = 'Bimbingan disetujui'; $value = $approved; $max = max(1, $minBimbingan); $caption = $approved . ' dari minimal ' . $minBimbingan . ' sesi.'; include APP_PATH . '/Views/components/progress-bar.php'; ?>
        </div>
    </section>
</div>

<section class="ui-card overflow-hidden">
    <div class="border-b border-[var(--sinta-border)] px-6 py-4">
        <h2 class="ui-heading text-sm font-semibold">Riwayat pengajuan</h2>
        <p class="ui-muted mt-0.5 text-xs">Seluruh pengajuan judul yang pernah Anda kirim.</p>
    </div>

    <?php if ($rows === []): ?>
        <div class="p-6">
            <?php $icon = 'file-text'; $title = 'Belum ada riwayat'; $description = 'Riwayat pengajuan akan tampil setelah Anda mengirim judul.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th scope="col">Judul</th>
                        <th scope="col">Periode</th>
                        <th scope="col">Status</th>
                        <th scope="col">Pembimbing</th>
                        <th scope="col">Dokumen</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td class="px-5 py-3.5">
                                <p class="max-w-md truncate font-medium text-slate-800 dark:text-slate-100"><?= e((string) $row['judul']) ?></p>
                                <p class="ui-muted mt-0.5 text-[11px]"><?= e(tanggal_indo((string) $row['created_at'])) ?></p>
                            </td>
                            <td class="px-5 py-3.5 text-xs">
                                <p><?= e((string) ($row['periode_nama'] ?? '-')) ?></p>
                                <p class="ui-muted"><?= e((string) ($row['tahun_kode'] ?? '-')) ?></p>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="<?= e(status_badge_class((string) $row['status'])) ?>">
                                    <?= e(ucfirst(str_replace('_', ' ', (string) $row['status']))) ?>
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-xs"><?= e((string) ($row['jumlah_pembimbing'] ?? 0)) ?> orang</td>
                            <td class="px-5 py-3.5 text-xs"><?= e((string) ($row['jumlah_dokumen'] ?? 0)) ?> berkas</td>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center justify-end">
                                    <a href="<?= e(url('/tugas-akhir/pengajuan/' . $row['id'])) ?>" class="ui-btn ui-btn-secondary ui-btn-sm">
                                        <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                                        Detail
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
