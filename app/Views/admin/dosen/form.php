<?php

declare(strict_types=1);

/** @var array<string, mixed>|null $dosen */
/** @var array<string, mixed>|null $user */
/** @var string $roleSlug */
/** @var array<int, array<string, mixed>> $programStudi */

$edit = $dosen !== null;
$aksi = $edit ? '/admin/dosen/' . $dosen['id'] : '/admin/dosen';
$prodiTerpilih = (string) old('program_studi_id', (string) ($dosen['program_studi_id'] ?? ''));
$roleTerpilih = (string) old('role', $roleSlug);
$akunAktif = (string) old('is_active', (string) ($dosen['is_active'] ?? '1')) === '1';
?>
<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0">
        <a href="<?= e(url('/admin/dosen')) ?>" class="inline-flex items-center gap-1.5 text-xs font-medium ui-muted transition hover:text-accent-600">
            <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
            Kembali ke daftar dosen
        </a>
        <p class="ui-eyebrow mt-3">SINTA WEB</p>
        <h1 class="ui-heading mt-1 text-2xl font-bold tracking-tight"><?= e($edit ? 'Ubah Dosen' : 'Tambah Dosen') ?></h1>
        <p class="ui-muted mt-1 text-sm">Akun dosen, Kaprodi, dan Dekan dibuat bersama profil akademiknya.</p>
    </div>
</div>

<?php if ($programStudi === []): ?>
    <div class="flex items-start gap-3 rounded-2xl border border-amber-500/25 bg-amber-500/10 px-4 py-3 text-sm text-amber-800 dark:text-amber-200">
        <i data-lucide="info" class="mt-0.5 h-5 w-5 flex-none"></i>
        <p>
            Belum ada program studi aktif.
            <a href="<?= e(url('/admin/program-studi')) ?>" class="font-semibold underline underline-offset-2">Tambahkan program studi</a>
            sebelum membuat profil dosen.
        </p>
    </div>
<?php endif; ?>

