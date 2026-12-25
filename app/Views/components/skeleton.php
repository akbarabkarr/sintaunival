<?php

declare(strict_types=1);

/** @var int $rows */
$rows = isset($rows) ? max(1, (int) $rows) : 3;
$widths = ['w-4/5', 'w-3/5', 'w-2/3', 'w-1/2'];
?>
<div class="space-y-3.5" aria-hidden="true">
    <?php for ($i = 0; $i < $rows; $i++): ?>
        <div class="flex items-center gap-3">
            <div class="skeleton h-9 w-9 flex-none rounded-xl"></div>
            <div class="min-w-0 flex-1 space-y-2">
                <div class="skeleton h-3 <?= e($widths[$i % count($widths)]) ?>"></div>
                <div class="skeleton h-2.5 w-1/3"></div>
            </div>
        </div>
    <?php endfor; ?>
</div>
