<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\Dosen;
use App\Models\LogAktivitas;
use App\Models\ProgramStudi;
use App\Models\Role;
use App\Models\User;

/**
 * Pengelolaan profil dosen, termasuk Kaprodi dan Dekan yang tetap
 * memiliki profil dosen untuk penugasan pembimbing/penguji.
 */
final class DosenController extends Controller
{
    private const ROLE_AKADEMIK = ['dosen', 'kaprodi', 'dekan'];

    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('q', ''));
        $prodi = (int) $request->input('prodi', 0);
        $status = trim((string) $request->input('status', ''));

        if (!in_array($status, ['aktif', 'nonaktif'], true)) {
            $status = '';
        }

        return $this->view('admin/dosen/index', [
            'judul' => 'Data Dosen',
            'dosen' => (new Dosen())->listWithRelations($search, $prodi, $status),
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
            'nidn' => 'nullable|string|max:20|unique:dosen,nidn',
            'program_studi_id' => 'required|integer|exists:program_studi,id',
            'jabatan_akademik' => 'nullable|string|max:50',
            'role' => 'required|in:dosen,kaprodi,dekan',
        ]);

        $role = (new Role())->findBySlug((string) $data['role']);

        if ($role === null) {
            throw new HttpException(500, 'Role akademik belum tersedia.');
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

            (new Dosen())->create([
                'user_id' => $userId,
                'program_studi_id' => (int) $data['program_studi_id'],
                'nidn' => trim((string) ($data['nidn'] ?? '')) ?: null,
                'jabatan_akademik' => trim((string) ($data['jabatan_akademik'] ?? '')) ?: null,
                'is_active' => 1,
            ]);

            return $userId;
        });

        (new LogAktivitas())->catat(
            Auth::id(),
            'create',
            'dosen',
            $userId,
            'Menambahkan dosen ' . $data['nama'] . ' sebagai ' . $data['role']
        );

        Session::flash('_success', 'Data dosen berhasil ditambahkan.');

        return $this->redirect('/admin/dosen');
    }

    public function edit(Request $request, string $id): Response
    {
        return $this->form($this->findDosen($id));
    }

    public function update(Request $request, string $id): Response
    {
        $dosen = $this->findDosen($id);
        $dosenId = (int) $dosen['id'];
        $userId = (int) $dosen['user_id'];

        $data = $this->validate($request, [
            'nama' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email,' . $userId,
            'password' => 'nullable|string|min:8|max:72|confirmed',
            'nidn' => 'nullable|string|max:20|unique:dosen,nidn,' . $dosenId,
            'program_studi_id' => 'required|integer|exists:program_studi,id',
            'jabatan_akademik' => 'nullable|string|max:50',
            'role' => 'required|in:dosen,kaprodi,dekan',
            'is_active' => 'nullable|in:0,1',
        ]);

        $role = (new Role())->findBySlug((string) $data['role']);

        if ($role === null) {
            throw new HttpException(500, 'Role akademik belum tersedia.');
        }

        db()->transaction(static function () use ($data, $dosenId, $userId, $role): void {
            $userData = [
                'nama' => (string) $data['nama'],
                'email' => mb_strtolower((string) $data['email']),
                'is_active' => (string) ($data['is_active'] ?? '0') === '1' ? 1 : 0,
            ];

            if (!empty($data['password'])) {
                $userData['password'] = password_hash((string) $data['password'], Auth::algorithm());
            }

            (new User())->update($userId, $userData);

            (new Dosen())->update($dosenId, [
                'program_studi_id' => (int) $data['program_studi_id'],
                'nidn' => trim((string) ($data['nidn'] ?? '')) ?: null,
                'jabatan_akademik' => trim((string) ($data['jabatan_akademik'] ?? '')) ?: null,
                'is_active' => (string) ($data['is_active'] ?? '0') === '1' ? 1 : 0,
            ]);

            // Sinkronkan role akademik tanpa menghapus role non-akademik lain.
            $slugs = self::ROLE_AKADEMIK;
            $placeholders = implode(',', array_fill(0, count($slugs), '?'));
            db()->execute(
                "DELETE ur FROM user_roles ur
                 INNER JOIN roles r ON r.id = ur.role_id
                 WHERE ur.user_id = ? AND r.slug IN ({$placeholders})",
                array_merge([$userId], $slugs)
            );
            db()->insert('user_roles', [
                'user_id' => $userId,
                'role_id' => (int) $role['id'],
                'assigned_at' => date('Y-m-d H:i:s'),
            ]);
        });

        (new LogAktivitas())->catat(
            Auth::id(),
            'update',
            'dosen',
            $dosenId,
            'Memperbarui data dosen ' . $data['nama'] . ' dengan role ' . $data['role']
        );

        Session::flash('_success', 'Data dosen berhasil diperbarui.');

        return $this->redirect('/admin/dosen');
    }

    public function destroy(Request $request, string $id): Response
    {
        $dosen = $this->findDosen($id);
        $dosenId = (int) $dosen['id'];
        $userId = (int) $dosen['user_id'];

        if ($userId === (int) Auth::id()) {
            Session::flash('_error_message', 'Anda tidak dapat menghapus akun sendiri.');
            return $this->redirect('/admin/dosen');
        }

        $pembimbing = (int) (db()->selectOne(
            'SELECT COUNT(*) AS total FROM pembimbing WHERE dosen_id = ?',
            [$dosenId]
        )['total'] ?? 0);
        $penguji = (int) (db()->selectOne(
            'SELECT COUNT(*) AS total FROM penguji WHERE dosen_id = ?',
            [$dosenId]
        )['total'] ?? 0);
        $penilaian = (int) (db()->selectOne(
            'SELECT COUNT(*) AS total FROM penilaian WHERE dosen_id = ?',
            [$dosenId]
        )['total'] ?? 0);

        if ($pembimbing > 0 || $penguji > 0 || $penilaian > 0) {
            Session::flash('_error_message', 'Dosen tidak dapat dihapus karena masih memiliki penugasan pembimbing, penguji, atau penilaian. Nonaktifkan akun sebagai alternatif.');
            return $this->redirect('/admin/dosen');
        }

        $roles = db()->select(
            'SELECT r.slug FROM user_roles ur INNER JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = ?',
            [$userId]
        );

        foreach ($roles as $role) {
            if (!in_array((string) $role['slug'], self::ROLE_AKADEMIK, true)) {
                Session::flash('_error_message', 'Akun dosen memiliki role non-akademik (' . $role['slug'] . '). Lepaskan role tersebut sebelum menghapus.');
                return $this->redirect('/admin/dosen');
            }
        }

        db()->transaction(static function () use ($dosenId, $userId): void {
            (new Dosen())->delete($dosenId);
            (new User())->delete($userId);
        });

        (new LogAktivitas())->catat(
            Auth::id(),
            'delete',
            'dosen',
            $dosenId,
            'Menghapus dosen ' . $dosen['nama']
        );

        Session::flash('_success', 'Data dosen berhasil dihapus.');

        return $this->redirect('/admin/dosen');
    }

    private function form(?array $dosen): Response
    {
        $user = $dosen !== null ? (new User())->find((int) $dosen['user_id']) : null;
        $roleSlug = 'dosen';

        if ($user !== null) {
            $roles = (new User())->rolesFor((int) $user['id']);
            foreach ($roles as $role) {
                if (in_array((string) $role['slug'], self::ROLE_AKADEMIK, true)) {
                    $roleSlug = (string) $role['slug'];
                    break;
                }
            }
        }

        return $this->view('admin/dosen/form', [
            'judul' => $dosen === null ? 'Tambah Dosen' : 'Ubah Dosen',
            'dosen' => $dosen,
            'user' => $user,
            'roleSlug' => $roleSlug,
            'programStudi' => (new ProgramStudi())->forSelect(),
        ]);
    }

    /** @return array<string, mixed> */
    private function findDosen(string $id): array
    {
        if (!ctype_digit($id)) {
            throw new HttpException(404, 'Dosen tidak ditemukan.');
        }

        $dosen = (new Dosen())->find((int) $id);

        if ($dosen === null) {
            throw new HttpException(404, 'Dosen tidak ditemukan.');
        }

        return $dosen;
    }
}
