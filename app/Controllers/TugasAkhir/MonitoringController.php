<?php

declare(strict_types=1);

namespace App\Controllers\TugasAkhir;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Models\Bimbingan;
use App\Models\PengajuanJudul;
use App\Models\ProgramStudi;
use App\Services\TugasAkhirService as TaService;

/**
 * Monitoring proses tugas akhir untuk Kaprodi, Dekan, dan Admin.
 */
final class MonitoringController extends Controller
{
    public function index(Request $request): Response
    {
        $scope = $this->scope();
        $search = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('status', ''));
        $prodiFilter = (int) $request->query('prodi', 0);

        if ($scope['prodi_id'] > 0) {
            $prodiFilter = $scope['prodi_id'];
        }

        $rows = (new Bimbingan())->progressRows($prodiFilter, $scope['fakultas_id']);
        $counts = (new PengajuanJudul())->statusCounts($prodiFilter, $scope['fakultas_id']);
        $min = TaService::minBimbingan();

        $totalMahasiswa = count($rows);
        $totalTa = 0;
        $diterima = 0;
        $dalamBimbingan = 0;
        $memenuhi = 0;
        $bimbinganTotal = 0;
        $bimbinganDisetujui = 0;

        foreach ($rows as $row) {
            if ($row['pengajuan_id'] !== null) {
                $totalTa++;
            }

            if ((string) $row['status_pengajuan'] === 'diterima') {
                $diterima++;
            }

            if ((string) $row['pembimbing'] !== '' && (string) $row['status_pengajuan'] === 'diterima') {
                $dalamBimbingan++;
            }

            $bimbinganTotal += (int) $row['total_bimbingan'];
            $bimbinganDisetujui += (int) $row['disetujui'];

            if ((int) $row['disetujui'] >= $min) {
                $memenuhi++;
            }
        }

        if ($search !== '' || $status !== '') {
            $term = mb_strtolower($search);
            $rows = array_values(array_filter($rows, static function (array $row) use ($term, $status): bool {
                if ($status !== '' && (string) $row['status_pengajuan'] !== $status) {
                    return false;
                }

                if ($term === '') {
                    return true;
                }

                return str_contains(mb_strtolower((string) $row['nama']), $term)
                    || str_contains(mb_strtolower((string) $row['nim']), $term)
                    || str_contains(mb_strtolower((string) $row['judul']), $term)
                    || str_contains(mb_strtolower((string) $row['pembimbing']), $term);
            }));
        }

        $arsip = $this->scalar(
            'SELECT COUNT(*) AS total FROM arsip_ta a
             INNER JOIN pengajuan_judul p ON p.id = a.pengajuan_judul_id
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN program_studi ps ON ps.id = m.program_studi_id'
            . ($prodiFilter > 0 ? ' WHERE m.program_studi_id = ?' : ($scope['fakultas_id'] > 0 ? ' WHERE ps.fakultas_id = ?' : '')),
            $prodiFilter > 0 ? [$prodiFilter] : ($scope['fakultas_id'] > 0 ? [$scope['fakultas_id']] : [])
        );

        $statusDistribusi = [];
        $colors = [
            'draft' => '#94A3B8',
            'diajukan' => '#F59E0B',
            'diverifikasi' => '#3B82F6',
            'diterima' => '#10B981',
            'ditolak' => '#F43F5E',
            'revisi' => '#8B5CF6',
        ];

        foreach ($counts as $key => $total) {
            $statusDistribusi[] = [
                'label' => TaService::statusLabel((string) $key),
                'value' => (int) $total,
                'color' => $colors[$key] ?? '#64748B',
            ];
        }

        $programStudi = (new ProgramStudi())->withFakultas();

        if ($scope['fakultas_id'] > 0) {
            $programStudi = array_values(array_filter(
                $programStudi,
                static fn (array $row): bool => (int) $row['fakultas_id'] === $scope['fakultas_id']
            ));
        }

        return $this->view('tugas-akhir/monitoring/index', [
            'judul' => 'Monitoring Tugas Akhir',
            'scope' => $scope,
            'rows' => $rows,
            'counts' => $counts,
            'statusDistribusi' => $statusDistribusi,
            'dosenActivity' => (new Bimbingan())->dosenActivity($prodiFilter, $scope['fakultas_id']),
            'programStudi' => $programStudi,
            'prodi' => $prodiFilter,
            'q' => $search,
            'status' => $status,
            'statusOptions' => array_keys((array) config('tugas_akhir.status_pengajuan', [])),
            'minBimbingan' => $min,
            'ringkasan' => [
                'total_mahasiswa' => $totalMahasiswa,
                'total_ta' => $totalTa,
                'diterima' => $diterima,
                'dalam_bimbingan' => $dalamBimbingan,
                'memenuhi' => $memenuhi,
                'belum_mengajukan' => max(0, $totalMahasiswa - $totalTa),
                'arsip' => $arsip,
                'bimbingan_total' => $bimbinganTotal,
                'bimbingan_disetujui' => $bimbinganDisetujui,
                'menunggu_keputusan' => (int) ($counts['diajukan'] ?? 0) + (int) ($counts['diverifikasi'] ?? 0),
            ],
        ]);
    }

    /** @return array{prodi_id:int, fakultas_id:int, label:string} */
    private function scope(): array
    {

        $dosen = TaService::dosenProfile((int) Auth::id());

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
            'fakultas_id' => 0,
            'label' => (string) ($dosen['prodi_nama'] ?? 'Program studi'),
        ];
    }

    /** @param array<int, mixed> $parameters */
    private function scalar(string $sql, array $parameters = []): int
    {
        $row = db()->selectOne($sql, $parameters);

        return (int) ($row['total'] ?? 0);
    }
}
