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
use App\Models\DokumenRevisi;
use App\Models\Revisi;
use App\Models\RevisiCatatan;
use App\Models\RevisiVerifikasi;
use App\Models\Sidang;
use App\Services\TugasAkhirService;
use RuntimeException;

/**
 * Revisi pascasidang: catatan dosen, unggahan dokumen revisi,
 * persetujuan per pembimbing/penguji, dan riwayat perubahan.
 */
final class RevisiController extends Controller
{
    public function index(Request $request): Response
    {
        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));
        $statusOptions = array_keys((array) config('tugas_akhir.status_revisi', []));

        if (!in_array($status, $statusOptions, true)) {
            $status = '';
        }

        $model = new Revisi();
        $mode = 'dosen';
        $scope = ['prodi_id' => 0, 'fakultas_id' => 0, 'label' => 'Seluruh program studi'];
        $rows = [];
        $statusCounts = [];

        if (Auth::hasRole('mahasiswa')) {
            $mahasiswa = TugasAkhirService::mahasiswaProfile((int) Auth::id());

            if ($mahasiswa === null) {
                throw new HttpException(403, 'Profil mahasiswa tidak tersedia untuk akun ini.');
            }

            $mode = 'mahasiswa';
            $rows = $model->forMahasiswa((int) $mahasiswa['id']);

            if ($status !== '') {
                $rows = array_values(array_filter(
                    $rows,
                    static fn (array $row): bool => (string) $row['status'] === $status
                ));
            }

            if ($search !== '') {
                $term = mb_strtolower($search);
                $rows = array_values(array_filter(
                    $rows,
                    static fn (array $row): bool => str_contains(mb_strtolower((string) $row['judul']), $term)
                        || str_contains(mb_strtolower((string) $row['pembuat_nama'] ?? ''), $term)
                ));
            }
        } elseif (can('revisi.verify')) {
            $scope = $this->scope();

            if (Auth::hasRole('kaprodi') || Auth::hasRole('dekan')) {
                $rows = $model->listForScope($scope['prodi_id'], $scope['fakultas_id'], $status, $search);
                $statusCounts = $model->statusCounts($scope['prodi_id'], $scope['fakultas_id']);
            } else {
                $dosen = TugasAkhirService::dosenProfile((int) Auth::id());

                if ($dosen === null) {
                    throw new HttpException(403, 'Profil dosen tidak tersedia untuk akun ini.');
                }

                $rows = $model->forDosen((int) $dosen['id'], $status, $search);
                $mode = 'pembimbing';
            }
        } else {
            throw new HttpException(403, 'Anda tidak berhak mengakses halaman revisi.');
        }

        return $this->view('tugas-akhir/revisi/index', [
            'judul' => 'Revisi Tugas Akhir',
            'rows' => $rows,
            'mode' => $mode,
            'status' => $status,
            'q' => $search,
            'statusOptions' => $statusOptions,
            'statusCounts' => $statusCounts,
            'scope' => $scope,
        ]);
    }

    public function show(Request $request, string $id): Response
    {
        $revisi = $this->find($id);
        $pengajuanId = (int) $revisi['pengajuan_id'];

        if (!TugasAkhirService::canAccessPengajuan($pengajuanId)) {
            throw new HttpException(403, 'Revisi ini berada di luar cakupan kewenangan Anda.');
        }

        $revisiId = (int) $revisi['id'];
        $sidangId = (int) $revisi['sidang_id'];
        $isMahasiswaOwner = (int) $revisi['mahasiswa_user_id'] === (int) Auth::id();
        $dosen = TugasAkhirService::dosenProfile((int) Auth::id());
        $canVerify = TugasAkhirService::canVerifyRevisi($pengajuanId, $sidangId) && $dosen !== null;
        $canUpload = $isMahasiswaOwner && (string) $revisi['status'] !== 'disetujui';
        $myVerification = $canVerify ? (new RevisiVerifikasi())->findFor($revisiId, (int) $dosen['id']) : null;

        return $this->view('tugas-akhir/revisi/show', [
            'judul' => 'Detail Revisi',
            'revisi' => $revisi,
            'dokumen' => (new DokumenRevisi())->forRevisi($revisiId),
            'catatan' => (new RevisiCatatan())->forRevisi($revisiId),
            'verifikasi' => (new RevisiVerifikasi())->forRevisi($revisiId),
            'approvers' => TugasAkhirService::requiredRevisiApprovers($pengajuanId, $sidangId),
            'canVerify' => $canVerify,
            'canUpload' => $canUpload,
            'isMahasiswaOwner' => $isMahasiswaOwner,
            'myVerification' => $myVerification,
        ]);
    }

    public function store(Request $request, string $sidangId): Response
    {
        if (!ctype_digit($sidangId)) {
            throw new HttpException(404, 'Sidang tidak ditemukan.');
        }

        $sidang = (new Sidang())->detail((int) $sidangId);

        if ($sidang === null) {
            throw new HttpException(404, 'Sidang tidak ditemukan.');
        }

        $pengajuanId = (int) $sidang['pengajuan_id'];

        if (!TugasAkhirService::canVerifyRevisi($pengajuanId, (int) $sidang['id'])) {
            throw new HttpException(403, 'Anda tidak berwenang menambahkan catatan revisi pada sidang ini.');
        }

        $data = $this->validate($request, [
            'judul' => 'required|string|max:200',
            'catatan' => 'required|string|max:4000',
            'batas_waktu' => 'nullable|date',
        ]);

        $model = new Revisi();
        $revisiId = $model->create([
            'sidang_id' => (int) $sidang['id'],
            'judul' => trim((string) $data['judul']),
            'catatan' => trim((string) $data['catatan']),
            'dibuat_oleh' => (int) Auth::id(),
            'batas_waktu' => $data['batas_waktu'] !== null && $data['batas_waktu'] !== '' ? (string) $data['batas_waktu'] : null,
            'status' => 'terbuka',
        ]);

        TugasAkhirService::log(
            (int) Auth::id(),
            'tambah_revisi',
            'revisi',
            $revisiId,
            'Menambahkan catatan revisi untuk sidang ' . (string) $sidang['judul'] . '.'
        );

        TugasAkhirService::notify(
            (int) $sidang['mahasiswa_user_id'] ?? 0,
            'Catatan revisi baru',
            'Dosen menambahkan revisi: ' . trim((string) $data['judul']) . '.',
            'warning',
            '/tugas-akhir/revisi/' . $revisiId
        );

        Session::flash('_success', 'Catatan revisi berhasil ditambahkan.');

        return $this->redirect('/tugas-akhir/revisi/' . $revisiId);
    }

    public function upload(Request $request, string $id): Response
    {
        $revisi = $this->find($id);

        if ((int) $revisi['mahasiswa_user_id'] !== (int) Auth::id()) {
            throw new HttpException(403, 'Hanya mahasiswa pemilik tugas akhir yang dapat mengunggah dokumen revisi.');
        }

        if ((string) $revisi['status'] === 'disetujui') {
            throw new HttpException(403, 'Revisi sudah disetujui dan tidak dapat diubah.');
        }

        $file = $request->file('dokumen');

        if ($file === null || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            throw new ValidationException(['dokumen' => 'Pilih dokumen revisi yang akan diunggah.'], $request->all());
        }

        $error = Upload::error($file, 'Dokumen revisi');

        if ($error !== null) {
            throw new ValidationException(['dokumen' => $error], $request->all());
        }

        try {
            $stored = Upload::store($file, 'ta/revisi');
        } catch (RuntimeException $exception) {
            throw new ValidationException(['dokumen' => $exception->getMessage()], $request->all());
        }

        $revisiId = (int) $revisi['id'];
        $versi = (new DokumenRevisi())->nextVersion($revisiId);

        (new DokumenRevisi())->create([
            'revisi_id' => $revisiId,
            'diunggah_oleh' => (int) Auth::id(),
            'versi' => $versi,
            'status' => 'menunggu',
        ] + $stored);

        (new Revisi())->update($revisiId, ['status' => 'diajukan']);
        (new RevisiVerifikasi())->resetForRevisi($revisiId);

        TugasAkhirService::log(
            (int) Auth::id(),
            'unggah_dokumen_revisi',
            'revisi',
            $revisiId,
            'Mengunggah dokumen revisi versi ' . $versi . '.'
        );

        $this->notifyApprovers(
            (int) $revisi['pengajuan_id'],
            (int) $revisi['sidang_id'],
            'Dokumen revisi diunggah',
            $revisi['mahasiswa_nama'] . ' mengunggah dokumen revisi "' . $revisi['judul'] . '" versi ' . $versi . '.',
            '/tugas-akhir/revisi/' . $revisiId
        );

        Session::flash('_success', 'Dokumen revisi versi ' . $versi . ' berhasil diunggah.');

        return $this->redirect('/tugas-akhir/revisi/' . $revisiId);
    }

    public function verify(Request $request, string $id): Response
    {
        $revisi = $this->find($id);
        $pengajuanId = (int) $revisi['pengajuan_id'];
        $sidangId = (int) $revisi['sidang_id'];

        if (!TugasAkhirService::canVerifyRevisi($pengajuanId, $sidangId)) {
            throw new HttpException(403, 'Anda tidak berwenang memverifikasi revisi ini.');
        }

        $dosen = TugasAkhirService::dosenProfile((int) Auth::id());

        if ($dosen === null) {
            throw new HttpException(403, 'Verifikasi revisi hanya dapat dilakukan oleh dosen pembimbing atau penguji.');
        }

        $data = $this->validate($request, [
            'status' => 'required|string|in:disetujui,revisi',
            'catatan' => 'nullable|string|max:2000',
        ]);

        $status = (string) $data['status'];
        $catatan = trim((string) ($data['catatan'] ?? ''));

        if ($status === 'revisi' && $catatan === '') {
            throw new ValidationException(
                ['catatan' => 'Catatan wajib diisi apabila revisi belum disetujui.'],
                $request->all()
            );
        }

        $revisiId = (int) $revisi['id'];
        $model = new RevisiVerifikasi();
        $existing = $model->findFor($revisiId, (int) $dosen['id']);

        if ($existing !== null) {
            $model->update((int) $existing['id'], [
                'status' => $status,
                'catatan' => $catatan !== '' ? $catatan : null,
            ]);
        } else {
            $model->create([
                'revisi_id' => $revisiId,
                'dosen_id' => (int) $dosen['id'],
                'status' => $status,
                'catatan' => $catatan !== '' ? $catatan : null,
            ]);
        }

        if ($catatan !== '') {
            (new RevisiCatatan())->create([
                'revisi_id' => $revisiId,
                'user_id' => (int) Auth::id(),
                'tipe' => 'verifikasi',
                'isi' => ($status === 'disetujui' ? 'Disetujui: ' : 'Perlu revisi: ') . $catatan,
            ]);
        }

        TugasAkhirService::syncRevisiStatus($revisiId);

        $fresh = $this->find((string) $revisiId);
        $docStatus = (string) $fresh['status'] === 'disetujui' ? 'disetujui' : ($status === 'revisi' ? 'ditolak' : 'menunggu');

        (new DokumenRevisi())->tandaiVersiTerbaru($revisiId, $docStatus, (int) Auth::id(), $catatan !== '' ? $catatan : null);

        TugasAkhirService::log(
            (int) Auth::id(),
            'verifikasi_revisi',
            'revisi',
            $revisiId,
            'Memberikan keputusan revisi: ' . TugasAkhirService::verifikasiRevisiLabel($status) . '.'
        );

        TugasAkhirService::notify(
            (int) $revisi['mahasiswa_user_id'],
            'Status revisi diperbarui',
            'Revisi "' . $revisi['judul'] . '": ' . TugasAkhirService::verifikasiRevisiLabel($status)
                . ($catatan !== '' ? ' Catatan: ' . $catatan : ''),
            $status === 'disetujui' ? 'success' : 'warning',
            '/tugas-akhir/revisi/' . $revisiId
        );

        Session::flash(
            '_success',
            $status === 'disetujui' ? 'Persetujuan revisi disimpan.' : 'Catatan perbaikan revisi disimpan.'
        );

        return $this->redirect('/tugas-akhir/revisi/' . $revisiId);
    }

    public function note(Request $request, string $id): Response
    {
        $revisi = $this->find($id);

        if (!TugasAkhirService::canVerifyRevisi((int) $revisi['pengajuan_id'], (int) $revisi['sidang_id'])) {
            throw new HttpException(403, 'Anda tidak berwenang memberi catatan pada revisi ini.');
        }

        $data = $this->validate($request, [
            'isi' => 'required|string|max:2000',
        ]);

        (new RevisiCatatan())->create([
            'revisi_id' => (int) $revisi['id'],
            'user_id' => (int) Auth::id(),
            'tipe' => 'catatan',
            'isi' => trim((string) $data['isi']),
        ]);

        TugasAkhirService::log(
            (int) Auth::id(),
            'catatan_revisi',
            'revisi',
            (int) $revisi['id'],
            'Menambahkan catatan pada revisi.'
        );

        TugasAkhirService::notify(
            (int) $revisi['mahasiswa_user_id'],
            'Catatan revisi baru',
            'Ada catatan baru pada revisi "' . $revisi['judul'] . '".',
            'info',
            '/tugas-akhir/revisi/' . $revisi['id']
        );

        Session::flash('_success', 'Catatan revisi berhasil ditambahkan.');

        return $this->redirect('/tugas-akhir/revisi/' . $revisi['id']);
    }

    public function respond(Request $request, string $id): Response
    {
        $revisi = $this->find($id);

        if ((int) $revisi['mahasiswa_user_id'] !== (int) Auth::id()) {
            throw new HttpException(403, 'Hanya mahasiswa pemilik tugas akhir yang dapat menanggapi revisi.');
        }

        $data = $this->validate($request, [
            'isi' => 'required|string|max:2000',
        ]);

        (new RevisiCatatan())->create([
            'revisi_id' => (int) $revisi['id'],
            'user_id' => (int) Auth::id(),
            'tipe' => 'tanggapan',
            'isi' => trim((string) $data['isi']),
        ]);

        TugasAkhirService::log(
            (int) Auth::id(),
            'tanggapan_revisi',
            'revisi',
            (int) $revisi['id'],
            'Memberikan tanggapan pada revisi.'
        );

        $this->notifyApprovers(
            (int) $revisi['pengajuan_id'],
            (int) $revisi['sidang_id'],
            'Tanggapan revisi baru',
            $revisi['mahasiswa_nama'] . ' memberikan tanggapan pada revisi "' . $revisi['judul'] . '".',
            '/tugas-akhir/revisi/' . $revisi['id']
        );

        Session::flash('_success', 'Tanggapan berhasil dikirim.');

        return $this->redirect('/tugas-akhir/revisi/' . $revisi['id']);
    }

    /** @return array<string, mixed> */
    private function find(string $id): array
    {
        if (!ctype_digit($id)) {
            throw new HttpException(404, 'Revisi tidak ditemukan.');
        }

        $revisi = (new Revisi())->detail((int) $id);

        if ($revisi === null) {
            throw new HttpException(404, 'Revisi tidak ditemukan.');
        }

        return $revisi;
    }

    /** @return array{prodi_id:int, fakultas_id:int, label:string} */
    private function scope(): array
    {

        $dosen = TugasAkhirService::dosenProfile((int) Auth::id());

        if ($dosen === null) {
            throw new HttpException(403, 'Profil dosen tidak tersedia untuk akun ini.');
        }

        if (Auth::hasRole('dekan')) {
            return [
                'prodi_id' => 0,
                'fakultas_id' => (int) ($dosen['fakultas_id'] ?? 0),
                'label' => (string) ($dosen['fakultas_nama'] ?? 'Fakultas'),
            ];
        }

        return [
            'prodi_id' => (int) ($dosen['prodi_id'] ?? 0),
            'fakultas_id' => 0,
            'label' => (string) ($dosen['prodi_nama'] ?? 'Program studi'),
        ];
    }

    private function notifyApprovers(int $pengajuanId, int $sidangId, string $title, string $message, string $link): void
    {
        $approvers = TugasAkhirService::requiredRevisiApprovers($pengajuanId, $sidangId);

        if ($approvers === []) {
            return;
        }

        $placeholders = implode(', ', array_fill(0, count($approvers), '?'));
        $rows = db()->select(
            "SELECT DISTINCT d.user_id FROM dosen d WHERE d.id IN ({$placeholders})",
            $approvers
        );

        foreach ($rows as $row) {
            TugasAkhirService::notify((int) $row['user_id'], $title, $message, 'info', $link);
        }
    }
}
