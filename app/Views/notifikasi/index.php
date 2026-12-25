<?php

declare(strict_types=1);

/** @var array<int, array<string, mixed>> $items */
/** @var bool $hanyaBelum */
/** @var int $unread */

$deskripsi = 'Seluruh pembaruan pengajuan, bimbingan, sidang, revisi, dan pengarsipan tugas akhir.';
$aksiLabel = null;
$aksiHref = null;
$aksiModal = null;
require APP_PATH . '/Views/components/page-header.php';

$icons = [
    'success' => 'circle-check',
    'danger' => 'circle-alert',
    'warning' => 'triangle-alert',
    'info' => 'info',
];
$tones = [
    'success' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-300',
    'danger' => 'bg-rose-500/10 text-rose-600 dark:text-rose-300',
    'warning' => 'bg-amber-500/10 text-amber-600 dark:text-amber-300',
    'info' => 'bg-accent-500/10 text-accent-600 dark:text-accent-300',
];
?>
<div class="flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap items-center gap-2">
        <a href="<?= e(url('/notifikasi')) ?>" class="ui-badge <?= $hanyaBelum ? 'ui-badge-neutral' : 'ui-badge-accent' ?>">Semua</a>
        <a href="<?= e(url('/notifikasi?status=belum')) ?>" class="ui-badge <?= $hanyaBelum ? 'ui-badge-accent' : 'ui-badge-neutral' ?>">Belum dibaca</a>
        <span class="ui-badge ui-badge-warning"><?= e((string) $unread) ?> belum dibaca</span>
    </div>

    <?php if ($unread > 0): ?>
        <form method="post" action="<?= e(url('/notifikasi/baca-semua')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="ui-btn ui-btn-secondary ui-btn-sm">
                <i data-lucide="check-check" class="h-3.5 w-3.5"></i>
                Tandai semua dibaca
            </button>
        </form>
    <?php endif; ?>
</div>

<section class="ui-card overflow-hidden">
    <?php if ($items === []): ?>
        <div class="p-6">
            <?php $icon = 'bell-off'; $title = $hanyaBelum ? 'Tidak ada notifikasi belum dibaca' : 'Belum ada notifikasi'; $description = 'Pembaruan penting akan muncul di sini dan pada lonceng notifikasi.'; $actionLabel = null; $actionHref = null; include APP_PATH . '/Views/components/empty-state.php'; ?>
        </div>
    <?php else: ?>
        <ul class="divide-y divide-[var(--sinta-border)]">
            <?php foreach ($items as $row): ?>
                <?php
                $tipe = (string) $row['tipe'];
                $icon = $icons[$tipe] ?? $icons['info'];
                $tone = $tones[$tipe] ?? $tones['info'];
                $dibaca = $row['dibaca_at'] !== null;
                ?>
                <li class="flex flex-col gap-3 p-4 sm:flex-row sm:items-start sm:justify-between sm:p-5 <?= $dibaca ? '' : 'bg-accent-500/[0.035]' ?>">
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="grid h-10 w-10 flex-none place-items-center rounded-xl <?= e($tone) ?>">
                            <i data-lucide="<?= e($icon) ?>" class="h-4.5 w-4.5"></i>
                        </span>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="ui-heading text-sm font-semibold"><?= e((string) $row['judul']) ?></p>
                                <?php if (!$dibaca): ?>
                                    <span class="h-1.5 w-1.5 rounded-full bg-accent-500" aria-label="Belum dibaca"></span>
                                <?php endif; ?>
                            </div>
                            <p class="ui-text mt-1 text-xs leading-relaxed"><?= e((string) $row['pesan']) ?></p>
                            <p class="ui-muted mt-1.5 text-[10px]"><?= e(tanggal_indo((string) $row['created_at'], true)) ?></p>
                        </div>
                    </div>

                    <?php if (!empty($row['tautan'])): ?>
                        <a href="<?= e(url('/notifikasi/' . $row['id'] . '/buka')) ?>" class="ui-btn ui-btn-secondary ui-btn-sm flex-none">
                            Buka
                            <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                        </a>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
