<?php

declare(strict_types=1);

/** @var string $deskripsi */
/** @var string $cakupan */
/** @var array<int, array{label:string, href:string, icon?:string, style?:string}> $actions */
/** @var array<string, mixed>|null $currentUser */
/** @var bool|null $minimalBanner */

$currentUser = $currentUser ?? current_user();
$nama = (string) ($currentUser['nama'] ?? 'Pengguna');
$namaDepan = explode(' ', trim($nama))[0] ?: $nama;
$roleName = role_label(primary_role());
$institution = (string) config('app.institution', 'Universitas Al-Khairiyah');
$actions = $actions ?? [];
$minimalBanner = $minimalBanner ?? false;
?>
<section class="ui-card relative overflow-hidden border-0 bg-navy-800 p-6 text-white sm:p-8">
    <div class="pointer-events-none absolute -right-16 -top-24 h-72 w-72 rounded-full bg-accent-500/25 blur-3xl"></div>
    <div class="pointer-events-none absolute -bottom-24 left-1/3 h-64 w-64 rounded-full bg-navy-500/20 blur-3xl"></div>

    <div class="relative z-10 flex flex-col gap-7 lg:flex-row lg:items-end lg:justify-between">
        <div class="min-w-0">
            <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-accent-200">
                <?= e(tanggal_indo(date('Y-m-d'))) ?>
            </p>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-white sm:text-3xl">
                Selamat datang, <?= e($namaDepan) ?>
            </h1>
            <?php if (!$minimalBanner): ?>
                <p class="mt-2 max-w-xl text-sm leading-relaxed text-white/65">
                    <?= e($deskripsi) ?>
                </p>
            <?php endif; ?>
            <?php if (!$minimalBanner): ?>
                <div class="mt-5 flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-[11px] font-semibold text-white backdrop-blur">
                        <i data-lucide="shield-check" class="h-3.5 w-3.5 text-accent-300"></i>
                        <?= e($roleName) ?>
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-white/10 bg-white/[0.06] px-3 py-1 text-[11px] font-medium text-white/70">
                        <i data-lucide="scan-eye" class="h-3.5 w-3.5 text-white/50"></i>
                        <?= e($cakupan) ?>
                    </span>
                    <span class="hidden items-center gap-1.5 rounded-full border border-white/10 bg-white/[0.06] px-3 py-1 text-[11px] font-medium text-white/70 sm:inline-flex">
                        <i data-lucide="landmark" class="h-3.5 w-3.5 text-white/50"></i>
                        <?= e($institution) ?>
                    </span>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($actions !== []): ?>
            <div class="flex flex-wrap items-center gap-2">
                <?php foreach ($actions as $action): ?>
                    <a href="<?= e($action['href']) ?>"
                       class="<?= ($action['style'] ?? '') === 'light'
                           ? 'ui-btn bg-white text-navy-900 transition hover:bg-white/90'
                           : 'ui-btn border border-white/15 bg-white/10 text-white backdrop-blur transition hover:bg-white/15' ?>">
                        <i data-lucide="<?= e($action['icon'] ?? 'arrow-right') ?>" class="h-4 w-4"></i>
                        <?= e($action['label']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
