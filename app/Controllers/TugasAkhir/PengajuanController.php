<?php

declare(strict_types=1);

namespace App\Controllers\TugasAkhir;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Upload;
use App\Models\Bimbingan;
use App\Models\DokumenPengajuan;
use App\Models\Pembimbing;
use App\Models\PengajuanJudul;
use App\Models\PeriodeAkademik;
use App\Services\TugasAkhirService;
use RuntimeException;

/**
 * Pengajuan judul tugas akhir oleh mahasiswa.
 */
final class PengajuanController extends Controller
{
    public function index(Request $request): Response
    {
        $mahasiswa = $this->mahasiswa();
        $rows = (new PengajuanJudul())->forMahasiswa((int) $mahasiswa['id']);
        $latest = (new PengajuanJudul())->latestForMahasiswa((int) $mahasiswa['id']);
        $pembimbing = $latest !== null
            ? (new Pembimbing())->activeForPengajuan((int) $latest['id'])
            : [];
        $approved = $latest !== null ? (new Bimbingan())->approvedCount((int) $latest['id']) : 0;
        $min = TugasAkhirService::minBimbingan();

        return $this->view('tugas-akhir/pengajuan/index', [
            'judul' => 'Pengajuan Judul',
            'mahasiswa' => $mahasiswa,
            'rows' => $rows,
            'latest' => $latest,
            'pembimbing' => $pembimbing,
            'approved' => $approved,
            'minBimbingan' => $min,
            'bisaAjukan' => $this->bisaMengajukan($latest),
        ]);
    }

    public function create(Request $request): Response
    {
        $mahasiswa = $this->mahasiswa();
        $latest = (new PengajuanJudul())->latestForMahasiswa((int) $mahasiswa['id']);

        if ($latest !== null && $latest['status'] === 'revisi') {
            Session::flash('_info', 'Pengajuan sebelumnya memerlukan revisi. Perbarui pengajuan tersebut.');

            return $this->redirect('/tugas-akhir/pengajuan/' . $latest['id'] . '/edit');
        }

        if (!$this->bisaMengajukan($latest)) {
            Session::flash('_warning', 'Masih ada pengajuan yang sedang diproses atau sudah diterima.');

            return $this->redirect('/tugas-akhir/pengajuan');
        }

        $periode = (new PeriodeAkademik())->active();

        return $this->view('tugas-akhir/pengajuan/form', [
            'judul' => 'Ajukan Judul Tugas Akhir',
            'mahasiswa' => $mahasiswa,
            'pengajuan' => null,
            'periode' => $periode,
        ]);
    }

    public function store(Request $request): Response
    {
        $mahasiswa = $this->mahasiswa();
        $latest = (new PengajuanJudul())->latestForMahasiswa((int) $mahasiswa['id']);

        if (!$this->bisaMengajukan($latest)) {
            Session::flash('_warning', 'Pengajuan tidak dapat dibuat karena masih ada proses berjalan.');

            return $this->redirect('/tugas-akhir/pengajuan');
        }

        $periode = (new PeriodeAkademik())->active();

        if ($periode === null) {
            throw new \App\Core\ValidationException(
                ['periode' => 'Belum ada periode akademik aktif. Hubungi administrator.'],
                $request->all()
            );
        }

        $data = $this->validate($request, [
            'judul' => 'required|string|max:255',
            'judul_en' => 'required|string|max:255',
            'abstrak' => 'required|string|max:5000',
            'topik' => 'required|string|max:100',
            'topik_en' => 'required|string|max:100',
            'aksi' => 'nullable|in:draft,submit',
        ]);

        $this->assertAbstrakWordCount((string) $data['abstrak'], $request);

        $file = $this->storeDokumen($request, 'ta/pengajuan');
        $submit = (string) ($data['aksi'] ?? 'submit') === 'submit';
        $model = new PengajuanJudul();

        try {
            $id = db()->transaction(function () use ($data, $mahasiswa, $periode, $submit, $file, $model): int {
                $id = $model->create([
                    'mahasiswa_id' => (int) $mahasiswa['id'],
                    'periode_akademik_id' => (int) $periode['id'],
                    'judul' => trim((string) $data['judul']),
                    'judul_en' => $this->cleanText($data['judul_en'] ?? null),
                    'abstrak' => $this->cleanText($data['abstrak'] ?? null),
                    'topik' => $this->cleanText($data['topik'] ?? null),
                    'topik_en' => $this->cleanText($data['topik_en'] ?? null),
                    'status' => $submit ? 'diajukan' : 'draft',
                    'diajukan_at' => $submit ? date('Y-m-d H:i:s') : null,
                ]);

                if ($file !== null) {
                    (new DokumenPengajuan())->create([
                        'pengajuan_judul_id' => $id,
                        'diunggah_oleh' => (int) Auth::id(),
                    ] + $file);
                }

                return $id;
            });
        } catch (\Throwable $exception) {
            Upload::delete($file['path'] ?? null);
            throw $exception;
        }

        TugasAkhirService::log(
            (int) Auth::id(),
            $submit ? 'ajukan_judul' : 'simpan_draft_judul',
            'pengajuan_judul',
            $id,
            ($submit ? 'Mengajukan' : 'Menyimpan draft') . ' judul tugas akhir: ' . trim((string) $data['judul'])
        );

        if ($submit) {
            TugasAkhirService::notifyKaprodiProdi(
                (int) $mahasiswa['program_studi_id'],
                'Pengajuan judul baru',
                (string) $mahasiswa['nama'] . ' (' . $mahasiswa['nim'] . ') mengajukan judul tugas akhir.',
                'info',
                '/tugas-akhir/verifikasi/' . $id
            );
        }

        Session::flash('_success', $submit ? 'Judul tugas akhir berhasil diajukan.' : 'Draft pengajuan berhasil disimpan.');

        return $this->redirect('/tugas-akhir/pengajuan/' . $id);
    }

