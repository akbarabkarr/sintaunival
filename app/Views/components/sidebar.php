<?php

declare(strict_types=1);

/** @var array<string, mixed>|null $currentUser */
$currentUser = $currentUser ?? current_user();
$role = primary_role();
$roleName = role_label($role);
$appName = (string) config('app.name', 'SINTA WEB');
$institution = (string) config('app.institution', 'Universitas Al-Khairiyah');

$groups = [];

$groups[] = [
    'label' => 'Umum',
    'items' => [
        ['label' => 'Dashboard', 'href' => url('/dashboard'), 'icon' => 'layout-dashboard', 'active' => current_path() === '/dashboard'],
        ['label' => 'Notifikasi', 'href' => url('/notifikasi'), 'icon' => 'bell', 'active' => str_starts_with(current_path(), '/notifikasi')],
        ['label' => 'Profil Saya', 'href' => url('/profil'), 'icon' => 'user-round', 'active' => current_path() === '/profil'],
    ],
];

if (can('users.manage')) {
    $groups[] = [
        'label' => 'Data Akademik',
        'items' => [
            ['label' => 'Mahasiswa', 'href' => url('/admin/mahasiswa'), 'icon' => 'graduation-cap', 'active' => str_starts_with(current_path(), '/admin/mahasiswa')],
            ['label' => 'Dosen', 'href' => url('/admin/dosen'), 'icon' => 'user-check', 'active' => str_starts_with(current_path(), '/admin/dosen')],
            ['label' => 'Pengguna', 'href' => url('/admin/pengguna'), 'icon' => 'users-round', 'active' => str_starts_with(current_path(), '/admin/pengguna')],
        ],
    ];
}

if (can('laporan.view')) {
    $groups[] = [
        'label' => 'Laporan',
        'items' => [
            ['label' => 'Laporan Akademik', 'href' => url('/tugas-akhir/laporan'), 'icon' => 'chart-no-axes-combined', 'active' => str_starts_with(current_path(), '/tugas-akhir/laporan')],
        ],
    ];
}

if (can('master-data.manage')) {
    $groups[] = [
        'label' => 'Data Master',
        'items' => [
            ['label' => 'Fakultas', 'href' => url('/admin/fakultas'), 'icon' => 'building-2', 'active' => str_starts_with(current_path(), '/admin/fakultas')],
            ['label' => 'Program Studi', 'href' => url('/admin/program-studi'), 'icon' => 'school', 'active' => str_starts_with(current_path(), '/admin/program-studi')],
            ['label' => 'Tahun Akademik', 'href' => url('/admin/tahun-akademik'), 'icon' => 'calendar-range', 'active' => str_starts_with(current_path(), '/admin/tahun-akademik')],
            ['label' => 'Periode Akademik', 'href' => url('/admin/periode-akademik'), 'icon' => 'calendar-clock', 'active' => str_starts_with(current_path(), '/admin/periode-akademik')],
            ['label' => 'Komponen Penilaian', 'href' => url('/admin/komponen-penilaian'), 'icon' => 'list-checks', 'active' => str_starts_with(current_path(), '/admin/komponen-penilaian')],
            ['label' => 'Pengaturan TA', 'href' => url('/admin/pengaturan-tugas-akhir'), 'icon' => 'settings-2', 'active' => str_starts_with(current_path(), '/admin/pengaturan-tugas-akhir')],
        ],
    ];
}

$ruangKerja = [];

