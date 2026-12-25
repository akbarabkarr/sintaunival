<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Models\Bimbingan;
use App\Models\Dosen;
use App\Models\LogAktivitas;
use App\Models\Mahasiswa;
use App\Models\Notifikasi;
use App\Models\Pembimbing;
use App\Models\Pengaturan;

/**
 * Aturan dan notifikasi proses tugas akhir.
 * Nilai kebijakan dibaca dari konfigurasi lalu ditimpa pengaturan database.
 */
final class TugasAkhirService
{
    /** @var array<string, mixed>|null */
    private static ?array $settings = null;

    public static function minBimbingan(): int
    {
        return max(1, self::settingInt('ta.min_bimbingan', (int) config('tugas_akhir.min_bimbingan', 8)));
    }

    public static function maxPembimbing(): int
    {
        return min(2, max(1, self::settingInt('ta.maks_pembimbing', (int) config('tugas_akhir.max_pembimbing', 2))));
    }

    /**
     * Status penyelesaian satu dosen pembimbing berdasarkan jumlah sesi
     * disetujui pada penugasannya dan pernyataan selesai dari dosen.
     */
    public static function statusPenyelesaianLabel(?string $selesaiAt, int $approved, int $min): string
    {
        if ($selesaiAt !== null && $selesaiAt !== '') {
            return 'Selesai';
        }

        return $approved >= $min ? 'Menunggu Penyelesaian' : 'Dalam Proses';
    }

    /**
     * Syarat pendaftaran sidang: Dospem 1 dan 2 masing-masing minimal
     * sesi disetujui sesuai ketentuan dan telah menyatakan selesai.
     *
     * @return array{layak:bool, min:int, dospem1:array<string, mixed>, dospem2:array<string, mixed>, belum:array<int, string>}
     */
    public static function syaratSidang(int $pengajuanId): array
    {
        $min = self::minBimbingan();
        $active = (new Pembimbing())->activeForPengajuan($pengajuanId);
        $byUrutan = [];

        foreach ($active as $row) {
            $byUrutan[(int) $row['urutan']] = $row;
        }

        $dospem = [];
        $belum = [];

        foreach ([1, 2] as $urutan) {
            $row = $byUrutan[$urutan] ?? null;
            $approved = $row !== null ? (new Bimbingan())->approvedCountForPembimbing((int) $row['id']) : 0;
            $selesaiAt = $row !== null ? ($row['selesai_at'] ?? null) : null;
            $selesai = $selesaiAt !== null && $selesaiAt !== '';

            $dospem[$urutan] = [
                'urutan' => $urutan,
                'nama' => $row['dosen_nama'] ?? null,
                'approved' => $approved,
                'min' => $min,
                'selesai' => $selesai,
                'status' => self::statusPenyelesaianLabel(is_string($selesaiAt) ? $selesaiAt : null, $approved, $min),
            ];

            if ($row === null) {
                $belum[] = 'Dosen Pembimbing ' . $urutan . ' belum ditetapkan.';
            } else {
                if ($approved < $min) {
                    $belum[] = 'Bimbingan Dospem ' . $urutan . ' baru ' . $approved . '/' . $min . ' sesi disetujui.';
                }

                if (!$selesai) {
                    $belum[] = 'Dospem ' . $urutan . ' belum menyatakan bimbingan selesai.';
                }
            }
        }

        return [
            'layak' => $belum === [],
            'min' => $min,
            'dospem1' => $dospem[1],
            'dospem2' => $dospem[2],
            'belum' => $belum,
        ];
    }

    public static function statusBimbinganLabel(string $status): string
    {
        $labels = config('tugas_akhir.status_bimbingan', []);

        if (is_array($labels) && isset($labels[$status])) {
            return (string) $labels[$status];
        }

        return status_label($status);
    }

