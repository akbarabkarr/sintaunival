<?php

declare(strict_types=1);
?>
<div class="relative" data-dropdown>
    <button type="button"
            data-dropdown-toggle
            class="ui-btn ui-btn-secondary ui-btn-icon relative"
            aria-label="Notifikasi"
            aria-haspopup="true"
            aria-expanded="false">
        <i data-lucide="bell" class="h-4.5 w-4.5"></i>
        <span id="notif-badge"
              class="absolute -right-1 -top-1 hidden min-w-5 rounded-full bg-rose-500 px-1.5 py-0.5 text-center text-[10px] font-bold leading-4 text-white ring-2 ring-[var(--sinta-surface)]">0</span>
    </button>

    <div data-dropdown-menu
         class="ui-dropdown-menu absolute right-0 mt-2 hidden w-[21rem] overflow-hidden"
         role="menu">
        <div class="flex items-center justify-between border-b border-[var(--sinta-border)] px-4 py-3">
            <div>
                <p class="ui-heading text-sm font-semibold">Notifikasi</p>
                <p class="ui-muted text-[11px]">Pembaruan terbaru untuk Anda</p>
            </div>
            <button type="button" id="notif-mark-all"
                    class="text-[11px] font-semibold text-accent-600 transition hover:text-accent-700 dark:text-accent-300">
                Tandai dibaca
            </button>
        </div>

        <div id="notif-list" class="ui-scroll max-h-80 overflow-y-auto p-4">
            <?php $rows = 3; require APP_PATH . '/Views/components/skeleton.php'; ?>
        </div>

        <div class="flex items-center justify-between border-t border-[var(--sinta-border)] bg-[var(--sinta-surface-muted)] px-4 py-2 text-[10px] ui-muted">
            <span>Diperbarui otomatis</span>
            <a href="<?= e(url('/notifikasi')) ?>" class="font-semibold text-accent-600 hover:text-accent-700 dark:text-accent-300">Lihat semua</a>
        </div>
    </div>
</div>
