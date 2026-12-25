<?php

declare(strict_types=1);

/** @var string $judul */
/** @var string $deskripsi */
/** @var string|null $aksiLabel */
/** @var string|null $aksiHref */
/** @var string|null $aksiModal */
/** @var string|null $eyebrow */

$deskripsi = $deskripsi ?? '';
$aksiLabel = $aksiLabel ?? null;
$aksiHref = $aksiHref ?? null;
$aksiModal = $aksiModal ?? null;
$eyebrow = $eyebrow ?? 'SINTA WEB';
?>
<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0">
        <p class="ui-eyebrow"><?= e($eyebrow) ?></p>
        <h1 class="ui-heading mt-1.5 text-2xl font-bold tracking-tight"><?= e($judul) ?></h1>
        <?php if ($deskripsi !== ''): ?>
            <p class="ui-muted mt-1 text-sm"><?= e($deskripsi) ?></p>
        <?php endif; ?>
    </div>

    <?php if ($aksiLabel !== null): ?>
        <?php if ($aksiHref !== null): ?>
            <a href="<?= e($aksiHref) ?>" class="ui-btn ui-btn-primary flex-none">
                <i data-lucide="plus" class="h-4 w-4"></i>
                <?= e($aksiLabel) ?>
            </a>
        <?php elseif ($aksiModal !== null): ?>
            <button type="button" data-modal-open="<?= e($aksiModal) ?>" class="ui-btn ui-btn-primary flex-none">
                <i data-lucide="plus" class="h-4 w-4"></i>
                <?= e($aksiLabel) ?>
            </button>
        <?php endif; ?>
    <?php endif; ?>
</div>
