<?php

declare(strict_types=1);

namespace App\Controllers\TugasAkhir;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\ValidationException;
use App\Models\Penguji;
use App\Models\Penilaian;
use App\Models\Revisi;
use App\Models\Sidang;
use App\Services\TugasAkhirService;

/**
 * Penguji yang ditugaskan pada sidang: melihat jadwal,
 * informasi mahasiswa, dan memberikan nilai per komponen.
 */
final class PengajuanSidangController extends Controller
{
    public function index(Request $request): Response
    {
        $dosen = $this->dosen();
        $rows = (new Sidang())->forPenguji((int) $dosen['id']);

        return $this->view('tugas-akhir/pengajuan-sidang/index', [
            'judul' => 'Jadwal Sidang',
            'dosen' => $dosen,
            'rows' => $rows,
        ]);
    }

    public function show(Request $request, string $id): Response
    {
        if (!ctype_digit($id)) {
            throw new HttpException(404, 'Sidang tidak ditemukan.');
        }

        $dosen = $this->dosen();
        $sidang = $this->owned($id, (int) $dosen['id']);

        $komponen = TugasAkhirService::activeKomponen();
        $pengujiSaya = null;

        foreach ((new Penguji())->forSidangActive((int) $sidang['id']) as $row) {
            if ((int) $row['dosen_id'] === (int) $dosen['id']) {
                $pengujiSaya = $row;
                break;
            }
        }

        $penilaianSaya = (new Penilaian())->forSidangDosen((int) $sidang['id'], (int) $dosen['id']);
        $nilaiSaya = [];

        foreach ($penilaianSaya as $row) {
            $nilaiSaya[(int) $row['komponen_penilaian_id']] = $row;
        }

        return $this->view('tugas-akhir/pengajuan-sidang/show', [
            'judul' => 'Detail Sidang',
            'sidang' => $sidang,
            'dosen' => $dosen,
            'komponen' => $komponen,
            'urutanSaya' => $pengujiSaya !== null ? (int) $pengujiSaya['urutan'] : null,
            'sudahMenilai' => $penilaianSaya !== [],
            'nilaiSaya' => $nilaiSaya,
            'rekomendasiSaya' => $pengujiSaya['catatan'] ?? null,
            'selesai' => TugasAkhirService::sidangComplete((int) $sidang['id']),
            'revisi' => (new Revisi())->forSidang((int) $sidang['id']),
            'canVerifyRevisi' => TugasAkhirService::canVerifyRevisi(
                (int) $sidang['pengajuan_id'],
                (int) $sidang['id']
            ),
        ]);
    }

