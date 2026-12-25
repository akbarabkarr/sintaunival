-- =====================================================================
-- SINTA WEB - data awal cutover (operasional)
--
-- Prasyarat: database/schema.sql dan database/seed.sql sudah diimpor
-- (seed.sql menyediakan role dan akun administrator awal dengan email
-- yang sama dengan baris admin di berkas ini, sehingga tidak digandakan).
-- Berkas ini hanya memakai INSERT IGNORE berdasarkan email, NIM, dan
-- NIDN yang unik; aman dijalankan ulang dan tidak menghapus data lain.
-- Profil memakai program studi pertama yang sudah ada pada master data;
-- fakultas/program studi cadangan hanya dibuat bila tabel masih kosong.
--
-- Setelah impor, sesuaikan nama/kode fakultas dan program studi cadangan
-- dengan struktur akademik resmi sebelum digunakan.
--
-- Kredensial awal (WAJIB diganti setelah login pertama):
-- Role      Nama                    Email                              NIM/NIDN     Kata sandi
-- Mahasiswa Ahmad Rizky Pratama     ahmad.rizky@alkhairiyah.ac.id      2022010001   Ahmad#12345
-- Mahasiswa Siti Nurhaliza          siti.nurhaliza@alkhairiyah.ac.id   2022010002   Siti#12345
-- Mahasiswa Muhammad Fajar Ramadhan muhammad.fajar@alkhairiyah.ac.id  2022010003   Muhammad#12345
-- Mahasiswa Dinda Ayu Lestari       dinda.ayu@alkhairiyah.ac.id        2022010004   Dinda#12345
-- Mahasiswa Budi Santoso            budi.santoso@alkhairiyah.ac.id     2022010005   Budi#12345
-- Dosen     Rina Marlina            rina.marlina@alkhairiyah.ac.id     10020001     Rina#12345
-- Dosen     Andi Saputra            andi.saputra@alkhairiyah.ac.id     10020002     Andi#12345
-- Dosen     Dewi Anggraini          dewi.anggraini@alkhairiyah.ac.id   10020003     Dewi#12345
-- Dosen     Eko Prasetyo            eko.prasetyo@alkhairiyah.ac.id     10020004     Eko#12345
-- Dosen     Fitri Handayani         fitri.handayani@alkhairiyah.ac.id  10020005     Fitri#12345
-- Dosen     Ratna Sari              ratna.sari@alkhairiyah.ac.id       10020006     Ratna#12345
-- Kaprodi   Bambang Sutrisno        bambang.sutrisno@alkhairiyah.ac.id 10020007     Bambang#12345
-- Dekan     Sri Wahyuni             sri.wahyuni@alkhairiyah.ac.id      10020008     Sri#12345
-- Admin     Administrator SINTA     admin@alkhairiyah.ac.id            -            Admin#12345
-- =====================================================================

INSERT IGNORE INTO roles (nama, slug, deskripsi) VALUES
    ('Administrator', 'admin', 'Pengelola data master, akun, dan konfigurasi sistem.'),
    ('Mahasiswa', 'mahasiswa', 'Pengguna yang menempuh tugas akhir.'),
    ('Dosen', 'dosen', 'Dosen pembimbing dan/atau dosen penguji.'),
    ('Kepala Program Studi', 'kaprodi', 'Dosen yang memimpin program studi dan memverifikasi proses tugas akhir.'),
    ('Dekan', 'dekan', 'Dosen yang memimpin fakultas dan menyetujui kebijakan akademik.');

-- Struktur akademik cadangan, hanya dibuat bila belum ada program studi.
INSERT IGNORE INTO fakultas (kode, nama, is_active) VALUES
    ('FTK', 'Fakultas Teknik', 1);

INSERT IGNORE INTO program_studi (fakultas_id, kode, nama, jenjang, is_active)
SELECT f.id, 'SI', 'Program Studi Sistem Informasi', 'S1', 1
FROM fakultas f
WHERE f.kode = 'FTK'
  AND NOT EXISTS (SELECT 1 FROM program_studi);

