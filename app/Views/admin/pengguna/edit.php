<?php

declare(strict_types=1);

/** @var array<string, mixed> $user */
/** @var array<string, mixed>|null $mahasiswa */
/** @var array<string, mixed>|null $dosen */
/** @var string $roleSlug */

$roleLabels = [
    'admin' => 'Administrator',
    'mahasiswa' => 'Mahasiswa',
    'dosen' => 'Dosen',
    'kaprodi' => 'Kepala Program Studi',
    'dekan' => 'Dekan',
];
$field = static function (string $name): string {
    return 'ui-input' . (has_error($name) ? ' border-rose-400' : '');
};
?>
<div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <a href="<?= e(url('/admin/pengguna')) ?>" class="inline-flex items-center gap-1.5 text-xs font-medium ui-muted transition hover:text-accent-600">
            <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
            Kembali ke daftar pengguna
        </a>
        <h1 class="ui-heading mt-2 text-2xl font-semibold tracking-tight">Ubah Pengguna</h1>
        <p class="ui-muted mt-1 text-sm">Perbarui email dan kata sandi akun.</p>
    </div>
</div>

<form method="post" action="<?= e(url('/admin/pengguna/' . $user['id'])) ?>" class="space-y-6">
    <?= csrf_field() ?>

    <section class="ui-card overflow-hidden">
        <div class="border-b border-[var(--sinta-border)] px-5 py-4">
            <h2 class="ui-heading text-sm font-semibold">Identitas pengguna</h2>
            <p class="ui-muted mt-0.5 text-xs">
                Mengikuti master data mahasiswa atau dosen dan tidak dapat diubah melalui formulir ini.
            </p>
        </div>
        <dl class="grid gap-4 px-5 py-5 text-sm sm:grid-cols-2">
            <div>
                <dt class="ui-muted text-xs">Nama lengkap</dt>
                <dd class="ui-heading mt-1 font-semibold"><?= e($user['nama']) ?></dd>
            </div>
            <div>
                <dt class="ui-muted text-xs">Role</dt>
                <dd class="mt-1"><span class="ui-badge ui-badge-navy"><?= e($roleLabels[$roleSlug] ?? ucfirst($roleSlug)) ?></span></dd>
            </div>
            <?php if ($mahasiswa !== null): ?>
                <div>
                    <dt class="ui-muted text-xs">NIM</dt>
                    <dd class="ui-heading mt-1 font-semibold"><?= e($mahasiswa['nim'] ?? '-') ?></dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="ui-muted text-xs">Program studi</dt>
                    <dd class="ui-heading mt-1 font-semibold">
                        <?= e(trim((string) ($mahasiswa['prodi_nama'] ?? '') . (!empty($mahasiswa['fakultas_nama']) ? ' · ' . $mahasiswa['fakultas_nama'] : '')) ?: '-') ?>
                    </dd>
                </div>
            <?php elseif ($dosen !== null): ?>
                <div>
                    <dt class="ui-muted text-xs">NIDN</dt>
                    <dd class="ui-heading mt-1 font-semibold"><?= e($dosen['nidn'] ?? '-') ?></dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="ui-muted text-xs">Program studi</dt>
                    <dd class="ui-heading mt-1 font-semibold">
                        <?= e(trim((string) ($dosen['prodi_nama'] ?? '') . (!empty($dosen['fakultas_nama']) ? ' · ' . $dosen['fakultas_nama'] : '')) ?: '-') ?>
                    </dd>
                </div>
            <?php endif; ?>
        </dl>
    </section>

    <section class="ui-card overflow-hidden">
        <div class="border-b border-[var(--sinta-border)] px-5 py-4">
            <h2 class="ui-heading text-sm font-semibold">Informasi akun</h2>
            <p class="ui-muted mt-0.5 text-xs">Data yang dapat diubah untuk masuk ke sistem.</p>
        </div>
        <div class="grid gap-4 px-5 py-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="email" class="ui-label">Email</label>
                <input id="email" name="email" type="email" required maxlength="150"
                       value="<?= e(old('email', $user['email'])) ?>" placeholder="nama@alkhairiyah.ac.id"
                       class="<?= e($field('email')) ?>">
                <?php if (has_error('email')): ?><p class="ui-error"><?= e(form_error('email')) ?></p><?php endif; ?>
            </div>

            <div>
                <label for="password" class="ui-label">Kata sandi baru</label>
                <div class="relative">
                    <input id="password" name="password" type="password" minlength="8" maxlength="72"
                           placeholder="Kosongkan bila tidak diubah"
                           class="<?= e($field('password') . ' pr-10') ?>">
                    <button type="button" data-toggle-password="password"
                            class="absolute inset-y-0 right-0 grid w-10 place-items-center ui-muted transition hover:text-accent-600"
                            aria-label="Tampilkan kata sandi">
                        <i data-lucide="eye" class="h-4 w-4"></i>
                    </button>
                </div>
                <?php if (has_error('password')): ?><p class="ui-error"><?= e(form_error('password')) ?></p><?php endif; ?>
            </div>

            <div>
                <label for="password_confirmation" class="ui-label">Ulangi kata sandi baru</label>
                <div class="relative">
                    <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" maxlength="72"
                           placeholder="Ulangi kata sandi" class="ui-input pr-10">
                    <button type="button" data-toggle-password="password_confirmation"
                            class="absolute inset-y-0 right-0 grid w-10 place-items-center ui-muted transition hover:text-accent-600"
                            aria-label="Tampilkan kata sandi">
                        <i data-lucide="eye" class="h-4 w-4"></i>
                    </button>
                </div>
            </div>
        </div>
    </section>

    <div class="flex items-center justify-end gap-2">
        <a href="<?= e(url('/admin/pengguna')) ?>" class="ui-btn ui-btn-secondary">Batal</a>
        <button type="submit" class="ui-btn ui-btn-primary">
            <i data-lucide="save" class="h-4 w-4"></i>
            Simpan Perubahan
        </button>
    </div>
</form>
