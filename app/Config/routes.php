<?php

declare(strict_types=1);

use App\Controllers\Admin\DosenController;
use App\Controllers\Admin\FakultasController;
use App\Controllers\Admin\KomponenPenilaianController;
use App\Controllers\Admin\MahasiswaController;
use App\Controllers\Admin\PenggunaController;
use App\Controllers\Admin\PeriodeAkademikController;
use App\Controllers\Admin\ProgramStudiController;
use App\Controllers\Admin\TahunAkademikController;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\NotifikasiController;
use App\Controllers\ProfileController;
use App\Controllers\TugasAkhir\ArsipController;
use App\Controllers\TugasAkhir\BimbinganController;
use App\Controllers\TugasAkhir\DokumenAkhirController;
use App\Controllers\TugasAkhir\DokumenController;
use App\Controllers\TugasAkhir\LaporanController;
use App\Controllers\TugasAkhir\MonitoringController;
use App\Controllers\TugasAkhir\PembimbinganController;
use App\Controllers\TugasAkhir\PengajuanController;
use App\Controllers\TugasAkhir\PengajuanSidangController;
use App\Controllers\TugasAkhir\PengaturanController as PengaturanTugasAkhirController;
use App\Controllers\TugasAkhir\RekapitulasiController;
use App\Controllers\TugasAkhir\RevisiController;
use App\Controllers\TugasAkhir\SidangController;
use App\Controllers\TugasAkhir\SidangManajemenController;
use App\Controllers\TugasAkhir\VerifikasiController;
use App\Controllers\TugasAkhir\VerifikasiDokumenController;
use App\Core\Router;
use App\Middleware\AuthMiddleware;
use App\Middleware\GuestMiddleware;
use App\Middleware\PermissionMiddleware;

/**
 * Definisi rute aplikasi.
 * Format middleware: NamaKelas::class atau NamaKelas::class . ':parameter'.
 */
