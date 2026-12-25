<?php

declare(strict_types=1);

/** @var string|null $judul */
/** @var array<string, mixed>|null $currentUser */
$currentUser = $currentUser ?? current_user();
?>
<header class="ui-topbar sticky top-0 z-30">
    <div class="mx-auto flex h-16 w-full max-w-[1440px] items-center gap-3 px-4 sm:px-6 lg:px-10">
        <button type="button"
                data-sidebar-toggle
                class="ui-btn ui-btn-secondary ui-btn-icon"
                aria-label="Buka navigasi"
                aria-controls="app-sidebar"
                aria-expanded="false">
            <i data-lucide="panel-left" class="h-4.5 w-4.5"></i>
        </button>

        <div class="hidden min-w-0 flex-1 sm:block">
            <?php require APP_PATH . '/Views/components/breadcrumb.php'; ?>
        </div>

        <p class="min-w-0 flex-1 truncate text-sm font-semibold ui-heading sm:hidden">
            <?= e($judul ?? 'Dasbor') ?>
        </p>

        <div class="flex flex-none items-center gap-2">
            <?php require APP_PATH . '/Views/components/notification-dropdown.php'; ?>
            <?php require APP_PATH . '/Views/components/profile-dropdown.php'; ?>
        </div>
    </div>
</header>