-- Tahun akademik 2026 dan periode semester. Rentang tanggal berikut adalah
-- konfigurasi awal dan WAJIB disesuaikan dengan kalender akademik resmi
-- universitas sebelum operasional penuh. Periode ganjil aktif; genap dibuat
-- nonaktif sampai administrator mengaktifkannya.
INSERT IGNORE INTO tahun_akademik (kode, tanggal_mulai, tanggal_selesai, is_active) VALUES
    ('2026/2027', '2026-01-01', '2026-12-31', 1);

INSERT IGNORE INTO periode_akademik (tahun_akademik_id, nama, jenis, tanggal_mulai, tanggal_selesai, is_active)
SELECT id, 'Ganjil 2026/2027', 'ganjil', '2026-01-01', '2026-06-30', 1
FROM tahun_akademik WHERE kode = '2026/2027';

INSERT IGNORE INTO periode_akademik (tahun_akademik_id, nama, jenis, tanggal_mulai, tanggal_selesai, is_active)
SELECT id, 'Genap 2026/2027', 'genap', '2026-07-01', '2026-12-31', 0
FROM tahun_akademik WHERE kode = '2026/2027';

-- Pengaturan tugas akhir awal yang dikelola administrator.
INSERT IGNORE INTO pengaturan (kunci, nilai, tipe, grup) VALUES
    ('ta.min_bimbingan', '8', 'integer', 'tugas_akhir'),
    ('ta.maks_pembimbing', '2', 'integer', 'tugas_akhir');

-- Hash dibuat dengan php bin/hash-password.php "<kata sandi>".
INSERT IGNORE INTO users (nama, email, password, is_active) VALUES
    ('Ahmad Rizky Pratama', 'ahmad.rizky@alkhairiyah.ac.id',
     '$argon2id$v=19$m=65536,t=4,p=1$OTZFMXlHdVBrdDZlTFE2dg$4qFISn0DQuRN7zESn2tC2zCEKZAcBKJkgskVk3OSy+M', 1),
    ('Siti Nurhaliza', 'siti.nurhaliza@alkhairiyah.ac.id',
     '$argon2id$v=19$m=65536,t=4,p=1$VlVaNGhOUW82a3hCQkdxQg$Y48G7aE6HOoO1SWcbSLYCnmFyQDQdEESmgzqiknOYik', 1),
    ('Muhammad Fajar Ramadhan', 'muhammad.fajar@alkhairiyah.ac.id',
     '$argon2id$v=19$m=65536,t=4,p=1$NXdVZm9za2xELzYwSHZldg$XwU84OaRwX10juCerp1ZmTpq2+vxvcwLYckc0UELxgU', 1),
    ('Dinda Ayu Lestari', 'dinda.ayu@alkhairiyah.ac.id',
     '$argon2id$v=19$m=65536,t=4,p=1$emRNRXFFN0UwaVlBWWx5VA$0hTRZob78mSlZle63IHLKuDgIi9Lzbsy1or9Nrg2gdA', 1),
    ('Budi Santoso', 'budi.santoso@alkhairiyah.ac.id',
     '$argon2id$v=19$m=65536,t=4,p=1$U3FvR0t5UW84bXZXYy5VYg$Rj0+cXG+MXfTUi/xHpcc6CGvSQOlvcwJKdFiH5wmxi4', 1),
    ('Rina Marlina', 'rina.marlina@alkhairiyah.ac.id',
     '$argon2id$v=19$m=65536,t=4,p=1$aG9JQ2kyWlVUck05QlY5VQ$fWqvwxSk8XWFV0gieNlYBSYQkQ6uW1ceGcS+qVEM0VY', 1),
    ('Andi Saputra', 'andi.saputra@alkhairiyah.ac.id',
     '$argon2id$v=19$m=65536,t=4,p=1$VlBGZVBoNS5wLlJnUW9Mag$/wG+ju9awVUhdwYfxWo8jLwIx9b3HlKU9FoafYF8mpc', 1),
    ('Dewi Anggraini', 'dewi.anggraini@alkhairiyah.ac.id',
     '$argon2id$v=19$m=65536,t=4,p=1$V2ROQ051d2RIcndxTnF5Rw$dLixw3wmrxiPsHLWl/vKDBZPgbCcaCpvEggpSLqRQp0', 1),
    ('Eko Prasetyo', 'eko.prasetyo@alkhairiyah.ac.id',
     '$argon2id$v=19$m=65536,t=4,p=1$YkZXOUVRR09jZzJmeTNPLw$RpzIwAaHLEEOWMUcmjJlZH3+Mv5TYVdlMadJZ8wYZL4', 1),
    ('Fitri Handayani', 'fitri.handayani@alkhairiyah.ac.id',
     '$argon2id$v=19$m=65536,t=4,p=1$R2IuU3VjSGFndDc1SFBIRQ$jWDGtfXqpdTd3cnNkrPYRGNrJZ1TMow3eDo855SqV9c', 1),
    ('Ratna Sari', 'ratna.sari@alkhairiyah.ac.id',
     '$argon2id$v=19$m=65536,t=4,p=1$UUpxY0tTekE5SG1MWll0SQ$7QjhOF879Nml2ZDhTX8b43UH27V3dbsNVAH5xy9yxFE', 1),
    ('Bambang Sutrisno', 'bambang.sutrisno@alkhairiyah.ac.id',
     '$argon2id$v=19$m=65536,t=4,p=1$d2I5dDAublp6SDR0T2FTeg$6UDgcqPi/YqL285Zqkg94TzTDDuyPItvhX++eC+v5ZA', 1),
    ('Sri Wahyuni', 'sri.wahyuni@alkhairiyah.ac.id',
     '$argon2id$v=19$m=65536,t=4,p=1$QUEycGhrMDMzeDJBRnlFNw$ucPnMGpSwgiZCUgsNgLPAY2/B+XOwO/uFG6R5MuEVs0', 1),
    ('Administrator SINTA', 'admin@alkhairiyah.ac.id',
     '$2y$10$riFN18aFQNydwScIbpPJnOhiPdnatuXVYwvXQmrbU.myUHX/2kKCu', 1);

