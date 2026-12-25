<?php

declare(strict_types=1);

namespace App\Controllers\TugasAkhir;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Models\Fakultas;
use App\Models\ProgramStudi;
use App\Models\TahunAkademik;
use App\Services\LaporanService;
use App\Services\TugasAkhirService;

/**
 * Laporan akademik untuk Kaprodi, Dekan, dan Admin dengan filter
 * fakultas, program studi, serta tahun akademik sesuai kewenangan.
 */
final class LaporanController extends Controller
{
    /** @var array<int, string> */
    private const JENIS = [
        'mahasiswa',
        'pengajuan',
        'bimbingan',
        'sidang',
        'hasil',
        'revisi',
        'penyelesaian',
        'dosen',
    ];

    public function index(Request $request): Response
    {
        $this->authorize();
        $scope = $this->scope();
        $filters = $this->filters($request, $scope);
        $jenis = $this->jenis($request);
        $rows = $this->data($jenis, $filters);
        $programStudi = (new ProgramStudi())->withFakultas();

        if ($scope['prodi_id'] > 0) {
            $programStudi = array_values(array_filter(
                $programStudi,
                static fn (array $row): bool => (int) $row['id'] === $scope['prodi_id']
            ));
        } elseif ($scope['fakultas_id'] > 0) {
            $programStudi = array_values(array_filter(
                $programStudi,
                static fn (array $row): bool => (int) $row['fakultas_id'] === $scope['fakultas_id']
            ));
        }

        $fakultas = (new Fakultas())->withProdiCount();

        if ($scope['fakultas_id'] > 0) {
            $fakultas = array_values(array_filter(
                $fakultas,
                static fn (array $row): bool => (int) $row['id'] === $scope['fakultas_id']
            ));
        }

        $exportQuery = http_build_query(array_filter([
            'jenis' => $jenis,
            'fakultas' => $filters['fakultas'],
            'prodi' => $filters['prodi'],
            'tahun' => $filters['tahun'],
        ], static fn (mixed $value): bool => $value !== 0 && $value !== '' && $value !== null));

        return $this->view('tugas-akhir/laporan/index', [
            'judul' => 'Laporan Akademik',
            'scope' => $scope,
            'jenis' => $jenis,
            'jenisOptions' => [
                'mahasiswa' => 'Rekap Mahasiswa TA',
                'pengajuan' => 'Rekap Pengajuan Judul',
                'bimbingan' => 'Rekap Bimbingan',
                'sidang' => 'Rekap Sidang',
                'hasil' => 'Rekap Hasil Sidang',
                'revisi' => 'Rekap Revisi',
                'penyelesaian' => 'Rekap Penyelesaian TA',
                'dosen' => 'Aktivitas Dosen',
            ],
            'filters' => $filters,
            'ringkasan' => LaporanService::ringkasan($filters['prodi'], $filters['fakultas'], $filters['tahun']),
            'rows' => $rows,
            'programStudi' => $programStudi,
            'fakultasList' => $fakultas,
            'tahunAkademik' => (new TahunAkademik())->allOrdered(),
            'exportUrl' => url('/tugas-akhir/laporan/ekspor' . ($exportQuery !== '' ? '?' . $exportQuery : '')),
        ]);
    }

    public function export(Request $request): Response
    {
        $this->authorize();
        $scope = $this->scope();
        $filters = $this->filters($request, $scope);
        $jenis = $this->jenis($request);
        $rows = $this->data($jenis, $filters);
        [$headers, $data] = $this->exportRows($jenis, $rows);
        $stream = fopen('php://temp', 'r+');

        if ($stream === false) {
            throw new HttpException(500, 'Berkas laporan tidak dapat dibuat.');
        }

        fputcsv($stream, $headers, ',', '"', '\\');
        foreach ($data as $row) {
            fputcsv($stream, $row, ',', '"', '\\');
        }

        rewind($stream);
        $body = "\xEF\xBB\xBF" . (string) stream_get_contents($stream);
        fclose($stream);

        TugasAkhirService::log(
            (int) Auth::id(),
            'ekspor_laporan',
            'laporan',
            null,
            'Mengekspor laporan ' . $jenis . ' ke CSV.'
        );

        return Response::csv($body, 'laporan-' . $jenis . '-' . date('Ymd-His') . '.csv');
    }

