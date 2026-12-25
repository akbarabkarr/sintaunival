<?php

declare(strict_types=1);

/** @var array<string, mixed>|null $mahasiswa */
/** @var array<string, mixed>|null $user */
/** @var array<int, array<string, mixed>> $programStudi */

$edit = $mahasiswa !== null;
$aksi = $edit ? '/admin/mahasiswa/' . $mahasiswa['id'] : '/admin/mahasiswa';
$prodiTerpilih = (string) old('program_studi_id', (string) ($mahasiswa['program_studi_id'] ?? ''));
$statusTerpilih = (string) old('status', (string) ($mahasiswa['status'] ?? 'aktif'));
$akunAktif = (string) old('is_active', (string) ($user['is_active'] ?? '1')) === '1';
?>
<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0">
        <a href="<?= e(url('/admin/mahasiswa')) ?>" class="inline-flex items-center gap-1.5 text-xs font-medium ui-muted transition hover:text-accent-600">
            <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
            Kembali ke daftar mahasiswa
        </a>
        <p class="ui-eyebrow mt-3">SINTA WEB</p>
        <h1 class="ui-heading mt-1 text-2xl font-bold tracking-tight"><?= e($edit ? 'Ubah Mahasiswa' : 'Tambah Mahasiswa') ?></h1>
        <p class="ui-muted mt-1 text-sm">Akun dan profil mahasiswa dibuat dalam satu proses.</p>
    </div>
</div>

<?php if ($programStudi === []): ?>
    <div class="flex items-start gap-3 rounded-2xl border border-amber-500/25 bg-amber-500/10 px-4 py-3 text-sm text-amber-800 dark:text-amber-200">
        <i data-lucide="info" class="mt-0.5 h-5 w-5 flex-none"></i>
        <p>
            Belum ada program studi aktif.
            <a href="<?= e(url('/admin/program-studi')) ?>" class="font-semibold underline underline-offset-2">Tambahkan program studi</a>
            sebelum membuat profil mahasiswa.
        </p>
    </div>
<?php endif; ?>

<form method="post" action="<?= e(url($aksi)) ?>" class="space-y-6">
    <?= csrf_field() ?>

    <section class="ui-card overflow-hidden">
        <div class="border-b border-[var(--sinta-border)] px-6 py-4">
            <h2 class="ui-heading text-sm font-semibold">Akun pengguna</h2>
            <p class="ui-muted mt-0.5 text-xs">Kredensial untuk masuk ke sistem.</p>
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
                            <span class="ui-heading block text-sm font-medium">Akun aktif</span>
                            <span class="ui-muted block text-xs">Akun nonaktif tidak dapat masuk ke sistem.</span>
                        </span>
                    </label>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="ui-card overflow-hidden">
        <div class="border-b border-[var(--sinta-border)] px-6 py-4">
            <h2 class="ui-heading text-sm font-semibold">Profil mahasiswa</h2>
            <p class="ui-muted mt-0.5 text-xs">Data akademik dan kontak mahasiswa.</p>
        </div>
        <div class="grid gap-4 px-6 py-5 sm:grid-cols-2">
            <div>
                <label for="nim" class="ui-label">NIM</label>
                <input id="nim" name="nim" type="text" required maxlength="20"
                       value="<?= e(old('nim', $mahasiswa['nim'] ?? '')) ?>" placeholder="Nomor induk mahasiswa"
                       class="ui-input" <?= has_error('nim') ? 'aria-invalid="true"' : '' ?>>
                <?php if (has_error('nim')): ?><p class="ui-error"><?= e(form_error('nim')) ?></p><?php endif; ?>
            </div>

            <div>
                <label for="angkatan" class="ui-label">Angkatan</label>
                <input id="angkatan" name="angkatan" type="number" required min="1900" max="2100" step="1"
                       value="<?= e(old('angkatan', $mahasiswa['angkatan'] ?? '')) ?>" placeholder="Contoh: 2023"
                       class="ui-input" <?= has_error('angkatan') ? 'aria-invalid="true"' : '' ?>>
                <?php if (has_error('angkatan')): ?><p class="ui-error"><?= e(form_error('angkatan')) ?></p><?php endif; ?>
            </div>

            <div>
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
                <label for="status" class="ui-label">Status akademik</label>
                <select id="status" name="status" required class="ui-select" <?= has_error('status') ? 'aria-invalid="true"' : '' ?>>
                    <?php foreach (['aktif', 'cuti', 'lulus', 'nonaktif'] as $opsi): ?>
                        <option value="<?= e($opsi) ?>" <?= $statusTerpilih === $opsi ? 'selected' : '' ?>><?= e(status_label($opsi)) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (has_error('status')): ?><p class="ui-error"><?= e(form_error('status')) ?></p><?php endif; ?>
            </div>

            <div>
                <label for="no_hp" class="ui-label">Nomor HP</label>
                <input id="no_hp" name="no_hp" type="text" maxlength="20"
                       value="<?= e(old('no_hp', $mahasiswa['no_hp'] ?? '')) ?>" placeholder="Contoh: 081234567890"
                       class="ui-input" <?= has_error('no_hp') ? 'aria-invalid="true"' : '' ?>>
                <?php if (has_error('no_hp')): ?><p class="ui-error"><?= e(form_error('no_hp')) ?></p><?php endif; ?>
            </div>

            <div class="sm:col-span-2">
                <label for="alamat" class="ui-label">Alamat</label>
                <textarea id="alamat" name="alamat" rows="3" maxlength="1000"
                          placeholder="Alamat tempat tinggal"
                          class="ui-textarea" <?= has_error('alamat') ? 'aria-invalid="true"' : '' ?>><?= e(old('alamat', $mahasiswa['alamat'] ?? '')) ?></textarea>
                <?php if (has_error('alamat')): ?><p class="ui-error"><?= e(form_error('alamat')) ?></p><?php endif; ?>
            </div>
        </div>
    </section>

    <div class="flex items-center justify-end gap-2">
        <a href="<?= e(url('/admin/mahasiswa')) ?>" class="ui-btn ui-btn-secondary">Batal</a>
        <button type="submit" <?= $programStudi === [] ? 'disabled' : '' ?> class="ui-btn ui-btn-primary">
            <i data-lucide="save" class="h-4 w-4"></i>
            Simpan
        </button>
    </div>
</form>