    public function show(Request $request, string $id): Response
    {
        $pengajuan = $this->owned($id);
        $pengajuanId = (int) $pengajuan['id'];

        return $this->view('tugas-akhir/pengajuan/show', [
            'judul' => 'Detail Pengajuan',
            'pengajuan' => $pengajuan,
            'dokumen' => (new DokumenPengajuan())->forPengajuan($pengajuanId),
            'pembimbing' => (new Pembimbing())->activeForPengajuan($pengajuanId),
            'riwayatPembimbing' => (new Pembimbing())->historyForPengajuan($pengajuanId),
            'bimbingan' => (new Bimbingan())->forMahasiswa((int) $pengajuan['mahasiswa_id']),
            'tanggapan' => (new \App\Models\TanggapanPengajuan())->forPengajuan($pengajuanId),
            'minBimbingan' => TugasAkhirService::minBimbingan(),
            'approved' => (new Bimbingan())->approvedCount($pengajuanId),
            'bisaEdit' => in_array((string) $pengajuan['status'], ['draft', 'revisi', 'ditolak'], true),
        ]);
    }

    public function edit(Request $request, string $id): Response
    {
        $pengajuan = $this->owned($id);

        if (!in_array((string) $pengajuan['status'], ['draft', 'revisi', 'ditolak'], true)) {
            Session::flash('_warning', 'Pengajuan pada status ini tidak dapat diubah.');

            return $this->redirect('/tugas-akhir/pengajuan/' . $pengajuan['id']);
        }

        return $this->view('tugas-akhir/pengajuan/form', [
            'judul' => 'Perbarui Pengajuan Judul',
            'mahasiswa' => $this->mahasiswa(),
            'pengajuan' => $pengajuan,
            'periode' => (new PeriodeAkademik())->find((int) $pengajuan['periode_akademik_id']),
        ]);
    }

    public function update(Request $request, string $id): Response
    {
        $pengajuan = $this->owned($id);

        if (!in_array((string) $pengajuan['status'], ['draft', 'revisi', 'ditolak'], true)) {
            throw new HttpException(403, 'Pengajuan pada status ini tidak dapat diubah.');
        }

        $data = $this->validate($request, [
            'judul' => 'required|string|max:255',
            'judul_en' => 'required|string|max:255',
            'abstrak' => 'required|string|max:5000',
            'topik' => 'required|string|max:100',
            'topik_en' => 'required|string|max:100',
            'aksi' => 'nullable|in:draft,submit',
        ]);

        $this->assertAbstrakWordCount((string) $data['abstrak'], $request);

        $file = $this->storeDokumen($request, 'ta/pengajuan');
        $submit = (string) ($data['aksi'] ?? 'submit') === 'submit';
        $mahasiswa = $this->mahasiswa();

        try {
            db()->transaction(function () use ($pengajuan, $data, $submit, $file): void {
                (new PengajuanJudul())->update((int) $pengajuan['id'], [
                    'judul' => trim((string) $data['judul']),
                    'judul_en' => $this->cleanText($data['judul_en'] ?? null),
                    'abstrak' => $this->cleanText($data['abstrak'] ?? null),
                    'topik' => $this->cleanText($data['topik'] ?? null),
                    'topik_en' => $this->cleanText($data['topik_en'] ?? null),
                    'status' => $submit ? 'diajukan' : 'draft',
                    'catatan' => $submit ? null : ($pengajuan['catatan'] ?? null),
                    'diajukan_at' => $submit ? date('Y-m-d H:i:s') : ($pengajuan['diajukan_at'] ?? null),
                    'diputuskan_at' => $submit ? null : ($pengajuan['diputuskan_at'] ?? null),
                    'diputuskan_oleh' => $submit ? null : ($pengajuan['diputuskan_oleh'] ?? null),
                ]);

                if ($file !== null) {
                    (new DokumenPengajuan())->create([
                        'pengajuan_judul_id' => (int) $pengajuan['id'],
                        'diunggah_oleh' => (int) Auth::id(),
                    ] + $file);
                }
            });
        } catch (\Throwable $exception) {
            Upload::delete($file['path'] ?? null);
            throw $exception;
        }

        TugasAkhirService::log(
            (int) Auth::id(),
            $submit ? 'ajukan_ulang_judul' : 'perbarui_draft_judul',
            'pengajuan_judul',
            (int) $pengajuan['id'],
            ($submit ? 'Mengajukan ulang' : 'Memperbarui draft') . ' judul: ' . trim((string) $data['judul'])
        );

        if ($submit) {
            TugasAkhirService::notifyKaprodiProdi(
                (int) $mahasiswa['program_studi_id'],
                'Pengajuan judul diperbarui',
                (string) $mahasiswa['nama'] . ' (' . $mahasiswa['nim'] . ') mengirim ulang pengajuan judul.',
                'info',
                '/tugas-akhir/verifikasi/' . $pengajuan['id']
            );
        }

        Session::flash('_success', $submit ? 'Pengajuan judul berhasil dikirim ulang.' : 'Draft berhasil diperbarui.');

        return $this->redirect('/tugas-akhir/pengajuan/' . $pengajuan['id']);
    }

