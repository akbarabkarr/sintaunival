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
use App\Services\TugasAkhirService;

/**
 * Peninjauan bimbingan oleh dosen pembimbing.
 */
final class PembimbinganController extends Controller
{
    public function index(Request $request): Response
    {
        $dosen = $this->dosen();
        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));
        $allowed = array_keys((array) config('tugas_akhir.status_bimbingan', []));

        if (!in_array($status, $allowed, true)) {
            $status = '';
        }

        $advisees = (new Pembimbing())->forDosen((int) $dosen['id']);
        $sessions = (new Bimbingan())->forDosen((int) $dosen['id'], $status, $search);
        $pending = (new Bimbingan())->forDosen((int) $dosen['id'], 'diajukan');
        $min = TugasAkhirService::minBimbingan();

        return $this->view('tugas-akhir/pembimbingan/index', [
            'judul' => 'Pembimbingan',
            'dosen' => $dosen,
            'advisees' => $advisees,
            'sessions' => $sessions,
            'pending' => $pending,
            'status' => $status,
            'q' => $search,
            'minBimbingan' => $min,
        ]);
    }

    public function show(Request $request, string $pembimbingId): Response
    {
        $dosen = $this->dosen();
        $pembimbing = $this->ownedPembimbing($pembimbingId, (int) $dosen['id']);
        $sessions = (new Bimbingan())->forPembimbing((int) $pembimbing['id']);
        $approved = 0;

        foreach ($sessions as $session) {
            if ((string) $session['status'] === 'disetujui') {
                $approved++;
            }
        }

        $approvedForPembimbing = (new Bimbingan())->approvedCountForPembimbing((int) $pembimbing['id']);
        $sudahSelesai = !empty($pembimbing['selesai_at']);
        $min = TugasAkhirService::minBimbingan();

        return $this->view('tugas-akhir/pembimbingan/show', [
            'judul' => 'Detail Mahasiswa Bimbingan',
            'pembimbing' => $pembimbing,
            'sessions' => $sessions,
            'approved' => $approved,
            'approvedForPembimbing' => $approvedForPembimbing,
            'bisaNyatakanSelesai' => !$sudahSelesai && $approvedForPembimbing >= $min,
            'sudahSelesai' => $sudahSelesai,
            'statusPenyelesaian' => TugasAkhirService::statusPenyelesaianLabel(
                is_string($pembimbing['selesai_at'] ?? null) ? (string) $pembimbing['selesai_at'] : null,
                $approvedForPembimbing,
                $min
            ),
            'minBimbingan' => $min,
        ]);
    }

    /**
     * Dosen pembimbing menyatakan bimbingan selesai. Hanya dapat dilakukan
     * setelah mahasiswa mencapai jumlah minimal sesi disetujui pada
     * penugasan pembimbing ini, dan hanya satu kali.
     */
    public function complete(Request $request, string $pembimbingId): Response
    {
        $dosen = $this->dosen();
        $pembimbing = $this->ownedPembimbing($pembimbingId, (int) $dosen['id']);
        $redirect = '/tugas-akhir/pembimbingan/' . $pembimbing['id'];

        if ((string) $pembimbing['status'] !== 'aktif') {
            Session::flash('_warning', 'Penugasan pembimbing ini tidak lagi aktif.');

            return $this->redirect($redirect);
        }

        if (!empty($pembimbing['selesai_at'])) {
            Session::flash('_warning', 'Bimbingan sudah dinyatakan selesai sebelumnya.');

            return $this->redirect($redirect);
        }

        $approved = (new Bimbingan())->approvedCountForPembimbing((int) $pembimbing['id']);
        $min = TugasAkhirService::minBimbingan();

        if ($approved < $min) {
            Session::flash('_warning', 'Mahasiswa baru mencapai ' . $approved . '/' . $min . ' sesi disetujui pada penugasan ini.');

            return $this->redirect($redirect);
        }

        $pembimbingIdInt = (int) $pembimbing['id'];

        db()->transaction(static function () use ($pembimbingIdInt): void {
            $stmt = db()->query(
                'UPDATE pembimbing SET selesai_at = ?, selesai_oleh = ? WHERE id = ? AND selesai_at IS NULL',
                [date('Y-m-d H:i:s'), (int) Auth::id(), $pembimbingIdInt]
            );

            if ($stmt->rowCount() === 0) {
                throw new HttpException(403, 'Bimbingan sudah dinyatakan selesai sebelumnya.');
            }
        });

        TugasAkhirService::log(
            (int) Auth::id(),
            'selesaikan_bimbingan',
            'pembimbing',
            $pembimbingIdInt,
            'Menyatakan bimbingan selesai pada penugasan pembimbing ' . $pembimbing['urutan'] . '.'
        );

        TugasAkhirService::notify(
            (int) $pembimbing['mahasiswa_user_id'],
            'Bimbingan dinyatakan selesai',
            'Dosen Pembimbing ' . $pembimbing['urutan'] . ' telah menyatakan bimbingan selesai untuk ' . $pembimbing['mahasiswa_nama'] . '.',
            'success',
            '/tugas-akhir/bimbingan'
        );

        Session::flash('_success', 'Bimbingan telah dinyatakan selesai.');

        return $this->redirect($redirect);
    }

    public function review(Request $request, string $id): Response
    {
        $dosen = $this->dosen();
        $sesi = $this->ownedSesi($id, (int) $dosen['id']);

        return $this->view('tugas-akhir/pembimbingan/review', [
            'judul' => 'Tinjau Bimbingan',
            'sesi' => $sesi,
            'dokumen' => (new DokumenBimbingan())->forBimbingan((int) $sesi['id']),
            'approved' => (new Bimbingan())->approvedCount((int) $sesi['pengajuan_id']),
            'minBimbingan' => TugasAkhirService::minBimbingan(),
        ]);
    }

    public function respond(Request $request, string $id): Response
    {
        $dosen = $this->dosen();
        $sesi = $this->ownedSesi($id, (int) $dosen['id']);

        if ((string) $sesi['status'] !== 'diajukan') {
            throw new HttpException(403, 'Bimbingan ini sudah mendapatkan respons dan tidak dapat diubah.');
        }

        $data = $this->validate($request, [
            'status' => 'required|in:disetujui,revisi',
            'tanggapan' => 'nullable|string|max:3000',
        ]);

        $status = (string) $data['status'];
        $tanggapan = trim((string) ($data['tanggapan'] ?? ''));

        if ($tanggapan === '') {
            throw new \App\Core\ValidationException(
                ['tanggapan' => $status === 'revisi'
                    ? 'Catatan revisi wajib diisi agar mahasiswa mengetahui perbaikan yang diperlukan.'
                    : 'Catatan hasil bimbingan wajib diisi untuk persetujuan.'],
                $request->all()
            );
        }

        $file = $this->storeDokumen($request, 'ta/bimbingan');

        try {
            db()->transaction(function () use ($sesi, $status, $tanggapan, $file): void {
                $locked = (new Bimbingan())->lockResponse((int) $sesi['id'], [
                    'status' => $status,
                    'tanggapan' => $tanggapan,
                    'ditanggapi_oleh' => (int) Auth::id(),
                    'ditanggapi_at' => date('Y-m-d H:i:s'),
                    'diverifikasi_at' => $status === 'disetujui' ? date('Y-m-d H:i:s') : null,
                ]);

                if (!$locked) {
                    throw new HttpException(403, 'Bimbingan ini sudah mendapatkan respons dan tidak dapat diubah.');
                }

                if ($file !== null) {
                    (new DokumenBimbingan())->create([
                        'bimbingan_id' => (int) $sesi['id'],
                        'diunggah_oleh' => (int) Auth::id(),
                    ] + $file);
                }
            });
        } catch (\Throwable $exception) {
            Upload::delete($file['path'] ?? null);
            throw $exception;
        }

        TugasAkhirService::log(
            (int) Auth::id(),
            'tanggapi_bimbingan',
            'bimbingan',
            (int) $sesi['id'],
            'Menetapkan bimbingan menjadi ' . TugasAkhirService::statusLabel($status) . '.'
        );

        TugasAkhirService::notify(
            (int) $sesi['mahasiswa_user_id'],
            'Tanggapan bimbingan',
            'Bimbingan "' . $sesi['topik'] . '" ' . ($status === 'disetujui' ? 'disetujui.' : 'memerlukan revisi. Sesi ini terkunci; buat pengajuan bimbingan baru untuk melanjutkan.')
                . ($tanggapan !== '' ? ' Catatan: ' . $tanggapan : ''),
            $status === 'disetujui' ? 'info' : 'warning',
            '/tugas-akhir/bimbingan/' . $sesi['id']
        );

        Session::flash('_success', $status === 'disetujui' ? 'Bimbingan berhasil disetujui.' : 'Catatan revisi bimbingan berhasil dikirim.');

        return $this->redirect('/tugas-akhir/tinjauan-bimbingan/' . $sesi['id']);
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
        } catch (\RuntimeException $exception) {
            throw new \App\Core\ValidationException(['dokumen' => $exception->getMessage()], $request->all());
        }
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
    private function ownedPembimbing(string $id, int $dosenId): array
    {
        if (!ctype_digit($id)) {
            throw new HttpException(404, 'Penugasan pembimbing tidak ditemukan.');
        }

        $pembimbing = (new Pembimbing())->detail((int) $id);

        if ($pembimbing === null || (int) $pembimbing['dosen_id'] !== $dosenId) {
            throw new HttpException(404, 'Penugasan pembimbing tidak ditemukan.');
        }

        return $pembimbing;
    }

    /** @return array<string, mixed> */
    private function ownedSesi(string $id, int $dosenId): array
    {
        if (!ctype_digit($id)) {
            throw new HttpException(404, 'Bimbingan tidak ditemukan.');
        }

        $sesi = (new Bimbingan())->detail((int) $id);

        if ($sesi === null || (int) $sesi['dosen_id'] !== $dosenId) {
            throw new HttpException(404, 'Bimbingan tidak ditemukan.');
        }

        return $sesi;
    }
}
