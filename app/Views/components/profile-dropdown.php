<?php

declare(strict_types=1);

/** @var array<string, mixed>|null $currentUser */
$currentUser = $currentUser ?? current_user();
$nama = (string) ($currentUser['nama'] ?? 'Pengguna');
$email = (string) ($currentUser['email'] ?? '');
$role = primary_role();
$roleName = role_label($role);
?>
<div class="relative" data-dropdown>
    <button type="button"
            data-dropdown-toggle
            class="flex items-center gap-2 rounded-xl border border-[var(--sinta-border)] bg-[var(--sinta-surface)] py-1.5 pl-1.5 pr-2 transition hover:bg-[var(--sinta-surface-muted)]"
            aria-haspopup="true"
            aria-expanded="false">
        <span class="grid h-8 w-8 place-items-center rounded-lg bg-gradient-to-br from-navy-800 to-navy-600 text-[11px] font-bold text-white">
            <?= e(initials($nama)) ?>
        </span>
        <span class="hidden text-left sm:block">
            <span class="block max-w-[9rem] truncate text-xs font-semibold ui-heading"><?= e($nama) ?></span>
            <span class="block max-w-[9rem] truncate text-[10px] ui-muted"><?= e($roleName) ?></span>
        </span>
        <i data-lucide="chevron-down" class="hidden h-3.5 w-3.5 ui-muted sm:block"></i>
    </button>

    <div data-dropdown-menu
         class="ui-dropdown-menu absolute right-0 mt-2 hidden w-72 overflow-hidden"
         role="menu">
        <div class="flex items-center gap-3 border-b border-[var(--sinta-border)] px-4 py-4">
            <span class="grid h-10 w-10 flex-none place-items-center rounded-xl bg-gradient-to-br from-navy-800 to-navy-600 text-xs font-bold text-white">
                <?= e(initials($nama)) ?>
            </span>
            <div class="min-w-0">
                <p class="ui-heading truncate text-sm font-semibold"><?= e($nama) ?></p>
                <p class="ui-muted truncate text-[11px]"><?= e($email) ?></p>
                <span class="ui-badge ui-badge-accent mt-1.5"><?= e($roleName) ?></span>
            </div>
        </div>

        <div class="p-1.5">
            <a href="<?= e(url('/profil')) ?>"
               class="ui-nav w-full"
               role="menuitem">
                <i data-lucide="user-round" class="h-4 w-4"></i>
                Profil Saya
            </a>
        </div>

        <div class="border-t border-[var(--sinta-border)] px-3 py-3">
            <p class="ui-eyebrow mb-2 px-1">Pengaturan tema</p>
            <?php $compact = false; require APP_PATH . '/Views/components/theme-switcher.php'; ?>
        </div>

        <div class="border-t border-[var(--sinta-border)] p-1.5">
            <form method="post"
                  action="<?= e(url('/logout')) ?>"
                  data-confirm="Keluar dari akun ini?"
                  data-confirm-title="Keluar dari SINTA WEB"
                  data-confirm-label="Ya, keluar"
                  data-confirm-variant="danger">
                <?= csrf_field() ?>
                <button type="submit"
                        class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-[13px] font-semibold text-rose-600 transition hover:bg-rose-500/10 dark:text-rose-400">
                    <i data-lucide="log-out" class="h-4 w-4"></i>
                    Keluar
                </button>
            </form>
        </div>
    </div>
</div>
