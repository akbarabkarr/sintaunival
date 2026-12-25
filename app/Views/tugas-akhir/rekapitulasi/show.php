<?php

declare(strict_types=1);

/** @var array<string, mixed>|null $sidang */
/** @var array<string, mixed> $rekap */

$deskripsi = 'Rekapitulasi nilai penilaian per komponen dan total berbobot.';
$aksiLabel = null;
$aksiHref = null;
$aksiModal = null;
require APP_PATH . '/Views/components/page-header.php';
?>
<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0">
        <a href="<?= e(url('/tugas-akhir/rekapitulasi')) ?>" class="inline-flex items-center gap-1.5 text-xs font-medium ui-muted transition hover:text-accent-600">
            <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
            Kembali
        </a>
        <p class="ui-eyebrow mt-3">SINTA WEB</p>
        <h1 class="ui-heading mt-1 text-2xl font-bold tracking-tight"><?= e((string) ($sidang['judul'] ?? '-')) ?></h1>
    </div>
    <span class="ui-badge ui-badge-success">Total: <?= e((string) number_format((float) ($rekap['total'] ?? 0), 2, ',', '.')) ?></span>
</div>

<?php if (!empty($rekap['perPenguji'])): ?>
    <div class="ui-card mb-6 p-5">
        <h2 class="ui-heading text-sm font-semibold">Nilai per penguji</h2>
        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            <?php foreach ($rekap['perPenguji'] as $pengujiRekap): ?>
                <div class="rounded-xl border border-[var(--sinta-border)] p-4">
                    <div class="flex items-center justify-between gap-3">
                        <p class="ui-heading text-sm font-semibold">Penguji <?= e((string) $pengujiRekap['urutan']) ?> &middot; <?= e((string) $pengujiRekap['nama']) ?></p>
                        <span class="ui-badge <?= !empty($pengujiRekap['terkirim']) ? 'ui-badge-success' : 'ui-badge-warning' ?>">
                            <?= !empty($pengujiRekap['terkirim']) ? 'Sudah Dikirim' : 'Belum Dikirim' ?>
                        </span>
                    </div>
                    <p class="ui-muted mt-1 text-[11px]">NIDN <?= e((string) ($pengujiRekap['nidn'] ?? '-')) ?></p>
                    <p class="ui-text mt-2 text-xs">
                        Subtotal tertimbang: <?= $pengujiRekap['subtotal'] !== null ? e(number_format((float) $pengujiRekap['subtotal'], 2, ',', '.')) : '-' ?>
                        &middot; <?= e((string) $pengujiRekap['jumlah']) ?> komponen dinilai
                    </p>
                    <?php if (!empty($pengujiRekap['dinilai_at'])): ?>
                        <p class="ui-muted mt-1 text-[11px]">Terakhir dikirim <?= e(tanggal_indo((string) $pengujiRekap['dinilai_at'], true)) ?></p>
                    <?php endif; ?>
                    <?php if (!empty($pengujiRekap['rekomendasi'])): ?>
                        <p class="ui-muted mt-2 text-xs"><span class="ui-heading font-semibold">Rekomendasi:</span> <?= e((string) $pengujiRekap['rekomendasi']) ?></p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<div class="ui-card p-5">
    <table class="ui-table">
        <thead>
            <tr>
                <th scope="col">Komponen</th>
                <th scope="col">Bobot</th>
                <th scope="col">Nilai per penguji</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach (($rekap['komponen'] ?? []) as $komponen): ?>
                <tr>
                    <td class="text-xs"><?= e((string) $komponen['nama']) ?></td>
                    <td class="text-xs"><?= e(number_format((float) $komponen['bobot'], 2, ',', '.')) ?></td>
                    <td class="text-xs">
                        <?php foreach ($komponen['nilai'] as $dosenId => $nilai): ?>
                            P<?= e((string) $dosenId) ?> = <?= e(number_format((float) $nilai, 2, ',', '.')) ?><br>
                        <?php endforeach; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
