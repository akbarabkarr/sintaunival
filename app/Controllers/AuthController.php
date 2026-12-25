<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Throttle;
use App\Models\LogAktivitas;

/**
 * Menangani masuk dan keluar aplikasi.
 */
final class AuthController extends Controller
{
    public function showLogin(Request $request): Response
    {
        return $this->view('auth/login', ['judul' => 'Masuk'], 'layouts/auth');
    }

    public function login(Request $request): Response
    {
        $data = $this->validate($request, [
            'login' => 'required|string|max:150',
            'password' => 'required|string|max:255',
        ]);

        $throttleKey = 'login:' . sha1($request->ip() . '|' . mb_strtolower((string) $data['login']));

        if (Throttle::tooManyAttempts($throttleKey, 5, 15)) {
            $minutes = max(1, (int) ceil(Throttle::availableIn($throttleKey) / 60));
            Session::flash(
                '_error_message',
                'Terlalu banyak percobaan masuk. Silakan coba lagi dalam ' . $minutes . ' menit.'
            );

            return $this->back('/login');
        }

        if (!Auth::attempt((string) $data['login'], (string) $data['password'])) {
            Throttle::hit($throttleKey, 15);
            Session::flash(
                '_error_message',
                'Kombinasi akun dan kata sandi tidak cocok, atau akun Anda sedang tidak aktif.'
            );

            return $this->back('/login');
        }

        Throttle::clear($throttleKey);

        (new LogAktivitas())->catat(
            Auth::id(),
            'login',
            'users',
            Auth::id(),
            'Masuk ke aplikasi'
        );

        $intended = Session::get('_intended_path');
        Session::forget('_intended_path');

        if (
            is_string($intended)
            && str_starts_with($intended, '/')
            && !str_starts_with($intended, '//')
        ) {
            return $this->redirect($intended);
        }

        return $this->redirect('/dashboard');
    }

    public function logout(Request $request): Response
    {
        $userId = Auth::id();

        if ($userId !== null) {
            (new LogAktivitas())->catat($userId, 'logout', 'users', $userId, 'Keluar dari aplikasi');
        }

        Auth::logout();
        Session::flash('_success', 'Anda telah keluar dari sistem.');

        return $this->redirect('/login');
    }
}
