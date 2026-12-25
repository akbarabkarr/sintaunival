<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\ValidationException;
use App\Models\Dosen;
use App\Models\LogAktivitas;
use App\Models\Mahasiswa;
use App\Models\User;

/**
 * Profil pengguna dan penggantian kata sandi.
 */
final class ProfileController extends Controller
{
    public function index(Request $request): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return $this->redirect('/login');
        }

        $userId = (int) $user['id'];
        $dosen = (new Dosen())->findByUserId($userId);
        $mahasiswa = (new Mahasiswa())->findByUserId($userId);

        return $this->view('profile/index', [
            'judul' => 'Profil Saya',
            'dosen' => $dosen !== null ? (new Dosen())->detail((int) $dosen['id']) : null,
            'mahasiswa' => $mahasiswa !== null ? (new Mahasiswa())->detail((int) $mahasiswa['id']) : null,
        ]);
    }

    public function update(Request $request): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return $this->redirect('/login');
        }

        // Nama mengikuti master data; di profil hanya email yang dapat diubah.
        $data = $this->validate($request, [
            'email' => 'required|email|max:150',
        ]);

        $userId = (int) $user['id'];
        $email = mb_strtolower((string) $data['email']);
        $existing = (new User())->findBy('email', $email);

        if ($existing !== null && (int) $existing['id'] !== $userId) {
            throw new ValidationException(
                ['email' => 'Email sudah digunakan oleh akun lain.'],
                $request->all()
            );
        }

        (new User())->update($userId, [
            'email' => $email,
        ]);

        (new LogAktivitas())->catat($userId, 'update', 'users', $userId, 'Memperbarui profil akun');
        Session::flash('_success', 'Profil berhasil diperbarui.');

        return $this->redirect('/profil');
    }

    public function updatePassword(Request $request): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return $this->redirect('/login');
        }

        $data = $this->validate($request, [
            'current_password' => 'required|string|max:255',
            'password' => 'required|string|min:8|max:72|confirmed',
        ]);

        $userId = (int) $user['id'];
        $record = (new User())->find($userId);

        if ($record === null || !password_verify((string) $data['current_password'], (string) $record['password'])) {
            throw new ValidationException(
                ['current_password' => 'Kata sandi saat ini tidak cocok.'],
                $request->all()
            );
        }

        (new User())->update($userId, [
            'password' => password_hash((string) $data['password'], Auth::algorithm()),
        ]);

        Session::regenerate();

        (new LogAktivitas())->catat($userId, 'update', 'users', $userId, 'Mengubah kata sandi');
        Session::flash('_success', 'Kata sandi berhasil diperbarui.');

        return $this->redirect('/profil');
    }
}
