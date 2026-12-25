<?php

declare(strict_types=1);

/** @var array<int, array{label:string, value:int|float, color?:string, meta?:string}> $items */
/** @var string|null $suffix */

$items = $items ?? [];
$suffix = $suffix ?? '';
$max = 0;

foreach ($items as $item) {
    $max = max($max, (float) $item['value']);
}

$palette = ['#3B82F6', '#142B4A', '#10B981', '#F59E0B', '#8B5CF6', '#F43F5E'];
?>
<div class="space-y-3.5">
    <?php if ($items === []): ?>
        <p class="ui-muted text-xs">Belum ada data untuk ditampilkan.</p>
    <?php endif; ?>

    <?php foreach (array_values($items) as $index => $item): ?>
        <?php
        $value = max(0, (float) $item['value']);
        $width = $max > 0 ? max(2, ($value / $max) * 100) : 0;
        $color = $item['color'] ?? $palette[$index % count($palette)];
        ?>
        <div>
            <div class="mb-1.5 flex items-center justify-between gap-3">
                <p class="ui-text min-w-0 truncate text-xs font-medium"><?= e($item['label']) ?></p>
                <p class="ui-heading flex-none text-xs font-semibold">
                    <?= e(number_format($value, 0, ',', '.')) ?><?= e($suffix) ?>
                </p>
            </div>
            <div class="h-2 overflow-hidden rounded-full bg-[var(--sinta-surface-muted)]">
                <div class="h-full rounded-full transition-all duration-500"
                     style="width: <?= e(number_format($width, 1, '.', '')) ?>%; background: <?= e($color) ?>"></div>
            </div>
            <?php if (isset($item['meta']) && $item['meta'] !== ''): ?>
                <p class="ui-muted mt-1 text-[10px]"><?= e($item['meta']) ?></p>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
