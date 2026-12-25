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
use App\Models\ProgramStudi;

/**
 * Master data program studi.
 */
final class ProgramStudiController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->view('admin/program-studi/index', [
            'judul' => 'Program Studi',
            'programStudi' => (new ProgramStudi())->withFakultas(),
            'fakultas' => (new Fakultas())->all('nama ASC'),
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->form(null);
    }

    public function store(Request $request): Response
    {
        $data = $this->validate($request, [
            'fakultas_id' => 'required|integer|exists:fakultas,id',
            'kode' => 'required|string|max:20|unique:program_studi,kode',
            'nama' => 'required|string|max:150',
            'jenjang' => 'required|string|max:10',
        ]);

        $id = (new ProgramStudi())->create([
            'fakultas_id' => (int) $data['fakultas_id'],
            'kode' => mb_strtoupper((string) $data['kode']),
            'nama' => (string) $data['nama'],
            'jenjang' => mb_strtoupper((string) $data['jenjang']),
            'is_active' => 1,
        ]);

        (new LogAktivitas())->catat(
            Auth::id(),
            'create',
            'program_studi',
            $id,
            'Menambahkan program studi ' . $data['nama']
        );

        Session::flash('_success', 'Program studi berhasil ditambahkan.');

        return $this->redirect('/admin/program-studi');
    }

    public function edit(Request $request, string $id): Response
    {
        return $this->form($this->findProgramStudi($id));
    }

    public function update(Request $request, string $id): Response
    {
        $programStudi = $this->findProgramStudi($id);
        $programStudiId = (int) $programStudi['id'];

        $data = $this->validate($request, [
            'fakultas_id' => 'required|integer|exists:fakultas,id',
            'kode' => 'required|string|max:20|unique:program_studi,kode,' . $programStudiId,
            'nama' => 'required|string|max:150',
            'jenjang' => 'required|string|max:10',
            'is_active' => 'nullable|in:0,1',
        ]);

        (new ProgramStudi())->update($programStudiId, [
            'fakultas_id' => (int) $data['fakultas_id'],
            'kode' => mb_strtoupper((string) $data['kode']),
            'nama' => (string) $data['nama'],
            'jenjang' => mb_strtoupper((string) $data['jenjang']),
            'is_active' => (string) ($data['is_active'] ?? '0') === '1' ? 1 : 0,
        ]);

        (new LogAktivitas())->catat(
            Auth::id(),
            'update',
            'program_studi',
            $programStudiId,
            'Memperbarui program studi ' . $data['nama']
        );

        Session::flash('_success', 'Program studi berhasil diperbarui.');

        return $this->redirect('/admin/program-studi');
    }

    public function destroy(Request $request, string $id): Response
    {
        $programStudi = $this->findProgramStudi($id);
        $programStudiId = (int) $programStudi['id'];

        $mahasiswa = (int) (db()->selectOne(
            'SELECT COUNT(*) AS total FROM mahasiswa WHERE program_studi_id = ?',
            [$programStudiId]
        )['total'] ?? 0);
        $dosen = (int) (db()->selectOne(
            'SELECT COUNT(*) AS total FROM dosen WHERE program_studi_id = ?',
            [$programStudiId]
        )['total'] ?? 0);

        if ($mahasiswa > 0 || $dosen > 0) {
            Session::flash('_error_message', 'Program studi tidak dapat dihapus karena masih memiliki ' . $mahasiswa . ' mahasiswa dan ' . $dosen . ' dosen.');
            return $this->redirect('/admin/program-studi');
        }

        (new ProgramStudi())->delete($programStudiId);

        (new LogAktivitas())->catat(
            Auth::id(),
            'delete',
            'program_studi',
            $programStudiId,
            'Menghapus program studi ' . $programStudi['nama']
        );

        Session::flash('_success', 'Program studi berhasil dihapus.');

        return $this->redirect('/admin/program-studi');
    }

    private function form(?array $programStudi): Response
    {
        return $this->view('admin/program-studi/form', [
            'judul' => $programStudi === null ? 'Tambah Program Studi' : 'Ubah Program Studi',
            'programStudi' => $programStudi,
            'fakultas' => (new Fakultas())->all('nama ASC'),
        ]);
    }

    /** @return array<string, mixed> */
    private function findProgramStudi(string $id): array
    {
        if (!ctype_digit($id)) {
            throw new HttpException(404, 'Program studi tidak ditemukan.');
        }

        $programStudi = (new ProgramStudi())->find((int) $id);

        if ($programStudi === null) {
            throw new HttpException(404, 'Program studi tidak ditemukan.');
        }

        return $programStudi;
    }
}
