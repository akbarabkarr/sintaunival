<?php

declare(strict_types=1);

/** @var array<int, array<string, mixed>> $statistik */
/** @var array<int, array<string, mixed>> $daftar */
/** @var string $daftarJudul */
/** @var string|null $catatanProfil */
/** @var string $cakupan */
/** @var array<int, array<string, mixed>> $notifikasi */
/** @var array<string, mixed>|null $currentUser */

$currentUser = $currentUser ?? current_user();
$nama = (string) ($currentUser['nama'] ?? 'Pengguna');
$namaDepan = explode(' ', trim($nama))[0] ?: $nama;
$role = primary_role();
$roleName = role_label($role);
$institution = (string) config('app.institution', 'Universitas Al-Khairiyah');
?>
<section class="ui-card relative overflow-hidden border-0 bg-navy-800 p-6 text-white sm:p-8">
    <div class="pointer-events-none absolute -right-16 -top-24 h-72 w-72 rounded-full bg-accent-500/25 blur-3xl"></div>
    <div class="pointer-events-none absolute -bottom-24 left-1/3 h-64 w-64 rounded-full bg-navy-500/20 blur-3xl"></div>

    <div class="relative z-10 flex flex-col gap-7 lg:flex-row lg:items-end lg:justify-between">
        <div class="min-w-0">
            <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-accent-200">
                <?= e(tanggal_indo(date('Y-m-d'))) ?>
            </p>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-3xl">
                Selamat datang, <?= e($namaDepan) ?>
            </h1>
            <p class="mt-2 max-w-xl text-sm leading-relaxed text-white/65">
                Ringkasan aktivitas tugas akhir Anda di <?= e($institution) ?>.
            </p>
            <div class="mt-5 flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-[11px] font-semibold text-white backdrop-blur">
                    <i data-lucide="shield-check" class="h-3.5 w-3.5 text-accent-300"></i>
                    <?= e($roleName) ?>
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-full border border-white/10 bg-white/[0.06] px-3 py-1 text-[11px] font-medium text-white/70">
                    <i data-lucide="scan-eye" class="h-3.5 w-3.5 text-white/50"></i>
                    <?= e($cakupan) ?>
                </span>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="<?= e(url('/profil')) ?>"
               class="ui-btn border border-white/15 bg-white/10 text-white backdrop-blur transition hover:bg-white/15">
                <i data-lucide="user-round" class="h-4 w-4"></i>
                Profil Saya
            </a>
            <?php if (can('users.manage')): ?>
                <a href="<?= e(url('/admin/pengguna/tambah')) ?>"
                   class="ui-btn bg-white text-navy-900 transition hover:bg-white/90">
                    <i data-lucide="user-plus" class="h-4 w-4"></i>
                    Tambah Pengguna
                </a>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php if ($catatanProfil !== null): ?>
    <div class="flex items-start gap-3 rounded-2xl border border-amber-500/25 bg-amber-500/10 px-4 py-3 text-sm text-amber-800 dark:text-amber-200">
        <i data-lucide="info" class="mt-0.5 h-5 w-5 flex-none"></i>
        <p><?= e($catatanProfil) ?></p>
    </div>
<?php endif; ?>

