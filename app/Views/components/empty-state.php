<?php

declare(strict_types=1);

/** @var string $icon */
/** @var string $title */
/** @var string $description */
/** @var string|null $actionLabel */
/** @var string|null $actionHref */

$icon = $icon ?? 'inbox';
$title = $title ?? 'Belum ada data';
$description = $description ?? '';
$actionLabel = $actionLabel ?? null;
$actionHref = $actionHref ?? null;
?>
<div class="ui-empty">
    <span class="ui-empty-icon">
        <i data-lucide="<?= e($icon) ?>" class="h-6 w-6"></i>
    </span>
    <p class="ui-empty-title"><?= e($title) ?></p>
    <?php if ($description !== ''): ?>
        <p class="ui-empty-desc"><?= e($description) ?></p>
    <?php endif; ?>
    <?php if ($actionLabel !== null && $actionHref !== null): ?>
        <a href="<?= e($actionHref) ?>" class="ui-btn ui-btn-secondary ui-btn-sm mt-4">
            <?= e($actionLabel) ?>
            <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
        </a>
    <?php endif; ?>
</div>
