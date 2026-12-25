<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\LogAktivitas;
use App\Models\Mahasiswa;
use App\Models\ProgramStudi;
use App\Models\Role;
use App\Models\User;

/**
 * Pengelolaan profil mahasiswa beserta akun pengguna yang terhubung.
 */
final class MahasiswaController extends Controller
{
    private const STATUS = ['aktif', 'cuti', 'lulus', 'nonaktif'];

    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('q', ''));
        $prodi = (int) $request->input('prodi', 0);
        $status = trim((string) $request->input('status', ''));

        if (!in_array($status, self::STATUS, true)) {
            $status = '';
        }

        return $this->view('admin/mahasiswa/index', [
            'judul' => 'Data Mahasiswa',
            'mahasiswa' => (new Mahasiswa())->listWithRelations($search, $prodi, $status),
            'programStudi' => (new ProgramStudi())->forSelect(),
            'q' => $search,
            'prodi' => $prodi,
            'status' => $status,
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->form(null);
    }

    public function store(Request $request): Response
    {
        $data = $this->validate($request, [
            'nama' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email',
            'password' => 'required|string|min:8|max:72|confirmed',
            'nim' => 'required|string|max:20|unique:mahasiswa,nim',
            'program_studi_id' => 'required|integer|exists:program_studi,id',
            'angkatan' => 'required|integer|min:1900|max:2100',
            'no_hp' => 'nullable|string|max:20',
            'alamat' => 'nullable|string|max:1000',
            'status' => 'required|in:aktif,cuti,lulus,nonaktif',
        ]);

        $role = (new Role())->findBySlug('mahasiswa');

        if ($role === null) {
            throw new HttpException(500, 'Role mahasiswa belum tersedia.');
        }

        $userId = db()->transaction(static function () use ($data, $role): int {
            $userId = (new User())->create([
                'nama' => (string) $data['nama'],
                'email' => mb_strtolower((string) $data['email']),
                'password' => password_hash((string) $data['password'], Auth::algorithm()),
                'is_active' => 1,
            ]);

            db()->insert('user_roles', [
                'user_id' => $userId,
                'role_id' => (int) $role['id'],
                'assigned_at' => date('Y-m-d H:i:s'),
            ]);

            (new Mahasiswa())->create([
                'user_id' => $userId,
                'program_studi_id' => (int) $data['program_studi_id'],
                'nim' => (string) $data['nim'],
                'angkatan' => (int) $data['angkatan'],
                'no_hp' => trim((string) ($data['no_hp'] ?? '')) ?: null,
                'alamat' => trim((string) ($data['alamat'] ?? '')) ?: null,
                'status' => (string) $data['status'],
            ]);

            return $userId;
        });

        (new LogAktivitas())->catat(
            Auth::id(),
            'create',
            'mahasiswa',
            $userId,
            'Menambahkan mahasiswa ' . $data['nama'] . ' (' . $data['nim'] . ')'
        );

        Session::flash('_success', 'Data mahasiswa berhasil ditambahkan.');

        return $this->redirect('/admin/mahasiswa');
    }

    public function edit(Request $request, string $id): Response
    {
        return $this->form($this->findMahasiswa($id));
    }

    public function update(Request $request, string $id): Response
    {
        $mahasiswa = $this->findMahasiswa($id);
        $mahasiswaId = (int) $mahasiswa['id'];
        $userId = (int) $mahasiswa['user_id'];

        $rules = [
            'nama' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email,' . $userId,
            'password' => 'nullable|string|min:8|max:72|confirmed',
            'nim' => 'required|string|max:20|unique:mahasiswa,nim,' . $mahasiswaId,
            'program_studi_id' => 'required|integer|exists:program_studi,id',
            'angkatan' => 'required|integer|min:1900|max:2100',
            'no_hp' => 'nullable|string|max:20',
            'alamat' => 'nullable|string|max:1000',
            'status' => 'required|in:aktif,cuti,lulus,nonaktif',
            'is_active' => 'nullable|in:0,1',
        ];

        $data = $this->validate($request, $rules);

        db()->transaction(static function () use ($data, $mahasiswaId, $userId): void {
            $userData = [
                'nama' => (string) $data['nama'],
                'email' => mb_strtolower((string) $data['email']),
                'is_active' => (string) ($data['is_active'] ?? '0') === '1' ? 1 : 0,
            ];

            if (!empty($data['password'])) {
                $userData['password'] = password_hash((string) $data['password'], Auth::algorithm());
            }

            (new User())->update($userId, $userData);

            (new Mahasiswa())->update($mahasiswaId, [
                'program_studi_id' => (int) $data['program_studi_id'],
                'nim' => (string) $data['nim'],
                'angkatan' => (int) $data['angkatan'],
                'no_hp' => trim((string) ($data['no_hp'] ?? '')) ?: null,
                'alamat' => trim((string) ($data['alamat'] ?? '')) ?: null,
                'status' => (string) $data['status'],
            ]);
        });

        (new LogAktivitas())->catat(
            Auth::id(),
            'update',
            'mahasiswa',
            $mahasiswaId,
            'Memperbarui data mahasiswa ' . $data['nama'] . ' (' . $data['nim'] . ')'
        );

        Session::flash('_success', 'Data mahasiswa berhasil diperbarui.');

        return $this->redirect('/admin/mahasiswa');
    }

    public function destroy(Request $request, string $id): Response
    {
        $mahasiswa = $this->findMahasiswa($id);
        $mahasiswaId = (int) $mahasiswa['id'];
        $userId = (int) $mahasiswa['user_id'];

        if ($userId === (int) Auth::id()) {
            Session::flash('_error_message', 'Anda tidak dapat menghapus akun sendiri.');
            return $this->redirect('/admin/mahasiswa');
        }

        $pengajuan = (int) (db()->selectOne(
            'SELECT COUNT(*) AS total FROM pengajuan_judul WHERE mahasiswa_id = ?',
            [$mahasiswaId]
        )['total'] ?? 0);

        if ($pengajuan > 0) {
            Session::flash('_error_message', 'Mahasiswa tidak dapat dihapus karena memiliki ' . $pengajuan . ' pengajuan judul. Nonaktifkan akun sebagai alternatif.');
            return $this->redirect('/admin/mahasiswa');
        }

        db()->transaction(static function () use ($mahasiswaId, $userId): void {
            (new Mahasiswa())->delete($mahasiswaId);
            (new User())->delete($userId);
        });

        (new LogAktivitas())->catat(
            Auth::id(),
            'delete',
            'mahasiswa',
            $mahasiswaId,
            'Menghapus mahasiswa ' . $mahasiswa['nama'] . ' (' . $mahasiswa['nim'] . ')'
        );

        Session::flash('_success', 'Data mahasiswa berhasil dihapus.');

        return $this->redirect('/admin/mahasiswa');
    }

    private function form(?array $mahasiswa): Response
    {
        return $this->view('admin/mahasiswa/form', [
            'judul' => $mahasiswa === null ? 'Tambah Mahasiswa' : 'Ubah Mahasiswa',
            'mahasiswa' => $mahasiswa,
            'user' => $mahasiswa !== null ? (new User())->find((int) $mahasiswa['user_id']) : null,
            'programStudi' => (new ProgramStudi())->forSelect(),
        ]);
    }

    /** @return array<string, mixed> */
    private function findMahasiswa(string $id): array
    {
        if (!ctype_digit($id)) {
            throw new HttpException(404, 'Mahasiswa tidak ditemukan.');
        }

        $mahasiswa = (new Mahasiswa())->find((int) $id);

        if ($mahasiswa === null) {
            throw new HttpException(404, 'Mahasiswa tidak ditemukan.');
        }

        return $mahasiswa;
    }
}