    public function store(Request $request, string $id): Response
    {
        if (!ctype_digit($id)) {
            throw new HttpException(404, 'Sidang tidak ditemukan.');
        }

        $dosen = $this->dosen();
        $sidang = $this->owned($id, (int) $dosen['id']);
        $this->requireTerjadwal($sidang);

        $komponen = TugasAkhirService::activeKomponen();

        $data = $this->validate($request, [
            'nilai' => 'required|array',
            'catatan' => 'nullable|array',
            'rekomendasi' => 'nullable|string|max:1000',
        ]);

        $nilai = [];
        $catatan = [];

        foreach ($komponen as $komponenRow) {
            $komponenId = (int) $komponenRow['id'];

            if (!array_key_exists((string) $komponenId, $data['nilai'])) {
                throw new \App\Core\ValidationException(
                    ['nilai' => 'Nilai untuk komponen ' . (string) $komponenRow['nama'] . ' wajib diisi.'],
                    $request->all()
                );
            }

            $value = $data['nilai'][$komponenId];

            if (!is_numeric($value) || (float) $value < 0 || (float) $value > 999.99) {
                throw new \App\Core\ValidationException(
                    ['nilai' => 'Nilai untuk komponen ' . (string) $komponenRow['nama'] . ' harus berupa angka antara 0 dan 999.99.'],
                    $request->all()
                );
            }

            $nilai[$komponenId] = (float) $value;
            $catatan[$komponenId] = ($data['catatan'] ?? [])[$komponenId] ?? null;
        }

        $model = new Penilaian();
        $userId = (int) Auth::id();
        $dosenId = (int) $dosen['id'];

        if ($model->forSidangDosen((int) $sidang['id'], $dosenId) !== []) {
            throw new HttpException(403, 'Penilaian sudah dikirim dan tidak dapat diubah.');
        }

        $rekomendasi = trim((string) ($data['rekomendasi'] ?? '')) ?: null;
        $pengujiSaya = null;

        foreach ((new Penguji())->forSidangActive((int) $sidang['id']) as $row) {
            if ((int) $row['dosen_id'] === $dosenId) {
                $pengujiSaya = $row;
                break;
            }
        }

        db()->transaction(function () use ($sidang, $komponen, $nilai, $catatan, $dosenId, $model, $rekomendasi, $pengujiSaya): void {
            foreach ($komponen as $komponenRow) {
                $komponenId = (int) $komponenRow['id'];
                $catatanValue = $catatan[$komponenId] !== null && $catatan[$komponenId] !== '' ? trim((string) $catatan[$komponenId]) : null;

                $model->create([
                    'sidang_id' => (int) $sidang['id'],
                    'dosen_id' => $dosenId,
                    'komponen_penilaian_id' => $komponenId,
                    'nilai' => $nilai[$komponenId],
                    'catatan' => $catatanValue,
                    'dinilai_at' => date('Y-m-d H:i:s'),
                ]);
            }

            if ($pengujiSaya !== null && $rekomendasi !== null) {
                (new Penguji())->update((int) $pengujiSaya['id'], ['catatan' => $rekomendasi]);
            }
        });

        TugasAkhirService::log(
            $userId,
            'nilai_komponen',
            'penilaian',
            (int) $sidang['id'],
            'Memberikan nilai untuk komponen penilaian.'
        );

        if (TugasAkhirService::sidangComplete((int) $sidang['id'])) {
            TugasAkhirService::notify(
                (int) $sidang['mahasiswa_user_id'],
                'Nilai sidang telah lengkap',
                'Seluruh penguji telah menilai sidang tugas akhir Anda. Hasil sidang dapat ditinjau pada detail sidang.',
                'success',
                '/tugas-akhir/sidang/' . $sidang['id']
            );

            TugasAkhirService::notifyPembimbingPengajuan(
                (int) $sidang['pengajuan_id'],
                'Nilai sidang telah lengkap',
                'Seluruh penguji telah menilai sidang ' . (string) $sidang['judul'] . '.',
                'info',
                '/tugas-akhir/pembimbingan'
            );
        }

        Session::flash('_success', 'Nilai komponen berhasil disimpan.');
        return $this->redirect('/tugas-akhir/pengajuan-sidang/' . $sidang['id']);
    }

    /** @return array<string, mixed> */
    private function dosen(): array
    {
        $dosen = TugasAkhirService::dosenProfile((int) Auth::id());

        if ($dosen === null) {
            throw new HttpException(403, 'Profil dosen tidak tersedia untuk akun ini.');
        }

        return $dosen;
    }

    /** @return array<string, mixed> */
    private function owned(string $id, int $dosenId): array
    {
        if (!ctype_digit($id)) {
            throw new HttpException(404, 'Sidang tidak ditemukan.');
        }

        $sidang = (new Sidang())->detail((int) $id);

        if ($sidang === null) {
            throw new HttpException(404, 'Sidang tidak ditemukan.');
        }

        $penguji = (new Penguji())->forSidang((int) $sidang['id']);

        foreach ($penguji as $row) {
            if ((int) $row['dosen_id'] === $dosenId) {
                return $sidang;
            }
        }

        throw new HttpException(403, 'Anda tidak ditugaskan sebagai penguji untuk sidang ini.');
    }

    private function requireTerjadwal(array $sidang): void
    {
        if ((string) $sidang['status'] !== 'terjadwal') {
            throw new HttpException(403, 'Nilai hanya dapat disimpan setelah jadwal sidang ditentukan (status terjadwal).');
        }
    }
}
