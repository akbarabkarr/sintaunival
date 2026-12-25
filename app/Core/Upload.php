<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Penyimpanan berkas unggahan di luar public.
 *
 * Berkas diberi nama acak dan hanya diunduh melalui controller yang
 * memeriksa hak akses. Ekstensi dan ukuran mengikuti konfigurasi.
 */
final class Upload
{
    /** @var array<string, array<int, string>> */
    private const MIME_MAP = [
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword', 'application/octet-stream'],
        'docx' => [
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/octet-stream',
        ],
    ];

    /**
     * Memeriksa berkas dan mengembalikan pesan kesalahan pertama.
     *
     * @param array<string, mixed>|null $file
     */
    public static function error(?array $file, string $label = 'Dokumen'): ?string
    {
        if ($file === null || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        $messages = [
            UPLOAD_ERR_INI_SIZE => "{$label} melebihi batas unggah server.",
            UPLOAD_ERR_FORM_SIZE => "{$label} melebihi batas ukuran formulir.",
            UPLOAD_ERR_PARTIAL => "{$label} hanya terunggah sebagian.",
            UPLOAD_ERR_NO_TMP_DIR => 'Folder sementara unggahan tidak tersedia.',
            UPLOAD_ERR_CANT_WRITE => 'Berkas tidak dapat disimpan ke disk.',
            UPLOAD_ERR_EXTENSION => 'Unggahan dihentikan oleh ekstensi server.',
        ];

        if ($error !== UPLOAD_ERR_OK) {
            return $messages[$error] ?? "{$label} gagal diunggah.";
        }

        $size = (int) ($file['size'] ?? 0);

        if ($size <= 0) {
            return "{$label} kosong atau tidak valid.";
        }

        if ($size > self::maxSize()) {
            return "{$label} maksimal " . format_bytes(self::maxSize()) . '.';
        }

        $extension = self::extension((string) ($file['name'] ?? ''));

        if ($extension === null || !in_array($extension, self::extensions(), true)) {
            return "{$label} harus berformat " . strtoupper(implode(', ', self::extensions())) . '.';
        }

        $mime = self::detectMime((string) ($file['tmp_name'] ?? ''));

        if ($mime !== null && !in_array($mime, self::MIME_MAP[$extension] ?? [], true)) {
            return "Isi {$label} tidak sesuai dengan ekstensi berkas.";
        }

        return null;
    }

    /**
     * Menyimpan berkas dan mengembalikan metadata siap simpan.
     *
     * @param array<string, mixed> $file
     * @return array{nama_asli:string, path:string, mime_type:string|null, ukuran:int}
     */
    public static function store(array $file, string $folder): array
    {
        $error = self::error($file);

        if ($error !== null) {
            throw new RuntimeException($error);
        }

        $tmp = (string) ($file['tmp_name'] ?? '');

        if (!is_uploaded_file($tmp)) {
            throw new RuntimeException('Berkas unggahan tidak valid.');
        }

        $originalName = trim((string) ($file['name'] ?? 'dokumen'));
        $extension = (string) self::extension($originalName);
        $folder = trim(str_replace('\\', '/', $folder), '/');

        if (preg_match('#^[A-Za-z0-9/_-]+$#', $folder) !== 1) {
            throw new RuntimeException('Folder unggahan tidak valid.');
        }

        $relativeDir = 'uploads/' . $folder . '/' . date('Y/m');
        $directory = storage_path($relativeDir);

        if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('Folder unggahan tidak dapat dibuat.');
        }

        $filename = bin2hex(random_bytes(20)) . '.' . $extension;
        $destination = $directory . '/' . $filename;

        if (!@move_uploaded_file($tmp, $destination)) {
            throw new RuntimeException('Berkas gagal disimpan.');
        }

        return [
            'nama_asli' => mb_substr($originalName, 0, 255),
            'path' => $relativeDir . '/' . $filename,
            'mime_type' => self::detectMime($destination),
            'ukuran' => (int) ($file['size'] ?? 0),
        ];
    }

    public static function delete(?string $path): void
    {
        if ($path === null || $path === '') {
            return;
        }

        $absolute = self::absolutePath($path);

        if ($absolute !== null && is_file($absolute)) {
            @unlink($absolute);
        }
    }

    /**
     * Mengubah path relatif menjadi path absolut di dalam storage/uploads.
     */
    public static function absolutePath(string $relative): ?string
    {
        $base = realpath(storage_path('uploads'));

        if ($base === false) {
            return null;
        }

        $candidate = realpath(storage_path($relative));

        if ($candidate === false || !str_starts_with($candidate, $base . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $candidate;
    }

    /** @return array<int, string> */
    public static function extensions(): array
    {
        $configured = config('tugas_akhir.upload.extensions', ['pdf', 'doc', 'docx']);

        return is_array($configured) ? array_values(array_filter(array_map(
            static fn (mixed $value): string => strtolower(trim((string) $value)),
            $configured
        ))) : ['pdf', 'doc', 'docx'];
    }

    public static function maxSize(): int
    {
        return max(1024, (int) config('tugas_akhir.upload.max_size', 5 * 1024 * 1024));
    }

    private static function extension(string $filename): ?string
    {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        return $extension !== '' ? $extension : null;
    }

    private static function detectMime(string $path): ?string
    {
        if ($path === '' || !is_file($path) || !class_exists(\finfo::class)) {
            return null;
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($path);

        return is_string($mime) && $mime !== '' ? strtolower($mime) : null;
    }
}
