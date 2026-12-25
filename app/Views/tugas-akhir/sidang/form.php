<?php

declare(strict_types=1);

/** @var array<string, mixed>|null $mahasiswa */

$deskripsi = 'Ajukan pendaftaran sidang untuk judul tugas akhir yang sudah diterima.';
$aksiLabel = null;
$aksiHref = null;
$aksiModal = null;
require APP_PATH . '/Views/components/page-header.php';
?>
<form method="post" action="<?= e(url('/tugas-akhir/sidang')) ?>" class="space-y-4">
    <?= csrf_field() ?>
    <div>
        <label for="jenis" class="ui-label">Jenis sidang <span class="ui-muted">(wajib diisi, format bebas)</span></label>
        <input id="jenis" name="jenis" type="text" maxlength="100" required class="ui-input">
    </div>
    <div>
        <label for="tanggal" class="ui-label">Tanggal <span class="ui-muted">(opsional, jadwal ditentukan Kaprodi)</span></label>
        <input id="tanggal" name="tanggal" type="date" class="ui-input">
    </div>
    <div>
        <label for="ruang" class="ui-label">Ruang <span class="ui-muted">(opsional)</span></label>
        <input id="ruang" name="ruang" type="text" maxlength="100" class="ui-input">
    </div>
    <div>
        <button type="submit" class="ui-btn ui-btn-primary">
            <i data-lucide="check" class="h-4 w-4"></i>
            Kirim pendaftaran
        </button>
    </div>
</form>