if (has_role('mahasiswa')) {
    $ruangKerja = [
        ['label' => 'Pengajuan Judul', 'href' => url('/tugas-akhir/pengajuan'), 'icon' => 'file-text', 'active' => str_starts_with(current_path(), '/tugas-akhir/pengajuan')],
        ['label' => 'Bimbingan', 'href' => url('/tugas-akhir/bimbingan'), 'icon' => 'messages-square', 'active' => str_starts_with(current_path(), '/tugas-akhir/bimbingan')],
        ['label' => 'Pendaftaran Sidang', 'href' => url('/tugas-akhir/sidang'), 'icon' => 'calendar-days', 'active' => str_starts_with(current_path(), '/tugas-akhir/sidang')],
        ['label' => 'Revisi', 'href' => url('/tugas-akhir/revisi'), 'icon' => 'file-pen-line', 'active' => str_starts_with(current_path(), '/tugas-akhir/revisi')],
        ['label' => 'Dokumen Akhir', 'href' => url('/tugas-akhir/dokumen-akhir'), 'icon' => 'file-archive', 'active' => str_starts_with(current_path(), '/tugas-akhir/dokumen-akhir')],
    ];
} elseif (has_role('dekan')) {
    $ruangKerja = [
        ['label' => 'Verifikasi Pengajuan', 'href' => url('/tugas-akhir/verifikasi'), 'icon' => 'file-check-2', 'active' => str_starts_with(current_path(), '/tugas-akhir/verifikasi')],
        ['label' => 'Verifikasi Dokumen', 'href' => url('/tugas-akhir/verifikasi-dokumen'), 'icon' => 'file-check', 'active' => str_starts_with(current_path(), '/tugas-akhir/verifikasi-dokumen')],
        ['label' => 'Revisi', 'href' => url('/tugas-akhir/revisi'), 'icon' => 'file-pen-line', 'active' => str_starts_with(current_path(), '/tugas-akhir/revisi')],
        ['label' => 'Arsip TA', 'href' => url('/tugas-akhir/arsip'), 'icon' => 'archive', 'active' => str_starts_with(current_path(), '/tugas-akhir/arsip')],
        ['label' => 'Monitoring Fakultas', 'href' => url('/tugas-akhir/monitoring'), 'icon' => 'clipboard-check', 'active' => str_starts_with(current_path(), '/tugas-akhir/monitoring')],
        ['label' => 'Pembimbingan Saya', 'href' => url('/tugas-akhir/pembimbingan'), 'icon' => 'book-open', 'active' => str_starts_with(current_path(), '/tugas-akhir/pembimbingan')],
    ];
} elseif (has_role('kaprodi')) {
    $ruangKerja = [
        ['label' => 'Verifikasi Pengajuan', 'href' => url('/tugas-akhir/verifikasi'), 'icon' => 'file-check-2', 'active' => str_starts_with(current_path(), '/tugas-akhir/verifikasi')],
        ['label' => 'Verifikasi Dokumen', 'href' => url('/tugas-akhir/verifikasi-dokumen'), 'icon' => 'file-check', 'active' => str_starts_with(current_path(), '/tugas-akhir/verifikasi-dokumen')],
        ['label' => 'Revisi', 'href' => url('/tugas-akhir/revisi'), 'icon' => 'file-pen-line', 'active' => str_starts_with(current_path(), '/tugas-akhir/revisi')],
        ['label' => 'Arsip TA', 'href' => url('/tugas-akhir/arsip'), 'icon' => 'archive', 'active' => str_starts_with(current_path(), '/tugas-akhir/arsip')],
        ['label' => 'Manajemen Sidang', 'href' => url('/tugas-akhir/sidang/manajemen'), 'icon' => 'calendar-cog', 'active' => str_starts_with(current_path(), '/tugas-akhir/sidang/manajemen')],
        ['label' => 'Monitoring Prodi', 'href' => url('/tugas-akhir/monitoring'), 'icon' => 'clipboard-check', 'active' => str_starts_with(current_path(), '/tugas-akhir/monitoring')],
        ['label' => 'Pembimbingan Saya', 'href' => url('/tugas-akhir/pembimbingan'), 'icon' => 'book-open', 'active' => str_starts_with(current_path(), '/tugas-akhir/pembimbingan')],
    ];
} elseif (has_role('dosen')) {
    $ruangKerja = [
        ['label' => 'Pembimbingan', 'href' => url('/tugas-akhir/pembimbingan'), 'icon' => 'book-open', 'active' => str_starts_with(current_path(), '/tugas-akhir/pembimbingan')],
        ['label' => 'Jadwal Sidang', 'href' => url('/tugas-akhir/pengajuan-sidang'), 'icon' => 'calendar-days', 'active' => str_starts_with(current_path(), '/tugas-akhir/pengajuan-sidang')],
        ['label' => 'Revisi', 'href' => url('/tugas-akhir/revisi'), 'icon' => 'file-pen-line', 'active' => str_starts_with(current_path(), '/tugas-akhir/revisi')],
        ['label' => 'Arsip TA', 'href' => url('/tugas-akhir/arsip'), 'icon' => 'archive', 'active' => str_starts_with(current_path(), '/tugas-akhir/arsip')],
    ];
}
?>
<aside id="app-sidebar"
       data-sidebar-panel
       class="ui-sidebar-panel fixed inset-y-0 left-0 z-50 flex w-[19rem] -translate-x-full flex-col"
       aria-label="Navigasi utama"
       aria-hidden="true">
    <div class="flex flex-none items-center justify-between gap-3 border-b border-[var(--sinta-border)] px-5 py-4">
        <a href="<?= e(url('/dashboard')) ?>" class="flex min-w-0 items-center gap-3">
            <span class="grid h-10 w-10 flex-none place-items-center rounded-xl bg-gradient-to-br from-navy-800 to-navy-600 text-xs font-bold tracking-tight text-white shadow-lg shadow-navy-900/20">
                SW
            </span>
            <span class="min-w-0">
                <span class="ui-heading block truncate text-sm font-bold"><?= e($appName) ?></span>
                <span class="ui-muted block truncate text-[10px]"><?= e($institution) ?></span>
            </span>
        </a>
        <button type="button"
                data-sidebar-close
                class="ui-btn ui-btn-ghost ui-btn-icon"
                aria-label="Tutup navigasi">
            <i data-lucide="x" class="h-4.5 w-4.5"></i>
        </button>
    </div>

    <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-5">
        <?php foreach ($groups as $group): ?>
            <div class="space-y-1">
                <p class="ui-nav-group-label"><?= e($group['label']) ?></p>
                <?php foreach ($group['items'] as $item): ?>
                    <a href="<?= e($item['href']) ?>"
                       class="ui-nav"
                       <?= $item['active'] ? 'aria-current="page"' : '' ?>>
                        <i data-lucide="<?= e($item['icon']) ?>" class="h-4 w-4"></i>
                        <?= e($item['label']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>

        <?php if ($ruangKerja !== []): ?>
            <div class="space-y-1">
                <p class="ui-nav-group-label">Ruang Kerja <?= e($roleName) ?></p>
                <?php foreach ($ruangKerja as $item): ?>
                    <a href="<?= e($item['href']) ?>" class="ui-nav">
                        <i data-lucide="<?= e($item['icon']) ?>" class="h-4 w-4"></i>
                        <?= e($item['label']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </nav>
</aside>
