<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\ValidationException;
use App\Models\LogAktivitas;
use App\Models\PeriodeAkademik;
use App\Models\TahunAkademik;

/**
 * Master data periode akademik (semester) di dalam tahun akademik.
 */
final class PeriodeAkademikController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->view('admin/periode-akademik/index', [
            'judul' => 'Periode Akademik',
            'periode' => (new PeriodeAkademik())->withTahun(),
            'tahunAkademik' => (new TahunAkademik())->allOrdered(),
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->form(null);
    }

    public function store(Request $request): Response
    {
        $data = $this->validate($request, [
            'tahun_akademik_id' => 'required|integer|exists:tahun_akademik,id',
            'nama' => 'required|string|max:50',
            'jenis' => 'required|string|max:20',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date',
        ]);

        $tahunId = (int) $data['tahun_akademik_id'];
        $nama = trim((string) $data['nama']);

        $this->pastikanUnik($tahunId, $nama, null, $request);
        $this->pastikanRentang((string) $data['tanggal_mulai'], (string) $data['tanggal_selesai'], $request);

        $aktif = $request->input('is_active') === '1';

        $id = db()->transaction(static function () use ($data, $tahunId, $nama, $aktif): int {
            if ($aktif) {
                db()->execute('UPDATE periode_akademik SET is_active = 0');
            }

            return (new PeriodeAkademik())->create([
                'tahun_akademik_id' => $tahunId,
                'nama' => $nama,
                'jenis' => (string) $data['jenis'],
                'tanggal_mulai' => (string) $data['tanggal_mulai'],
                'tanggal_selesai' => (string) $data['tanggal_selesai'],
                'is_active' => $aktif ? 1 : 0,
            ]);
        });

        (new LogAktivitas())->catat(
            Auth::id(),
            'create',
            'periode_akademik',
            $id,
            'Menambahkan periode akademik ' . $nama
        );

        Session::flash('_success', 'Periode akademik berhasil ditambahkan.');

        return $this->redirect('/admin/periode-akademik');
    }

    public function edit(Request $request, string $id): Response
    {
        return $this->form($this->findPeriode($id));
    }

    public function update(Request $request, string $id): Response
    {
        $periode = $this->findPeriode($id);
        $periodeId = (int) $periode['id'];

        $data = $this->validate($request, [
            'tahun_akademik_id' => 'required|integer|exists:tahun_akademik,id',
            'nama' => 'required|string|max:50',
            'jenis' => 'required|string|max:20',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date',
        ]);

        $tahunId = (int) $data['tahun_akademik_id'];
        $nama = trim((string) $data['nama']);

        $this->pastikanUnik($tahunId, $nama, $periodeId, $request);
        $this->pastikanRentang((string) $data['tanggal_mulai'], (string) $data['tanggal_selesai'], $request);

        $aktif = $request->input('is_active') === '1';

        db()->transaction(static function () use ($data, $tahunId, $nama, $periodeId, $aktif): void {
            if ($aktif) {
                db()->execute('UPDATE periode_akademik SET is_active = 0 WHERE id <> ?', [$periodeId]);
            }

            (new PeriodeAkademik())->update($periodeId, [
                'tahun_akademik_id' => $tahunId,
                'nama' => $nama,
                'jenis' => (string) $data['jenis'],
                'tanggal_mulai' => (string) $data['tanggal_mulai'],
                'tanggal_selesai' => (string) $data['tanggal_selesai'],
                'is_active' => $aktif ? 1 : 0,
            ]);
        });

        (new LogAktivitas())->catat(
            Auth::id(),
            'update',
            'periode_akademik',
            $periodeId,
            'Memperbarui periode akademik ' . $nama
        );

        Session::flash('_success', 'Periode akademik berhasil diperbarui.');

        return $this->redirect('/admin/periode-akademik');
    }

    public function destroy(Request $request, string $id): Response
    {
        $periode = $this->findPeriode($id);
        $periodeId = (int) $periode['id'];

        $pengajuan = (int) (db()->selectOne(
            'SELECT COUNT(*) AS total FROM pengajuan_judul WHERE periode_akademik_id = ?',
            [$periodeId]
        )['total'] ?? 0);
        $sidang = (int) (db()->selectOne(
            'SELECT COUNT(*) AS total FROM sidang WHERE periode_akademik_id = ?',
            [$periodeId]
        )['total'] ?? 0);

        if ($pengajuan > 0 || $sidang > 0) {
            Session::flash('_error_message', 'Periode akademik tidak dapat dihapus karena masih digunakan oleh ' . $pengajuan . ' pengajuan judul dan ' . $sidang . ' sidang.');
            return $this->redirect('/admin/periode-akademik');
        }

        (new PeriodeAkademik())->delete($periodeId);

        (new LogAktivitas())->catat(
            Auth::id(),
            'delete',
            'periode_akademik',
            $periodeId,
            'Menghapus periode akademik ' . $periode['nama']
        );

        Session::flash('_success', 'Periode akademik berhasil dihapus.');

        return $this->redirect('/admin/periode-akademik');
    }

    private function form(?array $periode): Response
    {
        return $this->view('admin/periode-akademik/form', [
            'judul' => $periode === null ? 'Tambah Periode Akademik' : 'Ubah Periode Akademik',
            'periode' => $periode,
            'tahunAkademik' => (new TahunAkademik())->allOrdered(),
        ]);
    }

    private function pastikanUnik(int $tahunId, string $nama, ?int $ignoreId, Request $request): void
    {
        $sql = 'SELECT COUNT(*) AS total FROM periode_akademik WHERE tahun_akademik_id = ? AND nama = ?';
        $parameters = [$tahunId, $nama];

        if ($ignoreId !== null) {
            $sql .= ' AND id <> ?';
            $parameters[] = $ignoreId;
        }

        $row = db()->selectOne($sql, $parameters);

        if ((int) ($row['total'] ?? 0) > 0) {
            throw new ValidationException(
                ['nama' => 'Nama periode sudah digunakan pada tahun akademik tersebut.'],
                $request->all()
            );
        }
    }

    private function pastikanRentang(string $mulai, string $selesai, Request $request): void
    {
        if (strtotime($selesai) <= strtotime($mulai)) {
            throw new ValidationException(
                ['tanggal_selesai' => 'Tanggal selesai harus setelah tanggal mulai.'],
                $request->all()
            );
        }
    }

    /** @return array<string, mixed> */
    private function findPeriode(string $id): array
    {
        if (!ctype_digit($id)) {
            throw new HttpException(404, 'Periode akademik tidak ditemukan.');
        }

        $periode = (new PeriodeAkademik())->find((int) $id);

        if ($periode === null) {
            throw new HttpException(404, 'Periode akademik tidak ditemukan.');
        }

        return $periode;
    }
}