INSERT IGNORE INTO user_roles (user_id, role_id)
SELECT u.id, r.id
FROM (
    SELECT 'ahmad.rizky@alkhairiyah.ac.id' AS email, 'mahasiswa' AS slug
    UNION ALL SELECT 'siti.nurhaliza@alkhairiyah.ac.id', 'mahasiswa'
    UNION ALL SELECT 'muhammad.fajar@alkhairiyah.ac.id', 'mahasiswa'
    UNION ALL SELECT 'dinda.ayu@alkhairiyah.ac.id', 'mahasiswa'
    UNION ALL SELECT 'budi.santoso@alkhairiyah.ac.id', 'mahasiswa'
    UNION ALL SELECT 'rina.marlina@alkhairiyah.ac.id', 'dosen'
    UNION ALL SELECT 'andi.saputra@alkhairiyah.ac.id', 'dosen'
    UNION ALL SELECT 'dewi.anggraini@alkhairiyah.ac.id', 'dosen'
    UNION ALL SELECT 'eko.prasetyo@alkhairiyah.ac.id', 'dosen'
    UNION ALL SELECT 'fitri.handayani@alkhairiyah.ac.id', 'dosen'
    UNION ALL SELECT 'ratna.sari@alkhairiyah.ac.id', 'dosen'
    UNION ALL SELECT 'bambang.sutrisno@alkhairiyah.ac.id', 'kaprodi'
    UNION ALL SELECT 'sri.wahyuni@alkhairiyah.ac.id', 'dekan'
    UNION ALL SELECT 'admin@alkhairiyah.ac.id', 'admin'
) m
INNER JOIN users u ON u.email = m.email
INNER JOIN roles r ON r.slug = m.slug;

-- Profil mahasiswa pada program studi pertama yang tersedia.
INSERT IGNORE INTO mahasiswa (user_id, program_studi_id, nim, angkatan, status)
SELECT u.id, (SELECT id FROM program_studi ORDER BY id LIMIT 1), '2022010001', 2022, 'aktif'
FROM users u WHERE u.email = 'ahmad.rizky@alkhairiyah.ac.id';

INSERT IGNORE INTO mahasiswa (user_id, program_studi_id, nim, angkatan, status)
SELECT u.id, (SELECT id FROM program_studi ORDER BY id LIMIT 1), '2022010002', 2022, 'aktif'
FROM users u WHERE u.email = 'siti.nurhaliza@alkhairiyah.ac.id';

