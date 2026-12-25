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
use App\Models\ArsipTa;
use App\Models\DokumenAkhir;
use App\Models\PengajuanJudul;
use App\Services\TugasAkhirService;

/**
 * Verifikasi dokumen akhir oleh admin, kaprodi, atau dekan
 * sesuai cakupan program studi/fakultas.
 */
final class VerifikasiDokumenController extends Controller
{
    public function index(Request $request): Response
    {
        if (!can('dokumen.verify')) {
            throw new HttpException(403, 'Anda tidak berwenang memverifikasi dokumen akhir.');
        }

        $scope = $this->scope();
        $statusOptions = array_keys((array) config('tugas_akhir.status_dokumen_akhir', []));
        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));

        if (!in_array($status, $statusOptions, true)) {
            $status = '';
        }

        $model = new DokumenAkhir();

        return $this->view('tugas-akhir/verifikasi-dokumen/index', [
            'judul' => 'Verifikasi Dokumen Akhir',
            'rows' => $model->pengajuanForScope($scope['prodi_id'], $scope['fakultas_id'], $status, $search),
            'statusCounts' => $model->statusCounts($scope['prodi_id'], $scope['fakultas_id']),
            'status' => $status,
            'q' => $search,
            'statusOptions' => $statusOptions,
            'scope' => $scope,
        ]);
    }

    public function show(Request $request, string $id): Response
    {
        if (!can('dokumen.verify')) {
            throw new HttpException(403, 'Anda tidak berwenang memverifikasi dokumen akhir.');
        }

        $pengajuan = $this->findPengajuan($id);
        $this->authorizeScope($pengajuan);
        $pengajuanId = (int) $pengajuan['id'];

        return $this->view('tugas-akhir/verifikasi-dokumen/show', [
            'judul' => 'Tinjau Dokumen Akhir',
            'pengajuan' => $pengajuan,
            'dokumen' => (new DokumenAkhir())->forPengajuan($pengajuanId),
            'latest' => (new DokumenAkhir())->latestForPengajuan($pengajuanId),
            'checklist' => TugasAkhirService::dokumenAkhirChecklist($pengajuanId),
            'revisiSummary' => TugasAkhirService::revisiSummary($pengajuanId),
            'arsip' => (new ArsipTa())->detailByPengajuan($pengajuanId),
            'canArchive' => can('arsip.manage'),
        ]);
    }

    public function decide(Request $request, string $id): Response
    {
        if (!can('dokumen.verify')) {
            throw new HttpException(403, 'Anda tidak berwenang memverifikasi dokumen akhir.');
        }

        if (!ctype_digit($id)) {
            throw new HttpException(404, 'Dokumen tidak ditemukan.');
        }

        $dokumen = (new DokumenAkhir())->detail((int) $id);

        if ($dokumen === null) {
            throw new HttpException(404, 'Dokumen tidak ditemukan.');
        }

        $pengajuan = $this->findPengajuan((string) $dokumen['pengajuan_id']);
        $this->authorizeScope($pengajuan);

        $data = $this->validate($request, [
            'status' => 'required|string|in:disetujui,ditolak',
            'catatan' => 'nullable|string|max:2000',
        ]);

        $status = (string) $data['status'];
        $catatan = trim((string) ($data['catatan'] ?? ''));

        if ($status === 'ditolak' && $catatan === '') {
            throw new ValidationException(
                ['catatan' => 'Alasan penolakan wajib diisi agar mahasiswa dapat memperbaiki dokumen.'],
                $request->all()
            );
        }

        (new DokumenAkhir())->update((int) $dokumen['id'], [
            'status' => $status,
            'catatan_verifikasi' => $catatan !== '' ? $catatan : null,
            'diverifikasi_oleh' => (int) Auth::id(),
            'diverifikasi_at' => date('Y-m-d H:i:s'),
        ]);

        TugasAkhirService::log(
            (int) Auth::id(),
            'verifikasi_dokumen_akhir',
            'dokumen_akhir',
            (int) $dokumen['id'],
            'Menetapkan status dokumen akhir menjadi ' . TugasAkhirService::statusDokumenAkhirLabel($status) . '.'
        );

        TugasAkhirService::notify(
            (int) $pengajuan['mahasiswa_user_id'],
            'Status dokumen akhir',
            TugasAkhirService::jenisDokumenAkhirLabel((string) $dokumen['jenis']) . ' versi '
                . (string) $dokumen['versi'] . ': ' . TugasAkhirService::statusDokumenAkhirLabel($status)
                . ($catatan !== '' ? ' Catatan: ' . $catatan : ''),
            $status === 'disetujui' ? 'success' : 'danger',
            '/tugas-akhir/dokumen-akhir'
        );

        Session::flash(
            '_success',
            $status === 'disetujui' ? 'Dokumen akhir disetujui.' : 'Dokumen akhir ditolak dan dapat diperbaiki mahasiswa.'
        );

        return $this->redirect('/tugas-akhir/verifikasi-dokumen/' . $pengajuan['id']);
    }

    /** @return array<string, mixed> */
    private function findPengajuan(string $id): array
    {
        if (!ctype_digit($id)) {
            throw new HttpException(404, 'Pengajuan tidak ditemukan.');
        }

        $pengajuan = (new PengajuanJudul())->detail((int) $id);

        if ($pengajuan === null) {
            throw new HttpException(404, 'Pengajuan tidak ditemukan.');
        }

        return $pengajuan;
    }

    /** @param array<string, mixed> $pengajuan */
    private function authorizeScope(array $pengajuan): void
    {
        $scope = $this->scope();

        if ($scope['prodi_id'] > 0 && (int) $pengajuan['prodi_id'] !== $scope['prodi_id']) {
            throw new HttpException(403, 'Pengajuan ini berada di luar program studi Anda.');
        }

        if ($scope['fakultas_id'] > 0 && (int) $pengajuan['fakultas_id'] !== $scope['fakultas_id']) {
            throw new HttpException(403, 'Pengajuan ini berada di luar fakultas Anda.');
        }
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
            'fakultas_id' => 0,
            'label' => (string) ($dosen['prodi_nama'] ?? 'Program studi'),
        ];
    }
}
