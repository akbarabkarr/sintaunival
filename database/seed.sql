-- =====================================================================
-- SINTA WEB - data awal
--
-- Hanya berisi role dasar dan satu akun administrator.
-- Data fakultas, program studi, tahun akademik, periode, serta komponen
-- penilaian sengaja tidak diisi karena ditetapkan oleh universitas.
-- =====================================================================

INSERT IGNORE INTO roles (nama, slug, deskripsi) VALUES
    ('Administrator', 'admin', 'Pengelola data master, akun, dan konfigurasi sistem.'),
    ('Mahasiswa', 'mahasiswa', 'Pengguna yang menempuh tugas akhir.'),
    ('Dosen', 'dosen', 'Dosen pembimbing dan/atau dosen penguji.'),
    ('Kepala Program Studi', 'kaprodi', 'Dosen yang memimpin program studi dan memverifikasi proses tugas akhir.'),
    ('Dekan', 'dekan', 'Dosen yang memimpin fakultas dan menyetujui kebijakan akademik.');

-- Kata sandi awal: Admin#12345
-- WAJIB diganti setelah instalasi. Buat hash baru dengan:
--   php bin/hash-password.php "KataSandiBaru"
INSERT IGNORE INTO users (nama, email, password, is_active)
VALUES (
    'Administrator SINTA',
    'admin@alkhairiyah.ac.id',
    '$2y$10$riFN18aFQNydwScIbpPJnOhiPdnatuXVYwvXQmrbU.myUHX/2kKCu',
    1
);

INSERT IGNORE INTO user_roles (user_id, role_id)
SELECT u.id, r.id
FROM users u
INNER JOIN roles r ON r.slug = 'admin'
WHERE u.email = 'admin@alkhairiyah.ac.id';

-- Kebijakan tugas akhir dapat diubah melalui menu Pengaturan Tugas Akhir.
INSERT IGNORE INTO pengaturan (kunci, nilai, tipe, grup) VALUES
    ('ta.min_bimbingan', '8', 'integer', 'tugas_akhir'),
    ('ta.maks_pembimbing', '2', 'integer', 'tugas_akhir');
