<?php

declare(strict_types=1);

/** @var string $label */
/** @var int|string $nilai */
/** @var string $ikon */
/** @var string $warna */
/** @var string|null $caption */

if (isset($kartu) && is_array($kartu)) {
    $label = (string) ($kartu['label'] ?? '');
    $nilai = $kartu['nilai'] ?? '';
    $ikon = (string) ($kartu['ikon'] ?? 'circle');
    $warna = (string) ($kartu['warna'] ?? 'navy');
    $caption = $kartu['caption'] ?? null;
}

$caption = $caption ?? null;

$tones = [
    'navy' => 'bg-navy-800/10 text-navy-800 dark:bg-accent-500/15 dark:text-accent-300',
    'accent' => 'bg-accent-500/10 text-accent-600 dark:bg-accent-500/15 dark:text-accent-300',
    'violet' => 'bg-violet-500/10 text-violet-600 dark:bg-violet-500/15 dark:text-violet-300',
    'amber' => 'bg-amber-500/10 text-amber-600 dark:bg-amber-500/15 dark:text-amber-300',
];

$tone = $tones[$warna] ?? $tones['navy'];
?>
<div class="ui-card p-5">
    <div class="flex items-start justify-between gap-4">
        <div class="min-w-0">
            <p class="ui-muted truncate text-xs font-medium"><?= e($label) ?></p>
            <p class="ui-heading mt-2 text-3xl font-bold tracking-tight">
                <?= is_numeric($nilai) ? e(number_format((int) $nilai, 0, ',', '.')) : e((string) $nilai) ?>
            </p>
            <?php if ($caption !== null): ?>
                <p class="ui-muted mt-1 text-[11px]"><?= e($caption) ?></p>
            <?php endif; ?>
        </div>
        <span class="grid h-11 w-11 flex-none place-items-center rounded-xl <?= e($tone) ?>">
            <i data-lucide="<?= e($ikon) ?>" class="h-5 w-5"></i>
        </span>
    </div>
</div>
