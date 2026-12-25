-- =====================================================================
-- Migrasi 002 - RBAC lima role
-- Tahap 2: menambahkan role Kaprodi dan Dekan pada instalasi yang sudah
-- menjalankan seed tahap 1. Role admin, mahasiswa, dosen tidak berubah.
-- =====================================================================

INSERT IGNORE INTO roles (nama, slug, deskripsi) VALUES
    ('Kepala Program Studi', 'kaprodi', 'Dosen yang memimpin program studi dan memverifikasi proses tugas akhir.'),
    ('Dekan', 'dekan', 'Dosen yang memimpin fakultas dan menyetujui kebijakan akademik.');

-- Penugasan pembimbing/penguji tetap menggunakan tabel pembimbing dan penguji.
-- Role kaprodi/dekan tidak membuat tabel penugasan baru.
