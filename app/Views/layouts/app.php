<?php

declare(strict_types=1);

/** @var string $content */
/** @var string|null $judul */
/** @var array<string, mixed>|null $currentUser */

$currentUser = $currentUser ?? current_user();
$appName = (string) config('app.name', 'SINTA WEB');
$institution = (string) config('app.institution', 'Universitas Al-Khairiyah');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?php require APP_PATH . '/Views/components/head.php'; ?>
</head>
<body class="min-h-screen">
    <?php require APP_PATH . '/Views/components/floating-edge.php'; ?>
    <?php require APP_PATH . '/Views/components/sidebar.php'; ?>

    <div id="sidebar-backdrop"
         class="fixed inset-0 z-40 hidden bg-navy-950/40 opacity-0 backdrop-blur-sm transition-opacity duration-200 dark:bg-black/60"
         data-sidebar-close
         aria-hidden="true"></div>

    <div class="flex min-h-screen flex-col">
        <?php require APP_PATH . '/Views/components/topbar.php'; ?>

        <main class="mx-auto w-full max-w-[1440px] flex-1 px-4 py-6 sm:px-6 lg:px-10 lg:py-8">
            <div class="ui-page space-y-6">
                <?= $content ?>
            </div>
        </main>

        <footer class="border-t border-[var(--sinta-border)]">
            <div class="mx-auto flex w-full max-w-[1440px] flex-col gap-1.5 px-4 py-5 text-[11px] ui-muted sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-10">
                <p>&copy; <?= date('Y') ?> <?= e($institution) ?>. SINTA WEB.</p>
                <p class="flex items-center gap-1.5">
                    <i data-lucide="shield-check" class="h-3.5 w-3.5"></i>
                    Sistem Informasi Tugas Akhir
                </p>
            </div>
        </footer>
    </div>

    <?php require APP_PATH . '/Views/components/toast.php'; ?>
    <?php require APP_PATH . '/Views/components/confirm-dialog.php'; ?>

    <script defer src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
    <script defer src="<?= e(asset('js/theme.js')) ?>"></script>
    <script defer src="<?= e(asset('js/ui.js')) ?>"></script>
    <script defer src="<?= e(asset('js/api.js')) ?>"></script>
    <script defer src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