return static function (Router $router): void {
    $authOnly = [AuthMiddleware::class];
    $manageMasterData = [AuthMiddleware::class, PermissionMiddleware::class . ':master-data.manage'];
    $manageUsers = [AuthMiddleware::class, PermissionMiddleware::class . ':users.manage'];

    // Autentikasi
    $router->get('/', [DashboardController::class, 'root']);
    $router->get('/login', [AuthController::class, 'showLogin'], [GuestMiddleware::class]);
    $router->post('/login', [AuthController::class, 'login'], [GuestMiddleware::class]);
    $router->post('/logout', [AuthController::class, 'logout'], $authOnly);

    // Dasbor dan profil
    $router->get('/dashboard', [DashboardController::class, 'index'], $authOnly);
    $router->get('/profil', [ProfileController::class, 'index'], $authOnly);
    $router->post('/profil', [ProfileController::class, 'update'], $authOnly);
    $router->post('/profil/kata-sandi', [ProfileController::class, 'updatePassword'], $authOnly);

    // Fakultas
    $router->get('/admin/fakultas', [FakultasController::class, 'index'], $manageMasterData);
    $router->get('/admin/fakultas/tambah', [FakultasController::class, 'create'], $manageMasterData);
    $router->post('/admin/fakultas', [FakultasController::class, 'store'], $manageMasterData);
    $router->get('/admin/fakultas/{id}/edit', [FakultasController::class, 'edit'], $manageMasterData);
    $router->post('/admin/fakultas/{id}', [FakultasController::class, 'update'], $manageMasterData);
    $router->post('/admin/fakultas/{id}/hapus', [FakultasController::class, 'destroy'], $manageMasterData);

    // Program studi
    $router->get('/admin/program-studi', [ProgramStudiController::class, 'index'], $manageMasterData);
    $router->get('/admin/program-studi/tambah', [ProgramStudiController::class, 'create'], $manageMasterData);
    $router->post('/admin/program-studi', [ProgramStudiController::class, 'store'], $manageMasterData);
    $router->get('/admin/program-studi/{id}/edit', [ProgramStudiController::class, 'edit'], $manageMasterData);
    $router->post('/admin/program-studi/{id}', [ProgramStudiController::class, 'update'], $manageMasterData);
    $router->post('/admin/program-studi/{id}/hapus', [ProgramStudiController::class, 'destroy'], $manageMasterData);

    // Tahun akademik
    $router->get('/admin/tahun-akademik', [TahunAkademikController::class, 'index'], $manageMasterData);
    $router->get('/admin/tahun-akademik/tambah', [TahunAkademikController::class, 'create'], $manageMasterData);
    $router->post('/admin/tahun-akademik', [TahunAkademikController::class, 'store'], $manageMasterData);
    $router->get('/admin/tahun-akademik/{id}/edit', [TahunAkademikController::class, 'edit'], $manageMasterData);
    $router->post('/admin/tahun-akademik/{id}', [TahunAkademikController::class, 'update'], $manageMasterData);
    $router->post('/admin/tahun-akademik/{id}/hapus', [TahunAkademikController::class, 'destroy'], $manageMasterData);

    // Periode akademik
    $router->get('/admin/periode-akademik', [PeriodeAkademikController::class, 'index'], $manageMasterData);
    $router->get('/admin/periode-akademik/tambah', [PeriodeAkademikController::class, 'create'], $manageMasterData);
    $router->post('/admin/periode-akademik', [PeriodeAkademikController::class, 'store'], $manageMasterData);
    $router->get('/admin/periode-akademik/{id}/edit', [PeriodeAkademikController::class, 'edit'], $manageMasterData);
    $router->post('/admin/periode-akademik/{id}', [PeriodeAkademikController::class, 'update'], $manageMasterData);
    $router->post('/admin/periode-akademik/{id}/hapus', [PeriodeAkademikController::class, 'destroy'], $manageMasterData);

    // Komponen penilaian
    $router->get('/admin/komponen-penilaian', [KomponenPenilaianController::class, 'index'], $manageMasterData);
    $router->get('/admin/komponen-penilaian/tambah', [KomponenPenilaianController::class, 'create'], $manageMasterData);
    $router->post('/admin/komponen-penilaian', [KomponenPenilaianController::class, 'store'], $manageMasterData);
    $router->get('/admin/komponen-penilaian/{id}/edit', [KomponenPenilaianController::class, 'edit'], $manageMasterData);
    $router->post('/admin/komponen-penilaian/{id}', [KomponenPenilaianController::class, 'update'], $manageMasterData);
    $router->post('/admin/komponen-penilaian/{id}/hapus', [KomponenPenilaianController::class, 'destroy'], $manageMasterData);

    // Pengguna
    $router->get('/admin/pengguna', [PenggunaController::class, 'index'], $manageUsers);
    $router->get('/admin/pengguna/tambah', [PenggunaController::class, 'create'], $manageUsers);
    $router->post('/admin/pengguna', [PenggunaController::class, 'store'], $manageUsers);
    $router->get('/admin/pengguna/{id}/edit', [PenggunaController::class, 'edit'], $manageUsers);
    $router->post('/admin/pengguna/{id}', [PenggunaController::class, 'update'], $manageUsers);
    $router->post('/admin/pengguna/{id}/status', [PenggunaController::class, 'toggleStatus'], $manageUsers);
    $router->post('/admin/pengguna/{id}/hapus', [PenggunaController::class, 'destroy'], $manageUsers);

    // Mahasiswa
    $router->get('/admin/mahasiswa', [MahasiswaController::class, 'index'], $manageUsers);
    $router->get('/admin/mahasiswa/tambah', [MahasiswaController::class, 'create'], $manageUsers);
    $router->post('/admin/mahasiswa', [MahasiswaController::class, 'store'], $manageUsers);
    $router->get('/admin/mahasiswa/{id}/edit', [MahasiswaController::class, 'edit'], $manageUsers);
    $router->post('/admin/mahasiswa/{id}', [MahasiswaController::class, 'update'], $manageUsers);
    $router->post('/admin/mahasiswa/{id}/hapus', [MahasiswaController::class, 'destroy'], $manageUsers);

    // Dosen
    $router->get('/admin/dosen', [DosenController::class, 'index'], $manageUsers);
    $router->get('/admin/dosen/tambah', [DosenController::class, 'create'], $manageUsers);
    $router->post('/admin/dosen', [DosenController::class, 'store'], $manageUsers);
    $router->get('/admin/dosen/{id}/edit', [DosenController::class, 'edit'], $manageUsers);
    $router->post('/admin/dosen/{id}', [DosenController::class, 'update'], $manageUsers);
    $router->post('/admin/dosen/{id}/hapus', [DosenController::class, 'destroy'], $manageUsers);

    // Notifikasi pengguna
    $router->get('/notifikasi', [NotifikasiController::class, 'page'], $authOnly);
    $router->get('/notifikasi/{id}/buka', [NotifikasiController::class, 'open'], $authOnly);
    $router->post('/notifikasi/baca-semua', [NotifikasiController::class, 'markAllPage'], $authOnly);

    // API notifikasi (Fetch API)
    $router->get('/api/notifikasi', [NotifikasiController::class, 'index'], $authOnly);
    $router->post('/api/notifikasi/baca-semua', [NotifikasiController::class, 'markAllRead'], $authOnly);
    $router->post('/api/notifikasi/{id}/baca', [NotifikasiController::class, 'markRead'], $authOnly);

    // Tugas akhir: pengajuan judul (mahasiswa)
    $taMahasiswa = [AuthMiddleware::class, PermissionMiddleware::class . ':ta.manage.own'];
    $router->get('/tugas-akhir/pengajuan', [PengajuanController::class, 'index'], $taMahasiswa);
    $router->get('/tugas-akhir/pengajuan/tambah', [PengajuanController::class, 'create'], $taMahasiswa);
    $router->post('/tugas-akhir/pengajuan', [PengajuanController::class, 'store'], $taMahasiswa);
    $router->get('/tugas-akhir/pengajuan/{id}', [PengajuanController::class, 'show'], $taMahasiswa);
    $router->get('/tugas-akhir/pengajuan/{id}/edit', [PengajuanController::class, 'edit'], $taMahasiswa);
    $router->post('/tugas-akhir/pengajuan/{id}', [PengajuanController::class, 'update'], $taMahasiswa);
    $router->post('/tugas-akhir/pengajuan/{id}/dokumen', [PengajuanController::class, 'uploadDokumen'], $taMahasiswa);
    $router->post('/tugas-akhir/pengajuan/{id}/dokumen/{dokumenId}/hapus', [PengajuanController::class, 'deleteDokumen'], $taMahasiswa);

    // Tugas akhir: bimbingan (mahasiswa)
    $router->get('/tugas-akhir/bimbingan', [BimbinganController::class, 'index'], $taMahasiswa);
    $router->get('/tugas-akhir/bimbingan/tambah', [BimbinganController::class, 'create'], $taMahasiswa);
    $router->post('/tugas-akhir/bimbingan', [BimbinganController::class, 'store'], $taMahasiswa);
    $router->get('/tugas-akhir/bimbingan/{id}', [BimbinganController::class, 'show'], $taMahasiswa);
    $router->get('/tugas-akhir/bimbingan/{id}/edit', [BimbinganController::class, 'edit'], $taMahasiswa);
    $router->post('/tugas-akhir/bimbingan/{id}', [BimbinganController::class, 'update'], $taMahasiswa);

    // Tugas akhir: verifikasi dan keputusan
    $router->get('/tugas-akhir/verifikasi', [VerifikasiController::class, 'index'], $authOnly);
    $router->get('/tugas-akhir/verifikasi/{id}', [VerifikasiController::class, 'show'], $authOnly);
    $router->post('/tugas-akhir/verifikasi/{id}/keputusan', [VerifikasiController::class, 'decide'], $authOnly);
    $router->post('/tugas-akhir/verifikasi/{id}/terbitkan', [VerifikasiController::class, 'publish'], $authOnly);
    $router->post('/tugas-akhir/verifikasi/{id}/tanggapan', [VerifikasiController::class, 'respond'], $authOnly);

    // Penetapan pembimbing
    $router->post('/tugas-akhir/verifikasi/{id}/pembimbing', [VerifikasiController::class, 'assign'], $authOnly);
    $router->post('/tugas-akhir/verifikasi/{id}/pembimbing/{pembimbingId}/lepas', [VerifikasiController::class, 'release'], $authOnly);

    // Tugas akhir: peninjauan bimbingan oleh dosen
    $router->get('/tugas-akhir/pembimbingan', [PembimbinganController::class, 'index'], $authOnly);
    $router->get('/tugas-akhir/pembimbingan/{id}', [PembimbinganController::class, 'show'], $authOnly);
    $router->post('/tugas-akhir/pembimbingan/{id}/selesai', [PembimbinganController::class, 'complete'], $authOnly);
    $router->get('/tugas-akhir/tinjauan-bimbingan/{id}', [PembimbinganController::class, 'review'], $authOnly);
    $router->post('/tugas-akhir/tinjauan-bimbingan/{id}', [PembimbinganController::class, 'respond'], $authOnly);

    // Tugas akhir: monitoring program studi dan fakultas
    $router->get('/tugas-akhir/monitoring', [MonitoringController::class, 'index'], [AuthMiddleware::class, PermissionMiddleware::class . ':ta.monitor']);

    // Tugas akhir: laporan akademik
    $router->get('/tugas-akhir/laporan', [LaporanController::class, 'index'], $authOnly);
    $router->get('/tugas-akhir/laporan/ekspor', [LaporanController::class, 'export'], $authOnly);

    // Pengaturan kebijakan tugas akhir
    $router->get('/admin/pengaturan-tugas-akhir', [PengaturanTugasAkhirController::class, 'index'], $manageMasterData);
    $router->post('/admin/pengaturan-tugas-akhir', [PengaturanTugasAkhirController::class, 'update'], $manageMasterData);

    // Unduhan dokumen tugas akhir (hak akses diperiksa controller)
    $router->get('/tugas-akhir/dokumen/pengajuan/{id}', [DokumenController::class, 'pengajuan'], $authOnly);
    $router->get('/tugas-akhir/dokumen/bimbingan/{id}', [DokumenController::class, 'bimbingan'], $authOnly);
    $router->get('/tugas-akhir/dokumen/persyaratan/{id}', [DokumenController::class, 'persyaratan'], $authOnly);
    $router->get('/tugas-akhir/dokumen/revisi/{id}', [DokumenController::class, 'revisi'], $authOnly);
    $router->get('/tugas-akhir/dokumen/akhir/{id}', [DokumenController::class, 'akhir'], $authOnly);

    // Tugas akhir: revisi pascasidang
    $router->get('/tugas-akhir/revisi', [RevisiController::class, 'index'], $authOnly);
    $router->get('/tugas-akhir/revisi/{id}', [RevisiController::class, 'show'], $authOnly);
    $router->post('/tugas-akhir/revisi/{id}/dokumen', [RevisiController::class, 'upload'], $taMahasiswa);
    $router->post('/tugas-akhir/revisi/{id}/tanggapan', [RevisiController::class, 'respond'], $taMahasiswa);
    $router->post('/tugas-akhir/revisi/{id}/catatan', [RevisiController::class, 'note'], $authOnly);
    $router->post('/tugas-akhir/revisi/{id}/verifikasi', [RevisiController::class, 'verify'], $authOnly);
    $router->post('/tugas-akhir/sidang/{id}/revisi', [RevisiController::class, 'store'], $authOnly);

    // Tugas akhir: dokumen akhir (mahasiswa)
    $router->get('/tugas-akhir/dokumen-akhir', [DokumenAkhirController::class, 'index'], $taMahasiswa);
    $router->post('/tugas-akhir/dokumen-akhir', [DokumenAkhirController::class, 'store'], $taMahasiswa);

    // Tugas akhir: verifikasi dokumen akhir (admin, kaprodi, dekan)
    $router->get('/tugas-akhir/verifikasi-dokumen', [VerifikasiDokumenController::class, 'index'], $authOnly);
    $router->get('/tugas-akhir/verifikasi-dokumen/{id}', [VerifikasiDokumenController::class, 'show'], $authOnly);
    $router->post('/tugas-akhir/verifikasi-dokumen/dokumen/{id}', [VerifikasiDokumenController::class, 'decide'], $authOnly);

    // Tugas akhir: arsip digital
    $router->get('/tugas-akhir/arsip', [ArsipController::class, 'index'], $authOnly);
    $router->get('/tugas-akhir/arsip/buat/{id}', [ArsipController::class, 'create'], $authOnly);
    $router->post('/tugas-akhir/arsip', [ArsipController::class, 'store'], $authOnly);
    $router->get('/tugas-akhir/arsip/{id}', [ArsipController::class, 'show'], $authOnly);

    // Tugas akhir: manajemen pendaftaran sidang (Kaprodi, Dekan, Admin)
    $manageSidang = [AuthMiddleware::class];
    $router->get('/tugas-akhir/sidang/manajemen', [SidangManajemenController::class, 'index'], $manageSidang);
    $router->get('/tugas-akhir/sidang/manajemen/{id}', [SidangManajemenController::class, 'show'], $manageSidang);
    $router->post('/tugas-akhir/sidang/{id}/jadwal', [SidangManajemenController::class, 'update'], $manageSidang);
    $router->post('/tugas-akhir/sidang/{id}/penguji', [SidangManajemenController::class, 'assignPenguji'], $manageSidang);
    $router->post('/tugas-akhir/sidang/{id}/penguji/{pengujiId}/lepas', [SidangManajemenController::class, 'releasePenguji'], $manageSidang);

    // Tugas akhir: pendaftaran sidang (mahasiswa)
    $router->get('/tugas-akhir/sidang', [SidangController::class, 'index'], $taMahasiswa);
    $router->get('/tugas-akhir/sidang/tambah', [SidangController::class, 'create'], $taMahasiswa);
    $router->post('/tugas-akhir/sidang', [SidangController::class, 'store'], $taMahasiswa);
    $router->get('/tugas-akhir/sidang/{id}', [SidangController::class, 'show'], $taMahasiswa);
    $router->post('/tugas-akhir/sidang/{id}/dokumen', [SidangController::class, 'uploadDokumen'], $taMahasiswa);
    $router->post('/tugas-akhir/sidang/{id}/dokumen/{dokumenId}/hapus', [SidangController::class, 'deleteDokumen'], $taMahasiswa);

    // Tugas akhir: penguji sidang dan penilaian komponen
    $router->get('/tugas-akhir/pengajuan-sidang', [PengajuanSidangController::class, 'index'], $manageSidang);
    $router->get('/tugas-akhir/pengajuan-sidang/{id}', [PengajuanSidangController::class, 'show'], $manageSidang);
    $router->post('/tugas-akhir/pengajuan-sidang/{id}/nilai', [PengajuanSidangController::class, 'store'], $manageSidang);

    // Tugas akhir: rekapitulasi penilaian
    $router->get('/tugas-akhir/rekapitulasi', [RekapitulasiController::class, 'index'], $manageSidang);
    $router->get('/tugas-akhir/rekapitulasi/{id}', [RekapitulasiController::class, 'show'], $manageSidang);
};
