<?php

declare(strict_types=1);

namespace App\Controllers\TugasAkhir;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Upload;
use App\Models\DokumenPersyaratan;
use App\Models\PengajuanJudul;
use App\Models\Penguji;
use App\Models\Revisi;
use App\Models\Sidang;
use App\Services\TugasAkhirService;

/**
 * Pendaftaran sidang oleh mahasiswa untuk TA yang telah diterima.
 */
final class SidangController extends Controller
{
    public function index(Request $request): Response
    {
        $mahasiswa = $this->mahasiswa();
        $rows = (new Sidang())->forMahasiswa((int) $mahasiswa['id']);

        $pengajuan = (new PengajuanJudul())->acceptedForMahasiswa((int) $mahasiswa['id']);

        return $this->view('tugas-akhir/sidang/index', [
            'judul' => 'Pendaftaran Sidang',
            'mahasiswa' => $mahasiswa,
            'rows' => $rows,
            'bisaAjukan' => $this->bisaMengajukan($rows),
            'syaratSidang' => $pengajuan !== null ? TugasAkhirService::syaratSidang((int) $pengajuan['id']) : null,
        ]);
    }

    public function create(Request $request): Response
    {
        $mahasiswa = $this->mahasiswa();
        $pengajuan = (new PengajuanJudul())->acceptedForMahasiswa((int) $mahasiswa['id']);

        if ($pengajuan === null) {
            Session::flash('_warning', 'Pendaftaran sidang hanya tersedia untuk judul tugas akhir yang diterima.');

            return $this->redirect('/tugas-akhir/sidang');
        }

        $syarat = TugasAkhirService::syaratSidang((int) $pengajuan['id']);

        if (!$syarat['layak']) {
            Session::flash('_warning', 'Belum memenuhi persyaratan sidang: ' . implode(' ', $syarat['belum']));

            return $this->redirect('/tugas-akhir/sidang');
        }

        return $this->view('tugas-akhir/sidang/form', [
            'judul' => 'Ajukan Pendaftaran Sidang',
            'mahasiswa' => $mahasiswa,
        ]);
    }

    public function store(Request $request): Response
    {
        $mahasiswa = $this->mahasiswa();
        $data = $this->validate($request, [
            'jenis' => 'required|string|max:100',
            'tanggal' => 'nullable|date',
            'ruang' => 'nullable|string|max:100',
        ]);

        $pengajuan = (new PengajuanJudul())->acceptedForMahasiswa((int) $mahasiswa['id']);

        if ($pengajuan === null) {
            throw new HttpException(403, 'Pendaftaran sidang hanya tersedia untuk judul tugas akhir yang diterima.');
        }

        $syarat = TugasAkhirService::syaratSidang((int) $pengajuan['id']);

        if (!$syarat['layak']) {
            throw new HttpException(403, 'Anda belum memenuhi persyaratan sidang: ' . implode(' ', $syarat['belum']));
        }

        $model = new Sidang();
        $sidangId = $model->create([
            'pengajuan_judul_id' => (int) $pengajuan['id'],
            'periode_akademik_id' => (int) $pengajuan['periode_akademik_id'],
            'jenis' => trim((string) $data['jenis']),
            'tanggal' => $data['tanggal'] !== null && $data['tanggal'] !== '' ? (string) $data['tanggal'] : null,
            'ruang' => $data['ruang'] !== null && $data['ruang'] !== '' ? trim((string) $data['ruang']) : null,
            'status' => 'didaftarkan',
        ]);

        TugasAkhirService::log(
            (int) Auth::id(),
            'daftar_pendaftaran_sidang',
            'sidang',
            $sidangId,
            'Mendaftarkan pendaftaran sidang untuk judul tugas akhir.'
        );

        TugasAkhirService::notifyKaprodiProdi(
            (int) $mahasiswa['program_studi_id'],
            'Pendaftaran sidang baru',
            $mahasiswa['nama'] . ' (' . $mahasiswa['nim'] . ') mendaftar sidang tugas akhir.',
            'info',
            '/tugas-akhir/sidang/manajemen/' . $sidangId
        );

        TugasAkhirService::notifyPengajuanParties(
            (int) $pengajuan['id'],
            null,
            'Pendaftaran sidang mahasiswa',
            $mahasiswa['nama'] . ' (' . $mahasiswa['nim'] . ') telah mendaftar sidang tugas akhir.',
            'info',
            '/tugas-akhir/sidang/manajemen/' . $sidangId,
            false,
            true,
            false
        );

        Session::flash('_success', 'Pendaftaran sidang berhasil didaftarkan.');

        return $this->redirect('/tugas-akhir/sidang');
    }

