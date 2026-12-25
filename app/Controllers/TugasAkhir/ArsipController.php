<?php

declare(strict_types=1);

namespace App\Controllers\TugasAkhir;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\ValidationException;
use App\Models\ArsipTa;
use App\Models\DokumenAkhir;
use App\Models\PengajuanJudul;
use App\Models\Penguji;
use App\Models\Pembimbing;
use App\Models\ProgramStudi;
use App\Models\Sidang;
use App\Models\TahunAkademik;
use App\Services\TugasAkhirService;

/**
 * Pengarsipan digital tugas akhir: metadata, pencarian, filter,
 * dan riwayat pengumpulan dokumen.
 */
final class ArsipController extends Controller
{
    public function index(Request $request): Response
    {
        if (!can('arsip.view')) {
            throw new HttpException(403, 'Anda tidak berwenang mengakses arsip tugas akhir.');
        }

        $scope = $this->scope();
        $q = trim((string) $request->query('q', ''));
        $prodi = (int) $request->query('prodi', 0);
        $fakultas = (int) $request->query('fakultas', 0);
        $tahun = (int) $request->query('tahun', 0);
        $kategori = trim((string) $request->query('kategori', ''));
        $kategoriOptions = TugasAkhirService::kategoriArsipOptions();

        if (!array_key_exists($kategori, $kategoriOptions)) {
            $kategori = '';
        }

        if ($scope['prodi_id'] > 0) {
            $prodi = $scope['prodi_id'];
        }

        if ($scope['fakultas_id'] > 0) {
            $fakultas = $scope['fakultas_id'];
        }

        $rows = (new ArsipTa())->search($q, $prodi, $fakultas, $tahun, $kategori);

        if ($scope['mode'] === 'dosen') {
            $rows = array_values(array_filter(
                $rows,
                static fn (array $row): bool => TugasAkhirService::canAccessPengajuan((int) $row['pengajuan_judul_id'])
            ));
        }

        $programStudi = (new ProgramStudi())->withFakultas();

        if ($scope['fakultas_id'] > 0) {
            $programStudi = array_values(array_filter(
                $programStudi,
                static fn (array $row): bool => (int) $row['fakultas_id'] === $scope['fakultas_id']
            ));
        }

        return $this->view('tugas-akhir/arsip/index', [
            'judul' => 'Arsip Tugas Akhir',
            'rows' => $rows,
            'q' => $q,
            'prodi' => $prodi,
            'fakultas' => $fakultas,
            'tahun' => $tahun,
            'kategori' => $kategori,
            'kategoriOptions' => $kategoriOptions,
            'programStudi' => $programStudi,
            'tahunAkademik' => (new TahunAkademik())->allOrdered(),
            'scope' => $scope,
            'canManage' => can('arsip.manage'),
        ]);
    }

    public function create(Request $request, string $pengajuanId): Response
    {
        if (!can('arsip.manage')) {
            throw new HttpException(403, 'Anda tidak berwenang mengarsipkan tugas akhir.');
        }

        $pengajuan = $this->findPengajuan($pengajuanId);
        $this->authorizeScope($pengajuan);
        $pengajuanIdInt = (int) $pengajuan['id'];
        $existing = (new ArsipTa())->detailByPengajuan($pengajuanIdInt);

        if ($existing !== null) {
            Session::flash('_warning', 'Tugas akhir ini sudah memiliki arsip.');

            return $this->redirect('/tugas-akhir/arsip/' . $existing['id']);
        }

        $checklist = TugasAkhirService::dokumenAkhirChecklist($pengajuanIdInt);
        $siap = $this->siapDiarsipkan($pengajuanIdInt, $checklist);
        $defaultKategori = match ((string) ($pengajuan['jenjang'] ?? '')) {
            'S2' => 'tesis',
            'S3' => 'disertasi',
            default => 'skripsi',
        };

        return $this->view('tugas-akhir/arsip/form', [
            'judul' => 'Buat Arsip Tugas Akhir',
            'pengajuan' => $pengajuan,
            'checklist' => $checklist,
            'siap' => $siap,
            'revisiSummary' => TugasAkhirService::revisiSummary($pengajuanIdInt),
            'dokumen' => (new DokumenAkhir())->latestForPengajuan($pengajuanIdInt),
            'nomorArsip' => (new ArsipTa())->nextNomor(),
            'kategoriOptions' => TugasAkhirService::kategoriArsipOptions(),
            'defaultKategori' => $defaultKategori,
        ]);
    }