    public static function statusLabel(string $status): string
    {
        $labels = config('tugas_akhir.status_pengajuan', []);
        $bimbingan = config('tugas_akhir.status_bimbingan', []);
        $sidang = config('tugas_akhir.status_sidang', []);

        if (is_array($labels) && isset($labels[$status])) {
            return (string) $labels[$status];
        }

        if (is_array($bimbingan) && isset($bimbingan[$status])) {
            return (string) $bimbingan[$status];
        }

        if (is_array($sidang) && isset($sidang[$status])) {
            return (string) $sidang[$status];
        }

        return status_label($status);
    }

    /**
     * @return array<int, string>
     */
    public static function decisionsFor(string $status): array
    {
        $user = Auth::user();

        if ($user === null) {
            return [];
        }

        $map = config('tugas_akhir.keputusan', []);

        if (!is_array($map)) {
            return [];
        }

        if (Auth::hasRole('dekan') && $status === 'diverifikasi') {
            $allowed = $map['dekan'][$status] ?? [];
        } elseif (Auth::hasRole('kaprodi')) {
            $allowed = $map['kaprodi'][$status] ?? [];
        } else {
            $allowed = [];
        }

        return is_array($allowed) ? array_values(array_map('strval', $allowed)) : [];
    }

    public static function canAccessPengajuanForDosen(int $dosenId, int $pengajuanId): bool
    {
        $row = db()->selectOne(
            'SELECT COUNT(*) AS total FROM pembimbing WHERE pengajuan_judul_id = ? AND dosen_id = ? AND status = \'aktif\'',
            [$pengajuanId, $dosenId]
        );

        return (int) ($row['total'] ?? 0) > 0;
    }

    public static function log(?int $userId, string $action, string $entity, ?int $entityId, string $description): void
    {
        try {
            (new LogAktivitas())->catat($userId, $action, $entity, $entityId, $description);
        } catch (\Throwable) {
            // Jejak audit tidak boleh menggagalkan proses utama.
        }
    }

    public static function notify(int $userId, string $title, string $message, string $type = 'info', ?string $link = null): void
    {
        if ($userId <= 0) {
            return;
        }

        try {
            (new Notifikasi())->kirim($userId, $title, $message, $type, $link !== null ? url($link) : null);
        } catch (\Throwable) {
            // Notifikasi bersifat pendukung.
        }
    }

    public static function mahasiswaUserIdForPengajuan(int $pengajuanId): int
    {
        $row = db()->selectOne(
            'SELECT u.id FROM pengajuan_judul p
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN users u ON u.id = m.user_id
             WHERE p.id = ? LIMIT 1',
            [$pengajuanId]
        );

        return (int) ($row['id'] ?? 0);
    }

    /** @return array<int, int> */
    public static function pembimbingUserIds(int $pengajuanId): array
    {
        $rows = db()->select(
            "SELECT DISTINCT d.user_id FROM pembimbing pb
             INNER JOIN dosen d ON d.id = pb.dosen_id
             WHERE pb.pengajuan_judul_id = ? AND pb.status = 'aktif'",
            [$pengajuanId]
        );

        return array_values(array_map(static fn (array $row): int => (int) $row['user_id'], $rows));
    }

    /** @return array<int, int> */
    public static function pengujiUserIds(int $sidangId): array
    {
        $rows = db()->select(
            "SELECT DISTINCT d.user_id FROM penguji pg
             INNER JOIN dosen d ON d.id = pg.dosen_id
             WHERE pg.sidang_id = ? AND pg.status = 'aktif'",
            [$sidangId]
        );

        return array_values(array_map(static fn (array $row): int => (int) $row['user_id'], $rows));
    }

    /**
     * Kirim notifikasi ke pihak-pihak yang berkepentingan pada sebuah TA.
     */
    public static function notifyPengajuanParties(
        int $pengajuanId,
        ?int $sidangId,
        string $title,
        string $message,
        string $type = 'info',
        ?string $link = null,
        bool $includeMahasiswa = true,
        bool $includePembimbing = true,
        bool $includePenguji = false
    ): void {
        $recipients = [];

        if ($includeMahasiswa) {
            $recipients[] = self::mahasiswaUserIdForPengajuan($pengajuanId);
        }

        if ($includePembimbing) {
            $recipients = array_merge($recipients, self::pembimbingUserIds($pengajuanId));
        }

        if ($includePenguji && $sidangId !== null) {
            $recipients = array_merge($recipients, self::pengujiUserIds($sidangId));
        }

        foreach (array_unique(array_filter($recipients)) as $recipientId) {
            self::notify($recipientId, $title, $message, $type, $link);
        }
    }

