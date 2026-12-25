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
use App\Models\KomponenPenilaian;
use App\Models\LogAktivitas;

/**
 * Master data komponen penilaian sidang.
 * Bobot ditentukan universitas dan dipakai view nilai tertimbang.
 */
final class KomponenPenilaianController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->view('admin/komponen-penilaian/index', [
            'judul' => 'Komponen Penilaian',
            'komponen' => (new KomponenPenilaian())->all('id ASC'),
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->form(null);
    }

    public function store(Request $request): Response
    {
        $data = $this->validate($request, [
            'nama' => 'required|string|max:100|unique:komponen_penilaian,nama',
            'deskripsi' => 'nullable|string|max:255',
            'kelompok' => 'nullable|string|max:100',
            'bobot' => 'required|numeric',
        ]);

        $bobot = (float) $data['bobot'];

        if ($bobot <= 0 || $bobot > 100) {
            throw new ValidationException(
                ['bobot' => 'Bobot harus lebih dari 0 dan maksimal 100.'],
                $request->all()
            );
        }

        $id = (new KomponenPenilaian())->create([
            'nama' => (string) $data['nama'],
            'deskripsi' => trim((string) ($data['deskripsi'] ?? '')) ?: null,
            'kelompok' => trim((string) ($data['kelompok'] ?? '')) ?: null,
            'bobot' => $bobot,
            'is_active' => $request->input('is_active') === '1' ? 1 : 0,
        ]);

        (new LogAktivitas())->catat(
            Auth::id(),
            'create',
            'komponen_penilaian',
            $id,
            'Menambahkan komponen penilaian ' . $data['nama']
        );

        Session::flash('_success', 'Komponen penilaian berhasil ditambahkan.');

        return $this->redirect('/admin/komponen-penilaian');
    }

    public function edit(Request $request, string $id): Response
    {
        return $this->form($this->findKomponen($id));
    }

    public function update(Request $request, string $id): Response
    {
        $komponen = $this->findKomponen($id);
        $komponenId = (int) $komponen['id'];

        $data = $this->validate($request, [
            'nama' => 'required|string|max:100|unique:komponen_penilaian,nama,' . $komponenId,
            'deskripsi' => 'nullable|string|max:255',
            'kelompok' => 'nullable|string|max:100',
            'bobot' => 'required|numeric',
        ]);

        $bobot = (float) $data['bobot'];

        if ($bobot <= 0 || $bobot > 100) {
            throw new ValidationException(
                ['bobot' => 'Bobot harus lebih dari 0 dan maksimal 100.'],
                $request->all()
            );
        }

        (new KomponenPenilaian())->update($komponenId, [
            'nama' => (string) $data['nama'],
            'deskripsi' => trim((string) ($data['deskripsi'] ?? '')) ?: null,
            'kelompok' => trim((string) ($data['kelompok'] ?? '')) ?: null,
            'bobot' => $bobot,
            'is_active' => $request->input('is_active') === '1' ? 1 : 0,
        ]);

        (new LogAktivitas())->catat(
            Auth::id(),
            'update',
            'komponen_penilaian',
            $komponenId,
            'Memperbarui komponen penilaian ' . $data['nama']
        );

        Session::flash('_success', 'Komponen penilaian berhasil diperbarui.');

        return $this->redirect('/admin/komponen-penilaian');
    }

    public function destroy(Request $request, string $id): Response
    {
        $komponen = $this->findKomponen($id);
        $komponenId = (int) $komponen['id'];

        $jumlahPenilaian = (int) (db()->selectOne(
            'SELECT COUNT(*) AS total FROM penilaian WHERE komponen_penilaian_id = ?',
            [$komponenId]
        )['total'] ?? 0);

        if ($jumlahPenilaian > 0) {
            Session::flash('_error_message', 'Komponen penilaian tidak dapat dihapus karena sudah digunakan pada ' . $jumlahPenilaian . ' penilaian.');
            return $this->redirect('/admin/komponen-penilaian');
        }

        (new KomponenPenilaian())->delete($komponenId);

        (new LogAktivitas())->catat(
            Auth::id(),
            'delete',
            'komponen_penilaian',
            $komponenId,
            'Menghapus komponen penilaian ' . $komponen['nama']
        );

        Session::flash('_success', 'Komponen penilaian berhasil dihapus.');

        return $this->redirect('/admin/komponen-penilaian');
    }

    private function form(?array $komponen): Response
    {
        return $this->view('admin/komponen-penilaian/form', [
            'judul' => $komponen === null ? 'Tambah Komponen Penilaian' : 'Ubah Komponen Penilaian',
            'komponen' => $komponen,
        ]);
    }

    /** @return array<string, mixed> */
    private function findKomponen(string $id): array
    {
        if (!ctype_digit($id)) {
            throw new HttpException(404, 'Komponen penilaian tidak ditemukan.');
        }

        $komponen = (new KomponenPenilaian())->find((int) $id);

        if ($komponen === null) {
            throw new HttpException(404, 'Komponen penilaian tidak ditemukan.');
        }

        return $komponen;
    }
}