<form method="post" action="<?= e(url($aksi)) ?>" class="space-y-6">
    <?= csrf_field() ?>

    <section class="ui-card overflow-hidden">
        <div class="border-b border-[var(--sinta-border)] px-6 py-4">
            <h2 class="ui-heading text-sm font-semibold">Akun pengguna</h2>
            <p class="ui-muted mt-0.5 text-xs">Kredensial masuk dan role akademik.</p>
        </div>
        <div class="grid gap-4 px-6 py-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="nama" class="ui-label">Nama lengkap</label>
                <input id="nama" name="nama" type="text" required maxlength="100"
                       value="<?= e(old('nama', $user['nama'] ?? '')) ?>" placeholder="Nama sesuai identitas resmi"
                       class="ui-input" <?= has_error('nama') ? 'aria-invalid="true"' : '' ?>>
                <?php if (has_error('nama')): ?><p class="ui-error"><?= e(form_error('nama')) ?></p><?php endif; ?>
            </div>

            <div>
                <label for="email" class="ui-label">Email</label>
                <input id="email" name="email" type="email" required maxlength="150"
                       value="<?= e(old('email', $user['email'] ?? '')) ?>" placeholder="nama@alkhairiyah.ac.id"
                       class="ui-input" <?= has_error('email') ? 'aria-invalid="true"' : '' ?>>
                <?php if (has_error('email')): ?><p class="ui-error"><?= e(form_error('email')) ?></p><?php endif; ?>
            </div>

            <div>
                <label for="role" class="ui-label">Role</label>
                <select id="role" name="role" required class="ui-select" <?= has_error('role') ? 'aria-invalid="true"' : '' ?>>
                    <option value="dosen" <?= $roleTerpilih === 'dosen' ? 'selected' : '' ?>>Dosen</option>
                    <option value="kaprodi" <?= $roleTerpilih === 'kaprodi' ? 'selected' : '' ?>>Kepala Program Studi (Kaprodi)</option>
                    <option value="dekan" <?= $roleTerpilih === 'dekan' ? 'selected' : '' ?>>Dekan</option>
                </select>
                <p class="ui-hint">Role menentukan dasbor dan kewenangan pada sistem.</p>
                <?php if (has_error('role')): ?><p class="ui-error"><?= e(form_error('role')) ?></p><?php endif; ?>
            </div>

            <div>
                <label for="password" class="ui-label"><?= $edit ? 'Kata sandi baru' : 'Kata sandi' ?></label>
                <div class="relative">
                    <input id="password" name="password" type="password" <?= $edit ? '' : 'required' ?> minlength="8" maxlength="72"
                           placeholder="<?= $edit ? 'Kosongkan bila tidak diubah' : 'Minimal 8 karakter' ?>"
                           class="ui-input pr-10" <?= has_error('password') ? 'aria-invalid="true"' : '' ?>>
                    <button type="button" data-toggle-password="password"
                            class="absolute inset-y-0 right-0 grid w-10 place-items-center ui-muted transition hover:text-accent-600"
                            aria-label="Tampilkan kata sandi">
                        <i data-lucide="eye" class="h-4 w-4"></i>
                    </button>
                </div>
                <?php if (has_error('password')): ?><p class="ui-error"><?= e(form_error('password')) ?></p><?php endif; ?>
            </div>

            <div>
                <label for="password_confirmation" class="ui-label">Ulangi kata sandi</label>
                <div class="relative">
                    <input id="password_confirmation" name="password_confirmation" type="password" <?= $edit ? '' : 'required' ?> minlength="8" maxlength="72"
                           placeholder="Ulangi kata sandi" class="ui-input pr-10">
                    <button type="button" data-toggle-password="password_confirmation"
                            class="absolute inset-y-0 right-0 grid w-10 place-items-center ui-muted transition hover:text-accent-600"
                            aria-label="Tampilkan kata sandi">
                        <i data-lucide="eye" class="h-4 w-4"></i>
                    </button>
                </div>
            </div>

            <?php if ($edit): ?>
                <div class="sm:col-span-2">
                    <label class="flex items-start gap-3 rounded-xl border border-[var(--sinta-border)] bg-[var(--sinta-surface-muted)] px-4 py-3">
                        <input type="checkbox" name="is_active" value="1" <?= $akunAktif ? 'checked' : '' ?>
                               class="mt-0.5 h-4 w-4 rounded border-[var(--sinta-border)] text-accent-600 focus:ring-accent-500">
                        <span>
                            <span class="ui-heading block text-sm font-medium">Akun dan profil aktif</span>
                            <span class="ui-muted block text-xs">Dosen nonaktif tidak tersedia pada penetapan pembimbing atau penguji.</span>
                        </span>
                    </label>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="ui-card overflow-hidden">
        <div class="border-b border-[var(--sinta-border)] px-6 py-4">
            <h2 class="ui-heading text-sm font-semibold">Profil dosen</h2>
            <p class="ui-muted mt-0.5 text-xs">Program studi asal dan identitas akademik.</p>
        </div>
        <div class="grid gap-4 px-6 py-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="program_studi_id" class="ui-label">Program studi</label>
                <select id="program_studi_id" name="program_studi_id" required class="ui-select" <?= has_error('program_studi_id') ? 'aria-invalid="true"' : '' ?>>
                    <option value="">Pilih program studi</option>
                    <?php foreach ($programStudi as $prodi): ?>
                        <option value="<?= e((string) $prodi['id']) ?>" <?= $prodiTerpilih === (string) $prodi['id'] ? 'selected' : '' ?>>
                            <?= e($prodi['jenjang'] . ' ' . $prodi['nama']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (has_error('program_studi_id')): ?><p class="ui-error"><?= e(form_error('program_studi_id')) ?></p><?php endif; ?>
            </div>

            <div>
                <label for="nidn" class="ui-label">NIDN</label>
                <input id="nidn" name="nidn" type="text" maxlength="20"
                       value="<?= e(old('nidn', $dosen['nidn'] ?? '')) ?>" placeholder="Nomor induk dosen nasional"
                       class="ui-input" <?= has_error('nidn') ? 'aria-invalid="true"' : '' ?>>
                <?php if (has_error('nidn')): ?><p class="ui-error"><?= e(form_error('nidn')) ?></p><?php endif; ?>
            </div>

            <div>
                <label for="jabatan_akademik" class="ui-label">Jabatan akademik</label>
                <input id="jabatan_akademik" name="jabatan_akademik" type="text" maxlength="50" list="jabatan-options"
                       value="<?= e(old('jabatan_akademik', $dosen['jabatan_akademik'] ?? '')) ?>" placeholder="Contoh: Lektor"
                       class="ui-input" <?= has_error('jabatan_akademik') ? 'aria-invalid="true"' : '' ?>>
                <datalist id="jabatan-options">
                    <option value="Asisten Ahli"></option>
                    <option value="Lektor"></option>
                    <option value="Lektor Kepala"></option>
                    <option value="Guru Besar"></option>
                </datalist>
                <?php if (has_error('jabatan_akademik')): ?><p class="ui-error"><?= e(form_error('jabatan_akademik')) ?></p><?php endif; ?>
            </div>
        </div>
    </section>

    <div class="flex items-center justify-end gap-2">
        <a href="<?= e(url('/admin/dosen')) ?>" class="ui-btn ui-btn-secondary">Batal</a>
        <button type="submit" <?= $programStudi === [] ? 'disabled' : '' ?> class="ui-btn ui-btn-primary">
            <i data-lucide="save" class="h-4 w-4"></i>
            Simpan
        </button>
    </div>
</form>