    public static function notifyPembimbingPengajuan(
        int $pengajuanId,
        string $title,
        string $message,
        string $type = 'info',
        ?string $link = null
    ): void {
        foreach (self::pembimbingUserIds($pengajuanId) as $userId) {
            self::notify($userId, $title, $message, $type, $link);
        }
    }

    public static function notifyPengujiSidang(
        int $sidangId,
        string $title,
        string $message,
        string $type = 'info',
        ?string $link = null
    ): void {
        foreach (self::pengujiUserIds($sidangId) as $userId) {
            self::notify($userId, $title, $message, $type, $link);
        }
    }

    public static function notifyKaprodiProdi(int $programStudiId, string $title, string $message, string $type = 'info', ?string $link = null): void
    {
        if ($programStudiId <= 0) {
            return;
        }

        $rows = db()->select(
            "SELECT DISTINCT u.id
             FROM users u
             INNER JOIN user_roles ur ON ur.user_id = u.id
             INNER JOIN roles r ON r.id = ur.role_id
             INNER JOIN dosen d ON d.user_id = u.id
             WHERE r.slug = 'kaprodi' AND d.program_studi_id = ? AND u.is_active = 1",
            [$programStudiId]
        );

        foreach ($rows as $row) {
            self::notify((int) $row['id'], $title, $message, $type, $link);
        }
    }

    public static function notifyDekanFakultas(int $fakultasId, string $title, string $message, string $type = 'info', ?string $link = null): void
    {
        if ($fakultasId <= 0) {
            return;
        }

        $rows = db()->select(
            "SELECT DISTINCT u.id
             FROM users u
             INNER JOIN user_roles ur ON ur.user_id = u.id
             INNER JOIN roles r ON r.id = ur.role_id
             INNER JOIN dosen d ON d.user_id = u.id
             INNER JOIN program_studi ps ON ps.id = d.program_studi_id
             WHERE r.slug = 'dekan' AND ps.fakultas_id = ? AND u.is_active = 1",
            [$fakultasId]
        );

        foreach ($rows as $row) {
            self::notify((int) $row['id'], $title, $message, $type, $link);
        }
    }

    /** @return array<string, mixed>|null */
    public static function dosenProfile(int $userId): ?array
    {
        $dosen = (new Dosen())->findByUserId($userId);

        if ($dosen === null) {
            return null;
        }

        return (new Dosen())->detail((int) $dosen['id']) ?? $dosen;
    }

    /** @return array<string, mixed>|null */
    public static function mahasiswaProfile(int $userId): ?array
    {
        $mahasiswa = (new Mahasiswa())->findByUserId($userId);

        if ($mahasiswa === null) {
            return null;
        }

        return (new Mahasiswa())->detail((int) $mahasiswa['id']) ?? $mahasiswa;
    }

    public static function revisiStatusLabel(string $status): string
    {
        $map = config('tugas_akhir.status_revisi', []);

        if (is_array($map) && isset($map[$status])) {
            return (string) $map[$status];
        }

        return status_label($status);
    }

    public static function verifikasiRevisiLabel(string $status): string
    {
        $map = config('tugas_akhir.status_verifikasi_revisi', []);

        if (is_array($map) && isset($map[$status])) {
            return (string) $map[$status];
        }

        return status_label($status);
    }

    public static function jenisDokumenAkhirLabel(string $jenis): string
    {
        $map = config('tugas_akhir.jenis_dokumen_akhir', []);

        if (is_array($map) && isset($map[$jenis])) {
            return (string) $map[$jenis];
        }

        return status_label($jenis);
    }

    /** @return array<string, string> */
    public static function jenisDokumenAkhirOptions(): array
    {
        $map = config('tugas_akhir.jenis_dokumen_akhir', []);

        return is_array($map) ? $map : [];
    }

