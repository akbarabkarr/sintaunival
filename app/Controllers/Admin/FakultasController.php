<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\Fakultas;
use App\Models\LogAktivitas;

/**
 * Master data fakultas.
 */
final class FakultasController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->view('admin/fakultas/index', [
            'judul' => 'Fakultas',
            'fakultas' => (new Fakultas())->withProdiCount(),
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->form(null);
    }

    public function store(Request $request): Response
    {
        $data = $this->validate($request, [
            'kode' => 'required|string|max:20|unique:fakultas,kode',
            'nama' => 'required|string|max:150',
        ]);

        $kode = mb_strtoupper((string) $data['kode']);
        $id = (new Fakultas())->create([
            'kode' => $kode,
            'nama' => (string) $data['nama'],
            'is_active' => 1,
        ]);

        (new LogAktivitas())->catat(
            Auth::id(),
            'create',
            'fakultas',
            $id,
            'Menambahkan fakultas ' . $data['nama']
        );

        Session::flash('_success', 'Fakultas berhasil ditambahkan.');

        return $this->redirect('/admin/fakultas');
    }

    public function edit(Request $request, string $id): Response
    {
        return $this->form($this->findFakultas($id));
    }

    public function update(Request $request, string $id): Response
    {
        $fakultas = $this->findFakultas($id);
        $fakultasId = (int) $fakultas['id'];

        $data = $this->validate($request, [
            'kode' => 'required|string|max:20|unique:fakultas,kode,' . $fakultasId,
            'nama' => 'required|string|max:150',
            'is_active' => 'nullable|in:0,1',
        ]);

        (new Fakultas())->update($fakultasId, [
            'kode' => mb_strtoupper((string) $data['kode']),
            'nama' => (string) $data['nama'],
            'is_active' => (string) ($data['is_active'] ?? '0') === '1' ? 1 : 0,
        ]);

        (new LogAktivitas())->catat(
            Auth::id(),
            'update',
            'fakultas',
            $fakultasId,
            'Memperbarui fakultas ' . $data['nama']
        );

        Session::flash('_success', 'Fakultas berhasil diperbarui.');

        return $this->redirect('/admin/fakultas');
    }

    public function destroy(Request $request, string $id): Response
    {
        $fakultas = $this->findFakultas($id);
        $fakultasId = (int) $fakultas['id'];

        $jumlahProdi = (int) (db()->selectOne(
            'SELECT COUNT(*) AS total FROM program_studi WHERE fakultas_id = ?',
            [$fakultasId]
        )['total'] ?? 0);

        if ($jumlahProdi > 0) {
            Session::flash('_error_message', 'Fakultas tidak dapat dihapus karena masih memiliki ' . $jumlahProdi . ' program studi.');
            return $this->redirect('/admin/fakultas');
        }

        (new Fakultas())->delete($fakultasId);

        (new LogAktivitas())->catat(
            Auth::id(),
            'delete',
            'fakultas',
            $fakultasId,
            'Menghapus fakultas ' . $fakultas['nama']
        );

        Session::flash('_success', 'Fakultas berhasil dihapus.');

        return $this->redirect('/admin/fakultas');
    }

    private function form(?array $fakultas): Response
    {
        return $this->view('admin/fakultas/form', [
            'judul' => $fakultas === null ? 'Tambah Fakultas' : 'Ubah Fakultas',
            'fakultas' => $fakultas,
        ]);
    }

    /** @return array<string, mixed> */
    private function findFakultas(string $id): array
    {
        if (!ctype_digit($id)) {
            throw new HttpException(404, 'Fakultas tidak ditemukan.');
        }

        $fakultas = (new Fakultas())->find((int) $id);

        if ($fakultas === null) {
            throw new HttpException(404, 'Fakultas tidak ditemukan.');
        }

        return $fakultas;
    }
}
