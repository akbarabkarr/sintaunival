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
use App\Models\Bimbingan;
use App\Models\DokumenPengajuan;
use App\Models\Dosen;
use App\Models\Pembimbing;
use App\Models\PengajuanJudul;
use App\Models\ProgramStudi;
use App\Models\TanggapanPengajuan;
use App\Services\TugasAkhirService;

/**
 * Verifikasi dan keputusan pengajuan judul serta penetapan pembimbing.
 */
final class VerifikasiController extends Controller
{
    public function index(Request $request): Response
    {
        $scope = $this->scope();
        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));
        $prodiFilter = (int) $request->query('prodi', 0);

        if ($scope['prodi_id'] > 0) {
            $prodiFilter = $scope['prodi_id'];
        }

        $statuses = array_keys((array) config('tugas_akhir.status_pengajuan', []));

        if (!in_array($status, $statuses, true)) {
            $status = '';
        }

        $rows = (new PengajuanJudul())->listForScope(
            $prodiFilter,
            $scope['fakultas_id'],
            $status,
            $search
        );
        $counts = (new PengajuanJudul())->statusCounts($prodiFilter, $scope['fakultas_id']);

        $programStudi = (new ProgramStudi())->withFakultas();

        if ($scope['fakultas_id'] > 0) {
            $programStudi = array_values(array_filter(
                $programStudi,
                static fn (array $row): bool => (int) $row['fakultas_id'] === $scope['fakultas_id']
            ));
        }

        return $this->view('tugas-akhir/verifikasi/index', [
            'judul' => 'Verifikasi Pengajuan',
            'rows' => $rows,
            'statusCounts' => $counts,
            'status' => $status,
            'q' => $search,
            'prodi' => $prodiFilter,
            'programStudi' => $programStudi,
            'scope' => $scope,
            'statusOptions' => $statuses,
            'pending' => (int) ($counts['diajukan'] ?? 0) + (int) ($counts['diverifikasi'] ?? 0),
        ]);
    }

    public function show(Request $request, string $id): Response
    {
        $pengajuan = $this->findPengajuan($id);
        $this->authorizeView($pengajuan);
        $pengajuanId = (int) $pengajuan['id'];
        $status = (string) $pengajuan['status'];
        $decisions = TugasAkhirService::decisionsFor($status);
        $pembimbing = (new Pembimbing())->activeForPengajuan($pengajuanId);
        $maxPembimbing = TugasAkhirService::maxPembimbing();
        $canDecide = $decisions !== [];
        $urutanAktif = array_map(static fn (array $row): int => (int) $row['urutan'], $pembimbing);
        $punyaDuaPembimbing = in_array(1, $urutanAktif, true) && in_array(2, $urutanAktif, true);
        $sudahDiterbitkan = !empty($pengajuan['diterbitkan_at']);

        return $this->view('tugas-akhir/verifikasi/show', [
            'judul' => 'Tinjau Pengajuan',
            'pengajuan' => $pengajuan,
            'dokumen' => (new DokumenPengajuan())->forPengajuan($pengajuanId),
            'pembimbing' => $pembimbing,
            'riwayatPembimbing' => (new Pembimbing())->historyForPengajuan($pengajuanId),
            'tanggapan' => (new TanggapanPengajuan())->forPengajuan($pengajuanId),
            'approved' => (new Bimbingan())->approvedCount($pengajuanId),
            'minBimbingan' => TugasAkhirService::minBimbingan(),
            'decisions' => $decisions,
            'canDecide' => $canDecide,
            'canAssign' => can('pembimbing.assign') && $status === 'diterima' && count($pembimbing) < $maxPembimbing,
            'canRelease' => can('pembimbing.assign') && $status === 'diterima',
            'canRespond' => $this->canRespond(),
            'showDospemSelects' => can('pembimbing.assign') && $canDecide,
            'canPublish' => Auth::hasRole('kaprodi') && $status === 'diterima' && $punyaDuaPembimbing && !$sudahDiterbitkan,
            'sudahDiterbitkan' => $sudahDiterbitkan,
            'punyaDuaPembimbing' => $punyaDuaPembimbing,
            'maxPembimbing' => $maxPembimbing,
            'dosenList' => (new Dosen())->forSelect(),
        ]);
    }

    public function decide(Request $request, string $id): Response
    {
        $pengajuan = $this->findPengajuan($id);
        $this->authorizeView($pengajuan);

        $status = (string) $pengajuan['status'];
        $decisions = TugasAkhirService::decisionsFor($status);

        if ($decisions === []) {
            throw new HttpException(403, 'Anda tidak memiliki kewenangan memberi keputusan pada tahap ini.');
        }

        $data = $this->validate($request, [
            'keputusan' => 'required|string|in:' . implode(',', $decisions),
            'catatan' => 'nullable|string|max:2000',
            'pembimbing_1' => 'nullable|integer|exists:dosen,id',
            'pembimbing_2' => 'nullable|integer|exists:dosen,id',
        ]);

        $keputusan = (string) $data['keputusan'];
        $catatan = trim((string) ($data['catatan'] ?? ''));

        if (in_array($keputusan, ['revisi', 'ditolak'], true) && $catatan === '') {
            throw new ValidationException(
                ['catatan' => 'Catatan wajib diisi untuk keputusan revisi atau penolakan.'],
                $request->all()
            );
        }

        // Penetapan pembimbing adalah bagian dari keputusan yang meloloskan
        // pengajuan (diverifikasi kaprodi/admin atau diterima), dan hanya
        // disimpan bila keputusan tersebut berhasil.
        $tetapkanPembimbing = in_array($keputusan, ['diverifikasi', 'diterima'], true)
            && can('pembimbing.assign');
        $pembimbingIds = [
            1 => (int) ($data['pembimbing_1'] ?? 0),
            2 => (int) ($data['pembimbing_2'] ?? 0),
        ];
        $dosenPembimbing = [];

        if ($tetapkanPembimbing) {
            $errors = [];

            if ($pembimbingIds[1] <= 0) {
                $errors['pembimbing_1'] = 'Dosen Pembimbing 1 wajib dipilih.';
            }

            if ($pembimbingIds[2] <= 0) {
                $errors['pembimbing_2'] = 'Dosen Pembimbing 2 wajib dipilih.';
            }

            if ($pembimbingIds[1] > 0 && $pembimbingIds[1] === $pembimbingIds[2]) {
                $errors['pembimbing_2'] = 'Dosen Pembimbing 1 dan 2 harus berbeda.';
            }

            if ($errors !== []) {
                throw new ValidationException($errors, $request->all());
            }

            foreach ($pembimbingIds as $dosenId) {
                $detail = (new Dosen())->detail($dosenId);

                if ($detail !== null) {
                    $dosenPembimbing[$dosenId] = $detail;
                }
            }
        }

        $createdPembimbing = [];

        db()->transaction(static function () use (
            $pengajuan, $keputusan, $catatan, $tetapkanPembimbing, $pembimbingIds, &$createdPembimbing
        ): void {
            (new PengajuanJudul())->update((int) $pengajuan['id'], [
                'status' => $keputusan,
                'catatan' => $catatan !== '' ? $catatan : null,
                'diputuskan_at' => date('Y-m-d H:i:s'),
                'diputuskan_oleh' => (int) Auth::id(),
            ]);

            if (!$tetapkanPembimbing) {
                return;
            }

            $model = new Pembimbing();
            $byUrutan = [];

            foreach ($model->activeForPengajuan((int) $pengajuan['id']) as $row) {
                $byUrutan[(int) $row['urutan']] = $row;
            }

            foreach ($pembimbingIds as $urutan => $dosenId) {
                if (isset($byUrutan[$urutan]) && (int) $byUrutan[$urutan]['dosen_id'] !== $dosenId) {
                    $model->update((int) $byUrutan[$urutan]['id'], [
                        'status' => 'diganti',
                        'dilepas_at' => date('Y-m-d H:i:s'),
                        'dilepas_oleh' => (int) Auth::id(),
                        'catatan' => 'Diganti pada penetapan persetujuan pengajuan.',
                    ]);
                    unset($byUrutan[$urutan]);
                }
            }

            foreach ($pembimbingIds as $urutan => $dosenId) {
                if (isset($byUrutan[$urutan])) {
                    continue;
                }

                $model->create([
                    'pengajuan_judul_id' => (int) $pengajuan['id'],
                    'dosen_id' => $dosenId,
                    'urutan' => $urutan,
                    'status' => 'aktif',
                    'catatan' => 'Ditetapkan bersama persetujuan pengajuan judul.',
                    'ditetapkan_at' => date('Y-m-d H:i:s'),
                    'ditetapkan_oleh' => (int) Auth::id(),
                ]);
                $createdPembimbing[] = ['urutan' => $urutan, 'dosen_id' => $dosenId];
            }
        });

        foreach ($createdPembimbing as $item) {
            $dosen = $dosenPembimbing[$item['dosen_id']] ?? null;

            if ($dosen === null) {
                continue;
            }

            TugasAkhirService::log(
                (int) Auth::id(),
                'tetapkan_pembimbing',
                'pembimbing',
                (int) $pengajuan['id'],
                'Menetapkan ' . $dosen['nama'] . ' sebagai pembimbing ' . $item['urutan'] . ' pada persetujuan pengajuan.'
            );

            TugasAkhirService::notify(
                (int) $dosen['user_id'],
                'Penugasan pembimbing baru',
                'Anda ditetapkan sebagai pembimbing ' . $item['urutan'] . ' untuk ' . $pengajuan['mahasiswa_nama'] . '.',
                'info',
                '/tugas-akhir/pembimbingan'
            );
        }

        TugasAkhirService::log(
            (int) Auth::id(),
            'keputusan_judul',
            'pengajuan_judul',
            (int) $pengajuan['id'],
            'Menetapkan status pengajuan menjadi ' . TugasAkhirService::statusLabel($keputusan) . '.'
        );

        $message = 'Status pengajuan judul Anda: ' . TugasAkhirService::statusLabel($keputusan) . '.'
            . ($catatan !== '' ? ' Catatan: ' . $catatan : '');

        TugasAkhirService::notify(
            (int) $pengajuan['mahasiswa_user_id'],
            'Keputusan pengajuan judul',
            $message,
            $keputusan === 'ditolak' ? 'danger' : ($keputusan === 'revisi' ? 'warning' : 'info'),
            '/tugas-akhir/pengajuan/' . $pengajuan['id']
        );

        if ($keputusan === 'diverifikasi') {
            TugasAkhirService::notifyDekanFakultas(
                (int) $pengajuan['fakultas_id'],
                'Pengajuan judul menunggu persetujuan',
                $pengajuan['mahasiswa_nama'] . ' (' . $pengajuan['nim'] . ') telah diverifikasi dan menunggu keputusan Dekan.',
                'info',
                '/tugas-akhir/verifikasi/' . $pengajuan['id']
            );
        }

        Session::flash('_success', 'Keputusan pengajuan berhasil disimpan.');

        return $this->redirect('/tugas-akhir/verifikasi/' . $pengajuan['id']);
    }

    /**
     * Menerbitkan hasil persetujuan judul. Hanya Kaprodi, hanya setelah
     * pengajuan berstatus diterima dan Dosen Pembimbing 1–2 ditetapkan,
     * dan hanya sekali untuk satu hasil persetujuan.
     */
    public function publish(Request $request, string $id): Response
    {
        $pengajuan = $this->findPengajuan($id);
        $this->authorizeView($pengajuan);

        if (!Auth::hasRole('kaprodi')) {
            throw new HttpException(403, 'Hanya Kaprodi yang berwenang menerbitkan hasil persetujuan.');
        }

        if (!empty($pengajuan['diterbitkan_at'])) {
            throw new HttpException(403, 'Hasil persetujuan sudah diterbitkan.');
        }

        if ((string) $pengajuan['status'] !== 'diterima') {
            throw new HttpException(403, 'Hasil persetujuan belum dapat diterbitkan karena pengajuan belum disetujui.');
        }

        $pembimbing = (new Pembimbing())->activeForPengajuan((int) $pengajuan['id']);
        $byUrutan = [];

        foreach ($pembimbing as $row) {
            $byUrutan[(int) $row['urutan']] = (string) $row['dosen_nama'];
        }

        if (!isset($byUrutan[1], $byUrutan[2])) {
            throw new HttpException(403, 'Hasil persetujuan belum dapat diterbitkan karena Dosen Pembimbing 1 dan 2 belum ditetapkan.');
        }

        $pengajuanId = (int) $pengajuan['id'];

        db()->transaction(static function () use ($pengajuanId): void {
            $stmt = db()->query(
                'UPDATE pengajuan_judul SET diterbitkan_at = ?, diterbitkan_oleh = ? WHERE id = ? AND diterbitkan_at IS NULL',
                [date('Y-m-d H:i:s'), (int) Auth::id(), $pengajuanId]
            );

            if ($stmt->rowCount() === 0) {
                throw new HttpException(403, 'Hasil persetujuan sudah diterbitkan.');
            }
        });

        TugasAkhirService::log(
            (int) Auth::id(),
            'terbitkan_persetujuan_judul',
            'pengajuan_judul',
            $pengajuanId,
            'Menerbitkan hasil persetujuan pengajuan judul.'
        );

        TugasAkhirService::notify(
            (int) $pengajuan['mahasiswa_user_id'],
            'Hasil pengajuan judul telah diterbitkan',
            'Hasil persetujuan judul Anda telah diterbitkan. Dosen Pembimbing 1: ' . $byUrutan[1]
            . '. Dosen Pembimbing 2: ' . $byUrutan[2] . '.',
            'success',
            '/tugas-akhir/pengajuan/' . $pengajuanId
        );

        Session::flash('_success', 'Hasil persetujuan judul berhasil diterbitkan.');

        return $this->redirect('/tugas-akhir/verifikasi/' . $pengajuanId);
    }

    public function assign(Request $request, string $id): Response
    {
        $pengajuan = $this->findPengajuan($id);
        $this->authorizeView($pengajuan);

        if (!can('pembimbing.assign')) {
            throw new HttpException(403, 'Anda tidak memiliki kewenangan menetapkan pembimbing.');
        }

        if ((string) $pengajuan['status'] !== 'diterima') {
            throw new HttpException(403, 'Pembimbing hanya dapat ditetapkan setelah judul diterima.');
        }

        $max = TugasAkhirService::maxPembimbing();
        $data = $this->validate($request, [
            'dosen_id' => 'required|integer|exists:dosen,id',
            'urutan' => 'nullable|integer|in:1,2',
            'catatan' => 'nullable|string|max:255',
        ]);

        $dosenId = (int) $data['dosen_id'];
        $dosen = (new Dosen())->detail($dosenId);

        if ($dosen === null) {
            throw new ValidationException(['dosen_id' => 'Dosen tidak ditemukan.'], $request->all());
        }

        $model = new Pembimbing();
        $active = $model->activeForPengajuan((int) $pengajuan['id']);

        foreach ($active as $row) {
            if ((int) $row['dosen_id'] === $dosenId) {
                Session::flash('_warning', 'Dosen tersebut sudah menjadi pembimbing aktif pada pengajuan ini.');

                return $this->redirect('/tugas-akhir/verifikasi/' . $pengajuan['id']);
            }
        }

        $urutan = (int) ($data['urutan'] ?? 0);
        $urutan = $urutan > 0 ? $urutan : $model->nextUrutan((int) $pengajuan['id']);

        if ($urutan > $max) {
            throw new ValidationException(
                ['urutan' => 'Jumlah pembimbing maksimal ' . $max . ' orang.'],
                $request->all()
            );
        }

        $catatan = trim((string) ($data['catatan'] ?? ''));

        db()->transaction(static function () use ($pengajuan, $dosenId, $urutan, $catatan, $model): void {
            foreach ($model->activeForPengajuan((int) $pengajuan['id']) as $row) {
                if ((int) $row['urutan'] === $urutan) {
                    $model->update((int) $row['id'], [
                        'status' => 'diganti',
                        'dilepas_at' => date('Y-m-d H:i:s'),
                        'dilepas_oleh' => (int) Auth::id(),
                        'catatan' => 'Diganti oleh pembimbing baru.',
                    ]);
                }
            }

            $model->create([
                'pengajuan_judul_id' => (int) $pengajuan['id'],
                'dosen_id' => $dosenId,
                'urutan' => $urutan,
                'status' => 'aktif',
                'catatan' => $catatan !== '' ? $catatan : null,
                'ditetapkan_at' => date('Y-m-d H:i:s'),
                'ditetapkan_oleh' => (int) Auth::id(),
            ]);
        });

        TugasAkhirService::log(
            (int) Auth::id(),
            'tetapkan_pembimbing',
            'pembimbing',
            (int) $pengajuan['id'],
            'Menetapkan ' . $dosen['nama'] . ' sebagai pembimbing ' . $urutan . '.'
        );

        TugasAkhirService::notify(
            (int) $dosen['user_id'],
            'Penugasan pembimbing baru',
            'Anda ditetapkan sebagai pembimbing ' . $urutan . ' untuk ' . $pengajuan['mahasiswa_nama'] . '.',
            'info',
            '/tugas-akhir/pembimbingan'
        );

        TugasAkhirService::notify(
            (int) $pengajuan['mahasiswa_user_id'],
            'Pembimbing ditetapkan',
            $dosen['nama'] . ' ditetapkan sebagai pembimbing ' . $urutan . ' tugas akhir Anda.',
            'info',
            '/tugas-akhir/pengajuan/' . $pengajuan['id']
        );

        Session::flash('_success', 'Pembimbing berhasil ditetapkan.');

        return $this->redirect('/tugas-akhir/verifikasi/' . $pengajuan['id']);
    }

    public function release(Request $request, string $id, string $pembimbingId): Response
    {
        $pengajuan = $this->findPengajuan($id);
        $this->authorizeView($pengajuan);

        if (!can('pembimbing.assign')) {
            throw new HttpException(403, 'Anda tidak memiliki kewenangan melepas pembimbing.');
        }

        $model = new Pembimbing();
        $pembimbing = $model->find((int) $pembimbingId);

        if (
            $pembimbing === null
            || (int) $pembimbing['pengajuan_judul_id'] !== (int) $pengajuan['id']
            || (string) $pembimbing['status'] !== 'aktif'
        ) {
            throw new HttpException(404, 'Penugasan pembimbing tidak ditemukan.');
        }

        $dosen = (new Dosen())->detail((int) $pembimbing['dosen_id']);
        $catatan = trim((string) $request->input('catatan', ''));

        $model->update((int) $pembimbing['id'], [
            'status' => 'dilepas',
            'dilepas_at' => date('Y-m-d H:i:s'),
            'dilepas_oleh' => (int) Auth::id(),
            'catatan' => $catatan !== '' ? mb_substr($catatan, 0, 255) : 'Dilepas dari penugasan.',
        ]);

        TugasAkhirService::log(
            (int) Auth::id(),
            'lepas_pembimbing',
            'pembimbing',
            (int) $pembimbing['id'],
            'Melepas pembimbing ' . ($dosen['nama'] ?? '-') . ' dari pengajuan.'
        );

        if ($dosen !== null) {
            TugasAkhirService::notify(
                (int) $dosen['user_id'],
                'Penugasan pembimbing berakhir',
                'Penugasan Anda sebagai pembimbing ' . $pengajuan['mahasiswa_nama'] . ' telah dilepas.',
                'warning',
                '/tugas-akhir/pembimbingan'
            );
        }

        TugasAkhirService::notify(
            (int) $pengajuan['mahasiswa_user_id'],
            'Pembimbing dilepas',
            'Penetapan pembimbing tugas akhir Anda diperbarui oleh program studi.',
            'warning',
            '/tugas-akhir/pengajuan/' . $pengajuan['id']
        );

        Session::flash('_success', 'Penugasan pembimbing berhasil dilepas. Riwayat tetap tersimpan.');

        return $this->redirect('/tugas-akhir/verifikasi/' . $pengajuan['id']);
    }

    public function respond(Request $request, string $id): Response
    {
        $pengajuan = $this->findPengajuan($id);

        if (!$this->canRespond()) {
            throw new HttpException(403, 'Anda tidak memiliki kewenangan memberi tanggapan.');
        }

        $this->authorizeView($pengajuan);

        $data = $this->validate($request, [
            'isi' => 'required|string|max:2000',
        ]);

        (new TanggapanPengajuan())->create([
            'pengajuan_judul_id' => (int) $pengajuan['id'],
            'user_id' => (int) Auth::id(),
            'isi' => trim((string) $data['isi']),
        ]);

        TugasAkhirService::log(
            (int) Auth::id(),
            'tanggapi_pengajuan',
            'pengajuan_judul',
            (int) $pengajuan['id'],
            'Memberikan tanggapan pada pengajuan judul.'
        );

        TugasAkhirService::notify(
            (int) $pengajuan['mahasiswa_user_id'],
            'Tanggapan pengajuan judul',
            'Ada tanggapan baru pada pengajuan judul Anda.',
            'info',
            '/tugas-akhir/pengajuan/' . $pengajuan['id']
        );

        Session::flash('_success', 'Tanggapan berhasil dikirim.');

        return $this->redirect('/tugas-akhir/verifikasi/' . $pengajuan['id']);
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

    /** @param array<string, mixed> $pengajuan */
    private function authorizeView(array $pengajuan): void
    {
        $dosen = TugasAkhirService::dosenProfile((int) Auth::id());

        if ($dosen === null) {
            throw new HttpException(403, 'Profil dosen tidak tersedia untuk akun ini.');
        }

        if (Auth::hasRole('dekan') && (int) $dosen['fakultas_id'] === (int) $pengajuan['fakultas_id']) {
            return;
        }

        if (Auth::hasRole('kaprodi') && (int) $dosen['prodi_id'] === (int) $pengajuan['prodi_id']) {
            return;
        }

        if (TugasAkhirService::canAccessPengajuanForDosen((int) $dosen['id'], (int) $pengajuan['id'])) {
            return;
        }

        throw new HttpException(403, 'Pengajuan ini berada di luar cakupan kewenangan Anda.');
    }

    private function canRespond(): bool
    {
        return can('bimbingan.verify') || can('ta.decide');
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
}
