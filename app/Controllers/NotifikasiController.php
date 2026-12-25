<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\Notifikasi;

/**
 * Lonceng notifikasi (Fetch API) dan pusat notifikasi pengguna.
 */
final class NotifikasiController extends Controller
{
    public function page(Request $request): Response
    {
        $userId = (int) Auth::id();
        $model = new Notifikasi();
        $hanyaBelum = (string) $request->query('status', '') === 'belum';
        $items = $model->semuaUntukUser($userId, $hanyaBelum, 200);

        return $this->view('notifikasi/index', [
            'judul' => 'Notifikasi',
            'items' => $items,
            'hanyaBelum' => $hanyaBelum,
            'unread' => $model->jumlahBelumDibaca($userId),
        ]);
    }

    public function open(Request $request, string $id): Response
    {
        if (!ctype_digit($id)) {
            throw new HttpException(404, 'Notifikasi tidak ditemukan.');
        }

        $userId = (int) Auth::id();
        $model = new Notifikasi();
        $notifikasi = $model->find((int) $id);

        if ($notifikasi === null || (int) $notifikasi['user_id'] !== $userId) {
            throw new HttpException(404, 'Notifikasi tidak ditemukan.');
        }

        $model->tandaiDibaca((int) $id, $userId);
        $target = trim((string) ($notifikasi['tautan'] ?? ''));

        if ($target === '') {
            return $this->redirect('/notifikasi');
        }

        $targetHost = parse_url($target, PHP_URL_HOST);
        $appHost = parse_url(url(''), PHP_URL_HOST);

        if (str_starts_with($target, '//') || ($targetHost !== null && $targetHost !== '' && $targetHost !== $appHost)) {
            return $this->redirect('/notifikasi');
        }

        $path = parse_url($target, PHP_URL_PATH);
        $query = parse_url($target, PHP_URL_QUERY);
        $fragment = parse_url($target, PHP_URL_FRAGMENT);
        $redirect = is_string($path) && $path !== '' ? $path : '/notifikasi';

        if (is_string($query) && $query !== '') {
            $redirect .= '?' . $query;
        }

        if (is_string($fragment) && $fragment !== '') {
            $redirect .= '#' . $fragment;
        }

        return Response::redirect($redirect);
    }

    public function markAllPage(Request $request): Response
    {
        (new Notifikasi())->tandaiSemuaDibaca((int) Auth::id());
        Session::flash('_success', 'Semua notifikasi ditandai sudah dibaca.');

        return $this->redirect('/notifikasi');
    }

    public function index(Request $request): Response
    {
        $userId = (int) Auth::id();
        $model = new Notifikasi();

        $items = array_map(
            static function (array $row): array {
                return [
                    'id' => (int) $row['id'],
                    'judul' => (string) $row['judul'],
                    'pesan' => (string) $row['pesan'],
                    'tipe' => (string) $row['tipe'],
                    'tautan' => $row['tautan'],
                    'dibaca' => $row['dibaca_at'] !== null,
                    'waktu' => tanggal_indo((string) $row['created_at'], true),
                ];
            },
            $model->untukUser($userId, 10)
        );

        return $this->json([
            'success' => true,
            'unread' => $model->jumlahBelumDibaca($userId),
            'data' => $items,
        ]);
    }

    public function markRead(Request $request, string $id): Response
    {
        if (!ctype_digit($id)) {
            throw new HttpException(404, 'Notifikasi tidak ditemukan.');
        }

        $userId = (int) Auth::id();
        $model = new Notifikasi();
        $notifikasi = $model->find((int) $id);

        if ($notifikasi === null || (int) $notifikasi['user_id'] !== $userId) {
            throw new HttpException(404, 'Notifikasi tidak ditemukan.');
        }

        $model->tandaiDibaca((int) $id, $userId);

        return $this->json([
            'success' => true,
            'unread' => $model->jumlahBelumDibaca($userId),
        ]);
    }

    public function markAllRead(Request $request): Response
    {
        $userId = (int) Auth::id();
        $model = new Notifikasi();
        $model->tandaiSemuaDibaca($userId);

        return $this->json([
            'success' => true,
            'unread' => 0,
        ]);
    }
}
