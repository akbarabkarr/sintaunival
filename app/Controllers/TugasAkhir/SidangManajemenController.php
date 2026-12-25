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
use App\Models\Dosen;
use App\Models\Penguji;
use App\Models\Revisi;
use App\Models\Sidang;
use App\Services\TugasAkhirService;

/**
 * Manajemen pendaftaran sidang oleh Kaprodi, Dekan, dan Admin.
 */
final class SidangManajemenController extends Controller
{
    public function index(Request $request): Response
    {
        $scope = $this->scope();
        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));
        $allowed = TugasAkhirService::sidangStatuses();

        if (!in_array($status, $allowed, true)) {
            $status = '';
        }

        $rows = db()->select(
            'SELECT s.*, p.judul, p.status AS status_pengajuan, m.nim, u.nama AS mahasiswa_nama,
                    ps.nama AS prodi_nama, ps.id AS prodi_id, f.id AS fakultas_id,
                    (SELECT COUNT(*) FROM penguji pg WHERE pg.sidang_id = s.id AND pg.status = \'aktif\') AS jumlah_penguji
             FROM sidang s
             INNER JOIN pengajuan_judul p ON p.id = s.pengajuan_judul_id
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN users u ON u.id = m.user_id
             INNER JOIN program_studi ps ON ps.id = m.program_studi_id
             INNER JOIN fakultas f ON f.id = ps.fakultas_id'
        );

        $rows = array_values(array_filter($rows, static function (array $row) use ($scope): bool {
            if ($scope['prodi_id'] > 0 && (int) ($row['prodi_id'] ?? 0) !== $scope['prodi_id']) {
                return false;
            }
            if ($scope['fakultas_id'] > 0 && (int) ($row['fakultas_id'] ?? 0) !== $scope['fakultas_id']) {
                return false;
            }

            return true;
        }));

        return $this->view('tugas-akhir/sidang/manajemen/index', [
            'judul' => 'Manajemen Pendaftaran Sidang',
            'scope' => $scope,
            'rows' => $rows,
            'status' => $status,
            'q' => $search,
            'statusOptions' => TugasAkhirService::sidangStatuses(),
        ]);
    }

    public function show(Request $request, string $id): Response
    {
        if (!ctype_digit($id)) {
            throw new HttpException(404, 'Pendaftaran sidang tidak ditemukan.');
        }

        $sidang = (new Sidang())->detail((int) $id);

        if ($sidang === null) {
            throw new HttpException(404, 'Pendaftaran sidang tidak ditemukan.');
        }

        $this->authorizeView($sidang);

        $penguji = (new Penguji())->forSidang((int) $sidang['id']);

        return $this->view('tugas-akhir/sidang/manajemen/show', [
            'judul' => 'Detail Pendaftaran Sidang',
            'sidang' => $sidang,
            'penguji' => $penguji,
            'dosenList' => (new Dosen())->forSelect(),
            'revisi' => (new Revisi())->forSidang((int) $sidang['id']),
            'canVerifyRevisi' => TugasAkhirService::canVerifyRevisi(
                (int) $sidang['pengajuan_id'],
                (int) $sidang['id']
            ),
        ]);
    }

    public function update(Request $request, string $id): Response
    {
        if (!ctype_digit($id)) {
            throw new HttpException(404, 'Pendaftaran sidang tidak ditemukan.');
        }

        $sidang = (new Sidang())->detail((int) $id);

        if ($sidang === null) {
            throw new HttpException(404, 'Pendaftaran sidang tidak ditemukan.');
        }

        $this->authorizeView($sidang);
        $this->requireManage();

        $data = $this->validate($request, [
            'tanggal' => 'nullable',
            'ruang' => 'nullable|string|max:100',
            'status' => 'required|string|in:' . implode(',', TugasAkhirService::sidangStatuses()),
            'catatan' => 'nullable|string|max:2000',
        ]);

        $status = (string) $data['status'];
        $oldStatus = (string) $sidang['status'];
        $oldTanggal = $sidang['tanggal'] !== null ? (string) $sidang['tanggal'] : '';
        $oldRuang = (string) ($sidang['ruang'] ?? '');
        $allowed = [
            'didaftarkan' => ['terjadwal', 'batalkan'],
            'terjadwal' => ['selesai', 'batalkan'],
        ];

        if (!in_array($status, $allowed[$oldStatus] ?? [], true)) {
            throw new \App\Core\ValidationException(
                ['status' => 'Tahap status ini tidak memiliki transisi ke ' . TugasAkhirService::statusLabel($status) . '.'],
                $request->all()
            );
        }

        (new Sidang())->update((int) $sidang['id'], [
            'tanggal' => $data['tanggal'] !== null && $data['tanggal'] !== '' ? (string) $data['tanggal'] : null,
            'ruang' => $data['ruang'] !== null && $data['ruang'] !== '' ? trim((string) $data['ruang']) : null,
            'status' => $status,
            'catatan' => $data['catatan'] !== null && $data['catatan'] !== '' ? trim((string) $data['catatan']) : null,
        ]);

        TugasAkhirService::log(
            (int) Auth::id(),
            'update_pendaftaran_sidang',
            'sidang',
            (int) $sidang['id'],
            'Memperbarui data pendaftaran sidang.'
        );

        $newTanggal = $data['tanggal'] !== null && $data['tanggal'] !== '' ? (string) $data['tanggal'] : '';
        $newRuang = $data['ruang'] !== null && $data['ruang'] !== '' ? trim((string) $data['ruang']) : '';

        if ($oldStatus !== $status || $oldTanggal !== $newTanggal || $oldRuang !== $newRuang) {
            $isSelesai = $status === 'selesai';
            $title = $isSelesai ? 'Hasil sidang tugas akhir' : 'Perubahan jadwal sidang';
            $message = $isSelesai
                ? 'Sidang ' . (string) ($sidang['jenis'] ?? 'tugas akhir') . ' untuk "' . (string) $sidang['judul'] . '" telah selesai. Silakan periksa hasil sidang dan catatan revisi.'
                : 'Jadwal/status sidang "' . (string) $sidang['judul'] . '" diperbarui menjadi ' . TugasAkhirService::statusLabel($status) . '.';
            $type = $isSelesai ? 'success' : ($status === 'batalkan' ? 'warning' : 'info');

            TugasAkhirService::notify(
                (int) $sidang['mahasiswa_user_id'],
                $title,
                $message,
                $type,
                '/tugas-akhir/sidang/' . $sidang['id']
            );

            TugasAkhirService::notifyPembimbingPengajuan(
                (int) $sidang['pengajuan_id'],
                $title,
                $message,
                $type,
                '/tugas-akhir/pembimbingan'
            );

            TugasAkhirService::notifyPengujiSidang(
                (int) $sidang['id'],
                $title,
                $message,
                $type,
                '/tugas-akhir/pengajuan-sidang/' . $sidang['id']
            );
        }

        Session::flash('_success', 'Data pendaftaran sidang berhasil disimpan.');
        return $this->redirect('/tugas-akhir/sidang/manajemen/' . $sidang['id']);
    }

    public function assignPenguji(Request $request, string $id): Response
    {
        if (!ctype_digit($id)) {
            throw new HttpException(404, 'Pendaftarkan sidang tidak ditemukan.');
        }

        $sidang = (new Sidang())->detail((int) $id);

        if ($sidang === null) {
            throw new HttpException(404, 'Pendaftarkan sidang tidak ditemukan.');
        }

        $this->authorizeView($sidang);
        $this->requireManage();
        $this->requireSidangTerjadwal($sidang);

        if (!can('penguji.assign')) {
            throw new HttpException(403, 'Anda tidak memiliki kewenangan menetapkan penguji.');
        }

        $data = $this->validate($request, [
            'dosen_id' => 'required|integer|exists:dosen,id',
            'urutan' => 'nullable|integer|in:1,2',
            'catatan' => 'nullable|string|max:255',
        ]);

        $dosenId = (int) $data['dosen_id'];
        $urutan = (int) ($data['urutan'] ?? 0);

        if ($urutan === 0) {
            $urutan = $this->nextUrutan((int) $sidang['id']);
        }

        if ($urutan > TugasAkhirService::maxPenguji()) {
            throw new ValidationException(['urutan' => 'Jumlah penguji maksimal ' . TugasAkhirService::maxPenguji() . '.'], $request->all());
        }

        $model = new Penguji();
        $activeDosen = $model->forSidang((int) $sidang['id']);

        foreach ($activeDosen as $row) {
            if ((int) $row['dosen_id'] === $dosenId) {
                Session::flash('_warning', 'Dosen tersebut sudah menjadi penguji aktif pada sidang ini.');
                return $this->redirect('/tugas-akhir/sidang/manajemen/' . $sidang['id']);
            }
        }

        foreach ($model->forSidang((int) $sidang['id']) as $row) {
            if ((int) $row['urutan'] === $urutan) {
                throw new ValidationException(['urutan' => 'Urutan ' . $urutan . ' sudah terpakai pada sidang ini.'], $request->all());
            }
        }

        db()->transaction(static function () use ($sidang, $dosenId, $urutan, $data, $model): void {
            foreach ($model->forSidang((int) $sidang['id']) as $row) {
                if ((int) $row['urutan'] === $urutan) {
                    $model->update((int) $row['id'], [
                        'status' => 'diganti',
                        'dilepas_at' => date('Y-m-d H:i:s'),
                        'dilepas_oleh' => (int) Auth::id(),
                        'catatan' => 'Diganti oleh penguji baru.',
                    ]);
                }
            }

            $model->create([
                'sidang_id' => (int) $sidang['id'],
                'dosen_id' => $dosenId,
                'urutan' => $urutan,
                'status' => 'aktif',
                'catatan' => $data['catatan'] !== null && $data['catatan'] !== '' ? trim((string) $data['catatan']) : null,
                'ditetapkan_at' => date('Y-m-d H:i:s'),
                'ditetapkan_oleh' => (int) Auth::id(),
            ]);
        });

        TugasAkhirService::log(
            (int) Auth::id(),
            'tetapkan_penguji',
            'penguji',
            (int) $sidang['id'],
            'Menetapkan penguji pada sidang.'
        );

        $dosen = (new Dosen())->detail($dosenId);

        if ($dosen !== null) {
            TugasAkhirService::notify(
                (int) $dosen['user_id'],
                'Penetapan penguji sidang',
                'Anda ditetapkan sebagai penguji ' . $urutan . ' untuk sidang "' . (string) $sidang['judul'] . '".',
                'info',
                '/tugas-akhir/pengajuan-sidang/' . $sidang['id']
            );
        }

        TugasAkhirService::notify(
            (int) $sidang['mahasiswa_user_id'],
            'Penguji sidang ditetapkan',
            'Penguji untuk sidang tugas akhir Anda telah ditetapkan.',
            'info',
            '/tugas-akhir/sidang/' . $sidang['id']
        );

        TugasAkhirService::notifyPembimbingPengajuan(
            (int) $sidang['pengajuan_id'],
            'Penguji sidang ditetapkan',
            'Penguji untuk sidang ' . (string) $sidang['judul'] . ' telah ditetapkan.',
            'info',
            '/tugas-akhir/pembimbingan'
        );

        Session::flash('_success', 'Penguji berhasil ditetapkan.');
        return $this->redirect('/tugas-akhir/sidang/manajemen/' . $sidang['id']);
    }

    public function releasePenguji(Request $request, string $id, string $pengujiId): Response
    {
        if (!ctype_digit($id) || !ctype_digit($pengujiId)) {
            throw new HttpException(404, 'Penguji tidak ditemukan.');
        }

        $sidang = (new Sidang())->detail((int) $id);

        if ($sidang === null) {
            throw new HttpException(404, 'Pendaftaran sidang tidak ditemukan.');
        }

        $this->authorizeView($sidang);
        $this->requireManage();

        $model = new Penguji();
        $penguji = $model->find((int) $pengujiId);

        if ($penguji === null || (int) $penguji['sidang_id'] !== (int) $sidang['id'] || (string) $penguji['status'] !== 'aktif') {
            throw new HttpException(404, 'Penguji tidak ditemukan.');
        }

        $model->update((int) $penguji['id'], [
            'status' => 'dilepas',
            'dilepas_at' => date('Y-m-d H:i:s'),
            'dilepas_oleh' => (int) Auth::id(),
            'catatan' => 'Dilepas dari penugasan.',
        ]);

        TugasAkhirService::log(
            (int) Auth::id(),
            'lepas_penguji',
            'penguji',
            (int) $penguji['id'],
            'Melepas penguji dari sidang.'
        );

        $dosen = (new Dosen())->detail((int) $penguji['dosen_id']);

        if ($dosen !== null) {
            TugasAkhirService::notify(
                (int) $dosen['user_id'],
                'Penugasan penguji berakhir',
                'Penugasan Anda sebagai penguji sidang "' . (string) $sidang['judul'] . '" telah dilepas.',
                'warning',
                '/tugas-akhir/pengajuan-sidang'
            );
        }

        TugasAkhirService::notify(
            (int) $sidang['mahasiswa_user_id'],
            'Susunan penguji diperbarui',
            'Susunan penguji sidang tugas akhir Anda telah diperbarui.',
            'warning',
            '/tugas-akhir/sidang/' . $sidang['id']
        );

        Session::flash('_success', 'Penguji berhasil dilepas. Riwayat tetap tersimpan.');
        return $this->redirect('/tugas-akhir/sidang/manajemen/' . $sidang['id']);
    }

    /** @param array<string, mixed> $sidang */
    private function authorizeView(array $sidang): void
    {
        $dosen = TugasAkhirService::dosenProfile((int) Auth::id());

        if ($dosen === null) {
            throw new HttpException(403, 'Profil dosen tidak tersedia untuk akun ini.');
        }

        if (Auth::hasRole('dekan') && (int) ($dosen['fakultas_id'] ?? 0) === (int) ($sidang['fakultas_id'] ?? 0)) {
            return;
        }

        if (Auth::hasRole('kaprodi') && (int) ($dosen['prodi_id'] ?? 0) === (int) ($sidang['prodi_id'] ?? 0)) {
            return;
        }

        throw new HttpException(403, 'Pendaftaran sidang berada di luar cakupan kewenangan Anda.');
    }

    private function requireManage(): void
    {
        if (!can('sidang.manage') && !can('sidang.schedule')) {
            throw new HttpException(403, 'Anda tidak memiliki kewenangan mengelola pendaftaran sidang.');
        }
    }

    /** @param array<string, mixed> $sidang */
    private function requireSidangTerjadwal(array $sidang): void
    {
        if ((string) $sidang['status'] !== 'terjadwal') {
            throw new HttpException(403, 'Penguji hanya dapat ditetapkan setelah jadwal sidang ditentukan.');
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function nextUrutan(int $sidangId): int
    {
        $rows = db()->select(
            'SELECT urutan FROM penguji WHERE sidang_id = ? AND status = \'aktif\' ORDER BY urutan',
            [$sidangId]
        );
        $used = array_map(static fn (array $row): int => (int) $row['urutan'], $rows);

        foreach ([1, 2] as $candidate) {
            if (!in_array($candidate, $used, true)) {
                return $candidate;
            }
        }

        throw new HttpException(403, 'Jumlah penguji maksimal ' . TugasAkhirService::maxPenguji() . '.');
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

            return ['prodi_id' => 0, 'fakultas_id' => $fakultasId, 'label' => (string) ($dosen['fakultas_nama'] ?? 'Fakultas')];
        }

        $prodiId = (int) ($dosen['prodi_id'] ?? 0);

        if (!Auth::hasRole('kaprodi') || $prodiId <= 0) {
            throw new HttpException(403, 'Akun ini tidak memiliki cakupan program studi.');
        }

        return ['prodi_id' => $prodiId, 'fakultas_id' => 0, 'label' => (string) ($dosen['prodi_nama'] ?? 'Program studi')];
    }
}