    public function show(Request $request, string $id): Response
    {
        $sidang = $this->owned($id);
        $penguji = (new Penguji())->forSidang((int) $sidang['id']);
        $dokumen = (new DokumenPersyaratan())->forSidang((int) $sidang['id']);

        return $this->view('tugas-akhir/sidang/show', [
            'judul' => 'Detail Pendaftaran Sidang',
            'sidang' => $sidang,
            'penguji' => $penguji,
            'dokumen' => $dokumen,
            'revisi' => (new Revisi())->forSidang((int) $sidang['id']),
        ]);
    }

    public function uploadDokumen(Request $request, string $id): Response
    {
        $sidang = $this->owned($id);
        $file = $this->storeDokumen($request, 'ta/sidang');

        if ($file === null) {
            throw new \App\Core\ValidationException(['dokumen' => 'Pilih dokumen yang akan diunggah.'], $request->all());
        }

        (new DokumenPersyaratan())->create([
            'sidang_id' => (int) $sidang['id'],
            'diunggah_oleh' => (int) Auth::id(),
        ] + $file);

        TugasAkhirService::log(
            (int) Auth::id(),
            'unggah_dokumen_persyaratan',
            'dokumen_persyaratan',
            null,
            'Mengunggah dokumen persyaratan pendaftaran sidang.'
        );

        Session::flash('_success', 'Dokumen persyaratan berhasil diunggah.');
        return $this->redirect('/tugas-akhir/sidang/' . $sidang['id']);
    }

    public function deleteDokumen(Request $request, string $id, string $dokumenId): Response
    {
        $sidang = $this->owned($id);
        $dokumen = (new DokumenPersyaratan())->find((int) $dokumenId);

        if ($dokumen === null || (int) $dokumen['sidang_id'] !== (int) $sidang['id']) {
            throw new HttpException(404, 'Dokumen tidak ditemukan.');
        }

        if ((string) $sidang['status'] !== 'didaftarkan') {
            throw new HttpException(403, 'Dokumen persyaratan tidak dapat dihapus pada status ini.');
        }

        (new DokumenPersyaratan())->delete((int) $dokumen['id']);
        Upload::delete((string) $dokumen['path']);

        TugasAkhirService::log(
            (int) Auth::id(),
            'hapus_dokumen_persyaratan',
            'dokumen_persyaratan',
            null,
            'Menghapus dokumen persyaratan pendaftaran sidang.'
        );

        Session::flash('_success', 'Dokumen persyaratan berhasil dihapus.');
        return $this->redirect('/tugas-akhir/sidang/' . $sidang['id']);
    }

    private function bisaMengajukan(array $rows): bool
    {
        foreach ($rows as $row) {
            if ((string) $row['status'] === 'didaftarkan') {
                return true;
            }
        }

        return false;
    }

    /** @return array<string, mixed> */
    private function mahasiswa(): array
    {
        $profile = TugasAkhirService::mahasiswaProfile((int) Auth::id());

        if ($profile === null) {
            throw new HttpException(403, 'Profil mahasiswa tidak tersedia untuk akun ini.');
        }

        return $profile;
    }

    /** @return array<string, mixed>|null */
    private function owned(string $id): ?array
    {
        if (!ctype_digit($id)) {
            throw new HttpException(404, 'Pendaftaran sidang tidak ditemukan.');
        }

        $sidang = (new Sidang())->detail((int) $id);

        if ($sidang === null) {
            throw new HttpException(404, 'Pendaftaran sidang tidak ditemukan.');
        }

        $mahasiswa = $this->mahasiswa();

        if ((int) $sidang['mahasiswa_id'] !== (int) $mahasiswa['id']) {
            throw new HttpException(403, 'Pendaftaran sidang tidak ditemukan.');
        }

        return $sidang;
    }

    private function storeDokumen(Request $request, string $folder): ?array
    {
        $file = $request->file('dokumen');

        if ($file === null || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        $error = Upload::error($file);

        if ($error !== null) {
            throw new \App\Core\ValidationException(['dokumen' => $error], $request->all());
        }

        try {
            return Upload::store($file, $folder);
        } catch (RuntimeException $exception) {
            throw new \App\Core\ValidationException(['dokumen' => $exception->getMessage()], $request->all());
        }
    }
}