    public function uploadDokumen(Request $request, string $id): Response
    {
        $pengajuan = $this->owned($id);
        $file = $this->storeDokumen($request, 'ta/pengajuan');

        if ($file === null) {
            throw new \App\Core\ValidationException(['dokumen' => 'Pilih dokumen yang akan diunggah.'], $request->all());
        }

        (new DokumenPengajuan())->create([
            'pengajuan_judul_id' => (int) $pengajuan['id'],
            'diunggah_oleh' => (int) Auth::id(),
        ] + $file);

        TugasAkhirService::log(
            (int) Auth::id(),
            'unggah_dokumen_judul',
            'dokumen_pengajuan',
            (int) $pengajuan['id'],
            'Mengunggah dokumen pendukung pengajuan judul.'
        );

        Session::flash('_success', 'Dokumen pendukung berhasil diunggah.');

        return $this->redirect('/tugas-akhir/pengajuan/' . $pengajuan['id']);
    }

    public function deleteDokumen(Request $request, string $id, string $dokumenId): Response
    {
        $pengajuan = $this->owned($id);
        $dokumen = (new DokumenPengajuan())->find((int) $dokumenId);

        if ($dokumen === null || (int) $dokumen['pengajuan_judul_id'] !== (int) $pengajuan['id']) {
            throw new HttpException(404, 'Dokumen tidak ditemukan.');
        }

        if (!in_array((string) $pengajuan['status'], ['draft', 'diajukan', 'revisi', 'ditolak'], true)) {
            throw new HttpException(403, 'Dokumen tidak dapat dihapus pada status ini.');
        }

        (new DokumenPengajuan())->delete((int) $dokumen['id']);
        Upload::delete((string) $dokumen['path']);

        TugasAkhirService::log(
            (int) Auth::id(),
            'hapus_dokumen_judul',
            'dokumen_pengajuan',
            (int) $dokumen['id'],
            'Menghapus dokumen pendukung pengajuan judul.'
        );

        Session::flash('_success', 'Dokumen berhasil dihapus.');

        return $this->redirect('/tugas-akhir/pengajuan/' . $pengajuan['id']);
    }

    /** @return array<string, mixed> */
    private function mahasiswa(): array
    {
        $profile = TugasAkhirService::mahasiswaProfile((int) Auth::id());

        if ($profile === null) {
            throw new HttpException(403, 'Profil mahasiswa tidak tersedia untuk akun ini.');
        }

        return $profile;
    }

    /** @return array<string, mixed> */
    private function owned(string $id): array
    {
        if (!ctype_digit($id)) {
            throw new HttpException(404, 'Pengajuan tidak ditemukan.');
        }

        $pengajuan = (new PengajuanJudul())->detail((int) $id);

        if ($pengajuan === null || (int) $pengajuan['mahasiswa_id'] !== (int) $this->mahasiswa()['id']) {
            throw new HttpException(404, 'Pengajuan tidak ditemukan.');
        }

        return $pengajuan;
    }

    /** @param array<string, mixed>|null $latest */
    private function bisaMengajukan(?array $latest): bool
    {
        return $latest === null || !in_array((string) $latest['status'], ['diajukan', 'diverifikasi', 'diterima'], true);
    }

    private function cleanText(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));

        return $value !== '' ? $value : null;
    }

    private function assertAbstrakWordCount(string $abstrak, Request $request): void
    {
        $count = preg_match_all('/\S+/u', trim($abstrak));
        $count = $count === false ? 0 : $count;

        if ($count < 250 || $count > 300) {
            throw new \App\Core\ValidationException(
                ['abstrak' => 'Abstrak minimal 250 kata dan maksimal 300 kata (saat ini ' . $count . ' kata).'],
                $request->all()
            );
        }
    }

    /**
     * @return array{nama_asli:string, path:string, mime_type:string|null, ukuran:int}|null
     */
    private function storeDokumen(Request $request, string $folder): ?array
    {
        $file = $request->file('dokumen');

        if ($file === null || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        $error = Upload::error($file);

        if ($error !== null) {
            throw new \App\Core\ValidationException(['dokumen' => $error], $request->all());
        }

        try {
            return Upload::store($file, $folder);
        } catch (RuntimeException $exception) {
            throw new \App\Core\ValidationException(['dokumen' => $exception->getMessage()], $request->all());
        }
    }
}
