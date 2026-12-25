<?php

declare(strict_types=1);
?>
<dialog id="confirm-dialog" class="ui-dialog max-w-md" aria-labelledby="confirm-title">
    <div class="flex items-start gap-4 p-6">
        <span class="grid h-11 w-11 flex-none place-items-center rounded-xl bg-rose-500/10 text-rose-600 dark:text-rose-400">
            <i data-lucide="triangle-alert" class="h-5 w-5"></i>
        </span>
        <div class="min-w-0">
            <h2 id="confirm-title" class="ui-heading text-base font-semibold">Konfirmasi</h2>
            <p id="confirm-message" class="ui-muted mt-1.5 text-sm leading-relaxed">
                Apakah Anda yakin ingin melanjutkan?
            </p>
        </div>
    </div>
    <div class="flex items-center justify-end gap-2 border-t border-[var(--sinta-border)] bg-[var(--sinta-surface-muted)] px-6 py-4">
        <button type="button" data-confirm-cancel class="ui-btn ui-btn-secondary">
            Batal
        </button>
        <button type="button" data-confirm-accept id="confirm-accept" class="ui-btn ui-btn-danger">
            Ya, lanjutkan
        </button>
    </div>
</dialog>
