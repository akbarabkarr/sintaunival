<?php

declare(strict_types=1);

namespace App\Controllers\TugasAkhir;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\Pengaturan;
use App\Services\TugasAkhirService;

/**
 * Pengaturan kebijakan tugas akhir yang dapat diubah administrator.
 */
final class PengaturanController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->view('admin/tugas-akhir/pengaturan', [
            'judul' => 'Pengaturan Tugas Akhir',
            'minBimbingan' => TugasAkhirService::minBimbingan(),
            'maxPembimbing' => TugasAkhirService::maxPembimbing(),
            'statusPengajuan' => (array) config('tugas_akhir.status_pengajuan', []),
            'statusBimbingan' => (array) config('tugas_akhir.status_bimbingan', []),
        ]);
    }

    public function update(Request $request): Response
    {
        $data = $this->validate($request, [
            'min_bimbingan' => 'required|integer|min:1|max:50',
            'maks_pembimbing' => 'required|integer|in:1,2',
        ]);

        $model = new Pengaturan();
        $model->simpan('ta.min_bimbingan', (string) (int) $data['min_bimbingan'], 'integer', 'tugas_akhir');
        $model->simpan('ta.maks_pembimbing', (string) (int) $data['maks_pembimbing'], 'integer', 'tugas_akhir');

        TugasAkhirService::log(
            (int) \App\Core\Auth::id(),
            'perbarui_pengaturan_ta',
            'pengaturan',
            null,
            'Memperbarui kebijakan tugas akhir.'
        );

        Session::flash('_success', 'Pengaturan tugas akhir berhasil disimpan.');

        return $this->redirect('/admin/pengaturan-tugas-akhir');
    }
}
