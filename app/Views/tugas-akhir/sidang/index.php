<?php

declare(strict_types=1);

/** @var array<int, array<string, mixed>> $rows */
/** @var array<string, mixed>|null $mahasiswa */
/** @var bool $bisaAjukan */

$deskripsi = 'Pendaftaran sidang untuk judul tugas akhir yang telah diterima.';
$aksiLabel = null;
$aksiHref = null;
$aksiModal = null;
require APP_PATH . '/Views/components/page-header.php';
?>
<?php if (!empty($syaratSidang)): ?>
    <section class="ui-card mb-6 p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="ui-heading text-sm font-semibold">Persyaratan Bimbingan Sidang</h2>
                <p class="ui-muted mt-0.5 text-xs">Minimal <?= e((string) $syaratSidang['min']) ?> sesi disetujui per dosen pembimbing dan pernyataan selesai dari keduanya.</p>
            </div>
            <span class="ui-badge <?= !empty($syaratSidang['layak']) ? 'ui-badge-success' : 'ui-badge-warning' ?>">
                <?= !empty($syaratSidang['layak']) ? 'Memenuhi Syarat' : 'Belum Memenuhi Syarat' ?>
            </span>
        </div>
        <div class="mt-3 grid gap-2 text-xs sm:grid-cols-2">
            <?php foreach ([1, 2] as $urutanSyarat): ?>
                <?php $dospemSyarat = $syaratSidang['dospem' . $urutanSyarat]; ?>
                <p class="ui-muted">
                    Dospem <?= e((string) $urutanSyarat) ?> (<?= e((string) ($dospemSyarat['nama'] ?? 'Belum ditetapkan')) ?>):
                    <span class="ui-heading font-semibold"><?= e((string) $dospemSyarat['approved']) ?>/<?= e((string) $dospemSyarat['min']) ?></span>
                    &middot; <?= e((string) ($dospemSyarat['status'] ?? 'Dalam Proses')) ?>
                </p>
            <?php endforeach; ?>
        </div>
        <?php if (!empty($syaratSidang['belum'])): ?>
            <ul class="mt-3 space-y-1 text-xs ui-muted">
                <?php foreach ((array) $syaratSidang['belum'] as $belumItem): ?>
                    <li class="flex items-start gap-1.5">
                        <i data-lucide="circle-alert" class="mt-0.5 h-3.5 w-3.5 flex-none text-amber-500"></i>
                        <span><?= e((string) $belumItem) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
<?php endif; ?>

<section class="ui-card p-5">
    <?php if ($rows === []): ?>
        <div class="p-6">
            <?php $icon = 'calendar-days'; $title = 'Belum ada pendaftaran sidang'; $description = 'Ajukan pendaftaran sidang untuk judul tugas akhir yang diterima.'; $actionLabel = !empty($syaratSidang['layak']) ? 'Daftar Sidang' : null; $actionHref = !empty($syaratSidang['layak']) ? url('/tugas-akhir/sidang/tambah') : null; include APP_PATH . '/Views/components/empty-state.php'; ?>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th scope="col">Judul</th>
                        <th scope="col">Jenis</th>
                        <th scope="col">Tanggal</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><p class="ui-text text-xs font-medium"><?= e((string) $row['judul']) ?></p></td>
                            <td class="text-xs"><?= e((string) ($row['jenis'] ?? '-')) ?></td>
                            <td class="text-xs"><?= e($row['tanggal'] !== null ? (string) $row['tanggal'] : '-') ?></td>
                            <td><span class="<?= e(status_badge_class((string) $row['status'])) ?>"><?= e(\App\Services\TugasAkhirService::statusLabel((string) $row['status'])) ?></span></td>
                            <td class="text-right">
                                <a href="<?= e(url('/tugas-akhir/sidang/' . $row['id'])) ?>" class="ui-btn ui-btn-secondary ui-btn-sm">Detail</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
