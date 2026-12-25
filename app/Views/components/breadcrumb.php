<?php

declare(strict_types=1);

$path = current_path();

$labels = [
    '/dashboard' => 'Dasbor',
    '/profil' => 'Profil Saya',
    '/admin/fakultas' => 'Fakultas',
    '/admin/program-studi' => 'Program Studi',
    '/admin/tahun-akademik' => 'Tahun Akademik',
    '/admin/periode-akademik' => 'Periode Akademik',
    '/admin/pengguna' => 'Pengguna',
    '/admin/pengguna/tambah' => 'Tambah Pengguna',
];

$items = [['label' => 'Beranda', 'href' => url('/dashboard')]];

if ($path === '/dashboard') {
    $items = [['label' => 'Dasbor', 'href' => null]];
} elseif (str_starts_with($path, '/admin')) {
    $items[] = ['label' => 'Administrasi', 'href' => null];

    if (isset($labels[$path])) {
        $items[] = ['label' => $labels[$path], 'href' => null];
    } else {
        $items[] = ['label' => 'Halaman', 'href' => null];
    }
} elseif (isset($labels[$path])) {
    $items[] = ['label' => $labels[$path], 'href' => null];
} else {
    $segments = array_values(array_filter(explode('/', $path)));
    $items[] = ['label' => ucwords(str_replace('-', ' ', (string) end($segments))), 'href' => null];
}
?>
<nav aria-label="Breadcrumb" class="min-w-0">
    <ol class="flex items-center gap-1.5 text-xs font-medium">
        <?php foreach ($items as $index => $item): ?>
            <?php if ($index > 0): ?>
                <li aria-hidden="true" class="ui-muted">
                    <i data-lucide="chevron-right" class="h-3 w-3"></i>
                </li>
            <?php endif; ?>
            <li class="min-w-0">
                <?php if ($item['href'] !== null && $index < count($items) - 1): ?>
                    <a href="<?= e($item['href']) ?>" class="ui-muted truncate transition hover:text-[var(--sinta-heading)]">
                        <?= e($item['label']) ?>
                    </a>
                <?php elseif ($index === count($items) - 1): ?>
                    <span class="ui-heading truncate font-semibold" aria-current="page"><?= e($item['label']) ?></span>
                <?php else: ?>
                    <span class="ui-muted truncate"><?= e($item['label']) ?></span>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
</nav>
