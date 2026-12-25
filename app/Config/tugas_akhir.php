<?php

declare(strict_types=1);

/**
 * Kebijakan proses tugas akhir.
 *
 * Nilai di sini menjadi default; nilai pada tabel pengaturan dapat
 * menimpanya melalui menu Pengaturan Tugas Akhir (grup tugas_akhir).
 */
return [
    'min_bimbingan' => (int) env('TA_MIN_BIMBINGAN', 8),
    'max_pembimbing' => (int) env('TA_MAX_PEMBIMBING', 2),

    'status_pengajuan' => [
        'draft' => 'Draft',
        'diajukan' => 'Diajukan',
        'diverifikasi' => 'Diverifikasi',
        'diterima' => 'Diterima',
        'revisi' => 'Revisi',
        'ditolak' => 'Ditolak',
    ],

    'status_bimbingan' => [
        'diajukan' => 'Menunggu Respons Dosen',
        'disetujui' => 'Disetujui',
        'revisi' => 'Perlu Revisi',
    ],

    /**
     * Keputusan yang tersedia pada setiap tahap.
     * Kaprodi memverifikasi; Dekan menyetujui. Admin dapat mengambil
     * keputusan pada kedua tahap.
     */
    'keputusan' => [
        'kaprodi' => [
            'diajukan' => ['diverifikasi', 'revisi', 'ditolak'],
        ],
        'dekan' => [
            'diverifikasi' => ['diterima', 'revisi', 'ditolak'],
        ],
        'admin' => [
            'diajukan' => ['diverifikasi', 'diterima', 'revisi', 'ditolak'],
            'diverifikasi' => ['diterima', 'revisi', 'ditolak'],
        ],
    ],

    'upload' => [
        'max_size' => (int) env('TA_DOKUMEN_MAX_SIZE', 5 * 1024 * 1024),
        'extensions' => ['pdf', 'doc', 'docx'],
    ],

    'status_revisi' => [
        'terbuka' => 'Terbuka',
        'diajukan' => 'Menunggu Verifikasi',
        'disetujui' => 'Disetujui',
    ],

    'status_verifikasi_revisi' => [
        'menunggu' => 'Menunggu',
        'disetujui' => 'Disetujui',
        'revisi' => 'Perlu Revisi',
    ],

    'status_dokumen_akhir' => [
        'diajukan' => 'Menunggu Verifikasi',
        'disetujui' => 'Disetujui',
        'ditolak' => 'Ditolak',
    ],

    /**
     * Jenis dokumen akhir beserta labelnya. Mahasiswa memilih salah satu
     * jenis untuk setiap unggahan; versi lama tetap disimpan.
     */
    'jenis_dokumen_akhir' => [
        'naskah_ta' => 'Naskah Tugas Akhir',
        'lembar_pengesahan' => 'Lembar Pengesahan',
        'lembar_persetujuan' => 'Lembar Persetujuan',
        'bebas_pustaka' => 'Surat Bebas Pustaka',
        'bukti_plagiarisme' => 'Bukti Cek Plagiarisme',
        'lampiran' => 'Lampiran',
    ],

    /** Jenis dokumen yang wajib dilengkapi sebelum pengarsipan. */
    'dokumen_akhir_wajib' => [
        'naskah_ta',
        'lembar_pengesahan',
        'bebas_pustaka',
        'bukti_plagiarisme',
    ],

    'kategori_arsip' => [
        'skripsi' => 'Skripsi',
        'tesis' => 'Tesis',
        'disertasi' => 'Disertasi',
        'laporan_ta' => 'Laporan Tugas Akhir',
        'produk' => 'Produk/Karya',
    ],

    'status_penyelesaian' => [
        'berjalan' => 'Berjalan',
        'selesai' => 'Selesai',
    ],

    'status_sidang' => [
        'didaftarkan' => 'Didaftarkan',
        'terjadwal' => 'Terjadwal',
        'selesai' => 'Selesai',
        'batalkan' => 'Dibatalkan',
    ],

    /**
     * Batas penugasan penguji per sidang.
     */
    'max_penguji' => (int) env('TA_MAX_PEMBIMBING', 2),

    /**
     * Formula total nilai sidang.
     * Saat ini: total = sum(nilai * bobot) / sum(bobot).
     * Rumus lain hanya mengikuti format yang sama (ekspresi PHP sederhana).
     */
    'formula_total' => 'sum(nilai * bobot) / sum(bobot)',
];
