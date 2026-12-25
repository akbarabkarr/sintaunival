<?php

declare(strict_types=1);

/** @var string $content */
/** @var string|null $judul */
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?php require APP_PATH . '/Views/components/head.php'; ?>
</head>
<body class="auth-page h-dvh overflow-hidden bg-canvas dark:bg-navy-950">
    <div class="grid h-full grid-rows-1 lg:grid-cols-[1.08fr_1fr]">
        <section class="hidden min-h-0 overflow-hidden bg-slate-100 dark:bg-navy-950 lg:flex lg:flex-col" aria-label="SINTA UNIVAL">
            <div class="auth-brand flex-none px-10 pt-10 xl:px-14 xl:pt-14">
                <p class="auth-brand-name text-4xl font-extrabold leading-none tracking-tight text-navy-800 dark:text-white xl:text-5xl">
                    SINTA UNIVAL
                </p>
                <p class="auth-brand-sub mt-3 text-base font-semibold leading-snug text-navy-800/80 dark:text-white/85 xl:text-lg">
                    Sistem Informasi Tugas Akhir
                </p>
                <p class="auth-brand-institution mt-1.5 text-sm leading-snug text-slate-500 dark:text-white/55">
                    Universitas Al-Khairiyah
                </p>
            </div>

            <div class="auth-brand-image flex min-h-0 flex-1 flex-col items-center justify-center gap-5 px-10 pb-8 pt-6 xl:px-14 xl:pb-10">
                <img src="<?= e(asset('img/login-sidebar.png')) ?>"
                     alt="Ilustrasi SINTA UNIVAL"
                     class="min-h-0 w-full flex-1 object-contain">

                <?php require APP_PATH . '/Views/components/inspirational-quotes.php'; ?>
            </div>
        </section>

        <section class="relative flex min-h-0 overflow-y-auto px-5 py-6 sm:px-8">
            <img src="<?= e(asset('img/img-login.jpeg')) ?>"
                 alt=""
                 aria-hidden="true"
                 class="pointer-events-none absolute inset-0 h-full w-full object-cover object-center">
            <div class="pointer-events-none absolute inset-0 bg-white/45 dark:bg-navy-950/65" aria-hidden="true"></div>
            <div class="pointer-events-none absolute inset-0 bg-gradient-to-br from-white/60 via-transparent to-accent-500/10 dark:from-navy-950/70 dark:via-transparent dark:to-navy-900/40" aria-hidden="true"></div>

            <div class="absolute right-5 top-5 z-10 w-36 sm:right-8 sm:top-8">
                <?php $compact = true; require APP_PATH . '/Views/components/theme-switcher.php'; ?>
            </div>

            <div class="relative z-10 m-auto w-full max-w-md">
                <?= $content ?>
            </div>
        </section>
    </div>

    <?php require APP_PATH . '/Views/components/toast.php'; ?>

    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
    <script src="<?= e(asset('js/theme.js')) ?>"></script>
    <script src="<?= e(asset('js/ui.js')) ?>"></script>
    <script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
