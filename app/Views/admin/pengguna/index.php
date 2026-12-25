<?php

declare(strict_types=1);

/** @var array<int, array<string, mixed>> $pengguna */
/** @var string $q */

$deskripsi = 'Akun admin, mahasiswa, dan dosen beserta statusnya.';
$aksiHref = url('/admin/pengguna/tambah');
$aksiLabel = 'Tambah Pengguna';
require APP_PATH . '/Views/components/page-header.php';
?>
<div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <form method="get" action="<?= e(url('/admin/pengguna')) ?>" class="flex w-full max-w-md items-center gap-2">
        <div class="relative flex-1">
            <span class="pointer-events-none absolute inset-y-0 left-0 grid w-10 place-items-center text-slate-400">
                <i data-lucide="search" class="h-4 w-4"></i>
            </span>
            <input type="search" name="q" value="<?= e($q) ?>" maxlength="100"
                   placeholder="Cari nama atau email"
                   class="ui-input !pl-10">
        </div>
        <button type="submit" class="ui-btn ui-btn-secondary">
            Cari
        </button>
        <?php if ($q !== ''): ?>
            <a href="<?= e(url('/admin/pengguna')) ?>" class="text-xs font-medium text-slate-400 transition hover:text-slate-600">Reset</a>
        <?php endif; ?>
    </form>
    <p class="text-xs text-slate-400"><?= e((string) count($pengguna)) ?> akun ditampilkan</p>
</div>

<div class="ui-card overflow-hidden">
    <?php if ($pengguna === []): ?>
        <div class="px-6 py-16 text-center">
            <span class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-slate-50 text-slate-300">
                <i data-lucide="users-round" class="h-6 w-6"></i>
            </span>
            <p class="mt-3 text-sm font-medium text-slate-600">Tidak ada pengguna</p>
            <p class="mt-1 text-xs text-slate-400">
                <?= $q !== '' ? 'Tidak ada akun yang cocok dengan pencarian.' : 'Tambahkan akun pertama untuk memulai.' ?>
            </p>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th scope="col">Pengguna</th>
                        <th scope="col">Role</th>
                        <th scope="col">Status</th>
                        <th scope="col">Terakhir masuk</th>
                        <th scope="col" class="px-5 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pengguna as $row): ?>
                        <?php
                        $aktif = (int) $row['is_active'] === 1;
                        $roleNama = $row['role_nama'] !== null && $row['role_nama'] !== ''
                            ? explode(', ', (string) $row['role_nama'])
                            : [];
                        ?>
                        <tr>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    <span class="grid h-9 w-9 flex-none place-items-center rounded-lg bg-slate-100 text-[11px] font-semibold text-slate-600">
                                        <?= e(initials((string) $row['nama'])) ?>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate font-medium text-slate-800"><?= e($row['nama']) ?></p>
                                        <p class="truncate text-xs text-slate-400"><?= e($row['email']) ?></p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex flex-wrap gap-1">
                                    <?php foreach ($roleNama as $role): ?>
                                        <span class="inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-medium text-slate-600">
                                            <?= e($role) ?>
                                        </span>
                                    <?php endforeach; ?>
                                    <?php if ($roleNama === []): ?>
                                        <span class="text-[10px] text-slate-400">Belum ada role</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="<?= e(status_badge_class($aktif ? 'aktif' : 'nonaktif')) ?>">
                                    <?= $aktif ? 'Aktif' : 'Nonaktif' ?>
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-xs text-slate-500">
                                <?= $row['last_login_at'] !== null ? e(tanggal_indo((string) $row['last_login_at'], true)) : 'Belum pernah' ?>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex flex-wrap items-center justify-end gap-2">
                                    <a href="<?= e(url('/admin/pengguna/' . $row['id'] . '/edit')) ?>"
                                       class="ui-btn ui-btn-secondary ui-btn-sm">
                                        <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                        Ubah
                                    </a>
                                    <form method="post"
                                          action="<?= e(url('/admin/pengguna/' . $row['id'] . '/status')) ?>"
                                          data-confirm="Ubah status akun <?= e($row['nama']) ?>?"
                                          class="inline-flex">
                                        <?= csrf_field() ?>
                                        <button type="submit"
                                                class="rounded-lg border px-2.5 py-1.5 text-[11px] font-medium transition <?= $aktif ? 'border-rose-200 text-rose-600 hover:bg-rose-50' : 'border-emerald-200 text-emerald-700 hover:bg-emerald-50' ?>">
                                            <?= $aktif ? 'Nonaktifkan' : 'Aktifkan' ?>
                                        </button>
                                    </form>
                                    <form method="post"
                                          action="<?= e(url('/admin/pengguna/' . $row['id'] . '/hapus')) ?>"
                                          data-confirm="Hapus pengguna <?= e($row['nama']) ?>? Profil terkait juga dihapus."
                                          class="inline-flex">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="ui-btn ui-btn-danger ui-btn-sm">
                                            <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