    public function store(Request $request): Response
    {
        if (!can('arsip.manage')) {
            throw new HttpException(403, 'Anda tidak berwenang mengarsipkan tugas akhir.');
        }

        $data = $this->validate($request, [
            'pengajuan_judul_id' => 'required|integer|exists:pengajuan_judul,id',
            'nomor_arsip' => 'nullable|string|max:50',
            'kategori' => 'required|string|max:50',
            'tanggal_arsip' => 'required|date',
            'lokasi_penyimpanan' => 'nullable|string|max:150',
            'keterangan' => 'nullable|string|max:2000',
            'dokumen_akhir_id' => 'nullable|integer|exists:dokumen_akhir,id',
        ]);

        $pengajuan = $this->findPengajuan((string) $data['pengajuan_judul_id']);
        $this->authorizeScope($pengajuan);
        $pengajuanId = (int) $pengajuan['id'];
        $arsipModel = new ArsipTa();

        if ($arsipModel->detailByPengajuan($pengajuanId) !== null) {
            throw new ValidationException(['pengajuan_judul_id' => 'Tugas akhir ini sudah diarsipkan.'], $request->all());
        }

        $checklist = TugasAkhirService::dokumenAkhirChecklist($pengajuanId);
        $siap = $this->siapDiarsipkan($pengajuanId, $checklist);

        if (!$siap['lengkap']) {
            throw new ValidationException(['pengajuan_judul_id' => $siap['alasan']], $request->all());
        }

        $kategori = (string) $data['kategori'];

        if (!array_key_exists($kategori, TugasAkhirService::kategoriArsipOptions())) {
            throw new ValidationException(['kategori' => 'Kategori arsip tidak valid.'], $request->all());
        }

        $nomor = trim((string) ($data['nomor_arsip'] ?? ''));
        $nomor = $nomor !== '' ? $nomor : $arsipModel->nextNomor();

        if ($arsipModel->nomorExists($nomor)) {
            throw new ValidationException(['nomor_arsip' => 'Nomor arsip sudah digunakan.'], $request->all());
        }

        $dokumenId = isset($data['dokumen_akhir_id']) && (string) $data['dokumen_akhir_id'] !== ''
            ? (int) $data['dokumen_akhir_id']
            : null;

        if ($dokumenId !== null) {
            $dokumen = (new DokumenAkhir())->find($dokumenId);

            if ($dokumen === null || (int) $dokumen['pengajuan_judul_id'] !== $pengajuanId) {
                throw new ValidationException(['dokumen_akhir_id' => 'Dokumen tidak sesuai dengan pengajuan.'], $request->all());
            }

            if ((string) $dokumen['status'] !== 'disetujui') {
                throw new ValidationException(['dokumen_akhir_id' => 'Dokumen utama arsip harus sudah disetujui.'], $request->all());
            }
        }

        $arsipId = db()->transaction(function () use ($data, $pengajuanId, $nomor, $kategori, $dokumenId, $arsipModel): int {
            $id = $arsipModel->create([
                'pengajuan_judul_id' => $pengajuanId,
                'dokumen_akhir_id' => $dokumenId,
                'nomor_arsip' => $nomor,
                'kategori' => $kategori,
                'tanggal_arsip' => (string) $data['tanggal_arsip'],
                'lokasi_penyimpanan' => trim((string) ($data['lokasi_penyimpanan'] ?? '')) ?: null,
                'keterangan' => trim((string) ($data['keterangan'] ?? '')) ?: null,
                'diarsipkan_oleh' => (int) Auth::id(),
            ]);

            (new PengajuanJudul())->update($pengajuanId, [
                'status_penyelesaian' => 'selesai',
                'selesai_at' => date('Y-m-d H:i:s'),
            ]);

            return $id;
        });

        TugasAkhirService::log(
            (int) Auth::id(),
            'arsip_ta',
            'arsip_ta',
            $arsipId,
            'Mengarsipkan tugas akhir dengan nomor ' . $nomor . '.'
        );

        TugasAkhirService::notify(
            (int) $pengajuan['mahasiswa_user_id'],
            'Tugas akhir telah diarsipkan',
            'Tugas akhir Anda telah selesai diarsipkan dengan nomor ' . $nomor . '.',
            'success',
            '/tugas-akhir/arsip/' . $arsipId
        );

        Session::flash('_success', 'Arsip tugas akhir berhasil dibuat dan status penyelesaian diperbarui.');

        return $this->redirect('/tugas-akhir/arsip/' . $arsipId);
    }

