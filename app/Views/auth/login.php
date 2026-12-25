<?php

declare(strict_types=1);

$loginError = form_error('login');
$passwordError = form_error('password');
?>
<div class="ui-card auth-login-card p-6 shadow-soft sm:p-8">
    <div class="auth-login-header mb-5">
        <h1 class="text-[1.375rem] font-bold leading-tight tracking-tight text-navy-800 dark:text-white sm:text-2xl">Masuk ke SINTA</h1>
    </div>

    <form method="post" action="<?= e(url('/login')) ?>" class="space-y-5" autocomplete="on">
        <?= csrf_field() ?>

        <div>
            <label for="login" class="ui-label">Email atau NIM</label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 grid w-11 place-items-center ui-muted">
                    <i data-lucide="user-round" class="h-4 w-4"></i>
                </span>
                <input id="login"
                       name="login"
                       type="text"
                       required
                       autofocus
                       maxlength="150"
                       value="<?= e(old('login')) ?>"
                       placeholder="nama@alkhairiyah.ac.id"
                       aria-invalid="<?= $loginError !== null ? 'true' : 'false' ?>"
                       class="ui-input !pl-11">
            </div>
            <?php if ($loginError !== null): ?>
                <p class="ui-error"><?= e($loginError) ?></p>
            <?php endif; ?>
        </div>

        <div>
            <div class="flex items-center justify-between">
                <label for="password" class="ui-label">Kata sandi</label>
                <span class="ui-muted mb-1.5 text-[11px]">Minimal 8 karakter</span>
            </div>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 grid w-11 place-items-center ui-muted">
                    <i data-lucide="lock" class="h-4 w-4"></i>
                </span>
                <input id="password"
                       name="password"
                       type="password"
                       required
                       maxlength="255"
                       autocomplete="current-password"
                       placeholder="Masukkan kata sandi"
                       aria-invalid="<?= $passwordError !== null ? 'true' : 'false' ?>"
                       class="ui-input !px-11">
                <button type="button"
                        data-toggle-password="password"
                        class="absolute inset-y-0 right-0 grid w-11 place-items-center ui-muted transition hover:text-accent-600 dark:hover:text-accent-300"
                        aria-label="Tampilkan kata sandi">
                    <i data-lucide="eye" class="h-4 w-4"></i>
                </button>
            </div>
            <?php if ($passwordError !== null): ?>
                <p class="ui-error"><?= e($passwordError) ?></p>
            <?php endif; ?>
        </div>

        <button type="submit" class="ui-btn ui-btn-primary w-full !py-3">
            <i data-lucide="log-in" class="h-4 w-4"></i>
            Masuk
        </button>
    </form>

</div>

<p class="ui-muted mt-4 text-center text-[11px]">
    &copy; <?= date('Y') ?> <?= e((string) config('app.institution', 'Universitas Al-Khairiyah')) ?>
    &middot; SINTA WEB
</p>
