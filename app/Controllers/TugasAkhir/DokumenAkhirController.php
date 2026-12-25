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
use App\Core\ValidationException;
use App\Models\DokumenAkhir;
use App\Models\PengajuanJudul;
use App\Services\TugasAkhirService;
use RuntimeException;

/**
 * Unggahan dokumen akhir tugas akhir oleh mahasiswa. Versi lama tidak
 * dihapus agar tetap tersedia sebagai riwayat pengumpulan.
 */
final class DokumenAkhirController extends Controller
{
    public function index(Request $request): Response
    {
        $mahasiswa = TugasAkhirService::mahasiswaProfile((int) Auth::id());

        if ($mahasiswa === null) {
            throw new HttpException(403, 'Profil mahasiswa tidak tersedia untuk akun ini.');
        }

        $pengajuan = (new PengajuanJudul())->acceptedForMahasiswa((int) $mahasiswa['id']);
        $dokumen = [];
        $latest = [];
        $checklist = [];
        $ringkasan = ['diajukan' => 0, 'disetujui' => 0, 'ditolak' => 0, 'total' => 0];

        if ($pengajuan !== null) {
            $pengajuanId = (int) $pengajuan['id'];
            $dokumen = (new DokumenAkhir())->forPengajuan($pengajuanId);
            $latest = (new DokumenAkhir())->latestForPengajuan($pengajuanId);
            $checklist = TugasAkhirService::dokumenAkhirChecklist($pengajuanId);

            foreach ($latest as $row) {
                $status = (string) $row['status'];
                $ringkasan['total']++;

                if (array_key_exists($status, $ringkasan)) {
                    $ringkasan[$status]++;
                }
            }
        }

        return $this->view('tugas-akhir/dokumen-akhir/index', [
            'judul' => 'Dokumen Akhir',
            'mahasiswa' => $mahasiswa,
            'pengajuan' => $pengajuan,
            'dokumen' => $dokumen,
            'latest' => $latest,
            'checklist' => $checklist,
            'ringkasan' => $ringkasan,
            'jenisOptions' => TugasAkhirService::jenisDokumenAkhirOptions(),
            'maxSize' => Upload::maxSize(),
            'extensions' => Upload::extensions(),
        ]);
    }

    public function store(Request $request): Response
    {
        $mahasiswa = TugasAkhirService::mahasiswaProfile((int) Auth::id());

        if ($mahasiswa === null) {
            throw new HttpException(403, 'Profil mahasiswa tidak tersedia untuk akun ini.');
        }

        $pengajuan = (new PengajuanJudul())->acceptedForMahasiswa((int) $mahasiswa['id']);

        if ($pengajuan === null) {
            throw new HttpException(403, 'Dokumen akhir hanya dapat diunggah setelah judul tugas akhir diterima.');
        }

        if ((string) ($pengajuan['status_penyelesaian'] ?? 'berjalan') === 'selesai') {
            throw new HttpException(403, 'Tugas akhir telah diarsipkan. Hubungi program studi untuk perubahan dokumen.');
        }

        $jenisOptions = array_keys(TugasAkhirService::jenisDokumenAkhirOptions());
        $data = $this->validate($request, [
            'jenis' => 'required|string|in:' . implode(',', $jenisOptions),
        ]);

        $file = $request->file('dokumen');

        if ($file === null || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            throw new ValidationException(['dokumen' => 'Pilih dokumen akhir yang akan diunggah.'], $request->all());
        }

        $error = Upload::error($file, 'Dokumen akhir');

        if ($error !== null) {
            throw new ValidationException(['dokumen' => $error], $request->all());
        }

        try {
            $stored = Upload::store($file, 'ta/dokumen-akhir');
        } catch (RuntimeException $exception) {
            throw new ValidationException(['dokumen' => $exception->getMessage()], $request->all());
        }

        $pengajuanId = (int) $pengajuan['id'];
        $jenis = (string) $data['jenis'];
        $versi = (new DokumenAkhir())->nextVersion($pengajuanId, $jenis);

        $dokumenId = (new DokumenAkhir())->create([
            'pengajuan_judul_id' => $pengajuanId,
            'jenis' => $jenis,
            'versi' => $versi,
            'status' => 'diajukan',
            'diunggah_oleh' => (int) Auth::id(),
        ] + $stored);

        TugasAkhirService::log(
            (int) Auth::id(),
            'unggah_dokumen_akhir',
            'dokumen_akhir',
            $dokumenId,
            'Mengunggah ' . TugasAkhirService::jenisDokumenAkhirLabel($jenis) . ' versi ' . $versi . '.'
        );

        TugasAkhirService::notifyKaprodiProdi(
            (int) $mahasiswa['program_studi_id'],
            'Dokumen akhir menunggu verifikasi',
            $mahasiswa['nama'] . ' (' . $mahasiswa['nim'] . ') mengunggah '
                . TugasAkhirService::jenisDokumenAkhirLabel($jenis) . ' versi ' . $versi . '.',
            'info',
            '/tugas-akhir/verifikasi-dokumen/' . $pengajuanId
        );

        Session::flash('_success', 'Dokumen akhir berhasil diunggah dan menunggu verifikasi.');

        return $this->redirect('/tugas-akhir/dokumen-akhir');
    }
}
