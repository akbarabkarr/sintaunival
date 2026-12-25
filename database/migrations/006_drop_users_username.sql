-- =====================================================================
-- Migrasi 006 - hapus kolom username dari tabel users
--
-- Login kini hanya memakai email (semua role) dan NIM (mahasiswa).
-- Username tidak lagi disediakan, ditampilkan, atau dipakai modul lain;
-- email tetap unik sebagai identitas akun.
-- Nilai username lama dibuang; email dan kata sandi tidak berubah.
-- Indeks unik uq_users_username ikut terhapus bersama kolom.
-- =====================================================================

ALTER TABLE users DROP COLUMN username;