    /** @return array<int, string> */
    public static function dokumenAkhirWajib(): array
    {
        $map = config('tugas_akhir.dokumen_akhir_wajib', []);

        return is_array($map) ? array_values(array_map('strval', $map)) : [];
    }

    public static function statusDokumenAkhirLabel(string $status): string
    {
        $map = config('tugas_akhir.status_dokumen_akhir', []);

        if (is_array($map) && isset($map[$status])) {
            return (string) $map[$status];
        }

        return status_label($status);
    }

    public static function kategoriArsipLabel(?string $kategori): string
    {
        if ($kategori === null || $kategori === '') {
            return '-';
        }

        $map = config('tugas_akhir.kategori_arsip', []);

        if (is_array($map) && isset($map[$kategori])) {
            return (string) $map[$kategori];
        }

        return status_label($kategori);
    }

    /** @return array<string, string> */
    public static function kategoriArsipOptions(): array
    {
        $map = config('tugas_akhir.kategori_arsip', []);

        return is_array($map) ? $map : [];
    }

    /**
     * Apakah pengguna saat ini berhak melihat data TA tersebut.
     */
    public static function canAccessPengajuan(int $pengajuanId): bool
    {
        $user = Auth::user();

        if ($user === null) {
            return false;
        }

        $row = db()->selectOne(
            'SELECT p.id, m.user_id AS mahasiswa_user_id, m.program_studi_id AS prodi_id,
                    ps.fakultas_id
             FROM pengajuan_judul p
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN program_studi ps ON ps.id = m.program_studi_id
             WHERE p.id = ? LIMIT 1',
            [$pengajuanId]
        );

        if ($row === null) {
            return false;
        }

        if ((int) $row['mahasiswa_user_id'] === (int) $user['id']) {
            return true;
        }

        $dosen = self::dosenProfile((int) $user['id']);

        if ($dosen === null) {
            return false;
        }

        if (Auth::hasRole('dekan') && (int) $dosen['fakultas_id'] === (int) $row['fakultas_id']) {
            return true;
        }

        if (Auth::hasRole('kaprodi') && (int) $dosen['prodi_id'] === (int) $row['prodi_id']) {
            return true;
        }

        return self::canAccessPengajuanForDosen((int) $dosen['id'], $pengajuanId)
            || self::isPengujiPengajuan((int) $dosen['id'], $pengajuanId);
    }

    public static function isPengujiPengajuan(int $dosenId, int $pengajuanId): bool
    {
        $row = db()->selectOne(
            "SELECT COUNT(*) AS total
             FROM penguji pg
             INNER JOIN sidang s ON s.id = pg.sidang_id
             WHERE s.pengajuan_judul_id = ? AND pg.dosen_id = ? AND pg.status = 'aktif'",
            [$pengajuanId, $dosenId]
        );

        return (int) ($row['total'] ?? 0) > 0;
    }

    /**
     * Kewenangan memberi catatan dan memverifikasi revisi.
     */
    public static function canVerifyRevisi(int $pengajuanId, int $sidangId): bool
    {
        $dosen = self::dosenProfile((int) Auth::id());

        if ($dosen === null) {
            return false;
        }

        if (self::canAccessPengajuanForDosen((int) $dosen['id'], $pengajuanId)) {
            return true;
        }

        $penguji = db()->selectOne(
            "SELECT COUNT(*) AS total FROM penguji
             WHERE sidang_id = ? AND dosen_id = ? AND status = 'aktif'",
            [$sidangId, (int) $dosen['id']]
        );

        if ((int) ($penguji['total'] ?? 0) > 0) {
            return true;
        }

        $scope = db()->selectOne(
            'SELECT m.program_studi_id AS prodi_id, ps.fakultas_id
             FROM pengajuan_judul p
             INNER JOIN mahasiswa m ON m.id = p.mahasiswa_id
             INNER JOIN program_studi ps ON ps.id = m.program_studi_id
             WHERE p.id = ? LIMIT 1',
            [$pengajuanId]
        );

        if ($scope === null) {
            return false;
        }

        if (Auth::hasRole('kaprodi') && (int) $dosen['prodi_id'] === (int) $scope['prodi_id']) {
            return true;
        }

        return Auth::hasRole('dekan') && (int) $dosen['fakultas_id'] === (int) $scope['fakultas_id'];
    }

