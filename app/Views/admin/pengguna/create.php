<?php

declare(strict_types=1);

/** @var array<int, array<string, mixed>> $programStudi */

$labelClass = 'ui-label';
$inputClass = 'ui-input';
$normalBorder = '';
$errorBorder = '';
$errorText = 'ui-error';
$selectedRole = (string) old('role', 'mahasiswa');

$field = static function (string $name) use ($inputClass, $normalBorder, $errorBorder): string {
    return $inputClass . ' ' . (has_error($name) ? $errorBorder : $normalBorder);
};
?>
<div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <a href="<?= e(url('/admin/pengguna')) ?>" class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-400 transition hover:text-slate-600">
            <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
            Kembali ke daftar pengguna
        </a>
        <h1 class="mt-2 text-2xl font-semibold tracking-tight text-slate-900">Tambah Pengguna</h1>
        <p class="mt-1 text-sm text-slate-500">Buat akun dan hubungkan profil sesuai role yang dipilih.</p>
    </div>
</div>

<form method="post" action="<?= e(url('/admin/pengguna')) ?>" class="space-y-6">
    <?= csrf_field() ?>

    <section class="ui-card overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">Informasi akun</h2>
            <p class="mt-0.5 text-xs text-slate-400">Data dasar untuk masuk ke sistem.</p>
        </div>
        <div class="grid gap-4 px-5 py-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label for="nama" class="<?= e($labelClass) ?>">Nama lengkap</label>
                <input id="nama" name="nama" type="text" required maxlength="100"
                       value="<?= e(old('nama')) ?>" placeholder="Nama sesuai identitas resmi"
                       class="<?= e($field('nama')) ?>">
                <?php if (has_error('nama')): ?><p class="<?= e($errorText) ?>"><?= e(form_error('nama')) ?></p><?php endif; ?>
            </div>

            <div>
                <label for="email" class="<?= e($labelClass) ?>">Email</label>
                <input id="email" name="email" type="email" required maxlength="150"
                       value="<?= e(old('email')) ?>" placeholder="nama@alkhairiyah.ac.id"
                       class="<?= e($field('email')) ?>">
                <?php if (has_error('email')): ?><p class="<?= e($errorText) ?>"><?= e(form_error('email')) ?></p><?php endif; ?>
            </div>

            <div>
                <label for="password" class="<?= e($labelClass) ?>">Kata sandi</label>
                <div class="relative">
                    <input id="password" name="password" type="password" required minlength="8" maxlength="72"
                           placeholder="Minimal 8 karakter"
                           class="<?= e($field('password') . ' pr-10') ?>">
                    <button type="button" data-toggle-password="password"
                            class="absolute inset-y-0 right-0 grid w-10 place-items-center text-slate-400 transition hover:text-slate-600"
                            aria-label="Tampilkan kata sandi">
                        <i data-lucide="eye" class="h-4 w-4"></i>
                    </button>
                </div>
                <?php if (has_error('password')): ?><p class="<?= e($errorText) ?>"><?= e(form_error('password')) ?></p><?php endif; ?>
            </div>

            <div>
                <label for="password_confirmation" class="<?= e($labelClass) ?>">Ulangi kata sandi</label>
                <div class="relative">
                    <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" maxlength="72"
                           placeholder="Ulangi kata sandi"
                           class="<?= e($inputClass . ' ' . $normalBorder . ' pr-10') ?>">
                    <button type="button" data-toggle-password="password_confirmation"
                            class="absolute inset-y-0 right-0 grid w-10 place-items-center text-slate-400 transition hover:text-slate-600"
                            aria-label="Tampilkan kata sandi">
                        <i data-lucide="eye" class="h-4 w-4"></i>
                    </button>
                </div>
            </div>

            <div class="sm:col-span-2">
                <label for="role" class="<?= e($labelClass) ?>">Role</label>
                <select id="role" name="role" required data-role-select class="<?= e($field('role')) ?>">
                    <option value="mahasiswa" <?= $selectedRole === 'mahasiswa' ? 'selected' : '' ?>>Mahasiswa</option>
                    <option value="dosen" <?= $selectedRole === 'dosen' ? 'selected' : '' ?>>Dosen</option>
                    <option value="kaprodi" <?= $selectedRole === 'kaprodi' ? 'selected' : '' ?>>Kepala Program Studi (Kaprodi)</option>
                    <option value="dekan" <?= $selectedRole === 'dekan' ? 'selected' : '' ?>>Dekan</option>
                    <option value="admin" <?= $selectedRole === 'admin' ? 'selected' : '' ?>>Administrator</option>
                </select>
                <p class="ui-hint">Kaprodi dan Dekan otomatis memiliki profil dosen serta dapat ditugaskan sebagai pembimbing atau penguji.</p>
                <?php if (has_error('role')): ?><p class="<?= e($errorText) ?>"><?= e(form_error('role')) ?></p><?php endif; ?>
            </div>
        </div>
    </section>

    <section data-role-panel="mahasiswa,dosen,kaprodi,dekan" class="ui-card overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">Profil akademik</h2>
            <p class="mt-0.5 text-xs text-slate-400">Program studi asal pengguna.</p>
        </div>
        <div class="px-5 py-5">
            <label for="program_studi_id" class="<?= e($labelClass) ?>">Program studi</label>
            <select id="program_studi_id" name="program_studi_id" class="<?= e($field('program_studi_id')) ?>">
                <option value="">Pilih program studi</option>
                <?php foreach ($programStudi as $prodi): ?>
                    <option value="<?= e((string) $prodi['id']) ?>" <?= (string) old('program_studi_id') === (string) $prodi['id'] ? 'selected' : '' ?>>
                        <?= e($prodi['jenjang'] . ' ' . $prodi['nama'] . ' — ' . $prodi['fakultas_nama']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (has_error('program_studi_id')): ?><p class="<?= e($errorText) ?>"><?= e(form_error('program_studi_id')) ?></p><?php endif; ?>
            <?php if ($programStudi === []): ?>
                <p class="mt-2 text-xs text-amber-600">
                    Belum ada program studi. <a href="<?= e(url('/admin/program-studi')) ?>" class="font-semibold underline">Tambahkan terlebih dahulu</a>.
                </p>
            <?php endif; ?>
        </div>
    </section>

    <section data-role-panel="mahasiswa" class="ui-card overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">Data mahasiswa</h2>
            <p class="mt-0.5 text-xs text-slate-400">Nomor induk dan angkatan mahasiswa.</p>
        </div>
        <div class="grid gap-4 px-5 py-5 sm:grid-cols-2">
            <div>
                <label for="nim" class="<?= e($labelClass) ?>">NIM</label>
                <input id="nim" name="nim" type="text" maxlength="20"
                       value="<?= e(old('nim')) ?>" placeholder="Nomor induk mahasiswa"
                       class="<?= e($field('nim')) ?>">
                <?php if (has_error('nim')): ?><p class="<?= e($errorText) ?>"><?= e(form_error('nim')) ?></p><?php endif; ?>
            </div>
            <div>
                <label for="angkatan" class="<?= e($labelClass) ?>">Angkatan</label>
                <input id="angkatan" name="angkatan" type="number" min="1900" max="2100" step="1"
                       value="<?= e(old('angkatan')) ?>" placeholder="Contoh: 2023"
                       class="<?= e($field('angkatan')) ?>">
                <?php if (has_error('angkatan')): ?><p class="<?= e($errorText) ?>"><?= e(form_error('angkatan')) ?></p><?php endif; ?>
            </div>
        </div>
    </section>

    <section data-role-panel="dosen,kaprodi,dekan" class="ui-card overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">Data dosen</h2>
            <p class="mt-0.5 text-xs text-slate-400">Identitas dosen bersifat opsional pada tahap ini.</p>
        </div>
        <div class="grid gap-4 px-5 py-5 sm:grid-cols-2">
            <div>
                <label for="nidn" class="<?= e($labelClass) ?>">NIDN</label>
                <input id="nidn" name="nidn" type="text" maxlength="20"
                       value="<?= e(old('nidn')) ?>" placeholder="Nomor induk dosen nasional"
                       class="<?= e($field('nidn')) ?>">
                <?php if (has_error('nidn')): ?><p class="<?= e($errorText) ?>"><?= e(form_error('nidn')) ?></p><?php endif; ?>
            </div>
            <div>
                <label for="jabatan_akademik" class="<?= e($labelClass) ?>">Jabatan akademik</label>
                <input id="jabatan_akademik" name="jabatan_akademik" type="text" maxlength="50"
                       value="<?= e(old('jabatan_akademik')) ?>" placeholder="Contoh: Lektor"
                       class="<?= e($field('jabatan_akademik')) ?>">
                <?php if (has_error('jabatan_akademik')): ?><p class="<?= e($errorText) ?>"><?= e(form_error('jabatan_akademik')) ?></p><?php endif; ?>
            </div>
        </div>
    </section>

    <div class="flex items-center justify-end gap-2">
        <a href="<?= e(url('/admin/pengguna')) ?>" class="ui-btn ui-btn-secondary">
            Batal
        </a>
        <button type="submit" class="ui-btn ui-btn-primary">
            <i data-lucide="user-plus" class="h-4 w-4"></i>
            Simpan Pengguna
        </button>
    </div>
</form>
