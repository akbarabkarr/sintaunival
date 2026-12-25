<?php

declare(strict_types=1);

/** @var array<string, mixed> $dosen */
/** @var array<int, array<string, mixed>> $advisees */
/** @var array<int, array<string, mixed>> $sessions */
/** @var array<int, array<string, mixed>> $pending */
/** @var string $status */
/** @var string $q */
/** @var int $minBimbingan */

$deskripsi = 'Tinjau bimbingan mahasiswa, beri persetujuan, dan catat hasil konsultasi.';
$aksiLabel = null;
$aksiHref = null;
$aksiModal = null;
require APP_PATH . '/Views/components/page-header.php';
?>
<section class="grid gap-4 sm:grid-cols-3">
    <?php
    $kartu = ['label' => 'Mahasiswa bimbingan', 'nilai' => count($advisees), 'ikon' => 'users', 'warna' => 'navy', 'caption' => 'Penugasan aktif'];
    include APP_PATH . '/Views/components/stat-card.php';
    $kartu = ['label' => 'Menunggu tinjauan', 'nilai' => count($pending), 'ikon' => 'inbox', 'warna' => 'accent', 'caption' => 'Bimbingan berstatus diajukan'];
    include APP_PATH . '/Views/components/stat-card.php';
    $kartu = ['label' => 'Target bimbingan', 'nilai' => $minBimbingan, 'ikon' => 'target', 'warna' => 'violet', 'caption' => 'Sesi disetujui per mahasiswa'];
    include APP_PATH . '/Views/components/stat-card.php';
    ?>
</section>

<div class="grid gap-6 xl:grid-cols-3">
    <section class="ui-card overflow-hidden xl:col-span-1">
        <div class="border-b border-[var(--sinta-border)] px-6 py-4">
            <h2 class="ui-heading text-sm font-semibold">Mahasiswa bimbingan</h2>
            <p class="ui-muted mt-0.5 text-xs">Pilih mahasiswa untuk melihat seluruh sesi.</p>
        </div>
        <?php if ($advisees === []): ?>
            <div class="p-6">
                <?php $icon = 'users'; $title = 'Belum ada mahasiswa'; $description = 'Penugasan pembimbing akan tampil di sini.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
            </div>
        <?php else: ?>
            <ul class="divide-y divide-[var(--sinta-border)]">
                <?php foreach ($advisees as $row): ?>
                    <li>
                        <a href="<?= e(url('/tugas-akhir/pembimbingan/' . $row['pembimbing_id'])) ?>" class="flex items-start justify-between gap-3 px-5 py-3.5 transition hover:bg-[var(--sinta-surface-muted)]">
                            <div class="min-w-0">
                                <p class="ui-heading truncate text-sm font-medium"><?= e((string) $row['mahasiswa_nama']) ?></p>
                                <p class="ui-muted mt-0.5 truncate text-[11px]"><?= e((string) $row['nim']) ?> &middot; Pembimbing <?= e((string) $row['urutan']) ?></p>
                                <p class="ui-muted mt-0.5 text-[10px]">
                                    <?= e((string) $row['bimbingan_disetujui']) ?> disetujui
                                    <?php if ((int) $row['bimbingan_menunggu'] > 0): ?>
                                        &middot; <?= e((string) $row['bimbingan_menunggu']) ?> menunggu
                                    <?php endif; ?>
                                </p>
                            </div>
                            <i data-lucide="chevron-right" class="mt-1 h-4 w-4 flex-none text-slate-400"></i>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="ui-card overflow-hidden xl:col-span-2">
        <div class="border-b border-[var(--sinta-border)] px-6 py-4">
            <h2 class="ui-heading text-sm font-semibold">Sesi bimbingan</h2>
            <p class="ui-muted mt-0.5 text-xs">Urut berdasarkan status menunggu, lalu tanggal terbaru.</p>
        </div>

        <div class="border-b border-[var(--sinta-border)] px-6 py-4">
            <form method="get" action="<?= e(url('/tugas-akhir/pembimbingan')) ?>" class="grid gap-3 sm:grid-cols-4">
                <div class="sm:col-span-2">
                    <label for="q" class="ui-label">Cari</label>
                    <input id="q" name="q" type="search" value="<?= e($q) ?>" placeholder="Nama, NIM, atau topik" class="ui-input">
                </div>
                <div>
                    <label for="status" class="ui-label">Status</label>
                    <select id="status" name="status" class="ui-input">
                        <option value="">Semua</option>
                        <option value="diajukan" <?= $status === 'diajukan' ? 'selected' : '' ?>>Menunggu Respons Dosen</option>
                        <option value="disetujui" <?= $status === 'disetujui' ? 'selected' : '' ?>>Disetujui</option>
                        <option value="revisi" <?= $status === 'revisi' ? 'selected' : '' ?>>Perlu Revisi</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="ui-btn ui-btn-primary w-full">
                        <i data-lucide="search" class="h-4 w-4"></i>
                        Cari
                    </button>
                </div>
            </form>
        </div>

        <?php if ($sessions === []): ?>
            <div class="p-6">
                <?php $icon = 'messages-square'; $title = 'Tidak ada sesi'; $description = 'Belum ada bimbingan yang cocok dengan filter.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <th scope="col">Mahasiswa</th>
                            <th scope="col">Topik</th>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sessions as $row): ?>
                            <tr>
                                <td class="px-5 py-3.5">
                                    <p class="font-medium text-slate-800 dark:text-slate-100"><?= e((string) $row['mahasiswa_nama']) ?></p>
                                    <p class="ui-muted mt-0.5 text-[11px]"><?= e((string) $row['nim']) ?> &middot; P<?= e((string) $row['urutan']) ?></p>
                                </td>
                                <td class="px-5 py-3.5"><p class="max-w-xs truncate text-xs"><?= e((string) $row['topik']) ?></p></td>
                                <td class="px-5 py-3.5 text-xs"><?= e(tanggal_indo((string) $row['tanggal'])) ?></td>
                                <td class="px-5 py-3.5">
                                    <span class="<?= e(status_badge_class((string) $row['status'])) ?>"><?= e(\App\Services\TugasAkhirService::statusBimbinganLabel((string) $row['status'])) ?></span>
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center justify-end">
                                        <a href="<?= e(url('/tugas-akhir/tinjauan-bimbingan/' . $row['id'])) ?>" class="ui-btn ui-btn-secondary ui-btn-sm">
                                            <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                                            Tinjau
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
</div>
