<?php

declare(strict_types=1);

namespace App\Controllers\TugasAkhir;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Services\TugasAkhirService;

/**
 * Laporan rekapitulasi penilaian per sidang (Kaprodi, Dekan, Admin).
 */
final class RekapitulasiController extends Controller
{
    public function index(Request $request): Response
    {
        if (!can('laporan.view')) {
            throw new HttpException(403, 'Anda tidak memiliki kewenangan melihat laporan sidang.');
        }

        $scope = $this->scope();
        $rows = db()->select(
            'SELECT s.*, p.judul, m.nim, u.nama AS mahasiswa_nama, ps.nama AS prodi_nama, ps.id AS prodi_id, f.id AS fakultas_id
             FROM sidang s
             INNER JOIN pengajuan_judul p ON p.id = s.pengajuan_judul_id
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN users u ON u.id = m.user_id
             INNER JOIN program_studi ps ON ps.id = m.program_studi_id
             INNER JOIN fakultas f ON f.id = ps.fakultas_id'
        );

        $result = [];

        foreach ($rows as $row) {
            if ($scope['prodi_id'] > 0 && (int) $row['prodi_id'] !== $scope['prodi_id']) {
                continue;
            }
            if ($scope['fakultas_id'] > 0 && (int) $row['fakultas_id'] !== $scope['fakultas_id']) {
                continue;
            }

            $rekap = TugasAkhirService::rekapSidang((int) $row['id']);
            $result[] = [
                'sidang' => $row,
                'total' => $rekap['total'],
                'selesai' => $rekap['selesai'],
            ];
        }

        return $this->view('tugas-akhir/rekapitulasi/index', [
            'judul' => 'Rekapitulasi Penilaian',
            'rows' => $result,
        ]);
    }

    public function show(Request $request, string $id): Response
    {
        if (!ctype_digit($id)) {
            throw new HttpException(404, 'Sidang tidak ditemukan.');
        }

        if (!can('laporan.view')) {
            throw new HttpException(403, 'Anda tidak memiliki kewenangan melihat laporan sidang.');
        }

        $sidang = (new \App\Models\Sidang())->detail((int) $id);

        if ($sidang === null) {
            throw new HttpException(404, 'Sidang tidak ditemukan.');
        }

        $rekap = TugasAkhirService::rekapSidang((int) $id);

        return $this->view('tugas-akhir/rekapitulasi/show', [
            'judul' => 'Rekapitulasi Penilaian',
            'sidang' => $sidang,
            'rekap' => $rekap,
        ]);
    }

}
