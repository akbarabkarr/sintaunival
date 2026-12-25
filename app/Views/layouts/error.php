<?php

declare(strict_types=1);

/** @var string $content */
/** @var int $status */
/** @var string $pesan */
/** @var bool $debug */
/** @var Throwable|null $exception */

$appName = (string) config('app.name', 'SINTA WEB');
$institution = (string) config('app.institution', 'Universitas Al-Khairiyah');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?php require APP_PATH . '/Views/components/head.php'; ?>
</head>
<body class="grid min-h-screen place-items-center px-5 py-12">
    <div class="w-full max-w-2xl text-center">
        <div class="mx-auto mb-8 flex w-fit items-center gap-3">
            <span class="grid h-10 w-10 place-items-center rounded-xl bg-gradient-to-br from-navy-800 to-navy-600 text-xs font-bold text-white">
                SW
            </span>
            <span class="ui-heading text-sm font-bold"><?= e($appName) ?></span>
        </div>

        <div class="ui-card overflow-hidden p-8 sm:p-10">
            <p class="text-7xl font-extrabold tracking-tight text-navy-800 dark:text-accent-300 sm:text-8xl"><?= e((string) $status) ?></p>
            <h1 class="ui-heading mt-4 text-xl font-bold">
                <?= e($status >= 500 ? 'Terjadi kendala pada server' : 'Permintaan tidak dapat diproses') ?>
            </h1>
            <p class="ui-muted mx-auto mt-2 max-w-lg text-sm leading-relaxed"><?= e($pesan) ?></p>

            <?= $content ?>

            <?php if ($debug && $exception !== null): ?>
                <details class="mt-8 rounded-2xl border border-[var(--sinta-border)] bg-[var(--sinta-surface-muted)] p-4 text-left">
                    <summary class="ui-muted cursor-pointer text-xs font-semibold">Detail teknis (mode debug)</summary>
                    <p class="mt-3 break-words text-xs text-rose-600 dark:text-rose-400"><?= e($exception->getMessage()) ?></p>
                    <pre class="ui-scroll mt-3 max-h-72 overflow-auto whitespace-pre-wrap break-words text-[10px] leading-relaxed ui-muted"><?= e($exception->getFile() . ':' . $exception->getLine() . "\n\n" . $exception->getTraceAsString()) ?></pre>
                </details>
            <?php endif; ?>

            <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                <a href="<?= e(url('/')) ?>" class="ui-btn ui-btn-primary">
                    <i data-lucide="arrow-left" class="h-4 w-4"></i>
                    Kembali ke beranda
                </a>
                <a href="<?= e(url('/login')) ?>" class="ui-btn ui-btn-secondary">
                    <i data-lucide="log-in" class="h-4 w-4"></i>
                    Halaman masuk
                </a>
            </div>
        </div>

        <p class="ui-muted mt-6 text-[11px]">&copy; <?= date('Y') ?> <?= e($institution) ?></p>
    </div>

    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
    <script src="<?= e(asset('js/theme.js')) ?>"></script>
    <script>window.lucide && window.lucide.createIcons();</script>
</body>
</html>
