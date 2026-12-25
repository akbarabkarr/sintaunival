<?php

declare(strict_types=1);

/** @var string $label */
/** @var int|float $value */
/** @var int|float $max */
/** @var string|null $caption */

$value = max(0, (float) $value);
$max = max(0, (float) $max);
$percent = $max > 0 ? min(100, ($value / $max) * 100) : 0;
$caption = $caption ?? null;
?>
<div>
    <div class="mb-1.5 flex items-center justify-between gap-3">
        <p class="ui-text text-xs font-medium"><?= e($label) ?></p>
        <p class="ui-heading text-xs font-semibold"><?= e(number_format($value, 0, ',', '.')) ?><?= $max > 0 ? ' / ' . e(number_format($max, 0, ',', '.')) : '' ?></p>
    </div>
    <div class="h-2 overflow-hidden rounded-full bg-[var(--sinta-surface-muted)]">
        <div class="h-full rounded-full bg-accent-500 transition-all duration-500"
             style="width: <?= e(number_format($percent, 1, '.', '')) ?>%"></div>
    </div>
    <?php if ($caption !== null): ?>
        <p class="ui-muted mt-1 text-[10px]"><?= e($caption) ?></p>
    <?php endif; ?>
</div>
