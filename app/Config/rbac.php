<?php

declare(strict_types=1);

/**
 * Matriks RBAC SINTA WEB.
 *
 * Role login: admin, mahasiswa, dosen, kaprodi, dekan.
 * Penugasan sebagai pembimbing/penguji tidak memerlukan role login tambahan;
 * kaprodi dan dekan tetap memperoleh kewenangan bimbingan/pengujian melalui
 * matriks permission di bawah ini.
 */
return [
    'roles' => [
        'admin' => 'Administrator',
        'mahasiswa' => 'Mahasiswa',
        'dosen' => 'Dosen',
        'kaprodi' => 'Kepala Program Studi',
        'dekan' => 'Dekan',
    ],

    'permissions' => [
        // Kewenangan dasar seluruh pengguna terautentikasi.
        'dashboard.view' => ['admin', 'mahasiswa', 'dosen', 'kaprodi', 'dekan'],
        'profile.manage' => ['admin', 'mahasiswa', 'dosen', 'kaprodi', 'dekan'],

        // Administrasi sistem.
        'master-data.manage' => ['admin'],
        'users.manage' => ['admin'],
        'pengaturan.manage' => ['admin'],

        // Tugas akhir. Admin hanya mengelola data master, pengguna, dan
        // pengaturan; seluruh proses tugas akhir ditangani role akademik.
        'ta.manage.own' => ['mahasiswa'],
        'ta.verify' => ['kaprodi'],
        'ta.approve' => ['dekan'],
        'ta.decide' => ['kaprodi', 'dekan'],
        'ta.monitor' => ['kaprodi', 'dekan'],
        'pembimbing.assign' => ['kaprodi'],
        'bimbingan.verify' => ['dosen', 'kaprodi', 'dekan'],
        'pengujian.manage' => ['dosen', 'kaprodi', 'dekan'],
        'penilaian.manage' => ['dosen', 'kaprodi', 'dekan'],
        'penguji.assign' => ['kaprodi'],
        'sidang.manage' => ['kaprodi'],
        'sidang.schedule' => ['kaprodi'],
        'revisi.verify' => ['dosen', 'kaprodi', 'dekan'],
        'dokumen.verify' => ['kaprodi', 'dekan'],
        'arsip.manage' => ['kaprodi'],
        'arsip.view' => ['dosen', 'kaprodi', 'dekan'],
        'laporan.view' => ['kaprodi', 'dekan'],
        'monitor.fakultas' => ['dekan'],
        'monitor.prodi' => ['kaprodi'],
    ],
];
