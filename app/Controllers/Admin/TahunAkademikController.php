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
use App\Models\TahunAkademik;

/**
 * Master data tahun akademik.
 */
final class TahunAkademikController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->view('admin/tahun-akademik/index', [
            'judul' => 'Tahun Akademik',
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
            'kode' => 'required|string|max:15|unique:tahun_akademik,kode',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date',
        ]);

        $this->pastikanRentang((string) $data['tanggal_mulai'], (string) $data['tanggal_selesai'], $request);

        $aktif = $request->input('is_active') === '1';

        $id = db()->transaction(static function () use ($data, $aktif): int {
            if ($aktif) {
                db()->execute('UPDATE tahun_akademik SET is_active = 0');
            }

            return (new TahunAkademik())->create([
                'kode' => (string) $data['kode'],
                'tanggal_mulai' => (string) $data['tanggal_mulai'],
                'tanggal_selesai' => (string) $data['tanggal_selesai'],
                'is_active' => $aktif ? 1 : 0,
            ]);
        });

        (new LogAktivitas())->catat(
            Auth::id(),
            'create',
            'tahun_akademik',
            $id,
            'Menambahkan tahun akademik ' . $data['kode']
        );

        Session::flash('_success', 'Tahun akademik berhasil ditambahkan.');

        return $this->redirect('/admin/tahun-akademik');
    }

    public function edit(Request $request, string $id): Response
    {
        return $this->form($this->findTahun($id));
    }

    public function update(Request $request, string $id): Response
    {
        $tahun = $this->findTahun($id);
        $tahunId = (int) $tahun['id'];

        $data = $this->validate($request, [
            'kode' => 'required|string|max:15|unique:tahun_akademik,kode,' . $tahunId,
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date',
        ]);

        $this->pastikanRentang((string) $data['tanggal_mulai'], (string) $data['tanggal_selesai'], $request);

        $aktif = $request->input('is_active') === '1';

        db()->transaction(static function () use ($data, $tahunId, $aktif): void {
            if ($aktif) {
                db()->execute('UPDATE tahun_akademik SET is_active = 0 WHERE id <> ?', [$tahunId]);
            }

            (new TahunAkademik())->update($tahunId, [
                'kode' => (string) $data['kode'],
                'tanggal_mulai' => (string) $data['tanggal_mulai'],
                'tanggal_selesai' => (string) $data['tanggal_selesai'],
                'is_active' => $aktif ? 1 : 0,
            ]);
        });

        (new LogAktivitas())->catat(
            Auth::id(),
            'update',
            'tahun_akademik',
            $tahunId,
            'Memperbarui tahun akademik ' . $data['kode']
        );

        Session::flash('_success', 'Tahun akademik berhasil diperbarui.');

        return $this->redirect('/admin/tahun-akademik');
    }

    public function destroy(Request $request, string $id): Response
    {
        $tahun = $this->findTahun($id);
        $tahunId = (int) $tahun['id'];

        $jumlahPeriode = (int) (db()->selectOne(
            'SELECT COUNT(*) AS total FROM periode_akademik WHERE tahun_akademik_id = ?',
            [$tahunId]
        )['total'] ?? 0);

        if ($jumlahPeriode > 0) {
            Session::flash('_error_message', 'Tahun akademik tidak dapat dihapus karena masih memiliki ' . $jumlahPeriode . ' periode akademik.');
            return $this->redirect('/admin/tahun-akademik');
        }

        (new TahunAkademik())->delete($tahunId);

        (new LogAktivitas())->catat(
            Auth::id(),
            'delete',
            'tahun_akademik',
            $tahunId,
            'Menghapus tahun akademik ' . $tahun['kode']
        );

        Session::flash('_success', 'Tahun akademik berhasil dihapus.');

        return $this->redirect('/admin/tahun-akademik');
    }

    private function form(?array $tahun): Response
    {
        return $this->view('admin/tahun-akademik/form', [
            'judul' => $tahun === null ? 'Tambah Tahun Akademik' : 'Ubah Tahun Akademik',
            'tahun' => $tahun,
        ]);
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
    private function findTahun(string $id): array
    {
        if (!ctype_digit($id)) {
            throw new HttpException(404, 'Tahun akademik tidak ditemukan.');
        }

        $tahun = (new TahunAkademik())->find((int) $id);

        if ($tahun === null) {
            throw new HttpException(404, 'Tahun akademik tidak ditemukan.');
        }

        return $tahun;
    }
}
