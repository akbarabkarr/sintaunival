<?php

declare(strict_types=1);

/** @var bool $compact */
$compact = $compact ?? false;
$optionClass = $compact ? 'theme-option px-2' : 'theme-option';
?>
<div data-theme-switcher class="theme-switcher" role="group" aria-label="Pengaturan tema tampilan">
    <button type="button"
            data-theme-option="light"
            class="<?= e($optionClass) ?>"
            aria-pressed="false"
            title="Mode terang">
        <i data-lucide="sun" class="h-3.5 w-3.5"></i>
        <?php if (!$compact): ?><span>Terang</span><?php endif; ?>
    </button>
    <button type="button"
            data-theme-option="dark"
            class="<?= e($optionClass) ?>"
            aria-pressed="false"
            title="Mode gelap">
        <i data-lucide="moon" class="h-3.5 w-3.5"></i>
        <?php if (!$compact): ?><span>Gelap</span><?php endif; ?>
    </button>
    <button type="button"
            data-theme-option="system"
            class="<?= e($optionClass) ?>"
            aria-pressed="false"
            title="Ikuti sistem">
        <i data-lucide="monitor" class="h-3.5 w-3.5"></i>
        <?php if (!$compact): ?><span>Sistem</span><?php endif; ?>
    </button>
</div>