    /**
     * Dosen yang berhak menyetujui revisi: pembimbing aktif dan penguji aktif.
     *
     * @return array<int, int>
     */
    public static function requiredRevisiApprovers(int $pengajuanId, int $sidangId): array
    {
        $rows = db()->select(
            "SELECT DISTINCT dosen_id FROM (
                 SELECT dosen_id FROM pembimbing WHERE pengajuan_judul_id = ? AND status = 'aktif'
                 UNION
                 SELECT dosen_id FROM penguji WHERE sidang_id = ? AND status = 'aktif'
             ) approver ORDER BY dosen_id",
            [$pengajuanId, $sidangId]
        );

        return array_values(array_map(static fn (array $row): int => (int) $row['dosen_id'], $rows));
    }

    /**
     * Menyelaraskan status revisi dengan keputusan seluruh approver.
     */
    public static function syncRevisiStatus(int $revisiId): void
    {
        $revisi = db()->selectOne(
            'SELECT r.id, r.status, r.sidang_id, s.pengajuan_judul_id
             FROM revisi r
             INNER JOIN sidang s ON s.id = r.sidang_id
             WHERE r.id = ? LIMIT 1',
            [$revisiId]
        );

        if ($revisi === null) {
            return;
        }

        $pengajuanId = (int) $revisi['pengajuan_judul_id'];
        $sidangId = (int) $revisi['sidang_id'];
        $required = self::requiredRevisiApprovers($pengajuanId, $sidangId);

        $approved = 0;
        $rejected = false;

        if ($required !== []) {
            $placeholders = implode(', ', array_fill(0, count($required), '?'));
            $row = db()->selectOne(
                "SELECT COUNT(*) AS disetujui,
                        SUM(CASE WHEN status = 'revisi' THEN 1 ELSE 0 END) AS perlu_revisi
                 FROM revisi_verifikasi
                 WHERE revisi_id = ? AND dosen_id IN ({$placeholders})",
                array_merge([$revisiId], $required)
            );
            $approved = (int) ($row['disetujui'] ?? 0);
            $rejected = (int) ($row['perlu_revisi'] ?? 0) > 0;
        }

        $status = (string) $revisi['status'];

        if ($required !== [] && $approved >= count($required)) {
            $status = 'disetujui';
        } elseif ($rejected) {
            $status = 'terbuka';
        }

        if ($status === 'disetujui') {
            db()->execute(
                'UPDATE revisi SET status = ?, diverifikasi_oleh = ?, diverifikasi_at = ?, updated_at = ? WHERE id = ?',
                [$status, (int) Auth::id(), date('Y-m-d H:i:s'), date('Y-m-d H:i:s'), $revisiId]
            );
        } else {
            db()->execute(
                'UPDATE revisi SET status = ?, diverifikasi_oleh = NULL, diverifikasi_at = NULL, updated_at = ? WHERE id = ?',
                [$status, date('Y-m-d H:i:s'), $revisiId]
            );
        }
    }

    /**
     * Kelengkapan dokumen akhir berdasarkan versi terbaru tiap jenis.
     *
     * @return array<int, array{jenis:string, label:string, status:string, dokumen_id:int|null, versi:int|null}>
     */
    public static function dokumenAkhirChecklist(int $pengajuanId): array
    {
        $latest = db()->select(
            'SELECT da.id, da.jenis, da.status, da.versi
             FROM dokumen_akhir da
             INNER JOIN (
                 SELECT jenis, MAX(versi) AS versi
                 FROM dokumen_akhir WHERE pengajuan_judul_id = ? GROUP BY jenis
             ) terbaru ON terbaru.jenis = da.jenis AND terbaru.versi = da.versi
             WHERE da.pengajuan_judul_id = ?',
            [$pengajuanId, $pengajuanId]
        );
        $byJenis = [];

        foreach ($latest as $row) {
            $byJenis[(string) $row['jenis']] = $row;
        }

        $checklist = [];

        foreach (self::dokumenAkhirWajib() as $jenis) {
            $row = $byJenis[$jenis] ?? null;
            $checklist[] = [
                'jenis' => $jenis,
                'label' => self::jenisDokumenAkhirLabel($jenis),
                'status' => $row !== null ? (string) $row['status'] : 'belum',
                'dokumen_id' => $row !== null ? (int) $row['id'] : null,
                'versi' => $row !== null ? (int) $row['versi'] : null,
            ];
        }

        return $checklist;
    }

    /**
     * @return array{total:int, terbuka:int, diajukan:int, disetujui:int}
     */
    public static function revisiSummary(int $pengajuanId): array
    {
        $rows = db()->select(
            'SELECT r.status, COUNT(*) AS total
             FROM revisi r
             INNER JOIN sidang s ON s.id = r.sidang_id
             WHERE s.pengajuan_judul_id = ?
             GROUP BY r.status',
            [$pengajuanId]
        );

        $summary = ['total' => 0, 'terbuka' => 0, 'diajukan' => 0, 'disetujui' => 0];

        foreach ($rows as $row) {
            $status = (string) $row['status'];
            $summary['total'] += (int) $row['total'];

            if (array_key_exists($status, $summary)) {
                $summary[$status] = (int) $row['total'];
            }
        }

        return $summary;
    }

    private static function settingInt(string $key, int $default): int
    {
        if (self::$settings === null) {
            self::$settings = [];

            try {
                $rows = (new Pengaturan())->where(['grup' => 'tugas_akhir']);
                foreach ($rows as $row) {
                    self::$settings[(string) $row['kunci']] = $row['nilai'];
                }
            } catch (\Throwable) {
                self::$settings = [];
            }
        }

        return isset(self::$settings[$key]) && is_numeric(self::$settings[$key])
            ? (int) self::$settings[$key]
            : $default;
    }
    /**
     * Status yang tersedia untuk sidang, dari konfigurasi.
     *
     * @return array<int, string>
     */
    public static function sidangStatuses(): array
    {
        $map = config('tugas_akhir.status_sidang', []);

        return is_array($map) ? array_keys($map) : ['didaftarkan', 'terjadwal', 'selesai', 'batalkan'];
    }

    /**
     * Batas penugasan penguji per sidang.
     */
    public static function maxPenguji(): int
    {
        $max = (int) self::settingInt('ta.max_penguji', (int) config('tugas_akhir.max_penguji', 2));

        return max(1, min(2, $max));
    }

    /**
     * Komponen penilaian aktif.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function activeKomponen(): array
    {
        try {
            return db()->select(
                'SELECT id, nama, deskripsi, kelompok, bobot FROM komponen_penilaian WHERE is_active = 1 ORDER BY id ASC'
            );
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Jumlah penguji aktif untuk satu sidang.
     */
    public static function pengujiCount(int $sidangId): int
    {
        $row = db()->selectOne(
            'SELECT COUNT(*) AS total FROM penguji WHERE sidang_id = ? AND status = \'aktif\'',
            [$sidangId]
        );

        return (int) ($row['total'] ?? 0);
    }

    /**
     * Apakah semua penguji aktif sudah menilai semua komponen aktif.
     */
    public static function sidangComplete(int $sidangId): bool
    {
        $penguji = db()->select(
            'SELECT id FROM penguji WHERE sidang_id = ? AND status = \'aktif\' ORDER BY id',
            [$sidangId]
        );
        $komponen = self::activeKomponen();
        if (count($penguji) === 0 || count($komponen) === 0) {
            return false;
        }

        $row = db()->selectOne(
            'SELECT COUNT(*) AS total FROM penilaian WHERE sidang_id = ?',
            [$sidangId]
        );

        return (int) ($row['total'] ?? 0) === count($penguji) * count($komponen);
    }

    /**
     * Rekapitulasi satu sidang: nilai per komponen per penguji,
     * total berbobot, dan kelengkapan.
     *
     * @return array<string, mixed>
     */
    public static function rekapSidang(int $sidangId): array
    {
        $penguji = db()->select(
            'SELECT pg.id, pg.urutan, pg.dosen_id, pg.catatan AS rekomendasi, d.nidn, u.nama AS dosen_nama FROM penguji pg
             INNER JOIN dosen d ON d.id = pg.dosen_id
             INNER JOIN users u ON u.id = d.user_id
             WHERE pg.sidang_id = ? AND pg.status = \'aktif\' ORDER BY pg.urutan',
            [$sidangId]
        );
        $komponen = self::activeKomponen();
        $rows = db()->select(
            'SELECT pn.sidang_id, pn.dosen_id, pn.komponen_penilaian_id, pn.nilai, pn.catatan, pn.dinilai_at
             FROM penilaian pn
             WHERE pn.sidang_id = ?',
            [$sidangId]
        );
        $urutanByDosen = [];

        foreach ($penguji as $pengujiRow) {
            $urutanByDosen[(int) $pengujiRow['dosen_id']] = (int) $pengujiRow['urutan'];
        }

        $byKomponen = [];
        $total = 0.0;
        $bobotTotal = 0.0;

        foreach ($komponen as $komponen) {
            $byKomponen[] = [
                'id' => (int) $komponen['id'],
                'nama' => (string) $komponen['nama'],
                'bobot' => (float) $komponen['bobot'],
                'nilai' => [],
            ];
        }

        $perPengujiStats = [];

        foreach ($rows as $row) {
            $komponenId = (int) $row['komponen_penilaian_id'];
            $dosenId = (int) $row['dosen_id'];

            foreach ($byKomponen as $index => $komponen) {
                if ((int) $komponen['id'] === $komponenId) {
                    $byKomponen[$index]['nilai'][$urutanByDosen[$dosenId] ?? $dosenId] = (float) $row['nilai'];
                    $total += (float) $row['nilai'] * (float) $komponen['bobot'];
                    $bobotTotal += (float) $komponen['bobot'];

                    $perPengujiStats[$dosenId] ??= ['jumlah' => 0, 'weighted' => 0.0, 'bobot' => 0.0, 'dinilai_at' => null];
                    $perPengujiStats[$dosenId]['jumlah']++;
                    $perPengujiStats[$dosenId]['weighted'] += (float) $row['nilai'] * (float) $komponen['bobot'];
                    $perPengujiStats[$dosenId]['bobot'] += (float) $komponen['bobot'];

                    $dinilaiAt = $row['dinilai_at'] ?? null;

                    if (is_string($dinilaiAt) && ($perPengujiStats[$dosenId]['dinilai_at'] === null || $dinilaiAt > $perPengujiStats[$dosenId]['dinilai_at'])) {
                        $perPengujiStats[$dosenId]['dinilai_at'] = $dinilaiAt;
                    }
                }
            }
        }

        $total = $bobotTotal > 0 ? $total / $bobotTotal : 0.0;

        $perPenguji = [];

        foreach ($penguji as $pengujiRow) {
            $stats = $perPengujiStats[(int) $pengujiRow['dosen_id']] ?? ['jumlah' => 0, 'weighted' => 0.0, 'bobot' => 0.0, 'dinilai_at' => null];
            $perPenguji[] = [
                'urutan' => (int) $pengujiRow['urutan'],
                'nama' => (string) $pengujiRow['dosen_nama'],
                'nidn' => $pengujiRow['nidn'] ?? null,
                'rekomendasi' => $pengujiRow['rekomendasi'] ?? null,
                'terkirim' => $stats['jumlah'] > 0,
                'jumlah' => $stats['jumlah'],
                'subtotal' => $stats['bobot'] > 0 ? round($stats['weighted'] / $stats['bobot'], 2) : null,
                'dinilai_at' => $stats['dinilai_at'],
            ];
        }

        return [
            'penguji' => $penguji,
            'perPenguji' => $perPenguji,
            'komponen' => $byKomponen,
            'total' => round($total, 2),
            'selesai' => self::sidangComplete($sidangId),
        ];
    }
}
