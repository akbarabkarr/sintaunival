<?php

declare(strict_types=1);

/** @var array<int, array{text:string, ref:string}> $inspirationalQuotes */
$inspirationalQuotes = [
    [
        'text' => 'Sebab Tuhan telah berjanji, setelah kesempitan ada kemudahan.',
        'ref' => 'QS. Al-Insyirah: 5–6',
    ],
    [
        'text' => 'Janganlah kamu bersikap lemah dan jangan pula bersedih hati, padahal kamulah orang-orang yang paling tinggi derajatnya jika kamu orang beriman.',
        'ref' => 'QS. Ali \'Imran: 139',
    ],
    [
        'text' => 'Dah desember nih, semangat buat yang lagi skripsi. Jangan lupa istirahat dan jaga kesehatan xixi.',
        'ref' => 'Unknown',
    ],
];
?>
<div class="relative w-full max-w-md flex-none rounded-2xl border border-white/60 bg-white/70 px-5 pb-4 pt-5 shadow-soft backdrop-blur dark:border-white/10 dark:bg-navy-900/60"
     data-inspirational-quotes
     aria-roledescription="carousel"
     aria-label="Inspirational Quotes">
    <span aria-hidden="true" class="absolute -top-[7px] left-1/2 h-3.5 w-3.5 -translate-x-1/2 rotate-45 border-l border-t border-white/60 bg-white/70 backdrop-blur dark:border-white/10 dark:bg-navy-900/60"></span>
    <span aria-hidden="true" class="pointer-events-none absolute -top-4 left-4 select-none text-5xl font-extrabold leading-none text-navy-800/20 dark:text-white/25">&ldquo;</span>

    <div class="relative min-h-[8.5rem] xl:min-h-[7rem]">
        <?php foreach ($inspirationalQuotes as $index => $quote): ?>
            <figure class="insp-quote-slide absolute inset-0<?= $index === 0 ? ' insp-quote-active' : '' ?>"
                    data-quote-slide
                    aria-hidden="<?= $index === 0 ? 'false' : 'true' ?>">
                <blockquote class="text-sm font-bold leading-relaxed text-navy-800 dark:text-white">
                    &ldquo;<?= e($quote['text']) ?>&rdquo;
                </blockquote>
                <figcaption class="mt-1.5 text-[11px] font-medium text-slate-500 dark:text-white/55">
                    &mdash; <?= e($quote['ref']) ?>
                </figcaption>
            </figure>
        <?php endforeach; ?>
    </div>

    <div class="mt-2 flex items-center justify-between">
        <button type="button"
                class="grid h-7 w-7 place-items-center rounded-full text-navy-800/60 transition hover:bg-navy-800/10 hover:text-navy-800 dark:text-white/60 dark:hover:bg-white/10 dark:hover:text-white"
                data-quote-prev
                aria-label="Quote sebelumnya">
            <i data-lucide="chevron-left" class="h-4 w-4"></i>
        </button>

        <div class="flex items-center gap-1.5" role="tablist" aria-label="Pilih quote">
            <?php foreach ($inspirationalQuotes as $index => $quote): ?>
                <button type="button"
                        class="insp-quote-dot h-2 w-2 rounded-full bg-navy-800/25 dark:bg-white/30"
                        data-quote-dot
                        aria-label="Quote <?= e((string) ($index + 1)) ?>"
                        aria-current="<?= $index === 0 ? 'true' : 'false' ?>"></button>
            <?php endforeach; ?>
        </div>

        <button type="button"
                class="grid h-7 w-7 place-items-center rounded-full text-navy-800/60 transition hover:bg-navy-800/10 hover:text-navy-800 dark:text-white/60 dark:hover:bg-white/10 dark:hover:text-white"
                data-quote-next
                aria-label="Quote berikutnya">
            <i data-lucide="chevron-right" class="h-4 w-4"></i>
        </button>
    </div>
</div>