INSERT IGNORE INTO mahasiswa (user_id, program_studi_id, nim, angkatan, status)
SELECT u.id, (SELECT id FROM program_studi ORDER BY id LIMIT 1), '2022010003', 2023, 'aktif'
FROM users u WHERE u.email = 'muhammad.fajar@alkhairiyah.ac.id';

INSERT IGNORE INTO mahasiswa (user_id, program_studi_id, nim, angkatan, status)
SELECT u.id, (SELECT id FROM program_studi ORDER BY id LIMIT 1), '2022010004', 2023, 'aktif'
FROM users u WHERE u.email = 'dinda.ayu@alkhairiyah.ac.id';

INSERT IGNORE INTO mahasiswa (user_id, program_studi_id, nim, angkatan, status)
SELECT u.id, (SELECT id FROM program_studi ORDER BY id LIMIT 1), '2022010005', 2024, 'aktif'
FROM users u WHERE u.email = 'budi.santoso@alkhairiyah.ac.id';

-- Profil dosen, termasuk kaprodi dan dekan.
INSERT IGNORE INTO dosen (user_id, program_studi_id, nidn, jabatan_akademik, is_active)
SELECT u.id, (SELECT id FROM program_studi ORDER BY id LIMIT 1), '10020001', 'Lektor', 1
FROM users u WHERE u.email = 'rina.marlina@alkhairiyah.ac.id';

INSERT IGNORE INTO dosen (user_id, program_studi_id, nidn, jabatan_akademik, is_active)
SELECT u.id, (SELECT id FROM program_studi ORDER BY id LIMIT 1), '10020002', 'Lektor', 1
FROM users u WHERE u.email = 'andi.saputra@alkhairiyah.ac.id';

INSERT IGNORE INTO dosen (user_id, program_studi_id, nidn, jabatan_akademik, is_active)
SELECT u.id, (SELECT id FROM program_studi ORDER BY id LIMIT 1), '10020003', 'Lektor', 1
FROM users u WHERE u.email = 'dewi.anggraini@alkhairiyah.ac.id';

INSERT IGNORE INTO dosen (user_id, program_studi_id, nidn, jabatan_akademik, is_active)
SELECT u.id, (SELECT id FROM program_studi ORDER BY id LIMIT 1), '10020004', 'Lektor', 1
FROM users u WHERE u.email = 'eko.prasetyo@alkhairiyah.ac.id';

INSERT IGNORE INTO dosen (user_id, program_studi_id, nidn, jabatan_akademik, is_active)
SELECT u.id, (SELECT id FROM program_studi ORDER BY id LIMIT 1), '10020005', 'Lektor', 1
FROM users u WHERE u.email = 'fitri.handayani@alkhairiyah.ac.id';

INSERT IGNORE INTO dosen (user_id, program_studi_id, nidn, jabatan_akademik, is_active)
SELECT u.id, (SELECT id FROM program_studi ORDER BY id LIMIT 1), '10020006', 'Lektor', 1
FROM users u WHERE u.email = 'ratna.sari@alkhairiyah.ac.id';

INSERT IGNORE INTO dosen (user_id, program_studi_id, nidn, jabatan_akademik, is_active)
SELECT u.id, (SELECT id FROM program_studi ORDER BY id LIMIT 1), '10020007', 'Kepala Program Studi', 1
FROM users u WHERE u.email = 'bambang.sutrisno@alkhairiyah.ac.id';

INSERT IGNORE INTO dosen (user_id, program_studi_id, nidn, jabatan_akademik, is_active)
SELECT u.id, (SELECT id FROM program_studi ORDER BY id LIMIT 1), '10020008', 'Dekan', 1
FROM users u WHERE u.email = 'sri.wahyuni@alkhairiyah.ac.id';

-- =====================================================================
-- Komponen penilaian sidang: sengaja TIDAK diisi bobot contoh karena
-- bobot dan rumus mengikuti ketentuan resmi universitas. Setelah
-- ketentuan resmi ditetapkan, administrator menambahkan komponen melalui
-- menu Komponen Penilaian, atau mengaktifkan contoh format berikut
-- dengan bobot resmi (total komponen aktif sebaiknya 100%):
--
-- INSERT IGNORE INTO komponen_penilaian (nama, deskripsi, kelompok, bobot, is_active) VALUES
--     ('Nama komponen', 'Deskripsi komponen', 'Kelompok penilaian', 0, 1);
-- =====================================================================
