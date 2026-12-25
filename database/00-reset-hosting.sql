-- =====================================================================
-- SINTA WEB - reset total database (khusus hosting/instalasi rusak)
--
-- PERINGATAN: berkas ini MENGHAPUS seluruh tabel dan data pada database
-- yang sedang dipilih. Jalankan hanya setelah:
--   1. Export/cadangkan database dari phpMyAdmin (tab Export).
--   2. Memastikan database yang dipilih adalah sintauni_sintapp.
--
-- Tujuan: membersihkan tabel hasil impor yang kehilangan PRIMARY KEY dan
-- AUTO_INCREMENT, sehingga database/schema.sql dapat dibuat ulang dengan
-- struktur yang benar (schema.sql memakai CREATE TABLE IF NOT EXISTS dan
-- tidak akan memperbaiki tabel yang sudah ada).
--
-- Urutan pemakaian di phpMyAdmin (database sintauni_sintapp):
--   1. Import berkas ini (00-reset-hosting.sql)
--   2. Import database/schema.sql
--   3. Import database/seed.sql
--   4. Import database/seed-cutover.sql
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- View turunan lebih dulu.
DROP VIEW IF EXISTS v_nilai_sidang;

-- Tabel anak lebih dulu, lalu tabel induk.
DROP TABLE IF EXISTS dokumen_persyaratan;
DROP TABLE IF EXISTS dokumen_revisi;
DROP TABLE IF EXISTS revisi_verifikasi;
DROP TABLE IF EXISTS revisi_catatan;
DROP TABLE IF EXISTS revisi;
DROP TABLE IF EXISTS penilaian;
DROP TABLE IF EXISTS penguji;
DROP TABLE IF EXISTS sidang;
DROP TABLE IF EXISTS dokumen_akhir;
DROP TABLE IF EXISTS arsip_ta;
DROP TABLE IF EXISTS dokumen_bimbingan;
DROP TABLE IF EXISTS bimbingan;
DROP TABLE IF EXISTS dokumen_pengajuan;
DROP TABLE IF EXISTS tanggapan_pengajuan;
DROP TABLE IF EXISTS pembimbing;
DROP TABLE IF EXISTS pengajuan_judul;
DROP TABLE IF EXISTS mahasiswa;
DROP TABLE IF EXISTS dosen;
DROP TABLE IF EXISTS notifikasi;
DROP TABLE IF EXISTS log_aktivitas;
DROP TABLE IF EXISTS user_roles;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS periode_akademik;
DROP TABLE IF EXISTS tahun_akademik;
DROP TABLE IF EXISTS program_studi;
DROP TABLE IF EXISTS fakultas;
DROP TABLE IF EXISTS komponen_penilaian;
DROP TABLE IF EXISTS pengaturan;
DROP TABLE IF EXISTS roles;

SET FOREIGN_KEY_CHECKS = 1;
