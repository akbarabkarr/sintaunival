<?php

declare(strict_types=1);

/** @var array<int, array<string, mixed>> $dosen */
/** @var array<int, array<string, mixed>> $programStudi */
/** @var string $q */
/** @var int $prodi */
/** @var string $status */

$deskripsi = 'Profil dosen, jabatan akademik, dan beban penugasan pembimbing maupun penguji.';
$aksiHref = url('/admin/dosen/tambah');
$aksiLabel = 'Tambah Dosen';
require APP_PATH . '/Views/components/page-header.php';
?>
<form method="get" action="<?= e(url('/admin/dosen')) ?>" class="ui-card grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="relative lg:col-span-2">
        <span class="pointer-events-none absolute inset-y-0 left-0 grid w-10 place-items-center ui-muted">
            <i data-lucide="search" class="h-4 w-4"></i>
        </span>
        <input type="search" name="q" value="<?= e($q) ?>" maxlength="100"
               placeholder="Cari nama, NIDN, atau email"
               class="ui-input !pl-10">
    </div>
    <select name="prodi" class="ui-select">
        <option value="0">Semua program studi</option>
        <?php foreach ($programStudi as $item): ?>
            <option value="<?= e((string) $item['id']) ?>" <?= $prodi === (int) $item['id'] ? 'selected' : '' ?>>
                <?= e($item['jenjang'] . ' ' . $item['nama']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <div class="flex items-center gap-2">
        <select name="status" class="ui-select">
            <option value="">Semua status</option>
            <option value="aktif" <?= $status === 'aktif' ? 'selected' : '' ?>>Aktif</option>
            <option value="nonaktif" <?= $status === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
        </select>
        <button type="submit" class="ui-btn ui-btn-secondary flex-none">Terapkan</button>
    </div>
</form>

<div class="flex items-center justify-between gap-3">
    <p class="ui-muted text-xs"><?= e((string) count($dosen)) ?> dosen ditampilkan</p>
    <?php if ($q !== '' || $prodi > 0 || $status !== ''): ?>
        <a href="<?= e(url('/admin/dosen')) ?>" class="text-xs font-medium ui-link">Reset filter</a>
    <?php endif; ?>
</div>

<div class="ui-card overflow-hidden">
    <?php if ($dosen === []): ?>
        <?php $icon = 'user-check'; $title = 'Belum ada data dosen'; $description = 'Tambahkan profil dosen atau ubah filter pencarian.'; $actionLabel = 'Tambah Dosen'; $actionHref = url('/admin/dosen/tambah'); include APP_PATH . '/Views/components/empty-state.php'; ?>
    <?php else: ?>
        <div class="ui-table-wrap">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th scope="col">Dosen</th>
                        <th scope="col">NIDN</th>
                        <th scope="col">Program Studi</th>
                        <th scope="col">Role</th>
                        <th scope="col">Penugasan</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dosen as $row): ?>
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <span class="grid h-9 w-9 flex-none place-items-center rounded-lg bg-violet-500/10 text-[11px] font-bold text-violet-700 dark:text-violet-300">
                                        <?= e(initials((string) $row['nama'])) ?>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="ui-heading truncate text-xs font-semibold"><?= e($row['nama']) ?></p>
                                        <p class="ui-muted truncate text-[10px]"><?= e($row['email']) ?></p>
                                    </div>
                                </div>
                            </td>
                            <td class="whitespace-nowrap">
                                <p class="ui-text font-mono text-[11px]"><?= e($row['nidn'] ?? '—') ?></p>
                                <p class="ui-muted text-[10px]"><?= e($row['jabatan_akademik'] ?? 'Jabatan belum diisi') ?></p>
                            </td>
                            <td>
                                <p class="ui-text text-xs"><?= e($row['prodi_nama']) ?></p>
                                <p class="ui-muted text-[10px]"><?= e($row['jenjang']) ?> · <?= e($row['fakultas_nama']) ?></p>
                            </td>
                            <td>
                                <div class="flex flex-wrap gap-1">
                                    <?php foreach (array_filter(array_map('trim', explode(',', (string) ($row['role_nama'] ?? '')))) as $role): ?>
                                        <span class="ui-badge ui-badge-neutral"><?= e($role) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            </td>
                            <td class="whitespace-nowrap">
                                <p class="ui-text text-xs"><?= e((string) $row['jumlah_bimbingan']) ?> bimbingan</p>
                                <p class="ui-muted text-[10px]"><?= e((string) $row['jumlah_pengujian']) ?> pengujian</p>
                            </td>
                            <td>
                                <span class="<?= e(status_badge_class((int) $row['is_active'] === 1 ? 'aktif' : 'nonaktif')) ?>">
                                    <?= (int) $row['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                                </span>
                                <p class="ui-muted mt-1 text-[10px]"><?= (int) $row['is_active'] === 1 ? 'Akun aktif' : 'Akun nonaktif' ?></p>
                            </td>
                            <td>
                                <div class="flex items-center justify-end gap-2">
                                    <a href="<?= e(url('/admin/dosen/' . $row['id'] . '/edit')) ?>" class="ui-btn ui-btn-secondary ui-btn-sm">
                                        <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                        Ubah
                                    </a>
                                    <form method="post"
                                          action="<?= e(url('/admin/dosen/' . $row['id'] . '/hapus')) ?>"
                                          data-confirm="Hapus dosen <?= e($row['nama']) ?>? Tindakan ini menghapus akun pengguna terkait."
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