    public function show(Request $request, string $id): Response
    {
        if (!can('arsip.view')) {
            throw new HttpException(403, 'Anda tidak berwenang mengakses arsip tugas akhir.');
        }

        if (!ctype_digit($id)) {
            throw new HttpException(404, 'Arsip tidak ditemukan.');
        }

        $arsip = (new ArsipTa())->detail((int) $id);

        if ($arsip === null) {
            throw new HttpException(404, 'Arsip tidak ditemukan.');
        }

        $this->authorizeScope($arsip);

        $scope = $this->scope();

        if ($scope['mode'] === 'dosen' && !TugasAkhirService::canAccessPengajuan((int) $arsip['pengajuan_id'])) {
            throw new HttpException(403, 'Arsip ini berada di luar cakupan pembimbingan/pengujian Anda.');
        }

        $pengajuanId = (int) $arsip['pengajuan_id'];
        $sidangRows = (new Sidang())->forPengajuan($pengajuanId);
        $penguji = [];

        foreach ($sidangRows as $sidang) {
            foreach ((new Penguji())->forSidang((int) $sidang['id']) as $row) {
                $penguji[] = $row + ['sidang_jenis' => $sidang['jenis'], 'sidang_tanggal' => $sidang['tanggal']];
            }
        }

        return $this->view('tugas-akhir/arsip/show', [
            'judul' => 'Detail Arsip Tugas Akhir',
            'arsip' => $arsip,
            'pembimbing' => (new Pembimbing())->activeForPengajuan($pengajuanId),
            'riwayatPembimbing' => (new Pembimbing())->historyForPengajuan($pengajuanId),
            'penguji' => $penguji,
            'dokumen' => (new DokumenAkhir())->forPengajuan($pengajuanId),
            'revisiSummary' => TugasAkhirService::revisiSummary($pengajuanId),
            'canManage' => can('arsip.manage'),
        ]);
    }

    /**
     * @param array<int, array{jenis:string, label:string, status:string, dokumen_id:int|null, versi:int|null}> $checklist
     * @return array{lengkap:bool, alasan:string}
     */
    private function siapDiarsipkan(int $pengajuanId, array $checklist): array
    {
        $sidang = db()->selectOne(
            'SELECT COUNT(*) AS total FROM sidang WHERE pengajuan_judul_id = ?',
            [$pengajuanId]
        );

        if ((int) ($sidang['total'] ?? 0) === 0) {
            return ['lengkap' => false, 'alasan' => 'Tugas akhir belum memiliki riwayat sidang.'];
        }

        $summary = TugasAkhirService::revisiSummary($pengajuanId);

        if ((int) $summary['terbuka'] + (int) $summary['diajukan'] > 0) {
            return ['lengkap' => false, 'alasan' => 'Masih ada revisi yang belum disetujui seluruh pembimbing dan penguji.'];
        }

        foreach ($checklist as $item) {
            if ($item['status'] !== 'disetujui') {
                return ['lengkap' => false, 'alasan' => 'Dokumen wajib "' . $item['label'] . '" belum disetujui.'];
            }
        }

        return ['lengkap' => true, 'alasan' => ''];
    }

    /** @return array<string, mixed> */
    private function findPengajuan(string $id): array
    {
        if (!ctype_digit($id)) {
            throw new HttpException(404, 'Pengajuan tidak ditemukan.');
        }

        $pengajuan = (new PengajuanJudul())->detail((int) $id);

        if ($pengajuan === null) {
            throw new HttpException(404, 'Pengajuan tidak ditemukan.');
        }

        return $pengajuan;
    }

    /** @param array<string, mixed> $pengajuan */
    private function authorizeScope(array $pengajuan): void
    {
        $scope = $this->scope();

        if ($scope['prodi_id'] > 0 && (int) $pengajuan['prodi_id'] !== $scope['prodi_id']) {
            throw new HttpException(403, 'Tugas akhir ini berada di luar program studi Anda.');
        }

        if ($scope['fakultas_id'] > 0 && (int) $pengajuan['fakultas_id'] !== $scope['fakultas_id']) {
            throw new HttpException(403, 'Tugas akhir ini berada di luar fakultas Anda.');
        }
    }

    /** @return array{mode:string, prodi_id:int, fakultas_id:int, label:string} */
    private function scope(): array
    {

        $dosen = TugasAkhirService::dosenProfile((int) Auth::id());

        if ($dosen === null) {
            throw new HttpException(403, 'Profil dosen tidak tersedia untuk akun ini.');
        }

        if (Auth::hasRole('dekan')) {
            return [
                'mode' => 'dekan',
                'prodi_id' => 0,
                'fakultas_id' => (int) ($dosen['fakultas_id'] ?? 0),
                'label' => (string) ($dosen['fakultas_nama'] ?? 'Fakultas'),
            ];
        }

        if (Auth::hasRole('kaprodi')) {
            return [
                'mode' => 'kaprodi',
                'prodi_id' => (int) ($dosen['prodi_id'] ?? 0),
                'fakultas_id' => 0,
                'label' => (string) ($dosen['prodi_nama'] ?? 'Program studi'),
            ];
        }

        return ['mode' => 'dosen', 'prodi_id' => 0, 'fakultas_id' => 0, 'label' => 'Arsip pembimbingan dan pengujian saya'];
    }
}