<?php if ($statistik !== []): ?>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <?php foreach ($statistik as $item): ?>
            <?php
            $label = (string) $item['label'];
            $nilai = (int) $item['nilai'];
            $ikon = (string) $item['ikon'];
            $warna = (string) $item['warna'];
            require APP_PATH . '/Views/components/stat-card.php';
            ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
    <section class="ui-card overflow-hidden xl:col-span-2">
        <div class="flex items-center justify-between gap-3 border-b border-[var(--sinta-border)] px-5 py-4">
            <div>
                <h2 class="ui-heading text-sm font-semibold"><?= e($daftarJudul) ?></h2>
                <p class="ui-muted mt-0.5 text-[11px]">Enam data terbaru pada cakupan Anda</p>
            </div>
            <span class="grid h-9 w-9 place-items-center rounded-xl bg-[var(--sinta-surface-muted)] ui-muted">
                <i data-lucide="list" class="h-4 w-4"></i>
            </span>
        </div>

        <?php if ($daftar === []): ?>
            <?php
            $icon = 'inbox';
            $title = 'Belum ada data';
            $description = 'Data akan tampil di sini setelah aktivitas pertama tercatat.';
            $actionLabel = null;
            $actionHref = null;
            require APP_PATH . '/Views/components/empty-state.php';
            ?>
        <?php else: ?>
            <div class="ui-table-wrap">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <th scope="col">Judul</th>
                            <th scope="col">Keterangan</th>
                            <th scope="col">Status</th>
                            <th scope="col">Tanggal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftar as $baris): ?>
                            <tr>
                                <td class="max-w-[18rem]">
                                    <p class="ui-heading truncate text-[13px] font-semibold"><?= e($baris['judul']) ?></p>
                                </td>
                                <td class="max-w-[16rem]">
                                    <p class="ui-muted truncate text-[11px]"><?= e($baris['meta']) ?></p>
                                </td>
                                <td>
                                    <span class="<?= e(status_badge_class((string) $baris['status'])) ?>">
                                        <?= e(status_label((string) $baris['status'])) ?>
                                    </span>
                                </td>
                                <td class="whitespace-nowrap">
                                    <span class="ui-muted text-[11px]"><?= e(tanggal_indo((string) $baris['tanggal'])) ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <div class="space-y-4">
        <section class="ui-card overflow-hidden">
            <div class="flex items-center justify-between border-b border-[var(--sinta-border)] px-5 py-4">
                <div>
                    <h2 class="ui-heading text-sm font-semibold">Notifikasi</h2>
                    <p class="ui-muted mt-0.5 text-[11px]">Pembaruan terakhir</p>
                </div>
                <i data-lucide="bell" class="h-4 w-4 ui-muted"></i>
            </div>

            <?php if ($notifikasi === []): ?>
                <?php
                $icon = 'bell-off';
                $title = 'Belum ada notifikasi';
                $description = 'Pemberitahuan proses tugas akhir akan muncul di sini.';
                $actionLabel = null;
                $actionHref = null;
                require APP_PATH . '/Views/components/empty-state.php';
                ?>
            <?php else: ?>
                <ul class="divide-y divide-[var(--sinta-border)]">
                    <?php foreach ($notifikasi as $notif): ?>
                        <li class="px-5 py-3.5">
                            <div class="flex gap-3">
                                <span class="mt-1.5 h-1.5 w-1.5 flex-none rounded-full <?= $notif['dibaca_at'] === null ? 'bg-accent-500' : 'bg-[var(--sinta-border)]' ?>"></span>
                                <div class="min-w-0">
                                    <p class="ui-heading truncate text-xs font-semibold"><?= e($notif['judul']) ?></p>
                                    <p class="ui-muted mt-0.5 line-clamp-2 text-[11px] leading-relaxed"><?= e($notif['pesan']) ?></p>
                                    <p class="ui-muted mt-1 text-[10px]"><?= e(tanggal_indo((string) $notif['created_at'], true)) ?></p>
                                </div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <?php if (can('master-data.manage')): ?>
            <section class="ui-card p-5">
                <h2 class="ui-heading text-sm font-semibold">Akses cepat admin</h2>
                <p class="ui-muted mt-1 text-xs leading-relaxed">
                    Kelola struktur akademik dan akun pengguna sebelum modul tugas akhir dibuka.
                </p>
                <div class="mt-4 space-y-2">
                    <a href="<?= e(url('/admin/fakultas')) ?>" class="ui-nav border border-[var(--sinta-border)]">
                        <i data-lucide="building-2" class="h-4 w-4"></i>
                        <span class="flex-1">Fakultas</span>
                        <i data-lucide="arrow-up-right" class="h-3.5 w-3.5"></i>
                    </a>
                    <a href="<?= e(url('/admin/program-studi')) ?>" class="ui-nav border border-[var(--sinta-border)]">
                        <i data-lucide="school" class="h-4 w-4"></i>
                        <span class="flex-1">Program Studi</span>
                        <i data-lucide="arrow-up-right" class="h-3.5 w-3.5"></i>
                    </a>
                    <a href="<?= e(url('/admin/pengguna')) ?>" class="ui-nav border border-[var(--sinta-border)]">
                        <i data-lucide="users-round" class="h-4 w-4"></i>
                        <span class="flex-1">Pengguna</span>
                        <i data-lucide="arrow-up-right" class="h-3.5 w-3.5"></i>
                    </a>
                </div>
            </section>
        <?php else: ?>
            <section class="ui-card p-5">
                <div class="flex items-center gap-2">
                    <span class="grid h-8 w-8 place-items-center rounded-lg bg-accent-500/10 text-accent-600 dark:text-accent-300">
                        <i data-lucide="workflow" class="h-4 w-4"></i>
                    </span>
                    <h2 class="ui-heading text-sm font-semibold">Tahap pengembangan</h2>
                </div>
                <p class="ui-muted mt-3 text-xs leading-relaxed">
                    Fondasi autentikasi, RBAC, dan design system telah aktif. Modul pengajuan judul,
                    bimbingan, sidang, penilaian, revisi, dan arsip akan ditambahkan bertahap
                    menggunakan struktur yang sama.
                </p>
            </section>
        <?php endif; ?>
    </div>
</div>
