-- =====================================================================
-- Migrasi 007 - field Judul (EN) dan Topik pada pengajuan judul
--
-- Kolom bidang diganti nama menjadi topik (data lama tetap), lalu
-- ditambah judul_en dan topik_en sebagai versi Bahasa Inggris yang
-- bersifat opsional. Label form/detail memakai: Judul, Judul (EN),
-- Topik, Topik (EN), Abstrak, Dokumen Pendukung.
-- =====================================================================

ALTER TABLE pengajuan_judul RENAME COLUMN bidang TO topik;
ALTER TABLE pengajuan_judul ADD COLUMN judul_en VARCHAR(255) NULL AFTER judul;
ALTER TABLE pengajuan_judul ADD COLUMN topik_en VARCHAR(100) NULL AFTER topik;
