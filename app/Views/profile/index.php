<?php

declare(strict_types=1);

/** @var array<string, mixed>|null $dosen */
/** @var array<string, mixed>|null $mahasiswa */
/** @var array<string, mixed>|null $currentUser */

$currentUser = $currentUser ?? current_user();
$nama = (string) ($currentUser['nama'] ?? 'Pengguna');
$email = (string) ($currentUser['email'] ?? '');
$statusAktif = (int) ($currentUser['is_active'] ?? 1) === 1;
$roleNames = array_map(
    static fn (array $role): string => (string) $role['nama'],
    $currentUser['roles'] ?? []
);

$deskripsi = 'Kelola data akun, keamanan, dan informasi profil akademik Anda.';
require APP_PATH . '/Views/components/page-header.php';
?>
<div class="grid grid-cols-1 gap-5 xl:grid-cols-3">
    <div class="space-y-5">
        <section class="ui-card overflow-hidden">
            <div class="h-24 bg-gradient-to-br from-navy-800 via-navy-700 to-navy-600"></div>
            <div class="-mt-8 px-5 pb-5">
                <span class="grid h-16 w-16 place-items-center rounded-2xl border-4 border-[var(--sinta-surface)] bg-gradient-to-br from-navy-800 to-navy-600 text-lg font-bold text-white shadow-lg">
                    <?= e(initials($nama)) ?>
                </span>
                <h2 class="ui-heading mt-3 text-lg font-bold"><?= e($nama) ?></h2>
                <p class="ui-muted text-xs"><?= e($email) ?></p>

                <div class="mt-3 flex flex-wrap gap-1.5">
                    <?php foreach ($roleNames as $roleName): ?>
                        <span class="ui-badge ui-badge-accent"><?= e($roleName) ?></span>
                    <?php endforeach; ?>
                    <span class="<?= e(status_badge_class($statusAktif ? 'aktif' : 'nonaktif')) ?>">
                        <?= $statusAktif ? 'Aktif' : 'Nonaktif' ?>
                    </span>
                </div>

                <dl class="mt-5 space-y-3 border-t border-[var(--sinta-border)] pt-4 text-xs">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="ui-muted">Terakhir masuk</dt>
                        <dd class="ui-heading font-semibold">
                            <?= $currentUser['last_login_at'] !== null ? e(tanggal_indo((string) $currentUser['last_login_at'], true)) : 'Belum pernah' ?>
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="ui-muted">Terdaftar</dt>
                        <dd class="ui-heading font-semibold"><?= e(tanggal_indo((string) ($currentUser['created_at'] ?? ''))) ?></dd>
                    </div>
                </dl>
            </div>
        </section>

        <?php if ($mahasiswa !== null): ?>
            <section class="ui-card p-5">
                <div class="flex items-center gap-2">
                    <span class="grid h-8 w-8 place-items-center rounded-lg bg-accent-500/10 text-accent-600 dark:text-accent-300">
                        <i data-lucide="graduation-cap" class="h-4 w-4"></i>
                    </span>
                    <h2 class="ui-heading text-sm font-semibold">Data Mahasiswa</h2>
                </div>
                <dl class="mt-4 space-y-3 text-xs">
                    <div class="flex justify-between gap-3"><dt class="ui-muted">NIM</dt><dd class="ui-heading font-semibold"><?= e($mahasiswa['nim']) ?></dd></div>
                    <div class="flex justify-between gap-3"><dt class="ui-muted">Program Studi</dt><dd class="ui-heading text-right font-semibold"><?= e($mahasiswa['prodi_nama']) ?></dd></div>
                    <div class="flex justify-between gap-3"><dt class="ui-muted">Fakultas</dt><dd class="ui-heading text-right font-semibold"><?= e($mahasiswa['fakultas_nama']) ?></dd></div>
                    <div class="flex justify-between gap-3"><dt class="ui-muted">Angkatan</dt><dd class="ui-heading font-semibold"><?= e((string) $mahasiswa['angkatan']) ?></dd></div>
                </dl>
            </section>
        <?php endif; ?>

        <?php if ($dosen !== null): ?>
            <section class="ui-card p-5">
                <div class="flex items-center gap-2">
                    <span class="grid h-8 w-8 place-items-center rounded-lg bg-accent-500/10 text-accent-600 dark:text-accent-300">
                        <i data-lucide="user-check" class="h-4 w-4"></i>
                    </span>
                    <h2 class="ui-heading text-sm font-semibold">Data Dosen</h2>
                </div>
                <dl class="mt-4 space-y-3 text-xs">
                    <div class="flex justify-between gap-3"><dt class="ui-muted">NIDN</dt><dd class="ui-heading font-semibold"><?= e($dosen['nidn'] ?? '-') ?></dd></div>
                    <div class="flex justify-between gap-3"><dt class="ui-muted">Program Studi</dt><dd class="ui-heading text-right font-semibold"><?= e($dosen['prodi_nama']) ?></dd></div>
                    <div class="flex justify-between gap-3"><dt class="ui-muted">Fakultas</dt><dd class="ui-heading text-right font-semibold"><?= e($dosen['fakultas_nama']) ?></dd></div>
                    <div class="flex justify-between gap-3"><dt class="ui-muted">Jabatan</dt><dd class="ui-heading text-right font-semibold"><?= e($dosen['jabatan_akademik'] ?? '-') ?></dd></div>
                </dl>
            </section>
        <?php endif; ?>
    </div>

    <div class="space-y-5 xl:col-span-2">
        <section class="ui-card">
            <div class="border-b border-[var(--sinta-border)] px-5 py-4">
                <h2 class="ui-heading text-sm font-semibold">Informasi akun</h2>
                <p class="ui-muted mt-0.5 text-xs">Email digunakan untuk masuk dan komunikasi akademik. Nama mengikuti master data.</p>
            </div>
            <form method="post" action="<?= e(url('/profil')) ?>" class="space-y-4 px-5 py-5">
                <?= csrf_field() ?>
                <div>
                    <label for="email" class="ui-label">Email</label>
                    <input id="email" name="email" type="email" required maxlength="150"
                           value="<?= e(old('email', $email)) ?>"
                           aria-invalid="<?= has_error('email') ? 'true' : 'false' ?>"
                           class="ui-input">
                    <?php if (has_error('email')): ?><p class="ui-error"><?= e(form_error('email')) ?></p><?php endif; ?>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="ui-btn ui-btn-primary">
                        <i data-lucide="save" class="h-4 w-4"></i>
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </section>

        <section class="ui-card">
            <div class="border-b border-[var(--sinta-border)] px-5 py-4">
                <h2 class="ui-heading text-sm font-semibold">Keamanan akun</h2>
                <p class="ui-muted mt-0.5 text-xs">Gunakan kata sandi kuat yang tidak dipakai di layanan lain.</p>
            </div>
            <form method="post" action="<?= e(url('/profil/kata-sandi')) ?>" class="space-y-4 px-5 py-5">
                <?= csrf_field() ?>
                <div>
                    <label for="current_password" class="ui-label">Kata sandi saat ini</label>
                    <div class="relative">
                        <input id="current_password" name="current_password" type="password" required maxlength="255"
                               autocomplete="current-password" placeholder="Masukkan kata sandi saat ini"
                               aria-invalid="<?= has_error('current_password') ? 'true' : 'false' ?>"
                               class="ui-input !pr-11">
                        <button type="button" data-toggle-password="current_password"
                                class="absolute inset-y-0 right-0 grid w-11 place-items-center ui-muted transition hover:text-[var(--sinta-heading)]"
                                aria-label="Tampilkan kata sandi">
                            <i data-lucide="eye" class="h-4 w-4"></i>
                        </button>
                    </div>
                    <?php if (has_error('current_password')): ?><p class="ui-error"><?= e(form_error('current_password')) ?></p><?php endif; ?>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="password" class="ui-label">Kata sandi baru</label>
                        <div class="relative">
                            <input id="password" name="password" type="password" required minlength="8" maxlength="72"
                                   autocomplete="new-password" placeholder="Minimal 8 karakter"
                                   aria-invalid="<?= has_error('password') ? 'true' : 'false' ?>"
                                   class="ui-input !pr-11">
                            <button type="button" data-toggle-password="password"
                                    class="absolute inset-y-0 right-0 grid w-11 place-items-center ui-muted transition hover:text-[var(--sinta-heading)]"
                                    aria-label="Tampilkan kata sandi">
                                <i data-lucide="eye" class="h-4 w-4"></i>
                            </button>
                        </div>
                        <?php if (has_error('password')): ?><p class="ui-error"><?= e(form_error('password')) ?></p><?php endif; ?>
                    </div>
                    <div>
                        <label for="password_confirmation" class="ui-label">Ulangi kata sandi baru</label>
                        <div class="relative">
                            <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" maxlength="72"
                                   autocomplete="new-password" placeholder="Ulangi kata sandi baru"
                                   class="ui-input !pr-11">
                            <button type="button" data-toggle-password="password_confirmation"
                                    class="absolute inset-y-0 right-0 grid w-11 place-items-center ui-muted transition hover:text-[var(--sinta-heading)]"
                                    aria-label="Tampilkan kata sandi">
                                <i data-lucide="eye" class="h-4 w-4"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-between gap-3 rounded-xl border border-[var(--sinta-border)] bg-[var(--sinta-surface-muted)] px-4 py-3">
                    <p class="ui-muted text-[11px] leading-relaxed">
                        Session ID akan diperbarui otomatis setelah kata sandi diubah.
                    </p>
                    <button type="submit" class="ui-btn ui-btn-secondary flex-none">
                        <i data-lucide="key-round" class="h-4 w-4"></i>
                        Perbarui
                    </button>
                </div>
            </form>
        </section>
    </div>
</div>
