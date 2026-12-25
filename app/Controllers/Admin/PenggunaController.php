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
use App\Models\Dosen;
use App\Models\LogAktivitas;
use App\Models\Mahasiswa;
use App\Models\ProgramStudi;
use App\Models\Role;
use App\Models\User;

/**
 * Pengelolaan akun pengguna beserta profil mahasiswa/dosen.
 */
final class PenggunaController extends Controller
{
    public function index(Request $request): Response
    {
        $query = trim((string) $request->input('q', ''));

        return $this->view('admin/pengguna/index', [
            'judul' => 'Pengguna',
            'pengguna' => (new User())->listWithRoles($query),
            'q' => $query,
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->view('admin/pengguna/create', [
            'judul' => 'Tambah Pengguna',
            'programStudi' => (new ProgramStudi())->forSelect(),
        ]);
    }

    public function store(Request $request): Response
    {
        $roleInput = (string) $request->input('role', '');

        $rules = [
            'nama' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email',
            'password' => 'required|string|min:8|max:72|confirmed',
            'role' => 'required|in:admin,mahasiswa,dosen,kaprodi,dekan',
        ];

        if ($roleInput === 'mahasiswa') {
            $rules += [
                'nim' => 'required|string|max:20|unique:mahasiswa,nim',
                'program_studi_id' => 'required|integer|exists:program_studi,id',
                'angkatan' => 'required|integer|min:1900|max:2100',
            ];
        } elseif (in_array($roleInput, ['dosen', 'kaprodi', 'dekan'], true)) {
            $rules += [
                'nidn' => 'nullable|string|max:20|unique:dosen,nidn',
                'program_studi_id' => 'required|integer|exists:program_studi,id',
                'jabatan_akademik' => 'nullable|string|max:50',
            ];
        }

        $data = $this->validate($request, $rules);

        $role = (new Role())->findBySlug((string) $data['role']);

        if ($role === null) {
            throw new ValidationException(['role' => 'Role yang dipilih tidak ditemukan.'], $request->all());
        }

        $userId = db()->transaction(static function () use ($data, $role): int {
            $userModel = new User();

            $userId = $userModel->create([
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

            if ($data['role'] === 'mahasiswa') {
                (new Mahasiswa())->create([
                    'user_id' => $userId,
                    'program_studi_id' => (int) $data['program_studi_id'],
                    'nim' => (string) $data['nim'],
                    'angkatan' => (int) $data['angkatan'],
                    'status' => 'aktif',
                ]);
            }

            if (in_array($data['role'], ['dosen', 'kaprodi', 'dekan'], true)) {
                $nidn = trim((string) ($data['nidn'] ?? ''));

                (new Dosen())->create([
                    'user_id' => $userId,
                    'program_studi_id' => (int) $data['program_studi_id'],
                    'nidn' => $nidn !== '' ? $nidn : null,
                    'jabatan_akademik' => trim((string) ($data['jabatan_akademik'] ?? '')) ?: null,
                    'is_active' => 1,
                ]);
            }

            return $userId;
        });

        (new LogAktivitas())->catat(
            Auth::id(),
            'create',
            'users',
            $userId,
            'Menambahkan pengguna ' . $data['nama'] . ' sebagai ' . $data['role']
        );

        Session::flash('_success', 'Pengguna berhasil ditambahkan.');

        return $this->redirect('/admin/pengguna');
    }

    public function edit(Request $request, string $id): Response
    {
        $user = $this->findUser($id);
        $userId = (int) $user['id'];

        $mahasiswa = (new Mahasiswa())->findBy('user_id', $userId);
        $dosen = (new Dosen())->findBy('user_id', $userId);
        $roleSlug = 'mahasiswa';

        foreach ((new User())->rolesFor($userId) as $role) {
            if (in_array((string) $role['slug'], ['admin', 'mahasiswa', 'dosen', 'kaprodi', 'dekan'], true)) {
                $roleSlug = (string) $role['slug'];
                break;
            }
        }

        return $this->view('admin/pengguna/edit', [
            'judul' => 'Ubah Pengguna',
            'user' => $user,
            'mahasiswa' => $mahasiswa !== null ? ((new Mahasiswa())->detail((int) $mahasiswa['id']) ?? $mahasiswa) : null,
            'dosen' => $dosen !== null ? ((new Dosen())->detail((int) $dosen['id']) ?? $dosen) : null,
            'roleSlug' => $roleSlug,
        ]);
    }

    /**
     * Hanya email dan kata sandi yang dapat diubah di sini. Nama,
     * role, NIM/NIDN, dan data akademik mengikuti master data
     * mahasiswa/dosen dan tidak diubah melalui pengelolaan akun.
     */
    public function update(Request $request, string $id): Response
    {
        $user = $this->findUser($id);
        $userId = (int) $user['id'];

        $data = $this->validate($request, [
            'email' => 'required|email|max:150|unique:users,email,' . $userId,
            'password' => 'nullable|string|min:8|max:72|confirmed',
        ]);

        $userData = [
            'email' => mb_strtolower((string) $data['email']),
        ];

        if (!empty($data['password'])) {
            $userData['password'] = password_hash((string) $data['password'], Auth::algorithm());
        }

        (new User())->update($userId, $userData);

        (new LogAktivitas())->catat(
            Auth::id(),
            'update',
            'users',
            $userId,
            'Memperbarui email akun ' . $user['nama']
        );

        Session::flash('_success', 'Pengguna berhasil diperbarui.');

        return $this->redirect('/admin/pengguna');
    }

    public function destroy(Request $request, string $id): Response
    {
        $user = $this->findUser($id);
        $userId = (int) $user['id'];

        if ($userId === (int) Auth::id()) {
            Session::flash('_error_message', 'Anda tidak dapat menghapus akun sendiri.');
            return $this->redirect('/admin/pengguna');
        }

        $mahasiswa = (new Mahasiswa())->findBy('user_id', $userId);
        $dosen = (new Dosen())->findBy('user_id', $userId);

        if ($mahasiswa !== null) {
            $pengajuan = (int) (db()->selectOne(
                'SELECT COUNT(*) AS total FROM pengajuan_judul WHERE mahasiswa_id = ?',
                [(int) $mahasiswa['id']]
            )['total'] ?? 0);

            if ($pengajuan > 0) {
                Session::flash('_error_message', 'Pengguna tidak dapat dihapus karena profil mahasiswanya memiliki ' . $pengajuan . ' pengajuan judul. Nonaktifkan akun sebagai alternatif.');
                return $this->redirect('/admin/pengguna');
            }
        }

        if ($dosen !== null) {
            $penugasan = (int) (db()->selectOne(
                'SELECT (SELECT COUNT(*) FROM pembimbing WHERE dosen_id = ?)
                      + (SELECT COUNT(*) FROM penguji WHERE dosen_id = ?)
                      + (SELECT COUNT(*) FROM penilaian WHERE dosen_id = ?) AS total',
                [(int) $dosen['id'], (int) $dosen['id'], (int) $dosen['id']]
            )['total'] ?? 0);

            if ($penugasan > 0) {
                Session::flash('_error_message', 'Pengguna tidak dapat dihapus karena profil dosennya masih memiliki penugasan. Nonaktifkan akun sebagai alternatif.');
                return $this->redirect('/admin/pengguna');
            }
        }

        db()->transaction(static function () use ($userId, $mahasiswa, $dosen): void {
            if ($mahasiswa !== null) {
                (new Mahasiswa())->delete((int) $mahasiswa['id']);
            }

            if ($dosen !== null) {
                (new Dosen())->delete((int) $dosen['id']);
            }

            (new User())->delete($userId);
        });

        (new LogAktivitas())->catat(
            Auth::id(),
            'delete',
            'users',
            $userId,
            'Menghapus pengguna ' . $user['nama']
        );

        Session::flash('_success', 'Pengguna berhasil dihapus.');

        return $this->redirect('/admin/pengguna');
    }

    public function toggleStatus(Request $request, string $id): Response
    {
        if (!ctype_digit($id)) {
            throw new HttpException(404, 'Pengguna tidak ditemukan.');
        }

        $model = new User();
        $user = $model->find((int) $id);

        if ($user === null) {
            throw new HttpException(404, 'Pengguna tidak ditemukan.');
        }

        if ((int) $user['id'] === (int) Auth::id()) {
            Session::flash('_error_message', 'Anda tidak dapat mengubah status akun sendiri.');
            return $this->back('/admin/pengguna');
        }

        $statusBaru = (int) $user['is_active'] === 1 ? 0 : 1;
        $model->update((int) $user['id'], ['is_active' => $statusBaru]);

        (new LogAktivitas())->catat(
            Auth::id(),
            $statusBaru === 1 ? 'activate' : 'deactivate',
            'users',
            (int) $user['id'],
            ($statusBaru === 1 ? 'Mengaktifkan' : 'Menonaktifkan') . ' akun ' . $user['nama']
        );

        Session::flash('_success', 'Status pengguna berhasil diperbarui.');

        return $this->back('/admin/pengguna');
    }

    /** @return array<string, mixed> */
    private function findUser(string $id): array
    {
        if (!ctype_digit($id)) {
            throw new HttpException(404, 'Pengguna tidak ditemukan.');
        }

        $user = (new User())->find((int) $id);

        if ($user === null) {
            throw new HttpException(404, 'Pengguna tidak ditemukan.');
        }

        return $user;
    }
}