    private function authorize(): void
    {
        if (!can('laporan.view')) {
            throw new HttpException(403, 'Anda tidak berwenang mengakses laporan akademik.');
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function data(string $jenis, array $filters): array
    {
        return match ($jenis) {
            'pengajuan' => LaporanService::pengajuan($filters['prodi'], $filters['fakultas'], $filters['tahun']),
            'bimbingan' => LaporanService::bimbingan($filters['prodi'], $filters['fakultas'], $filters['tahun']),
            'sidang' => LaporanService::sidang($filters['prodi'], $filters['fakultas'], $filters['tahun']),
            'hasil' => LaporanService::hasilSidang($filters['prodi'], $filters['fakultas'], $filters['tahun']),
            'revisi' => LaporanService::revisi($filters['prodi'], $filters['fakultas'], $filters['tahun']),
            'penyelesaian' => LaporanService::penyelesaian($filters['prodi'], $filters['fakultas'], $filters['tahun']),
            'dosen' => LaporanService::aktivitasDosen($filters['prodi'], $filters['fakultas'], $filters['tahun']),
            default => LaporanService::mahasiswaTa($filters['prodi'], $filters['fakultas'], $filters['tahun']),
        };
    }

    private function jenis(Request $request): string
    {
        $jenis = trim((string) $request->query('jenis', 'mahasiswa'));

        return in_array($jenis, self::JENIS, true) ? $jenis : 'mahasiswa';
    }

    /**
     * @param array{prodi_id:int, fakultas_id:int, label:string} $scope
     * @return array{fakultas:int, prodi:int, tahun:int}
     */
    private function filters(Request $request, array $scope): array
    {
        $fakultas = (int) $request->query('fakultas', 0);
        $prodi = (int) $request->query('prodi', 0);
        $tahun = (int) $request->query('tahun', 0);

        if ($scope['fakultas_id'] > 0) {
            $fakultas = $scope['fakultas_id'];
        }

        if ($scope['prodi_id'] > 0) {
            $prodi = $scope['prodi_id'];
        }

        $tahunIds = array_map(
            static fn (array $row): int => (int) $row['id'],
            (new TahunAkademik())->allOrdered()
        );

        if ($tahun > 0 && !in_array($tahun, $tahunIds, true)) {
            $tahun = 0;
        }

        return ['fakultas' => max(0, $fakultas), 'prodi' => max(0, $prodi), 'tahun' => max(0, $tahun)];
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @return array{0: array<int, string>, 1: array<int, array<int, string>>}
     */
    private function exportRows(string $jenis, array $rows): array
    {
        $headers = match ($jenis) {
            'pengajuan' => ['NIM', 'Mahasiswa', 'Program Studi', 'Fakultas', 'Tahun Akademik', 'Judul', 'Status', 'Pembimbing', 'Dokumen', 'Diajukan'],
            'bimbingan' => ['Tanggal', 'Mahasiswa', 'NIM', 'Dosen', 'Topik', 'Status', 'Program Studi', 'Tahun Akademik'],
            'sidang' => ['Mahasiswa', 'NIM', 'Program Studi', 'Tahun Akademik', 'Jenis', 'Tanggal', 'Ruang', 'Penguji', 'Penilaian', 'Status'],
            'hasil' => ['Mahasiswa', 'NIM', 'Program Studi', 'Tahun Akademik', 'Jenis', 'Tanggal', 'Nilai Tertimbang', 'Komponen Dinilai', 'Penguji', 'Status Sidang'],
            'revisi' => ['Mahasiswa', 'NIM', 'Program Studi', 'Tahun Akademik', 'Revisi', 'Judul TA', 'Sidang', 'Batas Waktu', 'Dokumen', 'Persetujuan', 'Status'],
            'penyelesaian' => ['Mahasiswa', 'NIM', 'Program Studi', 'Tahun Akademik', 'Judul', 'Status TA', 'Selesai Pada', 'Nomor Arsip', 'Tanggal Arsip', 'Kategori', 'Revisi Terbuka', 'Dokumen Disetujui'],
            'dosen' => ['Dosen', 'NIDN', 'Program Studi', 'Fakultas', 'Mahasiswa Bimbingan', 'Bimbingan', 'Disetujui', 'Penguji Sidang', 'Penilaian', 'Verifikasi Revisi'],
            default => ['NIM', 'Mahasiswa', 'Program Studi', 'Fakultas', 'Tahun Akademik', 'Judul TA', 'Pembimbing', 'Bimbingan Disetujui', 'Sidang', 'Revisi Terbuka', 'Status Penyelesaian'],
        };

        $data = [];

        foreach ($rows as $row) {
            $data[] = match ($jenis) {
                'pengajuan' => [
                    $this->value($row['nim'] ?? null),
                    $this->value($row['mahasiswa_nama'] ?? null),
                    $this->value($row['prodi_nama'] ?? null),
                    $this->value($row['fakultas_nama'] ?? null),
                    $this->value($row['tahun_kode'] ?? null),
                    $this->value($row['judul'] ?? null),
                    TugasAkhirService::statusLabel((string) ($row['status'] ?? '')),
                    (string) (int) ($row['jumlah_pembimbing'] ?? 0),
                    (string) (int) ($row['jumlah_dokumen'] ?? 0),
                    tanggal_indo((string) ($row['diajukan_at'] ?? $row['created_at'] ?? '')),
                ],
                'bimbingan' => [
                    tanggal_indo((string) ($row['tanggal'] ?? '')),
                    $this->value($row['mahasiswa_nama'] ?? null),
                    $this->value($row['nim'] ?? null),
                    $this->value($row['dosen_nama'] ?? null),
                    $this->value($row['topik'] ?? null),
                    TugasAkhirService::statusLabel((string) ($row['status'] ?? '')),
                    $this->value($row['prodi_nama'] ?? null),
                    $this->value($row['tahun_kode'] ?? null),
                ],
                'sidang' => [
                    $this->value($row['mahasiswa_nama'] ?? null),
                    $this->value($row['nim'] ?? null),
                    $this->value($row['prodi_nama'] ?? null),
                    $this->value($row['tahun_kode'] ?? null),
                    $this->value($row['jenis'] ?? null),
                    tanggal_indo((string) ($row['tanggal'] ?? '')),
                    $this->value($row['ruang'] ?? null),
                    (string) (int) ($row['jumlah_penguji'] ?? 0),
                    (string) (int) ($row['jumlah_penilaian'] ?? 0),
                    TugasAkhirService::statusLabel((string) ($row['status'] ?? '')),
                ],
                'hasil' => [
                    $this->value($row['mahasiswa_nama'] ?? null),
                    $this->value($row['nim'] ?? null),
                    $this->value($row['prodi_nama'] ?? null),
                    $this->value($row['tahun_kode'] ?? null),
                    $this->value($row['jenis'] ?? null),
                    tanggal_indo((string) ($row['tanggal'] ?? '')),
                    number_format((float) ($row['nilai_tertimbang'] ?? 0), 2, ',', '.'),
                    (string) (int) ($row['jumlah_penilaian'] ?? 0),
                    (string) (int) ($row['jumlah_penguji'] ?? 0),
                    TugasAkhirService::statusLabel((string) ($row['status'] ?? '')),
                ],
                'revisi' => [
                    $this->value($row['mahasiswa_nama'] ?? null),
                    $this->value($row['nim'] ?? null),
                    $this->value($row['prodi_nama'] ?? null),
                    $this->value($row['tahun_kode'] ?? null),
                    $this->value($row['judul'] ?? null),
                    $this->value($row['judul_ta'] ?? null),
                    $this->value($row['sidang_jenis'] ?? null),
                    tanggal_indo((string) ($row['batas_waktu'] ?? '')),
                    (string) (int) ($row['jumlah_dokumen'] ?? 0),
                    (string) (int) ($row['jumlah_disetujui'] ?? 0) . '/' . (string) (int) ($row['jumlah_verifikasi'] ?? 0),
                    TugasAkhirService::revisiStatusLabel((string) ($row['status'] ?? '')),
                ],
                'penyelesaian' => [
                    $this->value($row['mahasiswa_nama'] ?? null),
                    $this->value($row['nim'] ?? null),
                    $this->value($row['prodi_nama'] ?? null),
                    $this->value($row['tahun_kode'] ?? null),
                    $this->value($row['judul'] ?? null),
                    ucfirst((string) ($row['status_penyelesaian'] ?? 'berjalan')),
                    tanggal_indo((string) ($row['selesai_at'] ?? '')),
                    $this->value($row['nomor_arsip'] ?? null),
                    tanggal_indo((string) ($row['tanggal_arsip'] ?? '')),
                    TugasAkhirService::kategoriArsipLabel($row['kategori'] ?? null),
                    (string) (int) ($row['revisi_terbuka'] ?? 0),
                    (string) (int) ($row['dokumen_disetujui'] ?? 0),
                ],
                'dosen' => [
                    $this->value($row['nama'] ?? null),
                    $this->value($row['nidn'] ?? null),
                    $this->value($row['prodi_nama'] ?? null),
                    $this->value($row['fakultas_nama'] ?? null),
                    (string) (int) ($row['mahasiswa_bimbingan'] ?? 0),
                    (string) (int) ($row['bimbingan_total'] ?? 0),
                    (string) (int) ($row['bimbingan_disetujui'] ?? 0),
                    (string) (int) ($row['penguji_sidang'] ?? 0),
                    (string) (int) ($row['penilaian_total'] ?? 0),
                    (string) (int) ($row['verifikasi_revisi'] ?? 0),
                ],
                default => [
                    $this->value($row['nim'] ?? null),
                    $this->value($row['mahasiswa_nama'] ?? null),
                    $this->value($row['prodi_nama'] ?? null),
                    $this->value($row['fakultas_nama'] ?? null),
                    $this->value($row['tahun_kode'] ?? null),
                    $this->value($row['judul'] ?? null),
                    $this->value($row['pembimbing'] ?? null),
                    (string) (int) ($row['bimbingan_disetujui'] ?? 0),
                    (string) (int) ($row['total_sidang'] ?? 0),
                    (string) (int) ($row['revisi_terbuka'] ?? 0),
                    ucfirst((string) ($row['status_penyelesaian'] ?? 'berjalan')),
                ],
            };
        }

        return [$headers, $data];
    }

    private function value(mixed $value): string
    {
        $value = trim((string) ($value ?? ''));

        return $value !== '' ? $value : '-';
    }

    /** @return array{prodi_id:int, fakultas_id:int, label:string} */
    private function scope(): array
    {

        $dosen = TugasAkhirService::dosenProfile((int) Auth::id());

        if ($dosen === null) {
            throw new HttpException(403, 'Profil dosen tidak tersedia untuk akun ini.');
        }

        if (Auth::hasRole('dekan')) {
            $fakultasId = (int) ($dosen['fakultas_id'] ?? 0);

            if ($fakultasId <= 0) {
                throw new HttpException(403, 'Akun Dekan belum terhubung dengan fakultas.');
            }

            return [
                'prodi_id' => 0,
                'fakultas_id' => $fakultasId,
                'label' => (string) ($dosen['fakultas_nama'] ?? 'Fakultas'),
            ];
        }

        $prodiId = (int) ($dosen['prodi_id'] ?? 0);

        if (!Auth::hasRole('kaprodi') || $prodiId <= 0) {
            throw new HttpException(403, 'Akun ini tidak memiliki cakupan program studi.');
        }

        return [
            'prodi_id' => $prodiId,
            'fakultas_id' => (int) ($dosen['fakultas_id'] ?? 0),
            'label' => (string) ($dosen['prodi_nama'] ?? 'Program studi'),
        ];
    }
}
