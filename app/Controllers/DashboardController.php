<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Models\Dosen;
use App\Models\LogAktivitas;
use App\Models\Mahasiswa;
use App\Models\Notifikasi;
use App\Models\TahunAkademik;

/**
 * Dasbor per role. Semua angka berasal dari tabel aplikasi; tidak ada data contoh.
 */
final class DashboardController extends Controller
{
    public function root(Request $request): Response
    {
        return $this->redirect(Auth::check() ? '/dashboard' : '/login');
    }

    public function index(Request $request): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return $this->redirect('/login');
        }

        $data = match (true) {
            Auth::hasRole('admin') => $this->adminData($user),
            Auth::hasRole('mahasiswa') => $this->mahasiswaData($user),
            Auth::hasRole('dekan') => $this->dekanData($user),
            Auth::hasRole('kaprodi') => $this->kaprodiData($user),
            default => $this->dosenData($user),
        };

        $data['judul'] = 'Dasbor';
        $data['notifikasi'] = (new Notifikasi())->jumlahBelumDibaca((int) $user['id']);

        return $this->view($data['view'], $data);
    }

    /** @param array<string, mixed> $user */
    private function adminData(array $user): array
    {
        $db = db();
        $statistik = [
            $this->stat('Total Pengguna', $this->scalar('SELECT COUNT(*) FROM users'), 'users', 'navy', 'Seluruh akun terdaftar'),
            $this->stat('Mahasiswa', $this->scalar('SELECT COUNT(*) FROM mahasiswa'), 'graduation-cap', 'accent', 'Profil mahasiswa aktif dan nonaktif'),
            $this->stat('Dosen', $this->scalar('SELECT COUNT(*) FROM dosen'), 'user-check', 'violet', 'Termasuk Kaprodi dan Dekan'),
            $this->stat('Fakultas', $this->scalar('SELECT COUNT(*) FROM fakultas'), 'landmark', 'amber', 'Struktur akademik universitas'),
            $this->stat('Program Studi', $this->scalar('SELECT COUNT(*) FROM program_studi'), 'school', 'accent', 'Tersebar pada seluruh fakultas'),
        ];

        $userRoles = [];
        $roleColors = ['admin' => '#142B4A', 'mahasiswa' => '#3B82F6', 'dosen' => '#10B981', 'kaprodi' => '#F59E0B', 'dekan' => '#8B5CF6'];
        foreach ($db->select(
            'SELECT r.slug, r.nama, COUNT(ur.user_id) AS total
             FROM roles r LEFT JOIN user_roles ur ON ur.role_id = r.id
             GROUP BY r.id, r.slug, r.nama ORDER BY r.id'
        ) as $row) {
            $userRoles[] = [
                'label' => $row['nama'],
                'value' => (int) $row['total'],
                'color' => $roleColors[$row['slug']] ?? '#64748B',
            ];
        }

        $statusPengajuan = [];
        $statusColors = ['draft' => '#94A3B8', 'diajukan' => '#F59E0B', 'diverifikasi' => '#3B82F6', 'diterima' => '#10B981', 'ditolak' => '#F43F5E', 'revisi' => '#8B5CF6'];
        foreach ($db->select('SELECT status, COUNT(*) AS total FROM pengajuan_judul GROUP BY status ORDER BY total DESC') as $row) {
            $statusPengajuan[] = [
                'label' => ucfirst(str_replace('_', ' ', (string) $row['status'])),
                'value' => (int) $row['total'],
                'color' => $statusColors[$row['status']] ?? '#64748B',
            ];
        }

        $tahunAkademik = (new TahunAkademik())->allOrdered();
        $periodeAktif = $db->selectOne(
            "SELECT pa.*, ta.kode AS tahun FROM periode_akademik pa
             INNER JOIN tahun_akademik ta ON ta.id = pa.tahun_akademik_id
             WHERE pa.is_active = 1 ORDER BY pa.tanggal_mulai DESC LIMIT 1"
        );

        $ringkasanMaster = [
            ['label' => 'Fakultas', 'total' => $this->scalar('SELECT COUNT(*) FROM fakultas'), 'ikon' => 'landmark', 'href' => '/admin/fakultas'],
            ['label' => 'Program Studi', 'total' => $this->scalar('SELECT COUNT(*) FROM program_studi'), 'ikon' => 'school', 'href' => '/admin/program-studi'],
            ['label' => 'Tahun Akademik', 'total' => $this->scalar('SELECT COUNT(*) FROM tahun_akademik'), 'ikon' => 'calendar-days', 'href' => '/admin/tahun-akademik'],
            ['label' => 'Periode Akademik', 'total' => $this->scalar('SELECT COUNT(*) FROM periode_akademik'), 'ikon' => 'calendar-range', 'href' => '/admin/periode-akademik'],
            ['label' => 'Komponen Penilaian', 'total' => $this->scalar('SELECT COUNT(*) FROM komponen_penilaian'), 'ikon' => 'list-checks', 'href' => '/admin/komponen-penilaian'],
        ];

        $storage = $this->directoryStats(STORAGE_PATH . '/uploads');

        return [
            'view' => 'dashboard/admin',
            'cakupan' => 'Administrasi sistem',
            'deskripsi' => 'Pantau pengguna, data master, dan kapasitas penyimpanan dokumen.',
            'actions' => [
                ['label' => 'Kelola Pengguna', 'href' => '/admin/pengguna', 'icon' => 'users'],
                ['label' => 'Tambah Pengguna', 'href' => '/admin/pengguna/tambah', 'icon' => 'user-plus', 'style' => 'light'],
            ],
            'statistik' => $statistik,
            'userRoles' => $userRoles,
            'statusPengajuan' => $statusPengajuan,
            'tahunAkademik' => $tahunAkademik,
            'periodeAktif' => $periodeAktif,
            'ringkasanMaster' => $ringkasanMaster,
            'storage' => $storage,
        ];
    }

    /** @param array<string, mixed> $user */
    private function mahasiswaData(array $user): array
    {
        $db = db();
        $mahasiswa = (new Mahasiswa())->findByUserId((int) $user['id']);
        $base = [
            'view' => 'dashboard/mahasiswa',
            'cakupan' => 'Program studi belum terhubung',
            'deskripsi' => 'Ikuti perkembangan pengajuan judul, bimbingan, sidang, dan revisi Anda.',
            'actions' => [
                ['label' => 'Pengajuan Judul', 'href' => '/tugas-akhir/pengajuan', 'icon' => 'file-plus-2'],
                ['label' => 'Bimbingan', 'href' => '/tugas-akhir/bimbingan', 'icon' => 'messages-square', 'style' => 'light'],
            ],
            'catatanProfil' => null,
            'statistik' => [],
            'pengajuan' => null,
            'pembimbing' => [],
            'jadwal' => [],
            'revisi' => [],
            'aktivitas' => [],
            'checklist' => [],
            'progress' => 0,
            'nextAction' => ['label' => 'Lengkapi profil mahasiswa', 'description' => 'Profil mahasiswa belum tersedia. Hubungi administrator.', 'href' => '/profil', 'icon' => 'user-cog'],
            'syaratSidang' => null,
        ];

        if ($mahasiswa === null) {
            $base['catatanProfil'] = 'Profil mahasiswa tidak ditemukan untuk akun ini.';
            return $base;
        }

        $detail = (new Mahasiswa())->detail((int) $mahasiswa['id']) ?? $mahasiswa;
        $mahasiswaId = (int) $mahasiswa['id'];
        $base['cakupan'] = trim((string) ($detail['prodi_nama'] ?? 'Program studi'))
            . (!empty($detail['fakultas_nama']) ? ' · ' . $detail['fakultas_nama'] : '');

        $pengajuanRows = $db->select(
            'SELECT p.*, pa.nama AS periode FROM pengajuan_judul p
             LEFT JOIN periode_akademik pa ON pa.id = p.periode_akademik_id
             WHERE p.mahasiswa_id = ? ORDER BY p.created_at DESC',
            [$mahasiswaId]
        );

        $pengajuan = null;
        foreach ($pengajuanRows as $row) {
            if ($row['status'] === 'diterima') {
                $pengajuan = $row;
                break;
            }
        }
        $pengajuan ??= $pengajuanRows[0] ?? null;
        $pengajuanId = (int) ($pengajuan['id'] ?? 0);
        $sudahDiterbitkan = !empty($pengajuan['diterbitkan_at'] ?? null);

        $pembimbing = $pengajuanId > 0 && $sudahDiterbitkan ? $db->select(
            "SELECT pb.urutan, pb.status, d.nidn, u.nama, u.email
             FROM pembimbing pb
             INNER JOIN dosen d ON d.id = pb.dosen_id
             INNER JOIN users u ON u.id = d.user_id
             WHERE pb.pengajuan_judul_id = ? AND pb.status = 'aktif' ORDER BY pb.urutan",
            [$pengajuanId]
        ) : [];

        $bimbingan = $pengajuanId > 0 ? $db->select(
            'SELECT b.*, u.nama AS pembimbing_nama FROM bimbingan b
             INNER JOIN pembimbing pb ON pb.id = b.pembimbing_id
             INNER JOIN dosen d ON d.id = pb.dosen_id
             INNER JOIN users u ON u.id = d.user_id
             WHERE pb.pengajuan_judul_id = ? ORDER BY b.tanggal DESC, b.id DESC',
            [$pengajuanId]
        ) : [];
        $bimbinganDisetujui = count(array_filter($bimbingan, static fn (array $b): bool => $b['status'] === 'disetujui'));
        $bimbinganMenunggu = count(array_filter($bimbingan, static fn (array $b): bool => $b['status'] === 'diajukan'));
        $bimbinganTotal = count($bimbingan);

        $sidang = $pengajuanId > 0 ? $db->select(
            'SELECT s.*, pa.nama AS periode FROM sidang s
             LEFT JOIN periode_akademik pa ON pa.id = s.periode_akademik_id
             WHERE s.pengajuan_judul_id = ? ORDER BY s.tanggal DESC, s.id DESC',
            [$pengajuanId]
        ) : [];

        $revisi = $pengajuanId > 0 ? $db->select(
            "SELECT r.*, s.tanggal AS sidang_tanggal, s.jenis AS sidang_jenis
             FROM revisi r INNER JOIN sidang s ON s.id = r.sidang_id
             WHERE s.pengajuan_judul_id = ? AND r.status = 'terbuka'
             ORDER BY r.batas_waktu ASC, r.id DESC",
            [$pengajuanId]
        ) : [];

        $adaDokumen = $pengajuanId > 0 && $this->scalar(
            "SELECT COUNT(*) FROM dokumen_akhir WHERE pengajuan_judul_id = ? AND status <> 'ditolak'",
            [$pengajuanId]
        ) > 0;
        $adaArsip = $pengajuanId > 0 && $this->scalar('SELECT COUNT(*) FROM arsip_ta WHERE pengajuan_judul_id = ?', [$pengajuanId]) > 0;
        $adaSidang = $sidang !== [];

        $checklist = [
            ['label' => 'Judul tugas akhir disetujui', 'done' => ($pengajuan['status'] ?? '') === 'diterima', 'hint' => 'Menunggu keputusan pengajuan judul.', 'icon' => 'file-check-2'],
            ['label' => 'Pembimbing ditetapkan', 'done' => $pembimbing !== [], 'hint' => 'Penetapan dilakukan program studi.', 'icon' => 'user-check'],
            ['label' => 'Bimbingan tercatat', 'done' => $bimbinganDisetujui > 0, 'hint' => 'Belum ada bimbingan yang disetujui pembimbing.', 'icon' => 'messages-square'],
            ['label' => 'Sidang terjadwal', 'done' => $adaSidang, 'hint' => 'Sidang belum didaftarkan atau dijadwalkan.', 'icon' => 'presentation'],
            ['label' => 'Revisi selesai', 'done' => $adaSidang && $revisi === [], 'hint' => $revisi !== [] ? count($revisi) . ' revisi masih terbuka.' : 'Belum ada sidang yang menghasilkan revisi.', 'icon' => 'file-pen'],
            ['label' => 'Dokumen akhir diunggah', 'done' => $adaDokumen, 'hint' => 'Dokumen akhir belum tersedia.', 'icon' => 'file-up'],
            ['label' => 'Arsip tugas akhir', 'done' => $adaArsip, 'hint' => 'Pengarsipan belum dilakukan.', 'icon' => 'archive'],
        ];
        $progress = (int) round((count(array_filter($checklist, static fn (array $c): bool => $c['done'])) / count($checklist)) * 100);

        $jadwal = [];
        foreach ($bimbingan as $row) {
            if (($row['tanggal'] ?? '') >= date('Y-m-d')) {
                $jadwal[] = [
                    'jenis' => 'Bimbingan',
                    'judul' => $row['topik'],
                    'tanggal' => $row['tanggal'],
                    'status' => $row['status'],
                    'meta' => $row['pembimbing_nama'],
                ];
            }
        }
        foreach ($sidang as $row) {
            if (($row['tanggal'] ?? '') >= date('Y-m-d H:i:s')) {
                $jadwal[] = [
                    'jenis' => 'Sidang',
                    'judul' => $row['jenis'] ?? 'Sidang tugas akhir',
                    'tanggal' => $row['tanggal'],
                    'status' => $row['status'],
                    'meta' => $row['ruang'] ?? 'Ruang belum ditentukan',
                ];
            }
        }
        usort($jadwal, static fn (array $a, array $b): int => strcmp((string) $a['tanggal'], (string) $b['tanggal']));

        $nextAction = $this->mahasiswaNextAction($checklist, $pengajuan, $revisi, $pengajuanId);
        $statusJudul = $pengajuan !== null ? ucfirst(str_replace('_', ' ', (string) $pengajuan['status'])) : 'Belum ada';

        $base['statistik'] = [
            $this->stat('Status Judul', $statusJudul, 'file-text', 'navy', $pengajuan['periode'] ?? 'Belum ada pengajuan'),
            $this->stat('Bimbingan Disetujui', $bimbinganDisetujui, 'messages-square', 'accent', count($bimbingan) . ' sesi tercatat'),
            $this->stat('Sidang', count($sidang), 'presentation', 'violet', $sidang[0]['status'] ?? 'Belum dijadwalkan'),
            $this->stat('Revisi Terbuka', count($revisi), 'file-pen', 'amber', count($revisi) > 0 ? 'Perlu diselesaikan' : 'Tidak ada revisi'),
        ];
        $base['pengajuan'] = $pengajuan;
        $base['pengajuanRows'] = $pengajuanRows;
        $base['syaratSidang'] = $pengajuan !== null && (string) ($pengajuan['status'] ?? '') === 'diterima'
            ? \App\Services\TugasAkhirService::syaratSidang((int) $pengajuan['id'])
            : null;
        $base['pembimbing'] = $pembimbing;
        $base['bimbingan'] = array_slice($bimbingan, 0, 5);
        $base['bimbinganTotal'] = $bimbinganTotal;
        $base['bimbinganDisetujui'] = $bimbinganDisetujui;
        $base['bimbinganMenunggu'] = $bimbinganMenunggu;
        $base['bimbinganProgress'] = persen($bimbinganDisetujui, \App\Services\TugasAkhirService::minBimbingan());
        $base['sidang'] = $sidang;
        $base['jadwal'] = array_slice($jadwal, 0, 6);
        $base['revisi'] = $revisi;
        $base['aktivitas'] = $db->select(
            'SELECT aksi, deskripsi, created_at FROM log_aktivitas WHERE user_id = ? ORDER BY created_at DESC LIMIT 7',
            [(int) $user['id']]
        );
        $base['checklist'] = $checklist;
        $base['progress'] = $progress;
        $base['nextAction'] = $nextAction;

        return $base;
    }

    /** @param array<string, mixed> $user */
    private function dosenData(array $user): array
    {
        $dosen = (new Dosen())->findByUserId((int) $user['id']);

        if ($dosen === null) {
            return [
                'view' => 'dashboard/dosen',
                'cakupan' => 'Profil dosen belum tersedia',
                'deskripsi' => 'Pantau bimbingan dan pengujian tugas akhir mahasiswa.',
                'actions' => [['label' => 'Profil Saya', 'href' => '/profil', 'icon' => 'user-round']],
                'catatanProfil' => 'Profil dosen tidak ditemukan untuk akun ini.',
                'statistik' => [],
                'tugasPembimbing' => ['advisees' => [], 'menunggu' => [], 'jadwal' => [], 'aktivitas' => []],
                'tugasPenguji' => ['sidang' => [], 'revisi' => [], 'penilaian' => []],
            ];
        }

        $detail = (new Dosen())->detail((int) $dosen['id']) ?? $dosen;
        $tasks = $this->dosenTasks((int) $dosen['id']);

        return [
            'view' => 'dashboard/dosen',
            'cakupan' => trim((string) ($detail['prodi_nama'] ?? 'Program studi'))
                . (!empty($detail['fakultas_nama']) ? ' · ' . $detail['fakultas_nama'] : ''),
            'deskripsi' => 'Tugas pembimbing dan penguji dipisahkan agar fokus kerja lebih jelas.',
            'actions' => [
                ['label' => 'Buka Pembimbingan', 'href' => '/tugas-akhir/pembimbingan', 'icon' => 'book-open'],
                ['label' => 'Profil Saya', 'href' => '/profil', 'icon' => 'user-round', 'style' => 'light'],
            ],
            'catatanProfil' => null,
            'statistik' => [
                $this->stat('Mahasiswa Bimbingan', count($tasks['advisees']), 'users', 'navy', 'Pembimbing aktif'),
                $this->stat('Bimbingan Menunggu', count($tasks['menunggu']), 'inbox', 'accent', 'Perlu persetujuan'),
                $this->stat('Sidang sebagai Penguji', count($tasks['sidang']), 'presentation', 'violet', 'Seluruh penugasan'),
                $this->stat('Penilaian Belum Selesai', count($tasks['penilaian']), 'clipboard-check', 'amber', 'Berdasarkan komponen aktif'),
            ],
            'tugasPembimbing' => [
                'advisees' => $tasks['advisees'],
                'menunggu' => $tasks['menunggu'],
                'jadwal' => $tasks['jadwal'],
                'aktivitas' => $tasks['aktivitas'],
            ],
            'tugasPenguji' => [
                'sidang' => $tasks['sidang'],
                'revisi' => $tasks['revisi'],
                'penilaian' => $tasks['penilaian'],
            ],
        ];
    }

    /**
     * Data tugas dosen yang dipakai juga oleh Kaprodi dan Dekan.
     *
     * @return array<string, array<int, array<string, mixed>>>
     */
    private function dosenTasks(int $dosenId): array
    {
        $db = db();

        $advisees = $db->select(
            "SELECT pb.id AS pembimbing_id, pb.urutan, p.id AS pengajuan_id, p.judul, p.status,
                    m.nim, u.nama, ps.nama AS prodi,
                    (SELECT COUNT(*) FROM bimbingan b WHERE b.pembimbing_id = pb.id) AS total_bimbingan,
                    (SELECT COUNT(*) FROM bimbingan b WHERE b.pembimbing_id = pb.id AND b.status = 'disetujui') AS disetujui,
                    (SELECT COUNT(*) FROM bimbingan b WHERE b.pembimbing_id = pb.id AND b.status = 'diajukan') AS menunggu
             FROM pembimbing pb
             INNER JOIN pengajuan_judul p ON p.id = pb.pengajuan_judul_id
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN users u ON u.id = m.user_id
             INNER JOIN program_studi ps ON ps.id = m.program_studi_id
             WHERE pb.dosen_id = ? AND pb.status = 'aktif' ORDER BY u.nama",
            [$dosenId]
        );

        $menunggu = $db->select(
            "SELECT b.id, b.tanggal, b.topik, b.status, p.judul, m.nim, u.nama AS mahasiswa
             FROM bimbingan b
             INNER JOIN pembimbing pb ON pb.id = b.pembimbing_id
             INNER JOIN pengajuan_judul p ON p.id = pb.pengajuan_judul_id
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN users u ON u.id = m.user_id
             WHERE pb.dosen_id = ? AND pb.status = 'aktif' AND b.status = 'diajukan'
             ORDER BY b.tanggal ASC, b.id ASC",
            [$dosenId]
        );

        $jadwal = $db->select(
            "SELECT b.id, b.tanggal, b.topik, b.status, p.judul, m.nim, u.nama AS mahasiswa
             FROM bimbingan b
             INNER JOIN pembimbing pb ON pb.id = b.pembimbing_id
             INNER JOIN pengajuan_judul p ON p.id = pb.pengajuan_judul_id
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN users u ON u.id = m.user_id
             WHERE pb.dosen_id = ? AND pb.status = 'aktif' AND b.status IN ('diajukan', 'disetujui') AND b.tanggal >= CURDATE()
             ORDER BY b.tanggal ASC LIMIT 8",
            [$dosenId]
        );

        $aktivitas = $db->select(
            "SELECT b.tanggal, b.topik, b.status, b.created_at, m.nim, u.nama AS mahasiswa
             FROM bimbingan b
             INNER JOIN pembimbing pb ON pb.id = b.pembimbing_id
             INNER JOIN pengajuan_judul p ON p.id = pb.pengajuan_judul_id
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN users u ON u.id = m.user_id
             WHERE pb.dosen_id = ? AND pb.status = 'aktif' ORDER BY b.created_at DESC, b.id DESC LIMIT 7",
            [$dosenId]
        );

        $sidang = $db->select(
            'SELECT s.id, s.jenis, s.tanggal, s.ruang, s.status, p.judul, m.nim, u.nama, pa.nama AS periode
             FROM penguji pg
             INNER JOIN sidang s ON s.id = pg.sidang_id
             INNER JOIN pengajuan_judul p ON p.id = s.pengajuan_judul_id
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN users u ON u.id = m.user_id
             LEFT JOIN periode_akademik pa ON pa.id = s.periode_akademik_id
             WHERE pg.dosen_id = ? ORDER BY s.tanggal DESC, s.id DESC',
            [$dosenId]
        );

        $revisi = $db->select(
            "SELECT r.id, r.catatan, r.batas_waktu, r.status, s.jenis AS sidang_jenis, s.tanggal,
                    p.judul, m.nim, u.nama
             FROM revisi r
             INNER JOIN sidang s ON s.id = r.sidang_id
             INNER JOIN pengajuan_judul p ON p.id = s.pengajuan_judul_id
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN users u ON u.id = m.user_id
             WHERE r.status = 'terbuka'
               AND (EXISTS (SELECT 1 FROM pembimbing pb WHERE pb.pengajuan_judul_id = p.id AND pb.dosen_id = ?)
                    OR EXISTS (SELECT 1 FROM penguji pg WHERE pg.sidang_id = s.id AND pg.dosen_id = ?))
             ORDER BY r.batas_waktu ASC, r.id DESC",
            [$dosenId, $dosenId]
        );

        $penilaian = array_values(array_filter(
            $db->select(
                "SELECT s.id, s.jenis, s.tanggal, p.judul, m.nim, u.nama,
                        (SELECT COUNT(*) FROM penilaian pn WHERE pn.sidang_id = s.id AND pn.dosen_id = ?) AS dinilai,
                        (SELECT COUNT(*) FROM komponen_penilaian kp WHERE kp.is_active = 1) AS komponen
                 FROM penguji pg
                 INNER JOIN sidang s ON s.id = pg.sidang_id
                 INNER JOIN pengajuan_judul p ON p.id = s.pengajuan_judul_id
                 INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
                 INNER JOIN users u ON u.id = m.user_id
                 WHERE pg.dosen_id = ? AND s.status IN ('dijadwalkan', 'berlangsung', 'selesai')
                 ORDER BY s.tanggal ASC",
                [$dosenId, $dosenId]
            ),
            static fn (array $row): bool => (int) $row['komponen'] > 0 && (int) $row['dinilai'] < (int) $row['komponen']
        ));

        return [
            'advisees' => $advisees,
            'menunggu' => $menunggu,
            'jadwal' => $jadwal,
            'aktivitas' => $aktivitas,
            'sidang' => $sidang,
            'revisi' => $revisi,
            'penilaian' => $penilaian,
        ];
    }

    /** @param array<string, mixed> $user */
    private function kaprodiData(array $user): array
    {
        $db = db();
        $dosen = (new Dosen())->findByUserId((int) $user['id']);
        $detail = $dosen !== null ? ((new Dosen())->detail((int) $dosen['id']) ?? $dosen) : null;
        $prodiId = (int) ($detail['prodi_id'] ?? 0);
        $base = [
            'view' => 'dashboard/kaprodi',
            'cakupan' => 'Program studi belum terhubung',
            'deskripsi' => 'Monitor pelaksanaan tugas akhir, beban dosen, dan keputusan administratif program studi.',
            'actions' => [
                ['label' => 'Verifikasi Pengajuan', 'href' => '/tugas-akhir/verifikasi', 'icon' => 'file-check-2'],
                ['label' => 'Monitoring Prodi', 'href' => '/tugas-akhir/monitoring', 'icon' => 'clipboard-check', 'style' => 'light'],
            ],
            'catatanProfil' => null,
            'statistik' => [],
            'distribusi' => [],
            'pengajuanPending' => [],
            'bebanDosen' => [],
            'rekap' => ['bimbingan_total' => 0, 'bimbingan_disetujui' => 0, 'sidang_total' => 0, 'sidang_selesai' => 0],
            'grafikPenyelesaian' => [],
            'totalMahasiswaProdi' => 0,
            'tugasSaya' => ['advisees' => [], 'menunggu' => [], 'jadwal' => [], 'aktivitas' => [], 'sidang' => [], 'revisi' => [], 'penilaian' => []],
        ];

        if ($detail === null || $prodiId <= 0) {
            $base['catatanProfil'] = 'Akun ini belum memiliki profil dosen dengan program studi. Hubungi administrator.';
            return $base;
        }

        $base['cakupan'] = trim((string) ($detail['prodi_nama'] ?? 'Program studi'))
            . (!empty($detail['fakultas_nama']) ? ' · ' . $detail['fakultas_nama'] : '');

        $totalMahasiswaProdi = $this->scalar('SELECT COUNT(*) FROM mahasiswa WHERE program_studi_id = ?', [$prodiId]);
        $totalMahasiswaTa = $this->scalar(
            'SELECT COUNT(DISTINCT p.mahasiswa_id) FROM pengajuan_judul p
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id WHERE m.program_studi_id = ?',
            [$prodiId]
        );
        $dalamBimbingan = $this->scalar(
            'SELECT COUNT(DISTINCT p.mahasiswa_id) FROM pengajuan_judul p
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             WHERE m.program_studi_id = ? AND EXISTS (SELECT 1 FROM pembimbing pb WHERE pb.pengajuan_judul_id = p.id)',
            [$prodiId]
        );
        $siapSidang = $this->scalar(
            "SELECT COUNT(DISTINCT p.mahasiswa_id) FROM pengajuan_judul p
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             WHERE m.program_studi_id = ? AND p.status = 'diterima'
               AND EXISTS (SELECT 1 FROM pembimbing pb WHERE pb.pengajuan_judul_id = p.id)
               AND EXISTS (SELECT 1 FROM bimbingan b INNER JOIN pembimbing pb2 ON pb2.id = b.pembimbing_id
                           WHERE pb2.pengajuan_judul_id = p.id AND b.status = 'disetujui')
               AND NOT EXISTS (SELECT 1 FROM sidang s WHERE s.pengajuan_judul_id = p.id)",
            [$prodiId]
        );
        $selesai = $this->scalar(
            'SELECT COUNT(*) FROM arsip_ta a
             INNER JOIN pengajuan_judul p ON p.id = a.pengajuan_judul_id
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id WHERE m.program_studi_id = ?',
            [$prodiId]
        );

        $base['statistik'] = [
            $this->stat('Mahasiswa TA', $totalMahasiswaTa, 'graduation-cap', 'navy', $totalMahasiswaProdi . ' mahasiswa di prodi'),
            $this->stat('Dalam Bimbingan', $dalamBimbingan, 'messages-square', 'accent', 'Memiliki pembimbing'),
            $this->stat('Siap Dijadwalkan', $siapSidang, 'calendar-clock', 'violet', 'Kelengkapan bimbingan terpenuhi'),
            $this->stat('Selesai', $selesai, 'badge-check', 'amber', 'Memiliki arsip tugas akhir'),
        ];

        $distribusi = [];
        $statusColors = ['draft' => '#94A3B8', 'diajukan' => '#F59E0B', 'diverifikasi' => '#3B82F6', 'diterima' => '#10B981', 'ditolak' => '#F43F5E', 'revisi' => '#8B5CF6'];
        foreach ($db->select(
            'SELECT p.status, COUNT(*) AS total FROM pengajuan_judul p
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             WHERE m.program_studi_id = ? GROUP BY p.status ORDER BY total DESC',
            [$prodiId]
        ) as $row) {
            $distribusi[] = [
                'label' => ucfirst(str_replace('_', ' ', (string) $row['status'])),
                'value' => (int) $row['total'],
                'color' => $statusColors[$row['status']] ?? '#64748B',
            ];
        }
        $base['distribusi'] = $distribusi;

        $base['pengajuanPending'] = $db->select(
            "SELECT p.id, p.judul, p.status, p.created_at, m.nim, u.nama, ps.nama AS prodi
             FROM pengajuan_judul p
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN users u ON u.id = m.user_id
             INNER JOIN program_studi ps ON ps.id = m.program_studi_id
             WHERE m.program_studi_id = ? AND p.status IN ('diajukan', 'diverifikasi')
             ORDER BY p.created_at ASC LIMIT 8",
            [$prodiId]
        );

        $base['bebanDosen'] = $db->select(
            'SELECT d.id, u.nama, COUNT(DISTINCT pb.pengajuan_judul_id) AS jumlah
             FROM dosen d
             INNER JOIN users u ON u.id = d.user_id
             LEFT JOIN pembimbing pb ON pb.dosen_id = d.id AND pb.status = \'aktif\'
             WHERE d.program_studi_id = ? GROUP BY d.id, u.nama ORDER BY jumlah DESC, u.nama ASC LIMIT 8',
            [$prodiId]
        );

        $bimbingan = $db->selectOne(
            'SELECT COUNT(*) AS total, SUM(b.status = \'disetujui\') AS disetujui
             FROM bimbingan b
             INNER JOIN pembimbing pb ON pb.id = b.pembimbing_id
             INNER JOIN pengajuan_judul p ON p.id = pb.pengajuan_judul_id
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             WHERE m.program_studi_id = ?',
            [$prodiId]
        ) ?? [];
        $sidang = $db->selectOne(
            'SELECT COUNT(*) AS total, SUM(s.status = \'selesai\') AS selesai
             FROM sidang s
             INNER JOIN pengajuan_judul p ON p.id = s.pengajuan_judul_id
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             WHERE m.program_studi_id = ?',
            [$prodiId]
        ) ?? [];
        $base['rekap'] = [
            'bimbingan_total' => (int) ($bimbingan['total'] ?? 0),
            'bimbingan_disetujui' => (int) ($bimbingan['disetujui'] ?? 0),
            'sidang_total' => (int) ($sidang['total'] ?? 0),
            'sidang_selesai' => (int) ($sidang['selesai'] ?? 0),
        ];

        $base['grafikPenyelesaian'] = [
            ['label' => 'Selesai (arsip)', 'value' => $selesai, 'color' => '#10B981'],
            ['label' => 'TA berjalan', 'value' => max(0, $totalMahasiswaTa - $selesai), 'color' => '#3B82F6'],
            ['label' => 'Belum ada pengajuan', 'value' => max(0, $totalMahasiswaProdi - $totalMahasiswaTa), 'color' => '#F59E0B'],
        ];
        $base['totalMahasiswaProdi'] = $totalMahasiswaProdi;
        $base['tugasSaya'] = $this->dosenTasks((int) $dosen['id']);

        return $base;
    }

    /** @param array<string, mixed> $user */
    private function dekanData(array $user): array
    {
        $db = db();
        $dosen = (new Dosen())->findByUserId((int) $user['id']);
        $detail = $dosen !== null ? ((new Dosen())->detail((int) $dosen['id']) ?? $dosen) : null;
        $fakultasId = (int) ($detail['fakultas_id'] ?? 0);
        $base = [
            'view' => 'dashboard/dekan',
            'cakupan' => 'Fakultas belum terhubung',
            'deskripsi' => 'Monitor kinerja program studi, penyelesaian tugas akhir, dan keputusan fakultas.',
            'actions' => [
                ['label' => 'Verifikasi Pengajuan', 'href' => '/tugas-akhir/verifikasi', 'icon' => 'file-check-2'],
                ['label' => 'Monitoring Fakultas', 'href' => '/tugas-akhir/monitoring', 'icon' => 'clipboard-check', 'style' => 'light'],
            ],
            'catatanProfil' => null,
            'statistik' => [],
            'prodiRows' => [],
            'prodiChart' => [],
            'sidangDistribusi' => [],
            'sidangTerbaru' => [],
            'aktivitasDosen' => [],
            'approvals' => [],
            'tugasSaya' => ['advisees' => [], 'menunggu' => [], 'jadwal' => [], 'aktivitas' => [], 'sidang' => [], 'revisi' => [], 'penilaian' => []],
        ];

        if ($detail === null || $fakultasId <= 0) {
            $base['catatanProfil'] = 'Akun ini belum memiliki profil dosen dengan fakultas. Hubungi administrator.';
            return $base;
        }

        $base['cakupan'] = (string) ($detail['fakultas_nama'] ?? 'Fakultas');

        $totalMahasiswa = $this->scalar(
            'SELECT COUNT(*) FROM mahasiswa m INNER JOIN program_studi ps ON ps.id = m.program_studi_id WHERE ps.fakultas_id = ?',
            [$fakultasId]
        );
        $totalDosen = $this->scalar(
            'SELECT COUNT(*) FROM dosen d INNER JOIN program_studi ps ON ps.id = d.program_studi_id WHERE ps.fakultas_id = ?',
            [$fakultasId]
        );
        $totalProdi = $this->scalar('SELECT COUNT(*) FROM program_studi WHERE fakultas_id = ?', [$fakultasId]);
        $selesai = $this->scalar(
            'SELECT COUNT(*) FROM arsip_ta a
             INNER JOIN pengajuan_judul p ON p.id = a.pengajuan_judul_id
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN program_studi ps ON ps.id = m.program_studi_id
             WHERE ps.fakultas_id = ?',
            [$fakultasId]
        );

        $base['statistik'] = [
            $this->stat('Mahasiswa', $totalMahasiswa, 'graduation-cap', 'navy', $totalProdi . ' program studi'),
            $this->stat('Dosen', $totalDosen, 'user-check', 'accent', 'Seluruh dosen fakultas'),
            $this->stat('TA Selesai', $selesai, 'badge-check', 'violet', 'Memiliki arsip'),
            $this->stat('Sidang', $this->scalar(
                'SELECT COUNT(*) FROM sidang s
                 INNER JOIN pengajuan_judul p ON p.id = s.pengajuan_judul_id
                 INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
                 INNER JOIN program_studi ps ON ps.id = m.program_studi_id WHERE ps.fakultas_id = ?',
                [$fakultasId]
            ), 'presentation', 'amber', 'Seluruh status sidang'),
        ];

        $base['prodiRows'] = $db->select(
            'SELECT ps.id, ps.nama, ps.jenjang,
                    (SELECT COUNT(*) FROM mahasiswa m WHERE m.program_studi_id = ps.id) AS mahasiswa,
                    (SELECT COUNT(*) FROM dosen d WHERE d.program_studi_id = ps.id) AS dosen,
                    (SELECT COUNT(*) FROM pengajuan_judul p INNER JOIN mahasiswa m2 ON m2.id = p.mahasiswa_id WHERE m2.program_studi_id = ps.id) AS pengajuan,
                    (SELECT COUNT(*) FROM arsip_ta a INNER JOIN pengajuan_judul p2 ON p2.id = a.pengajuan_judul_id
                     INNER JOIN mahasiswa m3 ON m3.id = p2.mahasiswa_id WHERE m3.program_studi_id = ps.id) AS selesai
             FROM program_studi ps WHERE ps.fakultas_id = ? ORDER BY ps.nama',
            [$fakultasId]
        );

        $base['prodiChart'] = array_map(static function (array $row): array {
            $pengajuan = max(0, (int) $row['pengajuan']);
            $selesai = (int) $row['selesai'];
            return [
                'label' => $row['nama'] . ' (' . $row['jenjang'] . ')',
                'value' => $pengajuan > 0 ? (int) round(($selesai / $pengajuan) * 100) : 0,
                'meta' => $selesai . ' selesai dari ' . $pengajuan . ' pengajuan',
                'color' => '#3B82F6',
            ];
        }, $base['prodiRows']);

        $sidangDist = [];
        $sidangColors = ['didaftarkan' => '#F59E0B', 'dijadwalkan' => '#3B82F6', 'berlangsung' => '#8B5CF6', 'selesai' => '#10B981', 'dibatalkan' => '#F43F5E'];
        foreach ($db->select(
            'SELECT s.status, COUNT(*) AS total FROM sidang s
             INNER JOIN pengajuan_judul p ON p.id = s.pengajuan_judul_id
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN program_studi ps ON ps.id = m.program_studi_id
             WHERE ps.fakultas_id = ? GROUP BY s.status ORDER BY total DESC',
            [$fakultasId]
        ) as $row) {
            $sidangDist[] = [
                'label' => ucfirst(str_replace('_', ' ', (string) $row['status'])),
                'value' => (int) $row['total'],
                'color' => $sidangColors[$row['status']] ?? '#64748B',
            ];
        }
        $base['sidangDistribusi'] = $sidangDist;

        $base['sidangTerbaru'] = $db->select(
            'SELECT s.jenis, s.tanggal, s.ruang, s.status, p.judul, m.nim, u.nama
             FROM sidang s
             INNER JOIN pengajuan_judul p ON p.id = s.pengajuan_judul_id
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN users u ON u.id = m.user_id
             INNER JOIN program_studi ps ON ps.id = m.program_studi_id
             WHERE ps.fakultas_id = ? ORDER BY s.created_at DESC LIMIT 6',
            [$fakultasId]
        );

        $base['aktivitasDosen'] = $db->select(
            'SELECT d.id, u.nama, ps.nama AS prodi,
                    COUNT(DISTINCT pb.id) AS mahasiswa,
                    COUNT(b.id) AS bimbingan,
                    SUM(b.status = \'disetujui\') AS disetujui
             FROM dosen d
             INNER JOIN users u ON u.id = d.user_id
             INNER JOIN program_studi ps ON ps.id = d.program_studi_id
             LEFT JOIN pembimbing pb ON pb.dosen_id = d.id
             LEFT JOIN bimbingan b ON b.pembimbing_id = pb.id
             WHERE ps.fakultas_id = ?
             GROUP BY d.id, u.nama, ps.nama ORDER BY bimbingan DESC, u.nama ASC LIMIT 8',
            [$fakultasId]
        );

        $base['approvals'] = $db->select(
            "SELECT p.id, p.judul, p.status, p.created_at, m.nim, u.nama, ps.nama AS prodi
             FROM pengajuan_judul p
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN users u ON u.id = m.user_id
             INNER JOIN program_studi ps ON ps.id = m.program_studi_id
             WHERE ps.fakultas_id = ? AND p.status IN ('diajukan', 'diverifikasi')
             ORDER BY p.created_at ASC LIMIT 8",
            [$fakultasId]
        );

        $base['tugasSaya'] = $this->dosenTasks((int) $dosen['id']);

        return $base;
    }

    /**
     * @param array<int, array<string, mixed>> $checklist
     * @param array<string, mixed>|null $pengajuan
     * @param array<int, array<string, mixed>> $revisi
     * @return array<string, string>
     */
    private function mahasiswaNextAction(array $checklist, ?array $pengajuan, array $revisi, int $pengajuanId): array
    {
        foreach ($checklist as $item) {
            if ($item['done']) {
                continue;
            }

            return match ($item['icon']) {
                'file-check-2' => [
                    'label' => $pengajuan === null ? 'Ajukan judul tugas akhir' : 'Tunggu keputusan pengajuan judul',
                    'description' => $pengajuan === null ? 'Pengajuan judul belum tercatat pada sistem.' : 'Status pengajuan saat ini: ' . ucfirst(str_replace('_', ' ', (string) $pengajuan['status'])) . '.',
                    'href' => $pengajuan === null ? '/tugas-akhir/pengajuan/tambah' : '/tugas-akhir/pengajuan',
                    'icon' => 'file-plus-2',
                ],
                'user-check' => [
                    'label' => 'Menunggu penetapan pembimbing',
                    'description' => 'Program studi akan menetapkan pembimbing setelah judul disetujui.',
                    'href' => '/tugas-akhir/pengajuan',
                    'icon' => 'user-check',
                ],
                'messages-square' => [
                    'label' => 'Mulai ajukan bimbingan',
                    'description' => 'Catat sesi bimbingan bersama pembimbing yang telah ditetapkan.',
                    'href' => '/tugas-akhir/bimbingan/tambah',
                    'icon' => 'messages-square',
                ],
                'presentation' => [
                    'label' => 'Siapkan pendaftaran sidang',
                    'description' => 'Sidang belum terdaftar. Lengkapi data melalui program studi.',
                    'href' => '/tugas-akhir/bimbingan',
                    'icon' => 'presentation',
                ],
                'file-pen' => [
                    'label' => $pengajuanId > 0 ? 'Selesaikan revisi terbuka' : 'Menunggu hasil sidang',
                    'description' => $revisi !== [] ? count($revisi) . ' catatan revisi masih terbuka.' : 'Revisi akan muncul setelah sidang dilaksanakan.',
                    'href' => '/tugas-akhir/bimbingan',
                    'icon' => 'file-pen',
                ],
                'file-up' => [
                    'label' => 'Unggah dokumen akhir',
                    'description' => 'Dokumen akhir belum tercatat pada sistem.',
                    'href' => '/tugas-akhir/pengajuan',
                    'icon' => 'file-up',
                ],
                default => [
                    'label' => 'Proses pengarsipan',
                    'description' => 'Tugas akhir belum memiliki arsip.',
                    'href' => '/profil',
                    'icon' => 'archive',
                ],
            };
        }

        return [
            'label' => 'Tugas akhir selesai',
            'description' => 'Seluruh tahapan yang tercatat pada sistem sudah terpenuhi.',
            'href' => '/profil',
            'icon' => 'badge-check',
        ];
    }

    /** @return array<string, mixed> */
    private function stat(string $label, int|string $nilai, string $ikon, string $warna, string $caption): array
    {
        return compact('label', 'nilai', 'ikon', 'warna', 'caption');
    }

    /** @param array<int, mixed> $params */
    private function scalar(string $sql, array $params = []): int
    {
        $row = db()->selectOne($sql, $params);

        return (int) ($row['total'] ?? $row['COUNT(*)'] ?? 0);
    }

    /** @return array{bytes:int, files:int, free:int|null, total:int|null} */
    private function directoryStats(string $path): array
    {
        $bytes = 0;
        $files = 0;

        if (is_dir($path)) {
            try {
                $iterator = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS)
                );
                foreach ($iterator as $file) {
                    if ($file->isFile()) {
                        $bytes += (int) $file->getSize();
                        $files++;
                    }
                }
            } catch (\Throwable) {
                // Informasi penyimpanan opsional; jangan gagalkan dasbor.
            }
        }

        $free = @disk_free_space(BASE_PATH);
        $total = @disk_total_space(BASE_PATH);

        return [
            'bytes' => $bytes,
            'files' => $files,
            'free' => is_float($free) ? (int) $free : null,
            'total' => is_float($total) ? (int) $total : null,
        ];
    }
}
