<?php

declare(strict_types=1);

namespace App\Controllers\TugasAkhir;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Upload;
use App\Models\DokumenAkhir;
use App\Models\DokumenBimbingan;
use App\Models\DokumenPersyaratan;
use App\Models\DokumenPengajuan;
use App\Models\DokumenRevisi;
use App\Services\TugasAkhirService;

/**
 * Unduhan dokumen tugas akhir dengan pemeriksaan hak akses.
 */
final class DokumenController extends Controller
{
    public function pengajuan(Request $request, string $id): Response
    {
        if (!ctype_digit($id)) {
            throw new HttpException(404, 'Dokumen tidak ditemukan.');
        }

        $dokumen = (new DokumenPengajuan())->detail((int) $id);

        if ($dokumen === null) {
            throw new HttpException(404, 'Dokumen tidak ditemukan.');
        }

        $this->authorize(
            (int) $dokumen['mahasiswa_user_id'],
            (int) $dokumen['pengajuan_judul_id'],
            (int) $dokumen['prodi_id'],
            (int) $dokumen['fakultas_id'],
            null
        );

        return $this->send((string) $dokumen['path'], (string) $dokumen['nama_asli']);
    }

    public function bimbingan(Request $request, string $id): Response
    {
        if (!ctype_digit($id)) {
            throw new HttpException(404, 'Dokumen tidak ditemukan.');
        }

        $dokumen = (new DokumenBimbingan())->detail((int) $id);

        if ($dokumen === null) {
            throw new HttpException(404, 'Dokumen tidak ditemukan.');
        }

        $this->authorize(
            (int) $dokumen['mahasiswa_user_id'],
            (int) $dokumen['pengajuan_id'],
            (int) $dokumen['prodi_id'],
            (int) $dokumen['fakultas_id'],
            (int) $dokumen['dosen_id']
        );

        return $this->send((string) $dokumen['path'], (string) $dokumen['nama_asli']);
    }

    public function persyaratan(Request $request, string $id): Response
    {
        if (!ctype_digit($id)) {
            throw new HttpException(404, 'Dokumen tidak ditemukan.');
        }

        $dokumen = (new DokumenPersyaratan())->detail((int) $id);

        if ($dokumen === null) {
            throw new HttpException(404, 'Dokumen tidak ditemukan.');
        }

        $this->authorize(
            (int) $dokumen['mahasiswa_user_id'],
            (int) $dokumen['pengajuan_judul_id'],
            (int) $dokumen['prodi_id'],
            (int) $dokumen['fakultas_id'],
            null
        );

        return $this->send((string) $dokumen['path'], (string) $dokumen['nama_asli']);
    }

    public function revisi(Request $request, string $id): Response
    {
        if (!ctype_digit($id)) {
            throw new HttpException(404, 'Dokumen tidak ditemukan.');
        }

        $dokumen = (new DokumenRevisi())->detail((int) $id);

        if ($dokumen === null) {
            throw new HttpException(404, 'Dokumen tidak ditemukan.');
        }

        if (!TugasAkhirService::canAccessPengajuan((int) $dokumen['pengajuan_id'])) {
            throw new HttpException(403, 'Anda tidak berhak mengunduh dokumen revisi ini.');
        }

        return $this->send((string) $dokumen['path'], (string) $dokumen['nama_asli']);
    }

    public function akhir(Request $request, string $id): Response
    {
        if (!ctype_digit($id)) {
            throw new HttpException(404, 'Dokumen tidak ditemukan.');
        }

        $dokumen = (new DokumenAkhir())->detail((int) $id);

        if ($dokumen === null) {
            throw new HttpException(404, 'Dokumen tidak ditemukan.');
        }

        if (!TugasAkhirService::canAccessPengajuan((int) $dokumen['pengajuan_id'])) {
            throw new HttpException(403, 'Anda tidak berhak mengunduh dokumen akhir ini.');
        }

        return $this->send((string) $dokumen['path'], (string) $dokumen['nama_asli']);
    }

    private function authorize(
        int $mahasiswaUserId,
        int $pengajuanId,
        int $prodiId,
        int $fakultasId,
        ?int $dosenId
    ): void {
        $userId = (int) Auth::id();

        if ($mahasiswaUserId === $userId) {
            return;
        }

        $dosen = TugasAkhirService::dosenProfile($userId);

        if ($dosen !== null) {
            if ($dosenId !== null && (int) $dosen['id'] === $dosenId) {
                return;
            }

            if (Auth::hasRole('kaprodi') && (int) $dosen['prodi_id'] === $prodiId) {
                return;
            }

            if (Auth::hasRole('dekan') && (int) $dosen['fakultas_id'] === $fakultasId) {
                return;
            }

            if (TugasAkhirService::canAccessPengajuanForDosen((int) $dosen['id'], $pengajuanId)) {
                return;
            }
        }

        throw new HttpException(403, 'Anda tidak berhak mengunduh dokumen ini.');
    }

    private function send(string $path, string $filename): Response
    {
        $absolute = Upload::absolutePath($path);

        if ($absolute === null) {
            throw new HttpException(404, 'Berkas dokumen tidak tersedia.');
        }

        return Response::download($absolute, $filename);
    }
}
