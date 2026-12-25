<?php

declare(strict_types=1);

/** @var array<int, array<string, mixed>> $statistik */
/** @var array<int, array<string, mixed>> $userRoles */
/** @var array<int, array<string, mixed>> $statusPengajuan */
/** @var array<int, array<string, mixed>> $tahunAkademik */
/** @var array<string, mixed>|null $periodeAktif */
/** @var array<int, array<string, mixed>> $ringkasanMaster */
/** @var array<string, mixed> $storage */
/** @var string $cakupan */
/** @var string $deskripsi */
/** @var array<int, array<string, mixed>> $actions */
/** @var array<string, mixed>|null $currentUser */
/** @var string|null $catatanProfil */

$currentUser = $currentUser ?? current_user();
$tahunAktif = null;
foreach ($tahunAkademik as $tahun) {
    if ((int) ($tahun['is_active'] ?? 0) === 1) {
        $tahunAktif = $tahun;
        break;
    }
}
?>

<div class="space-y-6">
    <?php
    $minimalBanner = true;
    include APP_PATH . '/Views/components/welcome-banner.php';
    ?>

    <?php if (!empty($catatanProfil)): ?>
        <div class="flex items-start gap-3 rounded-2xl border border-amber-500/25 bg-amber-500/10 px-4 py-3 text-sm text-amber-800 dark:text-amber-200">
            <i data-lucide="info" class="mt-0.5 h-5 w-5 flex-none"></i>
            <p><?= e($catatanProfil) ?></p>
        </div>
    <?php endif; ?>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <?php foreach ($statistik as $kartu): ?>
            <?php include APP_PATH . '/Views/components/stat-card.php'; ?>
        <?php endforeach; ?>
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <section class="ui-card p-6 xl:col-span-1">
            <div class="mb-5 flex items-center justify-between gap-3">
                <div>
                    <h2 class="ui-heading text-sm font-semibold">Pengguna per Role</h2>
                    <p class="ui-muted mt-0.5 text-[11px]">Distribusi akun terdaftar</p>
                </div>
                <a href="<?= e(url('/admin/pengguna')) ?>" class="ui-btn ui-btn-ghost ui-btn-sm">Kelola</a>
            </div>
            <?php $items = $userRoles; $centerLabel = 'Pengguna'; include APP_PATH . '/Views/components/donut-chart.php'; ?>
        </section>

        <section class="ui-card p-6 xl:col-span-1">
            <div class="mb-5">
                <h2 class="ui-heading text-sm font-semibold">Status Pengajuan Judul</h2>
                <p class="ui-muted mt-0.5 text-[11px]">Seluruh pengajuan pada sistem</p>
            </div>
            <?php $items = $statusPengajuan; $suffix = ''; include APP_PATH . '/Views/components/bar-chart.php'; ?>
        </section>

        <section class="ui-card p-6 xl:col-span-1">
            <div class="mb-5 flex items-start justify-between gap-3">
                <div>
                    <h2 class="ui-heading text-sm font-semibold">Penyimpanan Dokumen</h2>
                    <p class="ui-muted mt-0.5 text-[11px]">Folder unggahan aplikasi</p>
                </div>
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-accent-500/10 text-accent-600 dark:text-accent-300">
                    <i data-lucide="hard-drive" class="h-5 w-5"></i>
                </span>
            </div>
            <p class="ui-heading text-2xl font-bold"><?= e(format_bytes((int) $storage['bytes'])) ?></p>
            <p class="ui-muted mt-1 text-[11px]"><?= e(number_format((int) $storage['files'], 0, ',', '.')) ?> berkas tersimpan</p>
            <?php if ($storage['free'] !== null && $storage['total'] !== null && (int) $storage['total'] > 0): ?>
                <?php
                $terpakai = max(0, (int) $storage['total'] - (int) $storage['free']);
                $items = [['label' => 'Ruang disk terpakai', 'value' => $terpakai, 'color' => '#3B82F6']];
                $max = (int) $storage['total'];
                ?>
                <div class="mt-4 h-2 overflow-hidden rounded-full bg-[var(--sinta-surface-muted)]">
                    <div class="h-full rounded-full bg-accent-500" style="width: <?= e((string) persen($terpakai, (int) $storage['total'])) ?>%"></div>
                </div>
                <div class="ui-muted mt-2 flex justify-between text-[10px]">
                    <span><?= e(format_bytes((int) $storage['free'])) ?> tersedia</span>
                    <span><?= e(format_bytes((int) $storage['total'])) ?> total</span>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <section class="ui-card p-6 xl:col-span-2">
            <div class="mb-5 flex items-center justify-between gap-3">
                <div>
                    <h2 class="ui-heading text-sm font-semibold">Ringkasan Data Master</h2>
                    <p class="ui-muted mt-0.5 text-[11px]">Akses cepat ke pengelolaan data</p>
                </div>
            </div>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <?php foreach ($ringkasanMaster as $master): ?>
                    <a href="<?= e(url($master['href'])) ?>"
                       class="group flex items-center gap-3 rounded-xl border border-[var(--sinta-border)] bg-[var(--sinta-surface-muted)]/60 p-3.5 transition hover:border-accent-500/40 hover:bg-accent-500/5">
                        <span class="grid h-9 w-9 flex-none place-items-center rounded-lg bg-[var(--sinta-surface)] text-navy-700 shadow-sm dark:text-accent-300">
                            <i data-lucide="<?= e($master['ikon']) ?>" class="h-4 w-4"></i>
                        </span>
                        <span class="min-w-0">
                            <span class="ui-muted block truncate text-[10px] font-medium"><?= e($master['label']) ?></span>
                            <span class="ui-heading block text-base font-bold"><?= e(number_format((int) $master['total'], 0, ',', '.')) ?></span>
                        </span>
                        <i data-lucide="chevron-right" class="ml-auto h-4 w-4 text-[var(--sinta-text-soft)] transition group-hover:translate-x-0.5"></i>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="ui-card p-6">
            <div class="mb-5 flex items-center justify-between gap-3">
                <div>
                    <h2 class="ui-heading text-sm font-semibold">Tahun Akademik</h2>
                    <p class="ui-muted mt-0.5 text-[11px]">Status periode berjalan</p>
                </div>
                <a href="<?= e(url('/admin/tahun-akademik')) ?>" class="ui-btn ui-btn-ghost ui-btn-sm">Lihat</a>
            </div>
            <div class="rounded-xl border border-[var(--sinta-border)] p-4">
                <p class="ui-muted text-[10px] font-semibold uppercase tracking-wide">Tahun aktif</p>
                <p class="ui-heading mt-1 text-lg font-bold"><?= e($tahunAktif['kode'] ?? 'Belum ditetapkan') ?></p>
                <p class="ui-muted mt-1 text-[11px]">
                    <?= $tahunAktif ? e(tanggal_indo($tahunAktif['tanggal_mulai'])) . ' – ' . e(tanggal_indo($tahunAktif['tanggal_selesai'])) : 'Atur tahun akademik aktif.' ?>
                </p>
                <div class="mt-4 border-t border-[var(--sinta-border)] pt-3">
                    <p class="ui-muted text-[10px] font-semibold uppercase tracking-wide">Periode aktif</p>
                    <p class="ui-text mt-1 text-xs font-medium"><?= e($periodeAktif['nama'] ?? 'Belum ada periode aktif') ?></p>
                    <?php if ($periodeAktif): ?>
                        <p class="ui-muted mt-0.5 text-[10px]"><?= e(ucfirst((string) $periodeAktif['jenis'])) ?> · <?= e($periodeAktif['tahun'] ?? '') ?></p>
                    <?php endif; ?>
                </div>
            </div>
            <p class="ui-muted mt-3 text-[10px]"><?= e(number_format(count($tahunAkademik), 0, ',', '.')) ?> tahun akademik tercatat.</p>
        </section>
    </div>
</div>
