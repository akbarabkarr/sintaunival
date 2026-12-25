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
use App\Models\Bimbingan;
use App\Models\DokumenBimbingan;
use App\Models\Pembimbing;
use App\Models\PengajuanJudul;
use App\Services\TugasAkhirService;
use RuntimeException;

/**
 * Pengajuan bimbingan oleh mahasiswa.
 */
final class BimbinganController extends Controller
{
    public function index(Request $request): Response
    {
        $mahasiswa = $this->mahasiswa();
        $pengajuan = (new PengajuanJudul())->latestForMahasiswa((int) $mahasiswa['id']);
        $pembimbing = $pengajuan !== null
            ? (new Pembimbing())->activeForPengajuan((int) $pengajuan['id'])
            : [];
        $rows = (new Bimbingan())->forMahasiswa((int) $mahasiswa['id']);
        $approved = $pengajuan !== null ? (new Bimbingan())->approvedCount((int) $pengajuan['id']) : 0;
        $min = TugasAkhirService::minBimbingan();

        return $this->view('tugas-akhir/bimbingan/index', [
            'judul' => 'Bimbingan Tugas Akhir',
            'mahasiswa' => $mahasiswa,
            'pengajuan' => $pengajuan,
            'pembimbing' => $pembimbing,
            'rows' => $rows,
            'approved' => $approved,
            'minBimbingan' => $min,
            'bisaAjukan' => $pengajuan !== null
                && (string) $pengajuan['status'] === 'diterima'
                && $pembimbing !== [],
        ]);
    }

    public function create(Request $request): Response
    {
        $mahasiswa = $this->mahasiswa();
        $pengajuan = $this->activePengajuan($mahasiswa);
        $pembimbing = (new Pembimbing())->activeForPengajuan((int) $pengajuan['id']);

        if ($pembimbing === []) {
            Session::flash('_warning', 'Bimbingan dapat diajukan setelah pembimbing ditetapkan.');

            return $this->redirect('/tugas-akhir/bimbingan');
        }

        return $this->view('tugas-akhir/bimbingan/form', [
            'judul' => 'Ajukan Bimbingan',
            'mahasiswa' => $mahasiswa,
            'pengajuan' => $pengajuan,
            'pembimbing' => $pembimbing,
            'sesi' => null,
        ]);
    }

    public function store(Request $request): Response
    {
        $mahasiswa = $this->mahasiswa();
        $pengajuan = $this->activePengajuan($mahasiswa);
        $data = $this->validate($request, [
            'pembimbing_id' => 'required|integer|exists:pembimbing,id',
            'tanggal' => 'required|date',
            'topik' => 'required|string|max:200',
            'catatan' => 'nullable|string|max:5000',
        ]);

        $pembimbing = $this->ownedPembimbing((int) $data['pembimbing_id'], (int) $pengajuan['id']);
        $file = $this->storeDokumen($request, 'ta/bimbingan');

        try {
            $id = db()->transaction(function () use ($data, $pembimbing, $file): int {
                $id = (new Bimbingan())->create([
                    'pembimbing_id' => (int) $pembimbing['id'],
                    'tanggal' => date('Y-m-d', strtotime((string) $data['tanggal'])),
                    'topik' => trim((string) $data['topik']),
                    'catatan' => $this->cleanText($data['catatan'] ?? null),
                    'status' => 'diajukan',
                ]);

                if ($file !== null) {
                    (new DokumenBimbingan())->create([
                        'bimbingan_id' => $id,
                        'diunggah_oleh' => (int) Auth::id(),
                    ] + $file);
                }

                return $id;
            });
        } catch (\Throwable $exception) {
            Upload::delete($file['path'] ?? null);
            throw $exception;
        }

        TugasAkhirService::log(
            (int) Auth::id(),
            'ajukan_bimbingan',
            'bimbingan',
            $id,
            'Mengajukan sesi bimbingan: ' . trim((string) $data['topik'])
        );

        TugasAkhirService::notify(
            (int) $pembimbing['dosen_user_id'],
            'Pengajuan bimbingan baru',
            (string) $mahasiswa['nama'] . ' (' . $mahasiswa['nim'] . ') mengajukan bimbingan: ' . trim((string) $data['topik']),
            'info',
            '/tugas-akhir/tinjauan-bimbingan/' . $id
        );

        Session::flash('_success', 'Pengajuan bimbingan berhasil dikirim ke pembimbing.');

        return $this->redirect('/tugas-akhir/bimbingan/' . $id);
    }

    public function show(Request $request, string $id): Response
    {
        $sesi = $this->ownedSesi($id);
        $pengajuanId = (int) $sesi['pengajuan_id'];

        return $this->view('tugas-akhir/bimbingan/show', [
            'judul' => 'Detail Bimbingan',
            'sesi' => $sesi,
            'dokumen' => (new DokumenBimbingan())->forBimbingan((int) $sesi['id']),
            'approved' => (new Bimbingan())->approvedCount($pengajuanId),
            'minBimbingan' => TugasAkhirService::minBimbingan(),
            'bisaEdit' => false,
        ]);
    }

    public function edit(Request $request, string $id): Response
    {
        $sesi = $this->ownedSesi($id);

        Session::flash('_warning', 'Sesi bimbingan tidak dapat diubah. Buat pengajuan bimbingan baru untuk melanjutkan.');

        return $this->redirect('/tugas-akhir/bimbingan/' . $sesi['id']);
    }

    public function update(Request $request, string $id): Response
    {
        // Sesi yang sudah dikirim tidak diubah lagi; sesi baru dibuat
        // untuk pengajuan berikutnya, termasuk setelah Perlu Revisi.
        $this->ownedSesi($id);

        throw new HttpException(403, 'Bimbingan tidak dapat diubah. Buat pengajuan bimbingan baru untuk melanjutkan.');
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

    /** @param array<string, mixed> $mahasiswa
     *  @return array<string, mixed>
     */
    private function activePengajuan(array $mahasiswa): array
    {
        $pengajuan = (new PengajuanJudul())->acceptedForMahasiswa((int) $mahasiswa['id']);

        if ($pengajuan === null) {
            throw new HttpException(403, 'Bimbingan tersedia setelah judul tugas akhir diterima.');
        }

        return $pengajuan;
    }

    /** @return array<string, mixed> */
    private function ownedPembimbing(int $pembimbingId, int $pengajuanId): array
    {
        $pembimbing = (new Pembimbing())->find($pembimbingId);

        if (
            $pembimbing === null
            || (int) $pembimbing['pengajuan_judul_id'] !== $pengajuanId
            || (string) $pembimbing['status'] !== 'aktif'
        ) {
            throw new HttpException(404, 'Pembimbing tidak ditemukan pada pengajuan Anda.');
        }

        $detail = (new Pembimbing())->detail($pembimbingId);

        if ($detail === null) {
            throw new HttpException(404, 'Pembimbing tidak ditemukan.');
        }

        return $detail;
    }

    /** @return array<string, mixed> */
    private function ownedSesi(string $id): array
    {
        if (!ctype_digit($id)) {
            throw new HttpException(404, 'Bimbingan tidak ditemukan.');
        }

        $sesi = (new Bimbingan())->detail((int) $id);

        if ($sesi === null || (int) $sesi['mahasiswa_user_id'] !== (int) Auth::id()) {
            throw new HttpException(404, 'Bimbingan tidak ditemukan.');
        }

        return $sesi;
    }

    private function cleanText(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));

        return $value !== '' ? $value : null;
    }

    /**
     * @return array{nama_asli:string, path:string, mime_type:string|null, ukuran:int}|null
     */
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
