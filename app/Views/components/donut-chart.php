<?php

declare(strict_types=1);

/** @var array<int, array{label:string, value:int|float, color?:string}> $items */
/** @var string|null $centerLabel */

$items = $items ?? [];
$centerLabel = $centerLabel ?? 'Total';
$total = 0;

foreach ($items as $item) {
    $total += max(0, (float) $item['value']);
}

$palette = ['#142B4A', '#3B82F6', '#10B981', '#F59E0B', '#8B5CF6', '#F43F5E', '#64748B'];
$gradientParts = [];
$cursor = 0.0;
$resolved = [];

foreach (array_values($items) as $index => $item) {
    $value = max(0, (float) $item['value']);
    $color = $item['color'] ?? $palette[$index % count($palette)];
    $percentage = $total > 0 ? ($value / $total) * 100 : 0;
    $resolved[] = [
        'label' => (string) $item['label'],
        'value' => $value,
        'color' => $color,
        'percentage' => $percentage,
    ];

    if ($percentage > 0) {
        $gradientParts[] = $color . ' ' . number_format($cursor, 2, '.', '') . '% ' . number_format($cursor + $percentage, 2, '.', '') . '%';
        $cursor += $percentage;
    }
}

$gradient = $gradientParts !== []
    ? 'conic-gradient(' . implode(', ', $gradientParts) . ')'
    : 'conic-gradient(var(--sinta-border) 0% 100%)';
?>
<div class="flex flex-col items-center gap-6 sm:flex-row">
    <div class="relative h-36 w-36 flex-none rounded-full" style="background: <?= e($gradient) ?>">
        <div class="absolute inset-[18px] grid place-items-center rounded-full bg-[var(--sinta-surface)] text-center">
            <div>
                <p class="ui-heading text-2xl font-bold leading-none">
                    <?= e(number_format($total, 0, ',', '.')) ?>
                </p>
                <p class="ui-muted mt-1 text-[10px] font-medium uppercase tracking-wide"><?= e($centerLabel) ?></p>
            </div>
        </div>
    </div>

    <ul class="min-w-0 flex-1 space-y-2.5">
        <?php foreach ($resolved as $item): ?>
            <li class="flex items-center gap-2.5">
                <span class="h-2.5 w-2.5 flex-none rounded-full" style="background: <?= e($item['color']) ?>"></span>
                <span class="ui-text min-w-0 flex-1 truncate text-xs"><?= e($item['label']) ?></span>
                <span class="ui-heading text-xs font-semibold"><?= e(number_format($item['value'], 0, ',', '.')) ?></span>
                <span class="ui-muted w-10 text-right text-[10px]"><?= e(number_format($item['percentage'], 0, ',', '.')) ?>%</span>
            </li>
        <?php endforeach; ?>

        <?php if ($resolved === []): ?>
            <li class="ui-muted text-xs">Belum ada data untuk ditampilkan.</li>
        <?php endif; ?>
    </ul>
</div>
